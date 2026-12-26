<?php
/**
 * Páginas «comprar [categoría] en [provincia]» generadas por código (sin entradas): `/comprar/<categoria>/<provincia>/`.
 * Son el listado de la categoría filtrado con el índice `entrega_en` (inc/disponibilidad.php), con título, meta y H1
 * propios y una introducción con datos calculados. Solo se indexan (y entran en el mapa) con al menos
 * ISLABEYA_CP_MIN productos comprables; las piezas de consulta (Sako) no cuentan. Ver docs/pasos-categoria-provincia.md.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_CP_BASE = 'comprar';
const ISLABEYA_CP_MIN  = 3;

/**
 * Mínimo de productos comprables para indexar una combinación (filtro `islabeya_cp_min`).
 *
 * @return int
 */
function islabeya_cp_min() {
	return max( 1, (int) apply_filters( 'islabeya_cp_min', ISLABEYA_CP_MIN ) );
}

/*
 * ---------- URL ----------
 */

/**
 * Reglas de reescritura (el flush lo hace la migración `kits_t5`).
 */
function islabeya_cp_rewrite() {
	add_rewrite_rule( '^' . ISLABEYA_CP_BASE . '/([^/]+)/([^/]+)/page/([0-9]+)/?$', 'index.php?product_cat=$matches[1]&islabeya_cp=$matches[2]&paged=$matches[3]', 'top' );
	add_rewrite_rule( '^' . ISLABEYA_CP_BASE . '/([^/]+)/([^/]+)/?$', 'index.php?product_cat=$matches[1]&islabeya_cp=$matches[2]', 'top' );
}
add_action( 'init', 'islabeya_cp_rewrite', 20 );

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'islabeya_cp';
		return $vars;
	}
);

/**
 * URL de una combinación.
 *
 * @param string $cat_slug  Slug de la categoría.
 * @param string $prov_slug Slug de la provincia.
 * @return string
 */
function islabeya_cp_url( $cat_slug, $prov_slug ) {
	return user_trailingslashit( home_url( '/' . ISLABEYA_CP_BASE . '/' . rawurlencode( $cat_slug ) . '/' . rawurlencode( $prov_slug ) ) );
}

/**
 * Slug de provincia de la URL si es una provincia raíz exacta; '' si no hay o no es válida.
 *
 * @return string
 */
function islabeya_cp_slug() {
	$slug = (string) get_query_var( 'islabeya_cp' );
	$term = '' !== $slug ? islabeya_disp_provincia_slug_valida( $slug ) : null;
	return $term && $term->slug === $slug ? $slug : '';
}

/**
 * ¿La página actual es una combinación categoría × provincia?
 *
 * @return bool
 */
function islabeya_cp_is() {
	return is_tax( 'product_cat' ) && '' !== islabeya_cp_slug();
}

/**
 * Combinación inválida (provincia desconocida, municipio, mayúsculas, categoría inexistente): 404.
 */
function islabeya_cp_validate() {
	if ( '' === (string) get_query_var( 'islabeya_cp' ) || is_404() ) {
		return;
	}
	$term = get_queried_object();
	if ( '' === islabeya_cp_slug() || ! $term instanceof WP_Term || get_query_var( 'product_cat' ) !== $term->slug ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}
}
add_action( 'wp', 'islabeya_cp_validate' );

/*
 * ---------- Datos reales ----------
 */

/**
 * IDs de productos publicados y visibles en el catálogo de una categoría (con sus hijas).
 *
 * @param int   $cat_id Categoría.
 * @param array $extra  Criterios de taxonomía adicionales.
 * @param int   $limit  Máximo (-1 = todos).
 * @return int[]
 */
function islabeya_cp_ids( $cat_id, array $extra = array(), $limit = -1 ) {
	$vis  = wc_get_product_visibility_term_ids();
	$excl = array_filter( array( $vis['exclude-from-catalog'] ?? 0 ) );
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$excl[] = $vis['outofstock'] ?? 0;
	}
	$tax = array_merge(
		array(
			array(
				'taxonomy'         => 'product_cat',
				'field'            => 'term_id',
				'terms'            => (int) $cat_id,
				'include_children' => true,
			),
		),
		$extra
	);
	if ( array_filter( $excl ) ) {
		$tax[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array_values( array_filter( $excl ) ),
			'operator' => 'NOT IN',
		);
	}
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => $limit, // phpcs:ignore WordPress.WP.PostsPerPage -- recuento del catálogo, en caché.
				'no_found_rows'  => true,
				'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery -- mismo criterio que el listado.
			)
		)
	);
}

