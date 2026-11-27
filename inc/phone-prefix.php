<?php
/**
 * Selector de prefijo telefónico propio (DV-16, RF-002 de la spec 001): sustituye a intl-tel-input.
 *
 * - Países: primero los 8 de la REF, en su orden; después el resto, por nombre (de WooCommerce).
 * - País inicial: el de la cabecera de la CDN (`CF-IPCountry`, filtrable con `islabeya_visitor_country`);
 *   si no se sabe, Cuba. Sin servicios de terceros ni idioma del navegador (RF-002). Las páginas con el
 *   selector no se cachean (RA-16), así que leer la cabecera aquí es seguro.
 * - El servidor compone el número en E.164 a partir del país y del número nacional (D6, RF-041.CA3).
 *
 * @see DV-16, D6, T053
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// Los 8 de la REF, en su orden (PREF de app.html).
const ISLABEYA_PHONE_FIRST = array( 'US', 'ES', 'CO', 'CU', 'MX', 'PA', 'PE', 'UY' );

/**
 * Países con prefijo: [ código => [ name, dial ] ], los de la REF primero.
 *
 * @return array<string,array{name:string,dial:string}>
 */
function islabeya_phone_countries() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$names = function_exists( 'WC' ) ? WC()->countries->get_countries() : array();
	$rest  = array();
	foreach ( $names as $code => $name ) {
		$dial = WC()->countries->get_country_calling_code( $code );
		$dial = is_array( $dial ) ? (string) reset( $dial ) : (string) $dial;
		if ( preg_match( '/^\+[1-9][0-9]{0,3}$/', $dial ) ) {
			$rest[ $code ] = array(
				'name' => html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ),
				'dial' => $dial,
			);
		}
	}
	$list = array();
	foreach ( ISLABEYA_PHONE_FIRST as $code ) {
		if ( isset( $rest[ $code ] ) ) {
			$list[ $code ] = $rest[ $code ];
			unset( $rest[ $code ] );
		}
	}
	uasort(
		$rest,
		static function ( $a, $b ) {
			return strcoll( remove_accents( $a['name'] ), remove_accents( $b['name'] ) );
		}
	);
	$list += $rest;
	return $list;
}

/**
 * País del visitante según la CDN; Cuba si no se sabe (RF-002.CA2).
 *
 * @return string Código ISO de 2 letras.
 */
function islabeya_visitor_country() {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- se valida contra la lista.
	$header  = isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) ) : '';
	$country = (string) apply_filters( 'islabeya_visitor_country', $header );
	return isset( islabeya_phone_countries()[ $country ] ) ? $country : 'CU';
}

/**
 * Número en E.164 a partir del país y del número nacional; '' si no es válido (D6).
 *
 * @param string $country  Código ISO del país elegido.
 * @param string $national Número tal como lo escribió el cliente.
 * @return string
 */
function islabeya_phone_e164( $country, $national ) {
	$countries = islabeya_phone_countries();
	if ( ! isset( $countries[ $country ] ) ) {
		return '';
	}
	$digits = ltrim( preg_replace( '/\D+/', '', (string) $national ), '0' );
	$dial   = ltrim( $countries[ $country ]['dial'], '+' );
	// Si el cliente escribió también el prefijo, no se duplica. Solo se quita si sobran al menos las cifras de un
	// móvil del país (un número mexicano de 10 cifras que empiece por 52 no lleva el prefijo repetido).
	// shortcut: fuera de los 8 de la REF se exige prefijo + 7 cifras; afinar con longitudes por país si hace falta.
	$mobile_len = array(
		'US' => 10,
		'ES' => 9,
		'CO' => 10,
		'CU' => 8,
		'MX' => 10,
		'PA' => 8,
		'PE' => 9,
		'UY' => 8,
	);
	if ( 0 === strpos( $digits, $dial ) && strlen( $digits ) >= strlen( $dial ) + ( $mobile_len[ $country ] ?? 7 ) ) {
		$digits = substr( $digits, strlen( $dial ) );
	}
	$e164 = '+' . $dial . $digits;
	return preg_match( '/^\+[1-9][0-9]{1,14}$/', $e164 ) && strlen( $digits ) >= 6 ? $e164 : '';
}

/**
 * URL de la bandera de un país (solo los 8 de la REF tienen; el resto, ninguna).
 *
 * @param string $country Código ISO.
 * @return string
 */
function islabeya_phone_flag( $country ) {
	return in_array( $country, ISLABEYA_PHONE_FIRST, true ) ? get_template_directory_uri() . '/assets/img/flags/' . strtolower( $country ) . '.svg' : '';
}

/**
 * JS del selector (lo encola quien pinta el campo).
 */
function islabeya_enqueue_phone_prefix() {
	wp_enqueue_script(
		'islabeya-phone-prefix',
		get_template_directory_uri() . '/assets/js/phone-prefix.js',
		array(),
		islabeya_asset_version( 'assets/js/phone-prefix.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_enqueue_style(
		'islabeya-phone-prefix',
		get_template_directory_uri() . '/assets/css/phone-prefix.css',
		array( 'islabeya-tokens' ),
		islabeya_asset_version( 'assets/css/phone-prefix.css' )
	);
	ob_start();
	islabeya_icon( 'chevron-down' );
	$chevron = ob_get_clean();
	ob_start();
	islabeya_icon( 'check' );
	$check = ob_get_clean();
	wp_localize_script(
		'islabeya-phone-prefix',
		'islabeyaPhone',
		array(
			'label'   => __( 'Prefijo del país', 'temaislabeya' ),
			'chevron' => $chevron,
			'check'   => $check,
		)
	);
}
