<?php
/**
 * Customizer options: Appearance → Customize → HomeMart.
 *
 * @package HomeMart
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defaults.
 *
 * @return array<string,string>
 */
function homemart_defaults() {
	return array(
		'announcement'  => __( 'Free delivery island-wide on orders over Rs 10,000 · Cash on delivery available', 'homemart' ),
		'hero_eyebrow'  => __( 'New season · Home & kitchen', 'homemart' ),
		'hero_title'    => __( 'Everyday pieces for a calmer home.', 'homemart' ),
		'hero_text'     => __( 'Stoneware, teak, linen and glass, chosen to last and delivered to your door anywhere in Sri Lanka.', 'homemart' ),
		'hero_button'   => __( 'Shop the collection', 'homemart' ),
		'footer_note'   => __( 'Colombo, Sri Lanka', 'homemart' ),
		'footer_about'  => __( 'Everyday home and kitchen pieces, chosen to last and delivered to every district of Sri Lanka.', 'homemart' ),
		'contact_email' => '',
		'opening_hours' => __( 'Mon–Sat, 9am–6pm', 'homemart' ),
		'social_facebook'  => '',
		'social_instagram' => '',
		'social_tiktok'    => '',
	);
}

/**
 * Read an option with its default.
 *
 * @param string $key Option key.
 * @return string
 */
function homemart_option( $key ) {
	$defaults = homemart_defaults();
	return (string) get_theme_mod( 'homemart_' . $key, $defaults[ $key ] ?? '' );
}

/**
 * Register settings.
 *
 * @param WP_Customize_Manager $wp_customize Customizer.
 */
function homemart_customize_register( $wp_customize ) {
	$wp_customize->add_section( 'homemart', array( 'title' => __( 'HomeMart', 'homemart' ), 'priority' => 25 ) );

	$fields = array(
		'announcement' => array( __( 'Announcement bar (empty = hidden)', 'homemart' ), 'text' ),
		'hero_eyebrow' => array( __( 'Hero small heading', 'homemart' ), 'text' ),
		'hero_title'   => array( __( 'Hero heading', 'homemart' ), 'text' ),
		'hero_text'    => array( __( 'Hero text', 'homemart' ), 'textarea' ),
		'hero_button'  => array( __( 'Hero button label', 'homemart' ), 'text' ),
		'footer_note'  => array( __( 'Footer note', 'homemart' ), 'text' ),
		'footer_about' => array( __( 'Footer: about the shop', 'homemart' ), 'textarea' ),
		'contact_email' => array( __( 'Footer: contact email', 'homemart' ), 'email' ),
		'opening_hours' => array( __( 'Footer: opening hours', 'homemart' ), 'text' ),
		'social_facebook'  => array( __( 'Facebook page URL', 'homemart' ), 'url' ),
		'social_instagram' => array( __( 'Instagram URL', 'homemart' ), 'url' ),
		'social_tiktok'    => array( __( 'TikTok URL', 'homemart' ), 'url' ),
	);
	$defaults = homemart_defaults();
	foreach ( $fields as $key => list( $label, $type ) ) {
		$wp_customize->add_setting(
			'homemart_' . $key,
			array(
				'default'           => $defaults[ $key ],
				'sanitize_callback' => array(
					'textarea' => 'sanitize_textarea_field',
					'email'    => 'sanitize_email',
					'url'      => 'esc_url_raw',
				)[ $type ] ?? 'sanitize_text_field',
			)
		);
		$wp_customize->add_control( 'homemart_' . $key, array( 'label' => $label, 'section' => 'homemart', 'type' => $type ) );
	}

	$wp_customize->add_setting( 'homemart_hero_image', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'homemart_hero_image',
			array( 'label' => __( 'Hero image', 'homemart' ), 'section' => 'homemart', 'mime_type' => 'image' )
		)
	);
}
add_action( 'customize_register', 'homemart_customize_register' );
