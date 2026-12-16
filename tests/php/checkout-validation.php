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
// Los ids del árbol son todos de términos raíz.
function islabeya_ids_are_roots( $ids ) {
	foreach ( $ids as $id ) {
		if ( get_term( $id, 'provincia' )->parent ) {
			return false;
		}
	}
	return true;
}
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
	$_POST = array( 'shipping_state' => $islabeya_prov );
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

	// Ubicación (inc/checkout-geo.php): municipio ∈ provincia solo en Cuba y resolución por árbol, no por nombre.
	$islabeya_tree  = islabeya_checkout_arbol();
	$islabeya_ids   = array_keys( $islabeya_tree );
	$islabeya_other = '';
	foreach ( $islabeya_tree as $islabeya_id => $islabeya_node ) {
		if ( $islabeya_node['name'] !== $islabeya_prov && $islabeya_node['cities'] ) {
			$islabeya_other = reset( $islabeya_node['cities'] );
			break;
		}
	}
	$islabeya_chk( 'geo: 15 provincias en el árbol', 15 === count( $islabeya_ids ) );
	$islabeya_chk( 'geo: municipio de otra provincia (entrega)', array( 'islabeya_shipping_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'shipping_city' => $islabeya_other ) ) ) );
	$islabeya_chk( 'geo: municipio de otra provincia (facturación CU)', array( 'islabeya_billing_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, $islabeya_cu, array( 'billing_city' => $islabeya_other ) ) ) );
	$islabeya_chk( 'geo: provincia CU inventada en facturación', array( 'islabeya_billing_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, $islabeya_cu, array( 'billing_state' => 'Inventada' ) ) ) );
	$islabeya_chk( 'geo: CU con un código de estado de otro país', array( 'islabeya_billing_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, $islabeya_cu, array( 'billing_state' => 'M' ) ) ) );
	$islabeya_chk( 'geo: ES con provincia de Cuba', array( 'islabeya_billing_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'billing_country' => 'ES', 'billing_state' => $islabeya_prov, 'billing_city' => 'Madrid' ) ) ) );
	$islabeya_chk( 'geo: ES con estado de WooCommerce', array() === $islabeya_codes( array_merge( $islabeya_ok, array( 'billing_country' => 'ES', 'billing_state' => 'M', 'billing_city' => $islabeya_city ) ) ) );
	$islabeya_chk( 'geo: US con estado de WooCommerce', array() === $islabeya_codes( array_merge( $islabeya_ok, array( 'billing_country' => 'US', 'billing_state' => 'FL', 'billing_city' => 'Miami' ) ) ) );
	$islabeya_chk( 'geo: país sin estados no valida la provincia', array() === $islabeya_codes( array_merge( $islabeya_ok, array( 'billing_country' => 'AD', 'billing_state' => '', 'billing_city' => 'Andorra la Vella' ) ) ) );
	$islabeya_chk( 'geo: provincia por id (raíz), no por nombre', $islabeya_tree[ $islabeya_ids[0] ]['name'] === islabeya_checkout_provincia_term( strtoupper( $islabeya_tree[ $islabeya_ids[0] ]['name'] ) )->name && islabeya_ids_are_roots( $islabeya_ids ) );
	// Un municipio que se llama como una provincia (Holguín, Camagüey…) no se toma por la provincia.
	$islabeya_same = 0;
	foreach ( $islabeya_tree as $islabeya_id => $islabeya_node ) {
		foreach ( $islabeya_node['cities'] as $islabeya_cid => $islabeya_cname ) {
			foreach ( $islabeya_tree as $islabeya_rid => $islabeya_rnode ) {
				if ( $islabeya_rnode['name'] === $islabeya_cname ) {
					++$islabeya_same;
					$islabeya_chk( 'geo: «' . $islabeya_cname . '» es la provincia y no el municipio', islabeya_checkout_provincia_term( $islabeya_cname )->term_id === $islabeya_rid && ! islabeya_checkout_provincia_term( $islabeya_cname )->parent );
					$islabeya_chk( 'geo: «' . $islabeya_cname . '» del municipio de ' . $islabeya_node['name'], islabeya_checkout_municipio_term( $islabeya_node['name'], $islabeya_cname )->term_id === $islabeya_cid );
				}
			}
		}
	}
	$islabeya_chk( 'geo: hay municipios con nombre de provincia (caso real)', $islabeya_same > 0 );
	$islabeya_chk( 'geo: sin provincia no hay municipio', null === islabeya_checkout_municipio_term( '', $islabeya_city ) );
	$islabeya_chk( 'geo: el municipio no es provincia', null === islabeya_checkout_provincia_term( $islabeya_city ) || in_array( islabeya_checkout_provincia_term( $islabeya_city )->term_id, $islabeya_ids, true ) );
	// Caché de WooCommerce fría (sin las provincias de Cuba en `get_states`) y caliente: el checkout no depende de ella.
	foreach ( array( 'fría' => false, 'caliente' => true ) as $islabeya_label => $islabeya_warm ) {
		if ( $islabeya_warm ) {
			add_filter( 'woocommerce_states', 'islabeya_checkout_estados_cuba', 1000 );
		} else {
			remove_filter( 'woocommerce_states', 'islabeya_checkout_estados_cuba', 1000 );
		}
		$islabeya_wc  = new WC_Countries();
		$islabeya_states = $islabeya_wc->get_states( 'CU' );
		$islabeya_chk( "geo caché $islabeya_label: estado de la caché simulado", $islabeya_warm ? ! empty( $islabeya_states ) : empty( $islabeya_states ) );
		$islabeya_html = islabeya_checkout_geo_control( 'billing_state', array( 'id' => 'billing_state', 'required' => true ), '' )['html'];
		$islabeya_chk( "geo caché $islabeya_label: 15 provincias pintadas", 16 === substr_count( $islabeya_html, '<option' ) );
		$islabeya_cities = islabeya_checkout_geo_control( 'shipping_city', array( 'id' => 'shipping_city', 'required' => true ), '' )['html'];
		$islabeya_chk( "geo caché $islabeya_label: municipios por provincia", substr_count( $islabeya_cities, '<optgroup' ) >= 14 && false !== strpos( $islabeya_cities, 'data-isla-parent="shipping_state"' ) );
		$islabeya_chk( "geo caché $islabeya_label: datos válidos", array() === $islabeya_codes( $islabeya_ok ) );
		$islabeya_chk( "geo caché $islabeya_label: provincia inventada", array( 'islabeya_shipping_geo' ) === $islabeya_codes( array_merge( $islabeya_ok, array( 'shipping_state' => 'Inventada' ) ) ) );
	}
	add_filter( 'woocommerce_states', 'islabeya_checkout_estados_cuba', 1000 );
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

	// Modo recogida: el carnet y el teléfono son los de quien recoge (envío), la provincia es obligatoria, no hay municipio.
	update_post_meta( $islabeya_pid, '_shipping_type', 'recogida' );
	$islabeya_rec = array_merge(
		$islabeya_ok,
		array(
			'shipping_city'         => '',
			'shipping_address_1'    => '',
			'shipping_house_number' => '',
		)
	);
	$islabeya_chk( 'recogida: no es domicilio', ! islabeya_carrito_necesita_envio_domicilio() && 'recogida' === islabeya_checkout_modo() );
	// Con recogida el pedido exige la casilla «Entiendo que debo recoger estos productos en la tienda».
	$_POST = array( 'shipping_state' => $islabeya_prov );
	$islabeya_chk( 'recogida: sin la casilla de recogida se rechaza', array( 'islabeya_ack_recogida' ) === $islabeya_codes( $islabeya_rec ) );
	$_POST = array(
		'shipping_state'        => $islabeya_prov,
		'islabeya_ack_recogida' => '1',
	);
	$islabeya_chk( 'recogida: datos válidos sin municipio ni dirección', array() === $islabeya_codes( $islabeya_rec ) );
	$islabeya_chk( 'recogida: carnet inválido', array( 'islabeya_identity_card' ) === $islabeya_codes( array_merge( $islabeya_rec, array( 'shipping_identity_card' => '123' ) ) ) );
	$islabeya_chk( 'recogida: carnet vacío', array( 'islabeya_identity_card' ) === $islabeya_codes( array_merge( $islabeya_rec, array( 'shipping_identity_card' => '' ) ) ) );
	$islabeya_chk( 'recogida: el carnet de facturación ya no vale', array( 'islabeya_identity_card' ) === $islabeya_codes( array_merge( $islabeya_rec, array( 'shipping_identity_card' => '' ) ) ) && array() === $islabeya_codes( array_merge( $islabeya_rec, array( 'billing_identity_card' => '' ) ) ) );
	$islabeya_chk( 'recogida: teléfono de quien recoge obligatorio (+53)', array( 'islabeya_shipping_phone' ) === $islabeya_codes( array_merge( $islabeya_rec, array( 'shipping_phone' => '' ) ) ) );
	$islabeya_chk( 'recogida: provincia obligatoria', array( 'islabeya_shipping_geo' ) === $islabeya_codes( array_merge( $islabeya_rec, array( 'shipping_state' => '' ) ) ) );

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
