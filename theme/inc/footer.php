<?php
/**
 * Site footer: newsletter band, four link columns, payment and delivery notes, social links
 * and a bottom bar. Replaces Storefront's footer widgets and credit line.
 *
 * Links are built from real content (product categories, pages that exist, WooCommerce pages),
 * so nothing points to a page that is missing.
 *
 * @package HomeMart
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function () {
		remove_action( 'storefront_footer', 'storefront_footer_widgets', 10 );
		remove_action( 'storefront_footer', 'storefront_credit', 20 );
		add_action( 'storefront_before_footer', 'homemart_newsletter_band', 10 );
		add_action( 'storefront_footer', 'homemart_footer_columns', 10 );
		add_action( 'storefront_footer', 'homemart_footer_bottom', 20 );
	}
);

/**
 * Newsletter band above the footer (needs the HomeMart Store Tools plugin).
 */
function homemart_newsletter_band() {
	if ( ! shortcode_exists( 'homemart_newsletter' ) ) {
		return;
	}
	?>
	<section id="newsletter" class="hm-newsletter" aria-labelledby="hm-newsletter-title">
		<div class="col-full hm-newsletter__inner">
			<div>
				<p class="hm-eyebrow"><?php esc_html_e( 'Newsletter', 'homemart' ); ?></p>
				<h2 id="hm-newsletter-title"><?php esc_html_e( 'New pieces and offers, once a month.', 'homemart' ); ?></h2>
				<p><?php esc_html_e( 'Be first to hear about new arrivals and members-only discounts. No spam.', 'homemart' ); ?></p>
			</div>
			<?php echo do_shortcode( '[homemart_newsletter]' ); ?>
		</div>
	</section>
	<?php
}

/**
 * A page link if the page exists and is published.
 *
 * @param string $slug  Page slug.
 * @param string $label Link text.
 * @return string
 */
function homemart_page_link( $slug, $label ) {
	$page = get_page_by_path( $slug );
	if ( ! $page || 'publish' !== $page->post_status ) {
		return '';
	}
	return '<li><a href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html( $label ) . '</a></li>';
}

/**
 * SVG icons for the footer (decorative; links carry their own text).
 *
 * @param string $name Icon name.
 * @return string
 */
function homemart_footer_icon( $name ) {
	$paths = array(
		'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v6h4v-6h3l1-4h-4V8z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>',
		'tiktok'    => '<path d="M14 3v11a3 3 0 1 1-3-3"/><path d="M14 3c.5 2.5 2.5 4.5 5 5"/>',
		'whatsapp'  => '<path d="M4 20l1.3-3.9A8 8 0 1 1 8 19.1z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2z"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
	);
	return '<svg class="hm-ficon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $paths[ $name ] ?? '' ) . '</svg>';
}

/**
 * The four footer columns.
 */
function homemart_footer_columns() {
	$allowed  = array(
		'svg'    => array( 'class' => true, 'viewbox' => true, 'width' => true, 'height' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true ),
		'path'   => array( 'd' => true ),
		'rect'   => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true ),
		'circle' => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true ),
	);
	$whatsapp = preg_replace( '/\D+/', '', (string) get_option( 'homemart_whatsapp', '' ) );
	$email    = homemart_option( 'contact_email' );
	$hours    = homemart_option( 'opening_hours' );
	$cats     = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'number'     => 6,
		)
	);
	?>
	<div class="hm-footer">
		<div class="hm-footer__brand">
			<p class="hm-footer__logo"><?php bloginfo( 'name' ); ?></p>
			<p><?php echo esc_html( homemart_option( 'footer_about' ) ); ?></p>
			<ul class="hm-footer__contact">
				<?php if ( $whatsapp ) : ?>
					<li><?php echo wp_kses( homemart_footer_icon( 'whatsapp' ), $allowed ); ?><a href="<?php echo esc_url( 'https://wa.me/' . $whatsapp ); ?>"><?php echo esc_html( '+' . $whatsapp ); ?></a></li>
				<?php endif; ?>
				<?php if ( $email && is_email( $email ) ) : ?>
					<li><?php echo wp_kses( homemart_footer_icon( 'mail' ), $allowed ); ?><a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a></li>
				<?php endif; ?>
				<?php if ( $hours ) : ?>
					<li><?php echo wp_kses( homemart_footer_icon( 'clock' ), $allowed ); ?><span><?php echo esc_html( $hours ); ?></span></li>
				<?php endif; ?>
			</ul>
		</div>

		<nav class="hm-footer__col" aria-label="<?php esc_attr_e( 'Shop', 'homemart' ); ?>">
			<h2 class="hm-footer__title"><?php esc_html_e( 'Shop', 'homemart' ); ?></h2>
			<ul>
				<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'All products', 'homemart' ); ?></a></li>
				<?php if ( ! is_wp_error( $cats ) ) : ?>
					<?php foreach ( $cats as $cat ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a></li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
		</nav>

		<nav class="hm-footer__col" aria-label="<?php esc_attr_e( 'Help', 'homemart' ); ?>">
			<h2 class="hm-footer__title"><?php esc_html_e( 'Help', 'homemart' ); ?></h2>
			<ul>
				<?php
				echo homemart_page_link( 'delivery-returns', __( 'Delivery & returns', 'homemart' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function.
				echo homemart_page_link( 'about', __( 'About us', 'homemart' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
				<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account & orders', 'homemart' ); ?></a></li>
				<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'homemart' ); ?></a></li>
				<?php
				$privacy = get_privacy_policy_url();
				if ( $privacy ) :
					?>
					<li><a href="<?php echo esc_url( $privacy ); ?>"><?php esc_html_e( 'Privacy policy', 'homemart' ); ?></a></li>
				<?php endif; ?>
			</ul>
		</nav>

		<div class="hm-footer__col">
			<h2 class="hm-footer__title"><?php esc_html_e( 'We deliver', 'homemart' ); ?></h2>
			<p><?php esc_html_e( 'To all 25 districts of Sri Lanka. Free over Rs 10,000.', 'homemart' ); ?></p>
			<h2 class="hm-footer__title"><?php esc_html_e( 'Ways to pay', 'homemart' ); ?></h2>
			<ul class="hm-chips">
				<li><?php esc_html_e( 'Cash on delivery', 'homemart' ); ?></li>
				<li><?php esc_html_e( 'Bank transfer', 'homemart' ); ?></li>
			</ul>
			<?php
			$social = array_filter(
				array(
					'facebook'  => homemart_option( 'social_facebook' ),
					'instagram' => homemart_option( 'social_instagram' ),
					'tiktok'    => homemart_option( 'social_tiktok' ),
				)
			);
			if ( $social ) :
				?>
				<ul class="hm-social">
					<?php foreach ( $social as $network => $url ) : ?>
						<li><a href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php echo wp_kses( homemart_footer_icon( $network ), $allowed ); ?><span class="screen-reader-text"><?php echo esc_html( ucfirst( $network ) ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Bottom bar.
 */
function homemart_footer_bottom() {
	?>
	<div class="hm-footer-bottom">
		<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?> · <?php echo esc_html( homemart_option( 'footer_note' ) ); ?></p>
		<p><?php esc_html_e( 'Website by', 'homemart' ); ?> <a href="https://rukshana-roshan.github.io/portfolio-rukshana/" rel="author">Rukshana Roshan</a></p>
	</div>
	<?php
}
