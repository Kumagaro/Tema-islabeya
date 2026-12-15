<?php
/**
 * Títulos de pestaña en español de las páginas de WooCommerce y Dokan cuyo título viene del título de la página de
 * WordPress (en inglés en una instalación nueva: «Dashboard», «Checkout»). Solo se tocan el panel del vendedor y las
 * pantallas del pago; carrito y Mi cuenta ya tienen título propio (inc/account.php, página «Carrito»).
 *
 * @see docs/pasos-correcciones-verificacion.md (I-1)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Título de la pestaña: «Pedidos – Panel del vendedor – IslaBeya», «Finalizar compra – IslaBeya».
 *
 * @param array $parts Partes del título.
 * @return array
 */
function islabeya_system_page_title( $parts ) {
	$title = '';
	if ( function_exists( 'islabeya_is_dokan_panel' ) && islabeya_is_dokan_panel() ) {
		$here = '';
		foreach ( islabeya_dsh_nav() as $item ) {
			if ( $item['current'] ) {
				$here = $item['title'];
			}
		}
		$title = ( $here ? $here . ' – ' : '' ) . __( 'Panel del vendedor', 'temaislabeya' );
	} elseif ( function_exists( 'is_checkout' ) && is_checkout() ) {
		if ( is_order_received_page() ) {
			$title = __( 'Pedido recibido', 'temaislabeya' );
		} elseif ( is_checkout_pay_page() ) {
			$title = __( 'Pagar pedido', 'temaislabeya' );
		} else {
			$title = __( 'Finalizar compra', 'temaislabeya' );
		}
	} elseif ( function_exists( 'islabeya_is_tracking_page' ) && islabeya_is_tracking_page() ) {
		$title = __( 'Rastrea tu envío', 'temaislabeya' );
	}
	if ( '' !== $title ) {
		$parts['title'] = $title;
	}
	return $parts;
}
add_filter( 'document_title_parts', 'islabeya_system_page_title', 20 );
