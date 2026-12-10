<?php
/**
 * Pantalla de carga (RF-226) y clases de arranque de <html>.
 *
 * Excepción justificada a "todo script con defer" (DT-15, Art. VI): un script en línea en <head>,
 * de menos de 200 bytes, solo añade clases a <html> antes del primer pintado:
 * - islabeya-js: hay JS (los componentes que se pliegan solo lo hacen con JS, Art. VII);
 * - islabeya-loading: muestra la capa, si está activada en el Personalizador (RF-226.CA4).
 * El resto (animación y ocultación) está en loader.js, con defer.
 *
 * @see RF-226, DT-15, RA-13
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Está activada la pantalla de carga?
 *
 * @return bool
 */
function islabeya_loader_enabled() {
	if ( islabeya_dokan_shell_enabled() ) { // El panel del vendedor (WP-H1) no lleva la pantalla de carga del sitio.
		return false;
	}
	return (bool) get_theme_mod( 'islabeya_loader_enable', true );
}

/**
 * Script en línea de <head> y encolado del módulo.
 */
function islabeya_enqueue_loader() {
	$classes = islabeya_loader_enabled() ? "'islabeya-js','islabeya-loading'" : "'islabeya-js'";

	wp_register_script( 'islabeya-head', false, array(), null, false ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters -- solo lleva el script en línea.
	wp_enqueue_script( 'islabeya-head' );
	wp_add_inline_script( 'islabeya-head', 'document.documentElement.classList.add(' . $classes . ')' );

	if ( ! islabeya_loader_enabled() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-loader', $uri . '/assets/css/loader.css', array( 'islabeya-tokens' ), islabeya_asset_version( 'assets/css/loader.css' ) );
	wp_enqueue_script(
		'islabeya-loader',
		$uri . '/assets/js/loader.js',
		array( 'islabeya-core' ),
		islabeya_asset_version( 'assets/js/loader.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_loader', 5 );

/**
 * Imprime la capa justo tras <body> (después del SVG del logo, que usa).
 */
function islabeya_print_loader() {
	if ( islabeya_loader_enabled() ) {
		get_template_part( 'template-parts/loader/overlay' );
	}
}
add_action( 'wp_body_open', 'islabeya_print_loader', 2 );
