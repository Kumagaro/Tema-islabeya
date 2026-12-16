<?php
/**
 * Autocomprobación de la validación por paso del checkout (T045a). Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/checkout-step.php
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
// Campos con error de un paso (WooCommerce + propios), ordenados.
$islabeya_fields = static function ( $data, $step ) {
	// WC_Checkout guarda los campos en caché; en una petición real el modo no cambia.
	( new ReflectionProperty( WC_Checkout::class, 'fields' ) )->setValue( WC()->checkout(), null );
	$e = array_merge( islabeya_checkout_errores_wc( $data, $step ), islabeya_checkout_errores( $data, $step ) );
	$f = array_unique( wp_list_pluck( $e, 'field' ) ); // El obligatorio de WooCommerce y el propio del mismo campo cuentan una vez (como el endpoint).
	$f = array_values( $f );
	sort( $f );
	return $f;
};

$islabeya_pid = 0;
try {
	$islabeya_root = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'parent'     => 0,
		)
	);
	$islabeya_prov = '';
	$islabeya_city = '';
	foreach ( $islabeya_root as $islabeya_r ) {
		$islabeya_m = get_terms(
			array(
				'taxonomy'   => 'provincia',
				'hide_empty' => false,
				'parent'     => $islabeya_r->term_id,
				'number'     => 1,
			)
		);
		if ( $islabeya_m ) {
			$islabeya_prov = $islabeya_r->name;
			$islabeya_city = $islabeya_m[0]->name;
			break;
		}
	}
	if ( ! $islabeya_city ) {
		WP_CLI::error( 'Falta alguna provincia con municipio.' );
	}

	$islabeya_p = new WC_Product_Simple();
	$islabeya_p->set_name( 'Prueba paso checkout' );
	$islabeya_p->set_status( 'publish' );
	$islabeya_p->set_regular_price( '10' );
	$islabeya_pid = $islabeya_p->save();
	add_filter( 'woocommerce_is_purchasable', '__return_true', 99 );
	wc_load_cart();
	WC()->cart->empty_cart();
	WC()->cart->add_to_cart( $islabeya_pid );

	$islabeya_ok   = array(
		'billing_first_name'     => 'Ana',
		'billing_last_name'      => 'Pérez',
		'billing_email'          => 'ana@example.com',
		'billing_phone'          => '+34612345678',
		'billing_country'        => 'ES',
		'billing_state'          => 'M',
		'billing_city'           => 'Madrid',
		'billing_address_1'      => 'Calle 1',
		'billing_identity_card'  => '12345678901',
		'shipping_first_name'    => 'Luis',
		'shipping_last_name'     => 'Gómez',
		'shipping_country'       => 'CU',
		'shipping_state'         => $islabeya_prov,
		'shipping_city'          => $islabeya_city,
		'shipping_address_1'     => 'Calle 2',
		'shipping_house_number'  => '5',
		'shipping_phone'         => '+5351234567',
		'shipping_identity_card' => '12345678901',
	);
	$islabeya_with = static function ( $changes ) use ( $islabeya_ok ) {
		return array_merge( $islabeya_ok, $changes );
	};

	// Modo full.
	update_post_meta( $islabeya_pid, '_shipping_type', 'gratuito' );
	$_POST = array( 'shipping_state' => $islabeya_prov );
	$islabeya_chk( 'full: modo', 'full' === islabeya_checkout_modo() );
	$islabeya_chk( 'full: paso 1 válido', array() === $islabeya_fields( $islabeya_ok, 1 ) );
	$islabeya_chk( 'full: paso 2 válido', array() === $islabeya_fields( $islabeya_ok, 2 ) );
	$islabeya_chk( 'paso 1: correo mal formado', array( 'billing_email' ) === $islabeya_fields( $islabeya_with( array( 'billing_email' => 'ana@' ) ), 1 ) );
	$islabeya_chk( 'paso 1: teléfono sin prefijo', array( 'billing_phone' ) === $islabeya_fields( $islabeya_with( array( 'billing_phone' => '612345678' ) ), 1 ) );
	$islabeya_chk( 'paso 1: nombre vacío', array( 'billing_first_name' ) === $islabeya_fields( $islabeya_with( array( 'billing_first_name' => ' ' ) ), 1 ) );
	$islabeya_chk(
		'paso 1 no valida el envío',
		array() === $islabeya_fields(
			$islabeya_with(
				array(
					'shipping_phone' => '1',
					'shipping_city'  => '',
				)
			),
			1
		)
	);
	$islabeya_chk(
		'paso 2 no valida facturación',
		array() === $islabeya_fields(
			$islabeya_with(
				array(
					'billing_email' => 'x',
					'billing_phone' => '1',
				)
			),
			2
		)
	);
	$islabeya_chk(
		'paso 2: carnet y casa',
		array( 'shipping_house_number', 'shipping_identity_card' ) === $islabeya_fields(
			$islabeya_with(
				array(
					'shipping_house_number'  => '',
					'shipping_identity_card' => '1',
				)
			),
			2
		)
	);
	$islabeya_chk(
		'paso 2: destinatario vacío',
		array( 'shipping_first_name', 'shipping_last_name' ) === $islabeya_fields(
			$islabeya_with(
				array(
					'shipping_first_name' => '',
					'shipping_last_name'  => '',
				)
			),
			2
		)
	);
	$islabeya_chk( 'paso 2: geo inválida', in_array( 'shipping_city', $islabeya_fields( $islabeya_with( array( 'shipping_city' => 'Inventado' ) ), 2 ), true ) );

	// Mismo validador en el envío final y en los pasos (errores propios).
	$islabeya_bad = $islabeya_with(
		array(
			'billing_phone'          => '6',
			'shipping_phone'         => '7',
			'shipping_identity_card' => '8',
			'shipping_city'          => 'X',
		)
	);
	$islabeya_err = new WP_Error();
	islabeya_checkout_validar( $islabeya_bad, $islabeya_err );
	$islabeya_a = $islabeya_err->get_error_codes();
	$islabeya_b = wp_list_pluck( array_merge( islabeya_checkout_errores( $islabeya_bad, 1 ), islabeya_checkout_errores( $islabeya_bad, 2 ) ), 'code' );
	sort( $islabeya_a );
	sort( $islabeya_b );
	$islabeya_chk( 'final == paso 1 + paso 2', $islabeya_a === $islabeya_b && 4 === count( $islabeya_a ) );

	// Modo recogida (nada a domicilio): el paso 2 se muestra siempre, con provincia y datos de quien recoge obligatorios.
	update_post_meta( $islabeya_pid, '_shipping_type', 'recogida' );
	$_POST = array( 'shipping_state' => $islabeya_prov );
	$islabeya_chk( 'recogida: modo', 'recogida' === islabeya_checkout_modo() );
	$islabeya_chk( 'recogida: paso 1 válido y sin carnet', array() === $islabeya_fields( $islabeya_with( array( 'billing_identity_card' => '' ) ), 1 ) );
	$islabeya_chk( 'recogida: paso 2 válido', array() === $islabeya_fields( $islabeya_ok, 2 ) );
	$islabeya_chk( 'recogida: carnet de quien recoge obligatorio en el paso 2', array( 'shipping_identity_card' ) === $islabeya_fields( $islabeya_with( array( 'shipping_identity_card' => '' ) ), 2 ) );
	$islabeya_chk( 'recogida: carnet inválido', array( 'shipping_identity_card' ) === $islabeya_fields( $islabeya_with( array( 'shipping_identity_card' => '123' ) ), 2 ) );
	$islabeya_chk(
		'recogida: nombre, apellidos y teléfono obligatorios',
		array( 'shipping_first_name', 'shipping_last_name', 'shipping_phone' ) === $islabeya_fields(
			$islabeya_with(
				array(
					'shipping_first_name' => '',
					'shipping_last_name'  => '',
					'shipping_phone'      => '',
				)
			),
			2
		)
	);
	$islabeya_chk( 'recogida: provincia obligatoria', in_array( 'shipping_state', $islabeya_fields( $islabeya_with( array( 'shipping_state' => '' ) ), 2 ), true ) );
	$islabeya_chk(
		'recogida: no se pide municipio, dirección ni nº de casa',
		array() === $islabeya_fields(
			$islabeya_with(
				array(
					'shipping_city'         => '',
					'shipping_address_1'    => '',
					'shipping_house_number' => '',
				)
			),
			2
		)
	);

	// Modo recogida por R5: producto asignado a una provincia y envío a otra (la tienda sin provincia: no se restringe).
	$islabeya_reduced = count( $islabeya_root ) > 1;
	if ( $islabeya_reduced ) {
		update_post_meta( $islabeya_pid, '_shipping_type', 'gratis-provincia' );
		wp_set_object_terms( $islabeya_pid, array( $islabeya_root[0]->term_id ), 'provincia' );
		$_POST = array( 'shipping_state' => $islabeya_root[1]->name );
		$islabeya_chk( 'R5: modo recogida', 'recogida' === islabeya_checkout_modo() );
		$islabeya_chk( 'R5: carnet del destinatario en paso 2', array( 'shipping_identity_card' ) === $islabeya_fields( $islabeya_with( array( 'shipping_identity_card' => '' ) ), 2 ) );
		$islabeya_chk( 'R5: paso 1 no pide carnet', array() === $islabeya_fields( $islabeya_with( array( 'billing_identity_card' => '' ) ), 1 ) );
		$islabeya_chk(
			'R5: solo falta el teléfono, no el municipio',
			array( 'shipping_phone' ) === $islabeya_fields(
				$islabeya_with(
					array(
						'shipping_city'  => '',
						'shipping_phone' => '',
					)
				),
				2
			)
		);
	} else {
		WP_CLI::warning( 'Hace falta más de una provincia para probar el modo recogida por R5.' );
	}

	// Nonce propio y acciones.
	$islabeya_chk( 'nonce válido', (bool) wp_verify_nonce( wp_create_nonce( 'islabeya_checkout_step' ), 'islabeya_checkout_step' ) );
	$islabeya_chk( 'nonce inválido', ! wp_verify_nonce( 'malo', 'islabeya_checkout_step' ) );
	$islabeya_chk( 'acciones registradas', has_action( 'wp_ajax_islabeya_checkout_validate_step' ) && has_action( 'wp_ajax_nopriv_islabeya_checkout_validate_step' ) );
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
WP_CLI::success( "$islabeya_n comprobaciones de la validación por paso correctas." );
