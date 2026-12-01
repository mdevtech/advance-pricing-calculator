<?php
/**
 * Quotes: product page button, request form, AJAX endpoints, add to cart guard and the customer quote page.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Quotes_Front {

	const NONCE        = 'apc_quote_submit';
	const HONEYPOT     = 'apc_quote_website';
	const RATE_LIMIT   = 5;
	const RATE_WINDOW  = 600;
	const AJAX_CHECK   = 'apc_quote_check';
	const AJAX_SUBMIT  = 'apc_quote_submit';

	/**
	 * Product the button was rendered for (dialog is printed once in the footer).
	 *
	 * @var WC_Product|null
	 */
	private static $rendered = null;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'wp_loaded', array( __CLASS__, 'protect_ajax' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'pc_before_add_to_cart_button', array( __CLASS__, 'render_button' ), 50 );
		add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'render_button' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'render_dialog' ) );

		foreach ( array( self::AJAX_CHECK => 'ajax_check', self::AJAX_SUBMIT => 'ajax_submit' ) as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $method ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, $method ) );
		}

		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'guard_add_to_cart' ), 100, 5 );
		add_action( 'template_redirect', array( __CLASS__, 'quote_page' ), 1 );
	}

	/**
	 * Our AJAX requests carry the product form; never let WooCommerce treat them as an add to cart.
	 */
	public static function protect_ajax() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reads the action name.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( wp_doing_ajax() && in_array( $action, array( self::AJAX_CHECK, self::AJAX_SUBMIT ), true ) ) {
			unset( $_REQUEST['add-to-cart'], $_POST['add-to-cart'], $_GET['add-to-cart'] );
		}
	}

	/**
	 * Quote settings for the product of the current product page.
	 *
	 * @return array array( WC_Product|null, settings ).
	 */
	private static function current() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return array( null, APC_Quotes::settings_for( 0 ) );
		}
		$product = wc_get_product( get_queried_object_id() );
		return array( $product, APC_Quotes::settings_for( $product ) );
	}

	/**
	 * Script + style on product pages that can be quoted.
	 */
	public static function enqueue() {
		list( $product, $settings ) = self::current();
		if ( ! $product || 'off' === $settings['mode'] ) {
			return;
		}
		$url = PC_PCALCULATOR_INVOICES_URL . 'assets/modules/';
		wp_enqueue_style( 'apc-quotes', $url . 'quotes.css', array(), APC_Quotes::asset_version( 'quotes.css' ) );
		wp_enqueue_script( 'apc-quotes', $url . 'quotes.js', array( 'jquery' ), APC_Quotes::asset_version( 'quotes.js' ), true );
		wp_localize_script(
			'apc-quotes',
			'apcQuotes',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'check'     => self::AJAX_CHECK,
				'submit'    => self::AJAX_SUBMIT,
				'productId' => $product->get_id(),
				'mode'      => $settings['mode'],
				'i18n'      => array(
					'checking'      => __( 'Calculating…', 'advance-pricing-calculator' ),
					'sending'       => __( 'Sending…', 'advance-pricing-calculator' ),
					'incomplete'    => __( 'Please complete the measurements before requesting a quote.', 'advance-pricing-calculator' ),
					'required'      => __( 'This field is required.', 'advance-pricing-calculator' ),
					'email'         => __( 'Please enter a valid email address.', 'advance-pricing-calculator' ),
					'failed'        => __( 'The request could not be sent. Please try again.', 'advance-pricing-calculator' ),
					'chooseOptions' => __( 'Please choose product options first.', 'advance-pricing-calculator' ),
				),
			)
		);
	}

	/**
	 * "Request a quote" button + threshold notice, inside the add to cart form.
	 */
	public static function render_button() {
		global $product;
		if ( self::$rendered || ! $product || ! is_a( $product, 'WC_Product' ) || ! is_product() || get_queried_object_id() !== $product->get_id() ) {
			return;
		}
		$settings = APC_Quotes::settings_for( $product );
		if ( 'off' === $settings['mode'] ) {
			return;
		}
		self::$rendered = $product;
		APC_Quotes::template(
			'button.php',
			array(
				'product'  => $product,
				'settings' => $settings,
			)
		);
	}

	/**
	 * Request form dialog (outside the add to cart form, so forms are not nested).
	 */
	public static function render_dialog() {
		if ( ! self::$rendered ) {
			return;
		}
		$user = wp_get_current_user();
		APC_Quotes::template(
			'form.php',
			array(
				'product'  => self::$rendered,
				'intro'    => APC_Quotes::intro(),
				'nonce'    => wp_create_nonce( self::NONCE ),
				'honeypot' => self::HONEYPOT,
				'name'     => $user && $user->exists() ? trim( $user->first_name . ' ' . $user->last_name ) : '',
				'email'    => $user && $user->exists() ? $user->user_email : '',
				'phone'    => $user && $user->exists() ? (string) get_user_meta( $user->ID, 'billing_phone', true ) : '',
			)
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * AJAX.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Product, settings and price from the posted product form.
	 *
	 * @param bool $validate Run add to cart validation too.
	 * @return array array( WC_Product|null, settings, eval|null ).
	 */
	private static function posted_eval( $validate ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce checked by ajax_submit(); the check endpoint is read only.
		$product_id   = isset( $_POST['apc_quote_product'] ) ? absint( wp_unslash( $_POST['apc_quote_product'] ) ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0;
		$quantity     = isset( $_POST['quantity'] ) && is_scalar( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : 1;
		// phpcs:enable
		$quantity = min( 99999, max( 1, (int) $quantity ) );

		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product || $product->is_type( 'variation' ) || 'publish' !== $product->get_status() ) {
			return array( null, APC_Quotes::settings_for( 0 ), null );
		}
		$settings = APC_Quotes::settings_for( $product );
		if ( 'off' === $settings['mode'] ) {
			return array( $product, $settings, null );
		}
		return array( $product, $settings, APC_Quotes_Pricing::evaluate( $product_id, $variation_id, $quantity, $validate ) );
	}

	/**
	 * Price check for the live threshold switch and the form summary.
	 */
	public static function ajax_check() {
		list( , $settings, $eval ) = self::posted_eval( false );
		if ( null === $eval ) {
			wp_send_json_error( array( 'message' => __( 'Quotes are not available for this product.', 'advance-pricing-calculator' ) ), 400 );
		}
		wp_send_json_success( self::summary( $settings, $eval ) );
	}

	/**
	 * Public summary of an evaluation.
	 *
	 * @param array $settings Settings.
	 * @param array $eval     Evaluation.
	 * @return array
	 */
	private static function summary( array $settings, array $eval ) {
		return array(
			'ok'        => (bool) $eval['ok'],
			'over'      => APC_Quotes::is_over( $settings, $eval ),
			'message'   => $eval['ok'] ? '' : implode( ' ', $eval['errors'] ),
			'total'     => $eval['ok'] ? $eval['total'] : null,
			'totalHtml' => $eval['ok'] ? wc_price( $eval['total'] ) : '',
			'quantity'  => $eval['quantity'],
			'lines'     => $eval['ok'] ? $eval['lines'] : array(),
		);
	}

	/**
	 * Visitor IP (for the rate limit only; never stored in clear).
	 *
	 * @return string
	 */
	private static function ip() {
		$ip = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : '';
		if ( '' === $ip && isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}
		return (string) $ip;
	}

	/**
	 * Rate limit transient name.
	 *
	 * @return string
	 */
	private static function rate_key() {
		return 'apc_quote_rl_' . md5( self::ip() . wp_salt( 'nonce' ) );
	}

	/**
	 * Submit a quote request.
	 */
	public static function ajax_submit() {
		$nonce = isset( $_POST['apc_quote_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['apc_quote_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page and try again.', 'advance-pricing-calculator' ) ), 403 );
		}

		// Honeypot: answer like a success so bots learn nothing, save nothing.
		if ( isset( $_POST[ self::HONEYPOT ] ) && '' !== trim( (string) wp_unslash( $_POST[ self::HONEYPOT ] ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only checked for emptiness.
			wp_send_json_success(
				array(
					'message' => __( 'Thank you. We have received your request.', 'advance-pricing-calculator' ),
					'url'     => '',
				)
			);
		}

		/**
		 * Filters how many quote requests one visitor may send per window.
		 *
		 * @since 1.2.0
		 * @param int $limit Requests per 10 minutes.
		 */
		$limit = (int) apply_filters( 'apc_quote_rate_limit', self::RATE_LIMIT );
		$count = (int) get_transient( self::rate_key() );
		if ( $limit > 0 && $count >= $limit ) {
			wp_send_json_error( array( 'message' => __( 'You have sent several quote requests in a short time. Please try again in a few minutes.', 'advance-pricing-calculator' ) ), 429 );
		}

		$customer = array(
			'name'  => isset( $_POST['apc_quote_name'] ) ? sanitize_text_field( wp_unslash( $_POST['apc_quote_name'] ) ) : '',
			'email' => isset( $_POST['apc_quote_email'] ) ? sanitize_email( wp_unslash( $_POST['apc_quote_email'] ) ) : '',
			'phone' => isset( $_POST['apc_quote_phone'] ) ? wc_sanitize_phone_number( wp_unslash( $_POST['apc_quote_phone'] ) ) : '',
			'note'  => isset( $_POST['apc_quote_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['apc_quote_note'] ) ) : '',
		);
		$customer['name'] = mb_substr( $customer['name'], 0, 100 );
		$customer['phone'] = mb_substr( $customer['phone'], 0, 40 );
		$customer['note']  = mb_substr( $customer['note'], 0, 2000 );

		$fields = array();
		if ( '' === $customer['name'] ) {
			$fields['apc_quote_name'] = __( 'Please enter your name.', 'advance-pricing-calculator' );
		}
		if ( '' === $customer['email'] || ! is_email( $customer['email'] ) ) {
			$fields['apc_quote_email'] = __( 'Please enter a valid email address.', 'advance-pricing-calculator' );
		}
		if ( $fields ) {
			wp_send_json_error(
				array(
					'message' => __( 'Please check the highlighted fields.', 'advance-pricing-calculator' ),
					'fields'  => $fields,
				),
				400
			);
		}

		list( , , $eval ) = self::posted_eval( true );
		if ( null === $eval ) {
			wp_send_json_error( array( 'message' => __( 'Quotes are not available for this product.', 'advance-pricing-calculator' ) ), 400 );
		}
		if ( ! $eval['ok'] ) {
			wp_send_json_error( array( 'message' => implode( ' ', $eval['errors'] ) ), 400 );
		}

		$id = APC_Quotes_Store::create( $eval, $customer );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'The request could not be saved. Please try again.', 'advance-pricing-calculator' ) ), 500 );
		}
		set_transient( self::rate_key(), $count + 1, self::RATE_WINDOW );

		APC_Quotes_Mail::new_quote( $id );
		$quote = APC_Quotes_Store::get( $id );

		wp_send_json_success(
			array(
				/* translators: %d: quote number */
				'message' => sprintf( __( 'Thank you. Your quote #%d is ready and we have emailed you a copy.', 'advance-pricing-calculator' ), $id ),
				'url'     => APC_Quotes_Store::url( $quote ),
				'id'      => $id,
				'total'   => $quote['total'],
			)
		);
	}

	/*
	 * ------------------------------------------------------------------
	 * Add to cart guard.
	 * ------------------------------------------------------------------
	 */

	/**
	 * Refuse add to cart over the quote threshold (the page hides the button; this is the server check).
	 *
	 * @param bool  $passed       Passed so far.
	 * @param int   $product_id   Product ID.
	 * @param int   $quantity     Quantity.
	 * @param int   $variation_id Variation ID.
	 * @param array $variations   Attributes.
	 * @return bool
	 */
	public static function guard_add_to_cart( $passed, $product_id, $quantity = 1, $variation_id = 0, $variations = array() ) {
		if ( ! $passed || APC_Quotes_Pricing::is_evaluating() ) {
			return $passed;
		}
		$settings = APC_Quotes::settings_for( $product_id );
		if ( 'threshold' !== $settings['mode'] ) {
			return $passed;
		}
		$eval = APC_Quotes_Pricing::evaluate( $product_id, $variation_id, $quantity, false );
		if ( APC_Quotes::is_over( $settings, $eval ) ) {
			wc_add_notice( __( 'For this size we prepare a custom quote. Please use "Request a quote".', 'advance-pricing-calculator' ), 'error' );
			return false;
		}
		return $passed;
	}

	/*
	 * ------------------------------------------------------------------
	 * Customer quote page.
	 * ------------------------------------------------------------------
	 */

	/**
	 * ?apc_quote=ID&key=KEY : printable quote (no theme header/footer).
	 */
	public static function quote_page() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- access is checked with the secret key.
		if ( ! isset( $_GET['apc_quote'] ) ) {
			return;
		}
		$id  = absint( wp_unslash( $_GET['apc_quote'] ) );
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		// phpcs:enable
		$quote = APC_Quotes_Store::get( $id );
		if ( ! $quote || '' === $key || ! hash_equals( (string) $quote['key'], $key ) ) {
			wp_die( esc_html__( 'This quote link is not valid.', 'advance-pricing-calculator' ), esc_html__( 'Quote', 'advance-pricing-calculator' ), array( 'response' => 404 ) );
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		$order   = ! empty( $quote['order_id'] ) ? wc_get_order( $quote['order_id'] ) : null;
		$pay_url = ( $order && $order->needs_payment() ) ? $order->get_checkout_payment_url() : '';

		APC_Quotes::template(
			'quote-page.php',
			array(
				'quote'   => $quote,
				'store'   => self::store_details(),
				'css'     => PC_PCALCULATOR_INVOICES_URL . 'assets/modules/quotes.css?ver=' . rawurlencode( APC_Quotes::asset_version( 'quotes.css' ) ),
				'pay_url' => $pay_url,
			)
		);
		exit;
	}

	/**
	 * Store name, logo and address.
	 *
	 * @return array
	 */
	public static function store_details() {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
		$address = '';
		if ( function_exists( 'WC' ) && WC()->countries ) {
			$c       = WC()->countries;
			$address = $c->get_formatted_address(
				array(
					'address_1' => $c->get_base_address(),
					'address_2' => $c->get_base_address_2(),
					'city'      => $c->get_base_city(),
					'state'     => $c->get_base_state(),
					'postcode'  => $c->get_base_postcode(),
					'country'   => $c->get_base_country(),
				)
			);
		}
		return array(
			'name'    => get_bloginfo( 'name' ),
			'logo'    => $logo ? $logo : '',
			'address' => $address,
			'email'   => get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) ),
			'url'     => home_url( '/' ),
		);
	}
}
