<?php
/**
 * Shop filters: category, price range, in stock, on sale.
 *
 * Built as a normal GET form that WooCommerce understands (min_price / max_price are
 * WooCommerce's own price filter; the rest are applied in woocommerce_product_query), so it
 * works without JavaScript and every filtered view has a shareable URL. filters.js then swaps
 * the results in place, without a full page reload. WooCommerce's sort dropdown copies other
 * GET values into hidden fields, so sorting keeps the active filters.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read the current filter values from the query string.
 *
 * @return array{cats:string[],min:string,max:string,instock:bool,sale:bool}
 */
function homemart_filter_values() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters in a public GET form.
	$cats = isset( $_GET['hm_cat'] ) ? array_map( 'sanitize_title', (array) wp_unslash( $_GET['hm_cat'] ) ) : array();
	$vals = array(
		'cats'    => array_values( array_filter( $cats ) ),
		'min'     => isset( $_GET['min_price'] ) ? (string) absint( $_GET['min_price'] ) : '',
		'max'     => isset( $_GET['max_price'] ) ? (string) absint( $_GET['max_price'] ) : '',
		'instock' => ! empty( $_GET['hm_instock'] ),
		'sale'    => ! empty( $_GET['hm_sale'] ),
	);
	// phpcs:enable
	return $vals;
}

/**
 * Apply category, stock and sale filters to the main shop query.
 *
 * @param WP_Query $q Product query.
 */
add_action(
	'woocommerce_product_query',
	static function ( $q ) {
		$f = homemart_filter_values();

		if ( $f['cats'] ) {
			$tax   = (array) $q->get( 'tax_query' );
			$tax[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $f['cats'],
			);
			$q->set( 'tax_query', $tax );
		}
		if ( $f['instock'] ) {
			$meta   = (array) $q->get( 'meta_query' );
			$meta[] = array(
				'key'   => '_stock_status',
				'value' => 'instock',
			);
			$q->set( 'meta_query', $meta );
		}
		if ( $f['sale'] ) {
			$ids = wc_get_product_ids_on_sale();
			$q->set( 'post__in', $ids ? $ids : array( 0 ) );
		}
	}
);

/**
 * The filter form, under the page title on the shop and category pages. It is hooked both
 * before the product loop and before the "no products found" message, so it is still there
 * when a filter matches nothing.
 */
function homemart_filter_form() {
	if ( ! ( is_shop() || is_product_category() ) ) {
		return;
	}
	$f        = homemart_filter_values();
	$on_cat   = is_product_category();
	$action   = $on_cat ? get_term_link( get_queried_object() ) : wc_get_page_permalink( 'shop' );
	$cats     = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	$active   = count( $f['cats'] ) + ( '' !== $f['min'] || '' !== $f['max'] ? 1 : 0 ) + (int) $f['instock'] + (int) $f['sale'];
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$orderby  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
	?>
	<form class="hm-filters" method="get" action="<?php echo esc_url( is_wp_error( $action ) ? wc_get_page_permalink( 'shop' ) : $action ); ?>" aria-label="<?php esc_attr_e( 'Filter products', 'homemart-store' ); ?>">
		<details class="hm-filters__wrap" <?php echo $active ? 'open' : ''; ?>>
			<summary class="hm-filters__toggle">
				<?php esc_html_e( 'Filters', 'homemart-store' ); ?>
				<?php if ( $active ) : ?>
					<span class="hm-filters__count"><?php echo esc_html( (string) $active ); ?></span>
				<?php endif; ?>
			</summary>
			<div class="hm-filters__body">
				<?php if ( ! $on_cat && ! is_wp_error( $cats ) && $cats ) : ?>
					<fieldset class="hm-filters__group">
						<legend><?php esc_html_e( 'Room', 'homemart-store' ); ?></legend>
						<?php foreach ( $cats as $cat ) : ?>
							<label class="hm-chip">
								<input type="checkbox" name="hm_cat[]" value="<?php echo esc_attr( $cat->slug ); ?>" <?php checked( in_array( $cat->slug, $f['cats'], true ) ); ?>>
								<span><?php echo esc_html( $cat->name ); ?> <small>(<?php echo esc_html( (string) $cat->count ); ?>)</small></span>
							</label>
						<?php endforeach; ?>
					</fieldset>
				<?php endif; ?>
				<fieldset class="hm-filters__group hm-filters__price">
					<legend><?php esc_html_e( 'Price (Rs)', 'homemart-store' ); ?></legend>
					<label><span class="screen-reader-text"><?php esc_html_e( 'Minimum price', 'homemart-store' ); ?></span>
						<input type="number" name="min_price" min="0" step="100" inputmode="numeric" placeholder="<?php esc_attr_e( 'Min', 'homemart-store' ); ?>" value="<?php echo esc_attr( $f['min'] ); ?>"></label>
					<span aria-hidden="true">–</span>
					<label><span class="screen-reader-text"><?php esc_html_e( 'Maximum price', 'homemart-store' ); ?></span>
						<input type="number" name="max_price" min="0" step="100" inputmode="numeric" placeholder="<?php esc_attr_e( 'Max', 'homemart-store' ); ?>" value="<?php echo esc_attr( $f['max'] ); ?>"></label>
				</fieldset>
				<fieldset class="hm-filters__group">
					<legend><?php esc_html_e( 'Show', 'homemart-store' ); ?></legend>
					<label class="hm-chip"><input type="checkbox" name="hm_instock" value="1" <?php checked( $f['instock'] ); ?>><span><?php esc_html_e( 'In stock', 'homemart-store' ); ?></span></label>
					<label class="hm-chip"><input type="checkbox" name="hm_sale" value="1" <?php checked( $f['sale'] ); ?>><span><?php esc_html_e( 'On sale', 'homemart-store' ); ?></span></label>
				</fieldset>
				<div class="hm-filters__actions">
					<?php if ( $orderby ) : ?>
						<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
					<?php endif; ?>
					<button type="submit" class="hm-filters__apply"><?php esc_html_e( 'Apply', 'homemart-store' ); ?></button>
					<?php if ( $active ) : ?>
						<a class="hm-filters__clear" href="<?php echo esc_url( is_wp_error( $action ) ? wc_get_page_permalink( 'shop' ) : $action ); ?>"><?php esc_html_e( 'Clear all', 'homemart-store' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</details>
		<p class="screen-reader-text hm-filters__status" role="status" aria-live="polite"></p>
	</form>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'homemart_filter_form', 5 );
add_action( 'woocommerce_no_products_found', 'homemart_filter_form', 5 );

/**
 * Script.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_shop() || is_product_category() ) {
			wp_enqueue_script( 'homemart-filters', HOMEMART_STORE_URL . 'assets/js/filters.js', array(), HOMEMART_STORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script(
				'homemart-filters',
				'homemartFilters',
				array( 'loading' => __( 'Updating products…', 'homemart-store' ) )
			);
		}
	}
);
