<?php
/**
 * Información de entrega de un producto: única fuente de la píldora "Envío gratis" de la tarjeta
 * y de la caja de envío de la ficha. Ninguna plantilla calcula la entrega por su cuenta.
 *
 * Sin selector de ubicación (RF-030 retirado), así que no depende de la provincia del visitante.
 * Mientras la spec 001 no esté aprobada aplica la lógica actual con los textos de DV-09:
 *   R1 `recogida`                         → recogida en tienda, sin píldora.
 *   R2 regla de transportista (RF-068), solo sin provincias asignadas → transportista de la regla, con píldora.
 *   R4/R5 provincias asignadas (raíces de `provincia`) o Comboxpress → envío gratis a esas; en el resto, recogida.
 *   R3 resto → envío gratis a domicilio.
 * Con provincia de envío (checkout) se añaden R2b y R5, que pasan a recogida.
 * Plazo (RF-067) y transportista (RF-068) salen de inc/theme-settings.php.
 *
 * @see T030, DT-11, DV-08, DV-09 (spec 003); RF-021, RF-035 (spec 001)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Información de entrega de un producto.
 *
 * Regla de RF-021 (R1-R6). Sin provincia de envío (`$province` = 0) se presenta como fuera del checkout: R1 recogida,
 * R2/R3/R4 envío. Con ella (término raíz de `provincia`, RF-021.CA4) añade R2b y R5, que pasan a recogida.
 * Las provincias del producto son sus términos raíz de `provincia`; con ellas nunca se aplica R2 (AU-03, AU-09).
 *
 * @param WC_Product|int $product  Producto o variación (las provincias son las del producto padre).
 * @param int            $province Provincia de envío (term_id de `provincia`); 0 si no hay.
 * @param int            $municipio Municipio de envío (solo R1; 0 = cabecera).
 * @param string         $choice    `recogida` (por defecto) o `domicilio`: solo en R1 con la zona admitida da `mode` = `domicilio` (R1D, con `cost`).
 *                                  R1 añade además badge, card, cost, pickup, delivery_zones, zone_lines y domicilio (ver docs/pasos-entrega-v2-e1.md).
 * @return array{
 *     rule: string,
 *     mode: string,
 *     free_pill: bool,
 *     ship: array{icon: string, text: string},
 *     note: string,
 *     store: string,
 *     days: array{min:int,max:int},
 *     eta: string
 * } `days` son los días del plazo (para recalcular las fechas en el navegador); `rule` es R1, R2, R2b, R3, R4 o R5; `mode`, `envio` o `recogida`; `ship` es la línea principal; `note`, la
 *   cobertura del transportista; `store`, la línea de tienda (vacía si no hay); `eta`, la línea de plazo de DV-08.
 */
