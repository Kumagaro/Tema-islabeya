<?php
/**
 * Catálogo: porcentaje de descuento guardado en el producto y filtros, orden y números de los listados.
 *
 * Porcentaje de descuento vigente (_islabeya_discount_pct, int 0–100). Lo usan el "Hasta X%" de la portada
 * y el orden "Mayor descuento" de los listados.
 * - Se recalcula al guardar el producto o una de sus variaciones (en ese caso, el del producto padre).
 * - Ofertas programadas: una acción de Action Scheduler en la fecha exacta de inicio y de fin de la oferta
 *   (el cron de WooCommerce solo pasa una vez al día).
 * - Relleno inicial por lotes: paso "discount_pct" de inc/migrations.php.
 *
 * Listados (T036): filtros y orden por GET, números por bloque y noindex. Parámetros (DT-10): envio=gratis,
 * oferta=1, marca={slug}, precio={tramo}, categoria={slug} y orderby=rel|price|price-desc|discount.
 * "price" y "price-desc" los ordena WooCommerce.
 *
 * @see DT-10, DT-21, RF-213, DV-11, DV-21, ACLARAR-126, T035, T036
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_DISCOUNT_META = '_islabeya_discount_pct';

/**
 * Recalcula y guarda el porcentaje de un producto (padre, si se pasa una variación) y programa sus cambios.
 *
 * @param int $product_id Producto o variación.
 * @return int Porcentaje guardado.
 */
function islabeya_update_discount_pct( $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return 0;
	}
	if ( $product->get_parent_id() ) {
		$product = wc_get_product( $product->get_parent_id() );
	}
	$pct = islabeya_product_discount_pct( $product );
	update_post_meta( $product->get_id(), ISLABEYA_DISCOUNT_META, $pct );
	islabeya_schedule_discount_refresh( $product );
	return $pct;
}

/**
 * Programa el recálculo en las fechas futuras de inicio y fin de oferta del producto y de sus variaciones.
 *
 * @param WC_Product $product Producto padre.
 */
function islabeya_schedule_discount_refresh( $product ) {
	if ( ! function_exists( 'as_schedule_single_action' ) ) {
		return;
	}
	$args = array( $product->get_id() );
	as_unschedule_all_actions( 'islabeya_refresh_discount', $args, 'islabeya' );
	$items = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : array( $product );
	$times = array();
	foreach ( $items as $item ) {
		foreach ( array( $item->get_date_on_sale_from( 'edit' ), $item->get_date_on_sale_to( 'edit' ) ) as $date ) {
			if ( $date && $date->getTimestamp() > time() ) {
				$times[] = $date->getTimestamp() + 1; // Un segundo después, cuando is_on_sale() ya cambió.
			}
		}
	}
	foreach ( array_unique( $times ) as $time ) {
		as_schedule_single_action( $time, 'islabeya_refresh_discount', $args, 'islabeya' );
	}
}

/**
 * Acción programada: recalcula el porcentaje cuando empieza o termina una oferta.
 *
 * @param int $product_id Producto padre.
 */
function islabeya_refresh_discount( $product_id ) {
	islabeya_update_discount_pct( (int) $product_id );
}
add_action( 'islabeya_refresh_discount', 'islabeya_refresh_discount' );

/**
 * Al guardar un producto o una variación por cualquier vía (admin, Dokan, API, importación).
 *
 * @param WC_Product $product Producto guardado.
 */
function islabeya_discount_on_save( $product ) {
	islabeya_update_discount_pct( $product->get_id() );
}
add_action( 'woocommerce_after_product_object_save', 'islabeya_discount_on_save' );

/**
 * Paso de migración: rellena por lotes los productos que aún no tienen el porcentaje (DT-21). Idempotente.
 *
 * @return bool true: no quedan productos por rellenar.
 */
function islabeya_migrate_discount_pct() {
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage -- lote de migración (DT-21).
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- migración por lotes, una sola vez.
				array(
					'key'     => ISLABEYA_DISCOUNT_META,
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		islabeya_update_discount_pct( $id );
	}
	return count( $ids ) < 200;
}

/*
 * ---------- Listados: filtros y orden ----------
 */

