<?php
/**
 * Customer quote page: clean printable document (no theme header or footer).
 * "Print / Save as PDF" uses the browser print dialog.
 *
 * Override: yourtheme/advance-pricing-calculator/quotes/quote-page.php
 *
 * @package advance-pricing-calculator
 * @var array  $quote   Quote data.
 * @var array  $store   Store name, logo, address, email, url.
 * @var string $css     Stylesheet URL.
 * @var string $pay_url Payment link when the quote became an unpaid order.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$apc_date     = get_option( 'date_format' );
$apc_statuses = APC_Quotes_Store::statuses();
/* translators: %d: quote number */
$apc_title = sprintf( __( 'Quote #%d', 'advance-pricing-calculator' ), $quote['id'] );
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php echo esc_html( $apc_title . ' - ' . $store['name'] ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( $css ); ?>" media="all" />
</head>
<body class="apc-quote-doc-body">
	<div class="apc-quote-toolbar">
		<a class="apc-quote-toolbar__back" href="<?php echo esc_url( $store['url'] ); ?>"><?php esc_html_e( 'Back to the store', 'advance-pricing-calculator' ); ?></a>
		<span class="apc-quote-toolbar__actions">
			<?php if ( $pay_url ) : ?>
				<a class="apc-quote-btn" href="<?php echo esc_url( $pay_url ); ?>"><?php esc_html_e( 'Pay for this order', 'advance-pricing-calculator' ); ?></a>
			<?php endif; ?>
			<button type="button" class="apc-quote-btn apc-quote-btn--primary" id="apc-quote-print"><?php esc_html_e( 'Print / Save as PDF', 'advance-pricing-calculator' ); ?></button>
		</span>
	</div>

	<main class="apc-quote-doc">
		<header class="apc-quote-doc__head">
			<div class="apc-quote-doc__store">
				<?php if ( $store['logo'] ) : ?>
					<img class="apc-quote-doc__logo" src="<?php echo esc_url( $store['logo'] ); ?>" alt="<?php echo esc_attr( $store['name'] ); ?>" />
				<?php else : ?>
					<p class="apc-quote-doc__store-name"><?php echo esc_html( $store['name'] ); ?></p>
				<?php endif; ?>
				<?php if ( $store['address'] ) : ?>
					<address><?php echo wp_kses( $store['address'], array( 'br' => array() ) ); ?></address>
				<?php endif; ?>
				<?php if ( $store['email'] ) : ?>
					<p class="apc-quote-doc__muted"><?php echo esc_html( $store['email'] ); ?></p>
				<?php endif; ?>
			</div>
			<div class="apc-quote-doc__meta">
				<h1><?php esc_html_e( 'Quote', 'advance-pricing-calculator' ); ?></h1>
				<dl>
					<dt><?php esc_html_e( 'Quote #', 'advance-pricing-calculator' ); ?></dt><dd><?php echo (int) $quote['id']; ?></dd>
					<dt><?php esc_html_e( 'Date', 'advance-pricing-calculator' ); ?></dt><dd><?php echo esc_html( wp_date( $apc_date, (int) $quote['created'] ) ); ?></dd>
					<dt><?php esc_html_e( 'Valid until', 'advance-pricing-calculator' ); ?></dt><dd><?php echo esc_html( wp_date( $apc_date, (int) $quote['valid_until'] ) ); ?></dd>
					<dt><?php esc_html_e( 'Status', 'advance-pricing-calculator' ); ?></dt><dd><?php echo esc_html( isset( $apc_statuses[ $quote['status'] ] ) ? $apc_statuses[ $quote['status'] ] : '' ); ?></dd>
				</dl>
			</div>
		</header>

		<section class="apc-quote-doc__customer">
			<h2><?php esc_html_e( 'Prepared for', 'advance-pricing-calculator' ); ?></h2>
			<p>
				<?php echo esc_html( $quote['name'] ); ?><br />
				<?php echo esc_html( $quote['email'] ); ?>
				<?php if ( '' !== (string) $quote['phone'] ) : ?>
					<br /><?php echo esc_html( $quote['phone'] ); ?>
				<?php endif; ?>
			</p>
		</section>

		<table class="apc-quote-doc__table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Product', 'advance-pricing-calculator' ); ?></th>
					<th scope="col" class="apc-quote-doc__num"><?php esc_html_e( 'Quantity', 'advance-pricing-calculator' ); ?></th>
					<th scope="col" class="apc-quote-doc__num"><?php esc_html_e( 'Unit price', 'advance-pricing-calculator' ); ?></th>
					<th scope="col" class="apc-quote-doc__num"><?php esc_html_e( 'Total', 'advance-pricing-calculator' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td>
						<strong><?php echo esc_html( $quote['product_name'] ); ?></strong>
						<?php if ( '' !== (string) $quote['sku'] ) : ?>
							<span class="apc-quote-doc__muted"><?php echo esc_html( $quote['sku'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $quote['lines'] ) ) : ?>
							<dl class="apc-quote-doc__lines">
								<?php foreach ( (array) $quote['lines'] as $apc_line ) : ?>
									<div><dt><?php echo esc_html( $apc_line[0] ); ?>:</dt> <dd><?php echo esc_html( $apc_line[1] ); ?></dd></div>
								<?php endforeach; ?>
							</dl>
						<?php endif; ?>
					</td>
					<td class="apc-quote-doc__num" data-label="<?php esc_attr_e( 'Quantity', 'advance-pricing-calculator' ); ?>"><?php echo (int) $quote['quantity']; ?></td>
					<td class="apc-quote-doc__num" data-label="<?php esc_attr_e( 'Unit price', 'advance-pricing-calculator' ); ?>"><?php echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['unit'] ) ); ?></td>
					<td class="apc-quote-doc__num" data-label="<?php esc_attr_e( 'Total', 'advance-pricing-calculator' ); ?>"><?php echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['total'] ) ); ?></td>
				</tr>
			</tbody>
			<tfoot>
				<tr>
					<th scope="row" colspan="3"><?php esc_html_e( 'Total', 'advance-pricing-calculator' ); ?></th>
					<td class="apc-quote-doc__num"><strong><?php echo wp_kses_post( APC_Quotes_Store::price( $quote, $quote['total'] ) ); ?></strong></td>
				</tr>
			</tfoot>
		</table>

		<?php if ( '' !== (string) $quote['note'] ) : ?>
			<section class="apc-quote-doc__note">
				<h2><?php esc_html_e( 'Your note', 'advance-pricing-calculator' ); ?></h2>
				<p><?php echo nl2br( esc_html( $quote['note'] ) ); ?></p>
			</section>
		<?php endif; ?>

		<p class="apc-quote-doc__terms">
			<?php
			/* translators: %s: date */
			echo esc_html( sprintf( __( 'This quote is valid until %s. Prices are calculated from the measurements you entered.', 'advance-pricing-calculator' ), wp_date( $apc_date, (int) $quote['valid_until'] ) ) );
			?>
		</p>
	</main>
	<script>
		document.getElementById( 'apc-quote-print' ).addEventListener( 'click', function () { window.print(); } );
	</script>
</body>
</html>
