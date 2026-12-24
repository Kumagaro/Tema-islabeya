<?php
/**
 * Imagen de las páginas especiales: fotos reales de productos de la tienda elegidas al pintar (por categoría, con
 * respaldo) y el mapa esquemático de Cuba por provincias. Nada apunta a un ID fijo ni a una URL externa.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tema visual de una página: define sus categorías de fotos y el destino del cierre.
 *
 * @param array|null $data Contenido de la página.
 * @return string entrega|comprar|solar|motos|aduana|ayuda
 */
function islabeya_pe_tema( $data ) {
	$slug = (string) ( $data['slug'] ?? '' );
	$map  = array(
		'entrega-por-provincias'          => 'entrega',
		'guia-solar'                      => 'solar',
		'motos-electricas-para-cuba'      => 'motos',
		'que-puedes-enviar-a-cuba-aduana' => 'aduana',
	);
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}
	return 'comprar-desde' === ( $data['tipo'] ?? '' ) ? 'comprar' : 'ayuda';
}

/**
 * Categorías de producto de las que salen las fotos de un tema (en orden de preferencia).
 *
 * @param string $tema Tema.
 * @return string[] Slugs de product_cat; `energia` se resuelve con islabeya_energia_term().
 */
function islabeya_pe_tema_cats( $tema ) {
	$cats = array(
		'entrega' => array( 'despensa', 'hogar' ),
		'comprar' => array( 'hogar', 'despensa' ),
		'solar'   => array( 'energia', 'baterias' ),
		'motos'   => array( 'motos' ),
		'aduana'  => array( 'materiales-de-construccion', 'hogar', 'despensa' ),
		'ayuda'   => array( 'motos', 'energia', 'hogar' ),
	);
	return $cats[ $tema ] ?? $cats['ayuda'];
}

/**
 * Productos con foto de buena calidad en una categoría (o en toda la tienda si $slug es vacío).
 *
 * @param string $slug Slug de product_cat, `energia` o ''.
 * @return array[] { id: adjunto, alt, size, url: ficha }
 */
function islabeya_pe_fotos_cat( $slug ) {
	static $cache = array();
	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}
	$args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => 12,
		'fields'              => 'ids',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'orderby'             => array(
			'menu_order' => 'ASC',
			'ID'         => 'ASC',
		),
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- 12 productos como máximo, con caché por petición.
		'meta_query'          => array(
			array(
				'key'     => '_thumbnail_id',
				'compare' => 'EXISTS',
			),
		),
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- ídem.
		'tax_query'           => array(
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog', 'outofstock' ),
				'operator' => 'NOT IN',
			),
		),
	);
	if ( $slug ) {
		$term = 'energia' === $slug && function_exists( 'islabeya_energia_term' ) ? islabeya_energia_term() : get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term instanceof WP_Term ) {
			$cache[ $slug ] = array();
			return array();
		}
		$args['tax_query'][] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'term_id',
			'terms'    => array( $term->term_id ),
		);
	}
	$out = array();
	foreach ( get_posts( $args ) as $pid ) {
		$aid  = (int) get_post_thumbnail_id( $pid );
		$meta = $aid ? wp_get_attachment_metadata( $aid ) : array();
		// Solo fotos con tamaño suficiente y con versión intermedia (nunca el original de miles de píxeles).
		// Casi cuadradas: las muy apaisadas o altas quedan diminutas dentro de la caja.
		if ( empty( $meta['width'] ) || empty( $meta['height'] ) || (int) $meta['width'] < 500 || $meta['width'] / $meta['height'] < 0.8 || $meta['width'] / $meta['height'] > 1.25 ) {
			continue;
		}
		$size = isset( $meta['sizes']['medium_large'] ) ? 'medium_large' : ( isset( $meta['sizes']['medium'] ) ? 'medium' : '' );
		if ( ! $size ) {
			continue;
		}
		$out[ $aid ] = array(
			'id'   => $aid,
			'alt'  => html_entity_decode( wp_strip_all_tags( get_the_title( $pid ) ), ENT_QUOTES, 'UTF-8' ),
			'size' => $size,
			'url'  => get_permalink( $pid ),
		);
	}
	$cache[ $slug ] = array_values( $out );
	return $cache[ $slug ];
}

