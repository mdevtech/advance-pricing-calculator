<?php
/**
 * Quotes: storage (private apc_quote posts) and conversion to an order.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Quotes_Store {

	const META = '_apc_quote';

	/**
	 * Register the private post type. Listed under Price Calculators > Quotes.
	 */
	public static function register() {
		$show = APC_Quotes::enabled() || self::has_quotes();
		register_post_type(
			APC_Quotes::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Quotes', 'advance-pricing-calculator' ),
					'singular_name'      => __( 'Quote', 'advance-pricing-calculator' ),
					'menu_name'          => __( 'Quotes', 'advance-pricing-calculator' ),
					'all_items'          => __( 'Quotes', 'advance-pricing-calculator' ),
					'edit_item'          => __( 'Quote', 'advance-pricing-calculator' ),
					'search_items'       => __( 'Search quotes', 'advance-pricing-calculator' ),
					'not_found'          => __( 'No quotes yet.', 'advance-pricing-calculator' ),
					'not_found_in_trash' => __( 'No quotes found in Trash.', 'advance-pricing-calculator' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => $show ? 'edit.php?post_type=' . APC_Calculator::POST_TYPE : false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'supports'            => false,
				'capability_type'     => 'shop_order',
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
				'rewrite'             => false,
				'query_var'           => false,
			)
		);
	}

	/**
	 * Any quote saved (keeps the menu visible after quotes are switched off).
	 *
	 * @return bool
	 */
	private static function has_quotes() {
		// Runs before the post type is registered, so wp_count_posts() would always return nothing here.
		global $wpdb;
		$found = wp_cache_get( 'apc_has_quotes', 'apc' );
		if ( false === $found ) {
			$found = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status IN ( 'publish', 'draft', 'trash' ) LIMIT 1", APC_Quotes::POST_TYPE ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_cache_set( 'apc_has_quotes', $found, 'apc' );
		}
		return $found > 0;
	}

	/**
	 * Status labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'new'       => __( 'New', 'advance-pricing-calculator' ),
			'sent'      => __( 'Sent', 'advance-pricing-calculator' ),
			'accepted'  => __( 'Accepted', 'advance-pricing-calculator' ),
			'declined'  => __( 'Declined', 'advance-pricing-calculator' ),
			'converted' => __( 'Converted', 'advance-pricing-calculator' ),
		);
	}

	/**
	 * Save a new quote.
	 *
	 * @param array $eval     From APC_Quotes_Pricing::evaluate() (ok = true).
	 * @param array $customer name, email, phone, note.
	 * @return int|WP_Error Quote ID.
	 */
	public static function create( array $eval, array $customer ) {
		$product = wc_get_product( $eval['variation_id'] ? $eval['variation_id'] : $eval['product_id'] );
		$id      = wp_insert_post(
			array(
				'post_type'   => APC_Quotes::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $customer['name'] . ' - ' . ( $product ? $product->get_name() : '' ),
				'post_author' => 0,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		// The number is the post ID, known only after the insert.
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => self::title( $id, $product ? $product->get_name() : '' ),
			)
		);
		$now  = time();
		$data = array(
			'key'          => wp_generate_password( 24, false ),
			'status'       => 'new',
			'product_id'   => (int) $eval['product_id'],
			'variation_id' => (int) $eval['variation_id'],
			'product_name' => $product ? $product->get_name() : '',
			'sku'          => $product ? $product->get_sku() : '',
			'quantity'     => (int) $eval['quantity'],
			'unit'         => (float) $eval['unit'],
			'total'        => (float) $eval['total'],
			'measure'      => $eval['measure'],
			'lines'        => $eval['lines'],
			'cart_data'    => $eval['cart_data'],
			'currency'     => get_woocommerce_currency(),
			'name'         => $customer['name'],
			'email'        => $customer['email'],
			'phone'        => $customer['phone'],
			'note'         => $customer['note'],
			'user_id'      => get_current_user_id(),
			'created'      => $now,
			'valid_until'  => $now + APC_Quotes::validity_days() * DAY_IN_SECONDS,
			'order_id'     => 0,
		);
		update_post_meta( $id, self::META, wp_slash( $data ) );
		update_post_meta( $id, '_apc_quote_status', 'new' );

		/**
		 * Fires after a quote request is saved.
		 *
		 * @since 1.2.0
		 * @param int   $id   Quote ID.
		 * @param array $data Quote data.
		 */
		do_action( 'apc_quote_created', $id, $data );
		return $id;
	}

	/**
	 * Quote title, e.g. "Quote #17208 — Banner".
	 *
	 * @param int    $id           Quote ID.
	 * @param string $product_name Product name.
	 * @return string
	 */
	public static function title( $id, $product_name ) {
		/* translators: %d: quote number */
		$title = sprintf( __( 'Quote #%d', 'advance-pricing-calculator' ), $id );
		return '' === (string) $product_name ? $title : $title . ' — ' . $product_name;
	}

	/**
	 * Quote data.
	 *
	 * @param int $id Quote ID.
	 * @return array|null
	 */
	public static function get( $id ) {
		$id = absint( $id );
		if ( ! $id || APC_Quotes::POST_TYPE !== get_post_type( $id ) ) {
			return null;
		}
		$data = get_post_meta( $id, self::META, true );
		if ( ! is_array( $data ) ) {
			return null;
		}
		$data['id']     = $id;
		$data['status'] = isset( $data['status'] ) && array_key_exists( $data['status'], self::statuses() ) ? $data['status'] : 'new';
		return $data;
	}

	/**
	 * Update some fields.
	 *
	 * @param int   $id      Quote ID.
	 * @param array $changes Field => value.
	 */
	public static function update( $id, array $changes ) {
		$data = get_post_meta( $id, self::META, true );
		if ( ! is_array( $data ) ) {
			return;
		}
		$data = array_merge( $data, $changes );
		update_post_meta( $id, self::META, wp_slash( $data ) );
		if ( isset( $changes['status'] ) ) {
			update_post_meta( $id, '_apc_quote_status', $changes['status'] );
		}
	}

	/**
	 * Customer link (secret key).
	 *
	 * @param array $quote Quote data.
	 * @return string
	 */
	public static function url( array $quote ) {
		return add_query_arg(
			array(
				'apc_quote' => (int) $quote['id'],
				'key'       => rawurlencode( $quote['key'] ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Formatted price in the quote currency.
	 *
	 * @param array $quote  Quote data.
	 * @param float $amount Amount.
	 * @return string HTML.
	 */
	public static function price( array $quote, $amount ) {
		return wc_price( $amount, array( 'currency' => isset( $quote['currency'] ) ? $quote['currency'] : '' ) );
	}

	/**
	 * Create a pending order from a quote.
	 *
	 * @param int $id Quote ID.
	 * @return WC_Order|WP_Error
	 */
	public static function convert_to_order( $id ) {
		$quote = self::get( $id );
		if ( ! $quote ) {
			return new WP_Error( 'apc_quote_missing', __( 'Quote not found.', 'advance-pricing-calculator' ) );
		}
		if ( ! empty( $quote['order_id'] ) ) {
			$existing = wc_get_order( $quote['order_id'] );
			if ( $existing ) {
				return $existing;
			}
		}
		$product = wc_get_product( $quote['variation_id'] ? $quote['variation_id'] : $quote['product_id'] );
		if ( ! $product ) {
			return new WP_Error( 'apc_quote_product', __( 'The quoted product no longer exists.', 'advance-pricing-calculator' ) );
		}

		$user_id = absint( $quote['user_id'] );
		if ( $user_id && ! get_userdata( $user_id ) ) {
			$user_id = 0;
		}
		$order = wc_create_order(
			array(
				'customer_id' => $user_id,
				'created_via' => 'apc_quote',
				'status'      => 'pending',
			)
		);
		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$name  = trim( (string) $quote['name'] );
		$parts = preg_split( '/\s+/', $name, 2 );
		$order->set_billing_first_name( isset( $parts[0] ) ? $parts[0] : '' );
		$order->set_billing_last_name( isset( $parts[1] ) ? $parts[1] : '' );
		$order->set_billing_email( $quote['email'] );
		$order->set_billing_phone( $quote['phone'] );
		$order->set_currency( $quote['currency'] ? $quote['currency'] : get_woocommerce_currency() );

		$values = array_merge(
			(array) $quote['cart_data'],
			array(
				'product_id'   => (int) $quote['product_id'],
				'variation_id' => (int) $quote['variation_id'],
				'quantity'     => (int) $quote['quantity'],
			)
		);

		$item = new WC_Order_Item_Product();
		$item->set_props(
			array(
				'name'         => $product->get_name(),
				'product_id'   => (int) $quote['product_id'],
				'variation_id' => (int) $quote['variation_id'],
				'quantity'     => (int) $quote['quantity'],
				'variation'    => isset( $values['variation'] ) ? (array) $values['variation'] : array(),
				'subtotal'     => (float) $quote['total'],
				'total'        => (float) $quote['total'],
			)
		);
		$item->set_tax_class( $product->get_tax_class() );
		// The measurement plugin adds its order line meta from legacy_values on woocommerce_new_order_item, as at checkout.
		$item->legacy_values = $values;
		if ( ! empty( $values['apc'] ) && class_exists( 'APC_Calculator_Front' ) ) {
			APC_Calculator_Front::create_order_line_item( $item, '', $values );
		}
		/* translators: %d: quote number */
		$item->add_meta_data( __( 'Quote', 'advance-pricing-calculator' ), sprintf( __( '#%d', 'advance-pricing-calculator' ), $quote['id'] ), true );
		$order->add_item( $item );

		$order->calculate_totals();
		$order->update_meta_data( '_apc_quote_id', $quote['id'] );
		/* translators: %d: quote number */
		$order->add_order_note( sprintf( __( 'Order created from quote #%d.', 'advance-pricing-calculator' ), $quote['id'] ) );
		$order->save();

		self::update(
			$quote['id'],
			array(
				'status'   => 'converted',
				'order_id' => $order->get_id(),
			)
		);

		/**
		 * Fires after a quote became an order.
		 *
		 * @since 1.2.0
		 * @param WC_Order $order Order.
		 * @param array    $quote Quote data.
		 */
		do_action( 'apc_quote_converted', $order, $quote );
		return $order;
	}
}
