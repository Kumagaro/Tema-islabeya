<?php
/**
 * Subpáginas de la tienda de Dokan: «Términos y condiciones» (`/store/{slug}/toc/`) con plantilla del tema. Dokan Lite
 * no trae más (las valoraciones, `/reviews/`, son de Dokan Pro): esa dirección redirige a la tienda con 301.
 *
 * @see docs/pasos-correcciones-verificacion.md (I-4)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Vendedor de la subpágina de condiciones (solo si es la consulta de `toc` de una tienda).
 *
 * @return WP_User|null
 */
function islabeya_store_toc_seller() {
	$var = function_exists( 'islabeya_store_query_var' ) ? islabeya_store_query_var() : '';
	if ( ! $var || ! get_query_var( 'toc' ) || ! get_query_var( $var ) ) {
		return null;
	}
	$user = get_user_by( 'slug', get_query_var( $var ) );
	return $user && dokan_is_user_seller( $user->ID ) ? $user : null;
}

/**
 * Plantilla del tema para `/toc/` (Dokan la elige en la prioridad 10).
 *
 * @param string $template Plantilla elegida.
 * @return string
 */
function islabeya_store_toc_template( $template ) {
	return islabeya_store_toc_seller() ? get_theme_file_path( 'template-store-toc.php' ) : $template;
}
add_filter( 'template_include', 'islabeya_store_toc_template', 100 );

/**
 * Título de la pestaña de las condiciones.
 *
 * @param array $parts Partes del título.
 * @return array
 */
function islabeya_store_toc_title( $parts ) {
	$seller = islabeya_store_toc_seller();
	if ( $seller ) {
		$info           = dokan_get_store_info( $seller->ID );
		$parts['title'] = sprintf( /* translators: %s: nombre de la tienda. */ __( 'Condiciones de %s', 'temaislabeya' ), ! empty( $info['store_name'] ) ? $info['store_name'] : $seller->display_name );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'islabeya_store_toc_title', 20 );

/**
 * Sin indexar: es un texto de la tienda sin valor propio en buscadores.
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_store_toc_robots( $robots ) {
	if ( islabeya_store_toc_seller() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'islabeya_store_toc_robots', 99 );

/**
 * `/store/{slug}/reviews/` no existe en Dokan Lite: 301 a la tienda si el vendedor existe.
 */
function islabeya_store_reviews_redirect() {
	global $wp;
	if ( ! is_404() || ! function_exists( 'islabeya_store_query_var' ) || ! preg_match( '#^' . preg_quote( islabeya_store_query_var(), '#' ) . '/([^/]+)/reviews(/.*)?$#', (string) $wp->request, $m ) ) {
		return;
	}
	$user = get_user_by( 'slug', $m[1] );
	if ( $user && dokan_is_user_seller( $user->ID ) ) {
		wp_safe_redirect( dokan_get_store_url( $user->ID ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'islabeya_store_reviews_redirect' );

/**
 * Hoja de lectura de las páginas legales para las condiciones de la tienda.
 */
function islabeya_store_toc_assets() {
	if ( islabeya_store_toc_seller() ) {
		wp_enqueue_style( 'islabeya-legal', get_template_directory_uri() . '/assets/css/legal.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/legal.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_store_toc_assets', 20 );
