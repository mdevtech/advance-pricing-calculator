<?php
/**
 * Quote email body (wrapped in the WooCommerce email header and footer).
 *
 * Override: yourtheme/advance-pricing-calculator/quotes/email.php
 *
 * @package advance-pricing-calculator
 * @var array  $quote   Quote data.
 * @var string $to      'admin' or 'customer'.
 * @var string $link    Link (admin edit screen or customer quote page).
 * @var string $heading Heading.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$apc_date = get_option( 'date_format' );
?>
<?php if ( 'admin' === $to ) : ?>
	<p>
		<?php
		/* translators: %s: customer name */
		echo esc_html( sprintf( __( 'You have a new quote request from %s.', 'advance-pricing-calculator' ), $quote['name'] ) );
		?>
	</p>
<?php else : ?>
	<p>
		<?php
		/* translators: %s: customer name */
		echo esc_html( sprintf( __( 'Hi %s,', 'advance-pricing-calculator' ), $quote['name'] ) );
		?>
	</p>
	<p><?php esc_html_e( 'Thank you for your request. Here is your quote. We will contact you soon.', 'advance-pricing-calculator' ); ?></p>
<?php endif; ?>

<h2>
	<?php
	/* translators: %d: quote number */
	echo esc_html( sprintf( __( 'Quote #%d', 'advance-pricing-calculator' ), $quote['id'] ) );
	?>
</h2>

<table class="td" cellspacing="0" cellpadding="6" border="1" style="width:100%;margin-bottom:24px;">
	<tbody>
		<tr><th class="td" scope="row" style="text-align:start;"><?php esc_html_e( 'Product', 'advance-pricing-calculator' ); ?></th><td class="td" style="text-align:start;"><?php echo esc_html( $quote['product_name'] ); ?></td></tr>
		<?php foreach ( (array) $quote['lines'] as $apc_line ) : ?>
			<tr><th class="td" scope="row" style="text-align:start;"><?php echo esc_html( $apc_line[0] ); ?></th><td class="td" style="text-align:start;"><?php echo esc_html( $apc_line[1] ); ?></td></tr>
		<?php endforeach; ?>
		<tr><th class="td" scope="row" style="text-align:start;"><?php esc_html_e( 'Quantity', 'advance-pricing-calculator' ); ?></th><td class="td" style="text-align:start;"><?php echo (int) $quote['quantity']; ?></td></tr>
		<tr><th class="td" scope="row" style="text-align:start;"><?php esc_html_e( 'Total', 'advance-pricing-calculator' ); ?></th><td class="td" style="text-align:start;"><strong><?php echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['total'] ) ); ?></strong></td></tr>
		<tr><th class="td" scope="row" style="text-align:start;"><?php esc_html_e( 'Valid until', 'advance-pricing-calculator' ); ?></th><td class="td" style="text-align:start;"><?php echo esc_html( wp_date( $apc_date, (int) $quote['valid_until'] ) ); ?></td></tr>
	</tbody>
</table>

<?php if ( 'admin' === $to ) : ?>
	<h2><?php esc_html_e( 'Customer', 'advance-pricing-calculator' ); ?></h2>
	<p>
		<?php echo esc_html( $quote['name'] ); ?><br />
		<a href="mailto:<?php echo esc_attr( $quote['email'] ); ?>"><?php echo esc_html( $quote['email'] ); ?></a>
		<?php if ( '' !== (string) $quote['phone'] ) : ?>
			<br /><?php echo esc_html( $quote['phone'] ); ?>
		<?php endif; ?>
	</p>
	<?php if ( '' !== (string) $quote['note'] ) : ?>
		<p><strong><?php esc_html_e( 'Note:', 'advance-pricing-calculator' ); ?></strong><br /><?php echo nl2br( esc_html( $quote['note'] ) ); ?></p>
	<?php endif; ?>
	<p><a href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'Open the quote in your store admin', 'advance-pricing-calculator' ); ?></a></p>
<?php else : ?>
	<p><a href="<?php echo esc_url( $link ); ?>"><?php esc_html_e( 'View your quote (print or save as PDF)', 'advance-pricing-calculator' ); ?></a></p>
<?php endif; ?>
