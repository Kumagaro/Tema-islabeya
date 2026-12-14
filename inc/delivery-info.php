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
		'cost'           => 0.0,
		'pickup'         => array(),
		'delivery_zones' => array(),
		'zone_lines'     => array(),
		'domicilio'      => null,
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
					'text' => __( 'Recogida gratis en tienda', 'temaislabeya' ),
				),
				'note'      => '',
			)
		);
	};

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

	if ( $rule && ! $assigned ) {
		if ( $province && in_array( $province, array_map( 'intval', $rule['excluded'] ), true ) ) {
			return $pickup( 'R2b' );
		}
		$info['rule']         = 'R2';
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
			return $pickup( 'R5' );
		}
		$info['rule']         = 'R4';
		$info['ship']['text'] = sprintf(
			/* translators: %s: lista de provincias */
			__( 'Envío gratis a %s', 'temaislabeya' ),
			wp_sprintf( '%l', array_values( $assigned ) )
		);
		$info['store'] = __( 'En el resto de provincias, recogida gratis en tienda', 'temaislabeya' );
	}

	return $info;
}

/**
 * Línea de plazo de DV-08 para un rango de días.
 *
 * @param array{min:int,max:int} $days Días.
 * @return string
 */
function islabeya_delivery_eta( array $days ) {
	return sprintf(
		/* translators: 1: fecha inicial, 2: fecha final */
		__( 'Entrega estimada: del %1$s al %2$s', 'temaislabeya' ),
		wp_date( 'j M', time() + $days['min'] * DAY_IN_SECONDS ),
		wp_date( 'j M', time() + $days['max'] * DAY_IN_SECONDS )
	);
}

/**
 * Modo del paso de envío del checkout para una provincia de envío (RF-044.CA4).
 *
 * @param array $products Productos o variaciones (objetos o ids) del carrito.
 * @param int   $province Provincia de envío (term_id de `provincia`).
 * @return string `none` (todas R1: sin paso), `reduced` (todas en recogida con la provincia: R1, R2b o R5) o `full`.
 */
function islabeya_checkout_step2_mode( array $products, int $province ): string {
	$rules = array();
	foreach ( $products as $product ) {
		$rules[] = islabeya_delivery_info( $product, $province )['rule'];
	}
	if ( ! array_diff( $rules, array( 'R1' ) ) ) {
		return 'none';
	}
	return ! array_diff( $rules, array( 'R1', 'R2b', 'R5' ) ) ? 'reduced' : 'full';
}

/**
 * Criterio de la píldora "Envío gratis" como `meta_query`, para el filtro de los listados (RF-213.CA2).
 * Debe coincidir con `free_pill` de islabeya_delivery_info(): hoy solo la quita R1 (`recogida`).
 *
 * @return array
 */
function islabeya_free_shipping_meta_query() {
	return array(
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
	);
}