/**
 * Recuento por categoría y provincia: comprables (índice de la provincia o `todas`), tiendas distintas y piezas de
 * consulta (que no cuentan). En caché con la versión del catálogo.
 *
 * @param bool $rebuild true: ignora la caché.
 * @return array<int,array{consulta:int,prov:array<string,array{n:int,stores:int}>}> Por término de categoría.
 */
function islabeya_cp_matrix( $rebuild = false ) {
	global $wpdb;
	$ver   = islabeya_catalog_version();
	$cache = $rebuild ? false : get_transient( 'islabeya_cp_matrix' );
	if ( is_array( $cache ) && ( $cache['v'] ?? 0 ) === $ver ) {
		return $cache['m'];
	}
	$provs = array_keys( islabeya_disp_provincias() );
	$cats  = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	$m     = array();
	foreach ( is_wp_error( $cats ) ? array() : $cats as $cat_id ) {
		$ids = islabeya_cp_ids( $cat_id );
		if ( ! $ids ) {
			continue;
		}
		$authors = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- recuento en caché; marcadores %d.
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_author FROM {$wpdb->posts} WHERE ID IN (" . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', $ids ) ) as $row ) {
			$authors[ (int) $row->ID ] = (int) $row->post_author;
		}
		$by_prod = array();
		foreach ( wp_get_object_terms( $ids, 'entrega_en', array( 'fields' => 'all_with_object_id' ) ) as $t ) {
			$by_prod[ (int) $t->object_id ][] = $t->slug;
		}
		$row = array(
			'consulta' => 0,
			'prov'     => array(),
		);
		foreach ( $by_prod as $pid => $slugs ) {
			if ( in_array( 'consultar', $slugs, true ) ) {
				++$row['consulta'];
				continue;
			}
			foreach ( in_array( 'todas', $slugs, true ) ? $provs : $slugs as $slug ) {
				$row['prov'][ $slug ]['ids'][ $authors[ $pid ] ?? 0 ] = 1;
				$row['prov'][ $slug ]['n']                            = ( $row['prov'][ $slug ]['n'] ?? 0 ) + 1;
			}
		}
		foreach ( $row['prov'] as $slug => $s ) {
			$row['prov'][ $slug ] = array(
				'n'      => $s['n'],
				'stores' => count( $s['ids'] ),
			);
		}
		$m[ (int) $cat_id ] = $row;
	}
	set_transient(
		'islabeya_cp_matrix',
		array(
			'v' => $ver,
			'm' => $m,
		),
		12 * HOUR_IN_SECONDS
	);
	return $m;
}

/**
 * Datos de una combinación.
 *
 * @param int    $cat_id    Categoría.
 * @param string $prov_slug Provincia.
 * @return array{n:int,stores:int,consulta:int}
 */
function islabeya_cp_stats( $cat_id, $prov_slug ) {
	$row = islabeya_cp_matrix()[ (int) $cat_id ] ?? array();
	return array(
		'n'        => $row['prov'][ $prov_slug ]['n'] ?? 0,
		'stores'   => $row['prov'][ $prov_slug ]['stores'] ?? 0,
		'consulta' => $row['consulta'] ?? 0,
	);
}

/**
 * ¿Se indexa la combinación? (≥ mínimo de comprables).
 *
 * @param int    $cat_id    Categoría.
 * @param string $prov_slug Provincia.
 * @return bool
 */
function islabeya_cp_indexable( $cat_id, $prov_slug ) {
	return islabeya_cp_stats( $cat_id, $prov_slug )['n'] >= islabeya_cp_min();
}

/**
 * Combinaciones indexables.
 *
 * @param int|null $min Mínimo (por defecto el ajuste).
 * @return array<int,array{cat:WP_Term,prov:string,prov_name:string,n:int,url:string}>
 */
