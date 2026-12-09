<?php
/**
 * Listado de tiendas "/store-listing/" (WP-C): la página de Dokan ([dokan-stores]) se pinta con la plantilla
 * del tema (page-store-listing.php) y las tarjetas de la sección "Tiendas" de la portada. Dokan Lite sigue siendo
 * el motor de los vendedores; no se usa nada de Dokan Pro.
 *
 * Los datos son los de islabeya_header_stores() (tiendas con productos, sin las retiradas, cacheadas en un
 * transient que se borra al guardar productos o tiendas); la búsqueda, el orden y la paginación se hacen en
 * PHP sobre esa lista, sin consultas nuevas. Sin JS todo funciona con un formulario GET y enlaces.
 *
 * @see docs/pasos-wpc-tiendas.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tiendas por página.
 *
 * @return int
 */
function islabeya_stores_per_page() {
	return max( 1, (int) apply_filters( 'islabeya_stores_per_page', 12 ) );
}

/**
 * ¿Es la página del listado de tiendas? La que Dokan tiene configurada o, si no, la de la dirección /store-listing/.
 *
 * @return bool
 */
function islabeya_is_store_listing() {
	if ( ! is_page() ) {
		return false;
	}
	$page_id = function_exists( 'dokan_get_option' ) ? (int) dokan_get_option( 'store_listing', 'dokan_pages' ) : 0;
	return $page_id ? get_queried_object_id() === $page_id : is_page( 'store-listing' );
}

/**
 * Parámetros del listado, saneados: buscar (texto), orden (nombre|productos) y pagina (1…).
 *
 * @return array{buscar:string,orden:string,pagina:int}
 */
function islabeya_store_listing_params() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- filtros públicos de lectura (GET).
	$search = isset( $_GET['buscar'] ) ? mb_substr( trim( sanitize_text_field( wp_unslash( (string) $_GET['buscar'] ) ) ), 0, 60 ) : '';
	$sort   = isset( $_GET['orden'] ) && 'productos' === $_GET['orden'] ? 'productos' : 'nombre';
	$page   = isset( $_GET['pagina'] ) ? max( 1, absint( $_GET['pagina'] ) ) : 1;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	return array(
		'buscar' => $search,
		'orden'  => $sort,
		'pagina' => $page,
	);
}

/**
 * Dirección del listado con parámetros (los vacíos o por defecto no se añaden).
 *
 * @param array $params Cambios sobre los parámetros actuales (buscar, orden, pagina).
 * @return string
 */
function islabeya_store_listing_url( $params = array() ) {
	// Cambiar la búsqueda o el orden vuelve a la primera página.
	$params = array_merge( islabeya_store_listing_params(), array( 'pagina' => 1 ), $params );
	$args   = array();
	if ( '' !== $params['buscar'] ) {
		$args['buscar'] = $params['buscar'];
	}
	if ( 'productos' === $params['orden'] ) {
		$args['orden'] = 'productos';
	}
	if ( $params['pagina'] > 1 ) {
		$args['pagina'] = (int) $params['pagina'];
	}
	return add_query_arg( $args, get_permalink( get_queried_object_id() ) );
}

/**
 * Texto normalizado para comparar: sin tildes y en minúsculas.
 *
 * @param string $text Texto.
 * @return string
 */
function islabeya_store_listing_fold( $text ) {
	return mb_strtolower( remove_accents( $text ) );
}

/**
 * Tiendas de la página actual con el total tras buscar y ordenar.
 *
 * @return array{items:array,found:int,total:int,pages:int,page:int,params:array}
 */
function islabeya_store_listing_data() {
	$params = islabeya_store_listing_params();
	$all    = islabeya_header_stores(); // Ya por nombre.
	$items  = $all;

	if ( '' !== $params['buscar'] ) {
		$needle = islabeya_store_listing_fold( $params['buscar'] );
		$items  = array_values(
			array_filter(
				$all,
				static function ( $store ) use ( $needle ) {
					return false !== mb_strpos( islabeya_store_listing_fold( $store['name'] . ' ' . $store['sub'] ), $needle );
				}
			)
		);
	}

	if ( 'productos' === $params['orden'] ) {
		// usort es estable desde PHP 8: a igualdad de productos queda el orden por nombre.
		usort(
			$items,
			static function ( $a, $b ) {
				return $b['count'] <=> $a['count'];
			}
		);
	}

	$found = count( $items );
	$per   = islabeya_stores_per_page();
	$pages = max( 1, (int) ceil( $found / $per ) );
	$page  = min( $params['pagina'], $pages );

	return array(
		'items'  => array_slice( $items, ( $page - 1 ) * $per, $per ),
		'found'  => $found,
		'total'  => count( $all ),
		'pages'  => $pages,
		'page'   => $page,
		'params' => $params,
	);
}

/**
 * La página del listado usa la plantilla del tema, no el shortcode de Dokan.
 *
 * @param string $template Plantilla elegida por WordPress.
 * @return string
 */
function islabeya_store_listing_template( $template ) {
	if ( ! islabeya_is_store_listing() ) {
		return $template;
	}
	$own = locate_template( 'page-store-listing.php' );
	return $own ? $own : $template;
}
add_filter( 'template_include', 'islabeya_store_listing_template', 20 );

/**
 * Título de la pestaña: el de la página de Dokan viene en inglés ("Store List").
 *
 * @param array $parts Partes del título.
 * @return array
 */
function islabeya_store_listing_title( $parts ) {
	if ( islabeya_is_store_listing() ) {
		$parts['title'] = __( 'Todas las tiendas', 'temaislabeya' );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'islabeya_store_listing_title', 20 );

/**
 * Las variantes con búsqueda, orden o página no se indexan (como los listados de productos).
 *
 * @param string|array $robots Directivas.
 * @return string|array
 */
function islabeya_store_listing_robots( $robots ) {
	if ( ! islabeya_is_store_listing() ) {
		return $robots;
	}
	$params = islabeya_store_listing_params();
	if ( '' === $params['buscar'] && 'nombre' === $params['orden'] && 1 === $params['pagina'] ) {
		return $robots;
	}
	if ( is_array( $robots ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		return $robots;
	}
	return 'noindex, follow';
}
add_filter( 'wp_robots', 'islabeya_store_listing_robots' );
add_filter( 'wpseo_robots', 'islabeya_store_listing_robots' );

/**
 * Estilos de las tarjetas de tienda (los usan la portada y el listado) y del listado.
 */
function islabeya_enqueue_stores_css() {
	wp_enqueue_style( 'islabeya-stores', get_template_directory_uri() . '/assets/css/stores.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/stores.css' ) );
}

/**
 * Encola los estilos en el listado de tiendas.
 */
function islabeya_enqueue_store_listing() {
	if ( islabeya_is_store_listing() ) {
		islabeya_enqueue_stores_css();
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_store_listing', 20 );

/**
 * Renueva la lista cacheada también cuando un vendedor se crea, se activa o se desactiva, o se borra
 * (la caché ya se renueva al guardar productos, su disponibilidad o el perfil de la tienda: site-header.php).
 */
foreach ( array( 'dokan_new_seller_created', 'dokan_vendor_enabled', 'dokan_vendor_disabled', 'delete_user', 'deleted_post' ) as $islabeya_hook ) {
	add_action( $islabeya_hook, 'islabeya_flush_header_stores' );
}
unset( $islabeya_hook );
