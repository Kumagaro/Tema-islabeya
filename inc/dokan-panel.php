<?php
/**
 * Panel del vendedor de Dokan (WP-B): enlace de entrada desde el sitio y aislamiento de las hojas globales.
 *
 * - «Mi tienda» (cabecera, cajón, Mi cuenta y pie) solo con sesión de vendedor; «Vender en IslaBeya» (pie) para
 *   visitantes y compradores. Nada de esto se imprime sin sesión salvo el enlace de venta, igual para todos (DT-16).
 * - El panel sigue siendo el original de Dokan hasta su rediseño (WP-H): aquí solo se evita que las reglas globales
 *   del tema antiguo (styles.css: `* {margin:0;padding:0}`, `ul {list-style:none!important}`, h2/h3/p,
 *   `.woocommerce-*{width:90%!important}`) lo deformen. Ganchos para el rediseño: docs/pasos-wpb-panel-enlace.md.
 *
 * @see docs/inventario-pantallas.md (hallazgo 1, WP-B)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿La página es el panel del vendedor de Dokan? Misma condición con la que Dokan pone `dokan-dashboard` en <body>
 * (el panel y la edición de producto de la tienda).
 *
 * @return bool
 */
function islabeya_is_dokan_panel() {
	if ( ! function_exists( 'dokan_get_option' ) ) {
		return false;
	}
	$page_id = (int) dokan_get_option( 'dashboard', 'dokan_pages' );
	return $page_id && ( is_page( $page_id ) || ( get_query_var( 'edit' ) && is_singular( 'product' ) ) );
}

/**
 * Dirección del panel del vendedor para quien lo es (rol `seller` de Dokan con su capacidad); '' para el resto.
 * El personal de tienda (vendor_staff) y los administradores sin rol de vendedor no la reciben.
 *
 * @return string
 */
function islabeya_seller_panel_url() {
	$user = is_user_logged_in() ? wp_get_current_user() : null;
	if ( ! $user || ! function_exists( 'dokan_is_user_seller' ) || ! function_exists( 'dokan_get_navigation_url' ) ) {
		return '';
	}
	$can_sell = current_user_can( 'dokandar' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- la registra Dokan.
	if ( ! $can_sell || ! in_array( 'seller', (array) $user->roles, true ) || ! dokan_is_user_seller( $user->ID, true ) ) {
		return '';
	}
	return (string) dokan_get_navigation_url( '' );
}

/**
 * Dirección del registro de vendedor (pantalla `?tipo=vendedor` de inc/auth.php).
 *
 * @return string
 */
function islabeya_sell_url() {
	return add_query_arg( 'tipo', 'vendedor', islabeya_url( 'register' ) );
}

/**
 * En el panel, fuera las hojas del tema antiguo: styles.css (reglas globales), tienda-dokan.css y card-productos.css
 * (de la tienda pública y las tarjetas de antes). Se quitan tras encolarlas (functions.php, add_assets()).
 */
function islabeya_dokan_panel_isolate() {
	if ( ! islabeya_is_dokan_panel() ) {
		return;
	}
	foreach ( array( 'temaislabeya_style_main', 'temaislabeya_tienda-dokan', 'temaislabeya_card-productos' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_dokan_panel_isolate', 100 );
