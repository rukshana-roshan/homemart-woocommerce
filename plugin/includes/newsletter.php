<?php
/**
 * Newsletter sign-up without a third-party service.
 *
 * [homemart_newsletter] prints the form. Sign-ups are posted to admin-post.php (works for
 * visitors who are not logged in), checked with a nonce, a honeypot field, a consent box and a
 * per-visitor rate limit, then stored as private "Subscriber" posts that the shop manager sees
 * under WooCommerce → Subscribers and can export as CSV.
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Private post type for subscribers.
 */
add_action(
	'init',
	static function () {
		register_post_type(
			'hm_subscriber',
			array(
				'labels'          => array(
					'name'          => __( 'Subscribers', 'homemart-store' ),
					'singular_name' => __( 'Subscriber', 'homemart-store' ),
					'not_found'     => __( 'No subscribers yet.', 'homemart-store' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'woocommerce',
				'supports'        => array( 'title' ),
				'capability_type' => 'shop_order',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}
);

/**
 * The form.
 *
 * @return string
 */
function homemart_newsletter_form() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$status   = isset( $_GET['newsletter'] ) ? sanitize_key( $_GET['newsletter'] ) : '';
	$messages = array(
		'ok'      => array( 'success', __( 'Thank you! You are on the list.', 'homemart-store' ) ),
		'exists'  => array( 'success', __( 'You are already subscribed. Thank you!', 'homemart-store' ) ),
		'invalid' => array( 'error', __( 'Please enter a valid email address and tick the box.', 'homemart-store' ) ),
		'limited' => array( 'error', __( 'Too many tries. Please wait a few minutes.', 'homemart-store' ) ),
	);

	ob_start();
	?>
	<form class="hm-newsletter-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="homemart_subscribe">
		<?php wp_nonce_field( 'homemart_subscribe', 'hm_nonce' ); ?>
		<div class="hm-newsletter-form__row">
			<label class="screen-reader-text" for="hm-newsletter-email"><?php esc_html_e( 'Email address', 'homemart-store' ); ?></label>
			<input id="hm-newsletter-email" type="email" name="email" required autocomplete="email" placeholder="<?php esc_attr_e( 'Your email address', 'homemart-store' ); ?>">
			<button type="submit"><?php esc_html_e( 'Subscribe', 'homemart-store' ); ?></button>
		</div>
		<p class="hm-newsletter-form__hp" aria-hidden="true">
			<label><?php esc_html_e( 'Leave empty', 'homemart-store' ); ?> <input type="text" name="hm_company" tabindex="-1" autocomplete="off"></label>
		</p>
		<label class="hm-newsletter-form__consent">
			<input type="checkbox" name="consent" value="1" required>
			<?php esc_html_e( 'Send me new arrivals and offers. I can unsubscribe at any time.', 'homemart-store' ); ?>
		</label>
		<?php if ( isset( $messages[ $status ] ) ) : ?>
			<p class="hm-newsletter-form__msg is-<?php echo esc_attr( $messages[ $status ][0] ); ?>" role="status"><?php echo esc_html( $messages[ $status ][1] ); ?></p>
		<?php endif; ?>
	</form>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'homemart_newsletter', 'homemart_newsletter_form' );

/**
 * Handle a sign-up (logged-in and logged-out visitors).
 */
function homemart_handle_subscribe() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( 'newsletter', $back );
	$go   = static function ( $status ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'newsletter', $status, $back ) . '#newsletter' );
		exit;
	};

	if ( ! isset( $_POST['hm_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['hm_nonce'] ) ), 'homemart_subscribe' ) ) {
		$go( 'invalid' );
	}
	// Bots fill every field; people never see this one.
	if ( ! empty( $_POST['hm_company'] ) ) {
		$go( 'ok' );
	}

	// 5 tries per 10 minutes per visitor (IP is hashed, never stored).
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key = 'hm_nl_' . md5( $ip . wp_salt( 'nonce' ) );
	$hit = (int) get_transient( $key );
	if ( $hit >= 5 ) {
		$go( 'limited' );
	}
	set_transient( $key, $hit + 1, 10 * MINUTE_IN_SECONDS );

	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) || empty( $_POST['consent'] ) ) {
		$go( 'invalid' );
	}
	$email = strtolower( $email );

	$exists = get_posts(
		array(
			'post_type'   => 'hm_subscriber',
			'post_status' => 'private',
			'title'       => $email,
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $exists ) {
		$go( 'exists' );
	}

	$id = wp_insert_post(
		array(
			'post_type'   => 'hm_subscriber',
			'post_status' => 'private',
			'post_title'  => $email,
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_hm_consent', current_time( 'mysql' ) );
	}
	$go( 'ok' );
}
add_action( 'admin_post_homemart_subscribe', 'homemart_handle_subscribe' );
add_action( 'admin_post_nopriv_homemart_subscribe', 'homemart_handle_subscribe' );

/**
 * Subscriber list: show the consent date, and an "Export CSV" button.
 */
add_filter(
	'manage_hm_subscriber_posts_columns',
	static function () {
		return array(
			'cb'         => '<input type="checkbox">',
			'title'      => __( 'Email', 'homemart-store' ),
			'hm_consent' => __( 'Subscribed on', 'homemart-store' ),
		);
	}
);
add_action(
	'manage_hm_subscriber_posts_custom_column',
	static function ( $column, $post_id ) {
		if ( 'hm_consent' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, '_hm_consent', true ) );
		}
	},
	10,
	2
);
add_action(
	'manage_posts_extra_tablenav',
	static function ( $which ) {
		if ( 'top' !== $which || 'hm_subscriber' !== get_current_screen()->post_type ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=homemart_export_subscribers' ), 'homemart_export' );
		echo '<div class="alignleft actions"><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'homemart-store' ) . '</a></div>';
	}
);
add_action(
	'admin_post_homemart_export_subscribers',
	static function () {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'homemart-store' ), 403 );
		}
		check_admin_referer( 'homemart_export' );
		$ids = get_posts( array( 'post_type' => 'hm_subscriber', 'post_status' => 'private', 'numberposts' => -1, 'fields' => 'ids' ) );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=homemart-subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'email', 'subscribed_on' ) );
		foreach ( $ids as $id ) {
			// Prefix values that a spreadsheet would treat as a formula.
			$email = get_the_title( $id );
			$email = preg_match( '/^[=+\-@]/', $email ) ? "'" . $email : $email;
			fputcsv( $out, array( $email, get_post_meta( $id, '_hm_consent', true ) ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
);
