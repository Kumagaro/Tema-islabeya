<?php
/**
 * Página no encontrada (DV-19): el estado vacío de la REF (logo, título, texto y "Volver al inicio").
 * WordPress ya responde con el código 404.
 *
 * @see DV-19, T041
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="islabeya-listing islabeya-404">
	<div class="islabeya-empty">
		<img class="islabeya-empty__logo" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/Favicon.svg' ); ?>" alt="" width="56" height="56">
		<h1 class="islabeya-empty__title"><?php esc_html_e( 'No encontramos esta página', 'temaislabeya' ); ?></h1>
		<p class="islabeya-empty__text"><?php esc_html_e( 'Puede que el enlace esté mal escrito o que la página ya no exista.', 'temaislabeya' ); ?></p>
		<a class="islabeya-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Volver al inicio', 'temaislabeya' ); ?></a>
	</div>
</main>
<?php
get_footer();
