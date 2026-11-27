<?php
/**
 * Validación y normalización del checkout en el servidor (T045a: RF-041, RF-044.CA5, AU-17, AU-19, AU-20).
 *
 * @package IslaBeya
 */

/**
 * Municipio (término hijo de `provincia`) cuyo padre es la provincia `$state` y se llama `$city`; null si no existe.
 *
 * @param string $state Nombre de la provincia (término raíz).
 * @param string $city  Nombre del municipio.
 * @return WP_Term|null
 */
function islabeya_checkout_municipio_term( $state, $city ) {
	$root = $state ? get_term_by( 'name', $state, 'provincia' ) : false;
	if ( ! $root || $root->parent || ! $city ) {
		return null;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'parent'     => $root->term_id,
			'name'       => $city,
			'hide_empty' => false,
			'number'     => 1,
		)
	);
	return $terms && ! is_wp_error( $terms ) ? $terms[0] : null;
}

/**
 * Código postal de un municipio: meta `postcode` o, si no, 5 cifras en su descripción; '' si no tiene.
 *
 * @param WP_Term|null $term Municipio.
 * @return string
 */
function islabeya_checkout_cp_municipio( $term ) {
	if ( ! $term ) {
		return '';
	}
	$cp = (string) get_term_meta( $term->term_id, 'postcode', true );
	if ( '' === $cp && preg_match( '/\b(\d{5})\b/', $term->description, $m ) ) {
		$cp = $m[1];
	}
	return $cp;
}

// El CP lo pone el servidor (RF-041.CA4): el cliente no lo escribe, no puede ser obligatorio.
add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		foreach ( array( 'billing_postcode', 'shipping_postcode' ) as $key ) {
			$section = 0 === strpos( $key, 'billing' ) ? 'billing' : 'shipping';
			if ( isset( $fields[ $section ][ $key ] ) ) {
				$fields[ $section ][ $key ]['required'] = false;
			}
		}
		return $fields;
	},
	9999
);

/**
 * Teléfonos en E.164 y CP del municipio, antes de que WooCommerce valide.
 *
 * @param array $data Datos enviados.
 * @return array
 */
function islabeya_checkout_normalizar_datos( $data ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce ya verificó el nonce.
	$country = isset( $_POST['billing_phone_country'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['billing_phone_country'] ) ) ) : islabeya_visitor_country();
	$pairs   = array(
		'billing_phone'  => $country,
		'shipping_phone' => 'CU',
	);
	foreach ( $pairs as $key => $iso ) {
		// Si no es válido se deja tal cual y la validación lo rechaza.
		$e164 = empty( $data[ $key ] ) ? '' : islabeya_phone_e164( $iso, $data[ $key ] );
		if ( $e164 ) {
			$data[ $key ] = $e164;
		}
	}

	$term                      = islabeya_checkout_municipio_term( $data['shipping_state'] ?? '', $data['shipping_city'] ?? '' );
	$data['shipping_postcode'] = islabeya_checkout_cp_municipio( $term );
	if ( ! $data['shipping_postcode'] && islabeya_carrito_necesita_envio_domicilio() ) {
		wc_get_logger()->warning( 'Pedido sin código postal: el municipio no tiene CP en el catálogo.', array( 'source' => 'islabeya-checkout' ) );
	}
	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'islabeya_checkout_normalizar_datos', 30 );

/**
 * Carnet, teléfonos y provincia/municipio del catálogo.
 *
 * @param array    $data   Datos enviados.
 * @param WP_Error $errors Errores.
 */
function islabeya_checkout_validar( $data, $errors ) {
	$full = islabeya_carrito_necesita_envio_domicilio();

	$card = $full ? 'shipping_identity_card' : 'billing_identity_card';
	if ( ! preg_match( '/^[0-9]{11}$/', (string) ( $data[ $card ] ?? '' ) ) ) {
		$errors->add( 'islabeya_identity_card', __( 'El carnet de identidad debe tener 11 dígitos.', 'temaislabeya' ), array( 'id' => $card ) );
	}

	$phones = array( 'billing_phone' => '/^\+[1-9][0-9]{1,14}$/' );
	if ( $full ) {
		$phones['shipping_phone'] = '/^\+53[0-9]{8}$/';
	}
	foreach ( $phones as $key => $regex ) {
		if ( ! preg_match( $regex, (string) ( $data[ $key ] ?? '' ) ) ) {
			$errors->add( 'islabeya_' . $key, __( 'Escribe un teléfono válido con su prefijo.', 'temaislabeya' ), array( 'id' => $key ) );
		}
	}

	if ( $full && ! islabeya_checkout_municipio_term( $data['shipping_state'] ?? '', $data['shipping_city'] ?? '' ) ) {
		$errors->add( 'islabeya_shipping_geo', __( 'Elige una provincia y un municipio de la lista.', 'temaislabeya' ), array( 'id' => 'shipping_state_select' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'islabeya_checkout_validar', 20, 2 );

/**
 * Carnet del pedido: el de envío si existe y, si no, el de facturación.
 *
 * @param WC_Order $order Pedido.
 * @return string
 */
function islabeya_order_carnet( $order ) {
	$card = (string) $order->get_meta( '_shipping_identity_card' );
	return '' !== $card ? $card : (string) $order->get_meta( '_billing_identity_card' );
}
