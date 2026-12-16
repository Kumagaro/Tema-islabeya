<?php
/**
 * Validación y normalización del checkout en el servidor (T045a: RF-041, RF-044.CA5, AU-17, AU-19, AU-20).
 *
 * @package IslaBeya
 */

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

// La provincia/estado de facturación solo es obligatoria si el país elegido tiene lista de estados (Cuba: la del tema, sin depender de la caché de WooCommerce; otros: la de WooCommerce): si no, el campo no aplica.
add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		$country = isset( $_POST['billing_country'] ) ? wc_clean( wp_unslash( $_POST['billing_country'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wc_clean sanea; WooCommerce verifica el nonce del envío.
		if ( is_string( $country ) && '' !== $country && isset( $fields['billing']['billing_state'] ) && ! ( 'CU' === $country ? islabeya_checkout_provincias() : WC()->countries->get_states( $country ) ) ) {
			$fields['billing']['billing_state']['required'] = false;
		}
		return $fields;
	},
	10000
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
 * Modo del paso «Entrega» para el carrito y lo enviado: `recogida`, `cabecera` o `full`
 * (ver islabeya_checkout_estado()).
 *
 * @return string
 */
function islabeya_checkout_modo() {
	return islabeya_checkout_estado()['mode'];
}

/**
 * Mensaje de un campo obligatorio vacío: específico para país, provincia y municipio; genérico para el resto.
 * Lo usan el servidor (por paso) y checkout-pasos.js (al salir del campo), con los mismos textos.
 *
 * @param string $key       Nombre del campo (billing_state…).
 * @param string $label     Etiqueta del campo.
 * @param bool   $select    Si es un desplegable.
 * @param bool   $text_city Si la ciudad es de texto (facturación fuera de Cuba).
 * @return string
 */
function islabeya_checkout_mensaje_obligatorio( $key, $label, $select = false, $text_city = false ) {
	$part = preg_replace( '/^(billing|shipping)_/', '', $key );
	if ( 'city' === $part && $text_city ) {
		return __( 'Escribe la ciudad', 'temaislabeya' );
	}
	$specific = array(
		'country' => __( 'Selecciona el país', 'temaislabeya' ),
		'state'   => __( 'Selecciona la provincia', 'temaislabeya' ),
		'city'    => __( 'Selecciona el municipio', 'temaislabeya' ),
	);
	if ( isset( $specific[ $part ] ) ) {
		return $specific[ $part ];
	}
	/* translators: %s: nombre del campo. */
	return sprintf( $select ? __( 'Elige una opción en «%s».', 'temaislabeya' ) : __( 'Completa el campo «%s».', 'temaislabeya' ), $label );
}

/**
 * Errores propios (carnet, teléfonos, provincia/municipio del catálogo) de un paso; 0 = todos.
 * Fuente única: la usan el envío final y el endpoint por paso.
 *
 * @param array $data Datos normalizados.
 * @param int   $step 1, 2 o 0 para todos.
 * @return array[] Lista de { field, code, message }.
 */
function islabeya_checkout_errores( $data, $step = 0 ) {
	$estado = islabeya_checkout_estado();
	$full   = 'full' === $estado['mode'];
	$errors = array();
	$add    = static function ( $at, $code, $field, $message ) use ( &$errors, $step ) {
		if ( ! $step || $step === $at ) {
			$errors[] = array(
				'field'   => $field,
				'code'    => $code,
				'message' => $message,
			);
		}
	};

	// Quien recibe o recoge (siempre): carnet y teléfono cubano obligatorios en todos los pedidos.
	if ( ! preg_match( '/^[0-9]{11}$/', (string) ( $data['shipping_identity_card'] ?? '' ) ) ) {
		$add( 2, 'islabeya_identity_card', 'shipping_identity_card', __( 'El carnet de identidad debe tener 11 dígitos.', 'temaislabeya' ) );
	}

	if ( ! preg_match( '/^\+[1-9][0-9]{1,14}$/', (string) ( $data['billing_phone'] ?? '' ) ) ) {
		$add( 1, 'islabeya_billing_phone', 'billing_phone', __( 'Escribe un teléfono válido con su prefijo.', 'temaislabeya' ) );
	}
	if ( ! preg_match( '/^\+53[0-9]{8}$/', (string) ( $data['shipping_phone'] ?? '' ) ) ) {
		$add( 2, 'islabeya_shipping_phone', 'shipping_phone', __( 'Escribe un teléfono válido con su prefijo.', 'temaislabeya' ) );
	}

	// Facturación: Cuba, provincia de la taxonomía y municipio hijo de ella; otro país con estados en WooCommerce,
	// provincia de esa lista. Sin lista de estados el campo no aplica y la ciudad es texto libre.
	$country = (string) ( $data['billing_country'] ?? '' );
	$state   = (string) ( $data['billing_state'] ?? '' );
	if ( 'CU' === $country ) {
		if ( '' !== $state && ! islabeya_checkout_provincia_term( $state ) ) {
			$add( 1, 'islabeya_billing_geo', 'billing_state', __( 'Elige una provincia de la lista.', 'temaislabeya' ) );
		} elseif ( '' !== $state && ! empty( $data['billing_city'] ) && ! islabeya_checkout_municipio_term( $state, $data['billing_city'] ) ) {
			$add( 1, 'islabeya_billing_geo', 'billing_city', __( 'Elige un municipio de la provincia seleccionada.', 'temaislabeya' ) );
		}
	} elseif ( '' !== $country && '' !== $state ) {
		$states = WC()->countries->get_states( $country );
		if ( $states && ! isset( $states[ $state ] ) ) {
			$add( 1, 'islabeya_billing_geo', 'billing_state', __( 'Elige una provincia de la lista.', 'temaislabeya' ) );
		}
	}

	// Entrega: siempre Cuba, con provincia y (solo con domicilio) municipio de la taxonomía.
	$shipping_state = (string) ( $data['shipping_state'] ?? '' );
	if ( ! islabeya_checkout_provincia_term( $shipping_state ) ) {
		$add( 2, 'islabeya_shipping_geo', 'shipping_state', __( 'Elige una provincia de la lista.', 'temaislabeya' ) );
	} elseif ( $full && ! islabeya_checkout_municipio_term( $shipping_state, $data['shipping_city'] ?? '' ) ) {
		$add( 2, 'islabeya_shipping_geo', 'shipping_city', __( 'Elige un municipio de la provincia seleccionada.', 'temaislabeya' ) );
	}
	// Productos que no se pueden comprar para esa provincia (spec §4): un solo error, asociado a la provincia.
	if ( $estado['bloqueadas'] ) {
		$names = array();
		foreach ( $estado['bloqueadas'] as $key ) {
			$names[] = '«' . $estado['lineas'][ $key ]['nombre'] . '»';
		}
		$add(
			2,
			'islabeya_entrega_no_disponible',
			'shipping_state',
			sprintf(
				/* translators: 1: productos, 2: provincia. */
				_n( 'No podemos entregar %1$s a %2$s. Quítalo del carrito o cambia la provincia.', 'No podemos entregar %1$s a %2$s. Quítalos del carrito o cambia la provincia.', count( $names ), 'temaislabeya' ),
				wp_sprintf( '%l', $names ),
				$estado['provincia']
			)
		);
	}
	// Entrega mixta (spec-entrega-v2 §4): ninguna combinación fuera de lo que admite cada producto.
	foreach ( $estado['lineas'] as $line ) {
		if ( $line['eleccion_invalida'] ) {
			$add(
				2,
				'islabeya_entrega_zona',
				'islabeya_entrega_' . $line['key'] . '_recogida',
				/* translators: %s: producto. */
				sprintf( __( '«%s» no se puede llevar a domicilio a la provincia elegida: recógelo en la tienda.', 'temaislabeya' ), $line['nombre'] )
			);
		} elseif ( 'domicilio' === $line['forma'] && 'R1' === $line['rule'] && ! $line['valida'] ) {
			$add(
				2,
				'islabeya_entrega_municipio',
				'shipping_city',
				/* translators: 1: producto, 2: lugares donde se entrega. */
				sprintf( __( 'No llevamos «%1$s» a domicilio a ese municipio. Elige uno de estos: %2$s, o recógelo en la tienda.', 'temaislabeya' ), $line['nombre'], $line['zona_texto'] )
			);
		}
	}
	// Recoger exige confirmarlo (la casilla va en el paso de pago, así que solo cuenta en el envío final).
	if ( $estado['recogida'] && '1' !== ( islabeya_checkout_post()['islabeya_ack_recogida'] ?? '' ) ) {
		$add( 3, 'islabeya_ack_recogida', 'islabeya_ack_recogida', __( 'Marca la casilla para confirmar que recogerás estos productos en la tienda.', 'temaislabeya' ) );
	}
	return $errors;
}

/**
 * Carnet, teléfonos y provincia/municipio del catálogo (envío final; los obligatorios los valida WooCommerce).
 *
 * @param array    $data   Datos enviados.
 * @param WP_Error $errors Errores.
 */
function islabeya_checkout_validar( $data, $errors ) {
	foreach ( islabeya_checkout_errores( $data ) as $e ) {
		$errors->add( $e['code'], $e['message'], array( 'id' => $e['field'] ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'islabeya_checkout_validar', 20, 2 );

/**
 * Campos de envío que no se piden cuando todo lo que se entrega a domicilio llega solo hasta la cabecera de provincia.
 *
 * @return string[]
 */
function islabeya_checkout_campos_sin_cabecera() {
	return array( 'shipping_city', 'shipping_address_1', 'shipping_house_number' );
}

/**
 * Obligatorios y formato de correo de WooCommerce para los campos de un paso, sin crear nada.
 * Paso 1: facturación; paso 2: envío (destinatario o quien recoge; el carnet lo valida islabeya_checkout_errores()).
 *
 * @param array $data Datos normalizados.
 * @param int   $step 1 o 2.
 * @return array[] Lista de { field, code, message }.
 */
function islabeya_checkout_errores_wc( $data, $step ) {
	$mode   = islabeya_checkout_modo();
	$errors = array();
	foreach ( array( 'billing', 'shipping' ) as $section ) {
		foreach ( WC()->checkout()->get_checkout_fields( $section ) as $key => $field ) {
			$at = 'billing' === $section ? 1 : 2;
			if ( $at !== $step || 'shipping_identity_card' === $key ) {
				continue;
			}
			if ( 'full' !== $mode && in_array( $key, islabeya_checkout_campos_sin_cabecera(), true ) ) {
				continue; // Sin domicilio: municipio, dirección y nº de casa no aplican.
			}
			$value = trim( (string) ( $data[ $key ] ?? '' ) );
			$label = $field['label'] ?? $key;
			if ( ! empty( $field['required'] ) && '' === $value ) {
				$select   = in_array( $field['type'] ?? '', array( 'select', 'country', 'state' ), true );
				$errors[] = array(
					'field'   => $key,
					'code'    => 'required',
					'message' => islabeya_checkout_mensaje_obligatorio( $key, $label, $select, 'billing_city' === $key && 'CU' !== ( $data['billing_country'] ?? '' ) ),
				);
			} elseif ( '' !== $value && in_array( 'email', (array) ( $field['validate'] ?? array() ), true ) && ! is_email( $value ) ) {
				$errors[] = array(
					'field'   => $key,
					'code'    => 'invalid_email',
					'message' => __( 'Escribe un correo electrónico válido.', 'temaislabeya' ),
				);
			}
		}
	}
	return $errors;
}

/**
 * Endpoint de validación por paso. Contrato (para el JS de T045):
 *
 * POST admin-ajax.php?action=islabeya_checkout_validate_step (logueados y no logueados)
 *   nonce (islabeya_checkout_step; islabeyaCheckoutPasos.stepNonce), step (1|2) y los campos del formulario
 *   tal cual los envía form.checkout (incl. billing_phone_country).
 * Respuesta 200: { ok: bool, errors: [ { field, code, message } ], mode: 'recogida'|'cabecera'|'full' }
 *   `field` es el id del input: billing_first_name, billing_last_name, billing_email, billing_phone, billing_country,
 *   billing_state, billing_city, billing_address_1, shipping_identity_card (paso 2),
 *   shipping_state, shipping_city (provincia o municipio fuera de la lista), shipping_address_1,
 *   shipping_house_number, shipping_first_name, shipping_last_name, shipping_phone, shipping_identity_card.
 *   `code`: required, invalid_email, islabeya_identity_card, islabeya_billing_phone, islabeya_shipping_phone,
 *   islabeya_shipping_geo, islabeya_entrega_no_disponible (productos sin venta en la provincia; campo shipping_state).
 * Nonce inválido: 403 { ok: false, errors: [], message }. `step` distinto de 1 o 2: 400. Sin efectos secundarios.
 */
function islabeya_checkout_validate_step_ajax() {
	if ( ! wp_verify_nonce( isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '', 'islabeya_checkout_step' ) ) {
		wp_send_json(
			array(
				'ok'      => false,
				'errors'  => array(),
				'message' => __( 'La página caducó. Recárgala para continuar.', 'temaislabeya' ),
			),
			403
		);
	}
	$step = isset( $_POST['step'] ) ? (int) $_POST['step'] : 0;
	if ( ! in_array( $step, array( 1, 2 ), true ) ) {
		wp_send_json(
			array(
				'ok'      => false,
				'errors'  => array(),
				'message' => __( 'Paso no válido.', 'temaislabeya' ),
			),
			400
		);
	}
	if ( ! WC()->cart ) {
		wc_load_cart();
	}
	$data = array();
	foreach ( WC()->checkout()->get_checkout_fields() as $fields ) {
		foreach ( array_keys( $fields ) as $key ) {
			$data[ $key ] = isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? wc_clean( wp_unslash( $_POST[ $key ] ) ) : '';
		}
	}
	$data = islabeya_checkout_normalizar_datos( $data );
	// Un error por campo: el obligatorio de WooCommerce gana al propio.
	$errors = array();
	foreach ( array_merge( islabeya_checkout_errores_wc( $data, $step ), islabeya_checkout_errores( $data, $step ) ) as $e ) {
		$errors[ $e['field'] ] = $errors[ $e['field'] ] ?? $e;
	}
	$errors = array_values( $errors );
	wp_send_json(
		array(
			'ok'     => ! $errors,
			'errors' => $errors,
			'mode'   => islabeya_checkout_modo(),
		)
	);
}
add_action( 'wp_ajax_islabeya_checkout_validate_step', 'islabeya_checkout_validate_step_ajax' );
add_action( 'wp_ajax_nopriv_islabeya_checkout_validate_step', 'islabeya_checkout_validate_step_ajax' );

// islabeya_order_carnet() (carnet descifrado del pedido) vive en inc/carnet-crypto.php.