/**
 * Fotos de un tema, repartidas entre sus categorías (una de cada una por turno); sin categorías con fotos, de toda la tienda.
 *
 * @param string $tema   Tema.
 * @param int    $n      Cuántas.
 * @param int    $offset Desplaza la elección para variar entre páginas.
 * @return array[]
 */
function islabeya_pe_fotos( $tema, $n, $offset = 0 ) {
	$lists = array();
	foreach ( islabeya_pe_tema_cats( $tema ) as $slug ) {
		$list = islabeya_pe_fotos_cat( $slug );
		if ( $list ) {
			$lists[] = $list;
		}
	}
	if ( ! $lists ) {
		$lists = array_filter( array( islabeya_pe_fotos_cat( '' ) ) );
	}
	$out  = array();
	$seen = array();
	$i    = 0;
	while ( $lists && $i < 12 && isset( $out[ $n - 1 ] ) === false ) {
		foreach ( $lists as $list ) {
			$f = $list[ ( $i + $offset ) % count( $list ) ];
			if ( empty( $seen[ $f['id'] ] ) && count( $out ) < $n ) {
				$seen[ $f['id'] ] = true;
				$out[]            = $f;
			}
		}
		++$i;
	}
	return $out;
}

/**
 * Desplazamiento estable por página (para que dos guías del mismo tema no repitan fotos).
 *
 * @param array|null $data Contenido.
 * @return int
 */
function islabeya_pe_offset( $data ) {
	return (int) ( crc32( (string) ( $data['slug'] ?? '' ) ) % 5 );
}

/**
 * <img> de una foto con srcset del tema, dimensiones y alt. Solo la de cabecera va con carga prioritaria.
 *
 * @param array  $f     Foto de islabeya_pe_fotos().
 * @param string $sizes Atributo sizes.
 * @param bool   $first Imagen de cabecera (LCP).
 * @return string
 */
function islabeya_pe_img( array $f, $sizes, $first = false ) {
	$attr = array(
		'alt'      => $f['alt'],
		'sizes'    => $sizes,
		'class'    => 'islabeya-pe__img',
		'decoding' => 'async',
		'loading'  => $first ? 'eager' : 'lazy',
	);
	if ( $first ) {
		$attr['fetchpriority'] = 'high';
	}
	return wp_get_attachment_image( $f['id'], $f['size'], false, $attr );
}

/**
 * Coordenadas (lon, lat) de las capitales de provincia, y contorno esquemático de la isla principal.
 *
 * @return array{prov: array, costa: array, label: array}
 */
function islabeya_pe_mapa_datos() {
	return array(
		'prov'  => array(
			'pinar-del-rio'    => array( -83.70, 22.42 ),
			'artemisa'         => array( -82.76, 22.81 ),
			'la-habana'        => array( -82.37, 23.13 ),
			'mayabeque'        => array( -82.15, 22.96 ),
			'matanzas'         => array( -81.58, 23.05 ),
			'villa-clara'      => array( -79.97, 22.41 ),
			'cienfuegos'       => array( -80.45, 22.15 ),
			'sancti-spiritus'  => array( -79.44, 21.93 ),
			'ciego-de-avila'   => array( -78.76, 21.85 ),
			'camaguey'         => array( -77.92, 21.38 ),
			'las-tunas'        => array( -76.95, 20.96 ),
			'holguin'          => array( -76.26, 20.89 ),
			'granma'           => array( -76.65, 20.38 ),
			'santiago-de-cuba' => array( -75.83, 20.02 ),
			'guantanamo'       => array( -75.21, 20.14 ),
		),
		// Posición de la etiqueta: dx, dy, ancla (s=start, m=middle, e=end).
		'label' => array(
			'pinar-del-rio'    => array( 0, 17, 'm' ),
			'artemisa'         => array( -9, 4, 'e' ),
			'la-habana'        => array( -8, -6, 'e' ),
			'mayabeque'        => array( 6, 18, 's' ),
			'matanzas'         => array( 5, -11, 'm' ),
			'villa-clara'      => array( 0, -11, 'm' ),
			'cienfuegos'       => array( -8, 15, 'e' ),
			'sancti-spiritus'  => array( 0, 17, 'm' ),
			'ciego-de-avila'   => array( 5, -11, 's' ),
			'camaguey'         => array( -9, 4, 'e' ),
			'las-tunas'        => array( 0, 19, 'm' ),
			'holguin'          => array( 6, -9, 's' ),
			'granma'           => array( -8, 15, 'e' ),
			'santiago-de-cuba' => array( 0, 18, 'm' ),
			'guantanamo'       => array( 8, -8, 's' ),
		),
		'costa' => array(
			array( -84.95, 21.90 ),
			array( -84.40, 22.20 ),
			array( -83.70, 22.75 ),
			array( -83.00, 22.98 ),
			array( -82.40, 23.12 ),
			array( -81.60, 23.12 ),
			array( -80.80, 23.10 ),
			array( -80.10, 22.95 ),
			array( -79.40, 22.70 ),
			array( -78.60, 22.45 ),
			array( -78.00, 22.10 ),
			array( -77.30, 21.60 ),
			array( -76.50, 21.20 ),
			array( -75.70, 21.00 ),
			array( -74.90, 20.70 ),
			array( -74.40, 20.35 ),
			array( -74.15, 20.20 ),
			array( -74.60, 20.00 ),
			array( -75.30, 19.90 ),
			array( -76.00, 19.95 ),
			array( -76.80, 19.97 ),
			array( -77.40, 19.88 ),
			array( -77.25, 20.30 ),
			array( -77.70, 20.60 ),
			array( -78.00, 20.75 ),
			array( -78.60, 21.45 ),
			array( -79.30, 21.60 ),
			array( -79.90, 21.78 ),
			array( -80.50, 22.05 ),
			array( -81.10, 22.05 ),
			array( -81.80, 22.40 ),
			array( -82.40, 22.60 ),
			array( -83.20, 22.30 ),
			array( -84.20, 21.88 ),
		),
	);
}