function islabeya_cp_combos( $min = null ) {
	$min   = null === $min ? islabeya_cp_min() : max( 1, (int) $min );
	$provs = islabeya_disp_provincias();
	$out   = array();
	// Todas las categorías de una vez: preguntar por cada slug eran decenas de consultas.
	$terms    = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
	$por_slug = is_array( $terms ) ? array_column( $terms, 'term_id', 'slug' ) : array();
	foreach ( islabeya_cp_matrix() as $cat_id => $row ) {
		$term = get_term( $cat_id, 'product_cat' );
		// Sin categoría por defecto ni slugs repetidos entre ramas (la URL solo lleva el slug).
		if ( ! $term instanceof WP_Term || (int) get_option( 'default_product_cat' ) === $cat_id || ( $por_slug[ $term->slug ] ?? 0 ) !== $cat_id ) {
			continue;
		}
		foreach ( $row['prov'] as $slug => $s ) {
			if ( $s['n'] >= $min && isset( $provs[ $slug ] ) ) {
				$out[] = array(
					'cat'       => $term,
					'prov'      => $slug,
					'prov_name' => $provs[ $slug ],
					'n'         => $s['n'],
					'url'       => islabeya_cp_url( $term->slug, $slug ),
				);
			}
		}
	}
	usort( $out, static fn( $a, $b ) => strcoll( $a['cat']->name . $a['prov_name'], $b['cat']->name . $b['prov_name'] ) );
	return $out;
}

/**
 * Formas de entrega de los productos de la combinación (los primeros 200): cuántos se entregan por cada vía.
 * Sin plazos ni costes: solo lo que dice la regla de entrega de cada producto.
 *
 * @param int    $cat_id    Categoría.
 * @param string $prov_slug Provincia.
 * @return array{gratis:int,domicilio:int,recogida:int,total:int}
 */
function islabeya_cp_forms( $cat_id, $prov_slug ) {
	$key   = 'islabeya_cp_f_' . (int) $cat_id . '_' . $prov_slug;
	$ver   = islabeya_catalog_version();
	$cache = get_transient( $key );
	if ( is_array( $cache ) && ( $cache['v'] ?? 0 ) === $ver ) {
		return $cache['f'];
	}
	$prov = islabeya_disp_provincia_slug_valida( $prov_slug );
	$f    = array(
		'gratis'    => 0,
		'domicilio' => 0,
		'recogida'  => 0,
		'total'     => 0,
	);
	// shortcut: 200 productos por combinación, suficiente para los datos de la introducción; subir si el catálogo crece.
	$ids = $prov ? islabeya_cp_ids( $cat_id, array( islabeya_disp_tax_query( $prov_slug ) ), 200 ) : array();
	foreach ( $ids as $id ) {
		$info = islabeya_delivery_info( $id, $prov->term_id );
		++$f['total'];
		if ( in_array( $info['rule'], array( 'R2', 'R3', 'R4' ), true ) ) {
			++$f['gratis'];
			continue;
		}
		// Recogida: en R1 solo si la tienda está en la provincia; en el resto (R2b, R5) siempre.
		$f['recogida']  += ( 'R1' !== $info['rule'] || (int) ( $info['pickup']['provincia_id'] ?? 0 ) === (int) $prov->term_id ) ? 1 : 0;
		$f['domicilio'] += ! empty( $info['domicilio']['disponible'] ) ? 1 : 0;
	}
	set_transient(
		$key,
		array(
			'v' => $ver,
			'f' => $f,
		),
		12 * HOUR_IN_SECONDS
	);
	return $f;
}

/**
 * Contexto de la página actual: categoría, provincia y datos; null si no es una combinación.
 *
 * @return array{cat:WP_Term,prov:WP_Term,stats:array,indexable:bool,url:string}|null
 */
function islabeya_cp_ctx() {
	if ( ! islabeya_cp_is() ) {
		return null;
	}
	$cat   = get_queried_object();
	$slug  = islabeya_cp_slug();
	$stats = islabeya_cp_stats( $cat->term_id, $slug );
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$url   = islabeya_cp_url( $cat->slug, $slug );
	return array(
		'cat'       => $cat,
		'prov'      => islabeya_disp_provincia_slug_valida( $slug ),
		'stats'     => $stats,
		'indexable' => $stats['n'] >= islabeya_cp_min(),
		'url'       => $paged > 1 ? trailingslashit( $url ) . 'page/' . $paged . '/' : $url,
	);
}

/**
 * Texto de introducción de la categoría que revisa el dueño (content/categoria-provincia/<slug>.php). Con cualquier
 * hueco `[VERIFICAR]` no se muestra nada. Marcadores: {categoria} y {provincia}.
 *
 * @param WP_Term $cat  Categoría.
 * @param WP_Term $prov Provincia.
 * @return string[] Párrafos.
 */
