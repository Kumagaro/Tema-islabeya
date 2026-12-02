<?php
/**
 * Mi cuenta: con sesión, el contenido de la cuenta con la cabecera y el pie del sitio; sin ella, la pantalla de
 * acceso (RF-217, RF-219, RF-220).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
	islabeya_auth_render( islabeya_auth_account_screen() );
	return;
}

get_header();
?>
<main id="primary" class="islabeya-acct">
	<?php wc_get_template( 'myaccount/content-mi-cuenta.php' ); ?>
</main>
<?php
get_footer();