const ISLABEYA_LISTING_SORTS  = array( 'rel', 'price', 'price-desc', 'discount' );
const ISLABEYA_LISTING_PARAMS = array( 'envio', 'recogida', 'consulta', 'oferta', 'entrega', 'marca', 'precio', 'categoria', 'orderby', 'min_price', 'max_price', 'rating_filter', 'paged' );
// Tramos de DV-21: mínimo incluido y máximo excluido (0 = sin máximo), sobre min_price.
const ISLABEYA_PRICE_RANGES = array(
	'0-50'     => array( 0, 50 ),
	'50-100'   => array( 50, 100 ),
	'100-500'  => array( 100, 500 ),
	'500-1000' => array( 500, 1000 ),
	'1000-'    => array( 1000, 0 ),
);
// Máximo de productos que se cuentan por bloque (RF-213.CA4).
const ISLABEYA_COUNTS_CAP = 5000;

/**
 * ¿Es una consulta de listado de productos (tienda, categoría, marca, etiqueta o búsqueda de productos)?
 *
 * @param WP_Query $q Consulta.
 * @return bool
 */
function islabeya_is_listing_query( $q ) {
	if ( $q->is_search() ) {
		return 'product' === $q->get( 'post_type' );
	}
	return $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) || islabeya_is_store_query( $q );
}

/**
 * Variable de consulta de la tienda de Dokan (la base de su URL: "store" o "tienda").
 *
 * @return string
 */
function islabeya_store_query_var() {
	return function_exists( 'dokan_get_option' ) ? (string) dokan_get_option( 'custom_store_url', 'dokan_general', 'store' ) : '';
}

/**
 * ¿Es la consulta principal de la tienda de un vendedor (sin sus subpáginas de valoraciones o condiciones)?
 *
 * @param WP_Query $q Consulta.
 * @return bool
 */
function islabeya_is_store_query( $q ) {
	$var = islabeya_store_query_var();
	return $var && $q->is_main_query() && $q->get( $var ) && ! $q->get( 'store_review' ) && ! $q->get( 'toc' );
}

/**
 * Vendedor de la tienda que se está viendo (RF-213.CA5).
 *
 * @return WP_User|null
 */
function islabeya_listing_vendor() {
	global $wp_query;
	if ( ! $wp_query instanceof WP_Query || ! islabeya_is_store_query( $wp_query ) ) {
		return null;
	}
	$user = get_user_by( 'slug', (string) $wp_query->get( islabeya_store_query_var() ) );
	return $user ? $user : null;
}

/**
 * ¿La página actual es un listado?
 *
 * @return bool
 */
function islabeya_is_listing() {
	global $wp_query;
	return ! is_admin() && $wp_query instanceof WP_Query && islabeya_is_listing_query( $wp_query );
}

/**
 * Filtros y orden pedidos por GET, validados. Los valores desconocidos se ignoran.
 *
 * @return array{envio:bool,oferta:bool,marca:string,precio:string,categoria:string,orderby:string}
 */
function islabeya_listing_filters() {
	$get = static function ( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- filtros públicos por GET (RF-213.CA3), sin efectos.
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	};
	$f   = array(
		'envio'     => 'gratis' === $get( 'envio' ),
		'recogida'  => '1' === $get( 'recogida' ),
		'consulta'  => '1' === $get( 'consulta' ),
		'oferta'    => '1' === $get( 'oferta' ),
		'marca'     => sanitize_title( $get( 'marca' ) ),
		'precio'    => isset( ISLABEYA_PRICE_RANGES[ $get( 'precio' ) ] ) ? $get( 'precio' ) : '',
		'categoria' => sanitize_title( $get( 'categoria' ) ),
		'entrega'   => '',
		'orderby'   => in_array( $get( 'orderby' ), ISLABEYA_LISTING_SORTS, true ) ? $get( 'orderby' ) : 'rel',
	);
	if ( $f['marca'] && ( ! taxonomy_exists( 'product_brand' ) || ! term_exists( $f['marca'], 'product_brand' ) ) ) {
		$f['marca'] = '';
	}
	if ( $f['categoria'] && ! term_exists( $f['categoria'], 'product_cat' ) ) {
		$f['categoria'] = '';
	}
	$prov         = islabeya_disp_provincia_slug_valida( $get( 'entrega' ) ? $get( 'entrega' ) : (string) get_query_var( 'islabeya_cp' ) ); // La ruta /comprar/<categoria>/<provincia>/ filtra igual. Solo provincias raíz: un municipio o un valor desconocido se ignora.
	$f['entrega'] = $prov ? $prov->slug : '';
	return $f;
}

