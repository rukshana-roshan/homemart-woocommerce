<?php
/**
 * Sri Lanka's 25 districts as WooCommerce "states", so customers pick a district at checkout
 * and shipping zones can charge by district (e.g. Colombo & Gampaha vs the rest of the island).
 *
 * @package HomeMartStore
 */

defined( 'ABSPATH' ) || exit;

/**
 * District codes → names.
 *
 * @return array<string,string>
 */
function homemart_lk_districts() {
	return array(
		'AMP' => __( 'Ampara', 'homemart-store' ),
		'ANU' => __( 'Anuradhapura', 'homemart-store' ),
		'BAD' => __( 'Badulla', 'homemart-store' ),
		'BAT' => __( 'Batticaloa', 'homemart-store' ),
		'CMB' => __( 'Colombo', 'homemart-store' ),
		'GAL' => __( 'Galle', 'homemart-store' ),
		'GMP' => __( 'Gampaha', 'homemart-store' ),
		'HAM' => __( 'Hambantota', 'homemart-store' ),
		'JAF' => __( 'Jaffna', 'homemart-store' ),
		'KAL' => __( 'Kalutara', 'homemart-store' ),
		'KAN' => __( 'Kandy', 'homemart-store' ),
		'KEG' => __( 'Kegalle', 'homemart-store' ),
		'KIL' => __( 'Kilinochchi', 'homemart-store' ),
		'KUR' => __( 'Kurunegala', 'homemart-store' ),
		'MAN' => __( 'Mannar', 'homemart-store' ),
		'MTL' => __( 'Matale', 'homemart-store' ),
		'MTR' => __( 'Matara', 'homemart-store' ),
		'MON' => __( 'Monaragala', 'homemart-store' ),
		'MUL' => __( 'Mullaitivu', 'homemart-store' ),
		'NUW' => __( 'Nuwara Eliya', 'homemart-store' ),
		'POL' => __( 'Polonnaruwa', 'homemart-store' ),
		'PUT' => __( 'Puttalam', 'homemart-store' ),
		'RAT' => __( 'Ratnapura', 'homemart-store' ),
		'TRI' => __( 'Trincomalee', 'homemart-store' ),
		'VAV' => __( 'Vavuniya', 'homemart-store' ),
	);
}

add_filter(
	'woocommerce_states',
	static function ( $states ) {
		$states['LK'] = homemart_lk_districts();
		return $states;
	}
);

/**
 * Show prices as "Rs 4,800" (how Sri Lankan shoppers write it) instead of the Sinhala symbol.
 */
add_filter(
	'woocommerce_currency_symbol',
	static function ( $symbol, $currency ) {
		return 'LKR' === $currency ? 'Rs' : $symbol;
	},
	10,
	2
);

/**
 * Label the field "District" and make it required for Sri Lankan addresses.
 */
add_filter(
	'woocommerce_get_country_locale',
	static function ( $locale ) {
		$locale['LK']['state'] = array(
			'label'    => __( 'District', 'homemart-store' ),
			'required' => true,
			'hidden'   => false,
		);
		// Many customers don't know their postal code, and couriers deliver by district and city.
		$locale['LK']['postcode'] = array(
			'required' => false,
		);
		return $locale;
	}
);
