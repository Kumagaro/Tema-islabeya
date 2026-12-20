<?php
/**
 * Portada: bloques nuevos (provincia, cómo funciona, armador, piezas solares y guías). Cada uno se oculta solo cuando
 * su destino no existe o no está publicado. Adiciones no presentes en app.html: ver docs/pasos-portada-novedades.md.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL de la página del armador si está PUBLICADA; '' si no (el bloque «Arma tu kit solar» se oculta).
 *
 * @return string
 */
function islabeya_home_armador_url() {
	if ( ! defined( 'ISLABEYA_ARMADOR_TEMPLATE' ) ) {
		return '';
	}
	$pages = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => ISLABEYA_ARMADOR_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	return $pages ? get_permalink( $pages[0] ) : '';
}

/**
 * Guías PUBLICADAS (páginas especiales de tipo guía, de entrega o «comprar desde»): título, resumen y URL.
 *
 * @return array<int,array{titulo:string,resumen:string,url:string}>
 */
function islabeya_home_guides() {
	if ( ! function_exists( 'islabeya_pe_keys' ) ) {
		return array();
	}
	$out = array();
	foreach ( islabeya_pe_keys() as $key ) {
		$data = islabeya_pe_load( $key );
		if ( ! $data || ! in_array( $data['tipo'], array( 'guia', 'guia-entrega', 'comprar-desde' ), true ) ) {
			continue;
		}
		$page    = islabeya_pe_published( $data['slug'] );
		$resumen = islabeya_pe_field( $data, 'resumen' ); // '' si tiene un hueco [VERIFICAR].
		if ( $page && '' !== $resumen ) {
			$out[] = array(
				'titulo'  => $data['titulo'],
				'resumen' => $resumen,
				'url'     => get_permalink( $page ),
			);
		}
	}
	return array_slice( $out, 0, 4 );
}

/**
 * Piezas solares de consulta (Sako) para la portada: 4 productos (un inversor, una batería y los siguientes) y las
 * subcategorías de «Energía solar» con productos.
 *
 * @return array{products:WC_Product[],cats:array<int,array{name:string,url:string}>}
 */
function islabeya_home_solar_pieces() {
	$root = get_term_by( 'slug', 'energia-solar', 'product_cat' );
	$out  = array(
		'products' => array(),
		'cats'     => array(),
	);
	if ( ! $root ) {
		return $out;
	}
	$subs = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $root->term_id,
			'hide_empty' => true,
			'orderby'    => 'menu_order',
		)
	);
	$subs = is_wp_error( $subs ) ? array() : $subs;
	// Orden del kit: inversores, baterías y el resto (usort es estable desde PHP 8).
	usort(
		$subs,
		static function ( $a, $b ) {
			$rank = static function ( $t ) {
				return preg_match( '/inversor/i', $t->slug ) ? 0 : ( preg_match( '/bater/i', $t->slug ) ? 1 : 2 );
			};
			return $rank( $a ) <=> $rank( $b );
		}
	);
	foreach ( $subs as $sub ) {
		$out['cats'][] = array(
			'name' => $sub->name,
			'url'  => get_term_link( $sub ),
		);
	}
	$ids = array();
	foreach ( is_wp_error( $subs ) ? array() : $subs as $sub ) { // Primero uno de cada subcategoría, para que no sean 4 iguales.
		$first = wc_get_products(
			array(
				'category'   => array( $sub->slug ),
				'status'     => 'publish',
				'visibility' => 'catalog',
				'limit'      => 1,
				'orderby'    => 'menu_order',
				'order'      => 'ASC',
				'return'     => 'ids',
			)
		);
		$ids   = array_merge( $ids, $first );
	}
	$rest = wc_get_products(
		array(
			'category'   => array( $root->slug ),
			'status'     => 'publish',
			'visibility' => 'catalog',
			'limit'      => 4,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
			'exclude'    => $ids,
			'return'     => 'ids',
		)
	);
	foreach ( array_slice( array_merge( $ids, $rest ), 0, 4 ) as $id ) {
		$product = wc_get_product( $id );
		if ( $product ) {
			$out['products'][] = $product;
		}
	}
	return $out;
}

/** Estilos de los bloques nuevos (solo en la portada). */
function islabeya_enqueue_home_novedades() {
	if ( is_front_page() ) {
		islabeya_enqueue_select(); // Selector de provincia: el componente único.
		wp_enqueue_style( 'islabeya-home-novedades', get_template_directory_uri() . '/assets/css/home-novedades.css', array( 'islabeya-home', 'islabeya-select' ), islabeya_asset_version( 'assets/css/home-novedades.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_home_novedades', 30 );
