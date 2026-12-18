<?php
/**
 * "Ask on WhatsApp" button on product pages, with the product name and link pre-filled.
 * Common for Sri Lankan shops, where many customers prefer to ask before they buy.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'woocommerce_after_add_to_cart_form',
	static function () {
		global $product;
		$number = preg_replace( '/\D+/', '', (string) get_option( 'homemart_whatsapp', '' ) );
		if ( ! $number || ! $product instanceof WC_Product ) {
			return;
		}

		/* translators: 1: product name, 2: product URL */
		$text = sprintf( __( 'Hi! I have a question about %1$s: %2$s', 'homemart-store' ), $product->get_name(), get_permalink( $product->get_id() ) );
		$url  = 'https://wa.me/' . $number . '?text=' . rawurlencode( $text );

		printf(
			'<a class="hm-whatsapp" href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( $url ),
			esc_html__( 'Ask about this on WhatsApp', 'homemart-store' ),
			esc_html__( '(opens in a new tab)', 'homemart-store' )
		);
	}
);
