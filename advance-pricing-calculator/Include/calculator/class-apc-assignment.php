<?php
/**
 * Assignment rules: apply one calculator to selected products, categories or the whole store (FEAT-02).
 *
 * Order used for a product:
 *   1. Classic Measurement settings on the product (never overridden).
 *   2. Calculator chosen on the product itself (Product data > General > Price calculator).
 *   3. Rule "Selected products" that lists the product.
 *   4. Rule "Categories" that matches one of the product's categories (or their parents).
 *   5. Rule "All products".
 * Inside one level the highest priority wins; equal priority → newest calculator.
 * A product listed in a rule's "Exclude products" is skipped by that rule.
 *
 * Rules are cached in one option (rebuilt when a calculator is saved, trashed or changes status),
 * so resolving a product needs no extra queries beyond its own category IDs.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Assignment {

	const META       = '_apc_assignment';
	const CACHE      = 'apc_calculator_rules';
	const NONCE      = 'apc_assignment_nonce';
	const MODES      = array( 'none', 'products', 'categories', 'all' );

	/**
	 * Per request cache: product ID => array( calculator ID, source ).
	 *
	 * @var array
	 */
	private static $resolved = array();

	/**
	 * Hook up.
	 */
	public static function init() {
		add_filter( 'apc_calculator_for_product', array( __CLASS__, 'filter_calculator' ), 10, 2 );

		add_action( 'add_meta_boxes_' . APC_Calculator::POST_TYPE, array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post_' . APC_Calculator::POST_TYPE, array( __CLASS__, 'save' ), 20, 2 );
		add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 10, 3 );
		add_action( 'deleted_post', array( __CLASS__, 'maybe_rebuild' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		add_filter( 'manage_' . APC_Calculator::POST_TYPE . '_posts_columns', array( __CLASS__, 'calculator_columns' ), 20 );
		add_action( 'manage_' . APC_Calculator::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'calculator_column' ), 10, 2 );
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'product_columns' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'product_column' ), 10, 2 );

		// Product-level calculator / category changes do not need a rebuild (they are read live).
		add_action( 'woocommerce_after_product_object_save', array( __CLASS__, 'forget_product' ) );
	}

	/**
	 * Default rule.
	 *
	 * @return array
	 */
	public static function default_rule() {
		return array(
			'mode'       => 'none',
			'products'   => array(),
			'categories' => array(),
			'exclude'    => array(),
			'priority'   => 10,
		);
	}

	/**
	 * Rule saved on a calculator.
	 *
	 * @param int $calculator_id Calculator ID.
	 * @return array
	 */
	public static function get_rule( $calculator_id ) {
		$rule = get_post_meta( $calculator_id, self::META, true );
		return is_array( $rule ) ? array_merge( self::default_rule(), $rule ) : self::default_rule();
	}

	/**
	 * Cached list of active rules.
	 *
	 * @return array
	 */
	public static function rules() {
		$rules = get_option( self::CACHE, false );
		if ( false === $rules ) {
			$rules = self::rebuild();
		}
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Rebuild the rule cache from published calculators.
	 *
	 * @return array
	 */
	public static function rebuild() {
		$ids   = get_posts(
			array(
				'post_type'      => APC_Calculator::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'no_found_rows'  => true,
			)
		);
		$rules = array();
		foreach ( $ids as $id ) {
			$rule = self::get_rule( $id );
			if ( 'none' === $rule['mode'] ) {
				continue;
			}
			$rule['id'] = (int) $id;
			$rules[]    = $rule;
		}
		// Highest priority first; get_posts already gives newest first for ties (stable sort).
		usort(
			$rules,
			function ( $a, $b ) {
				return (int) $b['priority'] - (int) $a['priority'];
			}
		);
		update_option( self::CACHE, $rules, true );
		self::$resolved = array();
		return $rules;
	}

	/**
	 * Rebuild when a calculator changes status.
	 *
	 * @param string  $new  New status.
	 * @param string  $old  Old status.
	 * @param WP_Post $post Post.
	 */
	public static function status_changed( $new, $old, $post ) {
		if ( APC_Calculator::POST_TYPE === $post->post_type && $new !== $old ) {
			self::rebuild();
		}
	}

	/**
	 * Rebuild when a calculator is deleted.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function maybe_rebuild( $post_id ) {
		if ( APC_Calculator::POST_TYPE === get_post_type( $post_id ) ) {
			self::rebuild();
		} else {
			// The post is gone already; rebuilding is cheap and keeps stale IDs out.
			$rules = get_option( self::CACHE, array() );
			foreach ( (array) $rules as $rule ) {
				if ( isset( $rule['id'] ) && (int) $rule['id'] === (int) $post_id ) {
					self::rebuild();
					break;
				}
			}
		}
	}

	/**
	 * Clear per-request cache for a product.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function forget_product( $product ) {
		unset( self::$resolved[ $product->get_id() ] );
	}

	/**
	 * Filter: add rule-based calculators.
	 *
	 * @param int        $id      Calculator from the product itself.
	 * @param WC_Product $product Product (never a variation).
	 * @return int
	 */
	public static function filter_calculator( $id, $product ) {
		if ( $id ) {
			return $id;
		}
		$match = self::resolve( $product );
		return $match[0];
	}

	/**
	 * Which rule applies to a product.
	 *
	 * @param WC_Product $product Product.
	 * @return array array( calculator ID, source label key: '', 'products', 'categories', 'all' ).
	 */
	public static function resolve( $product ) {
		$pid = $product->get_id();
		if ( isset( self::$resolved[ $pid ] ) ) {
			return self::$resolved[ $pid ];
		}

		// Only simple and variable products can show a formula calculator.
		if ( ! $product->is_type( array( 'simple', 'variable' ) ) ) {
			self::$resolved[ $pid ] = array( 0, '' );
			return self::$resolved[ $pid ];
		}

		$rules = self::rules();
		$terms = null;
		$found = array( 0, '' );

		foreach ( array( 'products', 'categories', 'all' ) as $level ) {
			foreach ( $rules as $rule ) {
				if ( $level !== $rule['mode'] || in_array( $pid, array_map( 'intval', $rule['exclude'] ), true ) ) {
					continue;
				}
				if ( 'products' === $level && ! in_array( $pid, array_map( 'intval', $rule['products'] ), true ) ) {
					continue;
				}
				if ( 'categories' === $level ) {
					if ( null === $terms ) {
						$terms = self::product_terms( $pid );
					}
					if ( ! array_intersect( $terms, array_map( 'intval', $rule['categories'] ) ) ) {
						continue;
					}
				}
				$found = array( (int) $rule['id'], $level );
				break 2;
			}
		}

		self::$resolved[ $pid ] = $found;
		return $found;
	}

	/**
	 * Category IDs of a product including all parent categories.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	private static function product_terms( $product_id ) {
		$ids = wc_get_product_term_ids( $product_id, 'product_cat' );
		$all = $ids;
		foreach ( $ids as $id ) {
			$all = array_merge( $all, get_ancestors( $id, 'product_cat', 'taxonomy' ) );
		}
		return array_map( 'intval', array_unique( $all ) );
	}

	/**
	 * Meta box on the calculator editor.
	 */
	public static function add_meta_box() {
		add_meta_box( 'apc-assignment', __( 'Apply to', 'advance-pricing-calculator' ), array( __CLASS__, 'render_meta_box' ), APC_Calculator::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Meta box content.
	 *
	 * @param WP_Post $post Calculator post.
	 */
	public static function render_meta_box( $post ) {
		$rule = self::get_rule( $post->ID );
		wp_nonce_field( 'apc_save_assignment', self::NONCE );

		$modes = array(
			'none'       => __( 'Only products that select it', 'advance-pricing-calculator' ),
			'products'   => __( 'Selected products', 'advance-pricing-calculator' ),
			'categories' => __( 'Product categories', 'advance-pricing-calculator' ),
			'all'        => __( 'All products', 'advance-pricing-calculator' ),
		);
		?>
		<div class="apc-assign">
			<p class="apc-assign__row">
				<label for="apc_assign_mode"><?php esc_html_e( 'Show this calculator on', 'advance-pricing-calculator' ); ?></label>
				<select id="apc_assign_mode" name="apc_assign[mode]" class="widefat">
					<?php foreach ( $modes as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $rule['mode'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>

			<p class="apc-assign__row apc-assign__dep" data-mode="products">
				<label for="apc_assign_products"><?php esc_html_e( 'Products', 'advance-pricing-calculator' ); ?></label>
				<select id="apc_assign_products" name="apc_assign[products][]" class="wc-product-search" multiple="multiple" style="width:100%;" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'advance-pricing-calculator' ); ?>" data-action="woocommerce_json_search_products">
					<?php self::product_options( $rule['products'] ); ?>
				</select>
			</p>

			<p class="apc-assign__row apc-assign__dep" data-mode="categories">
				<label for="apc_assign_categories"><?php esc_html_e( 'Categories', 'advance-pricing-calculator' ); ?></label>
				<select id="apc_assign_categories" name="apc_assign[categories][]" class="wc-enhanced-select" multiple="multiple" style="width:100%;" data-placeholder="<?php esc_attr_e( 'Choose categories…', 'advance-pricing-calculator' ); ?>">
					<?php
					$terms = get_terms(
						array(
							'taxonomy'   => 'product_cat',
							'hide_empty' => false,
							'number'     => 1000,
						)
					);
					if ( ! is_wp_error( $terms ) ) {
						foreach ( $terms as $term ) {
							printf( '<option value="%1$d" %2$s>%3$s</option>', (int) $term->term_id, selected( in_array( (int) $term->term_id, array_map( 'intval', $rule['categories'] ), true ), true, false ), esc_html( $term->name ) );
						}
					}
					?>
				</select>
				<span class="description"><?php esc_html_e( 'Sub-categories are included.', 'advance-pricing-calculator' ); ?></span>
			</p>

			<p class="apc-assign__row apc-assign__dep" data-mode="categories all">
				<label for="apc_assign_exclude"><?php esc_html_e( 'Exclude products', 'advance-pricing-calculator' ); ?></label>
				<select id="apc_assign_exclude" name="apc_assign[exclude][]" class="wc-product-search" multiple="multiple" style="width:100%;" data-placeholder="<?php esc_attr_e( 'Search for a product…', 'advance-pricing-calculator' ); ?>" data-action="woocommerce_json_search_products">
					<?php self::product_options( $rule['exclude'] ); ?>
				</select>
			</p>

			<p class="apc-assign__row apc-assign__dep" data-mode="products categories all">
				<label for="apc_assign_priority"><?php esc_html_e( 'Priority', 'advance-pricing-calculator' ); ?></label>
				<input type="number" id="apc_assign_priority" name="apc_assign[priority]" value="<?php echo esc_attr( (int) $rule['priority'] ); ?>" step="1" class="small-text" />
				<span class="description"><?php esc_html_e( 'When two calculators match the same product, the higher number wins.', 'advance-pricing-calculator' ); ?></span>
			</p>

			<p class="apc-assign__note description">
				<?php esc_html_e( 'Simple and variable products only. A calculator chosen on the product itself, and products using the Measurement product type, are never changed by this rule.', 'advance-pricing-calculator' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Selected product <option>s.
	 *
	 * @param array $ids Product IDs.
	 */
	private static function product_options( $ids ) {
		foreach ( array_map( 'absint', (array) $ids ) as $id ) {
			$product = wc_get_product( $id );
			if ( $product ) {
				printf( '<option value="%1$d" selected="selected">%2$s</option>', (int) $id, esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) );
			}
		}
	}

	/**
	 * Save the meta box.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'apc_save_assignment' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw  = isset( $_POST['apc_assign'] ) ? wp_unslash( $_POST['apc_assign'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		$rule = self::default_rule();

		$rule['mode']       = ( isset( $raw['mode'] ) && in_array( $raw['mode'], self::MODES, true ) ) ? $raw['mode'] : 'none';
		$rule['products']   = isset( $raw['products'] ) ? array_values( array_filter( array_map( 'absint', (array) $raw['products'] ) ) ) : array();
		$rule['categories'] = isset( $raw['categories'] ) ? array_values( array_filter( array_map( 'absint', (array) $raw['categories'] ) ) ) : array();
		$rule['exclude']    = isset( $raw['exclude'] ) ? array_values( array_filter( array_map( 'absint', (array) $raw['exclude'] ) ) ) : array();
		$rule['priority']   = isset( $raw['priority'] ) ? (int) $raw['priority'] : 10;

		update_post_meta( $post_id, self::META, $rule );
		self::rebuild();
	}

	/**
	 * Enqueue WooCommerce enhanced selects + small toggle script on the calculator editor.
	 *
	 * @param string $hook Admin page.
	 */
	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || APC_Calculator::POST_TYPE !== $screen->post_type ) {
			return;
		}
		if ( 'edit.php' === $hook ) {
			wp_register_style( 'apc-assignment-list', false, array(), PC_PCALCULATOR_VERSION );
			wp_enqueue_style( 'apc-assignment-list' );
			wp_add_inline_style( 'apc-assignment-list', '.wp-list-table .column-apc_applies{width:16%}.wp-list-table .column-apc_priority{width:7%}' );
			return;
		}
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_add_inline_script(
			'wc-enhanced-select',
			"jQuery(function($){var s=$('#apc_assign_mode');function t(){var m=s.val();$('.apc-assign__dep').each(function(){var on=(' '+$(this).data('mode')+' ').indexOf(' '+m+' ')!==-1;$(this).toggle(on);});}s.on('change',t);t();});"
		);
		wp_register_style( 'apc-assignment', false, array(), PC_PCALCULATOR_VERSION );
		wp_enqueue_style( 'apc-assignment' );
		wp_add_inline_style( 'apc-assignment', '.apc-assign__row{margin:0 0 12px}.apc-assign__row>label{display:block;font-weight:600;margin:0 0 4px}.apc-assign__row .description{display:block;margin-top:4px}.apc-assign__note{margin:4px 0 0}' );
	}

	/**
	 * "Applies to" column on the calculators list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function calculator_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$new['apc_applies'] = __( 'Applies to', 'advance-pricing-calculator' );
				$new['apc_priority'] = __( 'Priority', 'advance-pricing-calculator' );
			}
			$new[ $key ] = $label;
		}
		if ( ! isset( $new['apc_applies'] ) ) {
			$new['apc_applies']  = __( 'Applies to', 'advance-pricing-calculator' );
			$new['apc_priority'] = __( 'Priority', 'advance-pricing-calculator' );
		}
		return $new;
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Calculator ID.
	 */
	public static function calculator_column( $column, $post_id ) {
		if ( 'apc_applies' !== $column && 'apc_priority' !== $column ) {
			return;
		}
		$rule = self::get_rule( $post_id );
		if ( 'apc_priority' === $column ) {
			echo 'none' === $rule['mode'] ? '&ndash;' : esc_html( (int) $rule['priority'] );
			return;
		}
		switch ( $rule['mode'] ) {
			case 'products':
				/* translators: %d: number of products */
				echo esc_html( sprintf( _n( '%d selected product', '%d selected products', count( $rule['products'] ), 'advance-pricing-calculator' ), count( $rule['products'] ) ) );
				break;
			case 'categories':
				$names = array();
				foreach ( array_slice( $rule['categories'], 0, 3 ) as $term_id ) {
					$term = get_term( $term_id, 'product_cat' );
					if ( $term && ! is_wp_error( $term ) ) {
						$names[] = $term->name;
					}
				}
				$more = count( $rule['categories'] ) - count( $names );
				echo esc_html( implode( ', ', $names ) . ( $more > 0 ? ' +' . $more : '' ) );
				break;
			case 'all':
				esc_html_e( 'All products', 'advance-pricing-calculator' );
				break;
			default:
				esc_html_e( 'Products that select it', 'advance-pricing-calculator' );
		}
		if ( 'none' !== $rule['mode'] && ! empty( $rule['exclude'] ) ) {
			/* translators: %d: number of excluded products */
			echo '<br><span class="description">' . esc_html( sprintf( _n( '%d excluded', '%d excluded', count( $rule['exclude'] ), 'advance-pricing-calculator' ), count( $rule['exclude'] ) ) ) . '</span>';
		}
	}

	/**
	 * "Calculator" column on the products list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function product_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'price' === $key ) {
				$new['apc_calculator'] = __( 'Calculator', 'advance-pricing-calculator' );
			}
		}
		if ( ! isset( $new['apc_calculator'] ) ) {
			$new['apc_calculator'] = __( 'Calculator', 'advance-pricing-calculator' );
		}
		return $new;
	}

	/**
	 * Products list column content.
	 *
	 * @param string $column     Column key.
	 * @param int    $product_id Product ID.
	 */
	public static function product_column( $column, $product_id ) {
		if ( 'apc_calculator' !== $column ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		if ( APC_Calculator::uses_classic_measurement( $product ) ) {
			esc_html_e( 'Measurement', 'advance-pricing-calculator' );
			return;
		}
		$own = absint( $product->get_meta( APC_Calculator::PRODUCT_META ) );
		if ( $own && 'publish' === get_post_status( $own ) ) {
			printf( '<a href="%1$s">%2$s</a>', esc_url( get_edit_post_link( $own ) ), esc_html( get_the_title( $own ) ) );
			return;
		}
		list( $id, $level ) = self::resolve( $product );
		if ( ! $id ) {
			echo '<span aria-hidden="true">&ndash;</span>';
			return;
		}
		$labels = array(
			'products'   => __( 'rule: selected products', 'advance-pricing-calculator' ),
			'categories' => __( 'rule: category', 'advance-pricing-calculator' ),
			'all'        => __( 'rule: all products', 'advance-pricing-calculator' ),
		);
		printf( '<a href="%1$s">%2$s</a><br><span class="description">%3$s</span>', esc_url( get_edit_post_link( $id ) ), esc_html( get_the_title( $id ) ), esc_html( $labels[ $level ] ) );
	}
}

APC_Assignment::init();