function islabeya_delivery_info( $product, $province = 0, $municipio = 0, $choice = 'recogida' ) {
	$product  = wc_get_product( $product );
	$province = (int) $province;
	$id       = $product ? ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : 0;
	$type     = $id ? get_post_meta( $id, '_shipping_type', true ) : '';

	$rule = $id ? islabeya_carrier_rule( $id ) : null;
	$days = $rule ? $rule['days'] : islabeya_delivery_days();
	$info = array(
		'rule'           => 'R3',
		'mode'           => 'envio',
		'free_pill'      => true,
		'ship'           => array(
			'icon' => 'truck-fast',
			'text' => __( 'Envío gratis a domicilio', 'temaislabeya' ),
		),
		'note'           => '',
		'store'          => '',
		'days'           => $days,
		'eta'            => islabeya_delivery_eta( $days ),
		// Entrega v2 (solo R1 los rellena; en el resto quedan vacíos).
		'badge'          => '',
		'card'           => '',
		'cabecera'       => false, // R2 (motos): se entrega en la cabecera de la provincia del cliente; la tarjeta y la ficha lo dicen.
		'cost'           => 0.0,
		'pickup'         => array(),
		'delivery_zones' => array(),
		'zone_lines'     => array(),
		'domicilio'      => null,
		// Provincias donde se puede comprar (null = todas) y sus textos (ver islabeya_delivery_disponibilidad()).
		'disponibilidad' => array(
			'provincias' => null,
			'texto'      => '',
			'motivo'     => '',
		),
	);

	$pickup = static function ( $code ) use ( $info ) {
		return array_merge(
			$info,
			array(
				'rule'      => $code,
				'mode'      => 'recogida',
				'free_pill' => false,
				'ship'      => array(
					'icon' => 'store',
					'text' => __( 'Recogida en tienda', 'temaislabeya' ),
				),
				'note'      => '',
			)
		);
	};

	if ( $id && islabeya_is_consulta( $id ) ) { // Solo consulta (Sako): ni «Envío gratis» ni plazo; todo se confirma por WhatsApp.
		$info['disponibilidad']['texto'] = islabeya_consulta_info( $product )['aviso'];
		return array_merge(
			$info,
			array(
				'rule'      => 'consulta',
				'mode'      => 'consulta',
				'free_pill' => false,
				'ship'      => array(
					'icon' => 'whatsapp',
					'text' => __( 'Envío aparte, a confirmar', 'temaislabeya' ),
				),
				'eta'       => '',
			)
		);
	}

	if ( 'recogida' === $type ) {
		return islabeya_delivery_info_recogida( $pickup( 'R1' ), $product, $province, (int) $municipio, $choice );
	}

	$assigned = array();
	// El valor explícito del vendedor (`gratuito`) manda sobre los términos heredados de `provincia`.
	$terms = $id && 'gratuito' !== $type ? wp_get_post_terms( $id, 'provincia' ) : array();
	foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
		if ( ! $term->parent ) {
			$assigned[ $term->term_id ] = $term->name;
		}
	}
	if ( ! $assigned && $id && function_exists( 'es_tienda_comboxpress' ) && es_tienda_comboxpress( $id ) ) {
		// Regla actual de Comboxpress: gratis en Villa Clara y recogida en el resto (ACLARAR-43 la pasa a provincias).
		$villa                                    = get_term_by( 'name', 'Villa Clara', 'provincia' );
		$assigned[ $villa ? $villa->term_id : 0 ] = 'Villa Clara';
	}

	if ( $assigned ) {
		$pk                     = islabeya_pickup_info( $id );
		$info['disponibilidad'] = islabeya_delivery_disponibilidad( $pk['provincia'], $pk['provincia_id'], array(), $assigned );
	}

	if ( $rule && ! $assigned ) {
		if ( $province && in_array( $province, array_map( 'intval', $rule['excluded'] ), true ) ) {
			return $pickup( 'R2b' );
		}
		$info['rule']         = 'R2';
		$info['cabecera']     = true;
		$info['ship']['text'] = sprintf(
			/* translators: %s: nombre del transportista */
			__( 'Envío gratis a través de %s', 'temaislabeya' ),
			$rule['carrier']
		);
		$info['note'] = $rule['coverage'];
		return $info;
	}

	if ( $assigned ) {
		if ( $province && ! isset( $assigned[ $province ] ) ) {
			return array_merge( $pickup( 'R5' ), array( 'disponibilidad' => $info['disponibilidad'] ) );
		}
		$info['rule']         = 'R4';
		$info['ship']['text'] = sprintf(
			/* translators: %s: lista de provincias */
			__( 'Envío gratis a %s', 'temaislabeya' ),
			wp_sprintf( '%l', array_values( $assigned ) )
		);
		$info['store'] = $info['disponibilidad']['texto'] ? $info['disponibilidad']['texto'] : __( 'En el resto de provincias, recogida en tienda', 'temaislabeya' );
	}

	return $info;
}

/**
 * Línea de plazo de DV-08 para un rango de días. Con `$html` el rango de fechas va en `<strong class="islabeya-entrega__plazo">`
 * (único sitio donde se destaca; el estilo está en base.css) y el resto de la frase en peso normal.
 *
 * @param array{min:int,max:int} $days   Días.
 * @param int                    $inicio Marca de tiempo de la compra (0 = ahora).
 * @param bool                   $html   Devolver HTML (rango destacado) en vez de texto plano.
 * @return string
 */