/**
 * ¿La URL actual lleva algún parámetro de filtro u orden (aunque no sea válido)?
 *
 * @return bool
 */
function islabeya_listing_has_params() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo se mira si existen.
	$keys = array_keys( $_GET );
	return (bool) array_intersect( ISLABEYA_LISTING_PARAMS, $keys ) || (bool) preg_grep( '/^(filter_|query_type_)/', $keys );
}

/**
 * Añade a una consulta los filtros del listado.
 *
 * @param WP_Query $q Consulta.
 * @param array    $f Filtros de islabeya_listing_filters().
 */
function islabeya_apply_listing_filters( $q, $f ) {
	$tax = array_filter( (array) $q->get( 'tax_query' ) );
	if ( ! empty( $f['marca'] ) ) {
		$tax[] = array(
			'taxonomy' => 'product_brand',
			'field'    => 'slug',
			'terms'    => $f['marca'],
		);
	}
	if ( ! empty( $f['categoria'] ) ) {
		$tax[] = array(
			'taxonomy'         => 'product_cat',
			'field'            => 'slug',
			'terms'            => $f['categoria'],
			'include_children' => true,
		);
	}
	if ( ! empty( $f['entrega'] ) ) {
		$tax[] = islabeya_disp_tax_query( $f['entrega'], ! empty( $f['consulta'] ) );
	}
	if ( $tax ) {
		$q->set( 'tax_query', $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery -- filtro de listado (DT-10).
	}
	// «Envío gratis», «Recogida en tienda» y «A consultar» son tipos excluyentes entre sí: marcados varios, se suman (O).
	$tipos = array();
	$hay   = false;
	foreach ( array(
		'envio'    => 'gratis',
		'recogida' => 'recogida',
		'consulta' => 'consulta',
	) as $param => $tipo ) {
		if ( ! empty( $f[ $param ] ) ) {
			$hay   = true;
			$tipos = array_merge( $tipos, islabeya_delivery_type_ids( $tipo ) );
		}
	}
	if ( $hay ) { // post__in en vez de meta_query: los `!=`/NOT EXISTS combinados no escalan.
		$in    = array_filter( (array) $q->get( 'post__in' ) );
		$tipos = $in ? array_intersect( $in, $tipos ) : $tipos;
		$q->set( 'post__in', $tipos ? array_values( array_unique( $tipos ) ) : array( 0 ) );
	}
	if ( ! empty( $f['oferta'] ) ) {
		$ids = wc_get_product_ids_on_sale();
		$in  = array_filter( (array) $q->get( 'post__in' ) );
		$ids = $in ? array_intersect( $in, $ids ) : $ids;
		$q->set( 'post__in', $ids ? array_values( $ids ) : array( 0 ) );
	}
	if ( ! empty( $f['precio'] ) ) {
		$q->set( 'islabeya_price', ISLABEYA_PRICE_RANGES[ $f['precio'] ] );
	}
}

/**
 * Aplica filtros y orden a la consulta principal de los listados y a las consultas con `islabeya_filters`
 * (las de los números). Va después de WooCommerce (prioridad 10), que ya ha puesto su tax_query y su orden.
 *
 * @param WP_Query $q Consulta.
 */
function islabeya_listing_pre_get_posts( $q ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	if ( $q->is_main_query() ) {
		if ( ! islabeya_is_listing_query( $q ) ) {
			return;
		}
		$f = islabeya_listing_filters();
		islabeya_apply_listing_filters( $q, $f );
		if ( islabeya_is_store_query( $q ) ) {
			// Tienda del vendedor: WooCommerce no ordena esta consulta (la monta Dokan), así que todo el orden es
			// nuestro; en "Más relevantes" van primero los destacados del propio vendedor (ACLARAR-54).
			$q->set( 'orderby', 'menu_order title' );
			$q->set( 'order', 'ASC' );
			$q->set( 'islabeya_sort', $f['orderby'] );
			$q->set( 'islabeya_vendor_featured', true );
			return;
		}
		if ( 'rel' === $f['orderby'] || 'discount' === $f['orderby'] ) {
			// WooCommerce no conoce estos valores: orden base por defecto, y el nuestro delante (posts_clauses).
			$q->set( 'orderby', 'menu_order title' ); // También en la búsqueda: la REF lista en el orden del catálogo, no por relevancia.
			$q->set( 'order', 'ASC' );
			$q->set( 'islabeya_sort', $f['orderby'] );
		}
		return;
	}
	$f = $q->get( 'islabeya_filters' );
	if ( is_array( $f ) && $f ) {
		islabeya_apply_listing_filters( $q, $f );
	}
}
add_action( 'pre_get_posts', 'islabeya_listing_pre_get_posts', 20 );

/**
 * SQL que WP_Query no sabe hacer: tramo de precio (tabla de búsqueda de WooCommerce), destacados primero
 * ("Más relevantes") y "Mayor descuento" (los productos sin el metadato van al final).
 *
 * @param array    $clauses Partes de la consulta.
 * @param WP_Query $q       Consulta.
 * @return array
 */
function islabeya_listing_clauses( $clauses, $q ) {
	global $wpdb;
	$range = $q->get( 'islabeya_price' );
	if ( is_array( $range ) ) {
		$clauses['join']  .= " INNER JOIN {$wpdb->wc_product_meta_lookup} islabeya_pl ON {$wpdb->posts}.ID = islabeya_pl.product_id ";
		$clauses['where'] .= $range[1]
			? $wpdb->prepare( ' AND islabeya_pl.min_price >= %f AND islabeya_pl.min_price < %f ', $range[0], $range[1] )
			: $wpdb->prepare( ' AND islabeya_pl.min_price >= %f ', $range[0] );
	}
	$sort  = $q->get( 'islabeya_sort' );
	$first = '';
	if ( 'discount' === $sort ) {
		$clauses['join'] .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} islabeya_dp ON {$wpdb->posts}.ID = islabeya_dp.post_id AND islabeya_dp.meta_key = %s ", ISLABEYA_DISCOUNT_META );
		$first            = 'CAST(islabeya_dp.meta_value AS UNSIGNED) DESC';
	} elseif ( 'price' === $sort || 'price-desc' === $sort ) {
		// Solo en la tienda del vendedor (en el resto ordena WooCommerce): como WooCommerce, mínimo al subir y máximo al bajar.
		$clauses['join'] .= " LEFT JOIN {$wpdb->wc_product_meta_lookup} islabeya_po ON {$wpdb->posts}.ID = islabeya_po.product_id ";
		$first            = 'price' === $sort ? 'islabeya_po.min_price ASC' : 'islabeya_po.max_price DESC';
	} elseif ( 'rel' === $sort && $q->get( 'islabeya_vendor_featured' ) ) {
		$clauses['join'] .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} islabeya_vf ON {$wpdb->posts}.ID = islabeya_vf.post_id AND islabeya_vf.meta_key = %s AND islabeya_vf.meta_value = 'yes' ", ISLABEYA_VENDOR_FEATURED_META );
		$first            = 'islabeya_vf.post_id IS NULL ASC';
	} elseif ( 'rel' === $sort ) {
		$featured = wc_get_product_visibility_term_ids()['featured'] ?? 0;
		if ( $featured ) {
			$clauses['join'] .= $wpdb->prepare( " LEFT JOIN {$wpdb->term_relationships} islabeya_ft ON {$wpdb->posts}.ID = islabeya_ft.object_id AND islabeya_ft.term_taxonomy_id = %d ", $featured );
			$first            = 'islabeya_ft.object_id IS NULL ASC';
		}
	}
	if ( $first ) {
		$clauses['orderby'] = $first . ( $clauses['orderby'] ? ', ' . $clauses['orderby'] : '' );
	}
	return $clauses;
}
add_filter( 'posts_clauses', 'islabeya_listing_clauses', 20, 2 );

