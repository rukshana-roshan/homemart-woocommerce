<?php
/**
 * Product fields for material and care instructions (Product data → General), shown on the
 * product page in a "Material & care" tab. Saved through the WC_Product object so they work
 * with WooCommerce's data stores.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin fields.
 */
add_action(
	'woocommerce_product_options_general_product_data',
	static function () {
		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_homemart_material',
				'label'       => __( 'Material', 'homemart-store' ),
				'placeholder' => __( 'e.g. Teak wood, food-safe oil finish', 'homemart-store' ),
				'desc_tip'    => true,
				'description' => __( 'Shown in the "Material & care" tab.', 'homemart-store' ),
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'          => '_homemart_care',
				'label'       => __( 'Care instructions', 'homemart-store' ),
				'placeholder' => __( 'One instruction per line', 'homemart-store' ),
				'rows'        => 4,
			)
		);
		echo '</div>';
	}
);

/**
 * Save (WooCommerce checks the product edit nonce and capability before this hook runs).
 *
 * @param WC_Product $product Product being saved.
 */
add_action(
	'woocommerce_admin_process_product_object',
	static function ( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified by WooCommerce.
		if ( isset( $_POST['_homemart_material'] ) ) {
			$product->update_meta_data( '_homemart_material', sanitize_text_field( wp_unslash( $_POST['_homemart_material'] ) ) );
		}
		if ( isset( $_POST['_homemart_care'] ) ) {
			$product->update_meta_data( '_homemart_care', sanitize_textarea_field( wp_unslash( $_POST['_homemart_care'] ) ) );
		}
		// phpcs:enable
	}
);

/**
 * Front-end tab, only when there is something to show.
 */
add_filter(
	'woocommerce_product_tabs',
	static function ( $tabs ) {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return $tabs;
		}
		if ( $product->get_meta( '_homemart_material' ) || $product->get_meta( '_homemart_care' ) ) {
			$tabs['homemart_care'] = array(
				'title'    => __( 'Material & care', 'homemart-store' ),
				'priority' => 15,
				'callback' => 'homemart_care_tab',
			);
		}
		return $tabs;
	}
);

/**
 * Tab content.
 */
function homemart_care_tab() {
	global $product;
	$material = $product->get_meta( '_homemart_material' );
	$care     = array_filter( array_map( 'trim', explode( "\n", (string) $product->get_meta( '_homemart_care' ) ) ) );

	echo '<h2>' . esc_html__( 'Material & care', 'homemart-store' ) . '</h2>';
	if ( $material ) {
		echo '<p><strong>' . esc_html__( 'Material:', 'homemart-store' ) . '</strong> ' . esc_html( $material ) . '</p>';
	}
	if ( $care ) {
		echo '<ul class="hm-care">';
		foreach ( $care as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul>';
	}
}
