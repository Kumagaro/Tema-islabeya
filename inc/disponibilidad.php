<?php
/**
 * Índice de disponibilidad por provincia: taxonomía privada `entrega_en` (un término por provincia raíz, `todas` y
 * `consultar`) alimentada por islabeya_delivery_info()['disponibilidad']. Sirve al filtro «Entrega en» del listado
 * (`?entrega=`) con un solo JOIN indexado. La regla de dónde se puede comprar sigue en inc/delivery-info.php.
 *
 * - `todas`: sin restricción. Provincias: solo esas. `consultar`: producto de consulta (`_islabeya_consulta` = yes), que
 *   no se compra por entrega: no aparece al filtrar por provincia salvo con el filtro «A consultar» (`?consulta=1`).
 *
 * @see docs/seo/estudio-tecnico-armador-filtro.md §3
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_DISP_BATCH = 50;

/**
 * Registra la taxonomía privada del índice.
 */
function islabeya_disp_register() {
	register_taxonomy(
		'entrega_en',
		array( 'product' ),
		array(
			'public'            => false,
			'show_ui'           => false,
			'show_in_nav_menus' => false,
			'show_in_rest'      => false,
			'query_var'         => false,
			'rewrite'           => false,
			'hierarchical'      => false,
		)
	);
}
add_action( 'init', 'islabeya_disp_register', 1 );

/**
 * Provincia raíz de `provincia` a partir de su slug; null si no existe o es un municipio.
 *
 * @param string $slug Slug.
 * @return WP_Term|null
 */
function islabeya_disp_provincia_slug_valida( $slug ) {
	$term = $slug ? get_term_by( 'slug', sanitize_title( $slug ), 'provincia' ) : null;
	return $term instanceof WP_Term && ! $term->parent ? $term : null;
}

/**
 * Provincias raíz (slug => nombre), por nombre.
 *
 * @return array<string,string>
 */
function islabeya_disp_provincias() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'parent'     => 0,
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	return is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name', 'slug' );
}

/**
 * Criterio del filtro: la provincia o `todas`; con «A consultar» marcado también `consultar` (su entrega se coordina por
 * WhatsApp y no depende de la provincia).
 *
 * @param string $slug      Slug de la provincia.
 * @param bool   $consultar Incluir las piezas de consulta.
 * @return array
 */
function islabeya_disp_tax_query( $slug, $consultar = false ) {
	return array(
		'taxonomy' => 'entrega_en',
		'field'    => 'slug',
		'terms'    => $consultar ? array( $slug, 'todas', 'consultar' ) : array( $slug, 'todas' ),
	);
}

/**
 * Términos del índice de un producto (slugs), según su información de entrega.
 *
 * @param int $product_id Producto padre.
 * @return string[]
 */
function islabeya_disp_slugs( $product_id ) {
	if ( 'yes' === get_post_meta( $product_id, '_islabeya_consulta', true ) ) {
		return array( 'consultar' );
	}
	$info = islabeya_delivery_info( $product_id );
	$prov = $info['disponibilidad']['provincias'];
	if ( null === $prov ) {
		return array( 'todas' );
	}
	$slugs = array();
	foreach ( array_keys( $prov ) as $term_id ) {
		$ancestors = get_ancestors( (int) $term_id, 'provincia', 'taxonomy' );
		$root      = get_term( $ancestors ? end( $ancestors ) : (int) $term_id, 'provincia' );
		if ( $root instanceof WP_Term ) {
			$slugs[] = $root->slug;
		}
	}
	return $slugs ? array_values( array_unique( $slugs ) ) : array( 'todas' ); // Provincia irreconocible: no se restringe.
}

/**
 * Recalcula el índice de un producto (o de la variación: el del padre).
 *
 * @param int $product_id Producto o variación.
 */
function islabeya_disp_reindex( $product_id ) {
	$id = (int) $product_id;
	if ( 'product_variation' === get_post_type( $id ) ) {
		$id = (int) wp_get_post_parent_id( $id );
	}
	if ( ! $id || 'product' !== get_post_type( $id ) || in_array( get_post_status( $id ), array( 'auto-draft', 'trash' ), true ) ) {
		return;
	}
	wp_set_object_terms( $id, islabeya_disp_slugs( $id ), 'entrega_en' );
	islabeya_bump_catalog_version(); // Invalida los números del panel (transitorios con la versión en la clave).
}

/**
 * IDs de productos (no borrador automático ni papelera) con id > $after, en orden, solo los que no tienen índice si $solo_sin.
 *
 * @param int  $after    Cursor.
 * @param int  $limit    Máximo.
 * @param int  $vendor   Solo de ese autor (0 = todos).
 * @param bool $solo_sin Solo los que no tienen ningún término de `entrega_en`.
 * @return int[]
 */
