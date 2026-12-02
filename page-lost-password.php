<?php
/**
 * Template Name: Lost Password (Restablecer contraseña)
 *
 * Recuperar contraseña y «Revisa tu correo» (RF-219). Los datos los procesa inc/auth.php.
 *
 * @package IslaBeya
 */

if ( is_user_logged_in() ) {
	wp_safe_redirect( islabeya_url( 'account' ) );
	exit;
}

islabeya_auth_render( 'recover' );
