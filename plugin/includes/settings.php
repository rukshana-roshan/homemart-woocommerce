<?php
/**
 * Store settings in WooCommerce → Settings → Products → HomeMart.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'woocommerce_get_sections_products',
	static function ( $sections ) {
		$sections['homemart'] = __( 'HomeMart', 'homemart-store' );
		return $sections;
	}
);

add_filter(
	'woocommerce_get_settings_products',
	static function ( $settings, $section ) {
		if ( 'homemart' !== $section ) {
			return $settings;
		}
		return array(
			array(
				'title' => __( 'HomeMart store options', 'homemart-store' ),
				'type'  => 'title',
				'id'    => 'homemart_options',
			),
			array(
				'title'             => __( 'Free delivery from (Rs)', 'homemart-store' ),
				'desc'              => __( 'Cart total that unlocks free delivery. Shown in the progress bar; match it to your Free shipping method.', 'homemart-store' ),
				'id'                => 'homemart_free_delivery_min',
				'type'              => 'number',
				'default'           => '10000',
				'custom_attributes' => array( 'min' => 0, 'step' => 1 ),
			),
			array(
				'title'             => __( 'Cash on delivery limit (Rs)', 'homemart-store' ),
				'desc'              => __( 'Hide Cash on Delivery when the order total is above this amount. 0 = no limit.', 'homemart-store' ),
				'id'                => 'homemart_cod_max',
				'type'              => 'number',
				'default'           => '50000',
				'custom_attributes' => array( 'min' => 0, 'step' => 1 ),
			),
			array(
				'title'       => __( 'WhatsApp number', 'homemart-store' ),
				'desc'        => __( 'International format without + or spaces, e.g. 94771234567. Empty = no WhatsApp button.', 'homemart-store' ),
				'id'          => 'homemart_whatsapp',
				'type'        => 'text',
				'default'     => '',
				'placeholder' => '94771234567',
			),
			array(
				'title'   => __( 'Demo mode', 'homemart-store' ),
				'desc'    => __( 'Show a "Portfolio demo store" bar at the top of every page', 'homemart-store' ),
				'id'      => 'homemart_demo_mode',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'desc'    => __( 'Stop checkout before an order is created (recommended while the store is a demo)', 'homemart-store' ),
				'id'      => 'homemart_demo_block_orders',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'homemart_options',
			),
		);
	},
	10,
	2
);
