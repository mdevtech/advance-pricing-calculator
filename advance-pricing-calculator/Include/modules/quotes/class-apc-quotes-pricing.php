<?php
/**
 * Quotes: server-side price of the measurements the customer entered.
 *
 * Builds a throw-away cart item from the posted product form exactly the way WooCommerce
 * does on add to cart (woocommerce_add_cart_item_data + woocommerce_add_cart_item), so the
 * classic measurement engine (APC_Price_Engine, 9 types, simple + variable) and the formula
 * calculator price it with their own server code. A price sent by the browser is never used.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Quotes_Pricing {

	/**
	 * True while a quote price is being built (other modules can skip side effects).
	 *
	 * @var bool
	 */
	private static $evaluating = false;

	/**
	 * Is a quote price being built right now.
	 *
	 * Modules hooked to woocommerce_add_cart_item_data / woocommerce_add_cart_item /
	 * woocommerce_add_to_cart_validation should not change the real cart while this is true.
	 *
	 * @return bool
	 */
	public static function is_evaluating() {
		return self::$evaluating;
	}

	/**
	 * Posted variation attributes (attribute_*).
	 *
	 * @return array
	 */
	private static function posted_variation() {
		$attributes = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only; callers verify their own nonce.
		foreach ( $_REQUEST as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'attribute_' ) && is_scalar( $value ) ) {
				$attributes[ sanitize_title( wp_unslash( $key ) ) ] = wc_clean( wp_unslash( $value ) );
			}
		}
		return $attributes;
	}

	/**
	 * Price the posted product form.
	 *
	 * @param int  $product_id   Parent product ID.
	 * @param int  $variation_id Variation ID (0 for simple products).
	 * @param int  $quantity     Quantity.
	 * @param bool $validate     Also run the add to cart validation (min/max, required fields).
	 * @return array {
	 *     ok: bool, errors: string[], unit: float, total: float, quantity: int,
	 *     measure: float|null, lines: array[], cart_data: array, product_id: int, variation_id: int
	 * }
	 */
	public static function evaluate( $product_id, $variation_id, $quantity, $validate = false ) {
		$result = array(
			'ok'           => false,
			'errors'       => array(),
			'unit'         => 0.0,
			'total'        => 0.0,
			'quantity'     => max( 1, absint( $quantity ) ),
			'measure'      => null,
			'lines'        => array(),
			'cart_data'    => array(),
			'product_id'   => absint( $product_id ),
			'variation_id' => absint( $variation_id ),
		);

		$parent = wc_get_product( $result['product_id'] );
		if ( ! $parent || $parent->is_type( 'variation' ) ) {
			$result['errors'][] = __( 'This product cannot be quoted.', 'advance-pricing-calculator' );
			return $result;
		}

		$product = $parent;
		if ( $parent->is_type( 'variable' ) ) {
			$variation = $result['variation_id'] ? wc_get_product( $result['variation_id'] ) : null;
			if ( ! $variation || ! $variation->is_type( 'variation' ) || $variation->get_parent_id() !== $parent->get_id() ) {
				$result['errors'][] = __( 'Please choose product options first.', 'advance-pricing-calculator' );
				return $result;
			}
			$product = $variation;
		} else {
			$result['variation_id'] = 0;
		}

		$variation_attrs = $result['variation_id'] ? self::posted_variation() : array();
		$kind            = APC_Quotes::kind( $parent );

		self::$evaluating = true;
		$notices          = self::stash_notices();

		try {
			if ( $validate ) {
				/** This filter is documented in woocommerce/includes/class-wc-form-handler.php */
				$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $result['product_id'], $result['quantity'], $result['variation_id'], $variation_attrs );
				$errors = self::collected_errors();
				if ( ! $passed ) {
					$result['errors'] = $errors ? $errors : array( __( 'Please check the measurements you entered.', 'advance-pricing-calculator' ) );
					return $result;
				}
			}

			/** This filter is documented in woocommerce/includes/class-wc-cart.php */
			$data = (array) apply_filters( 'woocommerce_add_cart_item_data', array(), $result['product_id'], $result['variation_id'], $result['quantity'] );

			$item = array_merge(
				$data,
				array(
					'key'          => 'apc-quote',
					'product_id'   => $result['product_id'],
					'variation_id' => $result['variation_id'],
					'variation'    => $variation_attrs,
					'quantity'     => $result['quantity'],
					'data'         => wc_get_product( $product->get_id() ),
				)
			);
			/** This filter is documented in woocommerce/includes/class-wc-cart.php */
			$item = apply_filters( 'woocommerce_add_cart_item', $item, 'apc-quote' );

			$unit    = ( isset( $item['data'] ) && is_a( $item['data'], 'WC_Product' ) ) ? (float) $item['data']->get_price() : 0.0;
			$measure = 'classic' === $kind ? self::classic_measure( $parent, $item ) : null;

			$valid = $unit > 0;
			if ( 'classic' === $kind ) {
				$valid = $valid && null !== $measure && $measure > 0;
			} elseif ( 'formula' === $kind ) {
				$valid = $valid && empty( $item['apc_error'] ) && ! empty( $item['apc'] );
			}

			if ( ! $valid ) {
				$errors           = self::collected_errors();
				$result['errors'] = $errors ? $errors : array( __( 'Please complete the measurements before requesting a quote.', 'advance-pricing-calculator' ) );
				return $result;
			}

			$decimals          = wc_get_price_decimals();
			$result['ok']      = true;
			$result['unit']    = (float) wc_format_decimal( $unit, $decimals );
			$result['total']   = (float) wc_format_decimal( $unit * $result['quantity'], $decimals );
			$result['measure'] = $measure;
			$result['lines']   = self::lines( $item );

			unset( $item['data'], $item['key'], $item['data_hash'] );
			$result['cart_data'] = self::scalar_tree( $item );
		} finally {
			self::restore_notices( $notices );
			self::$evaluating = false;
		}

		return $result;
	}

	/**
	 * Measured quantity (pricing unit) of a classic measurement item.
	 *
	 * @param WC_Product $parent Parent product.
	 * @param array      $item   Cart item.
	 * @return float|null
	 */
	private static function classic_measure( $parent, array $item ) {
		$type = (string) get_post_meta( $parent->get_id(), '_pc_measurement_type', true );
		if ( $parent->is_type( 'variable' ) ) {
			if ( ! isset( $item['pcv_quantity_needed'] ) || '' === (string) $item['pcv_quantity_needed'] ) {
				return null;
			}
			$measure = APC_Price_Engine::variable_quantity( $parent->get_id(), $type, $item );
		} elseif ( isset( $item['pc_product_type'] ) && 'pc_boxtiles_product' === $item['pc_product_type'] ) {
			$measure = isset( $item['pc_quantity_needed'] ) ? (float) $item['pc_quantity_needed'] : null;
		} else {
			$measure = APC_Price_Engine::simple_quantity( $parent->get_id(), $type, $item );
		}
		return null === $measure ? null : (float) $measure;
	}

	/**
	 * Display lines of the item, the same lines the cart shows (plain text).
	 *
	 * @param array $item Cart item.
	 * @return array List of array( label, value ).
	 */
	private static function lines( array $item ) {
		/** This filter is documented in woocommerce/includes/wc-template-functions.php */
		$raw   = (array) apply_filters( 'woocommerce_get_item_data', array(), $item );
		$lines = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = isset( $row['key'] ) ? $row['key'] : ( isset( $row['name'] ) ? $row['name'] : '' );
			$value = isset( $row['display'] ) && '' !== (string) $row['display'] ? $row['display'] : ( isset( $row['value'] ) ? $row['value'] : '' );
			$label = trim( html_entity_decode( wp_strip_all_tags( (string) $label ), ENT_QUOTES, 'UTF-8' ) );
			$value = trim( html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $label || '' === $value || 0 === strpos( $label, '_' ) ) {
				continue;
			}
			$lines[] = array( $label, $value );
		}
		return $lines;
	}

	/**
	 * Keep only scalars and arrays (safe to store).
	 *
	 * @param array $data Data.
	 * @return array
	 */
	private static function scalar_tree( array $data ) {
		$out = array();
		foreach ( $data as $key => $value ) {
			if ( is_array( $value ) ) {
				$out[ $key ] = self::scalar_tree( $value );
			} elseif ( is_scalar( $value ) || null === $value ) {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}

	/**
	 * Take the current notices aside so validation messages do not reach the shopper's session.
	 *
	 * @return array|null
	 */
	private static function stash_notices() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return null;
		}
		$notices = wc_get_notices();
		wc_clear_notices();
		return $notices;
	}

	/**
	 * Error notices added since stash_notices().
	 *
	 * @return string[]
	 */
	private static function collected_errors() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return array();
		}
		$errors = array();
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			$text = is_array( $notice ) ? ( isset( $notice['notice'] ) ? $notice['notice'] : '' ) : $notice;
			$text = trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $text ) {
				$errors[] = $text;
			}
		}
		return array_values( array_unique( $errors ) );
	}

	/**
	 * Put the shopper's notices back.
	 *
	 * @param array|null $notices From stash_notices().
	 */
	private static function restore_notices( $notices ) {
		if ( null === $notices || ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		wc_set_notices( $notices );
	}
}
