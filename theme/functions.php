<?php
/**
 * HomeMart – Storefront child theme for a Sri Lankan home & kitchen store.
 *
 * Layout changes are made with Storefront and WooCommerce hooks (no copied templates),
 * so parent theme and WooCommerce updates keep working.
 *
 * @package HomeMart
 */

defined( 'ABSPATH' ) || exit;

define( 'HOMEMART_VERSION', '1.2.0' );

require get_stylesheet_directory() . '/inc/customizer.php';
require get_stylesheet_directory() . '/inc/homepage.php';
require get_stylesheet_directory() . '/inc/footer.php';

/**
 * Theme setup.
 */
function homemart_setup() {
	load_child_theme_textdomain( 'homemart', get_stylesheet_directory() . '/languages' );
	add_theme_support( 'custom-logo', array( 'height' => 60, 'width' => 220, 'flex-width' => true ) );
	add_image_size( 'homemart-hero', 1600, 1000, true );
}
add_action( 'after_setup_theme', 'homemart_setup' );

/**
 * Self-host the fonts instead of loading Google Fonts (faster, and no visitor data sent to Google).
 */
function homemart_assets() {
	wp_dequeue_style( 'storefront-fonts' );
	wp_enqueue_script( 'homemart', get_stylesheet_directory_uri() . '/assets/js/homemart.js', array(), HOMEMART_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'homemart_assets', 20 );

/**
 * Preload the two font files used above the fold.
 */
function homemart_preload_fonts() {
	foreach ( array( 'inter', 'fraunces' ) as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_stylesheet_directory_uri() . "/assets/fonts/{$font}-latin-wght-normal.woff2" )
		);
	}
}
add_action( 'wp_head', 'homemart_preload_fonts', 1 );

/**
 * Remove the emoji script and styles (an extra request on every page that a store doesn't need).
 */
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

/**
 * Turn off Storefront's own colour/typography CSS from the Customizer; the child theme's CSS owns the design.
 */
add_filter( 'storefront_customizer_css', '__return_empty_string' );
add_filter( 'storefront_customizer_woocommerce_css', '__return_empty_string' );
add_filter( 'storefront_gutenberg_block_editor_customizer_css', '__return_empty_string' );

/**
 * Announcement bar above the header (text set in the Customizer, hidden when empty).
 */
function homemart_announcement_bar() {
	$text = homemart_option( 'announcement' );
	if ( '' === trim( $text ) ) {
		return;
	}
	echo '<div class="hm-announcement" role="note"><div class="col-full">' . esc_html( $text ) . '</div></div>';
}
add_action( 'storefront_before_header', 'homemart_announcement_bar' );

/**
 * Product grids: 4 columns, 12 per page on the shop, 4 related products.
 */
add_filter( 'loop_shop_per_page', static fn() => 12 );
add_filter(
	'woocommerce_output_related_products_args',
	static function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);

/**
 * Product cards: sale badge on the photo (Storefront moves it under the title).
 */
add_action(
	'init',
	static function () {
		remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 6 );
		add_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 9 );
	}
);

/**
 * Show "Free delivery" and "Cash on delivery" reassurance under the add-to-cart button.
 */
function homemart_product_assurance() {
	$min = (float) get_option( 'homemart_free_delivery_min', 10000 );
	echo '<ul class="hm-assurance">';
	/* translators: %s: order amount for free delivery */
	echo '<li>' . wp_kses_post( sprintf( __( 'Free island-wide delivery over %s', 'homemart' ), wc_price( $min ) ) ) . '</li>';
	echo '<li>' . esc_html__( 'Cash on delivery available', 'homemart' ) . '</li>';
	echo '<li>' . esc_html__( '7-day easy returns', 'homemart' ) . '</li>';
	echo '</ul>';
}
add_action( 'woocommerce_single_product_summary', 'homemart_product_assurance', 35 );

/**
 * Full-width store: no blog sidebar (search, recent posts, archives) on shop, product, cart or checkout.
 */
add_action(
	'wp',
	static function () {
		remove_action( 'storefront_sidebar', 'storefront_get_sidebar', 10 );
	}
);
add_filter(
	'body_class',
	static function ( $classes ) {
		$classes[] = 'storefront-full-width-content';
		return array_diff( $classes, array( 'right-sidebar', 'left-sidebar' ) );
	}
);