/**
 * ¿Va con noindex? Listados con filtros u orden y el archivo nativo de `provincia` (solo envío gratis a esa provincia;
 * la entrada por provincia es `?entrega=`).
 *
 * @return bool
 */
function islabeya_listing_noindex() {
	return ( islabeya_is_listing() && islabeya_listing_has_params() ) || is_tax( 'provincia' );
}

/**
 * URLs filtradas u ordenadas: noindex, follow (spec 002, RF-103).
 *
 * @param string $robots Valor de Yoast.
 * @return string
 */
function islabeya_listing_wpseo_robots( $robots ) {
	return islabeya_listing_noindex() ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'islabeya_listing_wpseo_robots' );

/**
 * Lo mismo sin Yoast (núcleo de WordPress; con Yoast activo esta salida no se imprime).
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_listing_wp_robots( $robots ) {
	if ( islabeya_listing_noindex() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'], $robots['nofollow'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'islabeya_listing_wp_robots' );

/*
 * ---------- Números de los bloques (ACLARAR-126): el listado actual sin el filtro del propio bloque ----------
 */

/**
 * Versión del catálogo para la clave de la caché de números. Sube al guardar un producto, al cambiar su estado
 * y cuando empieza o termina una oferta.
 *
 * @return int
 */
function islabeya_catalog_version() {
	return (int) get_option( 'islabeya_catalog_version', 1 );
}

