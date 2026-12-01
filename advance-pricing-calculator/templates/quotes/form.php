<?php
/**
 * Quote request dialog (printed in the footer of the product page).
 *
 * Override: yourtheme/advance-pricing-calculator/quotes/form.php
 *
 * @package advance-pricing-calculator
 * @var WC_Product $product  Product.
 * @var string     $intro    Intro text.
 * @var string     $nonce    Nonce.
 * @var string     $honeypot Honeypot field name.
 * @var string     $name     Prefilled name.
 * @var string     $email    Prefilled email.
 * @var string     $phone    Prefilled phone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<dialog id="apc-quote-dialog" class="apc-quote-dialog" aria-labelledby="apc-quote-title" aria-describedby="apc-quote-intro">
	<div class="apc-quote-dialog__inner">
		<div class="apc-quote-dialog__head">
			<h2 id="apc-quote-title" class="apc-quote-dialog__title"><?php esc_html_e( 'Request a quote', 'advance-pricing-calculator' ); ?></h2>
			<button type="button" class="apc-quote-dialog__close" data-apc-quote-close aria-label="<?php esc_attr_e( 'Close', 'advance-pricing-calculator' ); ?>"><span aria-hidden="true">&times;</span></button>
		</div>

		<p id="apc-quote-intro" class="apc-quote-dialog__intro"><?php echo esc_html( $intro ); ?></p>

		<div class="apc-quote-dialog__summary" aria-live="polite">
			<p class="apc-quote-dialog__product"><?php echo esc_html( $product->get_name() ); ?></p>
			<dl class="apc-quote-dialog__lines"></dl>
			<p class="apc-quote-dialog__total" hidden>
				<span><?php esc_html_e( 'Price for your size', 'advance-pricing-calculator' ); ?></span>
				<strong class="apc-quote-dialog__total-value"></strong>
			</p>
			<p class="apc-quote-dialog__status"></p>
		</div>

		<form class="apc-quote-form" novalidate>
			<input type="hidden" name="apc_quote_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
			<p class="apc-quote-form__row">
				<label for="apc-quote-name"><?php esc_html_e( 'Name', 'advance-pricing-calculator' ); ?> <span class="required" aria-hidden="true">*</span></label>
				<input type="text" id="apc-quote-name" name="apc_quote_name" class="input-text" required autocomplete="name" maxlength="100" value="<?php echo esc_attr( $name ); ?>" aria-describedby="apc-quote-name-error" />
				<span class="apc-quote-form__field-error" id="apc-quote-name-error" hidden></span>
			</p>
			<p class="apc-quote-form__row">
				<label for="apc-quote-email"><?php esc_html_e( 'Email', 'advance-pricing-calculator' ); ?> <span class="required" aria-hidden="true">*</span></label>
				<input type="email" id="apc-quote-email" name="apc_quote_email" class="input-text" required autocomplete="email" maxlength="100" value="<?php echo esc_attr( $email ); ?>" aria-describedby="apc-quote-email-error" />
				<span class="apc-quote-form__field-error" id="apc-quote-email-error" hidden></span>
			</p>
			<p class="apc-quote-form__row">
				<label for="apc-quote-phone"><?php esc_html_e( 'Phone', 'advance-pricing-calculator' ); ?> <span class="apc-quote-form__optional"><?php esc_html_e( '(optional)', 'advance-pricing-calculator' ); ?></span></label>
				<input type="tel" id="apc-quote-phone" name="apc_quote_phone" class="input-text" autocomplete="tel" maxlength="40" value="<?php echo esc_attr( $phone ); ?>" />
			</p>
			<p class="apc-quote-form__row">
				<label for="apc-quote-note"><?php esc_html_e( 'Note', 'advance-pricing-calculator' ); ?> <span class="apc-quote-form__optional"><?php esc_html_e( '(optional)', 'advance-pricing-calculator' ); ?></span></label>
				<textarea id="apc-quote-note" name="apc_quote_note" class="input-text" rows="3" maxlength="2000"></textarea>
			</p>
			<p class="apc-quote-form__hp" aria-hidden="true">
				<label for="apc-quote-hp"><?php esc_html_e( 'Website', 'advance-pricing-calculator' ); ?></label>
				<input type="text" id="apc-quote-hp" name="<?php echo esc_attr( $honeypot ); ?>" value="" tabindex="-1" autocomplete="off" />
			</p>
			<p class="apc-quote-form__error" role="alert" hidden></p>
			<p class="apc-quote-form__actions">
				<button type="submit" class="button alt wp-element-button apc-quote-form__submit"><?php esc_html_e( 'Send request', 'advance-pricing-calculator' ); ?></button>
				<button type="button" class="button wp-element-button" data-apc-quote-close><?php esc_html_e( 'Cancel', 'advance-pricing-calculator' ); ?></button>
			</p>
		</form>

		<div class="apc-quote-dialog__done" hidden>
			<p class="apc-quote-dialog__done-message" role="status"></p>
			<p class="apc-quote-form__actions">
				<a class="button alt wp-element-button apc-quote-dialog__view" href="#" target="_blank" rel="noopener"><?php esc_html_e( 'View quote / Save as PDF', 'advance-pricing-calculator' ); ?></a>
				<button type="button" class="button wp-element-button" data-apc-quote-close><?php esc_html_e( 'Close', 'advance-pricing-calculator' ); ?></button>
			</p>
		</div>
	</div>
</dialog>