function islabeya_disp_ids( $after = 0, $limit = ISLABEYA_DISP_BATCH, $vendor = 0, $solo_sin = false ) {
	global $wpdb;
	$where = $wpdb->prepare( "p.post_type = 'product' AND p.post_status NOT IN ('auto-draft','trash') AND p.ID > %d", $after );
	if ( $vendor ) {
		$where .= $wpdb->prepare( ' AND p.post_author = %d', $vendor );
	}
	if ( $solo_sin ) {
		$where .= " AND NOT EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tr.object_id = p.ID AND tt.taxonomy = 'entrega_en')";
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- lote de reindexado; $where preparado.
	return array_map( 'intval', $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p WHERE {$where} ORDER BY p.ID ASC LIMIT " . (int) $limit ) );
}

/**
 * Productos sin ningún término en el índice (debe ser 0: sin término, el producto desaparece del filtro).
 *
 * @return int[]
 */
function islabeya_disp_sin_indice() {
	return islabeya_disp_ids( 0, 100000, 0, true );
}

/**
 * Reindexa un lote desde el cursor. Devuelve el último ID procesado (0 si ya no queda nada).
 *
 * @param int $after  Cursor.
 * @param int $vendor Solo de ese vendedor (0 = todos).
 * @return int
 */
function islabeya_disp_batch( $after = 0, $vendor = 0 ) {
	$ids = islabeya_disp_ids( (int) $after, ISLABEYA_DISP_BATCH, (int) $vendor );
	foreach ( $ids as $id ) {
		islabeya_disp_reindex( $id );
	}
	return $ids ? (int) end( $ids ) : 0;
}

/**
 * Reindexa todos los productos (o los de un vendedor): en segundo plano por lotes con Action Scheduler, o seguido si no está.
 *
 * @param int $vendor Vendedor (0 = todos).
 * @param int $after  Cursor.
 */
function islabeya_disp_reindex_async( $vendor = 0, $after = 0 ) {
	if ( ! function_exists( 'as_enqueue_async_action' ) ) {
		$last = islabeya_disp_batch( $after, $vendor );
		while ( $last ) {
			$last = islabeya_disp_batch( $last, $vendor );
		}
		return;
	}
	$args = array( (int) $vendor, (int) $after );
	if ( ! as_has_scheduled_action( 'islabeya_disp_reindex_lote', $args, 'islabeya' ) ) {
		as_enqueue_async_action( 'islabeya_disp_reindex_lote', $args, 'islabeya' );
	}
}

/**
 * Acción programada: un lote y el siguiente.
 *
 * @param int $vendor Vendedor (0 = todos).
 * @param int $after  Cursor.
 */
function islabeya_disp_reindex_lote( $vendor, $after ) {
	$last = islabeya_disp_batch( (int) $after, (int) $vendor );
	if ( $last ) {
		islabeya_disp_reindex_async( (int) $vendor, $last );
	}
}
add_action( 'islabeya_disp_reindex_lote', 'islabeya_disp_reindex_lote', 10, 2 );

/**
 * Paso de migración `kits_index` (ver inc/migrations.php): indexa por lotes los productos que aún no tienen índice.
 * Idempotente y terminante: no repite los ya indexados (para recalcular todo, `wp islabeya disponibilidad reindex`).
 *
 * @return bool true al terminar.
 */
function islabeya_kits_index_step() {
	$ids = islabeya_disp_ids( 0, ISLABEYA_DISP_BATCH, 0, true );
	foreach ( $ids as $id ) {
		islabeya_disp_reindex( $id );
	}
	return count( $ids ) < ISLABEYA_DISP_BATCH;
}

/*
 * ---------- Ganchos de recálculo ----------
 */

// Guardado por cualquier vía (admin, Dokan, API, importación): cubre también el cambio de stock o de estado.
add_action( 'woocommerce_after_product_object_save', static fn( $product ) => islabeya_disp_reindex( $product->get_id() ) );
// Dokan guarda `_shipping_type` y el domicilio después del guardado del producto (prioridades 20-25).
add_action( 'dokan_new_product_added', 'islabeya_disp_reindex', 30 );
add_action( 'dokan_product_updated', 'islabeya_disp_reindex', 30 );
add_action( 'transition_post_status', static fn( $to, $from, $post ) => 'product' === $post->post_type && $to !== $from ? islabeya_disp_reindex( $post->ID ) : null, 10, 3 );

// Provincias de envío gratis cambiadas en un producto.
add_action(
	'set_object_terms',
	static function ( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'provincia' === $taxonomy ) {
			islabeya_disp_reindex( $object_id );
		}
	},
	10,
	4
);

// Tarifas, zonas y dirección de la tienda (provincia de recogida): todos los productos del vendedor.
add_action( 'dokan_store_profile_saved', static fn( $store_id ) => islabeya_disp_reindex_async( (int) $store_id ) );

// Términos de provincia (alta, cambio de nombre o slug, borrado) y su cabecera: reconstrucción completa.
foreach ( array( 'created_provincia', 'edited_provincia', 'delete_provincia' ) as $islabeya_hook ) {
	add_action( $islabeya_hook, static fn() => islabeya_disp_reindex_async() );
}
foreach ( array( 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $islabeya_hook ) {
	add_action(
		$islabeya_hook,
		static function ( $meta_id, $term_id, $key ) {
			if ( '_cabecera' === $key && get_term( (int) $term_id, 'provincia' ) instanceof WP_Term ) {
				islabeya_disp_reindex_async();
			}
		},
		10,
		3
	);
}