function islabeya_cp_text( WP_Term $cat, WP_Term $prov ) {
	$solar = islabeya_energia_term();
	$slug  = $solar && (int) $solar->term_id === (int) $cat->term_id ? 'energia' : $cat->slug; // El texto es de la categoría de energía, cualquiera sea su slug.
	$file  = get_template_directory() . '/content/categoria-provincia/' . sanitize_file_name( $slug ) . '.php';
	$raw   = is_readable( $file ) ? ( static fn( $f ) => include $f )( $file ) : null;
	$list  = is_array( $raw ) && ! empty( $raw['parrafos'] ) ? (array) $raw['parrafos'] : array();
	if ( ! $list || islabeya_pe_scan( $list ) ) {
		return array();
	}
	return array_map(
		static fn( $t ) => strtr(
			(string) $t,
			array(
				'{categoria}' => $cat->name,
				'{provincia}' => $prov->name,
			)
		),
		$list
	);
}

/**
 * Frases de formas de entrega con números (solo las que existen).
 *
 * @param array  $f    Salida de islabeya_cp_forms().
 * @param string $prov Nombre de la provincia.
 * @return string[]
 */
function islabeya_cp_form_lines( array $f, $prov ) {
	$lines = array();
	if ( $f['gratis'] ) {
		/* translators: %d: productos. */
		$lines[] = sprintf( _n( '%d producto con envío gratis a domicilio', '%d productos con envío gratis a domicilio', $f['gratis'], 'temaislabeya' ), $f['gratis'] );
	}
	if ( $f['domicilio'] ) {
		/* translators: %d: productos. */
		$lines[] = sprintf( _n( '%d producto con domicilio desde la tienda', '%d productos con domicilio desde la tienda', $f['domicilio'], 'temaislabeya' ), $f['domicilio'] );
	}
	if ( $f['recogida'] ) {
		/* translators: 1: productos, 2: provincia. */
		$lines[] = sprintf( _n( '%1$d producto con recogida en tienda en %2$s', '%1$d productos con recogida en tienda en %2$s', $f['recogida'], 'temaislabeya' ), $f['recogida'], $prov );
	}
	return $lines;
}

/*
 * ---------- SEO: título, meta, canonical, migas y robots ----------
 */

/**
 * Título, descripción y canonical propios (tipo `category`: reutiliza ItemList y CollectionPage del tema).
 *
 * @param array|null $p Datos de islabeya_seo_page().
 * @return array|null
 */
function islabeya_cp_seo_page( $p ) {
	$c = $p ? islabeya_cp_ctx() : null;
	if ( ! $c ) {
		return $p;
	}
	$n          = $c['stats']['n'];
	$title      = sprintf( /* translators: 1: categoría, 2: provincia. */ __( 'Comprar %1$s en %2$s, Cuba | IslaBeya', 'temaislabeya' ), $c['cat']->name, $c['prov']->name );
	$p['title'] = mb_strlen( $title ) <= 65 ? $title : sprintf( /* translators: 1: categoría, 2: provincia. */ __( 'Comprar %1$s en %2$s | IslaBeya', 'temaislabeya' ), $c['cat']->name, $c['prov']->name );
	if ( $n ) {
		/* translators: %d: productos. */
		$prods = sprintf( _n( '%d producto', '%d productos', $n, 'temaislabeya' ), $n );
		/* translators: %d: tiendas. */
		$tiendas   = sprintf( _n( '%d tienda', '%d tiendas', $c['stats']['stores'], 'temaislabeya' ), $c['stats']['stores'] );
		$lines     = islabeya_cp_form_lines( islabeya_cp_forms( $c['cat']->term_id, $c['prov']->slug ), $c['prov']->name );
		$p['desc'] = islabeya_seo_trim(
			sprintf(
				/* translators: 1: categoría, 2: provincia, 3: productos, 4: tiendas, 5: formas de entrega. */
				__( '%1$s con entrega en %2$s: %3$s de %4$s en IslaBeya. %5$s.', 'temaislabeya' ),
				$c['cat']->name,
				$c['prov']->name,
				$prods,
				$tiendas,
				$lines ? ucfirst( wp_sprintf( '%l', $lines ) ) : __( 'Entrega según el producto', 'temaislabeya' )
			)
		);
	} else {
		$p['desc'] = islabeya_seo_trim( sprintf( /* translators: 1: categoría, 2: provincia. */ __( 'Todavía no hay productos de %1$s con entrega en %2$s en IslaBeya. Mira otras provincias o la categoría completa.', 'temaislabeya' ), $c['cat']->name, $c['prov']->name ) );
	}
	$p['canonical'] = $c['url'];
	return $p;
}
add_filter( 'islabeya_seo_page', 'islabeya_cp_seo_page', 30 );

