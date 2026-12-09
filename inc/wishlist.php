<?php
/**
 * Favoritos: la página "Favoritos" con el listado de la REF (variante `favs`, WP-A).
 *
 * - El motor sigue siendo YITH Wishlist (H-04): lista, base de datos y acciones AJAX add/remove_from_wishlist.
 *   El tema pinta la página con la tarjeta del listado (page-lista-de-favoritos.php) y no carga el CSS ni el JS
 *   de YITH: el corazón de las tarjetas y de la ficha ya lo manejan product-card.js y la propia tarjeta.
 * - Solo con sesión (DV-03): un visitante ve una invitación a iniciar sesión.
 * - Una sola lista por usuario (H-4); orden y páginas por GET, sin JS.
 *
 * @see RF-201, RF-212, RF-213, DV-03, H-04, H-4
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_WISHLIST_SORTS    = array( 'rel', 'price', 'price-desc', 'discount' );
const ISLABEYA_WISHLIST_PER_PAGE = 20; // Como los listados.

/**
 * ¿Es la página de favoritos de YITH?
 *
 * @return bool
 */
function islabeya_is_wishlist_page() {
	return ! is_admin() && function_exists( 'yith_wcwl_is_wishlist_page' ) && yith_wcwl_is_wishlist_page();
}

/**
 * La página de favoritos usa la plantilla del tema, sea cual sea su contenido.
 *
 * @param string $template Plantilla elegida por WordPress.
 * @return string
 */
function islabeya_wishlist_template( $template ) {
	return islabeya_is_wishlist_page() ? get_theme_file_path( 'page-lista-de-favoritos.php' ) : $template;
}
add_filter( 'template_include', 'islabeya_wishlist_template', 20 );

/**
 * Estilos y JS de la página: los del listado (barra, orden, rejilla, paginación y estado vacío).
 * La tarjeta la encola inc/product-card.php. Prioridad 100: después de YITH, para quitarle sus archivos.
 */
function islabeya_wishlist_assets() {
	// El tema pinta el corazón y la lista: ni el CSS ni el JS de YITH se usan (los botones de YITH no se imprimen).
	foreach ( array( 'yith-wcwl-main', 'yith-wcwl-user-main', 'yith-wcwl-theme', 'yith-wcwl-add-to-wishlist', 'jquery-selectBox', 'woocommerce_prettyPhoto_css' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
	foreach ( array( 'jquery-yith-wcwl', 'jquery-yith-wcwl-user', 'yith-wcwl-add-to-wishlist', 'jquery-selectBox', 'prettyPhoto' ) as $handle ) {
		wp_dequeue_script( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_wishlist_assets', 100 );

/**
 * Los favoritos son privados: no se indexan.
 *
 * @param string $robots Valor de Yoast.
 * @return string
 */
function islabeya_wishlist_wpseo_robots( $robots ) {
	return islabeya_is_wishlist_page() ? 'noindex, nofollow' : $robots;
}
add_filter( 'wpseo_robots', 'islabeya_wishlist_wpseo_robots' );

/**
 * Lo mismo sin Yoast (núcleo de WordPress).
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_wishlist_wp_robots( $robots ) {
	if ( islabeya_is_wishlist_page() ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		unset( $robots['index'], $robots['follow'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'islabeya_wishlist_wp_robots' );

/**
 * Orden elegido por GET (valor desconocido: el de la lista).
 *
 * @return string
 */
function islabeya_wishlist_sort() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- orden público por GET, sin efectos.
	$sort = isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
	return in_array( $sort, ISLABEYA_WISHLIST_SORTS, true ) ? $sort : 'rel';
}

/**
 * Productos de la lista del usuario, ordenados (los que ya no existen o no están publicados no salen).
 *
 * @param string $sort Orden: rel (el de YITH, el último guardado primero), price, price-desc o discount.
 * @return WC_Product[]
 */
function islabeya_wishlist_products( $sort ) {
	$wishlist = class_exists( 'YITH_WCWL_Wishlist_Factory' ) ? YITH_WCWL_Wishlist_Factory::get_default_wishlist() : false;
	$products = array();
	foreach ( $wishlist ? $wishlist->get_items() : array() as $item ) {
		$product = $item->get_product();
		if ( $product && 'publish' === get_post_status( $product->get_id() ) ) {
			$products[] = $product;
		}
	}
	if ( 'rel' !== $sort ) {
		$key = static function ( $product ) use ( $sort ) {
			if ( 'discount' === $sort ) {
				return -islabeya_product_discount_pct( $product );
			}
			$price = $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'price-desc' === $sort ? 'max' : 'min' ) : (float) $product->get_price();
			return 'price-desc' === $sort ? -$price : $price;
		};
		usort(
			$products,
			static function ( $a, $b ) use ( $key ) {
				return $key( $a ) <=> $key( $b ); // Estable: los iguales mantienen el orden de YITH.
			}
		);
	}
	return $products;
}

/**
 * URL de la página de favoritos con orden y página.
 *
 * @param string $sort Orden.
 * @param int    $page Página (1 = sin parámetro).
 * @return string
 */
function islabeya_wishlist_page_url( $sort = 'rel', $page = 1 ) {
	return add_query_arg(
		array_filter(
			array(
				'orderby' => 'rel' !== $sort ? $sort : false,
				'pagina'  => $page > 1 ? $page : false,
			)
		),
		YITH_WCWL()->get_wishlist_url()
	);
}