function islabeya_delivery_eta( array $days, $inicio = 0, $html = false ) {
	$inicio = $inicio ? $inicio : time();
	$rango  = sprintf(
		/* translators: 1: fecha inicial, 2: fecha final */
		__( 'del %1$s al %2$s', 'temaislabeya' ),
		wp_date( 'j M', $inicio + $days['min'] * DAY_IN_SECONDS ),
		wp_date( 'j M', $inicio + $days['max'] * DAY_IN_SECONDS )
	);
	if ( $html ) {
		/* translators: %s: rango de fechas («del 20 dic al 25 dic») */
		return sprintf( esc_html__( 'Entrega estimada: %s', 'temaislabeya' ), '<strong class="islabeya-entrega__plazo">' . esc_html( $rango ) . '</strong>' );
	}
	/* translators: %s: rango de fechas («del 20 dic al 25 dic») */
	return sprintf( __( 'Entrega estimada: %s', 'temaislabeya' ), $rango );
}

/**
 * Plazo con icono, listo para pintar (carrito, ficha, checkout y pedido). Sin `$inicio` lleva data-min/data-max y
 * checkout-pasos.js rehace las fechas con el reloj del navegador (RF-021.CA3).
 *
 * @param array{min:int,max:int} $dias   Días.
 * @param int                    $inicio Marca de tiempo de la compra (0 = ahora).
 * @return string HTML.
 */
function islabeya_delivery_eta_html( array $dias, $inicio = 0 ) {
	return '<span class="islabeya-entrega__eta"' . ( $inicio ? '' : ' data-min="' . esc_attr( $dias['min'] ) . '" data-max="' . esc_attr( $dias['max'] ) . '"' ) . '>' . islabeya_icon_html( 'calendar' ) . '<span>' . islabeya_delivery_eta( $dias, $inicio, true ) . '</span></span>';
}

/**
 * Provincias donde se puede comprar un producto de recogida (R1) o de envío gratis a provincias (R4/R5), con sus textos.
 * Recogida = provincia de la tienda; domicilio = zonas del vendedor; gratis = provincias asignadas. Sin provincia de
 * tienda reconocida no se restringe (no se sabe dónde recogerían). R2 y R3 llegan a todas.
 *
 * @param string            $recogida    Provincia de la tienda.
 * @param int               $recogida_id Término de esa provincia (0 = desconocida).
 * @param array<int,string> $domicilio   Provincias con domicilio (id => nombre).
 * @param array<int,string> $gratis      Provincias con envío gratis (id => nombre).
 * @return array{provincias:?array<int,string>,texto:string,motivo:string} `texto`: aviso de ficha, tarjeta y carrito; `motivo`: razón en el checkout.
 */
function islabeya_delivery_disponibilidad( $recogida, $recogida_id, array $domicilio, array $gratis ) {
	if ( ! $recogida_id ) {
		return array(
			'provincias' => null,
			'texto'      => '',
			'motivo'     => '',
		);
	}
	$domicilio = array_diff_key( $domicilio, array( $recogida_id => 1 ) );
	$frase     = static function ( $recoger ) use ( $recogida, $recogida_id, $domicilio, $gratis ) {
		$parts = array();
		if ( ! isset( $gratis[ $recogida_id ] ) ) { // Donde ya hay envío gratis no se recoge.
			/* translators: %s: provincia de la tienda */
			$parts[] = sprintf( $recoger ? __( 'para recoger en %s', 'temaislabeya' ) : __( 'para recogerlo en %s', 'temaislabeya' ), $recogida );
		}
		if ( $domicilio ) {
			/* translators: %s: provincias */
			$parts[] = sprintf( __( 'con domicilio en %s', 'temaislabeya' ), wp_sprintf( '%l', array_values( $domicilio ) ) );
		}
		if ( $gratis ) {
			/* translators: %s: provincias */
			$parts[] = sprintf( __( 'con envío gratis a %s', 'temaislabeya' ), wp_sprintf( '%l', array_values( $gratis ) ) );
		}
		return wp_sprintf( '%l', $parts );
	};
	return array(
		'provincias' => array( $recogida_id => $recogida ) + $domicilio + $gratis,
		/* translators: %s: dónde se vende (p. ej. «para recoger en Pinar del Río») */
		'texto'      => sprintf( __( 'Solo se vende %s: no disponible para otras provincias', 'temaislabeya' ), $frase( true ) ),
		/* translators: %s: dónde se puede comprar */
		'motivo'     => sprintf( __( 'Este producto solo se puede comprar %s', 'temaislabeya' ), $frase( false ) ),
	);
}

/**
 * ¿Se puede comprar para esa provincia? Sin provincia (0) o sin restricción, sí.
 *
 * @param array $info     Resultado de islabeya_delivery_info().
 * @param int   $province Provincia (término raíz).
 * @return bool
 */
