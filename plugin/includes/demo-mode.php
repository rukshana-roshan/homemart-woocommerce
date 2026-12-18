<?php
/**
 * Demo mode for a public portfolio store: a clear banner on every page and, optionally,
 * checkout that stops before an order is created, so no real customer can order by mistake.
 * Both are on by default and can be switched off in WooCommerce → Settings → Products → HomeMart.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the demo banner on?
 *
 * @return bool
 */
function homemart_demo_mode() {
	return 'yes' === get_option( 'homemart_demo_mode', 'yes' );
}

/**
 * Are orders blocked?
 *
 * @return bool
 */
function homemart_demo_block_orders() {
	return homemart_demo_mode() && 'yes' === get_option( 'homemart_demo_block_orders', 'yes' );
}

/**
 * Banner at the very top of the page.
 */
add_action(
	'wp_body_open',
	static function () {
		if ( ! homemart_demo_mode() ) {
			return;
		}
		printf(
			'<div class="hm-demo-bar" role="note"><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></div>',
			esc_html__( 'Portfolio demo store.', 'homemart-store' ),
			esc_html__( 'Browse, search and try the cart and checkout. Orders are not placed or delivered.', 'homemart-store' ),
			esc_url( 'https://rukshana-roshan.github.io/portfolio-rukshana/' ),
			esc_html__( 'Built by Rukshana Roshan', 'homemart-store' )
		);
	},
	5
);

/**
 * Explain it on the checkout page.
 */
add_action(
	'woocommerce_before_checkout_form',
	static function () {
		if ( homemart_demo_block_orders() ) {
			wc_print_notice( __( 'This is a demo store: you can fill in the checkout to see how it works, but the order will not be placed.', 'homemart-store' ), 'notice' );
		}
	},
	5
);

/**
 * Stop the order after WooCommerce has validated the form (so validation can still be shown).
 */
add_action(
	'woocommerce_after_checkout_validation',
	static function ( $data, $errors ) {
		if ( homemart_demo_block_orders() && ! $errors->has_errors() ) {
			$errors->add( 'homemart_demo', __( 'Demo store: everything checked out, but no order was placed. Thanks for trying it!', 'homemart-store' ) );
		}
	},
	99,
	2
);
