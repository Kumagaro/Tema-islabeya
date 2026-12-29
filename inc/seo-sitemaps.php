<?php
/**
 * Mapas del sitio: fuera las páginas de sistema, vacías o sin contenido, las categorías sin productos y los autores;
 * dentro las tiendas activas con productos (/store/{slug}/ con lastmod). Con Yoast: sus filtros y un mapa propio
 * `tiendas-sitemap.xml`; sin Yoast: wp_sitemaps (productos, categorías, marcas, páginas y tiendas).
 *
 * @see docs/pasos-seo-1.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Páginas que no deben estar en el mapa: las de sistema (por ajustes de WooCommerce, Dokan y YITH y por su plantilla) y
 * las que no tienen contenido ni shortcode registrado que pinte algo.
 *
 * @return int[]
 */
function islabeya_seo_excluded_page_ids() {
	$ids = array();
	foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
		$ids[] = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $page ) : 0;
	}
	foreach ( array( 'dashboard', 'my_orders', 'reviews' ) as $page ) {
		$ids[] = function_exists( 'dokan_get_option' ) ? (int) dokan_get_option( $page, 'dokan_pages' ) : 0;
	}
	$ids[] = (int) get_option( 'yith_wcwl_wishlist_page_id' );
	// Páginas del tema con plantilla propia que no son contenido (se reconocen por su dirección: no hay otro dato).
	$slugs = apply_filters(
		'islabeya_seo_system_slugs',
		array( 'registro', 'lost-password', 'olvide-mi-contrasena', 'vendor-onboarding', 'become-a-seller', 'order-tracking', 'wishlist', 'my-orders', 'purchases', 'compare', 'dashboard', 'checkout', 'cart', 'mi-cuenta' )
	);
	foreach ( get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'publish',
			'posts_per_page'   => 500, // phpcs:ignore WordPress.WP.PostsPerPage -- pocas páginas.
			'suppress_filters' => true,
			'no_found_rows'    => true,
		)
	) as $page ) {
		if ( in_array( $page->post_name, $slugs, true ) || islabeya_seo_page_is_thin( $page ) ) {
			$ids[] = (int) $page->ID;
		}
	}
	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * ¿Una página no tiene contenido propio ni shortcode registrado que renderice algo?
 *
 * @param WP_Post $page Página.
 * @return bool
 */
function islabeya_seo_page_is_thin( $page ) {
	if ( ISLABEYA_ARMADOR_TEMPLATE === get_page_template_slug( $page ) ) {
		return false; // Lo pinta la plantilla desde el catálogo: el editor está vacío a propósito.
	}
	$content = (string) $page->post_content;
	if ( preg_match( '/' . get_shortcode_regex() . '/', $content ) || has_block( 'core/shortcode', $content ) ) {
		return false; // Un shortcode registrado pinta contenido (listado de tiendas, etc.).
	}
	return mb_strlen( trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $content ) ) ) ) < 100;
}

/**
 * Categorías y marcas de producto sin productos (ni ellas ni sus hijas).
 *
 * @return int[]
 */
