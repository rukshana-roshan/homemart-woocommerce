<?php
/**
 * Home page (Storefront "Homepage" template): hero, reassurance strip, then Storefront's
 * product sections re-titled and re-ordered through their filters.
 *
 * @package HomeMart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Re-arrange the homepage hooks once Storefront has added its own.
 */
function homemart_homepage_layout() {
	remove_action( 'homepage', 'storefront_homepage_content', 10 );
	remove_action( 'homepage', 'storefront_popular_products', 50 );
	remove_action( 'homepage', 'storefront_best_selling_products', 70 );
	remove_action( 'homepage', 'storefront_woocommerce_brands_homepage_section', 80 );

	// "View all" links next to the section titles.
	add_action( 'storefront_homepage_after_product_categories_title', 'homemart_view_all_link' );
	add_action( 'storefront_homepage_after_recent_products_title', 'homemart_view_all_link' );
	add_action( 'storefront_homepage_after_featured_products_title', 'homemart_view_all_link' );
	add_action( 'storefront_homepage_after_on_sale_products_title', 'homemart_view_all_link' );

	add_action( 'homepage', 'homemart_hero', 5 );
	add_action( 'homepage', 'homemart_usp_strip', 8 );
	add_action( 'homepage', 'homemart_story', 45 );
	add_action( 'storefront_homepage_before_product_categories', static function () { echo '<span id="hm-rooms" class="hm-anchor"></span>'; } );
}
add_action( 'init', 'homemart_homepage_layout' );

/**
 * Hero: Customizer text + image (falls back to the image bundled with the theme).
 */
function homemart_hero() {
	$image_id = absint( get_theme_mod( 'homemart_hero_image', 0 ) );
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	?>
	<section class="hm-hero" aria-labelledby="hm-hero-title">
		<div class="hm-hero__media">
			<?php
			if ( $image_id && wp_attachment_is_image( $image_id ) ) {
				echo wp_get_attachment_image(
					$image_id,
					'homemart-hero',
					false,
					array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw', 'alt' => '' )
				);
			} else {
				printf(
					'<img src="%s" width="1600" height="1000" alt="" fetchpriority="high">',
					esc_url( get_stylesheet_directory_uri() . '/assets/images/hero.jpg' )
				);
			}
			?>
		</div>
		<div class="hm-hero__content">
			<p class="hm-eyebrow"><?php echo esc_html( homemart_option( 'hero_eyebrow' ) ); ?></p>
			<h1 id="hm-hero-title" class="hm-hero__title"><?php echo esc_html( homemart_option( 'hero_title' ) ); ?></h1>
			<p class="hm-hero__text"><?php echo esc_html( homemart_option( 'hero_text' ) ); ?></p>
			<div class="hm-hero__actions">
				<a class="button hm-button" href="<?php echo esc_url( $shop_url ); ?>"><?php echo esc_html( homemart_option( 'hero_button' ) ); ?></a>
				<a class="hm-link-arrow" href="#hm-rooms"><?php esc_html_e( 'Shop by room', 'homemart' ); ?></a>
			</div>
		</div>
	</section>
	<?php
}

/**
 * Three reassurance points under the hero.
 */
function homemart_usp_strip() {
	$min   = (float) get_option( 'homemart_free_delivery_min', 10000 );
	$items = array(
		array( 'truck', __( 'Free delivery', 'homemart' ), sprintf( /* translators: %s: amount */ __( 'On orders over %s, island-wide', 'homemart' ), wp_strip_all_tags( wc_price( $min ) ) ) ),
		array( 'cash', __( 'Cash on delivery', 'homemart' ), __( 'Pay when your order arrives', 'homemart' ) ),
		array( 'return', __( '7-day returns', 'homemart' ), __( 'Changed your mind? Send it back', 'homemart' ) ),
	);
	echo '<ul class="hm-usp">';
	foreach ( $items as list( $icon, $title, $text ) ) {
		printf(
			'<li class="hm-usp__item"><span class="hm-usp__icon hm-icon-%1$s" aria-hidden="true"></span><strong>%2$s</strong><span>%3$s</span></li>',
			esc_attr( $icon ),
			esc_html( $title ),
			esc_html( $text )
		);
	}
	echo '</ul>';
}

/**
 * "View all" link to the shop, placed beside each section title.
 */
function homemart_view_all_link() {
	printf(
		'<a class="hm-view-all hm-link-arrow" href="%s">%s</a>',
		esc_url( wc_get_page_permalink( 'shop' ) ),
		esc_html__( 'View all', 'homemart' )
	);
}

/**
 * Brand story with three promises.
 */
function homemart_story() {
	$points = array(
		array( __( 'Tested at home', 'homemart' ), __( 'Every piece is used in our own kitchen before it goes on sale.', 'homemart' ) ),
		array( __( 'Plastic-free packing', 'homemart' ), __( 'Orders are wrapped in recycled paper and card.', 'homemart' ) ),
		array( __( 'Sri Lankan makers', 'homemart' ), __( 'Baskets, linen and candles from small workshops across the island.', 'homemart' ) ),
	);
	?>
	<section class="hm-story" aria-labelledby="hm-story-title">
		<div class="hm-story__intro">
			<p class="hm-eyebrow"><?php esc_html_e( 'Why HomeMart', 'homemart' ); ?></p>
			<h2 id="hm-story-title"><?php esc_html_e( 'Fewer, better things for the rooms you use every day.', 'homemart' ); ?></h2>
		</div>
		<ol class="hm-story__points">
			<?php foreach ( $points as $i => list( $title, $text ) ) : ?>
				<li>
					<span class="hm-story__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<strong><?php echo esc_html( $title ); ?></strong>
					<span><?php echo esc_html( $text ); ?></span>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
	<?php
}

/*
 * Storefront section titles and sizes.
 */
add_filter(
	'storefront_product_categories_args',
	static fn( $args ) => array_merge( $args, array( 'title' => __( 'Shop by room', 'homemart' ), 'limit' => 4, 'columns' => 4 ) )
);
add_filter(
	'storefront_recent_products_args',
	static fn( $args ) => array_merge( $args, array( 'title' => __( 'New in', 'homemart' ), 'limit' => 4, 'columns' => 4 ) )
);
add_filter(
	'storefront_featured_products_args',
	static fn( $args ) => array_merge( $args, array( 'title' => __( 'Our favourites', 'homemart' ) ) )
);
add_filter(
	'storefront_on_sale_products_args',
	static fn( $args ) => array_merge( $args, array( 'title' => __( 'On offer this week', 'homemart' ) ) )
);
