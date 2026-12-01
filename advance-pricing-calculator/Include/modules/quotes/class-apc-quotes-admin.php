<?php
/**
 * Quotes: admin (settings helpers, product + calculator overrides, quotes list and edit screen, convert to order).
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Quotes_Admin {

	const NONCE   = 'apc_quote_admin';
	const CONVERT = 'apc_quote_convert';
	const SEND    = 'apc_quote_send';

	/**
	 * Hook up.
	 */
	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );

		// Product override.
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_fields' ), 30 );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_product_fields' ) );

		// Calculator override.
		add_action( 'add_meta_boxes_' . APC_Calculator::POST_TYPE, array( __CLASS__, 'calculator_meta_box' ) );
		add_action( 'save_post_' . APC_Calculator::POST_TYPE, array( __CLASS__, 'save_calculator' ), 30, 2 );

		// Quotes list.
		$type = APC_Quotes::POST_TYPE;
		add_filter( 'manage_' . $type . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . $type . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'manage_edit-' . $type . '_sortable_columns', array( __CLASS__, 'sortable_columns' ) );
		add_filter( 'list_table_primary_column', array( __CLASS__, 'primary_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_filter( 'bulk_actions-edit-' . $type, array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'views_edit-' . $type, array( __CLASS__, 'views' ) );
		add_filter( 'wp_untrash_post_status', array( __CLASS__, 'untrash_status' ), 10, 3 );
		add_action( 'pre_get_posts', array( __CLASS__, 'filter_list' ) );
		add_filter( 'posts_search', array( __CLASS__, 'search' ), 10, 2 );

		// Quote screen.
		add_action( 'add_meta_boxes_' . $type, array( __CLASS__, 'quote_meta_boxes' ) );
		add_action( 'save_post_' . $type, array( __CLASS__, 'save_quote' ), 10, 2 );
		add_action( 'load-post.php', array( __CLASS__, 'screen_title' ) );
		add_action( 'admin_post_' . self::CONVERT, array( __CLASS__, 'convert' ) );
		add_action( 'admin_post_' . self::SEND, array( __CLASS__, 'send' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'updated_messages' ) );
	}

	/**
	 * Admin script on the screens that need it.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen detection only.
		$tab        = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$is_setting = 'woocommerce_page_wc-settings' === $screen->id && APC_Settings::TAB === $tab;
		$is_edit    = in_array( $screen->id, array( 'product', APC_Calculator::POST_TYPE, APC_Quotes::POST_TYPE, 'edit-' . APC_Quotes::POST_TYPE ), true );
		if ( ! $is_setting && ! $is_edit ) {
			return;
		}
		$url = PC_PCALCULATOR_INVOICES_URL . 'assets/modules/';
		wp_enqueue_style( 'apc-quotes', $url . 'quotes.css', array(), APC_Quotes::asset_version( 'quotes.css' ) );
		wp_enqueue_script( 'apc-quotes', $url . 'quotes.js', array( 'jquery' ), APC_Quotes::asset_version( 'quotes.js' ), true );
		wp_localize_script( 'apc-quotes', 'apcQuotesAdmin', array( 'screen' => $is_setting ? 'settings' : $screen->id ) );
	}

	/*
	 * ------------------------------------------------------------------
	 * Overrides.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Threshold input.
	 *
	 * @param string $id    Field ID.
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $tip   Help tip.
	 * @param string $class Extra wrapper class.
	 */
	private static function number_field( $id, $label, $value, $tip, $class = '' ) {
		woocommerce_wp_text_input(
			array(
				'id'                => $id,
				'label'             => $label,
				'value'             => $value,
				'type'              => 'number',
				'placeholder'       => __( 'Global setting', 'advance-pricing-calculator' ),
				'wrapper_class'     => 'apc-quote-dep ' . $class,
				'desc_tip'          => true,
				'description'       => $tip,
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
			)
		);
	}

	/**
	 * Product edit screen: Quote mode (General tab). Only while quotes are enabled.
	 */
	public static function product_fields() {
		global $post;
		if ( ! APC_Quotes::enabled() || ! $post ) {
			return;
		}
		echo '<div class="options_group show_if_simple show_if_variable show_if_price_calculator apc-quote-product">';
		woocommerce_wp_select(
			array(
				'id'          => APC_Quotes::MODE_META,
				'label'       => __( 'Quote mode', 'advance-pricing-calculator' ),
				'options'     => APC_Quotes::modes( true ),
				'value'       => APC_Quotes::clean_mode( get_post_meta( $post->ID, APC_Quotes::MODE_META, true ) ),
				'class'       => 'select short apc-quote-mode',
				'desc_tip'    => true,
				'description' => __( 'Applies to measurement products and products with a formula calculator. "Use global setting" follows the calculator, then WooCommerce > Settings > Price Calculator > Quotes.', 'advance-pricing-calculator' ),
			)
		);
		/* translators: %s: currency symbol */
		self::number_field( APC_Quotes::TOTAL_META, sprintf( __( 'Quote above total (%s)', 'advance-pricing-calculator' ), get_woocommerce_currency_symbol() ), (string) get_post_meta( $post->ID, APC_Quotes::TOTAL_META, true ), __( 'Above this line total Add to cart is replaced by "Request a quote". Empty = global setting.', 'advance-pricing-calculator' ) );
		self::number_field( APC_Quotes::QTY_META, __( 'Quote above measured quantity', 'advance-pricing-calculator' ), (string) get_post_meta( $post->ID, APC_Quotes::QTY_META, true ), __( 'Measured quantity in the pricing unit (measurement products only). Empty = global setting.', 'advance-pricing-calculator' ), 'show_if_price_calculator show_if_variable' );
		echo '</div>';
	}

	/**
	 * Save one override set.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $keys    Meta keys to read from $_POST.
	 */
	private static function save_overrides( $post_id, array $keys ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- callers verify the nonce.
		if ( ! isset( $_POST[ APC_Quotes::MODE_META ] ) ) {
			return;
		}
		$mode = APC_Quotes::clean_mode( sanitize_key( wp_unslash( $_POST[ APC_Quotes::MODE_META ] ) ) );
		if ( '' === $mode ) {
			delete_post_meta( $post_id, APC_Quotes::MODE_META );
		} else {
			update_post_meta( $post_id, APC_Quotes::MODE_META, $mode );
		}
		foreach ( $keys as $key ) {
			$value = isset( $_POST[ $key ] ) ? APC_Quotes::clean_threshold( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
		// phpcs:enable
	}

	/**
	 * Save the product override. WooCommerce verified the nonce and capability before this hook.
	 *
	 * @param int $post_id Product ID.
	 */
	public static function save_product_fields( $post_id ) {
		if ( ! current_user_can( 'edit_product', $post_id ) ) {
			return;
		}
		self::save_overrides( $post_id, array( APC_Quotes::TOTAL_META, APC_Quotes::QTY_META ) );
	}

	/**
	 * Side box "Quotes" on the calculator editor. Only while quotes are enabled.
	 */
	public static function calculator_meta_box() {
		if ( ! APC_Quotes::enabled() ) {
			return;
		}
		add_meta_box( 'apc-quotes', __( 'Quotes', 'advance-pricing-calculator' ), array( __CLASS__, 'render_calculator_box' ), APC_Calculator::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Calculator box content.
	 *
	 * @param WP_Post $post Calculator.
	 */
	public static function render_calculator_box( $post ) {
		wp_nonce_field( 'apc_quote_calculator', 'apc_quote_calculator_nonce' );
		$mode  = APC_Quotes::clean_mode( get_post_meta( $post->ID, APC_Quotes::MODE_META, true ) );
		$total = (string) get_post_meta( $post->ID, APC_Quotes::TOTAL_META, true );
		?>
		<div class="apc-quote-box">
			<p>
				<label for="apc_quote_mode_calc"><?php esc_html_e( 'Quote mode', 'advance-pricing-calculator' ); ?></label>
				<select id="apc_quote_mode_calc" name="<?php echo esc_attr( APC_Quotes::MODE_META ); ?>" class="widefat apc-quote-mode">
					<?php foreach ( APC_Quotes::modes( true ) as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $mode, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="apc-quote-dep">
				<label for="apc_quote_total_calc">
					<?php
					/* translators: %s: currency symbol */
					echo esc_html( sprintf( __( 'Quote above total (%s)', 'advance-pricing-calculator' ), get_woocommerce_currency_symbol() ) );
					?>
				</label>
				<input type="number" min="0" step="any" id="apc_quote_total_calc" class="widefat" name="<?php echo esc_attr( APC_Quotes::TOTAL_META ); ?>" value="<?php echo esc_attr( $total ); ?>" placeholder="<?php esc_attr_e( 'Global setting', 'advance-pricing-calculator' ); ?>" />
			</p>
			<p class="description"><?php esc_html_e( 'Products using this calculator follow this mode unless the product sets its own.', 'advance-pricing-calculator' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Save the calculator override.
	 *
	 * @param int     $post_id Calculator ID.
	 * @param WP_Post $post    Calculator.
	 */
	public static function save_calculator( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		$nonce = isset( $_POST['apc_quote_calculator_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['apc_quote_calculator_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'apc_quote_calculator' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		self::save_overrides( $post_id, array( APC_Quotes::TOTAL_META ) );
	}

	/*
	 * ------------------------------------------------------------------
	 * List screen.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public static function columns() {
		return array(
			'cb'                 => '<input type="checkbox" />',
			'apc_quote_number'   => __( 'Quote', 'advance-pricing-calculator' ),
			'apc_quote_customer' => __( 'Customer', 'advance-pricing-calculator' ),
			'apc_quote_total'    => __( 'Total', 'advance-pricing-calculator' ),
			'apc_quote_status'   => __( 'Status', 'advance-pricing-calculator' ),
			'apc_quote_date'     => __( 'Date', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function sortable_columns( $columns ) {
		$columns['apc_quote_number'] = 'ID';
		$columns['apc_quote_date']   = array( 'date', true );
		return $columns;
	}

	/**
	 * The quote column holds the row title, row actions and the mobile toggle.
	 *
	 * @param string $default Default primary column.
	 * @param string $screen  Screen ID.
	 * @return string
	 */
	public static function primary_column( $default, $screen ) {
		return 'edit-' . APC_Quotes::POST_TYPE === $screen ? 'apc_quote_number' : $default;
	}

	/**
	 * Display title "Quote #N — Product" (also for quotes saved before titles were set).
	 *
	 * @param array $quote Quote data.
	 * @return string
	 */
	public static function title( array $quote ) {
		return APC_Quotes_Store::title( $quote['id'], $quote['product_name'] );
	}

	/**
	 * Calculator name, or measurement type, of a quote.
	 *
	 * @param array $quote Quote data.
	 * @return array array( label, value, edit link ) or empty.
	 */
	private static function source( array $quote ) {
		$calc_id = ! empty( $quote['cart_data']['apc']['id'] ) ? absint( $quote['cart_data']['apc']['id'] ) : 0;
		if ( $calc_id && get_post( $calc_id ) ) {
			return array( __( 'Calculator', 'advance-pricing-calculator' ), get_the_title( $calc_id ), get_edit_post_link( $calc_id ) );
		}
		$types = array(
			'weight'             => __( 'Weight', 'advance-pricing-calculator' ),
			'area'               => __( 'Area', 'advance-pricing-calculator' ),
			'incremental_length' => __( 'Incremental Length', 'advance-pricing-calculator' ),
			'length'             => __( 'Length', 'advance-pricing-calculator' ),
			'volume'             => __( 'Volume', 'advance-pricing-calculator' ),
			'boxtiles'           => __( 'Box Tiles', 'advance-pricing-calculator' ),
			'area_lw'            => __( 'Area (LxW)', 'advance-pricing-calculator' ),
			'wall'               => __( 'Room Walls', 'advance-pricing-calculator' ),
			'volumeadv'          => __( 'Volume (LxWxH)', 'advance-pricing-calculator' ),
		);
		$type = (string) get_post_meta( (int) $quote['product_id'], '_pc_measurement_type', true );
		return isset( $types[ $type ] ) ? array( __( 'Measurement', 'advance-pricing-calculator' ), $types[ $type ], '' ) : array();
	}

	/**
	 * Short summary of the entered values, e.g. "3 × 2 m, Vinyl".
	 * Neighbouring values with the same unit are joined with "×"; unticked options are left out.
	 *
	 * @param array $quote Quote data.
	 * @return string
	 */
	private static function summary( array $quote ) {
		$parts = array();
		$last  = null;
		$skip  = array( 'no', strtolower( __( 'No', 'advance-pricing-calculator' ) ) );
		foreach ( (array) $quote['lines'] as $line ) {
			$value = isset( $line[1] ) ? trim( (string) $line[1] ) : '';
			if ( '' === $value || in_array( strtolower( $value ), $skip, true ) ) {
				continue;
			}
			if ( preg_match( '/^(-?[\d.,]+)\s*(\S+)$/u', $value, $m ) ) {
				if ( null !== $last && $parts[ $last ]['unit'] === $m[2] ) {
					$parts[ $last ]['nums'][] = $m[1];
					continue;
				}
				$parts[] = array(
					'nums' => array( $m[1] ),
					'unit' => $m[2],
				);
				$last    = count( $parts ) - 1;
				continue;
			}
			$parts[] = array(
				'nums' => array( $value ),
				'unit' => '',
			);
			$last    = null;
		}
		$out = array();
		foreach ( array_slice( $parts, 0, 3 ) as $part ) {
			$out[] = trim( implode( ' × ', $part['nums'] ) . ' ' . $part['unit'] );
		}
		return implode( ', ', $out ) . ( count( $parts ) > 3 ? ' …' : '' );
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Quote ID.
	 */
	public static function column_content( $column, $post_id ) {
		$quote = APC_Quotes_Store::get( $post_id );
		if ( ! $quote ) {
			return;
		}
		switch ( $column ) {
			case 'apc_quote_number':
				$link = 'trash' === get_post_status( $post_id ) ? '' : get_edit_post_link( $post_id );
				$text = self::title( $quote );
				echo '<strong>' . ( $link ? '<a class="row-title" href="' . esc_url( $link ) . '">' . esc_html( $text ) . '</a>' : esc_html( $text ) ) . '</strong>';
				$source = self::source( $quote );
				$meta   = array_filter( array( $source ? $source[1] : '', self::summary( $quote ) ) );
				if ( $meta ) {
					echo '<span class="apc-quote-sub">' . esc_html( implode( ' · ', $meta ) ) . '</span>';
				}
				break;
			case 'apc_quote_customer':
				echo esc_html( $quote['name'] ) . '<span class="apc-quote-sub"><a href="mailto:' . esc_attr( $quote['email'] ) . '">' . esc_html( $quote['email'] ) . '</a></span>';
				break;
			case 'apc_quote_total':
				echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['total'] ) );
				break;
			case 'apc_quote_status':
				self::status_badge( $quote['status'] );
				break;
			case 'apc_quote_date':
				$time = (int) $quote['created'];
				printf(
					'<time datetime="%1$s" title="%2$s">%3$s</time>',
					esc_attr( wp_date( 'c', $time ) ),
					esc_attr( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time ) ),
					esc_html( wp_date( get_option( 'date_format' ), $time ) )
				);
				echo '<span class="apc-quote-sub">' . esc_html( wp_date( get_option( 'time_format' ), $time ) ) . '</span>';
				break;
		}
	}

	/**
	 * Status badge.
	 *
	 * @param string $status Status key.
	 */
	private static function status_badge( $status ) {
		$labels = APC_Quotes_Store::statuses();
		printf( '<mark class="apc-quote-status apc-quote-status--%1$s">%2$s</mark>', esc_attr( $status ), esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status ) );
	}

	/**
	 * Order created from a quote, if it still exists.
	 *
	 * @param array $quote Quote data.
	 * @return WC_Order|null
	 */
	private static function order( array $quote ) {
		$order = ! empty( $quote['order_id'] ) ? wc_get_order( $quote['order_id'] ) : null;
		return $order ? $order : null;
	}

	/**
	 * Signed admin-post URL.
	 *
	 * @param string $action Action.
	 * @param int    $id     Quote ID.
	 * @return string
	 */
	private static function action_url( $action, $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action . '&quote=' . $id ), $action . '_' . $id );
	}

	/**
	 * Row actions: View, Print, Convert to order / View order, Trash.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( APC_Quotes::POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'], $actions['view'] );
		$quote = APC_Quotes_Store::get( $post->ID );
		if ( ! $quote || 'trash' === $post->post_status ) {
			return $actions;
		}
		$out = array();
		if ( isset( $actions['edit'] ) ) {
			$out['edit'] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( get_edit_post_link( $post->ID ) ), esc_html__( 'View', 'advance-pricing-calculator' ) );
		}
		$out['apc_print'] = sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( APC_Quotes_Store::url( $quote ) ), esc_html__( 'Print', 'advance-pricing-calculator' ) );
		$order            = self::order( $quote );
		if ( $order ) {
			$out['apc_order'] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( $order->get_edit_order_url() ),
				/* translators: %s: order number */
				esc_html( sprintf( __( 'Order #%s', 'advance-pricing-calculator' ), $order->get_order_number() ) )
			);
		} elseif ( current_user_can( 'edit_shop_orders' ) ) {
			$out['apc_convert'] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( self::action_url( self::CONVERT, $post->ID ) ), esc_html__( 'Convert to order', 'advance-pricing-calculator' ) );
		}
		unset( $actions['edit'] );
		return $out + $actions;
	}

	/**
	 * No bulk "Edit".
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function bulk_actions( $actions ) {
		unset( $actions['edit'] );
		return $actions;
	}

	/**
	 * Restore a trashed quote as it was (core restores posts as drafts).
	 *
	 * @param string $new_status      Status core will use.
	 * @param int    $post_id         Post ID.
	 * @param string $previous_status Status before trashing.
	 * @return string
	 */
	public static function untrash_status( $new_status, $post_id, $previous_status ) {
		return APC_Quotes::POST_TYPE === get_post_type( $post_id ) && $previous_status ? $previous_status : $new_status;
	}

	/**
	 * Status filter links above the list.
	 *
	 * @param array $views Views.
	 * @return array
	 */
	public static function views( $views ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
		$current = isset( $_GET['apc_quote_status'] ) ? sanitize_key( wp_unslash( $_GET['apc_quote_status'] ) ) : '';
		$base    = admin_url( 'edit.php?post_type=' . APC_Quotes::POST_TYPE );
		$out     = array();
		// Every quote is stored as "publish": the core Published / Mine links only repeat All.
		unset( $views['publish'], $views['mine'] );
		foreach ( $views as $key => $html ) {
			if ( 'all' === $key && '' !== $current ) {
				$html = str_replace( array( 'class="current" ', ' aria-current="page"' ), '', $html );
			}
			$out[ $key ] = $html;
			if ( 'all' !== $key ) {
				continue;
			}
			foreach ( APC_Quotes_Store::statuses() as $status => $label ) {
				$count = self::count_status( $status );
				if ( ! $count ) {
					continue;
				}
				$out[ 'apc_' . $status ] = sprintf(
					'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
					esc_url( add_query_arg( 'apc_quote_status', $status, $base ) ),
					$current === $status ? ' class="current" aria-current="page"' : '',
					esc_html( $label ),
					(int) $count
				);
			}
		}
		return $out;
	}

	/**
	 * Count quotes with a status.
	 *
	 * @param string $status Status.
	 * @return int
	 */
	private static function count_status( $status ) {
		$query = new WP_Query(
			array(
				'post_type'      => APC_Quotes::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin list counts only.
				'meta_query'     => array(
					array(
						'key'   => '_apc_quote_status',
						'value' => $status,
					),
				),
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * Apply the status filter.
	 *
	 * @param WP_Query $query Query.
	 */
	public static function filter_list( $query ) {
		if ( ! $query->is_main_query() || APC_Quotes::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
		$status = isset( $_GET['apc_quote_status'] ) ? sanitize_key( wp_unslash( $_GET['apc_quote_status'] ) ) : '';
		if ( '' !== $status && array_key_exists( $status, APC_Quotes_Store::statuses() ) ) {
			$query->set( 'meta_key', '_apc_quote_status' );
			$query->set( 'meta_value', $status );
		}
	}

	/**
	 * List search also matches the stored quote (customer name, email, product), as titles no longer hold the name.
	 *
	 * @param string   $search SQL.
	 * @param WP_Query $query  Query.
	 * @return string
	 */
	public static function search( $search, $query ) {
		global $wpdb;
		$term = (string) $query->get( 's' );
		if ( '' === $search || '' === $term || ! $query->is_main_query() || APC_Quotes::POST_TYPE !== $query->get( 'post_type' ) ) {
			return $search;
		}
		$like = '%' . $wpdb->esc_like( $term ) . '%';
		$meta = $wpdb->prepare( "EXISTS ( SELECT 1 FROM {$wpdb->postmeta} apcm WHERE apcm.post_id = {$wpdb->posts}.ID AND apcm.meta_key = %s AND apcm.meta_value LIKE %s )", APC_Quotes_Store::META, $like );
		$id   = absint( ltrim( $term, '#' ) );
		$or   = $meta . ( $id ? $wpdb->prepare( " OR {$wpdb->posts}.ID = %d", $id ) : '' );
		return preg_replace( '/^\s*AND\s*\(/', ' AND ( ( ' . $or . ' ) OR (', $search, 1 ) . ')';
	}

	/*
	 * ------------------------------------------------------------------
	 * Quote screen.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Screen heading "Quote #N" instead of the generic "Quote".
	 */
	public static function screen_title() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- heading only.
		$id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		if ( ! $id || APC_Quotes::POST_TYPE !== get_post_type( $id ) ) {
			return;
		}
		$object = get_post_type_object( APC_Quotes::POST_TYPE );
		/* translators: %d: quote number */
		$object->labels->edit_item = sprintf( __( 'Quote #%d', 'advance-pricing-calculator' ), $id );
	}

	/**
	 * Meta boxes: details, customer, actions.
	 */
	public static function quote_meta_boxes() {
		remove_meta_box( 'submitdiv', APC_Quotes::POST_TYPE, 'side' );
		remove_meta_box( 'slugdiv', APC_Quotes::POST_TYPE, 'normal' );
		add_meta_box( 'apc-quote-summary', __( 'Quote details', 'advance-pricing-calculator' ), array( __CLASS__, 'render_summary' ), APC_Quotes::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'apc-quote-customer', __( 'Customer', 'advance-pricing-calculator' ), array( __CLASS__, 'render_customer' ), APC_Quotes::POST_TYPE, 'normal', 'default' );
		add_meta_box( 'apc-quote-actions', __( 'Quote actions', 'advance-pricing-calculator' ), array( __CLASS__, 'render_actions' ), APC_Quotes::POST_TYPE, 'side', 'high' );
	}

	/**
	 * Details: header (number, status, dates) and the quoted line.
	 *
	 * @param WP_Post $post Quote.
	 */
	public static function render_summary( $post ) {
		$quote = APC_Quotes_Store::get( $post->ID );
		if ( ! $quote ) {
			echo '<p>' . esc_html__( 'This quote has no data.', 'advance-pricing-calculator' ) . '</p>';
			return;
		}
		$product_link = get_edit_post_link( $quote['product_id'] );
		$date_format  = get_option( 'date_format' );
		$source       = self::source( $quote );
		$expired      = (int) $quote['valid_until'] < time() && ! in_array( $quote['status'], array( 'accepted', 'converted' ), true );
		?>
		<div class="apc-quote-head">
			<h2 class="apc-quote-head__title">
				<?php echo esc_html( self::title( $quote ) ); ?>
				<?php self::status_badge( $quote['status'] ); ?>
			</h2>
			<p class="apc-quote-head__meta">
				<?php
				/* translators: %s: date and time */
				echo esc_html( sprintf( __( 'Requested %s', 'advance-pricing-calculator' ), wp_date( $date_format . ' ' . get_option( 'time_format' ), (int) $quote['created'] ) ) );
				echo ' &middot; ';
				/* translators: %s: date */
				echo esc_html( sprintf( $expired ? __( 'Expired %s', 'advance-pricing-calculator' ) : __( 'Valid until %s', 'advance-pricing-calculator' ), wp_date( $date_format, (int) $quote['valid_until'] ) ) );
				?>
			</p>
		</div>
		<table class="widefat apc-quote-items">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Item', 'advance-pricing-calculator' ); ?></th>
					<th scope="col" class="apc-quote-num"><?php esc_html_e( 'Unit price', 'advance-pricing-calculator' ); ?></th>
					<th scope="col" class="apc-quote-num"><?php esc_html_e( 'Qty', 'advance-pricing-calculator' ); ?></th>
					<th scope="col" class="apc-quote-num"><?php esc_html_e( 'Total', 'advance-pricing-calculator' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td class="apc-quote-item">
						<?php echo $product_link ? '<a class="apc-quote-item__name" href="' . esc_url( $product_link ) . '">' . esc_html( $quote['product_name'] ) . '</a>' : '<span class="apc-quote-item__name">' . esc_html( $quote['product_name'] ) . '</span>'; ?>
						<?php if ( '' !== (string) $quote['sku'] ) : ?>
							<span class="apc-quote-sub">
								<?php
								/* translators: %s: SKU */
								echo esc_html( sprintf( __( 'SKU: %s', 'advance-pricing-calculator' ), $quote['sku'] ) );
								?>
							</span>
						<?php endif; ?>
						<table class="apc-quote-meta">
							<?php if ( $source ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( $source[0] ); ?>:</th>
									<td><?php echo $source[2] ? '<a href="' . esc_url( $source[2] ) . '">' . esc_html( $source[1] ) . '</a>' : esc_html( $source[1] ); ?></td>
								</tr>
							<?php endif; ?>
							<?php foreach ( (array) $quote['lines'] as $line ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( $line[0] ); ?>:</th>
									<td><?php echo esc_html( $line[1] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</table>
					</td>
					<td class="apc-quote-num" data-colname="<?php esc_attr_e( 'Unit price', 'advance-pricing-calculator' ); ?>"><?php echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['unit'] ) ); ?></td>
					<td class="apc-quote-num" data-colname="<?php esc_attr_e( 'Qty', 'advance-pricing-calculator' ); ?>">&times; <?php echo (int) $quote['quantity']; ?></td>
					<td class="apc-quote-num" data-colname="<?php esc_attr_e( 'Total', 'advance-pricing-calculator' ); ?>"><?php echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['total'] ) ); ?></td>
				</tr>
			</tbody>
			<tfoot>
				<tr>
					<th scope="row" colspan="3" class="apc-quote-num"><?php esc_html_e( 'Quote total:', 'advance-pricing-calculator' ); ?></th>
					<td class="apc-quote-num"><strong><?php echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['total'] ) ); ?></strong></td>
				</tr>
			</tfoot>
		</table>
		<?php
	}

	/**
	 * Customer box.
	 *
	 * @param WP_Post $post Quote.
	 */
	public static function render_customer( $post ) {
		$quote = APC_Quotes_Store::get( $post->ID );
		if ( ! $quote ) {
			return;
		}
		$user = ! empty( $quote['user_id'] ) ? get_userdata( $quote['user_id'] ) : false;
		?>
		<table class="apc-quote-fields">
			<tr>
				<th scope="row"><?php esc_html_e( 'Name', 'advance-pricing-calculator' ); ?></th>
				<td><?php echo '' !== (string) $quote['name'] ? esc_html( $quote['name'] ) : '&mdash;'; ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Email', 'advance-pricing-calculator' ); ?></th>
				<td><a href="mailto:<?php echo esc_attr( $quote['email'] ); ?>"><?php echo esc_html( $quote['email'] ); ?></a></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Phone', 'advance-pricing-calculator' ); ?></th>
				<td><?php echo '' !== (string) $quote['phone'] ? '<a href="tel:' . esc_attr( $quote['phone'] ) . '">' . esc_html( $quote['phone'] ) . '</a>' : '&mdash;'; ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Account', 'advance-pricing-calculator' ); ?></th>
				<td>
					<?php if ( $user ) : ?>
						<a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>"><?php echo esc_html( $user->display_name ); ?></a>
					<?php else : ?>
						<?php esc_html_e( 'Guest', 'advance-pricing-calculator' ); ?>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Note', 'advance-pricing-calculator' ); ?></th>
				<td><?php echo '' !== (string) $quote['note'] ? nl2br( esc_html( $quote['note'] ) ) : '&mdash;'; ?></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Actions box: status + Update, customer quote, order, trash.
	 *
	 * @param WP_Post $post Quote.
	 */
	public static function render_actions( $post ) {
		$quote = APC_Quotes_Store::get( $post->ID );
		if ( ! $quote ) {
			return;
		}
		wp_nonce_field( 'apc_quote_status', 'apc_quote_status_nonce' );
		$order = self::order( $quote );
		?>
		<input type="hidden" name="post_status" value="publish" />
		<div class="submitbox apc-quote-actions">
			<div class="apc-quote-actions__section">
				<label for="apc_quote_status"><?php esc_html_e( 'Status', 'advance-pricing-calculator' ); ?></label>
				<select id="apc_quote_status" name="apc_quote_status" class="widefat">
					<?php foreach ( APC_Quotes_Store::statuses() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $quote['status'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="apc-quote-actions__section">
				<span class="apc-quote-actions__label"><?php esc_html_e( 'Customer quote', 'advance-pricing-calculator' ); ?></span>
				<div class="apc-quote-actions__buttons">
					<a class="button" href="<?php echo esc_url( APC_Quotes_Store::url( $quote ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View / Print', 'advance-pricing-calculator' ); ?></a>
					<a class="button" href="<?php echo esc_url( self::action_url( self::SEND, $post->ID ) ); ?>"><?php esc_html_e( 'Send to customer', 'advance-pricing-calculator' ); ?></a>
				</div>
				<p class="description"><?php esc_html_e( 'Send emails the quote link to the customer and marks a new quote as Sent.', 'advance-pricing-calculator' ); ?></p>
			</div>
			<div class="apc-quote-actions__section">
				<span class="apc-quote-actions__label"><?php esc_html_e( 'Order', 'advance-pricing-calculator' ); ?></span>
				<?php if ( $order ) : ?>
					<p>
						<?php
						/* translators: %s: order number link */
						printf( esc_html__( 'Converted to order %s.', 'advance-pricing-calculator' ), '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>' );
						?>
					</p>
					<?php if ( $order->needs_payment() ) : ?>
						<label for="apc_quote_pay_link"><?php esc_html_e( 'Payment link for the customer', 'advance-pricing-calculator' ); ?></label>
						<input type="text" id="apc_quote_pay_link" class="widefat" readonly value="<?php echo esc_attr( $order->get_checkout_payment_url() ); ?>" />
					<?php endif; ?>
				<?php elseif ( current_user_can( 'edit_shop_orders' ) ) : ?>
					<div class="apc-quote-actions__buttons">
						<a class="button" href="<?php echo esc_url( self::action_url( self::CONVERT, $post->ID ) ); ?>"><?php esc_html_e( 'Convert to order', 'advance-pricing-calculator' ); ?></a>
					</div>
					<p class="description"><?php esc_html_e( 'Creates a pending order with the quoted line and price, and gives you a payment link for the customer.', 'advance-pricing-calculator' ); ?></p>
				<?php endif; ?>
			</div>
			<div id="major-publishing-actions">
				<?php if ( current_user_can( 'delete_post', $post->ID ) ) : ?>
					<div id="delete-action">
						<a class="submitdelete deletion" href="<?php echo esc_url( get_delete_post_link( $post->ID ) ); ?>"><?php esc_html_e( 'Move to Trash', 'advance-pricing-calculator' ); ?></a>
					</div>
				<?php endif; ?>
				<div id="publishing-action">
					<button type="submit" name="save" class="button button-primary"><?php esc_html_e( 'Update', 'advance-pricing-calculator' ); ?></button>
				</div>
				<div class="clear"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save the status.
	 *
	 * @param int     $post_id Quote ID.
	 * @param WP_Post $post    Quote.
	 */
	public static function save_quote( $post_id, $post ) {
		$nonce = isset( $_POST['apc_quote_status_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['apc_quote_status_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'apc_quote_status' ) || ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['apc_quote_status'] ) ) {
			return;
		}
		$status = sanitize_key( wp_unslash( $_POST['apc_quote_status'] ) );
		if ( array_key_exists( $status, APC_Quotes_Store::statuses() ) ) {
			APC_Quotes_Store::update( $post_id, array( 'status' => $status ) );
		}
	}

	/**
	 * Convert to order (admin-post).
	 */
	public static function convert() {
		$id = isset( $_GET['quote'] ) ? absint( wp_unslash( $_GET['quote'] ) ) : 0;
		check_admin_referer( self::CONVERT . '_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) || ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'advance-pricing-calculator' ), 403 );
		}
		$order = APC_Quotes_Store::convert_to_order( $id );
		$args  = is_wp_error( $order ) ? array( 'apc_quote_error' => rawurlencode( $order->get_error_message() ) ) : array( 'apc_quote_converted' => $order->get_id() );
		wp_safe_redirect( add_query_arg( $args, get_edit_post_link( $id, 'raw' ) ) );
		exit;
	}

	/**
	 * Send the quote link to the customer (admin-post). A new quote becomes "Sent".
	 */
	public static function send() {
		$id = isset( $_GET['quote'] ) ? absint( wp_unslash( $_GET['quote'] ) ) : 0;
		check_admin_referer( self::SEND . '_' . $id );
		if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'advance-pricing-calculator' ), 403 );
		}
		$quote = APC_Quotes_Store::get( $id );
		$sent  = $quote && APC_Quotes_Mail::customer( $id );
		if ( $sent && 'new' === $quote['status'] ) {
			APC_Quotes_Store::update( $id, array( 'status' => 'sent' ) );
		}
		$args = $sent ? array( 'apc_quote_sent' => 1 ) : array( 'apc_quote_error' => rawurlencode( __( 'The email could not be sent.', 'advance-pricing-calculator' ) ) );
		wp_safe_redirect( add_query_arg( $args, get_edit_post_link( $id, 'raw' ) ) );
		exit;
	}

	/**
	 * Notices on the quote screen.
	 */
	public static function notices() {
		$screen = get_current_screen();
		if ( ! $screen || APC_Quotes::POST_TYPE !== $screen->id ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		if ( isset( $_GET['apc_quote_converted'] ) ) {
			$order = wc_get_order( absint( wp_unslash( $_GET['apc_quote_converted'] ) ) );
			if ( $order ) {
				printf(
					'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
					wp_kses_post(
						sprintf(
							/* translators: 1: order link, 2: payment link */
							__( 'Pending order %1$s created. Send the customer this payment link: %2$s', 'advance-pricing-calculator' ),
							'<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>',
							'<a href="' . esc_url( $order->get_checkout_payment_url() ) . '" target="_blank" rel="noopener">' . esc_html( $order->get_checkout_payment_url() ) . '</a>'
						)
					)
				);
			}
		}
		if ( isset( $_GET['apc_quote_sent'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Quote emailed to the customer.', 'advance-pricing-calculator' ) . '</p></div>';
		}
		if ( isset( $_GET['apc_quote_error'] ) ) {
			printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( sanitize_text_field( wp_unslash( $_GET['apc_quote_error'] ) ) ) );
		}
		// phpcs:enable
	}

	/**
	 * "Quote updated." instead of "Post updated."
	 *
	 * @param array $messages Messages.
	 * @return array
	 */
	public static function updated_messages( $messages ) {
		$messages[ APC_Quotes::POST_TYPE ] = array_fill( 0, 11, '' );
		$messages[ APC_Quotes::POST_TYPE ][1] = __( 'Quote updated.', 'advance-pricing-calculator' );
		$messages[ APC_Quotes::POST_TYPE ][4] = __( 'Quote updated.', 'advance-pricing-calculator' );
		$messages[ APC_Quotes::POST_TYPE ][6] = __( 'Quote updated.', 'advance-pricing-calculator' );
		return $messages;
	}
}