/**
 * Sube la versión del catálogo (una vez por petición).
 */
function islabeya_bump_catalog_version() {
	static $done = false;
	if ( ! $done ) {
		$done = true;
		update_option( 'islabeya_catalog_version', islabeya_catalog_version() + 1, true );
	}
}
add_action( 'woocommerce_after_product_object_save', 'islabeya_bump_catalog_version' );
add_action( 'woocommerce_scheduled_sales', 'islabeya_bump_catalog_version' );
add_action( 'islabeya_refresh_discount', 'islabeya_bump_catalog_version' );

/**
 * Cambio de estado de un producto (publicar, despublicar, papelera).
 *
 * @param string  $new_status Estado nuevo.
 * @param string  $old_status Estado anterior.
 * @param WP_Post $post       Entrada.
 */
function islabeya_bump_catalog_on_status( $new_status, $old_status, $post ) {
	if ( $new_status !== $old_status && 'product' === $post->post_type ) {
		islabeya_bump_catalog_version();
	}
}
add_action( 'transition_post_status', 'islabeya_bump_catalog_on_status', 10, 3 );

/**
 * Contexto fijo del listado actual: búsqueda, término del archivo y vendedor de la tienda.
 *
 * @return array{s:string,taxonomy:string,term:int,author:int}
 */
function islabeya_listing_context() {
	$term   = is_tax( get_object_taxonomies( 'product' ) ) ? get_queried_object() : null;
	$vendor = islabeya_listing_vendor();
	return array(
		's'        => is_search() ? get_search_query( false ) : '',
		'taxonomy' => $term instanceof WP_Term ? $term->taxonomy : '',
		'term'     => $term instanceof WP_Term ? (int) $term->term_id : 0,
		'author'   => $vendor ? (int) $vendor->ID : 0,
	);
}

/**
 * IDs de los productos visibles de un contexto con unos filtros (hasta ISLABEYA_COUNTS_CAP).
 *
 * @param array $ctx Contexto de islabeya_listing_context(); taxonomy vacío = sin término.
 * @param array $f   Filtros.
 * @return int[]
 */
