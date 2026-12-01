<?php
/**
 * Extra charges and shipping weight for measurement products and formula calculators.
 *
 * - Minimum charge (per item): the item price is never lower than this.
 * - Setup fee: charged once per cart line, whatever the quantity (line total = item price x quantity + fee).
 * - Shipping weight: classic products = measured quantity x "weight per unit"; calculators = "weight formula".
 * - Waste % and whole packs: measured quantity + waste %, rounded up to whole boxes / rolls / sheets;
 *   the price is worked out again on the server for that quantity (calculators: "quantity formula").
 *
 * Nothing changes for products / calculators where these fields are empty.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Pricing_Extras {

	const META_MIN     = '_apc_min_charge';
	const META_FEE     = '_apc_setup_fee';
	const META_WEIGHT  = '_apc_weight_per_unit';
	const META_WFORM   = '_apc_weight_formula';
	const META_WASTE   = '_apc_waste_pct';
	const META_PACK    = '_apc_pack_unit';
	const META_PSIZE   = '_apc_pack_size';
	const META_QFORM   = '_apc_qty_formula';
	const META_QUNIT   = '_apc_qty_unit';
	const PACK_UNITS   = array( 'box', 'roll', 'sheet' );
	const AJAX_ACTION  = 'apc_extras_preview';
	const NONCE_ACTION = 'apc_extras_save';
	const NONCE_NAME   = 'apc_extras_nonce';
	const ERROR_PREFIX = 'apc_extras_err_';

	/**
	 * Server base price (before extras) per cart product object: object => array( base, applied ).
	 *
	 * @var SplObjectStorage|null
	 */
	protected static $bases = null;

	/**
	 * Hook up.
	 */
	public static function init() {
		// Admin: classic product fields.
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'product_tab' ), 99 );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'product_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product' ) );

		// Admin: calculator box.
		add_action( 'add_meta_boxes_' . APC_Calculator::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . APC_Calculator::POST_TYPE, array( __CLASS__, 'save_calculator' ), 30, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'calculator_notice' ) );

		// Cart: price + weight, after every other price change (variable 10, calculators 20).
		add_filter( 'woocommerce_add_cart_item', array( __CLASS__, 'cart_item' ), 100 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'cart_item' ), 100 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'before_calculate_totals' ), 100 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 50, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_line_item' ), 30, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'hidden_meta' ) );

		// Product page.
		add_action( 'pc_before_add_to_cart_button', array( __CLASS__, 'classic_box' ), 20 );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'variable_box' ), 20 );
		add_action( 'apc_calculator_after_total', array( __CLASS__, 'calculator_box' ), 10, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		// Waste / whole packs: box tiles area, product page preview (server price), admin field toggles.
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_cart_item_data' ), 30, 2 );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_preview' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_preview' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue' ) );
	}

	/*
	 * ------------------------------------------------------------------
	 * Settings of a product / calculator.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Positive number from meta, or 0.
	 *
	 * @param mixed $value Value.
	 * @return float
	 */
	protected static function amount( $value ) {
		$value = is_scalar( $value ) ? (float) $value : 0.0;
		return $value > 0 ? $value : 0.0;
	}

	/**
	 * Does a classic product use measurement pricing.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	protected static function is_classic( $product_id ) {
		$type = (string) get_post_meta( $product_id, '_pc_measurement_type', true );
		return '' !== $type && 'none' !== $type && 'yes' === get_post_meta( $product_id, '_ext_' . $type . '_price_meta', true );
	}

	/**
	 * Extras of a classic product.
	 *
	 * @param int $product_id Product ID.
	 * @return array min, fee, weight.
	 */
	public static function classic_settings( $product_id ) {
		return array_merge(
			array(
				'min'    => self::amount( get_post_meta( $product_id, self::META_MIN, true ) ),
				'fee'    => self::amount( get_post_meta( $product_id, self::META_FEE, true ) ),
				'weight' => self::amount( get_post_meta( $product_id, self::META_WEIGHT, true ) ),
			),
			self::waste_settings( $product_id )
		);
	}

	/**
	 * Waste % and pack settings of a product or calculator.
	 *
	 * @param int $post_id Product or calculator ID.
	 * @return array waste (%), pack (box|roll|sheet|''), size (amount in one pack).
	 */
	protected static function waste_settings( $post_id ) {
		$waste = self::amount( get_post_meta( $post_id, self::META_WASTE, true ) );
		$pack  = (string) get_post_meta( $post_id, self::META_PACK, true );
		$size  = self::amount( get_post_meta( $post_id, self::META_PSIZE, true ) );
		if ( ! in_array( $pack, self::PACK_UNITS, true ) || ! $size ) {
			$pack = '';
			$size = 0.0;
		}
		return array(
			'waste' => min( 100.0, $waste ),
			'pack'  => $pack,
			'size'  => $size,
		);
	}

	/**
	 * Is waste or whole pack rounding switched on.
	 *
	 * @param array $set Settings.
	 * @return bool
	 */
	protected static function has_waste( $set ) {
		return ! empty( $set['waste'] ) || ! empty( $set['pack'] );
	}

	/**
	 * Extras of a calculator.
	 *
	 * @param int $calculator_id Calculator ID.
	 * @return array min, fee, formula.
	 */
	public static function calculator_settings( $calculator_id ) {
		$set = array_merge(
			array(
				'min'     => self::amount( get_post_meta( $calculator_id, self::META_MIN, true ) ),
				'fee'     => self::amount( get_post_meta( $calculator_id, self::META_FEE, true ) ),
				'formula' => trim( (string) get_post_meta( $calculator_id, self::META_WFORM, true ) ),
				'qty'     => trim( (string) get_post_meta( $calculator_id, self::META_QFORM, true ) ),
				'unit'    => (string) get_post_meta( $calculator_id, self::META_QUNIT, true ),
			),
			self::waste_settings( $calculator_id )
		);
		// Waste and packs need to know what is measured.
		if ( '' === $set['qty'] ) {
			$set['waste'] = 0.0;
			$set['pack']  = '';
			$set['size']  = 0.0;
		}
		return $set;
	}

	/*
	 * ------------------------------------------------------------------
	 * Admin: product.
	 * ------------------------------------------------------------------
	 */

	/**
	 * "Extra charges" tab next to the Measurement tabs.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function product_tab( $tabs ) {
		$tabs['apc_extras'] = array(
			'label'    => __( 'Extra charges', 'advance-pricing-calculator' ),
			'target'   => 'apc_extras_panel',
			'class'    => array( 'show_if_price_calculator', 'show_if_variable' ),
			'priority' => 75,
		);
		return $tabs;
	}

	/**
	 * Tab panel.
	 */
	public static function product_panel() {
		global $post;
		$id     = $post ? $post->ID : 0;
		$weight = get_option( 'woocommerce_weight_unit', 'kg' );
		echo '<div id="apc_extras_panel" class="panel woocommerce_options_panel hidden">';
		echo '<div class="options_group">';
		echo '<p class="form-field apc-extras-intro"><span class="description">' . esc_html__( 'Used with Measurement pricing. Leave empty for no change.', 'advance-pricing-calculator' ) . '</span></p>';
		woocommerce_wp_text_input(
			array(
				'id'          => self::META_MIN,
				/* translators: %s: currency symbol */
				'label'       => sprintf( __( 'Minimum charge (%s)', 'advance-pricing-calculator' ), get_woocommerce_currency_symbol() ),
				'data_type'   => 'price',
				'desc_tip'    => true,
				'description' => __( 'The lowest price of one item. Smaller measurements are charged this amount.', 'advance-pricing-calculator' ),
				'value'       => get_post_meta( $id, self::META_MIN, true ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => self::META_FEE,
				/* translators: %s: currency symbol */
				'label'       => sprintf( __( 'Setup fee (%s)', 'advance-pricing-calculator' ), get_woocommerce_currency_symbol() ),
				'data_type'   => 'price',
				'desc_tip'    => true,
				'description' => __( 'Charged once per cart line, whatever the quantity.', 'advance-pricing-calculator' ),
				'value'       => get_post_meta( $id, self::META_FEE, true ),
			)
		);
		echo '</div><div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => self::META_WEIGHT,
				/* translators: %s: store weight unit */
				'label'       => sprintf( __( 'Weight per unit (%s)', 'advance-pricing-calculator' ), $weight ),
				'data_type'   => 'decimal',
				'desc_tip'    => true,
				'description' => __( 'Shipping weight of one pricing unit (for example per m², per kg or per box). Cart weight = measured quantity × this value. Empty = the product weight is used.', 'advance-pricing-calculator' ),
				'value'       => get_post_meta( $id, self::META_WEIGHT, true ),
			)
		);
		echo '</div><div class="options_group apc-extras-waste">';
		woocommerce_wp_text_input(
			array(
				'id'          => self::META_WASTE,
				'label'       => __( 'Waste (%)', 'advance-pricing-calculator' ),
				'data_type'   => 'decimal',
				'desc_tip'    => true,
				'description' => __( 'Extra material for cuts and breakage, added to the measured quantity (for example 10). The price is charged on the quantity with waste. Empty = no waste.', 'advance-pricing-calculator' ),
				'value'       => get_post_meta( $id, self::META_WASTE, true ),
			)
		);
		$pack = (string) get_post_meta( $id, self::META_PACK, true );
		woocommerce_wp_select(
			array(
				'id'            => self::META_PACK,
				'label'         => __( 'Round up to whole', 'advance-pricing-calculator' ),
				'desc_tip'      => true,
				'description'   => __( 'Sell whole packs only: the quantity (with waste) is rounded up to full packs and the price is charged on that quantity. Box tiles products already sell whole boxes.', 'advance-pricing-calculator' ),
				'options'       => self::pack_options(),
				'value'         => $pack,
				'wrapper_class' => 'apc-extras-pack-field',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => self::META_PSIZE,
				'label'         => __( 'Pack size', 'advance-pricing-calculator' ),
				'data_type'     => 'decimal',
				'desc_tip'      => true,
				'description'   => __( 'How much one pack covers, in the pricing unit of the Measurement tab (for example 2.2 for 2.2 m² per box).', 'advance-pricing-calculator' ),
				'value'         => get_post_meta( $id, self::META_PSIZE, true ),
				'wrapper_class' => 'apc-extras-pack-size' . ( '' === $pack ? ' hidden' : '' ),
			)
		);
		echo '</div></div>';
	}

	/**
	 * Choices of the "Round up to whole" select.
	 *
	 * @return array
	 */
	protected static function pack_options() {
		return array(
			''      => __( 'Off', 'advance-pricing-calculator' ),
			'box'   => __( 'Box', 'advance-pricing-calculator' ),
			'roll'  => __( 'Roll', 'advance-pricing-calculator' ),
			'sheet' => __( 'Sheet', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Clean waste % / pack values from a form.
	 *
	 * @param mixed $waste Waste %.
	 * @param mixed $pack  Pack unit.
	 * @param mixed $size  Pack size.
	 * @return array waste, pack, size (strings; '' = delete).
	 */
	protected static function clean_waste_input( $waste, $pack, $size ) {
		$waste = wc_format_decimal( wc_clean( wp_unslash( (string) $waste ) ) );
		$waste = ( '' === $waste || (float) $waste <= 0 ) ? '' : (string) min( 100, (float) $waste );
		$pack  = sanitize_key( wp_unslash( (string) $pack ) );
		$pack  = in_array( $pack, self::PACK_UNITS, true ) ? $pack : '';
		$size  = wc_format_decimal( wc_clean( wp_unslash( (string) $size ) ) );
		$size  = ( '' === $pack || '' === $size || (float) $size <= 0 ) ? '' : $size;
		return array( $waste, $pack, $size );
	}

	/**
	 * Save the product fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function save_product( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checks the product edit nonce before this action.
		foreach ( array( self::META_MIN, self::META_FEE, self::META_WEIGHT ) as $key ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$raw   = wc_clean( wp_unslash( $_POST[ $key ] ) );
			$value = self::META_WEIGHT === $key ? wc_format_decimal( $raw ) : wc_format_decimal( $raw, wc_get_price_decimals() );
			if ( '' === $value || (float) $value <= 0 ) {
				$product->delete_meta_data( $key );
			} else {
				$product->update_meta_data( $key, $value );
			}
		}
		if ( isset( $_POST[ self::META_WASTE ] ) || isset( $_POST[ self::META_PACK ] ) ) {
			list( $waste, $pack, $size ) = self::clean_waste_input(
				isset( $_POST[ self::META_WASTE ] ) ? $_POST[ self::META_WASTE ] : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in clean_waste_input().
				isset( $_POST[ self::META_PACK ] ) ? $_POST[ self::META_PACK ] : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in clean_waste_input().
				isset( $_POST[ self::META_PSIZE ] ) ? $_POST[ self::META_PSIZE ] : '' // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned in clean_waste_input().
			);
			$posted_pack = isset( $_POST[ self::META_PACK ] ) ? sanitize_key( wp_unslash( $_POST[ self::META_PACK ] ) ) : '';
			if ( '' !== $posted_pack && '' === $size ) {
				WC_Admin_Meta_Boxes::add_error( __( 'Round up to whole packs was not saved: enter a pack size.', 'advance-pricing-calculator' ) );
				$pack = '';
			}
			foreach ( array(
				self::META_WASTE => $waste,
				self::META_PACK  => $pack,
				self::META_PSIZE => $size,
			) as $key => $value ) {
				if ( '' === $value ) {
					$product->delete_meta_data( $key );
				} else {
					$product->update_meta_data( $key, $value );
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/*
	 * ------------------------------------------------------------------
	 * Admin: calculator.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Side box on the calculator editor.
	 */
	public static function add_meta_box() {
		add_meta_box( 'apc-extras', __( 'Extra charges', 'advance-pricing-calculator' ), array( __CLASS__, 'render_meta_box' ), APC_Calculator::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Box content.
	 *
	 * @param WP_Post $post Calculator.
	 */
	public static function render_meta_box( $post ) {
		$min     = get_post_meta( $post->ID, self::META_MIN, true );
		$fee     = get_post_meta( $post->ID, self::META_FEE, true );
		$formula = get_post_meta( $post->ID, self::META_WFORM, true );
		$symbol  = get_woocommerce_currency_symbol();
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<p>
			<label for="apc-extras-min"><?php /* translators: %s: currency symbol */ echo esc_html( sprintf( __( 'Minimum charge (%s)', 'advance-pricing-calculator' ), $symbol ) ); ?></label>
			<input type="text" class="widefat wc_input_price" id="apc-extras-min" name="apc_extras_min" value="<?php echo esc_attr( wc_format_localized_price( $min ) ); ?>" inputmode="decimal" aria-describedby="apc-extras-min-desc" />
			<span class="description" id="apc-extras-min-desc"><?php esc_html_e( 'Lowest price of one item.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<p>
			<label for="apc-extras-fee"><?php /* translators: %s: currency symbol */ echo esc_html( sprintf( __( 'Setup fee (%s)', 'advance-pricing-calculator' ), $symbol ) ); ?></label>
			<input type="text" class="widefat wc_input_price" id="apc-extras-fee" name="apc_extras_fee" value="<?php echo esc_attr( wc_format_localized_price( $fee ) ); ?>" inputmode="decimal" aria-describedby="apc-extras-fee-desc" />
			<span class="description" id="apc-extras-fee-desc"><?php esc_html_e( 'Charged once per cart line, whatever the quantity.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<p>
			<label for="apc-extras-weight"><?php /* translators: %s: store weight unit */ echo esc_html( sprintf( __( 'Weight formula (%s)', 'advance-pricing-calculator' ), get_option( 'woocommerce_weight_unit', 'kg' ) ) ); ?></label>
			<input type="text" class="widefat code" id="apc-extras-weight" name="apc_extras_weight_formula" value="<?php echo esc_attr( $formula ); ?>" placeholder="<?php esc_attr_e( 'e.g. Width * Height * 0.5', 'advance-pricing-calculator' ); ?>" aria-describedby="apc-extras-weight-desc" />
			<span class="description" id="apc-extras-weight-desc"><?php esc_html_e( 'Shipping weight of one item, using the field names. Empty = the product weight is used.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<?php
		$waste = get_post_meta( $post->ID, self::META_WASTE, true );
		$pack  = (string) get_post_meta( $post->ID, self::META_PACK, true );
		$size  = get_post_meta( $post->ID, self::META_PSIZE, true );
		$qty   = get_post_meta( $post->ID, self::META_QFORM, true );
		$unit  = get_post_meta( $post->ID, self::META_QUNIT, true );
		$needs = '' !== (string) $waste || '' !== $pack;
		?>
		<p class="apc-extras-waste">
			<label for="apc-extras-waste"><?php esc_html_e( 'Waste (%)', 'advance-pricing-calculator' ); ?></label>
			<input type="text" class="widefat" id="apc-extras-waste" name="apc_extras_waste" value="<?php echo esc_attr( wc_format_localized_decimal( $waste ) ); ?>" inputmode="decimal" aria-describedby="apc-extras-waste-desc" />
			<span class="description" id="apc-extras-waste-desc"><?php esc_html_e( 'Extra material for cuts, added to the quantity. Empty = no waste.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<p>
			<label for="apc-extras-pack"><?php esc_html_e( 'Round up to whole', 'advance-pricing-calculator' ); ?></label>
			<select class="widefat" id="apc-extras-pack" name="apc_extras_pack" aria-describedby="apc-extras-pack-desc">
				<?php foreach ( self::pack_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $pack, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="description" id="apc-extras-pack-desc"><?php esc_html_e( 'Sell whole packs only; the price is charged on the rounded quantity.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<p class="apc-extras-pack-size" <?php echo '' === $pack ? 'hidden' : ''; ?>>
			<label for="apc-extras-size"><?php esc_html_e( 'Pack size', 'advance-pricing-calculator' ); ?></label>
			<input type="text" class="widefat" id="apc-extras-size" name="apc_extras_pack_size" value="<?php echo esc_attr( wc_format_localized_decimal( $size ) ); ?>" inputmode="decimal" aria-describedby="apc-extras-size-desc" />
			<span class="description" id="apc-extras-size-desc"><?php esc_html_e( 'How much one pack covers, in the quantity unit.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<p class="apc-extras-qty" <?php echo $needs ? '' : 'hidden'; ?>>
			<label for="apc-extras-qty"><?php esc_html_e( 'Quantity formula', 'advance-pricing-calculator' ); ?></label>
			<input type="text" class="widefat code" id="apc-extras-qty" name="apc_extras_qty_formula" value="<?php echo esc_attr( $qty ); ?>" placeholder="<?php esc_attr_e( 'e.g. Width * Height', 'advance-pricing-calculator' ); ?>" aria-describedby="apc-extras-qty-desc" />
			<span class="description" id="apc-extras-qty-desc"><?php esc_html_e( 'What is measured, using the field names. Needed for waste and whole packs.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<p class="apc-extras-qty" <?php echo $needs ? '' : 'hidden'; ?>>
			<label for="apc-extras-unit"><?php esc_html_e( 'Quantity unit', 'advance-pricing-calculator' ); ?></label>
			<input type="text" class="widefat" id="apc-extras-unit" name="apc_extras_qty_unit" value="<?php echo esc_attr( $unit ); ?>" maxlength="20" placeholder="<?php esc_attr_e( 'e.g. m²', 'advance-pricing-calculator' ); ?>" aria-describedby="apc-extras-unit-desc" />
			<span class="description" id="apc-extras-unit-desc"><?php esc_html_e( 'Shown to the customer, for example m² or m.', 'advance-pricing-calculator' ); ?></span>
		</p>
		<?php
	}

	/**
	 * Save the box (after the config was saved, so the field names are current).
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save_calculator( $post_id, $post ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array(
			'apc_extras_min' => self::META_MIN,
			'apc_extras_fee' => self::META_FEE,
		) as $field => $meta ) {
			$value = isset( $_POST[ $field ] ) ? wc_format_decimal( wc_clean( wp_unslash( $_POST[ $field ] ) ), wc_get_price_decimals() ) : '';
			if ( '' === $value || (float) $value <= 0 ) {
				delete_post_meta( $post_id, $meta );
			} else {
				update_post_meta( $post_id, $meta, $value );
			}
		}

		$config = APC_Calculator::get_config( $post_id );
		$names  = $config ? wp_list_pluck( $config['fields'], 'name' ) : array();
		$errors = array();

		// Waste % and whole packs (sanitized in clean_waste_input()).
		list( $waste, $pack, $size ) = self::clean_waste_input(
			isset( $_POST['apc_extras_waste'] ) ? $_POST['apc_extras_waste'] : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			isset( $_POST['apc_extras_pack'] ) ? $_POST['apc_extras_pack'] : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			isset( $_POST['apc_extras_pack_size'] ) ? $_POST['apc_extras_pack_size'] : '' // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		);
		$posted_pack = isset( $_POST['apc_extras_pack'] ) ? sanitize_key( wp_unslash( $_POST['apc_extras_pack'] ) ) : '';
		if ( '' !== $posted_pack && '' === $size ) {
			$errors[] = __( 'Round up to whole packs was not saved: enter a pack size.', 'advance-pricing-calculator' );
			$pack     = '';
		}
		$qty = isset( $_POST['apc_extras_qty_formula'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['apc_extras_qty_formula'] ) ) ) : '';
		if ( '' !== $qty ) {
			$valid = APC_Formula::validate( $qty, $names );
			if ( true !== $valid ) {
				/* translators: %s: formula error */
				$errors[] = sprintf( __( 'The quantity formula was not saved: %s', 'advance-pricing-calculator' ), $valid );
				$qty      = (string) get_post_meta( $post_id, self::META_QFORM, true );
			}
		}
		// One message is enough when the posted formula was refused.
		if ( ( '' !== $waste || '' !== $pack ) && '' === $qty && ( ! isset( $valid ) || true === $valid ) ) {
			$errors[] = __( 'Waste and whole packs need a quantity formula (for example Width * Height).', 'advance-pricing-calculator' );
		}
		$unit = isset( $_POST['apc_extras_qty_unit'] ) ? substr( trim( sanitize_text_field( wp_unslash( $_POST['apc_extras_qty_unit'] ) ) ), 0, 20 ) : '';
		foreach ( array(
			self::META_WASTE => $waste,
			self::META_PACK  => $pack,
			self::META_PSIZE => $size,
			self::META_QFORM => $qty,
			self::META_QUNIT => $unit,
		) as $meta => $value ) {
			if ( '' === $value ) {
				delete_post_meta( $post_id, $meta );
			} else {
				update_post_meta( $post_id, $meta, $value );
			}
		}

		$formula = isset( $_POST['apc_extras_weight_formula'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['apc_extras_weight_formula'] ) ) ) : '';
		if ( '' === $formula ) {
			delete_post_meta( $post_id, self::META_WFORM );
		} else {
			$valid = APC_Formula::validate( $formula, array_merge( $names, array( 'price' ) ) );
			if ( true === $valid ) {
				update_post_meta( $post_id, self::META_WFORM, $formula );
			} else {
				// Keep the last valid formula; tell the merchant why.
				/* translators: %s: formula error */
				$errors[] = sprintf( __( 'The weight formula was not saved: %s', 'advance-pricing-calculator' ), $valid );
			}
		}
		if ( $errors ) {
			set_transient( self::ERROR_PREFIX . get_current_user_id() . '_' . $post_id, implode( "\n", $errors ), 60 );
		}
	}

	/**
	 * Weight formula error after saving.
	 */
	public static function calculator_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || APC_Calculator::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$key     = self::ERROR_PREFIX . get_current_user_id() . '_' . $post_id;
		$error   = $post_id ? get_transient( $key ) : false;
		if ( ! $error ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error">';
		foreach ( explode( "\n", (string) $error ) as $line ) {
			echo '<p>' . esc_html( $line ) . '</p>';
		}
		echo '</div>';
	}

	/*
	 * ------------------------------------------------------------------
	 * Cart.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Measured quantity + waste %, rounded up to whole packs.
	 *
	 * @param float $measured Measured quantity.
	 * @param array $set      waste, pack, size.
	 * @return array pct, measured, needed, pack, packs, charged, unit.
	 */
	protected static function round_quantity( $measured, $set ) {
		$needed  = $measured * ( 1 + $set['waste'] / 100 );
		$packs   = 0;
		$charged = $needed;
		if ( '' !== $set['pack'] && $set['size'] > 0 ) {
			// Round first so 6.6 / 2.2 (= 3.0000000004) stays 3 packs.
			$packs   = max( 1, (int) ceil( round( $needed / $set['size'], 6 ) ) );
			$charged = $packs * $set['size'];
		}
		return array(
			'pct'      => (float) $set['waste'],
			'measured' => round( $measured, 6 ),
			'needed'   => round( $needed, 6 ),
			'pack'     => '' !== $set['pack'] && $set['size'] > 0 ? $set['pack'] : '',
			'packs'    => $packs,
			'charged'  => round( $charged, 6 ),
			'unit'     => '',
		);
	}

	/**
	 * Readable pricing unit of a classic product (sq_ft -> sq ft).
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @return string
	 */
	protected static function classic_unit( $product_id, $type ) {
		$keys = array(
			'weight'             => array( '_ext_weight_output_meta', '_ext_weight_unit_meta' ),
			'area'               => array( '_ext_area_output_meta', '_ext_area_unit_meta' ),
			'length'             => array( '_ext_length_output_meta', '_ext_length_unit_meta' ),
			'incremental_length' => array( '_ext_incremental_length_output_unit_meta', '_ext_incremental_length_unit_meta' ),
			'volume'             => array( '_ext_volume_output_meta', '_ext_volume_unit_meta' ),
			'area_lw'            => array( '_ext_area_lw_unit_meta' ),
			'wall'               => array( '_ext_wall_unit_meta' ),
			'volumeadv'          => array( '_ext_volumeadv_unit_meta', '_ext_volume_unit_meta' ),
			'boxtiles'           => array( '_ext_boxtiles_unit_meta' ),
		);
		foreach ( isset( $keys[ $type ] ) ? $keys[ $type ] : array() as $key ) {
			$unit = (string) get_post_meta( $product_id, $key, true );
			if ( '' !== $unit ) {
				return trim( str_replace( '_', ' ', $unit ) );
			}
		}
		return '';
	}

	/**
	 * Waste / whole packs of a classic measurement item, priced with the measurement engine.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @param array  $item       Cart item.
	 * @param bool   $is_simple  Simple (true) or variable (false) product.
	 * @param array  $set        Settings.
	 * @return array|null Waste data with 'price' (one item), or null.
	 */
	protected static function classic_waste( $product_id, $type, $item, $is_simple, $set ) {
		if ( 'boxtiles' === $type ) {
			// Box tiles already sell whole boxes; waste is added to the entered area before counting boxes.
			$box_area = (float) get_post_meta( $product_id, '_ext_boxtiles_totalarea_covered', true );
			if ( ! $is_simple || ! $set['waste'] || $box_area <= 0 || empty( $item['apc_box_area'] ) ) {
				return null;
			}
			$waste          = self::round_quantity(
				(float) $item['apc_box_area'],
				array(
					'waste' => $set['waste'],
					'pack'  => 'box',
					'size'  => $box_area,
				)
			);
			$waste['price'] = $box_area * (float) get_post_meta( $product_id, '_ext_boxtiles_persqft', true ) * $waste['packs'];
			$waste['boxes'] = $waste['packs'];
			$waste['unit']  = self::classic_unit( $product_id, $type );
			return $waste;
		}

		$measured = $is_simple ? APC_Price_Engine::simple_quantity( $product_id, $type, $item ) : APC_Price_Engine::variable_quantity( $product_id, $type, $item );
		if ( null === $measured || (float) $measured <= 0 ) {
			return null;
		}
		$waste   = self::round_quantity( (float) $measured, $set );
		$charged = $waste['charged'];

		if ( ! $is_simple ) {
			$waste['price'] = $charged * APC_Price_Engine::variation_unit_price( $product_id, $item['variation_id'], $charged );
		} elseif ( APC_Price_Engine::is_single_value_type( $type ) ) {
			$waste['price'] = $charged * APC_Price_Engine::simple_unit_price( $product_id, $charged );
		} else {
			// Area L×W, room walls, volume L×W×H: same rate choice as the cart (range, else fallback price, else 1).
			$range   = APC_Price_Engine::find_range( $product_id, $charged );
			$minimum = (float) get_post_meta( $product_id, '_pc_minimum_price', true );
			if ( null !== $range ) {
				$rate = '' !== (string) $range['sale_price_per_unit'] ? (float) $range['sale_price_per_unit'] : (float) $range['price_per_unit'];
			} else {
				$rate = $minimum ? $minimum : 1.0;
			}
			$waste['price'] = $charged * $rate;
		}
		$waste['unit'] = self::classic_unit( $product_id, $type );
		return $waste;
	}

	/**
	 * Waste / whole packs of a formula calculator item.
	 * The price formula is run again with the measured field scaled to the rounded quantity,
	 * so fixed amounts in the formula (setup, options) are not multiplied.
	 *
	 * @param array $config Calculator config.
	 * @param array $set    Settings.
	 * @param array $values Field values (name => number).
	 * @param float $base   Product / variation price (formula variable `price`).
	 * @return array|null Waste data with 'price' (null = scale the item price by 'factor') and 'values'.
	 */
	protected static function formula_waste( $config, $set, $values, $base ) {
		try {
			$measured = APC_Formula::evaluate( $set['qty'], $values );
		} catch ( APC_Formula_Error $e ) {
			return null;
		}
		if ( $measured <= 0 ) {
			return null;
		}
		$waste           = self::round_quantity( $measured, $set );
		$waste['unit']   = $set['unit'];
		$waste['factor'] = $waste['charged'] / $measured;
		$waste['price']  = null;
		$waste['values'] = $values;

		$types = wp_list_pluck( $config['fields'], 'type', 'name' );
		try {
			foreach ( APC_Formula::variables( $set['qty'] ) as $name ) {
				if ( ! isset( $types[ $name ], $values[ $name ] ) || ! in_array( $types[ $name ], array( 'number', 'slider' ), true ) || ! $values[ $name ] ) {
					continue;
				}
				$scaled          = $values;
				$scaled[ $name ] = $values[ $name ] * $waste['factor'];
				if ( abs( APC_Formula::evaluate( $set['qty'], $scaled ) - $waste['charged'] ) <= 0.000001 * max( 1, $waste['charged'] ) ) {
					$waste['price']  = APC_Calculator::price( $config, $scaled, $base );
					$waste['values'] = $scaled;
					break;
				}
			}
		} catch ( APC_Formula_Error $e ) {
			$waste['price'] = null;
		}
		return $waste;
	}

	/**
	 * Settings and measured values that apply to a cart item.
	 *
	 * @param array $item Cart item.
	 * @return array|null min, fee, weight (per item, or null = unchanged), waste (array or null).
	 */
	protected static function item_rules( $item ) {
		$product_id = isset( $item['product_id'] ) ? absint( $item['product_id'] ) : 0;
		if ( ! $product_id || empty( $item['data'] ) || ! is_a( $item['data'], 'WC_Product' ) ) {
			return null;
		}

		// Formula calculator.
		if ( ! empty( $item['apc']['id'] ) ) {
			$id   = absint( $item['apc']['id'] );
			$set  = self::calculator_settings( $id );
			$rule = array(
				'min'    => $set['min'],
				'fee'    => $set['fee'],
				'weight' => null,
				'waste'  => null,
			);
			if ( '' === $set['formula'] && ! self::has_waste( $set ) ) {
				return $rule;
			}
			$config = APC_Calculator::get_config( $id );
			if ( ! $config ) {
				return $rule;
			}
			list( $values, , $errors ) = APC_Calculator::read_values( $config, isset( $item['apc']['input'] ) ? (array) $item['apc']['input'] : array() );
			if ( $errors ) {
				return $rule;
			}
			$base = isset( $item['apc_base'] ) ? (float) $item['apc_base'] : 0.0;
			if ( self::has_waste( $set ) ) {
				$rule['waste'] = self::formula_waste( $config, $set, $values, $base );
				if ( $rule['waste'] ) {
					$values = $rule['waste']['values'];
					unset( $rule['waste']['values'] );
				}
			}
			if ( '' !== $set['formula'] ) {
				$values['price'] = $base;
				try {
					$rule['weight'] = max( 0, APC_Formula::evaluate( $set['formula'], $values ) );
				} catch ( APC_Formula_Error $e ) {
					$rule['weight'] = null;
				}
			}
			return $rule;
		}

		// Classic measurement product (simple or variable).
		$is_simple   = ! empty( $item['pc_product_type'] ) && 'price_calculator' === $item['data']->get_type();
		$is_variable = ! empty( $item['pcv_product_type'] ) && ! empty( $item['variation_id'] );
		if ( ( ! $is_simple && ! $is_variable ) || ! self::is_classic( $product_id ) ) {
			return null;
		}
		$set  = self::classic_settings( $product_id );
		$type = (string) get_post_meta( $product_id, '_pc_measurement_type', true );
		$rule = array(
			'min'    => $set['min'],
			'fee'    => $set['fee'],
			'weight' => null,
			'waste'  => self::has_waste( $set ) ? self::classic_waste( $product_id, $type, $item, $is_simple, $set ) : null,
		);
		if ( $set['weight'] > 0 ) {
			if ( $rule['waste'] ) {
				// Whole packs are shipped: weight of the charged quantity.
				$quantity = 'boxtiles' === $type ? $rule['waste']['packs'] : $rule['waste']['charged'];
			} else {
				$quantity = $is_simple ? APC_Price_Engine::simple_quantity( $product_id, $type, $item ) : APC_Price_Engine::variable_quantity( $product_id, $type, $item );
			}
			if ( null !== $quantity ) {
				$rule['weight'] = max( 0, (float) $quantity ) * $set['weight'];
			}
		}
		return $rule;
	}

	/**
	 * Apply waste / whole packs, minimum charge, setup fee and weight to one cart item.
	 * The base price is the server price set by the calculator code; extras are never added twice.
	 *
	 * @param array $item Cart item.
	 * @return array
	 */
	protected static function apply( $item ) {
		unset( $item['apc_extras'] );
		$rule = self::item_rules( $item );
		if ( null === $rule || ( ! $rule['min'] && ! $rule['fee'] && null === $rule['weight'] && empty( $rule['waste'] ) ) ) {
			return $item;
		}
		$product = $item['data'];

		if ( null !== $rule['weight'] ) {
			$product->set_weight( wc_format_decimal( $rule['weight'], 4 ) );
		}

		if ( null === self::$bases ) {
			self::$bases = new SplObjectStorage();
		}
		$current = (float) $product->get_price( 'edit' );
		$base    = $current;
		if ( self::$bases->contains( $product ) ) {
			list( $old_base, $applied ) = self::$bases[ $product ];
			// Price still the one set here: nothing re-priced it since, so reuse the base.
			if ( abs( $current - $applied ) < 0.000001 ) {
				$base = $old_base;
			}
		}

		$extras = array(
			'base'        => $base,
			'min'         => $rule['min'],
			'min_applied' => false,
			'fee'         => 0.0,
			'weight'      => $rule['weight'],
		);

		// Waste / whole packs: price of the rounded quantity, from the same engine.
		$unit  = $base;
		$waste = $rule['waste'];
		if ( $waste ) {
			$unit = null !== $waste['price'] ? (float) $waste['price'] : 0.0;
			if ( $unit <= 0 && ! isset( $waste['boxes'] ) && $waste['measured'] > 0 ) {
				// No rate for the rounded quantity (for example outside every range): scale the item price instead.
				$unit = $base * ( $waste['charged'] / $waste['measured'] );
			}
			if ( isset( $waste['boxes'] ) ) {
				// Box tiles: the box count recorded with the item (cart, order, stock) includes the waste.
				$item['pc_quantity_needed'] = $waste['boxes'];
			}
			unset( $waste['price'], $waste['factor'], $waste['boxes'] );
			$waste['total'] = $unit;
			$extras['waste'] = $waste;
		}

		if ( $unit > 0 && ( $rule['min'] || $rule['fee'] || $waste ) ) {
			$quantity = max( 1, (float) ( isset( $item['quantity'] ) ? $item['quantity'] : 1 ) );
			if ( $rule['min'] && $unit < $rule['min'] ) {
				$unit                  = $rule['min'];
				$extras['min_applied'] = true;
			}
			$extras['fee'] = $rule['fee'];
			$price         = ( $unit * $quantity + $rule['fee'] ) / $quantity;
			$product->set_price( $price );
			$product->set_regular_price( $price );
			$product->set_sale_price( '' );
			self::$bases[ $product ] = array( $base, (float) $product->get_price( 'edit' ) );
		}

		$item['apc_extras'] = $extras;
		return $item;
	}

	/**
	 * New item / item from session.
	 *
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function cart_item( $item ) {
		return is_array( $item ) ? self::apply( $item ) : $item;
	}

	/**
	 * Before totals: quantities may have changed and other code may have re-priced the items.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function before_calculate_totals( $cart ) {
		if ( ! is_a( $cart, 'WC_Cart' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $key => $item ) {
			$cart->cart_contents[ $key ] = self::apply( $item );
		}
	}

	/**
	 * Plain price text.
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	protected static function price_text( $amount ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Plain weight text of one item ("6 kg").
	 *
	 * @param float $weight Weight in the store unit.
	 * @return string
	 */
	protected static function weight_text( $weight ) {
		return html_entity_decode( wp_strip_all_tags( wc_format_weight( (float) wc_format_decimal( $weight, 4 ) ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Cart / checkout lines.
	 *
	 * @param array $item_data Lines.
	 * @param array $item      Cart item.
	 * @return array
	 */
	public static function item_data( $item_data, $item ) {
		if ( empty( $item['apc_extras'] ) ) {
			return $item_data;
		}
		$extras = $item['apc_extras'];
		if ( ! empty( $extras['waste'] ) ) {
			$text        = self::waste_text( $extras['waste'] );
			$item_data[] = array(
				'key'     => __( 'You need', 'advance-pricing-calculator' ),
				'value'   => $text,
				'display' => esc_html( $text ),
			);
		}
		if ( ! empty( $extras['min_applied'] ) ) {
			$item_data[] = array(
				'key'     => __( 'Minimum charge', 'advance-pricing-calculator' ),
				'value'   => self::price_text( $extras['min'] ),
				'display' => esc_html( self::price_text( $extras['min'] ) ),
			);
		}
		if ( ! empty( $extras['fee'] ) ) {
			$item_data[] = array(
				'key'     => __( 'Setup fee', 'advance-pricing-calculator' ),
				'value'   => self::price_text( $extras['fee'] ),
				'display' => esc_html( self::price_text( $extras['fee'] ) ),
			);
		}
		if ( isset( $extras['weight'] ) && null !== $extras['weight'] ) {
			$item_data[] = array(
				'key'     => __( 'Shipping weight', 'advance-pricing-calculator' ),
				'value'   => self::weight_text( $extras['weight'] ),
				'display' => esc_html( self::weight_text( $extras['weight'] ) ),
			);
		}
		return $item_data;
	}

	/**
	 * Order line meta.
	 *
	 * @param WC_Order_Item_Product $order_item Order item.
	 * @param string                $key        Cart item key.
	 * @param array                 $values     Cart item.
	 */
	public static function order_line_item( $order_item, $key, $values ) {
		if ( empty( $values['apc_extras'] ) ) {
			return;
		}
		$extras = $values['apc_extras'];
		if ( ! empty( $extras['waste'] ) ) {
			$order_item->add_meta_data( __( 'You need', 'advance-pricing-calculator' ), self::waste_text( $extras['waste'] ), true );
			$order_item->add_meta_data( '_apc_waste', $extras['waste'], true );
		}
		if ( ! empty( $extras['min_applied'] ) ) {
			$order_item->add_meta_data( __( 'Minimum charge', 'advance-pricing-calculator' ), self::price_text( $extras['min'] ), true );
		}
		if ( ! empty( $extras['fee'] ) ) {
			$order_item->add_meta_data( __( 'Setup fee', 'advance-pricing-calculator' ), self::price_text( $extras['fee'] ), true );
			$order_item->add_meta_data( '_apc_setup_fee', wc_format_decimal( $extras['fee'] ), true );
		}
		if ( isset( $extras['weight'] ) && null !== $extras['weight'] ) {
			$order_item->add_meta_data( __( 'Shipping weight', 'advance-pricing-calculator' ), self::weight_text( $extras['weight'] ), true );
			$order_item->add_meta_data( '_apc_weight', wc_format_decimal( $extras['weight'], 4 ), true );
		}
	}

	/**
	 * Hide internal order meta.
	 *
	 * @param array $keys Keys.
	 * @return array
	 */
	public static function hidden_meta( $keys ) {
		$keys[] = '_apc_setup_fee';
		$keys[] = '_apc_weight';
		$keys[] = '_apc_waste';
		return $keys;
	}

	/*
	 * ------------------------------------------------------------------
	 * Product page.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Lines under the total (filled by pricing-extras.js).
	 *
	 * @param float  $min    Minimum charge.
	 * @param float  $fee    Setup fee.
	 * @param string $source Where the total is shown: classic or formula.
	 * @param int    $waste  Product ID when waste / whole packs are on (server preview), else 0.
	 * @param bool   $boxes  Box tiles product (length / width are copied for the server).
	 */
	protected static function render_box( $min, $fee, $source, $waste = 0, $boxes = false ) {
		if ( ! $min && ! $fee && ! $waste ) {
			return;
		}
		$data = array(
			'min'    => $min,
			'fee'    => $fee,
			'source' => $source,
			'waste'  => $waste,
		);
		?>
		<div class="apc-extras" data-apc-extras="<?php echo esc_attr( wp_json_encode( $data ) ); ?>" aria-live="polite" hidden>
			<?php if ( $boxes ) : ?>
				<input type="hidden" name="apc_box_length" value="" />
				<input type="hidden" name="apc_box_width" value="" />
			<?php endif; ?>
			<p class="apc-extras__line apc-extras__waste" hidden></p>
			<p class="apc-extras__line apc-extras__min" hidden></p>
			<p class="apc-extras__line apc-extras__fee" hidden></p>
			<p class="apc-extras__line apc-extras__total" hidden></p>
		</div>
		<?php
	}

	/**
	 * Classic simple measurement product.
	 */
	public static function classic_box() {
		global $product;
		if ( ! $product || 'price_calculator' !== $product->get_type() || ! self::is_classic( $product->get_id() ) ) {
			return;
		}
		$id    = $product->get_id();
		$set   = self::classic_settings( $id );
		$boxes = 'boxtiles' === get_post_meta( $id, '_pc_measurement_type', true );
		// Box tiles already sell whole boxes: only waste applies there.
		$waste = $boxes ? $set['waste'] > 0 : self::has_waste( $set );
		self::render_box( $set['min'], $set['fee'], 'classic', $waste ? $id : 0, $boxes && $waste );
	}

	/**
	 * Classic variable measurement product.
	 */
	public static function variable_box() {
		global $product;
		if ( ! $product || ! $product->is_type( 'variable' ) || ! self::is_classic( $product->get_id() ) ) {
			return;
		}
		$id  = $product->get_id();
		$set = self::classic_settings( $id );
		$box = 'boxtiles' === get_post_meta( $id, '_pc_measurement_type', true );
		self::render_box( $set['min'], $set['fee'], 'classic', ! $box && self::has_waste( $set ) ? $id : 0 );
	}

	/**
	 * Formula calculator box.
	 *
	 * @param int        $id      Calculator ID.
	 * @param array      $config  Config.
	 * @param WC_Product $product Product.
	 */
	public static function calculator_box( $id, $config = array(), $product = null ) {
		$set = self::calculator_settings( $id );
		$pid = is_a( $product, 'WC_Product' ) ? $product->get_id() : 0;
		self::render_box( $set['min'], $set['fee'], 'formula', self::has_waste( $set ) ? $pid : 0 );
	}

	/**
	 * Script + style on product pages that have extras.
	 */
	public static function enqueue() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return;
		}
		$has = false;
		if ( self::is_classic( $product->get_id() ) ) {
			$set = self::classic_settings( $product->get_id() );
			$has = $set['min'] || $set['fee'] || self::has_waste( $set );
		} elseif ( class_exists( 'APC_Calculator' ) ) {
			$id = absint( APC_Calculator::for_product( $product ) );
			if ( $id ) {
				$set = self::calculator_settings( $id );
				$has = $set['min'] || $set['fee'] || self::has_waste( $set );
			}
		}
		if ( ! $has ) {
			return;
		}

		$url = PC_PCALCULATOR_INVOICES_URL . 'assets/modules/';
		$dir = PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/';
		$ver = static function ( $file ) use ( $dir ) {
			return PC_PCALCULATOR_VERSION . '.' . ( file_exists( $dir . $file ) ? filemtime( $dir . $file ) : '0' );
		};
		$decode = static function ( $text ) {
			return html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
		};
		wp_enqueue_style( 'apc-pricing-extras', $url . 'pricing-extras.css', array(), $ver( 'pricing-extras.css' ) );
		wp_enqueue_script( 'apc-pricing-extras', $url . 'pricing-extras.js', array( 'jquery' ), $ver( 'pricing-extras.js' ), true );
		wp_localize_script(
			'apc-pricing-extras',
			'apcPricingExtras',
			array(
				'currency' => array(
					'symbol'   => $decode( get_woocommerce_currency_symbol() ),
					'format'   => $decode( get_woocommerce_price_format() ),
					'decimals' => wc_get_price_decimals(),
					'decimal'  => wc_get_price_decimal_separator(),
					'thousand' => wc_get_price_thousand_separator(),
				),
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'action'   => self::AJAX_ACTION,
				'i18n'     => array(
					/* translators: %s: total price */
					'wasteTotal' => __( 'Total with waste: %s', 'advance-pricing-calculator' ),
					/* translators: %s: minimum charge */
					'min'   => __( 'Minimum charge %s applies', 'advance-pricing-calculator' ),
					/* translators: %s: setup fee */
					'fee'   => __( '+ %s setup fee (once per order line)', 'advance-pricing-calculator' ),
					/* translators: %s: total price */
					'total' => __( 'Total with charges: %s', 'advance-pricing-calculator' ),
				),
			)
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Waste / whole packs: box tiles area, product page preview, admin toggles.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Box tiles: keep the entered area with the item, so waste can be added before counting boxes.
	 * The template does not post length / width, so pricing-extras.js copies them to apc_box_length / apc_box_width.
	 *
	 * @param array $data       Cart item data.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public static function add_cart_item_data( $data, $product_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- WooCommerce add to cart has no nonce; values are cast to numbers.
		if ( ! is_array( $data ) || 'pc_boxtiles_product' !== ( isset( $data['pc_product_type'] ) ? $data['pc_product_type'] : '' ) || ! isset( $_REQUEST['apc_box_length'], $_REQUEST['apc_box_width'] ) ) {
			return $data;
		}
		$set = self::classic_settings( $product_id );
		if ( ! $set['waste'] ) {
			return $data;
		}
		$length = (float) wc_format_decimal( wc_clean( wp_unslash( $_REQUEST['apc_box_length'] ) ) );
		$width  = (float) wc_format_decimal( wc_clean( wp_unslash( $_REQUEST['apc_box_width'] ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( $length <= 0 || $width <= 0 ) {
			return $data;
		}
		// Same unit conversion as the box tiles calculator (front-end.js).
		$area   = $length * $width;
		$l_unit = (string) get_post_meta( $product_id, '_ext_boxtiles_length_unit_meta', true );
		$w_unit = (string) get_post_meta( $product_id, '_ext_boxtiles_width_unit_meta', true );
		$p_unit = (string) get_post_meta( $product_id, '_ext_boxtiles_unit_meta', true );
		if ( 'm' === $l_unit && 'm' === $w_unit && 'sq_ft' === $p_unit ) {
			$area *= 10.7639;
		} elseif ( 'ft' === $l_unit && 'ft' === $w_unit && 'sq_m' === $p_unit ) {
			$area *= 0.09290304;
		}
		$data['apc_box_area'] = round( $area, 6 );
		return $data;
	}

	/**
	 * Customer text of the quantity with waste ("7 boxes (15.4 m² incl. 10% waste)").
	 *
	 * @param array $waste Waste data (pct, needed, pack, packs, unit).
	 * @return string
	 */
	protected static function waste_text( $waste ) {
		$amount = wc_format_localized_decimal( wc_format_decimal( $waste['needed'], 2, true ) );
		$amount = '' !== (string) $waste['unit'] ? $amount . ' ' . $waste['unit'] : $amount;
		$pct    = wc_format_localized_decimal( wc_format_decimal( $waste['pct'], 2, true ) );
		if ( ! empty( $waste['pack'] ) && $waste['packs'] > 0 ) {
			$count = number_format_i18n( $waste['packs'] );
			if ( 'roll' === $waste['pack'] ) {
				/* translators: %s: number of rolls */
				$packs = sprintf( _n( '%s roll', '%s rolls', $waste['packs'], 'advance-pricing-calculator' ), $count );
			} elseif ( 'sheet' === $waste['pack'] ) {
				/* translators: %s: number of sheets */
				$packs = sprintf( _n( '%s sheet', '%s sheets', $waste['packs'], 'advance-pricing-calculator' ), $count );
			} else {
				/* translators: %s: number of boxes */
				$packs = sprintf( _n( '%s box', '%s boxes', $waste['packs'], 'advance-pricing-calculator' ), $count );
			}
			if ( $waste['pct'] > 0 ) {
				/* translators: 1: packs (7 boxes), 2: quantity with unit (15.4 m²), 3: waste percent */
				return sprintf( __( '%1$s (%2$s incl. %3$s%% waste)', 'advance-pricing-calculator' ), $packs, $amount, $pct );
			}
			/* translators: 1: packs (7 boxes), 2: quantity with unit (15.4 m²) */
			return sprintf( __( '%1$s (%2$s)', 'advance-pricing-calculator' ), $packs, $amount );
		}
		/* translators: 1: quantity with unit (15.4 m²), 2: waste percent */
		return sprintf( __( '%1$s (incl. %2$s%% waste)', 'advance-pricing-calculator' ), $amount, $pct );
	}

	/**
	 * Product page preview: the item is built with the same add to cart filters as the real cart,
	 * so the shown quantity and price come from the server code that charges it. Read only, no cart change.
	 */
	public static function ajax_preview() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Public read-only price preview (works with page cache); nothing is saved.
		$product_id   = isset( $_POST['apc_extras_product'] ) ? absint( wp_unslash( $_POST['apc_extras_product'] ) ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$parent = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $parent ) {
			wp_send_json_error();
		}
		$product = $variation_id ? wc_get_product( $variation_id ) : $parent;
		if ( ! $product || ( $variation_id && $product->get_parent_id() !== $product_id ) ) {
			wp_send_json_error();
		}

		$notices = function_exists( 'wc_get_notices' ) && WC()->session ? wc_get_notices() : null;
		/** This filter is documented in woocommerce/includes/class-wc-cart.php */
		$data = (array) apply_filters( 'woocommerce_add_cart_item_data', array(), $product_id, $variation_id, 1 );
		$item = array_merge(
			$data,
			array(
				'key'          => 'apc-extras-preview',
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				'variation'    => array(),
				'quantity'     => 1,
				'data'         => $product,
			)
		);
		/** This filter is documented in woocommerce/includes/class-wc-cart.php */
		$item = apply_filters( 'woocommerce_add_cart_item', $item, 'apc-extras-preview' );
		if ( null !== $notices ) {
			wc_set_notices( $notices );
		}

		if ( empty( $item['apc_extras']['waste'] ) ) {
			wp_send_json_success( array( 'line' => '' ) );
		}
		$waste = $item['apc_extras']['waste'];
		wp_send_json_success(
			array(
				/* translators: %s: quantity with waste, e.g. 7 boxes (15.4 m² incl. 10% waste) */
				'line'  => sprintf( __( 'You need %s', 'advance-pricing-calculator' ), self::waste_text( $waste ) ),
				'total' => (float) wc_format_decimal( $waste['total'], wc_get_price_decimals() ),
			)
		);
	}

	/**
	 * Dependent fields on the product and calculator edit screens.
	 *
	 * @param string $hook Admin page.
	 */
	public static function admin_enqueue( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, array( 'product', APC_Calculator::POST_TYPE ), true ) ) {
			return;
		}
		$script = "jQuery( function ( $ ) {
	function sync() {
		var pack = $( '#_apc_pack_unit, #apc-extras-pack' ).val();
		var waste = $.trim( $( '#_apc_waste_pct, #apc-extras-waste' ).val() || '' );
		$( '.apc-extras-pack-size' ).toggleClass( 'hidden', ! pack ).prop( 'hidden', ! pack );
		$( 'p.apc-extras-qty' ).prop( 'hidden', ! pack && ( '' === waste || ! ( parseFloat( waste.replace( ',', '.' ) ) > 0 ) ) );
	}
	$( document ).on( 'change input', '#_apc_pack_unit, #apc-extras-pack, #_apc_waste_pct, #apc-extras-waste', sync );
	sync();
} );";
		wp_add_inline_script( 'jquery-core', $script );
	}
}

APC_Pricing_Extras::init();
