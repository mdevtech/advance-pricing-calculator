<?php
/**
 * "Request a quote" button and the threshold notice (inside the add to cart form).
 *
 * Override: yourtheme/advance-pricing-calculator/quotes/button.php
 *
 * @package advance-pricing-calculator
 * @var WC_Product $product  Product.
 * @var array      $settings Quote settings (mode, kind, total, qty).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$apc_threshold = 'threshold' === $settings['mode'];
?>
<div class="apc-quote apc-quote--<?php echo esc_attr( $settings['mode'] ); ?>" data-apc-quote-mode="<?php echo esc_attr( $settings['mode'] ); ?>">
	<?php if ( $apc_threshold ) : ?>
		<p class="apc-quote__notice" role="status" hidden><?php esc_html_e( 'For this size we prepare a custom quote.', 'advance-pricing-calculator' ); ?></p>
	<?php endif; ?>
	<button type="button" class="button wp-element-button apc-quote__button" aria-haspopup="dialog" aria-controls="apc-quote-dialog"<?php echo $apc_threshold ? ' hidden' : ''; ?>><?php esc_html_e( 'Request a quote', 'advance-pricing-calculator' ); ?></button>
</div>
