<?php
/**
 * Cargo de domicilio «Domicilio – Tienda X»: lo cobra la tienda que entrega (Entrega v2, F2).
 *
 * Dokan Lite no copia los cargos del pedido a los subpedidos. Aquí se copia a cada subpedido el cargo de su tienda (con
 * el total recalculado por Dokan justo después) y se le dice a Dokan que el cargo es del vendedor, no del administrador.
 * Con una sola tienda no hay subpedido: el cargo ya está en el pedido que Dokan trata como del vendedor.
 *
 * @see docs/pasos-entrega-v2-f2.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Es un cargo de domicilio con snapshot de tienda?
 *
 * @param WC_Order_Item $item Línea del pedido.
 * @return bool
 */
function islabeya_cargo_es_domicilio( $item ) {
	if ( ! $item instanceof WC_Order_Item_Fee ) {
		return false;
	}
	$snap = $item->get_meta( ISLABEYA_ENTREGA_META );
	return is_array( $snap ) && ! empty( $snap['vendor_id'] );
}

/**
 * Subpedido de Dokan: copia el cargo de domicilio de su tienda desde el pedido padre. Dokan recalcula los totales
 * después de este gancho. Idempotente: no copia un cargo ya copiado.
 *
 * @param WC_Order $order           Subpedido (aún sin recalcular).
 * @param WC_Order $parent_order    Pedido del cliente.
 * @param array    $seller_products Líneas del vendedor.
 */
function islabeya_cargo_copiar_a_subpedido( $order, $parent_order, $seller_products = array() ) {
	unset( $seller_products );
	$seller_id = (int) $order->get_meta( '_dokan_vendor_id' );
	$copiados  = array();
	foreach ( $order->get_items( 'fee' ) as $existing ) {
		$copiados[] = (int) $existing->get_meta( '_dokan_parent_order_item_id' );
	}
	foreach ( $parent_order->get_items( 'fee' ) as $fee ) {
		$snap = $fee->get_meta( ISLABEYA_ENTREGA_META );
		if ( ! is_array( $snap ) || (int) ( $snap['vendor_id'] ?? 0 ) !== $seller_id || in_array( (int) $fee->get_id(), $copiados, true ) ) {
			continue;
		}
		$copy = new WC_Order_Item_Fee();
		$copy->set_name( $fee->get_name() );
		$copy->set_amount( $fee->get_amount() );
		$copy->set_total( $fee->get_total() );
		$copy->set_tax_status( 'none' ); // Sin impuestos, como en el carrito.
		$copy->set_total_tax( 0 );
		$copy->update_meta_data( ISLABEYA_ENTREGA_META, $snap );
		$copy->add_meta_data( '_dokan_parent_order_item_id', $fee->get_id() );
		$order->add_item( $copy );
	}
}
add_action( 'dokan_create_sub_order_before_calculate_totals', 'islabeya_cargo_copiar_a_subpedido', 10, 3 );

/**
 * Los cargos de un pedido con cargo de domicilio son del vendedor (por defecto Dokan los da al administrador).
 * Decisión 2026-12-16: el vendedor que entrega cobra el 100 % del domicilio; ver islabeya_cargo_comision().
 *
 * @param string   $recipient `admin` o `seller`.
 * @param WC_Order $order     Pedido que se liquida (subpedido o pedido de una sola tienda).
 * @return string
 */
function islabeya_cargo_destinatario( $recipient, $order ) {
	foreach ( $order->get_items( 'fee' ) as $fee ) {
		if ( islabeya_cargo_es_domicilio( $fee ) ) {
			return 'seller';
		}
	}
	return $recipient;
}
add_filter( 'dokan_order_commission_order_fee_recipient', 'islabeya_cargo_destinatario', 10, 2 );

/**
 * Porcentaje de comisión del administrador sobre el cargo de domicilio. Por defecto 0 %: el vendedor recibe todo.
 *
 * @param WC_Order $order Pedido que se liquida.
 * @return float Entre 0 y 100.
 */
function islabeya_cargo_comision( $order ) {
	return max( 0.0, min( 100.0, (float) apply_filters( 'islabeya_domicilio_comision', 0.0, $order ) ) );
}

/**
 * Neto del vendedor: descuenta la comisión (si la hay) sobre sus cargos de domicilio. Con 0 % no cambia nada.
 * Límite: solo se aplica al crear el pedido; un reembolso del cargo devuelve el importe completo (no hay comisión
 * que ajustar mientras el filtro valga 0).
 *
 * @param float    $net_amount Neto calculado por Dokan.
 * @param WC_Order $order      Pedido.
 * @return float
 */
function islabeya_cargo_neto( $net_amount, $order ) {
	$pct = islabeya_cargo_comision( $order );
	if ( $pct <= 0 || ! $order instanceof WC_Order ) {
		return $net_amount;
	}
	$total = 0.0;
	foreach ( $order->get_items( 'fee' ) as $fee ) {
		if ( islabeya_cargo_es_domicilio( $fee ) ) {
			$total += (float) $fee->get_total();
		}
	}
	return $net_amount - round( $total * $pct / 100, wc_get_price_decimals() );
}
add_filter( 'dokan_order_net_amount', 'islabeya_cargo_neto', 10, 2 );
