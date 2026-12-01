<?php
/**
 * Server-side price calculation for measurement products.
 *
 * The cart must never trust a price sent by the browser. This class repeats the
 * same maths the product page shows (unit conversion + pricing ranges) using only
 * the measurements the customer entered and the product settings.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Price_Engine {

	/**
	 * Measurement types whose input is one value converted from an input unit to a pricing unit.
	 *
	 * @var array
	 */
	const SINGLE_VALUE_TYPES = array( 'weight', 'area', 'length', 'volume', 'incremental_length' );

	/**
	 * Conversion table, loaded once.
	 *
	 * @var array|null
	 */
	private static $table = null;

	/**
	 * Is this one of the single value measurement types.
	 *
	 * @param string $type Measurement type.
	 * @return bool
	 */
	public static function is_single_value_type( $type ) {
		return in_array( $type, self::SINGLE_VALUE_TYPES, true );
	}

	/**
	 * Input and pricing unit meta keys for a single value type.
	 *
	 * @param string $type Measurement type.
	 * @return array Array( input key, output key ).
	 */
	private static function unit_keys( $type ) {
		$keys = array(
			'weight'             => array( '_ext_weight_unit_meta', '_ext_weight_output_meta' ),
			'area'               => array( '_ext_area_unit_meta', '_ext_area_output_meta' ),
			'length'             => array( '_ext_length_unit_meta', '_ext_length_output_meta' ),
			'incremental_length' => array( '_ext_incremental_length_unit_meta', '_ext_incremental_length_output_unit_meta' ),
			'volume'             => array( '_ext_volume_unit_meta', '_ext_volume_output_meta' ),
		);
		return isset( $keys[ $type ] ) ? $keys[ $type ] : array( '', '' );
	}

	/**
	 * Convert an entered value to the pricing unit, the same way the product page does.
	 *
	 * @param int    $product_id Parent product ID.
	 * @param string $type       Measurement type.
	 * @param float  $value      Entered value (fractions already added).
	 * @param string $context    'simple' or 'variable' (the two scripts use their own tables).
	 * @return float|null Converted value, or null when the unit pair is not supported.
	 */
	public static function convert( $product_id, $type, $value, $context = 'simple' ) {
		if ( null === self::$table ) {
			self::$table = include __DIR__ . '/apc-unit-conversions.php';
		}

		list( $in_key, $out_key ) = self::unit_keys( $type );
		$from  = (string) get_post_meta( $product_id, $in_key, true );
		$to    = (string) get_post_meta( $product_id, $out_key, true );
		$value = (float) $value;

		if ( $from === $to ) {
			return $value;
		}

		$pairs = isset( self::$table[ $context ][ $type ] ) ? self::$table[ $context ][ $type ] : array();
		$pair  = $from . '>' . $to;

		if ( ! isset( $pairs[ $pair ] ) ) {
			// Incremental length falls back to the entered value on the product page.
			return ( 'incremental_length' === $type ) ? $value : null;
		}

		list( $operator, $factor, $decimals ) = $pairs[ $pair ];
		$result = ( '/' === $operator ) ? $value / $factor : $value * $factor;

		if ( null !== $decimals ) {
			$result = round( $result, (int) $decimals );
		}

		return $result;
	}

	/**
	 * Matching pricing range for a quantity (last match wins, like the product page).
	 *
	 * @param int   $product_id Parent product ID.
	 * @param float $quantity   Quantity in the pricing unit.
	 * @return array|null Range row or null.
	 */
	public static function find_range( $product_id, $quantity ) {
		$ranges = get_post_meta( $product_id, '_pc_product_price_ranges', true );
		$found  = null;

		if ( is_array( $ranges ) ) {
			foreach ( $ranges as $range ) {
				if ( ! isset( $range['start_rang'], $range['end_rang'] ) ) {
					continue;
				}
				if ( $quantity >= (float) $range['start_rang'] && $quantity <= (float) $range['end_rang'] ) {
					$found = $range;
				}
			}
		}

		return $found;
	}

	/**
	 * Unit price of a simple measurement product for a quantity.
	 *
	 * @param int   $product_id Product ID.
	 * @param float $quantity   Quantity in the pricing unit.
	 * @return float
	 */
	public static function simple_unit_price( $product_id, $quantity ) {
		$minimum = (float) get_post_meta( $product_id, '_pc_minimum_price', true );
		$range   = self::find_range( $product_id, $quantity );

		if ( null === $range ) {
			return $minimum;
		}
		if ( '' !== (string) $range['sale_price_per_unit'] ) {
			return (float) $range['sale_price_per_unit'];
		}
		if ( '' !== (string) $range['price_per_unit'] ) {
			return (float) $range['price_per_unit'];
		}
		return $minimum;
	}

	/**
	 * Unit price of a variation for a quantity (range price replaces or adds to the variation price).
	 *
	 * @param int   $product_id   Parent product ID.
	 * @param int   $variation_id Variation ID.
	 * @param float $quantity     Quantity in the pricing unit.
	 * @return float
	 */
	public static function variation_unit_price( $product_id, $variation_id, $quantity ) {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation ) {
			return 0.0;
		}

		$sale  = $variation->get_sale_price( 'edit' );
		$price = (float) ( '' === (string) $sale ? $variation->get_regular_price( 'edit' ) : $sale );
		$range = self::find_range( $product_id, $quantity );

		if ( null === $range ) {
			return $price;
		}

		if ( '' !== (string) $range['sale_price_per_unit'] ) {
			$range_price = (float) $range['sale_price_per_unit'];
		} elseif ( '' !== (string) $range['price_per_unit'] ) {
			$range_price = (float) $range['price_per_unit'];
		} else {
			$range_price = $price;
		}

		if ( empty( $range_price ) ) {
			return $price;
		}

		return ( 'yes' === get_post_meta( $product_id, '_mpc_replace_price', true ) ) ? $range_price : $range_price + $price;
	}

	/**
	 * Measured quantity (pricing unit) of a simple product cart item, rebuilt from the entered measurements.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       Measurement type.
	 * @param array  $item       Cart item data.
	 * @return float|null
	 */
	public static function simple_quantity( $product_id, $type, $item ) {
		$entered = isset( $item['pc_quantity_needed'] ) ? (float) $item['pc_quantity_needed'] : 0.0;

		if ( self::is_single_value_type( $type ) ) {
			return self::convert( $product_id, $type, $entered, 'simple' );
		}

		if ( 'area_lw' === $type && isset( $item['length_measurement'], $item['width_measurement'] ) ) {
			return (float) $item['length_measurement'] * (float) $item['width_measurement'];
		}

		if ( 'wall' === $type && isset( $item['wlength_measurement'], $item['wwidth_measurement'] ) ) {
			return (float) $item['wlength_measurement'] * (float) $item['wwidth_measurement'];
		}

		if ( 'volumeadv' === $type && isset( $item['vlength_measurement'], $item['vwidth_measurement'], $item['vheight_measurement'] ) ) {
			return round( ( (float) $item['vheight_measurement'] / 12 ) * (float) $item['vwidth_measurement'] * (float) $item['vlength_measurement'] / 27, 3 );
		}

		return $entered;
	}

	/**
	 * Measured quantity (pricing unit) of a variable product cart item.
	 *
	 * @param int    $product_id Parent product ID.
	 * @param string $type       Measurement type.
	 * @param array  $item       Cart item data.
	 * @return float|null
	 */
	public static function variable_quantity( $product_id, $type, $item ) {
		$entered = isset( $item['pcv_quantity_needed'] ) ? (float) $item['pcv_quantity_needed'] : 0.0;

		if ( self::is_single_value_type( $type ) ) {
			return self::convert( $product_id, $type, $entered, 'variable' );
		}

		if ( isset( $item['vlength_measurement'], $item['vwidth_measurement'] ) ) {
			return (float) $item['vlength_measurement'] * (float) $item['vwidth_measurement'];
		}

		if ( isset( $item['vvlength_measurement'], $item['vvwidth_measurement'], $item['vvheight_measurement'] ) ) {
			return round( ( (float) $item['vvheight_measurement'] / 12 ) * (float) $item['vvlength_measurement'] * (float) $item['vvwidth_measurement'] / 27, 3 );
		}

		return $entered;
	}
}
