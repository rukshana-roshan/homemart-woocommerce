<?php
/**
 * About page (used automatically for the page with the slug "about").
 *
 * The opening paragraph comes from the page editor, so the shop owner can change it without
 * touching code. The rest is laid out here: story, values, how products are chosen, the
 * delivery promise (read from the store's real settings) and a contact call to action.
 *
 * @package HomeMart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product photo by SKU (from the Media Library, with srcset), or an empty string.
 *
 * @param string $sku  Product SKU.
 * @param string $size Image size.
 * @return string
 */
function homemart_about_product_image( $sku, $size = 'woocommerce_single' ) {
	if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return '';
	}
	$product_id = wc_get_product_id_by_sku( $sku );
	$image_id   = $product_id ? get_post_thumbnail_id( $product_id ) : 0;
	return $image_id ? wp_get_attachment_image( $image_id, $size, false, array( 'loading' => 'lazy' ) ) : '';
}

$homemart_hero_id   = absint( get_theme_mod( 'homemart_hero_image', 0 ) );
$homemart_min       = (float) get_option( 'homemart_free_delivery_min', 10000 );
$homemart_whatsapp  = preg_replace( '/\D+/', '', (string) get_option( 'homemart_whatsapp', '' ) );
$homemart_email     = homemart_option( 'contact_email' );
$homemart_shop_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$homemart_delivery  = get_page_by_path( 'delivery-returns' );

$homemart_values = array(
	array( 'tested', __( 'Tested at home', 'homemart' ), __( 'Every piece is used in our own kitchen for at least a month before it goes on sale.', 'homemart' ) ),
	array( 'leaf', __( 'Made to last', 'homemart' ), __( 'Stoneware, teak, cast iron and linen: materials that age well instead of wearing out.', 'homemart' ) ),
	array( 'hand', __( 'Local makers', 'homemart' ), __( 'Our baskets, linen and candles come from small workshops across Sri Lanka.', 'homemart' ) ),
	array( 'box', __( 'Plastic-free packing', 'homemart' ), __( 'Orders are wrapped in recycled paper and card, ready to reuse or recycle.', 'homemart' ) ),
);

$homemart_steps = array(
	array( __( 'We look for a real need', 'homemart' ), __( 'Something we reach for every day, not something that sits in a cupboard.', 'homemart' ) ),
	array( __( 'We test it at home', 'homemart' ), __( 'Cooking, washing and stacking it for weeks to see how it holds up.', 'homemart' ) ),
	array( __( 'We check the maker', 'homemart' ), __( 'Fair prices, safe materials and a workshop we can visit.', 'homemart' ) ),
	array( __( 'We price it fairly', 'homemart' ), __( 'No inflated "sale" prices. When we run an offer, it is a real saving.', 'homemart' ) ),
);

