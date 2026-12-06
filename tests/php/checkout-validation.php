<?php
/**
 * Autocomprobación de la validación del servidor del checkout (T045a). Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/checkout-validation.php
 * Crea un producto temporal y lo borra al acabar.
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
// Códigos de error de islabeya_checkout_validar() para unos datos.
$islabeya_codes = static function ( $data ) {
	$errors = new WP_Error();
	islabeya_checkout_validar( $data, $errors );
	return $errors->get_error_codes();
};

$islabeya_pid = 0;
try {
	$islabeya_munis = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'parent'     => 0,
			'number'     => 1,
		)
	);
	$islabeya_muni  = $islabeya_munis ? get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'parent'     => $islabeya_munis[0]->term_id,
			'number'     => 1,
		)
	) : array();
	if ( ! $islabeya_muni ) {
		WP_CLI::error( 'Falta alguna provincia con municipio.' );
	}
	$islabeya_prov = $islabeya_munis[0]->name;
	$islabeya_city = $islabeya_muni[0]->name;

	$islabeya_p = new WC_Product_Simple();
	$islabeya_p->set_name( 'Prueba validación checkout' );
	$islabeya_p->set_status( 'publish' );
	$islabeya_p->set_regular_price( '10' );
	$islabeya_pid = $islabeya_p->save();
	add_filter( 'woocommerce_is_purchasable', '__return_true', 99 );
	wc_load_cart();
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $islabeya_pid );

	$islabeya_ok = array(
		'billing_phone'          => '+34612345678',
		'shipping_phone'         => '+5351234567',
		'shipping_state'         => $islabeya_prov,
		'shipping_city'          => $islabeya_city,
		'shipping_identity_card' => '12345678901',
		'billing_identity_card'  => '12345678901',
	);

	// Modo full (envío a domicilio).
	update_post_meta( $islabeya_pid, '_shipping_type', 'gratuito' );
	$_POST = array( 'shipping_state_select' => $islabeya_prov );
	$islabeya_chk( 'full: modo', islabeya_carrito_necesita_envio_domicilio() );
	$islabeya_chk( 'full: datos válidos', array() === $islabeya_codes( $islabeya_ok ) );
	$islabeya_chk( 'full: carnet de 10 cifras', array( 'islabeya_identity_card' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'shipping_identity_card' => '1234567890' ) ) ) );
	$islabeya_chk( 'full: carnet con letras', array( 'islabeya_identity_card' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'shipping_identity_card' => '1234567890a' ) ) ) );
	$islabeya_chk( 'full: envío no +53', array( 'islabeya_shipping_phone' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'shipping_phone' => '+34612345678' ) ) ) );
	$islabeya_chk( 'full: facturación sin +', array( 'islabeya_billing_phone' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'billing_phone' => '612345678' ) ) ) );
	$islabeya_chk( 'full: provincia fuera del catálogo', array( 'islabeya_shipping_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'shipping_state' => 'Ciudad de La Habana X' ) ) ) );
	$islabeya_chk( 'full: municipio fuera del catálogo', array( 'islabeya_shipping_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'shipping_city' => 'Municipio inventado' ) ) ) );

	// Facturación: el municipio ha de ser de la provincia solo con país Cuba; con otro país el municipio es texto libre.
	$islabeya_cu = array(
		'billing_country' => 'CU',
		'billing_state'   => $islabeya_prov,
		'billing_city'    => $islabeya_city,
	);
	$islabeya_chk( 'facturación CU: municipio de su provincia', array() === $islabeya_codes( array_merge( $islabeya_ok, $islabeya_cu ) ) );
	$islabeya_chk( 'facturación CU: municipio fuera del catálogo', array( 'islabeya_billing_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, $islabeya_cu, array( 'billing_city' => 'Municipio inventado' ) ) ) );
	$islabeya_chk( 'facturación ES: ciudad libre', array() === $islabeya_codes( array_merge( $islabeya_ok, array( 'billing_country' => 'ES', 'billing_state' => 'M', 'billing_city' => 'Madrid' ) ) ) );

	// Normalización: E.164 y CP sin valores inventados.
	$_POST['billing_phone_country'] = 'ES';
	$islabeya_norm                  = islabeya_checkout_normalizar_datos(
		array_merge(
			$islabeya_ok,
			array(
				'billing_phone'  => '612 345 678',
				'shipping_phone' => '5 123 4567',
			)
		)
	);
	$islabeya_chk( 'E.164 de facturación ES', '+34612345678' === $islabeya_norm['billing_phone'] );
	$islabeya_chk( 'E.164 de envío CU', '+5351234567' === $islabeya_norm['shipping_phone'] );
	$islabeya_chk( 'CP nunca 00000', '00000' !== $islabeya_norm['shipping_postcode'] );
	$islabeya_norm = islabeya_checkout_normalizar_datos( array_merge( $islabeya_ok, array( 'shipping_state' => 'Inventada' ) ) );
	$islabeya_chk( 'CP vacío sin municipio', '' === $islabeya_norm['shipping_postcode'] );
	update_term_meta( $islabeya_muni[0]->term_id, 'postcode', '12345' );
	$islabeya_chk( 'CP del municipio', '12345' === islabeya_checkout_normalizar_datos( $islabeya_ok )['shipping_postcode'] );
	delete_term_meta( $islabeya_muni[0]->term_id, 'postcode' );

	// Modo none (recogida): el carnet va en facturación, el envío no se valida.
	update_post_meta( $islabeya_pid, '_shipping_type', 'recogida' );
	$islabeya_none = array(
		'billing_phone'         => '+34612345678',
		'billing_identity_card' => '12345678901',
	);
	$islabeya_chk( 'none: modo', ! islabeya_carrito_necesita_envio_domicilio() );
	$islabeya_chk( 'none: datos válidos', array() === $islabeya_codes( $islabeya_none ) );
	$islabeya_chk( 'none: carnet inválido', array( 'islabeya_identity_card' ) === $islabeya_codes( array_merge( $islabeya_none, array( 'billing_identity_card' => '123' ) ) ) );

	// Ningún pedido se rechaza por provincia: el validador de provincias ya no existe.
	$islabeya_chk( 'sin regla multiprovincia', ! function_exists( 'islabeya_validar_gratis_provincia_checkout' ) );
	$islabeya_chk( 'sin endpoint de CP', ! has_action( 'wp_ajax_obtener_cp_municipio' ) );

	// Carnet del pedido: envío primero, si no el de facturación.
	$islabeya_o = new WC_Order();
	$islabeya_o->update_meta_data( '_billing_identity_card', '11111111111' );
	$islabeya_chk( 'carnet de facturación', '11111111111' === islabeya_order_carnet( $islabeya_o ) );
	$islabeya_o->update_meta_data( '_shipping_identity_card', '22222222222' );
	$islabeya_chk( 'carnet de envío primero', '22222222222' === islabeya_order_carnet( $islabeya_o ) );
} finally {
	$_POST = array();
	remove_filter( 'woocommerce_is_purchasable', '__return_true', 99 );
	if ( WC()->cart ) {
		WC()->cart->empty_cart();
	}
	if ( $islabeya_pid ) {
		wp_delete_post( $islabeya_pid, true );
	}
}

if ( $islabeya_fail ) {
	WP_CLI::error( "Fallan:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( "$islabeya_n comprobaciones de la validación del checkout correctas." );
