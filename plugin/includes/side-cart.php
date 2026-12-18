<?php
/**
 * Slide-out cart.
 *
 * - The drawer holds WooCommerce's own mini-cart (div.widget_shopping_cart_content), which
 *   WooCommerce refreshes through cart fragments after every add-to-cart.
 * - Each line gets − / + buttons. They call a custom wc-ajax endpoint that changes the quantity
 *   and returns fresh fragments, so the header total, the drawer and the free-delivery bar all
 *   update together.
 * - On product pages, simple products are added with AJAX too (WooCommerce only does this in
 *   product grids), then the drawer opens.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Scripts.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_cart() || is_checkout() ) {
			return; // Those pages have their own full cart.
		}
		wp_enqueue_script( 'wc-cart-fragments' );
		wp_enqueue_script( 'homemart-side-cart', HOMEMART_STORE_URL . 'assets/js/side-cart.js', array( 'jquery', 'wc-cart-fragments' ), HOMEMART_STORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'homemart-side-cart',
			'homemartCart',
			array(
				'ajaxUrl' => WC_AJAX::get_endpoint( '%%endpoint%%' ),
				'nonce'   => wp_create_nonce( 'homemart_cart' ),
				'i18n'    => array(
					'added' => __( 'Added to your cart', 'homemart-store' ),
					'error' => __( 'Sorry, that did not work. Please try again.', 'homemart-store' ),
				),
			)
		);
	}
);

/**
 * Drawer markup (in the footer, outside the page flow).
 */
add_action(
	'wp_footer',
	static function () {
		if ( is_cart() || is_checkout() ) {
			return;
		}
		?>
		<div class="hm-drawer-overlay" data-hm-close hidden></div>
		<aside id="hm-cart-drawer" class="hm-drawer" role="dialog" aria-modal="true" aria-labelledby="hm-drawer-title" hidden>
			<header class="hm-drawer__head">
				<h2 id="hm-drawer-title"><?php esc_html_e( 'Your cart', 'homemart-store' ); ?></h2>
				<button type="button" class="hm-drawer__close" data-hm-close aria-label="<?php esc_attr_e( 'Close cart', 'homemart-store' ); ?>">&times;</button>
			</header>
			<p class="hm-drawer__status screen-reader-text" role="status" aria-live="polite"></p>
			<div class="widget_shopping_cart_content"><?php woocommerce_mini_cart(); ?></div>
		</aside>
		<?php
	}
);

/**
 * − / + buttons around the quantity in each mini-cart line.
 *
 * @param string $html          Default "2 × Rs 3,200".
 * @param array  $cart_item     Cart item.
 * @param string $cart_item_key Key.
 * @return string
 */
function homemart_mini_cart_qty( $html, $cart_item, $cart_item_key ) {
	$product = $cart_item['data'];
	$qty     = (int) $cart_item['quantity'];
	$max     = $product->get_max_purchase_quantity();
	ob_start();
	?>
	<span class="hm-qty" data-key="<?php echo esc_attr( $cart_item_key ); ?>">
		<button type="button" class="hm-qty__btn" data-step="-1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product */ __( 'Remove one %s', 'homemart-store' ), $product->get_name() ) ); ?>">&minus;</button>
		<span class="hm-qty__num" aria-label="<?php esc_attr_e( 'Quantity', 'homemart-store' ); ?>"><?php echo esc_html( (string) $qty ); ?></span>
		<button type="button" class="hm-qty__btn" data-step="1" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product */ __( 'Add one more %s', 'homemart-store' ), $product->get_name() ) ); ?>" <?php disabled( $max > 0 && $qty >= $max ); ?>>+</button>
	</span>
	<span class="hm-qty__price"><?php echo wp_kses_post( WC()->cart->get_product_price( $product ) ); ?></span>
	<?php
	return (string) ob_get_clean();
}
add_filter( 'woocommerce_widget_cart_item_quantity', 'homemart_mini_cart_qty', 10, 3 );

/**
 * wc-ajax=hm_update_qty: change one line's quantity, return refreshed fragments.
 */
function homemart_ajax_update_qty() {
	check_ajax_referer( 'homemart_cart', 'nonce' );

	$key  = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$step = isset( $_POST['step'] ) ? (int) $_POST['step'] : 0;
	$item = WC()->cart->get_cart_item( $key );

	if ( ! $item || ! in_array( $step, array( -1, 1 ), true ) ) {
		wp_send_json_error( null, 400 );
	}

	$new = (int) $item['quantity'] + $step;
	$max = $item['data']->get_max_purchase_quantity();
	if ( $max > 0 && $new > $max ) {
		$new = $max;
	}
	if ( $new <= 0 ) {
		WC()->cart->remove_cart_item( $key );
	} else {
		WC()->cart->set_quantity( $key, $new, true );
	}

	WC_AJAX::get_refreshed_fragments(); // Sends JSON and exits.
}
add_action( 'wc_ajax_hm_update_qty', 'homemart_ajax_update_qty' );

/**
 * Empty-cart message with a way back to the shop.
 */
add_action(
	'woocommerce_after_mini_cart',
	static function () {
		if ( WC()->cart && WC()->cart->is_empty() ) {
			echo '<p class="hm-drawer__empty-cta"><a class="button" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Start shopping', 'homemart-store' ) . '</a></p>';
		}
	}
);
