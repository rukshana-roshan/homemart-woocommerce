<?php
/**
 * One-click store setup (Tools → HomeMart setup).
 *
 * Runs in small steps, one HTTP request each, so it finishes on cheap shared hosting with
 * short PHP time limits:
 *   step 0 – store settings (LKR, Sri Lanka), categories, shipping zones, payments, pages
 *   step 1…n – 4 products per step, with photos added to the Media Library
 *   last step – category images, hero image, home page and menu
 * Safe to run again: products are matched by SKU, terms by slug, zones by name.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

const HOMEMART_IMPORT_BATCH = 4;

/**
 * Categories: slug => [ name, description ].
 *
 * @return array<string,array{0:string,1:string}>
 */
function homemart_demo_categories() {
	return array(
		'kitchen' => array( __( 'Kitchen', 'homemart-store' ), __( 'Cookware and boards that last for years.', 'homemart-store' ) ),
		'dining'  => array( __( 'Dining', 'homemart-store' ), __( 'Stoneware, ceramics and table linen.', 'homemart-store' ) ),
		'storage' => array( __( 'Storage', 'homemart-store' ), __( 'Jars and baskets for a tidy home.', 'homemart-store' ) ),
		'living'  => array( __( 'Living & decor', 'homemart-store' ), __( 'Lamps, throws, plants and candles.', 'homemart-store' ) ),
	);
}

/**
 * Demo products.
 *
 * @return array<int,array<string,mixed>>
 */
