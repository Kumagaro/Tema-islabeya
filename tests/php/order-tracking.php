<?php
/**
 * Autocomprobación del seguimiento de pedido (RF-227, P-085 a P-087): limitador, normalización del correo, IP sin
 * claro en la base de datos y resultado sin datos personales. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/order-tracking.php
 * Crea un pedido temporal y lo borra al acabar.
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

$islabeya_ip  = '203.0.113.77';
$islabeya_key = islabeya_track_key( $islabeya_ip );
delete_transient( $islabeya_key );

// Pedido temporal con datos personales conocidos.
$islabeya_order = wc_create_order();
$islabeya_order->set_billing_first_name( 'Zulema' );
$islabeya_order->set_billing_last_name( 'Quintanar' );
$islabeya_order->set_billing_email( 'Zulema.Quintanar@Example.com' );
$islabeya_order->set_billing_phone( '+5351234567' );
$islabeya_order->set_billing_address_1( 'Calle Secreta 123 entre A y B' );
$islabeya_order->set_shipping_first_name( 'Zulema' );
$islabeya_order->set_shipping_address_1( 'Avenida Oculta 999' );
$islabeya_order->set_shipping_state( 'La Habana' );
$islabeya_order->set_shipping_city( 'Plaza de la Revolución' );
$islabeya_order->set_status( 'processing' );
$islabeya_order->save();
$islabeya_num = (string) $islabeya_order->get_id();

// Normalización y comparación.
$islabeya_chk( 'normaliza', 'a@b.com' === islabeya_track_normalize_email( '  A@B.Com ' ) );
$islabeya_chk( 'acierto con otra capitalización', null !== islabeya_track_find_order( '#' . $islabeya_num, ' zulema.quintanar@EXAMPLE.com ' ) );
$islabeya_chk( 'correo erróneo', null === islabeya_track_find_order( $islabeya_num, 'otro@example.com' ) );
$islabeya_chk( 'pedido inexistente', null === islabeya_track_find_order( '99999999', 'zulema.quintanar@example.com' ) );
$islabeya_chk( 'número no numérico', null === islabeya_track_find_order( 'abc', 'zulema.quintanar@example.com' ) );
$islabeya_chk( 'correo vacío no coincide', null === islabeya_track_find_order( '99999999', '' ) );

// Limitador: un acierto no consume, 5 fallos bloquean, el 6.º falla aunque sea correcto.
$islabeya_chk( 'acierto 1', 'ok' === islabeya_track_resolve( $islabeya_num, 'zulema.quintanar@example.com', $islabeya_key )['state'] );
$islabeya_chk( 'el acierto no consume', 0 === (int) get_transient( $islabeya_key ) );
for ( $islabeya_i = 1; $islabeya_i <= 5; $islabeya_i++ ) {
	$islabeya_chk( "fallo $islabeya_i", 'error' === islabeya_track_resolve( $islabeya_num, 'mal@example.com', $islabeya_key )['state'] );
}
$islabeya_chk( 'campos vacíos no cuentan', 'limit' === islabeya_track_resolve( '', '', $islabeya_key )['state'] );
$islabeya_chk( '6.º intento correcto bloqueado', 'limit' === islabeya_track_resolve( $islabeya_num, 'zulema.quintanar@example.com', $islabeya_key )['state'] );
$islabeya_chk( 'bloqueado no suma', 5 === (int) get_transient( $islabeya_key ) );
$islabeya_chk( 'otra IP no está bloqueada', ! islabeya_track_is_blocked( islabeya_track_key( '203.0.113.78' ) ) );

// Caducidad: el transient se guarda con 15 minutos.
$islabeya_timeout = (int) get_option( '_transient_timeout_' . $islabeya_key );
$islabeya_chk( 'caduca a los 15 minutos', ! $islabeya_timeout || ( $islabeya_timeout - time() <= 900 && $islabeya_timeout - time() > 880 ) );
delete_transient( $islabeya_key );
$islabeya_chk( 'tras caducar vuelve a consultar', 'ok' === islabeya_track_resolve( $islabeya_num, 'zulema.quintanar@example.com', $islabeya_key )['state'] );

// La IP no aparece en claro (ni en las opciones ni en la clave).
islabeya_track_add_fail( $islabeya_key );
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- comprobación de la tabla de opciones.
$islabeya_hits = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND (option_name LIKE %s OR option_value LIKE %s)", '%islabeya_track_%', '%' . $wpdb->esc_like( $islabeya_ip ) . '%', '%' . $wpdb->esc_like( $islabeya_ip ) . '%' ) );
$islabeya_chk( 'la IP no está en claro', 0 === $islabeya_hits && false === strpos( $islabeya_key, $islabeya_ip ) );
$islabeya_chk( 'la clave es una huella', 1 === preg_match( '/^islabeya_track_[0-9a-f]{64}$/', $islabeya_key ) );
delete_transient( $islabeya_key );

// El resultado no lleva datos personales y sí los permitidos.
ob_start();
wc_get_template( 'order/tracking.php', array( 'order' => $islabeya_order ) );
$islabeya_html = ob_get_clean();
foreach ( array( 'Zulema', 'Quintanar', 'example.com', '5123', 'Secreta', 'Oculta', '999', '123 entre' ) as $islabeya_secret ) {
	$islabeya_chk( "sin $islabeya_secret", false === stripos( $islabeya_html, $islabeya_secret ) );
}
$islabeya_chk( 'muestra el número', false !== strpos( $islabeya_html, '#' . $islabeya_num ) );
$islabeya_chk( 'muestra el estado', false !== strpos( $islabeya_html, 'En preparación' ) );
$islabeya_chk( 'muestra provincia y municipio', false !== strpos( $islabeya_html, 'Plaza de la Revolución, La Habana' ) );
$islabeya_chk( 'sin h1 en la tarjeta', false === strpos( $islabeya_html, '<h1' ) );

$islabeya_order->delete( true );

if ( $islabeya_fail ) {
	WP_CLI::error( 'Fallan: ' . implode( ', ', $islabeya_fail ) );
}
WP_CLI::success( "order-tracking: $islabeya_n comprobaciones correctas." );
