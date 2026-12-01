<?php
/**
 * Edit from cart: an "Edit" link on calculator items in the classic and block cart opens the product
 * page with the measurements already filled in; "Update cart" replaces that cart line in place.
 *
 * Off by default (WooCommerce > Settings > Price Calculator > Cart).
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Cart_Edit {

	const OPTION_ENABLED = 'apc_cart_edit_enabled';
	const OPTION_TEXT    = 'apc_cart_edit_link_text';
	const QUERY_KEY      = 'apc_edit';
	const RAW_KEY        = 'apc_edit_raw';
	const NONCE_PREFIX   = 'apc_cart_edit_';

	/**
	 * Cart item being edited on the current product page.
	 *
	 * @var array|null Array( key, item ) or null.
	 */
	protected static $editing = null;

	/**
	 * Classic cart row whose meta is being printed.
	 *
	 * @var string
	 */
	protected static $row_key = '';

	/**
	 * Hidden fields already printed in the form.
	 *
	 * @var bool
	 */
	protected static $fields_printed = false;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'apc_settings_sections', array( __CLASS__, 'settings_section' ) );
		add_filter( 'apc_settings_fields_cart', array( __CLASS__, 'settings_fields' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_enqueue' ) );

		if ( ! self::enabled() ) {
			return;
		}

		// Remember what the customer typed (measurement fields without a name, fraction selects).
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'store_raw_fields' ), 40, 3 );

		// Classic cart link (under the item meta).
		add_action( 'woocommerce_after_cart_item_name', array( __CLASS__, 'classic_row_start' ), 99, 2 );
		add_action( 'woocommerce_after_template_part', array( __CLASS__, 'classic_after_item_data' ), 10, 4 );

		// Classic mini cart (header widget).
		add_filter( 'woocommerce_widget_cart_item_quantity', array( __CLASS__, 'mini_cart_link' ), 99, 3 );

		// Block cart link (Store API item data).
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'store_api_item_data' ), 999, 2 );

		// Product page in edit mode.
		add_action( 'wp', array( __CLASS__, 'detect_edit_mode' ) );
		add_action( 'woocommerce_before_single_product', array( __CLASS__, 'edit_notice' ), 20 );
		add_action( 'pc_before_add_to_cart_button', array( __CLASS__, 'hidden_fields' ), 99 );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'hidden_fields' ), 99 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( __CLASS__, 'button_text' ), 99, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		// Replace the original line: out of the cart while validating, new line in its place after adding.
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'stash_item' ), 1, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validation_done' ), PHP_INT_MAX );
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'replace_item' ), 5, 6 );
		add_action( 'wp_loaded', array( __CLASS__, 'restore' ), 21 );
		add_action( 'shutdown', array( __CLASS__, 'restore' ), 1 );
		add_filter( 'woocommerce_add_to_cart_redirect', array( __CLASS__, 'redirect' ), 99, 2 );
		add_filter( 'wc_add_to_cart_message_html', array( __CLASS__, 'message' ), 99, 3 );
	}

	/**
	 * Feature switched on.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return 'yes' === APC_Settings::get( self::OPTION_ENABLED, 'no' );
	}

	/**
	 * Link text.
	 *
	 * @return string
	 */
	public static function link_text() {
		$text = trim( (string) APC_Settings::get( self::OPTION_TEXT, '' ) );
		return '' === $text ? __( 'Edit', 'advance-pricing-calculator' ) : $text;
	}

	/*
	 * ------------------------------------------------------------------
	 * Settings.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Add the "Cart" section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings_section( $sections ) {
		$sections['cart'] = __( 'Cart', 'advance-pricing-calculator' );
		return $sections;
	}

	/**
	 * Fields of the "Cart" section.
	 *
	 * @param array $fields Fields.
	 * @return array
	 */
	public static function settings_fields( $fields ) {
		return array_merge(
			(array) $fields,
			array(
				array(
					'title' => __( 'Cart', 'advance-pricing-calculator' ),
					'type'  => 'title',
					'desc'  => __( 'Options for measurement and calculator items in the cart.', 'advance-pricing-calculator' ),
					'id'    => 'apc_cart_options',
				),
				array(
					'title'    => __( 'Edit from cart', 'advance-pricing-calculator' ),
					'desc'     => __( 'Let customers edit measurements from the cart', 'advance-pricing-calculator' ),
					'desc_tip' => __( 'Shows a link under calculator items in the cart. It opens the product page with the entered values filled in; "Update cart" replaces the item and keeps its place and quantity.', 'advance-pricing-calculator' ),
					'id'       => self::OPTION_ENABLED,
					'type'     => 'checkbox',
					'default'  => 'no',
				),
				array(
					'title'       => __( 'Link text', 'advance-pricing-calculator' ),
					'desc_tip'    => __( 'Text of the link shown under the item in the cart.', 'advance-pricing-calculator' ),
					'id'          => self::OPTION_TEXT,
					'type'        => 'text',
					'default'     => __( 'Edit', 'advance-pricing-calculator' ),
					'placeholder' => __( 'Edit', 'advance-pricing-calculator' ),
					'css'         => 'width:350px;max-width:100%;',
				),
				array(
					'type' => 'sectionend',
					'id'   => 'apc_cart_options',
				),
			)
		);
	}

	/**
	 * Show "Link text" only while the feature is ticked.
	 *
	 * @param string $hook Admin page.
	 */
	public static function admin_enqueue( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen check only.
		if ( 'woocommerce_page_wc-settings' !== $hook || ! isset( $_GET['tab'], $_GET['section'] ) || APC_Settings::TAB !== $_GET['tab'] || 'cart' !== $_GET['section'] ) {
			return;
		}
		wp_add_inline_script(
			'jquery-core',
			'jQuery(function($){var c=$("#' . self::OPTION_ENABLED . '"),r=$("#' . self::OPTION_TEXT . '").closest("tr");function t(){r.toggle(c.is(":checked"));}c.on("change",t);t();});'
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Which cart items can be edited.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Is this a calculator / measurement cart item.
	 *
	 * @param array $item Cart item.
	 * @return bool
	 */
	public static function is_editable( $item ) {
		if ( empty( $item['product_id'] ) || empty( $item['data'] ) || ! is_a( $item['data'], 'WC_Product' ) ) {
			return false;
		}
		if ( ! empty( $item['apc']['id'] ) ) {
			return true;
		}
		if ( ! empty( $item['pc_product_type'] ) && 'price_calculator' === $item['data']->get_type() ) {
			return true;
		}
		return ! empty( $item['pcv_product_type'] ) && ! empty( $item['variation_id'] );
	}

	/**
	 * Product page URL that edits a cart item.
	 *
	 * @param string $key  Cart item key.
	 * @param array  $item Cart item.
	 * @return string
	 */
	public static function edit_url( $key, $item ) {
		$args = array(
			self::QUERY_KEY => $key,
			'_wpnonce'      => wp_create_nonce( self::NONCE_PREFIX . $key ),
		);
		// Pre-select the same variation (WooCommerce reads attribute_* from the request).
		if ( ! empty( $item['variation'] ) && is_array( $item['variation'] ) ) {
			foreach ( $item['variation'] as $attribute => $value ) {
				if ( 0 === strpos( (string) $attribute, 'attribute_' ) && '' !== (string) $value ) {
					$args[ sanitize_title( $attribute ) ] = rawurlencode( (string) $value );
				}
			}
		}
		return add_query_arg( $args, get_permalink( $item['product_id'] ) );
	}

	/**
	 * Link HTML.
	 *
	 * @param string $key  Cart item key.
	 * @param array  $item Cart item.
	 * @return string
	 */
	protected static function link_html( $key, $item ) {
		return '<a class="apc-cart-edit" href="' . esc_url( self::edit_url( $key, $item ) ) . '">' . esc_html( self::link_text() ) . '</a>';
	}

	/*
	 * ------------------------------------------------------------------
	 * Classic cart.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Remember the row, the link is printed right after its meta list.
	 *
	 * @param array  $item Cart item.
	 * @param string $key  Cart item key.
	 */
	public static function classic_row_start( $item, $key ) {
		self::$row_key = '';
		if ( ! self::is_editable( $item ) ) {
			return;
		}
		// Items without meta lines get the link here (no meta template will be loaded).
		$lines = apply_filters( 'woocommerce_get_item_data', array(), $item ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- Core hook.
		if ( empty( $lines ) && empty( $item['variation'] ) ) {
			echo '<div class="apc-cart-edit-wrap">' . self::link_html( $key, $item ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link_html().
			return;
		}
		self::$row_key = (string) $key;
	}

	/**
	 * After cart/cart-item-data.php of the remembered row: print the link.
	 *
	 * @param string $template_name Template.
	 * @param string $template_path Path.
	 * @param string $located       File.
	 * @param array  $args          Args.
	 */
	public static function classic_after_item_data( $template_name, $template_path = '', $located = '', $args = array() ) {
		if ( 'cart/cart-item-data.php' !== $template_name || '' === self::$row_key || ! WC()->cart ) {
			return;
		}
		$key           = self::$row_key;
		self::$row_key = '';
		$item          = WC()->cart->get_cart_item( $key );
		if ( $item ) {
			echo '<div class="apc-cart-edit-wrap">' . self::link_html( $key, $item ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in link_html().
		}
	}

	/**
	 * Classic mini cart: link under the quantity line.
	 *
	 * @param string $html Quantity HTML.
	 * @param array  $item Cart item.
	 * @param string $key  Cart item key.
	 * @return string
	 */
	public static function mini_cart_link( $html, $item, $key ) {
		if ( ! self::is_editable( $item ) ) {
			return $html;
		}
		return $html . '<span class="apc-cart-edit-wrap">' . self::link_html( $key, $item ) . '</span>';
	}

	/*
	 * ------------------------------------------------------------------
	 * Block cart (Store API).
	 * ------------------------------------------------------------------
	 */

	/**
	 * Add the link as the last item data line in Store API responses (block cart and mini cart).
	 * The checkout summary hides it with CSS.
	 *
	 * @param array $item_data Lines.
	 * @param array $item      Cart item.
	 * @return array
	 */
	public static function store_api_item_data( $item_data, $item ) {
		if ( ! self::is_editable( $item ) || empty( $item['key'] ) || ! self::is_store_api_request() ) {
			return $item_data;
		}
		$item_data[] = array(
			'key'       => '',
			'value'     => self::link_html( $item['key'], $item ),
			'className' => 'apc-cart-edit-line',
		);
		return $item_data;
	}

	/**
	 * Item data requested by the Store API (block cart REST calls and the cart data preloaded into block pages).
	 *
	 * @return bool
	 */
	protected static function is_store_api_request() {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Cheap check, only for calculator items.
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 20 ) as $frame ) {
			if ( isset( $frame['class'] ) && 0 === strpos( $frame['class'], 'Automattic\\WooCommerce\\StoreApi\\' ) ) {
				return true;
			}
		}
		return false;
	}

	/*
	 * ------------------------------------------------------------------
	 * Remember raw input.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Store the raw values the customer typed (sent by cart-edit.js) so the form can be filled again exactly.
	 *
	 * @param array $data         Cart item data.
	 * @param int   $product_id   Product ID.
	 * @param int   $variation_id Variation ID.
	 * @return array
	 */
	public static function store_raw_fields( $data, $product_id, $variation_id = 0 ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- WooCommerce add to cart has no nonce; values are cleaned below.
		$raw = isset( $_POST[ self::RAW_KEY ] ) && is_array( $_POST[ self::RAW_KEY ] ) ? wp_unslash( $_POST[ self::RAW_KEY ] ) : array();
		if ( ! $raw || ! empty( $data['apc'] ) ) {
			return $data;
		}
		$clean = array();
		foreach ( $raw as $id => $value ) {
			if ( count( $clean ) >= 20 || ! is_scalar( $value ) || ! preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,59}$/', (string) $id ) ) {
				continue;
			}
			$value = substr( trim( sanitize_text_field( (string) $value ) ), 0, 40 );
			if ( '' !== $value ) {
				$clean[ (string) $id ] = $value;
			}
		}
		if ( $clean ) {
			$data[ self::RAW_KEY ] = $clean;
		}
		return $data;
	}

	/*
	 * ------------------------------------------------------------------
	 * Product page in edit mode.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Cart item from a key + nonce, only when it belongs to this visitor's cart and this product.
	 *
	 * @param string $key        Cart item key.
	 * @param string $nonce      Nonce.
	 * @param int    $product_id Product the form belongs to.
	 * @return array|null
	 */
	protected static function valid_item( $key, $nonce, $product_id ) {
		$key = (string) $key;
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $key ) || ! wp_verify_nonce( (string) $nonce, self::NONCE_PREFIX . $key ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}
		$item = WC()->cart->get_cart_item( $key );
		if ( ! $item || absint( $item['product_id'] ) !== absint( $product_id ) || ! self::is_editable( $item ) ) {
			return null;
		}
		return $item;
	}

	/**
	 * Read ?apc_edit= on a product page.
	 */
	public static function detect_edit_mode() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Nonce checked in valid_item().
		if ( ! is_product() || empty( $_GET[ self::QUERY_KEY ] ) || empty( $_GET['_wpnonce'] ) ) {
			return;
		}
		$key   = sanitize_key( wp_unslash( $_GET[ self::QUERY_KEY ] ) );
		$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$item = self::valid_item( $key, $nonce, get_queried_object_id() );
		if ( $item ) {
			self::$editing = array( $key, $item );
		}
	}

	/**
	 * Is the given product being edited.
	 *
	 * @param WC_Product|null $product Product.
	 * @return bool
	 */
	protected static function editing_product( $product = null ) {
		if ( null === self::$editing ) {
			return false;
		}
		if ( ! $product ) {
			global $product;
		}
		$id = is_a( $product, 'WC_Product' ) ? ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : 0;
		return absint( self::$editing[1]['product_id'] ) === absint( $id );
	}

	/**
	 * Where to go back to (the cart the customer came from).
	 *
	 * @return string
	 */
	protected static function return_url() {
		$referer = wp_get_referer();
		$cart    = wc_get_cart_url();
		if ( $referer && false === strpos( $referer, self::QUERY_KEY . '=' ) ) {
			return wp_validate_redirect( $referer, $cart );
		}
		return $cart;
	}

	/**
	 * Notice above the product.
	 */
	public static function edit_notice() {
		if ( ! self::editing_product() ) {
			return;
		}
		$message = sprintf(
			'%1$s <a href="%2$s" class="apc-cart-edit-cancel">%3$s</a>',
			esc_html__( 'You are editing an item in your cart.', 'advance-pricing-calculator' ),
			esc_url( self::return_url() ),
			esc_html__( 'Cancel', 'advance-pricing-calculator' )
		);
		wc_print_notice( $message, 'notice' );
	}

	/**
	 * Hidden fields inside the add to cart form.
	 */
	public static function hidden_fields() {
		if ( self::$fields_printed || ! self::editing_product() ) {
			return;
		}
		self::$fields_printed = true;
		list( $key ) = self::$editing;
		echo '<input type="hidden" name="apc_edit_key" value="' . esc_attr( $key ) . '" />';
		echo '<input type="hidden" name="apc_edit_nonce" value="' . esc_attr( wp_create_nonce( self::NONCE_PREFIX . $key ) ) . '" />';
		echo '<input type="hidden" name="apc_edit_return" value="' . esc_url( self::return_url() ) . '" />';
	}

	/**
	 * "Update cart" button.
	 *
	 * @param string     $text    Text.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function button_text( $text, $product = null ) {
		return self::editing_product( $product ) ? __( 'Update cart', 'advance-pricing-calculator' ) : $text;
	}

	/**
	 * Values to put back into the form, by element ID (classic) or field name (formula).
	 *
	 * @param array $item Cart item.
	 * @return array
	 */
	protected static function prefill( $item ) {
		$out = array(
			'byId'     => array(),
			'apc'      => array(),
			'quantity' => isset( $item['quantity'] ) ? wc_stock_amount( $item['quantity'] ) : 1,
		);

		if ( ! empty( $item['apc']['input'] ) && is_array( $item['apc']['input'] ) ) {
			foreach ( $item['apc']['input'] as $name => $value ) {
				$out['apc'][ (string) $name ] = (string) $value;
			}
			return $out;
		}

		if ( ! empty( $item[ self::RAW_KEY ] ) && is_array( $item[ self::RAW_KEY ] ) ) {
			$out['byId'] = array_map( 'strval', $item[ self::RAW_KEY ] );
			return $out;
		}

		// Items added before the feature was on: rebuild from the stored measurements.
		$map = array(
			'length_measurement'   => 'length_qty_area',
			'width_measurement'    => 'width_qty_area',
			'wlength_measurement'  => 'length_qty_wall',
			'wwidth_measurement'   => 'width_qty_wall',
			'vlength_measurement'  => ! empty( $item['pcv_product_type'] ) ? 'vlength_qty_area' : 'length_qty_vol',
			'vwidth_measurement'   => ! empty( $item['pcv_product_type'] ) ? 'vwidth_qty_area' : 'width_qty_vol',
			'vheight_measurement'  => 'height_qty_vol',
			'vvlength_measurement' => 'vlength_qty_vol',
			'vvwidth_measurement'  => 'vwidth_qty_vol',
			'vvheight_measurement' => 'vheight_qty_vol',
		);
		foreach ( $map as $data_key => $id ) {
			if ( isset( $item[ $data_key ] ) && '' !== (string) $item[ $data_key ] ) {
				$out['byId'][ $id ] = (string) $item[ $data_key ];
			}
		}
		$type = isset( $item['pc_product_type'] ) ? (string) $item['pc_product_type'] : '';
		if ( isset( $item['pc_quantity_needed'] ) && in_array( $type, array( 'pc_weight_product', 'pc_area_product', 'pc_length_product', 'pc_incremental_length_product', 'pc_volume_product' ), true ) ) {
			$out['byId']['pc_quantity_needed'] = (string) $item['pc_quantity_needed'];
		}
		if ( ! empty( $item['pcv_product_type'] ) && isset( $item['pcv_quantity_needed'] ) && ! isset( $item['vlength_measurement'] ) && ! isset( $item['vvlength_measurement'] ) ) {
			$out['byId']['input_qty'] = (string) $item['pcv_quantity_needed'];
		}
		return $out;
	}

	/**
	 * Scripts: product pages (capture + prefill) and cart / block pages (link styling).
	 */
	public static function enqueue() {
		$url = PC_PCALCULATOR_INVOICES_URL . 'assets/modules/';
		$dir = PC_PCALCULATOR_INVOICES_DIR . 'assets/modules/';
		$ver = static function ( $file ) use ( $dir ) {
			return PC_PCALCULATOR_VERSION . '.' . ( file_exists( $dir . $file ) ? filemtime( $dir . $file ) : '0' );
		};

		// Link styles: carts, plus every page because the mini cart / checkout summary must hide the link.
		wp_enqueue_style( 'apc-cart-edit', $url . 'cart-edit.css', array(), $ver( 'cart-edit.css' ) );

		if ( ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return;
		}
		$classic = 'price_calculator' === $product->get_type() || ( $product->is_type( 'variable' ) && '' !== (string) get_post_meta( $product->get_id(), '_pc_measurement_type', true ) );
		if ( ! $classic && null === self::$editing ) {
			return;
		}

		wp_enqueue_script( 'apc-cart-edit', $url . 'cart-edit.js', array( 'jquery' ), $ver( 'cart-edit.js' ), true );
		wp_localize_script(
			'apc-cart-edit',
			'apcCartEdit',
			array(
				'rawKey'  => self::RAW_KEY,
				'classic' => $classic,
				'prefill' => self::editing_product( $product ) ? self::prefill( self::$editing[1] ) : null,
			)
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Submit: replace the original line.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Posted edit key when it is valid for this visitor and product.
	 *
	 * @param int $product_id Product ID.
	 * @return string Key or ''.
	 */
	protected static function posted_key( $product_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked in valid_item().
		if ( empty( $_POST['apc_edit_key'] ) || empty( $_POST['apc_edit_nonce'] ) ) {
			return '';
		}
		$key   = sanitize_key( wp_unslash( $_POST['apc_edit_key'] ) );
		$nonce = sanitize_text_field( wp_unslash( $_POST['apc_edit_nonce'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		return self::valid_item( $key, $nonce, $product_id ) ? $key : '';
	}

	/**
	 * Key that was replaced in this request.
	 *
	 * @var string
	 */
	protected static $replaced = '';

	/**
	 * Line taken out of the cart while its update is validated and added.
	 *
	 * @var array|null Array( key, position, item ) or null.
	 */
	protected static $stash = null;

	/**
	 * Before validation: take the edited line out of the cart, so stock and quantity checks
	 * (this plugin and WooCommerce) do not count the line that is being replaced.
	 *
	 * @param bool $passed     Validation result.
	 * @param int  $product_id Product ID.
	 * @return bool
	 */
	public static function stash_item( $passed, $product_id = 0 ) {
		if ( null !== self::$stash || '' !== self::$replaced || ! WC()->cart ) {
			return $passed;
		}
		$old_key = self::posted_key( $product_id );
		if ( '' === $old_key ) {
			return $passed;
		}
		$position = array_search( $old_key, array_keys( WC()->cart->cart_contents ), true );
		self::$stash = array( $old_key, false === $position ? 0 : (int) $position, WC()->cart->cart_contents[ $old_key ] );
		unset( WC()->cart->cart_contents[ $old_key ] );
		return $passed;
	}

	/**
	 * Validation failed: put the old line back.
	 *
	 * @param bool $passed Validation result.
	 * @return bool
	 */
	public static function validation_done( $passed ) {
		if ( ! $passed ) {
			self::restore();
		}
		return $passed;
	}

	/**
	 * The update was not added (validation or stock error): the old line goes back unchanged.
	 */
	public static function restore() {
		if ( null === self::$stash || ! WC()->cart ) {
			return;
		}
		list( $key, $position, $item ) = self::$stash;
		self::$stash = null;
		$contents    = WC()->cart->cart_contents;
		unset( $contents[ $key ] );
		WC()->cart->cart_contents = array_slice( $contents, 0, $position, true ) + array( $key => $item ) + array_slice( $contents, $position, null, true );
		WC()->cart->set_session();
	}

	/**
	 * WooCommerce added the updated line: move it to the old line's place.
	 *
	 * @param string $new_key        New cart item key.
	 * @param int    $product_id     Product ID.
	 * @param int    $quantity       Quantity added.
	 * @param int    $variation_id   Variation ID.
	 * @param array  $variation      Attributes.
	 * @param array  $cart_item_data Extra data.
	 */
	public static function replace_item( $new_key, $product_id, $quantity, $variation_id = 0, $variation = array(), $cart_item_data = array() ) {
		if ( null === self::$stash || ! WC()->cart ) {
			return;
		}
		list( $old_key, $position ) = self::$stash;
		self::$stash    = null;
		self::$replaced = $old_key;
		$contents       = WC()->cart->cart_contents;
		if ( ! isset( $contents[ $new_key ] ) ) {
			return;
		}
		$line = $contents[ $new_key ];
		unset( $contents[ $new_key ] );
		WC()->cart->cart_contents = array_slice( $contents, 0, $position, true ) + array( $new_key => $line ) + array_slice( $contents, $position, null, true );
	}

	/**
	 * Back to the cart after an update.
	 *
	 * @param string          $url     URL.
	 * @param WC_Product|null $product Product.
	 * @return string
	 */
	public static function redirect( $url, $product = null ) {
		if ( '' === self::$replaced ) {
			return $url;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only after a verified replace.
		$return = isset( $_POST['apc_edit_return'] ) ? esc_url_raw( wp_unslash( $_POST['apc_edit_return'] ) ) : '';
		return wp_validate_redirect( $return, wc_get_cart_url() );
	}

	/**
	 * "Cart updated." instead of "added to your cart".
	 *
	 * @param string $message  Message.
	 * @param array  $products Products.
	 * @param bool   $show_qty Show quantity.
	 * @return string
	 */
	public static function message( $message, $products = array(), $show_qty = false ) {
		return '' === self::$replaced ? $message : esc_html__( 'Cart updated.', 'advance-pricing-calculator' );
	}
}

APC_Cart_Edit::init();
