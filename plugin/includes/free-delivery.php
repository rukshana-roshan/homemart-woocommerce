<?php
/**
 * "Add Rs X more for free delivery" progress bar in the cart, the mini-cart and checkout.
 * Each spot is inside a part of the page that WooCommerce refreshes with AJAX, so the bar
 * updates when quantities change without extra JavaScript.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Amount that counts towards free delivery: items after coupons, as the customer sees prices.
 *
 * @return float
 */
function homemart_free_delivery_cart_amount() {
	$cart = WC()->cart;
	if ( ! $cart ) {
		return 0.0;
	}
	$discount = (float) $cart->get_discount_total();
	if ( $cart->display_prices_including_tax() ) {
		$discount += (float) $cart->get_discount_tax();
	}
	return max( 0.0, (float) $cart->get_displayed_subtotal() - $discount );
}

/**
 * Progress bar markup.
 *
 * @return string
 */
function homemart_free_delivery_bar() {
	$min = (float) get_option( 'homemart_free_delivery_min', 10000 );
	if ( $min <= 0 || ! WC()->cart || WC()->cart->is_empty() ) {
		return '';
	}

	$amount  = homemart_free_delivery_cart_amount();
	$percent = (int) min( 100, floor( $amount / $min * 100 ) );

	if ( $amount >= $min ) {
		$message = __( 'You have unlocked <strong>free delivery</strong>.', 'homemart-store' );
	} else {
		/* translators: %s: amount still needed */
		$message = sprintf( __( 'Add <strong>%s</strong> more for free delivery.', 'homemart-store' ), wc_price( $min - $amount ) );
	}

	return sprintf(
		'<div class="hm-free-delivery%1$s"><p>%2$s</p><div class="hm-free-delivery__track" role="progressbar" aria-label="%3$s" aria-valuemin="0" aria-valuemax="100" aria-valuenow="%4$d"><span style="width:%4$d%%"></span></div></div>',
		$percent >= 100 ? ' is-complete' : '',
		wp_kses_post( $message ),
		esc_attr__( 'Progress towards free delivery', 'homemart-store' ),
		$percent
	);
}

/**
 * Cart page (inside the cart form, which WooCommerce replaces after "Update cart").
 */
add_action(
	'woocommerce_before_cart_table',
	static function () {
		echo homemart_free_delivery_bar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
	}
);

/**
 * Mini-cart in the header (a cart fragment, refreshed after add-to-cart).
 */
add_action(
	'woocommerce_widget_shopping_cart_before_buttons',
	static function () {
		echo homemart_free_delivery_bar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
);

/**
 * Checkout order review table (refreshed by update_order_review).
 */
add_action(
	'woocommerce_review_order_before_cart_contents',
	static function () {
		$bar = homemart_free_delivery_bar();
		if ( $bar ) {
			echo '<tr class="hm-free-delivery-row"><td colspan="2">' . $bar . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
);

/**
 * [homemart_free_delivery] shortcode for any page or block.
 */
add_shortcode( 'homemart_free_delivery', 'homemart_free_delivery_bar' );

/**
 * When free delivery is available, hide the paid options so the customer is not shown both.
 *
 * @param array<string,WC_Shipping_Rate> $rates Rates for the package.
 * @return array<string,WC_Shipping_Rate>
 */
function homemart_hide_paid_when_free( $rates ) {
	$free = array_filter( $rates, static fn( $rate ) => 'free_shipping' === $rate->get_method_id() );
	return $free ? $free : $rates;
}
add_filter( 'woocommerce_package_rates', 'homemart_hide_paid_when_free', 100 );
