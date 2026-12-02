<?php
/**
 * Autocomprobación de Mi cuenta (T054, P-057, P-058): teléfono partido, errores de dirección con el catálogo y
 * propiedad de los pedidos. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/account.php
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

$islabeya_p = islabeya_account_phone_parts( '+5351234567' );
$islabeya_chk( 'teléfono CU', 'CU' === $islabeya_p['country'] && '51234567' === $islabeya_p['national'] );
$islabeya_p = islabeya_account_phone_parts( '+13055550100' );
$islabeya_chk( 'teléfono +1 es US', 'US' === $islabeya_p['country'] && '3055550100' === $islabeya_p['national'] );

$islabeya_ok = array(
	'shipping_state'     => 'La Habana',
	'shipping_city'      => 'Plaza de la Revolución',
	'shipping_address_1' => 'Calle 1',
	'shipping_address_2' => '',
);
$islabeya_chk( 'dirección válida', array() === islabeya_account_address_errors( $islabeya_ok ) );
$islabeya_chk( 'sin provincia', isset( islabeya_account_address_errors( array_merge( $islabeya_ok, array( 'shipping_state' => '' ) ) )['shipping_state'] ) );
$islabeya_chk( 'municipio inventado', isset( islabeya_account_address_errors( array_merge( $islabeya_ok, array( 'shipping_city' => 'Atlantis' ) ) )['shipping_city'] ) );
$islabeya_chk( 'provincia inventada', isset( islabeya_account_address_errors( array_merge( $islabeya_ok, array( 'shipping_state' => 'Atlantis' ) ) )['shipping_state'] ) );
$islabeya_chk( 'más de 200', isset( islabeya_account_address_errors( array_merge( $islabeya_ok, array( 'shipping_address_1' => str_repeat( 'a', 201 ) ) ) )['shipping_address_1'] ) );

$islabeya_order = wc_create_order( array( 'customer_id' => 987654 ) );
$islabeya_order->save();
$islabeya_chk( 'propio', islabeya_account_can_view_order( $islabeya_order, 987654 ) );
$islabeya_chk( 'ajeno', ! islabeya_account_can_view_order( $islabeya_order, 987655 ) );
$islabeya_chk( 'sin sesión', ! islabeya_account_can_view_order( $islabeya_order, 0 ) );
$islabeya_chk( 'false', ! islabeya_account_can_view_order( false, 987654 ) );
$islabeya_guest = wc_create_order();
$islabeya_guest->save();
$islabeya_chk( 'pedido de invitado (cliente 0) no es de nadie', ! islabeya_account_can_view_order( $islabeya_guest, 0 ) && ! islabeya_account_can_view_order( $islabeya_guest, 987654 ) );
$islabeya_order->delete( true );
$islabeya_guest->delete( true );

if ( $islabeya_fail ) {
	WP_CLI::error( "T054 falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'T054: ' . $islabeya_n . ' comprobaciones de Mi cuenta correctas.' );