/**
 * Migas: Inicio › … › categoría › provincia.
 *
 * @param array $crumbs Migas.
 * @param array $p      Datos SEO.
 * @return array
 */
function islabeya_cp_crumbs( $crumbs, $p ) {
	$c = islabeya_cp_ctx();
	if ( $c && 'category' === $p['type'] ) {
		$crumbs[] = array( $c['prov']->name, $c['url'] );
	}
	return $crumbs;
}
add_filter( 'islabeya_seo_crumbs', 'islabeya_cp_crumbs', 10, 2 );

/**
 * ¿Debe llevar noindex? Combinación con menos productos comprables que el mínimo.
 *
 * @return bool
 */
function islabeya_cp_noindex() {
	$c = islabeya_cp_ctx();
	return $c && ! $c['indexable'];
}

add_filter( 'wpseo_robots', static fn( $r ) => islabeya_cp_noindex() ? 'noindex, follow' : $r, 50 );
add_filter( 'wp_robots', static fn( $r ) => islabeya_cp_noindex() ? wp_robots_no_robots( $r ) : $r, 50 );
// Yoast daría la categoría como canonical: aquí manda la propia combinación.
add_filter(
	'wpseo_canonical',
	static function ( $url ) {
		$c = islabeya_cp_ctx();
		return $c ? $c['url'] : $url;
	},
	30
);

/*
 * ---------- Mapa del sitio (solo las indexables) ----------
 */

/**
 * URLs del mapa.
 *
 * @return array<int,array{loc:string}>
 */
function islabeya_cp_sitemap_urls() {
	return array_map( static fn( $c ) => array( 'loc' => $c['url'] ), islabeya_cp_combos() );
}

/**
 * Añade el mapa al índice de Yoast.
 *
 * @param string $appended XML añadido.
 * @return string
 */
function islabeya_cp_yoast_index( $appended ) {
	return islabeya_cp_sitemap_urls() ? $appended . '<sitemap><loc>' . esc_url( home_url( '/categoria-provincia-sitemap.xml' ) ) . '</loc></sitemap>' : $appended;
}
add_filter( 'wpseo_sitemap_index', 'islabeya_cp_yoast_index' );

/**
 * Registra el mapa en Yoast.
 */
function islabeya_cp_yoast_register() {
	global $wpseo_sitemaps;
	if ( isset( $wpseo_sitemaps ) && is_object( $wpseo_sitemaps ) ) {
		$wpseo_sitemaps->register_sitemap( 'categoria-provincia', 'islabeya_cp_yoast_build' );
	}
}
add_action( 'init', 'islabeya_cp_yoast_register', 20 );

/**
 * XML del mapa de Yoast.
 */
function islabeya_cp_yoast_build() {
	global $wpseo_sitemaps;
	$xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
	foreach ( islabeya_cp_sitemap_urls() as $u ) {
		$xml .= '<url><loc>' . esc_url( $u['loc'] ) . '</loc></url>';
	}
	$wpseo_sitemaps->set_sitemap( $xml . '</urlset>' );
}
add_action( 'wpseo_do_sitemap_categoria-provincia', 'islabeya_cp_yoast_build' );

/**
 * Proveedor en wp_sitemaps (solo sin Yoast).
 *
 * @param WP_Sitemaps $sitemaps Mapas del núcleo.
 */
function islabeya_cp_register_core( $sitemaps ) {
	if ( ! islabeya_seo_has_yoast() && class_exists( 'Islabeya_CP_Sitemap_Provider' ) ) {
		$sitemaps->registry->add_provider( 'comprar', new Islabeya_CP_Sitemap_Provider() );
	}
}
add_action( 'wp_sitemaps_init', 'islabeya_cp_register_core' );

/*
 * ---------- Migración ----------
 */

/**
 * Paso `kits_t5`: vacía la caché de recuentos y refresca las reglas de reescritura si falta la de /comprar/.
 * Idempotente.
 *
 * @return bool true al terminar.
 */
function islabeya_kits_t5_step() {
	delete_transient( 'islabeya_cp_matrix' );
	$rules = get_option( 'rewrite_rules' );
	if ( ! is_array( $rules ) || ! isset( $rules[ '^' . ISLABEYA_CP_BASE . '/([^/]+)/([^/]+)/?$' ] ) ) {
		flush_rewrite_rules( false );
	}
	return true;
}
