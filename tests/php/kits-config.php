<?php
/**
 * Autocomprobación de la configuración de piezas solares (T0): conversión USD a EUR y enlace de WhatsApp.
 * wp --path=<sitio> eval-file tests/php/kits-config.php
 *
 * @package IslaBeya
 */

$islabeya_fail = array();
$islabeya_n    = 0;
$islabeya_chk  = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
	++$islabeya_n;
	if ( ! $ok ) {
		$islabeya_fail[] = $name;
	}
};
$islabeya_old  = array(
	'fx'    => get_option( 'islabeya_kits_fx', null ),
	'wa'    => get_option( 'islabeya_kits_wa', null ),
	'round' => get_option( 'islabeya_kits_round', null ),
	'mod'   => get_theme_mod( 'islabeya_footer_whatsapp', null ),
);

update_option( 'islabeya_kits_fx', 1.15 );
update_option( 'islabeya_kits_round', 0 );
foreach (
	array(
		580 => 504.35,
		840 => 730.43,
		410 => 356.52,
	) as $islabeya_usd => $islabeya_eur
) {
	$islabeya_chk( "$islabeya_usd USD", islabeya_kits_usd_to_eur( (float) $islabeya_usd ) === $islabeya_eur );
}
update_option( 'islabeya_kits_round', 1 );
$islabeya_chk( 'euro entero', islabeya_kits_usd_to_eur( 580.0 ) === 504.0 );
update_option( 'islabeya_kits_round', 0 );

foreach ( array( 0.0, -1.0 ) as $islabeya_bad ) {
	try {
		islabeya_kits_usd_to_eur( 100.0, $islabeya_bad );
		$islabeya_chk( "factor $islabeya_bad", false );
	} catch ( InvalidArgumentException $e ) {
		$islabeya_chk( "factor $islabeya_bad", true );
	}
}
foreach ( array( 0, '0', '', 'abc', -2, null ) as $islabeya_bad ) {
	update_option( 'islabeya_kits_fx', $islabeya_bad );
	$islabeya_chk( 'opción inválida ' . wp_json_encode( $islabeya_bad ), 1.15 === islabeya_kits_fx() && 504.35 === islabeya_kits_usd_to_eur( 580.0 ) );
}
$islabeya_chk( 'coma decimal', 1.2 === islabeya_kits_sanitize_fx( '1,2' ) );

// WhatsApp: propio, el del pie y ninguno.
update_option( 'islabeya_kits_wa', '+34 600 111 222' );
$islabeya_chk( 'número propio', 'https://wa.me/34600111222?text=Hola' === islabeya_kits_wa_url( 'Hola' ) );
update_option( 'islabeya_kits_wa', '' );
set_theme_mod( 'islabeya_footer_whatsapp', '34602483604' );
$islabeya_chk( 'número del pie', 0 === strpos( islabeya_kits_wa_url( 'x' ), 'https://wa.me/34602483604?text=' ) );
set_theme_mod( 'islabeya_footer_whatsapp', 'sin número' );
$islabeya_chk( 'sin número', '' === islabeya_kits_wa_url( 'x' ) );
set_theme_mod( 'islabeya_footer_whatsapp', '34602483604' );
$islabeya_chk( 'codificación', 'https://wa.me/34602483604?text=Hola%20ni%C3%B1o%0AL%C3%ADnea%202%20%26%20m%C3%A1s' === islabeya_kits_wa_url( "Hola niño\r\nLínea 2 & más" ) );

foreach ( array( 'fx', 'wa', 'round' ) as $islabeya_k ) {
	null === $islabeya_old[ $islabeya_k ] ? delete_option( 'islabeya_kits_' . $islabeya_k ) : update_option( 'islabeya_kits_' . $islabeya_k, $islabeya_old[ $islabeya_k ] );
}
null === $islabeya_old['mod'] ? remove_theme_mod( 'islabeya_footer_whatsapp' ) : set_theme_mod( 'islabeya_footer_whatsapp', $islabeya_old['mod'] );

if ( $islabeya_fail ) {
	WP_CLI::error( "T0 kits falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'T0 kits: ' . $islabeya_n . ' comprobaciones correctas.' );
