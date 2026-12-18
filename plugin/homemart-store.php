<?php
/**
 * Plugin Name:       HomeMart Store Tools
 * Plugin URI:        https://github.com/rukshana-roshan
 * Description:       WooCommerce features for a Sri Lankan store: slide-out AJAX cart, live product search (REST API), AJAX shop filters, demo mode, 25 districts at checkout, free-delivery progress bar, cash-on-delivery limit, delivery instructions field, product material/care fields, WhatsApp enquiry button and newsletter sign-up and one-click demo products.
 * Version:           1.3.0
 * Author:            Rukshana Roshan
 * Author URI:        https://rukshana-roshan.github.io/portfolio-rukshana/
 * License:           GPL-2.0-or-later
 * Text Domain:       homemart-store
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.4
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

define( 'HOMEMART_STORE_VERSION', '1.3.0' );
define( 'HOMEMART_STORE_FILE', __FILE__ );
define( 'HOMEMART_STORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'HOMEMART_STORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage (orders are read and
 * written only through WC_Order methods, never as posts).
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Load the features once WooCommerce is active.
 */
function homemart_store_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function () {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'HomeMart Store Tools needs WooCommerce. Please install and activate WooCommerce.', 'homemart-store' ) . '</p></div>';
			}
		);
		return;
	}

	foreach ( array( 'settings', 'districts', 'free-delivery', 'checkout', 'product-fields', 'whatsapp', 'newsletter', 'side-cart', 'live-search', 'filters', 'demo-mode', 'demo-import' ) as $file ) {
		require_once HOMEMART_STORE_DIR . "includes/{$file}.php";
	}
}
add_action( 'plugins_loaded', 'homemart_store_init' );

/**
 * Front-end styles for the plugin's own elements.
 */
function homemart_store_assets() {
	if ( function_exists( 'is_woocommerce' ) ) {
		wp_enqueue_style( 'homemart-store', HOMEMART_STORE_URL . 'assets/css/store.css', array(), HOMEMART_STORE_VERSION );
	}
}
add_action( 'wp_enqueue_scripts', 'homemart_store_assets' );