function homemart_demo_products() {
	return array(
		array( 'sku' => 'HM-DIN-001', 'name' => 'Speckled Ceramic Dinner Plates (Set of 4)', 'cat' => 'dining', 'price' => 6500, 'sale' => 0, 'stock' => 24, 'featured' => true, 'image' => 'ceramic-dinner-plates.jpg', 'material' => 'Stoneware with a matte speckled glaze', 'care' => "Dishwasher safe\nMicrowave safe\nAvoid sudden temperature changes", 'short' => 'Four 27 cm plates with a soft, speckled cream glaze. Made to be used every day.', 'desc' => 'Our best-selling plates are thrown from durable stoneware and finished with a matte glaze that hides everyday scratches. Each plate is 27 cm across, heavy enough to feel solid and light enough to stack.' ),
		array( 'sku' => 'HM-DIN-002', 'name' => 'Sage Stoneware Mugs (Set of 2)', 'cat' => 'dining', 'price' => 3200, 'sale' => 0, 'stock' => 40, 'featured' => true, 'image' => 'stoneware-mugs.jpg', 'material' => 'Stoneware, 350 ml', 'care' => "Dishwasher safe\nMicrowave safe", 'short' => 'Two 350 ml mugs in a calm sage glaze, with a comfortable rounded handle.', 'desc' => 'Big enough for a proper cup of tea, with a thick wall that keeps it warm. Sold as a pair.' ),
		array( 'sku' => 'HM-KIT-001', 'name' => 'Teak Serving Board', 'cat' => 'kitchen', 'price' => 4800, 'sale' => 0, 'stock' => 18, 'featured' => false, 'image' => 'teak-serving-board.jpg', 'material' => 'Solid teak with a food-safe oil finish', 'care' => "Hand wash only\nDry upright\nOil once a month with food-safe oil", 'short' => 'A solid teak board for bread, cheese and serving. 45 × 22 cm.', 'desc' => 'Cut from a single piece of teak with a hanging handle. Teak is naturally water resistant, so the board stays flat for years with a little care.' ),
		array( 'sku' => 'HM-KIT-002', 'name' => 'Cast Iron Skillet 26 cm', 'cat' => 'kitchen', 'price' => 9500, 'sale' => 8500, 'stock' => 12, 'featured' => true, 'image' => 'cast-iron-skillet.jpg', 'material' => 'Pre-seasoned cast iron', 'care' => "Hand wash with hot water, no soap needed\nDry on the stove\nRub with a little oil after use", 'short' => 'A pre-seasoned skillet for searing, frying and baking. Works on gas, induction and in the oven.', 'desc' => 'Holds heat evenly for the perfect dosa, egg hopper or roast vegetables. Gets better with every use.' ),
		array( 'sku' => 'HM-STO-001', 'name' => 'Glass Storage Jars with Bamboo Lids (Set of 3)', 'cat' => 'storage', 'price' => 3900, 'sale' => 0, 'stock' => 30, 'featured' => false, 'image' => 'glass-storage-jars.jpg', 'material' => 'Borosilicate glass, bamboo lids with silicone seal', 'care' => "Jars are dishwasher safe\nWipe lids with a damp cloth", 'short' => 'Airtight jars in three sizes (600 ml, 900 ml, 1.4 L) for rice, dhal and pasta.', 'desc' => 'Keep dry goods fresh and on show. The silicone seal keeps moisture and ants out.' ),
		array( 'sku' => 'HM-STO-002', 'name' => 'Handwoven Rattan Basket', 'cat' => 'storage', 'price' => 5200, 'sale' => 0, 'stock' => 15, 'featured' => false, 'image' => 'rattan-basket.jpg', 'material' => 'Natural rattan, handwoven', 'care' => "Dust with a dry brush\nKeep away from damp", 'short' => 'A sturdy round basket with handles for blankets, toys or laundry. 38 cm wide.', 'desc' => 'Woven by hand by makers in Kurunegala. Each basket is slightly different.' ),
		array( 'sku' => 'HM-DIN-003', 'name' => 'Linen Table Runner', 'cat' => 'dining', 'price' => 2800, 'sale' => 0, 'stock' => 26, 'featured' => false, 'image' => 'linen-table-runner.jpg', 'material' => '100% linen', 'care' => "Machine wash cold\nLine dry\nIron while slightly damp", 'short' => 'An oatmeal linen runner with fringed ends. 40 × 180 cm.', 'desc' => 'Softens with every wash. Fits a six-seater table.' ),
		array( 'sku' => 'HM-LIV-001', 'name' => 'Striped Cotton Throw', 'cat' => 'living', 'price' => 7900, 'sale' => 6900, 'stock' => 10, 'featured' => true, 'image' => 'cotton-throw.jpg', 'material' => '100% cotton, handloomed', 'care' => "Machine wash cold, gentle cycle\nDry in shade", 'short' => 'A handloomed throw in sage and cream stripes with tassels. 130 × 170 cm.', 'desc' => 'Light enough for warm evenings, thick enough for the hill country.' ),
		array( 'sku' => 'HM-LIV-002', 'name' => 'Terracotta Plant Pot', 'cat' => 'living', 'price' => 2400, 'sale' => 0, 'stock' => 35, 'featured' => false, 'image' => 'terracotta-pot.jpg', 'material' => 'Unglazed terracotta with drainage hole', 'care' => "Wipe clean\nUse a saucer indoors", 'short' => 'A classic 18 cm clay pot that lets roots breathe. Plant not included.', 'desc' => 'Made from local clay. The natural finish ages beautifully.' ),
		array( 'sku' => 'HM-LIV-003', 'name' => 'Brass Table Lamp', 'cat' => 'living', 'price' => 14500, 'sale' => 0, 'stock' => 6, 'featured' => false, 'image' => 'brass-table-lamp.jpg', 'material' => 'Brushed brass base, linen shade', 'care' => "Dust with a soft dry cloth\nUse an E27 LED bulb up to 9 W", 'short' => 'A warm brass lamp with a cream linen drum shade. 52 cm tall.', 'desc' => 'Gives a soft, warm light for a bedside or reading corner. Sri Lankan 3-pin plug.' ),
		array( 'sku' => 'HM-KIT-003', 'name' => 'Bamboo Cutting Boards (Set of 3)', 'cat' => 'kitchen', 'price' => 3600, 'sale' => 2990, 'stock' => 28, 'featured' => false, 'image' => 'bamboo-boards.jpg', 'material' => 'Bamboo', 'care' => "Hand wash only\nDry upright", 'short' => 'Three boards in small, medium and large, with easy-grip handles.', 'desc' => 'Bamboo is hard-wearing and gentle on knives. Use one board for vegetables and one for meat.' ),
		array( 'sku' => 'HM-LIV-004', 'name' => 'Scented Soy Candle – Cinnamon & Clove', 'cat' => 'living', 'price' => 1900, 'sale' => 0, 'stock' => 50, 'featured' => false, 'image' => 'soy-candle.jpg', 'material' => 'Soy wax, cotton wick, amber glass jar', 'care' => "Trim the wick to 5 mm before lighting\nNever leave a burning candle unattended", 'short' => 'A hand-poured soy candle with Ceylon cinnamon and clove. About 40 hours of burn time.', 'desc' => 'Poured in small batches in Colombo. The jar can be reused once the candle is finished.' ),
	);
}

