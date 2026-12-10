<?php
/**
 * Template Name: Registro de Clientes IslaBeya
 *
 * Crear cuenta de comprador o de vendedor (`?tipo=vendedor`). Los datos los procesa inc/auth.php (RF-218).
 *
 * @package IslaBeya
 */

$islabeya_created = islabeya_auth_state()['created']; // Vendedor recién registrado: se le muestra su tienda.
if ( is_user_logged_in() && ! $islabeya_created ) {
	// Un comprador que sigue «Vender en IslaBeya» (?tipo=vendedor) llega al formulario de su cuenta (WP-V).
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige a dónde ir.
	wp_safe_redirect( isset( $_GET['tipo'] ) && 'vendedor' === $_GET['tipo'] ? islabeya_seller_account_url() : islabeya_url( 'account' ) );
	exit;
}

islabeya_auth_render( $islabeya_created ? 'created' : 'register' );
