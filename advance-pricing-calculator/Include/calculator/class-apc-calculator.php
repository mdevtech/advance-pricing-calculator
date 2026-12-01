<?php
/**
 * Reusable formula calculators (post type apc_calculator).
 *
 * A calculator = list of fields + a formula. It is stored as JSON in post meta `_apc_config`
 * and can be attached to products. Products that use the classic Measurement settings are never
 * affected (their own settings always win).
 *
 * Config schema (version 1):
 * {
 *   "version": 1,
 *   "fields": [
 *     { "name": "Width", "label": "Width", "type": "number|slider|dropdown|radio|swatch|checkbox|hidden",
 *       "unit": "m", "min": "", "max": "", "step": "", "default": "", "required": true,
 *       "value": "",                                 // checkbox: value when ticked; hidden: constant
 *       "price_mode": "value|percent",               // dropdown, radio, swatch, checkbox (since 1.2.0, missing = value)
 *       "options": [ { "label": "Vinyl", "value": 80, "image": 0 } ], // dropdown, radio, swatch; image = attachment ID (swatch)
 *       "conditions": { "match": "all|any",          // optional (since 1.2.0, missing = always shown)
 *         "rules": [ { "field": "Material", "op": "is|not|gt|lt", "value": 1 } ] }  // 1-3 rules
 *     }
 *   ],
 *   "formula": "( Width * Height * Material ) + SetupFee",
 *   "result_label": "Total price",
 *   "sample": { "Width": 3, "Height": 2 }              // values used by the editor "Test" box
 * }
 * In formulas `price` = the product's (or selected variation's) own price.
 * price_mode "percent": the chosen option (or ticked checkbox) value is a percentage added to the formula
 * result; such a field is not a formula variable. Total = formula result x ( 1 + sum of percentages / 100 ).
 * conditions: the field is shown only when the rules match. A rule can only use a field above it and compares
 * that field's condition value (number / slider: the number; dropdown / radio / swatch: the option index;
 * checkbox: 1 ticked, 0 not; fixed value: its value). A hidden field is not required, is left out of the
 * cart / order details and counts as its default (number / slider) or 0 in the formula.
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Calculator {

	const POST_TYPE = 'apc_calculator';
	const META      = '_apc_config';
	const PRODUCT_META = '_apc_calculator_id';
	const FIELD_TYPES  = array( 'number', 'slider', 'dropdown', 'radio', 'swatch', 'checkbox', 'hidden' );
	const CHOICE_TYPES = array( 'dropdown', 'radio', 'swatch' );
	const CONDITION_OPS = array( 'is', 'not', 'gt', 'lt' );
	const MAX_CONDITIONS = 3;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the post type and its admin menu.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Price Calculators', 'advance-pricing-calculator' ),
					'singular_name'      => __( 'Calculator', 'advance-pricing-calculator' ),
					'menu_name'          => __( 'Price Calculators', 'advance-pricing-calculator' ),
					'all_items'          => __( 'Calculators', 'advance-pricing-calculator' ),
					'add_new'            => __( 'Add new', 'advance-pricing-calculator' ),
					'add_new_item'       => __( 'Add new calculator', 'advance-pricing-calculator' ),
					'edit_item'          => __( 'Edit calculator', 'advance-pricing-calculator' ),
					'new_item'           => __( 'New calculator', 'advance-pricing-calculator' ),
					'search_items'       => __( 'Search calculators', 'advance-pricing-calculator' ),
					'not_found'          => __( 'No calculators found.', 'advance-pricing-calculator' ),
					'not_found_in_trash' => __( 'No calculators found in Trash.', 'advance-pricing-calculator' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'menu_position'       => 56,
				'menu_icon'           => 'dashicons-calculator',
				'supports'            => array( 'title' ),
				'capability_type'     => 'product',
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
				'show_in_rest'        => false,
				'rewrite'             => false,
			)
		);
	}

	/**
	 * Empty config.
	 *
	 * @return array
	 */
	public static function default_config() {
		return array(
			'version'      => 1,
			'fields'       => array(),
			'formula'      => '',
			'result_label' => __( 'Total price', 'advance-pricing-calculator' ),
			'sample'       => array(),
		);
	}

	/**
	 * Saved config of a calculator.
	 *
	 * @param int $calculator_id Calculator post ID.
	 * @return array|null Null when the calculator does not exist or is not published.
	 */
	public static function get_config( $calculator_id ) {
		$post = get_post( $calculator_id );
		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}
		$raw    = get_post_meta( $post->ID, self::META, true );
		$config = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		$config = is_array( $config ) ? array_merge( self::default_config(), $config ) : self::default_config();
		return (array) apply_filters( 'apc_calculator_config', $config, $post->ID );
	}

	/**
	 * Save config (after sanitize).
	 *
	 * @param int   $calculator_id Calculator post ID.
	 * @param array $config        Sanitized config.
	 */
	public static function save_config( $calculator_id, array $config ) {
		update_post_meta( $calculator_id, self::META, wp_slash( wp_json_encode( $config ) ) );
	}

	/**
	 * Clean a config coming from the editor and list problems.
	 *
	 * @param array $raw Raw config.
	 * @return array array( config, errors[] ).
	 */
	public static function sanitize_config( $raw ) {
		$config = self::default_config();
		$errors = array();
		$names  = array();

		$fields = ( isset( $raw['fields'] ) && is_array( $raw['fields'] ) ) ? array_values( $raw['fields'] ) : array();
		foreach ( $fields as $f ) {
			$name = isset( $f['name'] ) ? sanitize_text_field( $f['name'] ) : '';
			$type = ( isset( $f['type'] ) && in_array( $f['type'], self::FIELD_TYPES, true ) ) ? $f['type'] : 'number';

			if ( ! APC_Formula::is_valid_name( $name ) ) {
				/* translators: %s: field name */
				$errors[] = sprintf( __( 'Field name "%s" is not valid. Use letters, numbers and _ only, start with a letter, and do not use price, quantity or a function name.', 'advance-pricing-calculator' ), $name );
			} elseif ( in_array( $name, $names, true ) ) {
				/* translators: %s: field name */
				$errors[] = sprintf( __( 'Field name "%s" is used twice.', 'advance-pricing-calculator' ), $name );
			} else {
				$names[] = $name;
			}
			// The field is kept even when its name has an error, so nothing the merchant typed is lost;
			// the calculator stays a draft until the error is fixed.

			$field = array(
				'name'       => $name,
				'label'      => isset( $f['label'] ) && '' !== trim( $f['label'] ) ? sanitize_text_field( $f['label'] ) : $name,
				'type'       => $type,
				'unit'       => isset( $f['unit'] ) ? sanitize_text_field( $f['unit'] ) : '',
				'min'        => self::number_or_empty( isset( $f['min'] ) ? $f['min'] : '' ),
				'max'        => self::number_or_empty( isset( $f['max'] ) ? $f['max'] : '' ),
				'step'       => self::number_or_empty( isset( $f['step'] ) ? $f['step'] : '' ),
				'default'    => self::number_or_empty( isset( $f['default'] ) ? $f['default'] : '' ),
				'required'   => ! empty( $f['required'] ) && 'false' !== $f['required'],
				'value'      => self::number_or_empty( isset( $f['value'] ) ? $f['value'] : '' ),
				'price_mode' => ( isset( $f['price_mode'] ) && 'percent' === $f['price_mode'] && self::can_be_percent( $type ) ) ? 'percent' : 'value',
				'options'    => array(),
			);

			if ( in_array( $type, self::CHOICE_TYPES, true ) ) {
				$options = ( isset( $f['options'] ) && is_array( $f['options'] ) ) ? $f['options'] : array();
				foreach ( $options as $o ) {
					$label = isset( $o['label'] ) ? sanitize_text_field( $o['label'] ) : '';
					$value = self::number_or_empty( isset( $o['value'] ) ? $o['value'] : '' );
					$image = ( 'swatch' === $type && isset( $o['image'] ) ) ? absint( $o['image'] ) : 0;
					if ( $image && ! wp_attachment_is_image( $image ) ) {
						$image = 0;
					}
					if ( '' === $label && '' === $value && ! $image ) {
						continue;
					}
					$option = array(
						'label' => '' === $label ? (string) $value : $label,
						'value' => '' === $value ? 0 : $value,
					);
					if ( 'swatch' === $type ) {
						$option['image'] = $image;
					}
					$field['options'][] = $option;
				}
				if ( empty( $field['options'] ) ) {
					$errors[] = 'dropdown' === $type
						/* translators: %s: field label */
						? sprintf( __( 'Dropdown "%s" needs at least one option.', 'advance-pricing-calculator' ), $field['label'] )
						/* translators: %s: field label */
						: sprintf( __( '"%s" needs at least one option.', 'advance-pricing-calculator' ), $field['label'] );
				}
			}

			if ( 'checkbox' === $type && 'percent' === $field['price_mode'] && '' === $field['value'] ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( 'Checkbox "%s" needs a percentage.', 'advance-pricing-calculator' ), $field['label'] );
			}

			if ( 'hidden' === $type && '' === $field['value'] ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( 'Fixed value "%s" needs a value.', 'advance-pricing-calculator' ), $field['label'] );
			}

			$conditions = self::sanitize_conditions( isset( $f['conditions'] ) ? $f['conditions'] : null, $field, $names, $errors );
			if ( $conditions ) {
				$field['conditions'] = $conditions;
			}

			if ( 'slider' === $type && ( '' === $field['min'] || '' === $field['max'] ) ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( 'Slider "%s" needs a minimum and a maximum.', 'advance-pricing-calculator' ), $field['label'] );
			}

			if ( '' !== $field['min'] && '' !== $field['max'] && $field['min'] > $field['max'] ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( '"%s": minimum is bigger than maximum.', 'advance-pricing-calculator' ), $field['label'] );
			}

			$config['fields'][] = $field;
		}

		$config['formula']      = isset( $raw['formula'] ) ? trim( sanitize_textarea_field( $raw['formula'] ) ) : '';
		$config['result_label'] = isset( $raw['result_label'] ) && '' !== trim( $raw['result_label'] ) ? sanitize_text_field( $raw['result_label'] ) : $config['result_label'];

		if ( empty( $config['fields'] ) ) {
			$errors[] = __( 'Add at least one field.', 'advance-pricing-calculator' );
		}

		if ( '' === $config['formula'] ) {
			$errors[] = __( 'Enter a formula.', 'advance-pricing-calculator' );
		} else {
			$percent_names = array();
			foreach ( $config['fields'] as $field ) {
				if ( self::is_percent( $field ) && in_array( $field['name'], $names, true ) ) {
					$percent_names[] = $field['name'];
				}
			}
			try {
				$in_formula = array_values( array_intersect( APC_Formula::variables( $config['formula'] ), $percent_names ) );
			} catch ( APC_Formula_Error $e ) {
				$in_formula = array();
			}
			if ( $in_formula ) {
				/* translators: %s: field name */
				$errors[] = sprintf( __( '"%s" adds a percentage of the total, so it cannot be used in the formula.', 'advance-pricing-calculator' ), $in_formula[0] );
			} else {
				$check = APC_Formula::validate( $config['formula'], array_merge( array_diff( $names, $percent_names ), array( 'price' ) ) );
				if ( true !== $check ) {
					$errors[] = $check;
				}
			}
		}

		if ( isset( $raw['sample'] ) && is_array( $raw['sample'] ) ) {
			foreach ( $raw['sample'] as $name => $value ) {
				if ( in_array( $name, $names, true ) || 'price' === $name ) {
					$config['sample'][ $name ] = self::number_or_empty( $value );
				}
			}
		}

		return array( $config, $errors );
	}

	/**
	 * Clean the show/hide rules of a field. Rules may only use fields above the field.
	 *
	 * @param mixed $raw    Raw conditions.
	 * @param array $field  Field being cleaned (name, label).
	 * @param array $names  Valid field names so far (fields above + this one).
	 * @param array $errors Errors list (appended).
	 * @return array|null Conditions, or null when there are none.
	 */
	protected static function sanitize_conditions( $raw, array $field, array $names, array &$errors ) {
		if ( ! is_array( $raw ) || empty( $raw['rules'] ) || ! is_array( $raw['rules'] ) ) {
			return null;
		}
		$rules = array();
		foreach ( array_slice( array_values( $raw['rules'] ), 0, self::MAX_CONDITIONS ) as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$rule = array(
				'field' => isset( $r['field'] ) ? sanitize_text_field( $r['field'] ) : '',
				'op'    => ( isset( $r['op'] ) && in_array( $r['op'], self::CONDITION_OPS, true ) ) ? $r['op'] : 'is',
				'value' => self::number_or_empty( isset( $r['value'] ) ? $r['value'] : '' ),
			);
			if ( '' === $rule['field'] || $rule['field'] === $field['name'] || ! in_array( $rule['field'], $names, true ) ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( 'A condition of "%s" must use a field above it.', 'advance-pricing-calculator' ), $field['label'] );
			} elseif ( '' === $rule['value'] ) {
				/* translators: %s: field label */
				$errors[] = sprintf( __( 'A condition of "%s" needs a value.', 'advance-pricing-calculator' ), $field['label'] );
			}
			$rules[] = $rule;
		}
		if ( ! $rules ) {
			return null;
		}
		return array(
			'match' => ( isset( $raw['match'] ) && 'any' === $raw['match'] ) ? 'any' : 'all',
			'rules' => $rules,
		);
	}

	/**
	 * Do a field's show/hide rules match (same logic as APCFormula.conditionsMet in apc-formula.js).
	 *
	 * @param array $field  Field config.
	 * @param array $values Name => condition value (null = empty or hidden) of the fields above.
	 * @return bool True when the field is shown.
	 */
	public static function conditions_met( array $field, array $values ) {
		if ( empty( $field['conditions']['rules'] ) || ! is_array( $field['conditions']['rules'] ) ) {
			return true;
		}
		$any = isset( $field['conditions']['match'] ) && 'any' === $field['conditions']['match'];
		foreach ( $field['conditions']['rules'] as $rule ) {
			$value  = isset( $rule['field'], $values[ $rule['field'] ] ) ? (float) $values[ $rule['field'] ] : null;
			$target = isset( $rule['value'] ) && is_numeric( $rule['value'] ) ? (float) $rule['value'] : null;
			$op     = isset( $rule['op'] ) ? $rule['op'] : 'is';
			if ( null === $value || null === $target ) {
				$ok = ( 'not' === $op );
			} elseif ( 'not' === $op ) {
				$ok = abs( $value - $target ) >= 1e-9;
			} elseif ( 'gt' === $op ) {
				$ok = $value > $target;
			} elseif ( 'lt' === $op ) {
				$ok = $value < $target;
			} else {
				$ok = abs( $value - $target ) < 1e-9;
			}
			if ( $any && $ok ) {
				return true;
			}
			if ( ! $any && ! $ok ) {
				return false;
			}
		}
		return ! $any;
	}

	/**
	 * Formula value of a field hidden by its conditions: number / slider default, else 0.
	 *
	 * @param array $field Field config.
	 * @return float
	 */
	public static function hidden_value( array $field ) {
		return ( in_array( $field['type'], array( 'number', 'slider' ), true ) && '' !== $field['default'] ) ? (float) $field['default'] : 0.0;
	}

	/**
	 * Can a field type use the "percent of total" price mode.
	 *
	 * @param string $type Field type.
	 * @return bool
	 */
	public static function can_be_percent( $type ) {
		return 'checkbox' === $type || in_array( $type, self::CHOICE_TYPES, true );
	}

	/**
	 * Does a field add a percentage of the total (instead of being a formula variable).
	 *
	 * @param array $field Field config.
	 * @return bool
	 */
	public static function is_percent( array $field ) {
		return isset( $field['price_mode'], $field['type'] ) && 'percent' === $field['price_mode'] && self::can_be_percent( $field['type'] );
	}

	/**
	 * "Gloss (+10%)" text for a percentage option.
	 *
	 * @param string $label   Option label.
	 * @param float  $percent Percentage.
	 * @return string
	 */
	public static function with_percent( $label, $percent ) {
		$percent = (float) $percent;
		if ( 0.0 === $percent ) {
			return $label;
		}
		/* translators: 1: option label, 2: signed percentage such as +10 */
		return sprintf( __( '%1$s (%2$s%%)', 'advance-pricing-calculator' ), $label, ( $percent > 0 ? '+' : '' ) . wc_format_localized_decimal( $percent ) );
	}

	/**
	 * Number or ''.
	 *
	 * @param mixed $value Value.
	 * @return float|string
	 */
	public static function number_or_empty( $value ) {
		if ( is_string( $value ) ) {
			$value = trim( str_replace( ',', '.', $value ) );
		}
		return ( '' === $value || null === $value || ! is_numeric( $value ) ) ? '' : (float) $value;
	}

	/**
	 * Calculator for a product. Products with the classic Measurement settings never get one.
	 * Filter `apc_calculator_for_product` lets assignment rules (FEAT-02) add more sources.
	 *
	 * @param WC_Product|int $product Product.
	 * @return int Calculator ID or 0.
	 */
	public static function for_product( $product ) {
		$product = is_numeric( $product ) ? wc_get_product( $product ) : $product;
		if ( ! $product ) {
			return 0;
		}
		if ( $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
			if ( ! $product ) {
				return 0;
			}
		}
		if ( self::uses_classic_measurement( $product ) ) {
			return 0;
		}

		$id = absint( $product->get_meta( self::PRODUCT_META ) );

		/**
		 * Filters the calculator used by a product.
		 *
		 * @since 1.2.0
		 * @param int        $id      Calculator ID from the product (0 = none).
		 * @param WC_Product $product Product.
		 */
		$id = absint( apply_filters( 'apc_calculator_for_product', $id, $product ) );

		if ( $id && 'publish' !== get_post_status( $id ) ) {
			return 0;
		}
		return $id;
	}

	/**
	 * Does the product use the classic Measurement settings (price_calculator type or a variable product with a measurement type).
	 *
	 * @param WC_Product $product Product.
	 * @return bool
	 */
	public static function uses_classic_measurement( $product ) {
		if ( $product->is_type( 'price_calculator' ) ) {
			return true;
		}
		if ( $product->is_type( 'variable' ) ) {
			$type = get_post_meta( $product->get_id(), '_pc_measurement_type', true );
			if ( ! empty( $type ) && 'none' !== $type && 'yes' === get_post_meta( $product->get_id(), '_ext_' . $type . '_price_meta', true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Read and check submitted field values against the config.
	 *
	 * @param array $config Config.
	 * @param array $input  Name => raw value.
	 * @return array array( values (name => number), display (name => text), errors[] ).
	 */
	public static function read_values( array $config, array $input ) {
		$values  = array();
		$display = array();
		$errors  = array();
		$cond    = array(); // Name => condition value of the fields read so far (null = empty or hidden).

		foreach ( $config['fields'] as $f ) {
			$name = $f['name'];
			$raw  = isset( $input[ $name ] ) ? wc_clean( wp_unslash( $input[ $name ] ) ) : '';

			// Visibility is decided here from the posted values; the browser's show/hide is never trusted.
			if ( ! self::conditions_met( $f, $cond ) ) {
				$values[ $name ] = self::hidden_value( $f );
				$cond[ $name ]   = null;
				continue;
			}
			$cond[ $name ] = null;

			switch ( $f['type'] ) {
				case 'hidden':
					$values[ $name ] = (float) $f['value'];
					$cond[ $name ]   = $values[ $name ];
					break;

				case 'checkbox':
					$on              = ( '' !== $raw && '0' !== $raw );
					$cond[ $name ]   = $on ? 1 : 0;
					$values[ $name ] = $on ? (float) ( '' === $f['value'] ? 1 : $f['value'] ) : 0.0;
					$display[ $name ] = $on ? __( 'Yes', 'advance-pricing-calculator' ) : __( 'No', 'advance-pricing-calculator' );
					if ( $on && self::is_percent( $f ) ) {
						$display[ $name ] = self::with_percent( $display[ $name ], $values[ $name ] );
					}
					break;

				case 'dropdown':
				case 'radio':
				case 'swatch':
					$index = ( '' === $raw ) ? -1 : (int) $raw;
					if ( ! isset( $f['options'][ $index ] ) ) {
						if ( $f['required'] ) {
							/* translators: %s: field label */
							$errors[] = sprintf( __( 'Please choose %s.', 'advance-pricing-calculator' ), $f['label'] );
						}
						$values[ $name ] = 0.0;
						break;
					}
					$values[ $name ]  = (float) $f['options'][ $index ]['value'];
					$cond[ $name ]    = $index;
					$display[ $name ] = self::is_percent( $f ) ? self::with_percent( $f['options'][ $index ]['label'], $values[ $name ] ) : $f['options'][ $index ]['label'];
					break;

				default: // number, slider.
					$raw = str_replace( ',', '.', (string) $raw );
					if ( '' === $raw ) {
						if ( $f['required'] ) {
							/* translators: %s: field label */
							$errors[] = sprintf( __( 'Please enter %s.', 'advance-pricing-calculator' ), $f['label'] );
						}
						$values[ $name ] = 0.0;
						break;
					}
					if ( ! is_numeric( $raw ) ) {
						/* translators: %s: field label */
						$errors[] = sprintf( __( '%s must be a number.', 'advance-pricing-calculator' ), $f['label'] );
						$values[ $name ] = 0.0;
						break;
					}
					$number = (float) $raw;
					if ( '' !== $f['min'] && $number < $f['min'] ) {
						/* translators: 1: field label, 2: minimum */
						$errors[] = sprintf( __( '%1$s must be at least %2$s.', 'advance-pricing-calculator' ), $f['label'], wc_format_localized_decimal( $f['min'] ) );
					}
					if ( '' !== $f['max'] && $number > $f['max'] ) {
						/* translators: 1: field label, 2: maximum */
						$errors[] = sprintf( __( '%1$s must be at most %2$s.', 'advance-pricing-calculator' ), $f['label'], wc_format_localized_decimal( $f['max'] ) );
					}
					$values[ $name ]  = $number;
					$cond[ $name ]    = $number;
					$display[ $name ] = trim( wc_format_localized_decimal( $number ) . ' ' . $f['unit'] );
			}
		}

		return array( $values, $display, $errors );
	}

	/**
	 * Price for values.
	 *
	 * @param array $config     Config.
	 * @param array $values     Name => number.
	 * @param float $base_price Product / variation price (formula variable `price`).
	 * @return float
	 * @throws APC_Formula_Error On formula error.
	 */
	public static function price( array $config, array $values, $base_price ) {
		$percent = 0.0;
		foreach ( $config['fields'] as $f ) {
			if ( self::is_percent( $f ) ) {
				$percent += isset( $values[ $f['name'] ] ) ? (float) $values[ $f['name'] ] : 0.0;
				unset( $values[ $f['name'] ] );
			}
		}
		$values['price'] = (float) $base_price;
		$total           = max( 0, APC_Formula::evaluate( $config['formula'], $values ) );
		if ( 0.0 !== $percent ) {
			$total = max( 0, $total * ( 1 + $percent / 100 ) );
		}
		return $total;
	}
}

APC_Calculator::init();
