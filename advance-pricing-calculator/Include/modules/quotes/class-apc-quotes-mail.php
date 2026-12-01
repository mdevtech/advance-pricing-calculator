<?php
/**
 * Quotes: emails to the store and the customer (wp_mail with the WooCommerce email look).
 *
 * @package advance-pricing-calculator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APC_Quotes_Mail {

	/**
	 * Send the "new quote" emails.
	 *
	 * @param int $id Quote ID.
	 */
	public static function new_quote( $id ) {
		$quote = APC_Quotes_Store::get( $id );
		if ( ! $quote || ! function_exists( 'WC' ) ) {
			return;
		}
		$store = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		// Store.
		/* translators: 1: store name, 2: quote number */
		$subject = sprintf( __( '[%1$s] New quote request #%2$d', 'advance-pricing-calculator' ), $store, $quote['id'] );
		/* translators: %d: quote number */
		$heading = sprintf( __( 'New quote request #%d', 'advance-pricing-calculator' ), $quote['id'] );
		$body    = APC_Quotes::template_html(
			'email.php',
			array(
				'quote'   => $quote,
				'to'      => 'admin',
				'link'    => admin_url( 'post.php?post=' . $quote['id'] . '&action=edit' ),
				'heading' => $heading,
			)
		);
		$headers = "Content-Type: text/html\r\nReply-To: " . self::header_address( $quote['name'], $quote['email'] ) . "\r\n";
		self::send( APC_Quotes::recipients(), $subject, $heading, $body, $headers );

		self::customer( $id );
	}

	/**
	 * Send the customer copy (quote link). Also used by "Send to customer" on the quote screen.
	 *
	 * @param int $id Quote ID.
	 * @return bool Sent.
	 */
	public static function customer( $id ) {
		$quote = APC_Quotes_Store::get( $id );
		if ( ! $quote || ! function_exists( 'WC' ) || ! is_email( $quote['email'] ) ) {
			return false;
		}
		$store = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: 1: store name, 2: quote number */
		$subject = sprintf( __( 'Your quote #%2$d from %1$s', 'advance-pricing-calculator' ), $store, $quote['id'] );
		/* translators: %d: quote number */
		$heading = sprintf( __( 'Your quote #%d', 'advance-pricing-calculator' ), $quote['id'] );
		$body    = APC_Quotes::template_html(
			'email.php',
			array(
				'quote'   => $quote,
				'to'      => 'customer',
				'link'    => APC_Quotes_Store::url( $quote ),
				'heading' => $heading,
			)
		);
		return self::send( array( $quote['email'] ), $subject, $heading, $body, "Content-Type: text/html\r\n" );
	}

	/**
	 * "Name <email>" without header injection.
	 *
	 * @param string $name  Name.
	 * @param string $email Email.
	 * @return string
	 */
	private static function header_address( $name, $email ) {
		$name = trim( str_replace( array( "\r", "\n", '"', '<', '>' ), '', (string) $name ) );
		return '' === $name ? $email : '"' . $name . '" <' . $email . '>';
	}

	/**
	 * Wrap and send.
	 *
	 * @param array  $to      Recipients.
	 * @param string $subject Subject.
	 * @param string $heading Heading.
	 * @param string $body    HTML body.
	 * @param string $headers Headers.
	 * @return bool
	 */
	private static function send( array $to, $subject, $heading, $body, $headers ) {
		$mailer  = WC()->mailer();
		$message = $mailer->wrap_message( $heading, $body );
		return (bool) $mailer->send( implode( ',', $to ), $subject, $message, $headers );
	}
}