/**
 * Mapa esquemático de Cuba con un punto por provincia (las que existen en la taxonomía del tema). Decorativo: la lista
 * de provincias de la guía es el equivalente accesible. La provincia elegida se resalta.
 *
 * @param string $sel Slug de la provincia elegida.
 * @return string SVG.
 */
function islabeya_pe_mapa( $sel = '' ) {
	$d    = islabeya_pe_mapa_datos();
	$k    = 56;
	$cos  = cos( deg2rad( 22 ) );
	$proj = static function ( $p ) use ( $k, $cos ) {
		return array( round( ( $p[0] + 85.2 ) * $cos * $k + 20, 1 ), round( ( 23.5 - $p[1] ) * $k + 22, 1 ) );
	};
	$pts  = array_map( $proj, $d['costa'] );
	$n    = count( $pts );
	$mid  = static function ( $a, $b ) {
		return round( ( $a[0] + $b[0] ) / 2, 1 ) . ' ' . round( ( $a[1] + $b[1] ) / 2, 1 );
	};
	$path = 'M' . $mid( $pts[ $n - 1 ], $pts[0] );
	for ( $i = 0; $i < $n; $i++ ) {
		$path .= ' Q' . $pts[ $i ][0] . ' ' . $pts[ $i ][1] . ' ' . $mid( $pts[ $i ], $pts[ ( $i + 1 ) % $n ] );
	}
	$names = function_exists( 'islabeya_disp_provincias' ) ? islabeya_disp_provincias() : array();
	$svg   = '<svg class="islabeya-pe__mapsvg" viewBox="0 0 660 246" width="660" height="246" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">';
	$svg  .= '<path class="islabeya-pe__land" d="' . esc_attr( $path ) . ' Z"/>';
	foreach ( $d['prov'] as $slug => $ll ) {
		if ( ! isset( $names[ $slug ] ) ) {
			continue;
		}
		$p    = $proj( $ll );
		$l    = $d['label'][ $slug ];
		$cls  = 'islabeya-pe__dot' . ( $sel === $slug ? ' is-sel' : '' );
		$svg .= '<g class="' . $cls . '"><circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="5"/>';
		$svg .= '<text x="' . ( $p[0] + $l[0] ) . '" y="' . ( $p[1] + $l[1] ) . '" text-anchor="' . ( 'm' === $l[2] ? 'middle' : ( 'e' === $l[2] ? 'end' : 'start' ) ) . '">' . esc_html( $names[ $slug ] ) . '</text></g>';
	}
	return $svg . '</svg>';
}