/**
 * Number of steps: settings + product batches + finish.
 *
 * @return int
 */
function homemart_import_total_steps() {
	return 1 + (int) ceil( count( homemart_demo_products() ) / HOMEMART_IMPORT_BATCH ) + 1;
}

/**
 * Add an image from the plugin's assets/demo folder to the Media Library.
 *
 * @param string $file    File name in assets/demo.
 * @param int    $post_id Parent post (0 for none).
 * @param string $alt     Alt text.
 * @return int Attachment ID, or 0 when the file is missing or fails.
 */
function homemart_import_image( $file, $post_id, $alt ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// Reuse an image imported earlier.
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_key'    => '_homemart_demo_file', // phpcs:ignore WordPress.DB.SlowDBQuery -- one-off admin import.
			'meta_value'  => $file, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}

	$source = HOMEMART_STORE_DIR . 'assets/demo/' . $file;
	if ( ! is_readable( $source ) ) {
		return 0;
	}
	$tmp = wp_tempnam( $file );
	copy( $source, $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), $post_id );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_homemart_demo_file', $file );
	return (int) $id;
}

/**
 * Step 0: store settings, categories, shipping, payments and pages.
 */
function homemart_import_setup() {
	// Store in Colombo, selling and shipping to Sri Lanka only, prices in whole rupees.
	$options = array(
		'woocommerce_default_country'        => 'LK:CMB',
		'woocommerce_store_address'          => '1 Example Road',
		'woocommerce_store_city'             => 'Colombo',
		'woocommerce_store_postcode'         => '00300',
		'woocommerce_allowed_countries'      => 'specific',
		'woocommerce_specific_allowed_countries' => array( 'LK' ),
		'woocommerce_ship_to_countries'      => '',
		'woocommerce_currency'               => 'LKR',
		'woocommerce_currency_pos'           => 'left_space',
		'woocommerce_price_num_decimals'     => '0',
		'woocommerce_price_thousand_sep'     => ',',
		'woocommerce_price_decimal_sep'      => '.',
		'woocommerce_calc_taxes'             => 'no',
		'woocommerce_weight_unit'            => 'kg',
		'woocommerce_dimension_unit'         => 'cm',
		'woocommerce_enable_reviews'         => 'yes',
		'woocommerce_coming_soon'            => 'no',
		'homemart_free_delivery_min'         => '10000',
		'homemart_cod_max'                   => '50000',
	);
	foreach ( $options as $key => $value ) {
		update_option( $key, $value );
	}

	// Categories.
	foreach ( homemart_demo_categories() as $slug => list( $name, $description ) ) {
		if ( ! get_term_by( 'slug', $slug, 'product_cat' ) ) {
			wp_insert_term( $name, 'product_cat', array( 'slug' => $slug, 'description' => $description ) );
		}
	}

	// Shipping zones: Colombo & Gampaha cheaper, rest of the island; free over the threshold.
	$zones = array(
		array( 'Colombo & Gampaha', array( array( 'LK:CMB', 'state' ), array( 'LK:GMP', 'state' ) ), 350 ),
		array( 'Rest of Sri Lanka', array( array( 'LK', 'country' ) ), 550 ),
	);
	$existing = wp_list_pluck( WC_Shipping_Zones::get_zones(), 'zone_name' );
	foreach ( $zones as $order => list( $name, $locations, $cost ) ) {
		if ( in_array( $name, $existing, true ) ) {
			continue;
		}
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( $name );
		$zone->set_zone_order( $order );
		foreach ( $locations as list( $code, $type ) ) {
			$zone->add_location( $code, $type );
		}
		$zone->save();

		$flat = $zone->add_shipping_method( 'flat_rate' );
		update_option( "woocommerce_flat_rate_{$flat}_settings", array( 'title' => __( 'Standard delivery (2–4 days)', 'homemart-store' ), 'tax_status' => 'none', 'cost' => (string) $cost ) );
		$free = $zone->add_shipping_method( 'free_shipping' );
		update_option( "woocommerce_free_shipping_{$free}_settings", array( 'title' => __( 'Free delivery', 'homemart-store' ), 'requires' => 'min_amount', 'min_amount' => '10000', 'ignore_discounts' => 'no' ) );
	}

	// Payments: cash on delivery and bank transfer.
	update_option( 'woocommerce_cod_settings', array( 'enabled' => 'yes', 'title' => __( 'Cash on delivery', 'homemart-store' ), 'description' => __( 'Pay in cash when your order arrives.', 'homemart-store' ), 'instructions' => __( 'Please keep the exact amount ready.', 'homemart-store' ), 'enable_for_methods' => array(), 'enable_for_virtual' => 'no' ) );
	$bacs = get_option( 'woocommerce_bacs_settings', array() );
	update_option( 'woocommerce_bacs_settings', array_merge( (array) $bacs, array( 'enabled' => 'yes', 'title' => __( 'Bank transfer', 'homemart-store' ) ) ) );

	// Make sure WooCommerce's pages exist, then use the classic cart/checkout so theme and plugin hooks run.
	WC_Install::create_pages();
	foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $page => $shortcode ) {
		$page_id = wc_get_page_id( $page );
		if ( $page_id > 0 && false === strpos( (string) get_post_field( 'post_content', $page_id ), $shortcode ) ) {
			wp_update_post( array( 'ID' => $page_id, 'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->' ) );
		}
	}

	// Home page using Storefront's Homepage template.
	$home = get_page_by_path( 'home' );
	$home_id = $home ? $home->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => __( 'Home', 'homemart-store' ), 'post_name' => 'home', 'post_content' => '' ) );
	update_post_meta( $home_id, '_wp_page_template', 'template-homepage.php' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home_id );

	// Delivery & returns page (linked from the footer).
	if ( ! get_page_by_path( 'delivery-returns' ) ) {
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Delivery & returns', 'homemart-store' ),
				'post_name'    => 'delivery-returns',
				'post_content' => '<!-- wp:heading --><h2>Delivery</h2><!-- /wp:heading --><!-- wp:list --><ul><li>Colombo and Gampaha: Rs 350, 1–2 working days</li><li>All other districts: Rs 550, 2–4 working days</li><li>Free delivery on orders over Rs 10,000</li><li>Cash on delivery for orders up to Rs 50,000</li></ul><!-- /wp:list --><!-- wp:heading --><h2>Returns</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Changed your mind? Return unused items in their original packing within 7 days of delivery for a full refund. Message us on WhatsApp to arrange a pickup.</p><!-- /wp:paragraph -->',
			)
		);
	}

	// About page. The HomeMart theme lays the page out; the editor text is the opening paragraph.
	$about_intro = '<!-- wp:paragraph --><p>HomeMart is a Colombo home and kitchen store. We choose a small range of well-made pieces, from stoneware plates to handwoven baskets, test them in our own home, and deliver them to every district of Sri Lanka.</p><!-- /wp:paragraph -->';
	$about       = get_page_by_path( 'about' );
	if ( ! $about ) {
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'About us', 'homemart-store' ),
				'post_name'    => 'about',
				'post_content' => $about_intro,
			)
		);
	} elseif ( false !== strpos( $about->post_content, 'HomeMart is a small Colombo shop' ) ) {
		// Replace the 1.0 demo text, but never text the shop owner has edited.
		wp_update_post( array( 'ID' => $about->ID, 'post_content' => $about_intro ) );
	}
}