function islabeya_listing_ids( $ctx, $f ) {
	$vis = wc_get_product_visibility_term_ids();
	$not = array( $ctx['s'] ? $vis['exclude-from-search'] : $vis['exclude-from-catalog'] );
	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$not[] = $vis['outofstock'];
	}
	$tax = array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_taxonomy_id',
			'terms'    => array_filter( $not ),
			'operator' => 'NOT IN',
		),
	);
	if ( $ctx['taxonomy'] ) {
		$tax[] = array(
			'taxonomy'         => $ctx['taxonomy'],
			'terms'            => $ctx['term'],
			'include_children' => true,
		);
	}
	$args = array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'fields'                 => 'ids',
		'posts_per_page'         => ISLABEYA_COUNTS_CAP,
		'orderby'                => 'none',
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
		'tax_query'              => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery -- números de los filtros, con caché.
		'islabeya_filters'       => $f,
	);
	if ( $ctx['s'] ) {
		$args['s'] = $ctx['s'];
	}
	if ( ! empty( $ctx['author'] ) ) {
		$args['author'] = $ctx['author'];
	}
	return array_map( 'intval', ( new WP_Query( $args ) )->posts );
}

/**
 * Productos por término (los padres cuentan los de sus hijas, sin repetir).
 *
 * @param int[]  $ids      Productos.
 * @param string $taxonomy Taxonomía.
 * @return array<int,int> term_id => número.
 */
function islabeya_term_counts( $ids, $taxonomy ) {
	global $wpdb;
	if ( ! $ids ) {
		return array();
	}
	$in = implode( ',', array_map( 'absint', $ids ) );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- agregado con caché (DT-10); $in son enteros.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT tt.term_id, tr.object_id FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy = %s AND tr.object_id IN ($in)",
			$taxonomy
		)
	);
	// phpcs:enable
	$up   = array();
	$sets = array();
	foreach ( $rows as $row ) {
		$term = (int) $row->term_id;
		if ( ! isset( $up[ $term ] ) ) {
			$up[ $term ] = array_merge( array( $term ), get_ancestors( $term, $taxonomy, 'taxonomy' ) );
		}
		foreach ( $up[ $term ] as $t ) {
			$sets[ $t ][ (int) $row->object_id ] = true;
		}
	}
	return array_map( 'count', $sets );
}

/**
 * Productos por tramo de precio (sobre min_price; los productos sin precio no cuentan).
 *
 * @param int[] $ids Productos.
 * @return array<string,int> tramo => número.
 */