function islabeya_delivery_disponible( array $info, $province ) {
	$p = $info['disponibilidad']['provincias'];
	return ! $province || null === $p || isset( $p[ (int) $province ] );
}

/**
 * Provincia del cliente guardada en su sesión o ficha (envío o, si falta, facturación); null si no se conoce.
 *
 * @return WP_Term|null
 */
function islabeya_cliente_provincia() {
	$c     = function_exists( 'WC' ) && WC()->customer ? WC()->customer : null;
	$state = $c ? ( $c->get_shipping_state() ? $c->get_shipping_state() : $c->get_billing_state() ) : '';
	return $state ? islabeya_checkout_provincia_term( $state ) : null;
}

/**
 * Aviso temprano de disponibilidad de un producto para la provincia del cliente (ficha, carrito).
 *
 * @param WC_Product|int $product Producto o variación.
 * @return array{texto:string,corto:string,aqui:bool,conocida:bool}|null null si no hay restricción. `aqui` = false: no se puede
 *         comprar en la provincia del cliente (`conocida`: hay provincia guardada); `corto`: nota de una línea del carrito.
 */
function islabeya_delivery_aviso( $product ) {
	$info = islabeya_delivery_info( $product );
	if ( null === $info['disponibilidad']['provincias'] ) {
		return null;
	}
	$prov = islabeya_cliente_provincia();
	$dis  = $info['disponibilidad'];
	return array(
		'texto'    => $dis['texto'],
		/* translators: %s: provincia de la tienda */
		'corto'    => 1 === count( $dis['provincias'] ) ? sprintf( __( 'Solo para recoger en %s', 'temaislabeya' ), reset( $dis['provincias'] ) ) : $dis['texto'],
		'aqui'     => ! $prov || islabeya_delivery_disponible( $info, $prov->term_id ),
		'conocida' => (bool) $prov,
	);
}

/**
 * Nota de disponibilidad de una línea del carrito (lateral y página): «No disponible en tu provincia» si la provincia
 * guardada del cliente queda fuera; sin provincia conocida, dónde se vende. Vacío si no hay restricción o sí se puede.
 *
 * @param WC_Product $product Producto o variación de la línea.
 * @return string HTML.
 */
function islabeya_cart_line_aviso_html( $product ) {
	$a = islabeya_delivery_aviso( $product );
	if ( ! $a || ( $a['conocida'] && $a['aqui'] ) ) {
		return '';
	}
	$ok = $a['aqui'];
	return '<span class="islabeya-cart__aviso' . ( $ok ? '' : ' is-error' ) . '" role="status">' . islabeya_icon_html( $ok ? 'box' : 'triangle-exclamation' ) . '<span>' . esc_html( $ok ? $a['corto'] : __( 'No disponible en tu provincia', 'temaislabeya' ) ) . '</span></span>';
}

/**
 * Criterio de la píldora "Envío gratis" como `meta_query`, para el filtro de los listados (RF-213.CA2).
 * Debe coincidir con `free_pill` de islabeya_delivery_info(): hoy solo la quita R1 (`recogida`).
 *
 * @return array
 */
function islabeya_free_shipping_meta_query() {
	return array(
		'relation' => 'AND',
		array(
			'relation' => 'OR',
			array(
				'key'     => '_shipping_type',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_shipping_type',
				'value'   => 'recogida',
				'compare' => '!=',
			),
		),
		array( // Los de solo consulta nunca llevan la píldora.
			'relation' => 'OR',
			array(
				'key'     => '_islabeya_consulta',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_islabeya_consulta',
				'value'   => 'yes',
				'compare' => '!=',
			),
		),
	);
}

/**
 * Criterio del filtro «Recogida en tienda»: tipo de envío `recogida` (con o sin domicilio opcional) y no de solo consulta.
 * Es el complemento de islabeya_free_shipping_meta_query() entre los productos que no son de consulta.
 *
 * @return array
 */
function islabeya_pickup_meta_query() {
	return array(
		'relation' => 'AND',
		array(
			'key'   => '_shipping_type',
			'value' => 'recogida',
		),
		array(
			'relation' => 'OR',
			array(
				'key'     => '_islabeya_consulta',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => '_islabeya_consulta',
				'value'   => 'yes',
				'compare' => '!=',
			),
		),
	);
}
