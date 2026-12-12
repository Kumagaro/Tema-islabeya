<?php
/**
 * Plantillas de respaldo (WP-E): blog, archivos de entradas, búsqueda sin tipo y entrada, con el diseño nuevo.
 * Aquí también: estilos, noindex, y lo que evita exponer usuarios (autor, ?author=N, REST y mapa del sitio).
 *
 * - Autor: vendedor con tienda activa -> 301 a su tienda; cualquier otro -> 404 (no se listan usuarios).
 * - Adjunto: 301 a la entrada padre publicada; si no, 404.
 * - La búsqueda de productos (post_type=product) sigue en woocommerce/archive-product.php.
 *
 * @see docs/pasos-wpe-respaldo.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿La página es de las que dibuja index.php / single.php (y no un listado de productos de WooCommerce o Dokan)?
 *
 * @return bool
 */
function islabeya_is_fallback_page() {
	if ( is_singular( 'post' ) ) {
		return true;
	}
	return ( is_home() || is_archive() || is_search() ) && ! is_front_page() && ! islabeya_is_listing()
		&& ! ( function_exists( 'is_woocommerce' ) && is_woocommerce() );
}

/**
 * Estilos: reutiliza listado (migas, vacío, paginación) y lectura (entrada) y añade fallbacks.css.
 */
function islabeya_enqueue_fallbacks() {
	if ( ! islabeya_is_fallback_page() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-listing', $uri . '/assets/css/listing.css', array( 'islabeya-product-card', 'islabeya-header' ), islabeya_asset_version( 'assets/css/listing.css' ) );
	wp_enqueue_style( 'islabeya-legal', $uri . '/assets/css/legal.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/legal.css' ) );
	wp_enqueue_style( 'islabeya-fallbacks', $uri . '/assets/css/fallbacks.css', array( 'islabeya-listing', 'islabeya-legal' ), islabeya_asset_version( 'assets/css/fallbacks.css' ) );
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_fallbacks', 20 );

/**
 * La búsqueda sin tipo (?s=) solo mira entradas y páginas: los productos se buscan en su listado.
 *
 * @param WP_Query $q Consulta.
 */
function islabeya_fallback_search_types( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() && ! $q->get( 'post_type' ) ) {
		$q->set( 'post_type', array( 'post', 'page' ) );
	}
}
add_action( 'pre_get_posts', 'islabeya_fallback_search_types' );

/**
 * Autor y adjunto: redirigen o dan 404 antes de elegir plantilla.
 */
function islabeya_fallback_redirects() {
	if ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User && function_exists( 'dokan_is_user_seller' ) && dokan_is_user_seller( $author->ID ) && dokan_is_seller_enabled( $author->ID ) ) {
			wp_safe_redirect( dokan_get_store_url( $author->ID ), 301 );
			exit;
		}
	} elseif ( is_attachment() ) {
		$parent = wp_get_post_parent_id( get_queried_object_id() );
		if ( $parent && 'publish' === get_post_status( $parent ) ) {
			wp_safe_redirect( get_permalink( $parent ), 301 );
			exit;
		}
	} else {
		return;
	}
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}
add_action( 'template_redirect', 'islabeya_fallback_redirects', 1 ); // Antes de WooCommerce, que manda a los clientes a la tienda (delataría qué usuarios existen).

/**
 * ?author=N no se convierte en /author/<login>/ (eso revela el nombre de usuario): lo resuelve el 301 o el 404 de arriba.
 *
 * @param string|false $redirect URL de destino.
 * @return string|false
 */
function islabeya_fallback_no_author_canonical( $redirect ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo comprueba que exista el parámetro.
	return isset( $_GET['author'] ) ? false : $redirect;
}
add_filter( 'redirect_canonical', 'islabeya_fallback_no_author_canonical' );

/**
 * REST: sin la lista ni la ficha de usuarios para quien no puede editar entradas (visitantes y clientes).
 *
 * @param array $endpoints Rutas.
 * @return array
 */
function islabeya_fallback_rest_users( $endpoints ) {
	if ( ! current_user_can( 'edit_posts' ) ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'islabeya_fallback_rest_users' );

/**
 * Mapa del sitio de WordPress sin la lista de usuarios.
 *
 * @param WP_Sitemaps_Provider|false $provider Proveedor.
 * @param string                     $name     Nombre.
 * @return WP_Sitemaps_Provider|false
 */
function islabeya_fallback_no_users_sitemap( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}
add_filter( 'wp_sitemaps_add_provider', 'islabeya_fallback_no_users_sitemap', 10, 2 );

/**
 * Noindex en lo que no aporta (404, fechas, etiquetas, autor, búsqueda y adjuntos). Las categorías y el blog sí se indexan.
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_fallback_robots( $robots ) {
	return is_404() || is_date() || is_tag() || is_author() || is_search() || is_attachment() ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'islabeya_fallback_robots' );
