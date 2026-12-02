<?php
/**
 * Mi cuenta (shortcode de WooCommerce): con sesión, el contenido de la cuenta; sin ella, la pantalla de acceso (RF-217, RF-219).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
	islabeya_auth_render( islabeya_auth_account_screen() );
	return;
}

wc_get_template( 'myaccount/content-mi-cuenta.php' );
