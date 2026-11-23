<?php
/**
 * Información de entrega de un producto: única fuente de la píldora "Envío gratis" de la tarjeta
 * y de la caja de envío de la ficha. Ninguna plantilla calcula la entrega por su cuenta.
 *
 * Sin selector de ubicación (RF-030 retirado), así que no depende de la provincia del visitante.
 * Mientras la spec 001 no esté aprobada aplica la lógica actual con los textos de DV-09:
 *   R1 `recogida`                         → recogida en tienda, sin píldora.
 *   R2 categoría `motos`                  → Aerovaradero (texto actual), con píldora.
 *   R4/R5 `gratis-provincia` o Comboxpress → envío gratis a esas provincias; en el resto, recogida.
 *   R3 resto (`gratuito` o sin valor)     → envío gratis a domicilio.
 * Cuando se implementen RF-021, RF-067 y RF-068 solo cambia el interior de esta función.
 *
 * @see T030, DT-11, DV-08, DV-09 (spec 003); RF-021, RF-035 (spec 001)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// shortcut: plazo de la ficha actual (hoy a hoy + 50); pasa a los ajustes de RF-067 al implementarla.
const ISLABEYA_DELIVERY_MIN_DAYS = 0;
const ISLABEYA_DELIVERY_MAX_DAYS = 50;

/**
 * Información de entrega de un producto.
 *
 * @param WC_Product|int $product Producto o variación (las provincias son las del producto padre).
 * @return array{
 *     rule: string,
 *     free_pill: bool,
 *     ship: array{icon: string, text: string},
 *     note: string,
 *     store: string,
 *     eta: string
 * } `ship` es la línea principal; `note`, la cobertura del transportista; `store`, la línea de tienda
 *   (vacía si no hay); `eta`, la línea de plazo de DV-08.
 */
function islabeya_delivery_info( $product ) {
	$product = wc_get_product( $product );
	$id      = $product ? ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : 0;
	$type    = $id ? get_post_meta( $id, '_shipping_type', true ) : '';

	$info = array(
		'rule'      => 'R3',
		'free_pill' => true,
		'ship'      => array(
			'icon' => 'truck-fast',
			'text' => __( 'Envío gratis a domicilio', 'temaislabeya' ),
		),
		'note'      => '',
		'store'     => '',
		'eta'       => sprintf(
			/* translators: 1: fecha inicial, 2: fecha final */
			__( 'Entrega estimada: del %1$s al %2$s', 'temaislabeya' ),
			wp_date( 'j M', time() + ISLABEYA_DELIVERY_MIN_DAYS * DAY_IN_SECONDS ),
			wp_date( 'j M', time() + ISLABEYA_DELIVERY_MAX_DAYS * DAY_IN_SECONDS )
		),
	);

	if ( 'recogida' === $type ) {
		$info['rule']      = 'R1';
		$info['free_pill'] = false;
		$info['ship']      = array(
			'icon' => 'store',
			'text' => __( 'Recogida gratis en tienda', 'temaislabeya' ),
		);
		return $info;
	}

	if ( $id && has_term( 'motos', 'product_cat', $id ) ) {
		$info['rule']         = 'R2';
		$info['ship']['text'] = __( 'Envío gratis a través de Aerovaradero S.A.', 'temaislabeya' );
		$info['note']         = __( 'Solo se entrega en los municipios cabecera de provincia.', 'temaislabeya' );
		return $info;
	}

	$provinces = array();
	if ( 'gratis-provincia' === $type ) {
		$provinces = wp_get_post_terms( $id, 'provincia', array( 'fields' => 'names' ) );
		$provinces = is_wp_error( $provinces ) ? array() : $provinces;
	} elseif ( $id && function_exists( 'es_tienda_comboxpress' ) && es_tienda_comboxpress( $id ) ) {
		// Regla actual de Comboxpress: gratis en Villa Clara y recogida en el resto (ACLARAR-43 la pasa a provincias).
		$provinces = array( 'Villa Clara' );
	}

	if ( $provinces ) {
		$info['rule']         = 'R4';
		$info['ship']['text'] = sprintf(
			/* translators: %s: lista de provincias */
			__( 'Envío gratis a %s', 'temaislabeya' ),
			wp_sprintf( '%l', $provinces )
		);
		$info['store'] = __( 'En el resto de provincias, recogida gratis en tienda', 'temaislabeya' );
	}

	return $info;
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