/**
 * Product step: create (or skip) one batch of products.
 *
 * @param int $batch Zero-based batch number.
 * @return int Products created.
 */
function homemart_import_products( $batch ) {
	$products = array_slice( homemart_demo_products(), $batch * HOMEMART_IMPORT_BATCH, HOMEMART_IMPORT_BATCH );
	$created  = 0;

	foreach ( $products as $data ) {
		if ( wc_get_product_id_by_sku( $data['sku'] ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $data['cat'], 'product_cat' );

		$product = new WC_Product_Simple();
		$product->set_name( $data['name'] );
		$product->set_sku( $data['sku'] );
		$product->set_status( 'publish' );
		$product->set_regular_price( (string) $data['price'] );
		if ( $data['sale'] ) {
			$product->set_sale_price( (string) $data['sale'] );
		}
		$product->set_manage_stock( true );
		$product->set_stock_quantity( $data['stock'] );
		$product->set_featured( $data['featured'] );
		$product->set_short_description( $data['short'] );
		$product->set_description( $data['desc'] );
		if ( $term ) {
			$product->set_category_ids( array( $term->term_id ) );
		}
		$product->update_meta_data( '_homemart_material', $data['material'] );
		$product->update_meta_data( '_homemart_care', $data['care'] );
		$id = $product->save();

		$image = homemart_import_image( $data['image'], $id, $data['name'] );
		if ( $image ) {
			$product->set_image_id( $image );
			$product->save();
		}
		++$created;
	}
	return $created;
}

/**
 * Last step: category images, hero image and menu.
 */
function homemart_import_finish() {
	// Category thumbnail = the first product image in that category.
	foreach ( array_keys( homemart_demo_categories() ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term || get_term_meta( $term->term_id, 'thumbnail_id', true ) ) {
			continue;
		}
		foreach ( homemart_demo_products() as $data ) {
			if ( $data['cat'] === $slug ) {
				$product_id = wc_get_product_id_by_sku( $data['sku'] );
				$image      = $product_id ? get_post_thumbnail_id( $product_id ) : 0;
				if ( $image ) {
					update_term_meta( $term->term_id, 'thumbnail_id', $image );
				}
				break;
			}
		}
	}

	// Hero image for the HomeMart theme.
	$hero = homemart_import_image( 'hero.jpg', 0, __( 'Kitchen shelves with ceramic plates, mugs, glass jars and a rattan basket', 'homemart-store' ) );
	if ( $hero ) {
		set_theme_mod( 'homemart_hero_image', $hero );
	}

	// Primary menu.
	$menu_name = 'HomeMart main menu';
	$menu      = wp_get_nav_menu_object( $menu_name );
	if ( ! $menu ) {
		$menu_id = wp_create_nav_menu( $menu_name );
		wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => __( 'Shop all', 'homemart-store' ), 'menu-item-object' => 'page', 'menu-item-object-id' => wc_get_page_id( 'shop' ), 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		foreach ( array_keys( homemart_demo_categories() ) as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $term->name, 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $term->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' ) );
			}
		}
		$about = get_page_by_path( 'about' );
		if ( $about ) {
			wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => __( 'About', 'homemart-store' ), 'menu-item-object' => 'page', 'menu-item-object-id' => $about->ID, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}
		$locations            = get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary'] = $menu_id;
		$locations['handheld'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	update_option( 'blogname', 'HomeMart' );
	update_option( 'blogdescription', __( 'Home & kitchen, delivered island-wide', 'homemart-store' ) );
	flush_rewrite_rules();
}

/**
 * Run one step.
 *
 * @param int $step Step number.
 */
function homemart_import_step( $step ) {
	$last = homemart_import_total_steps() - 1;
	if ( 0 === $step ) {
		homemart_import_setup();
	} elseif ( $step < $last ) {
		homemart_import_products( $step - 1 );
	} else {
		homemart_import_finish();
	}
}

/**
 * Run every step in one go (used by WP-CLI and tests).
 */
function homemart_import_all() {
	for ( $step = 0; $step < homemart_import_total_steps(); $step++ ) {
		homemart_import_step( $step );
	}
}

/**
 * Admin page.
 */
add_action(
	'admin_menu',
	static function () {
		add_management_page( __( 'HomeMart setup', 'homemart-store' ), __( 'HomeMart setup', 'homemart-store' ), 'manage_woocommerce', 'homemart-setup', 'homemart_setup_page' );
	}
);

/**
 * Render the setup page.
 */
function homemart_setup_page() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$done    = isset( $_GET['done'] );
	$missing = array();
	foreach ( homemart_demo_products() as $data ) {
		if ( ! is_readable( HOMEMART_STORE_DIR . 'assets/demo/' . $data['image'] ) ) {
			$missing[] = $data['image'];
		}
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'HomeMart setup', 'homemart-store' ); ?></h1>
		<?php if ( $done ) : ?>
			<div class="notice notice-success"><p>
				<?php esc_html_e( 'Done! Your store is set up.', 'homemart-store' ); ?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View the store', 'homemart-store' ); ?></a>
			</p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Sets the store to Sri Lanka and rupees, adds 4 categories and 12 products with photos, delivery zones (Colombo & Gampaha Rs 350, rest of the island Rs 550, free over Rs 10,000), cash on delivery and bank transfer, a home page and the main menu.', 'homemart-store' ); ?></p>
		<p><?php esc_html_e( 'It runs in a few short steps so it works on shared hosting. Running it again skips anything that already exists.', 'homemart-store' ); ?></p>
		<?php if ( $missing ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %d: count */ __( '%d product photos are missing from the plugin\'s assets/demo folder; those products will be added without a photo.', 'homemart-store' ), count( $missing ) ) ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="homemart_import">
			<input type="hidden" name="step" value="0">
			<?php wp_nonce_field( 'homemart_import' ); ?>
			<?php submit_button( __( 'Set up the store', 'homemart-store' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Step handler: run the step, then redirect to the next one (GET with a fresh nonce) until done.
 */
function homemart_handle_import() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'homemart-store' ), 403 );
	}
	check_admin_referer( 'homemart_import' );

	$step = isset( $_REQUEST['step'] ) ? absint( $_REQUEST['step'] ) : 0;
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 60 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- image processing.
	}
	homemart_import_step( $step );

	$next = $step + 1;
	if ( $next >= homemart_import_total_steps() ) {
		wp_safe_redirect( admin_url( 'tools.php?page=homemart-setup&done=1' ) );
		exit;
	}
	// add_query_arg() keeps raw "&" separators; wp_nonce_url() would encode them as "&amp;" for HTML,
	// which breaks a Location header.
	$url = add_query_arg(
		array(
			'action'   => 'homemart_import',
			'step'     => $next,
			'_wpnonce' => wp_create_nonce( 'homemart_import' ),
		),
		admin_url( 'admin-post.php' )
	);
	wp_safe_redirect( $url );
	exit;
}
add_action( 'admin_post_homemart_import', 'homemart_handle_import' );