function islabeya_seo_empty_term_ids() {
	$taxonomies = array_filter( array( 'product_cat', 'product_brand' ), 'taxonomy_exists' );
	$all        = get_terms(
		array(
			'taxonomy'   => $taxonomies,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	$used       = get_terms(
		array(
			'taxonomy'   => $taxonomies,
			'hide_empty' => true,
			'fields'     => 'ids',
		)
	);
	return is_wp_error( $all ) || is_wp_error( $used ) ? array() : array_map( 'intval', array_diff( $all, $used ) );
}

/**
 * Tiendas de vendedores activas con productos: url y lastmod (ISO 8601 del último producto cambiado).
 *
 * @return array<int,array{loc:string,lastmod:string}>
 */
function islabeya_seo_store_urls() {
	global $wpdb;
	$last = array();
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- agregado de lectura para el mapa (se cachea en el propio mapa).
	foreach ( $wpdb->get_results( "SELECT post_author, MAX(post_modified_gmt) AS m FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' GROUP BY post_author" ) as $row ) {
		$last[ (int) $row->post_author ] = $row->m;
	}
	$urls = array();
	foreach ( function_exists( 'islabeya_header_stores' ) ? islabeya_header_stores() : array() as $store ) {
		$mod    = isset( $store['id'], $last[ $store['id'] ] ) ? mysql2date( 'c', $last[ $store['id'] ], false ) : '';
		$urls[] = array(
			'loc'     => $store['url'],
			'lastmod' => $mod,
		);
	}
	return $urls;
}

/*
 * ---------- Yoast ----------
 */

add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', static fn( $ids ) => array_merge( (array) $ids, islabeya_seo_excluded_page_ids() ) );
add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', static fn( $ids ) => array_merge( (array) $ids, islabeya_seo_empty_term_ids() ) );
add_filter( 'wpseo_sitemap_exclude_author', '__return_empty_array' ); // Sin usuarios en el mapa (el administrador no se publica).

/**
 * Añade el mapa de tiendas al índice de Yoast.
 *
 * @param string $appended XML añadido al índice.
 * @return string
 */
function islabeya_seo_yoast_index( $appended ) {
	$dates = array_filter( wp_list_pluck( islabeya_seo_store_urls(), 'lastmod' ) );
	if ( ! islabeya_seo_store_urls() ) {
		return $appended;
	}
	return $appended . '<sitemap><loc>' . esc_url( home_url( '/tiendas-sitemap.xml' ) ) . '</loc>' . ( $dates ? '<lastmod>' . esc_html( max( $dates ) ) . '</lastmod>' : '' ) . '</sitemap>';
}
add_filter( 'wpseo_sitemap_index', 'islabeya_seo_yoast_index' );

/**
 * Registra y construye `tiendas-sitemap.xml`.
 */
function islabeya_seo_yoast_register() {
	global $wpseo_sitemaps;
	if ( isset( $wpseo_sitemaps ) && is_object( $wpseo_sitemaps ) ) {
		$wpseo_sitemaps->register_sitemap( 'tiendas', 'islabeya_seo_yoast_stores' );
	}
}
add_action( 'init', 'islabeya_seo_yoast_register', 20 );

/**
 * XML del mapa de tiendas.
 */
function islabeya_seo_yoast_stores() {
	global $wpseo_sitemaps;
	$xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
	foreach ( islabeya_seo_store_urls() as $url ) {
		$xml .= '<url><loc>' . esc_url( $url['loc'] ) . '</loc>' . ( $url['lastmod'] ? '<lastmod>' . esc_html( $url['lastmod'] ) . '</lastmod>' : '' ) . '</url>';
	}
	$wpseo_sitemaps->set_sitemap( $xml . '</urlset>' );
}
add_action( 'wpseo_do_sitemap_tiendas', 'islabeya_seo_yoast_stores' );

/*
 * ---------- Sin Yoast: wp_sitemaps ----------
 */

add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( $args, $post_type ) {
		if ( 'page' === $post_type ) {
			$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), islabeya_seo_excluded_page_ids() ); // phpcs:ignore WordPressVIPMinimum -- pocas páginas.
		}
		return $args;
	},
	10,
	2
);

add_filter(
	'wp_sitemaps_taxonomies',
	static function ( $taxonomies ) {
		return array_intersect_key( $taxonomies, array_flip( array( 'product_cat', 'product_brand' ) ) );
	}
);

add_filter(
	'wp_sitemaps_taxonomies_query_args',
	static function ( $args ) {
		$args['exclude'] = array_merge( (array) ( $args['exclude'] ?? array() ), islabeya_seo_empty_term_ids() ); // Las vacías no se listan.
		return $args;
	}
);

/**
 * Proveedor de tiendas en wp_sitemaps (solo sin Yoast: con Yoast el núcleo no genera mapas).
 *
 * @param WP_Sitemaps $sitemaps Mapas del núcleo.
 */
function islabeya_seo_register_core_stores( $sitemaps ) {
	if ( ! islabeya_seo_has_yoast() && class_exists( 'Islabeya_Stores_Sitemap_Provider' ) ) {
		$sitemaps->registry->add_provider( 'tiendas', new Islabeya_Stores_Sitemap_Provider() );
	}
}
add_action( 'wp_sitemaps_init', 'islabeya_seo_register_core_stores' );
