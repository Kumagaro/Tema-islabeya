<?php
/**
 * Pedido confirmado, pago pendiente y recibo (RF-216, T047; RF-046 de la spec 001, Art. VIII.10): datos de la tarjeta
 * «gracias» y comprobación de la clave del pedido. Cabeceras sin caché y sin indexar: inc/order-tracking.php.
 *
 * @see RF-216, DV-08, DV-19, RF-046
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿La clave de la URL es la del pedido? Sin ella no se muestra ningún dato (WooCommerce ya lo exige; esta
 * comprobación es la de la plantilla y de la respuesta 404).
 *
 * @param WC_Order|false $order Pedido.
 * @return bool
 */
function islabeya_done_key_ok( $order ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- la clave del pedido es la autorización.
	$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
	return $order instanceof WC_Order && '' !== $key && $order->key_is_valid( $key );
}

/**
 * Pedido recibido con un pedido inexistente o una clave errónea o ausente: 404, sin distinguir los casos.
 */
function islabeya_done_status() {
	if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
		return;
	}
	if ( ! islabeya_done_key_ok( wc_get_order( absint( get_query_var( 'order-received' ) ) ) ) ) {
		status_header( 404 );
	}
}
add_action( 'template_redirect', 'islabeya_done_status', 6 );

/**
 * Antes de pintar: WooCommerce pinta en `woocommerce_thankyou` la tabla del pedido y las direcciones (facturación y
 * envío), que la tarjeta no muestra (RF-216, Art. VIII.10).
 */
function islabeya_done_prepare() {
	if ( ! function_exists( 'is_order_received_page' ) || ! ( is_order_received_page() || is_checkout_pay_page() ) ) {
		return;
	}
	// Una clave que no es texto (?key[]=x) rompe con un error 500 la comparación de WooCommerce: se trata como ausente.
	if ( isset( $_GET['key'] ) && ! is_string( $_GET['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		unset( $_GET['key'], $_REQUEST['key'] );
	}
	remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
}
add_action( 'wp', 'islabeya_done_prepare' );

/**
 * Entrega del pedido para la tarjeta: tipo por línea con la provincia del pedido (como en el seguimiento), cobertura
 * del transportista y plazo de DV-08 desde la fecha de creación con los días guardados en el pedido (copia del
 * transportista de R2) o, sin ella, los generales.
 *
 * @param WC_Order $order Pedido.
 * @return array{text: string, eta: string, coverage: string}
 */
function islabeya_done_delivery( $order ) {
	$place    = islabeya_track_place( $order );
	$kinds    = array();
	$covers   = array();
	$pickup   = true;
	$min      = null;
	$max      = null;
	$defaults = islabeya_delivery_days();
	foreach ( $order->get_items() as $item ) {
		$line     = islabeya_track_line_delivery( $item );
		$snapshot = $item->get_meta( '_islabeya_carrier_snapshot' );
		$snapshot = is_array( $snapshot ) ? $snapshot : array();
		$d        = islabeya_order_line_delivery( $item );
		$days     = $d && 'recogida' !== $d['forma'] ? $d['dias'] : ( isset( $snapshot['days']['min'], $snapshot['days']['max'] ) ? $snapshot['days'] : $defaults );
		$min      = null === $min ? (int) $days['min'] : min( $min, (int) $days['min'] );
		$max      = null === $max ? (int) $days['max'] : max( $max, (int) $days['max'] );
		$pickup   = $pickup && $line['pickup'];

		$kinds[ array(
			'recogida'  => __( 'Recogida en tienda', 'temaislabeya' ),
			'domicilio' => __( 'Domicilio', 'temaislabeya' ),
			'cabecera'  => __( 'Cabecera de provincia', 'temaislabeya' ),
		)[ $line['view']['forma'] ] ] = true; // Resumen corto: el detalle va en los bloques.
		if ( ! empty( $snapshot['coverage'] ) ) {
			$covers[ $snapshot['coverage'] ] = true;
		}
	}
	$where = implode( ', ', array_filter( $pickup ? array( $place['province'] ) : array( $place['province'], $place['municipality'] ) ) );
	$text  = wp_sprintf( '%l', array_keys( $kinds ) );
	$start = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
	return array(
		'text'     => $where ? $text . ' · ' . $where : $text,
		'eta'      => null === $min ? '' : sprintf(
			/* translators: 1: fecha inicial, 2: fecha final */
			__( 'Entrega estimada: del %1$s al %2$s', 'temaislabeya' ),
			wp_date( 'j M', $start + $min * DAY_IN_SECONDS ),
			wp_date( 'j M', $start + $max * DAY_IN_SECONDS )
		),
		'coverage' => implode( ' · ', array_keys( $covers ) ),
	);
}

/**
 * Salida de los ganchos de las pasarelas (instrucciones de pago, seguimiento) para ponerla en la tarjeta; vacía si
 * no pintan nada.
 *
 * @param WC_Order $order Pedido.
 * @return string HTML.
 */
function islabeya_done_gateway_output( $order ) {
	ob_start();
	do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de WooCommerce.
	do_action( 'woocommerce_thankyou', $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de WooCommerce.
	return trim( (string) ob_get_clean() );
}
