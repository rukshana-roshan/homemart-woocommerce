<?php
/**
 * Checkout rules:
 * - Cash on Delivery is hidden above a set order total (couriers limit how much cash they carry).
 * - An optional "Delivery instructions" field, saved on the order (HPOS-safe), shown in
 *   wp-admin and in order emails.
 *
 * These use classic checkout hooks: the demo importer switches the Cart and Checkout pages to
 * the classic [woocommerce_cart] / [woocommerce_checkout] shortcodes so the hooks run.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hide COD above the limit.
 *
 * @param array<string,WC_Payment_Gateway> $gateways Available gateways.
 * @return array<string,WC_Payment_Gateway>
 */
function homemart_limit_cod( $gateways ) {
	$max = (float) get_option( 'homemart_cod_max', 50000 );
	if ( is_admin() || $max <= 0 || ! isset( $gateways['cod'] ) || ! WC()->cart ) {
		return $gateways;
	}
	if ( (float) WC()->cart->get_total( 'edit' ) > $max ) {
		unset( $gateways['cod'] );
	}
	return $gateways;
}
add_filter( 'woocommerce_available_payment_gateways', 'homemart_limit_cod' );

/**
 * Tell the customer why COD is missing.
 */
add_action(
	'woocommerce_review_order_before_payment',
	static function () {
		$max = (float) get_option( 'homemart_cod_max', 50000 );
		if ( $max > 0 && WC()->cart && (float) WC()->cart->get_total( 'edit' ) > $max ) {
			/* translators: %s: COD limit */
			echo '<p class="hm-note">' . wp_kses_post( sprintf( __( 'Cash on delivery is available for orders up to %s. Please choose another payment method.', 'homemart-store' ), wc_price( $max ) ) ) . '</p>';
		}
	}
);

/**
 * Add the delivery instructions field after the order notes.
 *
 * @param array $fields Checkout fields.
 * @return array
 */
function homemart_checkout_fields( $fields ) {
	$fields['order']['homemart_delivery_instructions'] = array(
		'type'        => 'text',
		'label'       => __( 'Delivery instructions (optional)', 'homemart-store' ),
		'placeholder' => __( 'Nearest landmark, gate colour, best time to call…', 'homemart-store' ),
		'required'    => false,
		'class'       => array( 'form-row-wide' ),
		'maxlength'   => 160,
		'priority'    => 20,
	);
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'homemart_checkout_fields' );

/**
 * Save it on the order. WooCommerce has already checked the checkout nonce at this point.
 *
 * @param WC_Order $order Order being created.
 * @param array    $data  Posted checkout data (sanitised by WooCommerce per field type).
 */
function homemart_save_delivery_instructions( $order, $data ) {
	if ( ! empty( $data['homemart_delivery_instructions'] ) ) {
		$order->update_meta_data( '_homemart_delivery_instructions', mb_substr( sanitize_text_field( $data['homemart_delivery_instructions'] ), 0, 160 ) );
	}
}
add_action( 'woocommerce_checkout_create_order', 'homemart_save_delivery_instructions', 10, 2 );

/**
 * Show it to the shop manager on the order screen.
 *
 * @param WC_Order $order Order.
 */
add_action(
	'woocommerce_admin_order_data_after_shipping_address',
	static function ( $order ) {
		$note = $order->get_meta( '_homemart_delivery_instructions' );
		if ( $note ) {
			echo '<p><strong>' . esc_html__( 'Delivery instructions:', 'homemart-store' ) . '</strong> ' . esc_html( $note ) . '</p>';
		}
	}
);

/**
 * …and in order emails (customer and admin).
 */
add_filter(
	'woocommerce_email_order_meta_fields',
	static function ( $fields, $sent_to_admin, $order ) {
		$note = $order->get_meta( '_homemart_delivery_instructions' );
		if ( $note ) {
			$fields['homemart_delivery_instructions'] = array(
				'label' => __( 'Delivery instructions', 'homemart-store' ),
				'value' => $note,
			);
		}
		return $fields;
	},
	10,
	3
);
