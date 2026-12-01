<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}  // Exit if accessed directly

class WC_Product_Price_Calculator extends WC_Product {
	public $product_type; // Explicitly declare the property

	public function __construct( $product ) {
		$this->product_type = 'price_calculator';

		parent::__construct( $product );
	}
}
