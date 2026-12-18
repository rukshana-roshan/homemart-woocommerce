<?php
/**
 * Live product search.
 *
 * GET /wp-json/homemart/v1/search?q=mug returns up to 6 published, visible products
 * (name, link, price, thumbnail). The header search box shows them as an accessible
 * combobox while the visitor types; pressing Enter still runs the normal search.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'homemart/v1',
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true', // Public catalogue data only.
				'args'                => array(
					'q' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => static fn( $value ) => is_string( $value ) && mb_strlen( trim( $value ) ) >= 2 && mb_strlen( $value ) <= 60,
					),
				),
				'callback'            => 'homemart_rest_search',
			)
		);
	}
);

/**
 * Search callback.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function homemart_rest_search( WP_REST_Request $request ) {
	$term  = trim( (string) $request->get_param( 'q' ) );
	$cache = 'hm_search_' . md5( strtolower( $term ) );
	$items = get_transient( $cache );

	if ( false === $items ) {
		$products = wc_get_products(
			array(
				's'          => $term,
				'status'     => 'publish',
				'visibility' => 'search',
				'limit'      => 6,
				'orderby'    => 'relevance',
			)
		);
		$items    = array();
		foreach ( $products as $product ) {
			$image   = wp_get_attachment_image_src( $product->get_image_id(), 'woocommerce_gallery_thumbnail' );
			$items[] = array(
				'name'     => $product->get_name(),
				'url'      => $product->get_permalink(),
				'price'    => wp_strip_all_tags( html_entity_decode( wc_price( (float) $product->get_price() ) ) ),
				'regular'  => $product->is_on_sale() ? wp_strip_all_tags( html_entity_decode( wc_price( (float) $product->get_regular_price() ) ) ) : '',
				'image'    => $image ? $image[0] : '',
				'in_stock' => $product->is_in_stock(),
			);
		}
		set_transient( $cache, $items, 10 * MINUTE_IN_SECONDS );
	}

	$response = rest_ensure_response(
		array(
			'items'   => $items,
			'all_url' => add_query_arg( array( 's' => $term, 'post_type' => 'product' ), home_url( '/' ) ),
		)
	);
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}

/**
 * Clear cached results when products change.
 */
add_action(
	'woocommerce_update_product',
	static function () {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- clearing our own transients by prefix.
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_hm\\_search\\_%' OR option_name LIKE '\\_transient\\_timeout\\_hm\\_search\\_%'" );
	}
);

/**
 * Script.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_script( 'homemart-live-search', HOMEMART_STORE_URL . 'assets/js/live-search.js', array(), HOMEMART_STORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'homemart-live-search',
			'homemartSearch',
			array(
				'endpoint' => rest_url( 'homemart/v1/search' ),
				'i18n'     => array(
					'results'  => __( '%d products found. Use the up and down arrows to choose.', 'homemart-store' ),
					'none'     => __( 'No products match. Try another word.', 'homemart-store' ),
					'viewAll'  => __( 'See all results', 'homemart-store' ),
					'outStock' => __( 'Out of stock', 'homemart-store' ),
				),
			)
		);
	}
);