function islabeya_price_counts( $ids ) {
	global $wpdb;
	if ( ! $ids ) {
		return array();
	}
	$case = 'CASE';
	foreach ( ISLABEYA_PRICE_RANGES as $key => $range ) {
		$case .= $range[1]
			? $wpdb->prepare( ' WHEN min_price < %f THEN %s', $range[1], $key )
			: $wpdb->prepare( ' ELSE %s', $key );
	}
	$case .= ' END';
	$in    = implode( ',', array_map( 'absint', $ids ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $case preparado y $in enteros.
	$rows = $wpdb->get_results( "SELECT {$case} AS r, COUNT(*) AS n FROM {$wpdb->wc_product_meta_lookup} WHERE min_price IS NOT NULL AND product_id IN ($in) GROUP BY r" );
	return array_map( 'intval', wp_list_pluck( $rows, 'n', 'r' ) );
}

/**
 * Productos por provincia (slug => n) de unos IDs: los de la provincia más los de `todas`.
 *
 * @param int[] $ids Productos.
 * @return array<string,int>
 */
function islabeya_entrega_counts( $ids ) {
	$by_term = islabeya_term_counts( $ids, 'entrega_en' );
	$todas   = get_term_by( 'slug', 'todas', 'entrega_en' );
	$base    = $todas ? ( $by_term[ $todas->term_id ] ?? 0 ) : 0;
	$out     = array();
	foreach ( islabeya_disp_provincias() as $slug => $name ) {
		$t            = get_term_by( 'slug', $slug, 'entrega_en' );
		$out[ $slug ] = $base + ( $t ? ( $by_term[ $t->term_id ] ?? 0 ) : 0 );
	}
	return $out;
}

/**
 * Productos por tipo de entrega (envio, recogida, consulta) en el listado actual sin los filtros de tipo: cada uno cuenta
 * lo que mostraría marcado solo.
 *
 * @param array $ctx Contexto.
 * @param array $f   Filtros.
 * @return array<string,int>
 */
function islabeya_tipo_counts( $ctx, $f ) {
	$off = array(
		'envio'    => false,
		'recogida' => false,
		'consulta' => false,
	);
	$out = array();
	foreach ( array_keys( $off ) as $tipo ) {
		$out[ $tipo ] = count( islabeya_listing_ids( $ctx, array_merge( $f, $off, array( $tipo => true ) ) ) );
	}
	return $out;
}

/**
 * Números de los bloques del panel para el listado actual, con caché por versión del catálogo.
 * Las búsquedas no se guardan: cada texto daría una entrada nueva en la tabla de opciones.
 *
 * @return array{all:int,entrega:array<string,int>,tipos:array<string,int>,cats:array<int,int>,brands:array<int,int>,prices:array<string,int>}
 */
function islabeya_listing_counts() {
	$ctx = islabeya_listing_context();
	$f   = islabeya_listing_filters();
	unset( $f['orderby'] );
	$key = 'islabeya_counts_' . md5( wp_json_encode( array( $ctx, $f, islabeya_catalog_version() ) ) );
	if ( ! $ctx['s'] ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
	}
	$without   = static function ( $taxonomy ) use ( $ctx ) {
		return $taxonomy === $ctx['taxonomy'] ? array_merge(
			$ctx,
			array(
				'taxonomy' => '',
				'term'     => 0,
			)
		) : $ctx;
	};
	$cat_ids   = islabeya_listing_ids( $without( 'product_cat' ), array_merge( $f, array( 'categoria' => '' ) ) );
	$brand_ids = taxonomy_exists( 'product_brand' ) ? islabeya_listing_ids( $without( 'product_brand' ), array_merge( $f, array( 'marca' => '' ) ) ) : array();
	$ent_ids   = islabeya_listing_ids( $ctx, array_merge( $f, array( 'entrega' => '' ) ) );
	$counts    = array(
		'all'     => count( $cat_ids ),
		'entrega' => islabeya_entrega_counts( $ent_ids ),
		'tipos'   => islabeya_tipo_counts( $ctx, $f ),
		'cats'    => islabeya_term_counts( $cat_ids, 'product_cat' ),
		'brands'  => islabeya_term_counts( $brand_ids, 'product_brand' ),
		'prices'  => islabeya_price_counts( islabeya_listing_ids( $ctx, array_merge( $f, array( 'precio' => '' ) ) ) ),
	);
	if ( ! $ctx['s'] ) {
		set_transient( $key, $counts, 6 * HOUR_IN_SECONDS );
	}
	return $counts;
}

/*
 * ---------- Direcciones ----------
 */

/**
 * URL del listado actual con filtros cambiados. Sin página (vuelve a la 1).
 *
 * @param array $set Cambios sobre islabeya_listing_filters() (false o '' quitan el parámetro).
 * @return string
 */
function islabeya_listing_url( $set = array() ) {
	$ctx = islabeya_listing_context();
	if ( $ctx['s'] ) {
		$base = add_query_arg(
			array(
				's'         => rawurlencode( $ctx['s'] ),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
	} elseif ( $ctx['author'] ) {
		$base = dokan_get_store_url( $ctx['author'] );
	} elseif ( $ctx['term'] ) {
		$base = get_term_link( $ctx['term'], $ctx['taxonomy'] );
	} else {
		$base = wc_get_page_permalink( 'shop' );
	}
	return islabeya_listing_add_params( is_wp_error( $base ) ? wc_get_page_permalink( 'shop' ) : $base, array_merge( islabeya_listing_filters(), $set ) );
}

/**
 * Añade los parámetros de filtro a una URL base.
 *
 * @param string $base URL.
 * @param array  $f    Filtros.
 * @return string
 */
function islabeya_listing_add_params( $base, $f ) {
	$args = array(
		'envio'     => ! empty( $f['envio'] ) ? 'gratis' : false,
		'recogida'  => ! empty( $f['recogida'] ) ? '1' : false,
		'consulta'  => ! empty( $f['consulta'] ) ? '1' : false,
		'oferta'    => ! empty( $f['oferta'] ) ? '1' : false,
		'marca'     => ! empty( $f['marca'] ) ? $f['marca'] : false,
		'precio'    => ! empty( $f['precio'] ) ? $f['precio'] : false,
		'categoria' => ! empty( $f['categoria'] ) ? $f['categoria'] : false,
		'entrega'   => ! empty( $f['entrega'] ) ? $f['entrega'] : false,
		'orderby'   => ! empty( $f['orderby'] ) && 'rel' !== $f['orderby'] ? $f['orderby'] : false,
	);
	return add_query_arg( array_filter( $args ), remove_query_arg( array_keys( $args ), $base ) );
}

/**
 * URL de una fila de categoría o de marca. Si el listado ya es un archivo de esa taxonomía (o, para las
 * categorías, la tienda y "Ofertas"), se va al archivo del término; si no, se filtra con el parámetro.
 *
 * @param string       $taxonomy product_cat|product_brand.
 * @param WP_Term|null $term     Término, o null para quitar el filtro ("Todos los productos").
 * @return string
 */
function islabeya_listing_term_url( $taxonomy, $term ) {
	$ctx   = islabeya_listing_context();
	$param = 'product_cat' === $taxonomy ? 'categoria' : 'marca';
	$f     = array_merge( islabeya_listing_filters(), array( $param => '' ) );
	$go    = $ctx['taxonomy'] === $taxonomy || ( 'product_cat' === $taxonomy && ! $ctx['s'] && ! $ctx['taxonomy'] && ! $ctx['author'] );
	if ( $go ) {
		$base = $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' );
		return islabeya_listing_add_params( is_wp_error( $base ) ? wc_get_page_permalink( 'shop' ) : $base, $f );
	}
	$f[ $param ] = $term ? $term->slug : '';
	return islabeya_listing_url( $f );
}

/**
 * Estilos y JS de los listados y de la página de favoritos (la tarjeta la encola inc/product-card.php).
 */
function islabeya_enqueue_listing() {
	if ( ! islabeya_is_listing() && ! islabeya_is_wishlist_page() ) {
		return;
	}
	if ( islabeya_is_listing() ) {
		islabeya_enqueue_select(); // «Entrega en» del panel de filtros.
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-listing', $uri . '/assets/css/listing.css', array( 'islabeya-product-card', 'islabeya-header' ), islabeya_asset_version( 'assets/css/listing.css' ) );
	wp_enqueue_script(
		'islabeya-listing',
		$uri . '/assets/js/listing.js',
		array(),
		islabeya_asset_version( 'assets/js/listing.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_listing', 20 );

/**
 * Nombre público de la tienda de un vendedor (el de Dokan o, si no tiene, su nombre visible).
 *
 * @param int $vendor_id Usuario vendedor.
 * @return string
 */
function islabeya_store_name( $vendor_id ) {
	$info = function_exists( 'dokan_get_store_info' ) ? dokan_get_store_info( $vendor_id ) : array();
	$name = is_array( $info ) && ! empty( $info['store_name'] ) ? $info['store_name'] : get_the_author_meta( 'display_name', $vendor_id );
	return (string) $name;
}

// Tiendas retiradas (RF-058 de la spec 001): slugs de Dokan. No salen en los menús y su URL redirige.
const ISLABEYA_RETIRED_STORES = array( 'sdexpress', 'sddosel' );

/**
 * SD Express retirado (RF-058 de la spec 001, ACLARAR-75): sus tiendas antiguas (/tienda/ o /store/ + sdexpress o
 * sddosel) redirigen con 301 a la categoría de motos (Transporte), con o sin la base de Dokan configurada.
 */
function islabeya_redirect_retired_stores() {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
	if ( ! preg_match( '#^(?:tienda|store)/(?:' . implode( '|', ISLABEYA_RETIRED_STORES ) . ')(?:/|$)#i', $path ) ) {
		return;
	}
	$term = get_term_by( 'slug', 'motos', 'product_cat' );
	$term = $term ? $term : get_term_by( 'slug', 'transporte', 'product_cat' );
	$url  = $term ? get_term_link( $term ) : '';
	wp_safe_redirect( $url && ! is_wp_error( $url ) ? $url : wc_get_page_permalink( 'shop' ), 301 );
	exit;
}
add_action( 'template_redirect', 'islabeya_redirect_retired_stores', 1 );