get_header();
?>

	<div id="primary" class="content-area hm-about">
		<main id="main" class="site-main">

			<?php while ( have_posts() ) : the_post(); ?>

			<section class="hm-about__intro" aria-labelledby="hm-about-title">
				<div class="hm-about__intro-text">
					<p class="hm-eyebrow"><?php esc_html_e( 'About HomeMart', 'homemart' ); ?></p>
					<h1 id="hm-about-title"><?php esc_html_e( 'Good everyday things for Sri Lankan homes.', 'homemart' ); ?></h1>
					<div class="hm-about__lead"><?php the_content(); ?></div>
					<div class="hm-hero__actions">
						<a class="button hm-button" href="<?php echo esc_url( $homemart_shop_url ); ?>"><?php esc_html_e( 'Shop the collection', 'homemart' ); ?></a>
						<a class="hm-link-arrow" href="#hm-contact"><?php esc_html_e( 'Talk to us', 'homemart' ); ?></a>
					</div>
				</div>
				<?php if ( $homemart_hero_id && wp_attachment_is_image( $homemart_hero_id ) ) : ?>
					<figure class="hm-about__intro-media">
						<?php echo wp_get_attachment_image( $homemart_hero_id, 'large', false, array( 'fetchpriority' => 'high', 'sizes' => '(max-width: 767px) 100vw, 50vw' ) ); ?>
					</figure>
				<?php endif; ?>
			</section>

			<section class="hm-about__story" aria-labelledby="hm-story-heading">
				<div class="hm-about__collage" aria-hidden="true">
					<?php
					echo homemart_about_product_image( 'HM-DIN-001' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup.
					echo homemart_about_product_image( 'HM-STO-002' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</div>
				<div class="hm-about__story-text">
					<p class="hm-eyebrow"><?php esc_html_e( 'Our story', 'homemart' ); ?></p>
					<h2 id="hm-story-heading"><?php esc_html_e( 'It started with one good plate.', 'homemart' ); ?></h2>
					<p><?php esc_html_e( 'We were tired of buying kitchen things that chipped, warped or faded within a year. So we went looking for pieces that would last: stoneware from potters, teak from carpenters, linen and rattan from small family workshops.', 'homemart' ); ?></p>
					<p><?php esc_html_e( 'HomeMart brings those pieces together in one place, with honest prices and delivery to every district of Sri Lanka. We keep the range small on purpose, so everything we sell is something we would use ourselves.', 'homemart' ); ?></p>
				</div>
			</section>

			<section class="hm-about__values" aria-labelledby="hm-values-heading">
				<div class="hm-about__head">
					<p class="hm-eyebrow"><?php esc_html_e( 'What we stand for', 'homemart' ); ?></p>
					<h2 id="hm-values-heading"><?php esc_html_e( 'Four promises behind every order', 'homemart' ); ?></h2>
				</div>
				<ul class="hm-values">
					<?php foreach ( $homemart_values as list( $icon, $title, $text ) ) : ?>
						<li class="hm-value">
							<span class="hm-value__icon hm-vicon-<?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
							<h3><?php echo esc_html( $title ); ?></h3>
							<p><?php echo esc_html( $text ); ?></p>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section class="hm-about__process" aria-labelledby="hm-process-heading">
				<div class="hm-about__head">
					<p class="hm-eyebrow"><?php esc_html_e( 'How we choose', 'homemart' ); ?></p>
					<h2 id="hm-process-heading"><?php esc_html_e( 'From workshop to your kitchen', 'homemart' ); ?></h2>
				</div>
				<ol class="hm-steps">
					<?php foreach ( $homemart_steps as list( $title, $text ) ) : ?>
						<li class="hm-step">
							<h3><?php echo esc_html( $title ); ?></h3>
							<p><?php echo esc_html( $text ); ?></p>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>

			<section class="hm-about__promise" aria-labelledby="hm-promise-heading">
				<h2 id="hm-promise-heading" class="screen-reader-text"><?php esc_html_e( 'Delivery and returns', 'homemart' ); ?></h2>
				<dl class="hm-promise">
					<div><dt><?php esc_html_e( '25', 'homemart' ); ?></dt><dd><?php esc_html_e( 'districts we deliver to', 'homemart' ); ?></dd></div>
					<div><dt><?php echo wp_kses_post( wc_price( $homemart_min ) ); ?></dt><dd><?php esc_html_e( 'free delivery from this amount', 'homemart' ); ?></dd></div>
					<div><dt><?php esc_html_e( 'COD', 'homemart' ); ?></dt><dd><?php esc_html_e( 'pay in cash when it arrives', 'homemart' ); ?></dd></div>
					<div><dt><?php esc_html_e( '7 days', 'homemart' ); ?></dt><dd><?php esc_html_e( 'to return anything unused', 'homemart' ); ?></dd></div>
				</dl>
				<?php if ( $homemart_delivery ) : ?>
					<p><a class="hm-link-arrow" href="<?php echo esc_url( get_permalink( $homemart_delivery ) ); ?>"><?php esc_html_e( 'Delivery & returns details', 'homemart' ); ?></a></p>
				<?php endif; ?>
			</section>

			<section id="hm-contact" class="hm-about__cta" aria-labelledby="hm-cta-heading">
				<h2 id="hm-cta-heading"><?php esc_html_e( 'Questions before you buy?', 'homemart' ); ?></h2>
				<p><?php esc_html_e( 'Ask us about sizes, materials or delivery. A real person replies, usually within a few hours.', 'homemart' ); ?></p>
				<div class="hm-about__cta-actions">
					<?php if ( $homemart_whatsapp ) : ?>
						<a class="button hm-button" href="<?php echo esc_url( 'https://wa.me/' . $homemart_whatsapp ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Message us on WhatsApp', 'homemart' ); ?></a>
					<?php endif; ?>
					<?php if ( $homemart_email && is_email( $homemart_email ) ) : ?>
						<a class="button hm-button hm-button--ghost" href="<?php echo esc_url( 'mailto:' . $homemart_email ); ?>"><?php echo esc_html( $homemart_email ); ?></a>
					<?php endif; ?>
					<a class="button hm-button<?php echo ( $homemart_whatsapp || $homemart_email ) ? ' hm-button--ghost' : ''; ?>" href="<?php echo esc_url( $homemart_shop_url ); ?>"><?php esc_html_e( 'Browse the shop', 'homemart' ); ?></a>
				</div>
			</section>

			<?php endwhile; ?>

		</main>
	</div>

<?php
get_footer();
