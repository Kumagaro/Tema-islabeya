<?php
/**
 * Buscador del tema (RF-225, DT-09): sustituye a FiboSearch y a la búsqueda de WordPress en los productos.
 *
 * - Coincidencia como en la REF: cada palabra debe aparecer en el nombre del producto, en el nombre de su
 *   categoría, de su marca o de su tienda (los plurales se buscan por su raíz). La colación de la base (utf8mb4_unicode_520_ci) ya ignora tildes y mayúsculas.
 * - La misma coincidencia sirve a las sugerencias, al listado de búsqueda y a sus números (posts_search).
 * - Sugerencias: acción AJAX `islabeya_search_suggest`, sin sesión y sin nonce (solo lee datos públicos,
 *   Art. VIII.4), con caché de 1 hora invalidada por la opción `islabeya_search_cache_v`.
 *
 * @see RF-225, DT-09, T038
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_SEARCH_MAX_TERMS = 200; // Tope de tiendas y categorías que casan con una palabra (RNF-013 de la spec 001).

/**
 * Palabras de una búsqueda (sin vacías, como mucho 8).
 *
 * @param string $q Texto.
 * @return string[]
 */
function islabeya_search_tokens( $q ) {
	return array_slice( array_values( array_filter( preg_split( '/\s+/u', trim( (string) $q ) ) ) ), 0, 8 );
}

/**
 * Palabra sin la «s» o «es» del plural (solo desde 5 letras). Como se busca con LIKE %...%, la raíz también
 * encuentra la palabra tal cual se escribió.
 *
 * @param string $word Palabra.
 * @return string
 */
function islabeya_search_stem( $word ) {
	// «es» solo tras consonante y si quedan 4 letras o más (motores → motor; bases → base).
	return mb_strlen( $word ) < 5 ? $word : preg_replace( '/(?:(?<=\w{3}[^aeiouáéíóú])es|s)$/iu', '', $word );
}

/**
 * Condición SQL de la búsqueda de productos: cada palabra en el título, en una categoría (o su padre), en
 * la marca o en el nombre de la tienda del autor.
 *
 * @param string $q Texto buscado.
 * @return string Fragmento " AND (...)" para posts_search, o '' si no hay palabras.
 */
function islabeya_search_where( $q ) {
	global $wpdb;
	$parts = array();
	foreach ( islabeya_search_tokens( $q ) as $token ) {
		$like = '%' . $wpdb->esc_like( islabeya_search_stem( $token ) ) . '%';
		$or   = array( $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s", $like ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- listas con tope; el resultado final va a la caché de sugerencias.
		$authors = $wpdb->get_col( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'dokan_store_name' AND meta_value LIKE %s LIMIT %d", $like, ISLABEYA_SEARCH_MAX_TERMS ) );
		$terms   = $wpdb->get_results( $wpdb->prepare( "SELECT t.term_id, tt.taxonomy FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy IN ('product_cat', 'product_brand') AND t.name LIKE %s LIMIT %d", $like, ISLABEYA_SEARCH_MAX_TERMS ) );
		// phpcs:enable

		if ( $authors ) {
			$or[] = "{$wpdb->posts}.post_author IN (" . implode( ',', array_map( 'absint', $authors ) ) . ')';
		}
		if ( $terms ) {
			$ids = array();
			foreach ( $terms as $term ) {
				$ids = array_merge( $ids, array( (int) $term->term_id ), get_term_children( (int) $term->term_id, $term->taxonomy ) );
			}
			$tt = get_terms(
				array(
					'taxonomy'   => array( 'product_cat', 'product_brand' ),
					'include'    => array_unique( $ids ),
					'hide_empty' => false,
					'fields'     => 'tt_ids',
				)
			);
			if ( is_array( $tt ) && $tt ) {
				$or[] = "{$wpdb->posts}.ID IN (SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id IN (" . implode( ',', array_map( 'absint', $tt ) ) . '))';
			}
		}
		$parts[] = '(' . implode( ' OR ', $or ) . ')';
	}
	return $parts ? ' AND (' . implode( ' AND ', $parts ) . ') ' : '';
}

/**
 * Sustituye la búsqueda de WordPress en las consultas de productos (listado, números y sugerencias).
 *
 * @param string   $search SQL de WordPress.
 * @param WP_Query $q      Consulta.
 * @return string
 */
function islabeya_search_posts_search( $search, $q ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $search;
	}
	if ( ! $q->is_search() || 'product' !== $q->get( 'post_type' ) || '' === trim( (string) $q->get( 's' ) ) ) {
		return $search;
	}
	return islabeya_search_where( $q->get( 's' ) );
}
add_filter( 'posts_search', 'islabeya_search_posts_search', 10, 2 );

/**
 * Versión de la caché de sugerencias: sube al guardar un producto, al cambiar una categoría o una tienda.
 */
function islabeya_bump_search_cache() {
	static $done = false;
	if ( ! $done ) {
		$done = true;
		update_option( 'islabeya_search_cache_v', (int) get_option( 'islabeya_search_cache_v', 1 ) + 1, true );
	}
}
add_action( 'woocommerce_after_product_object_save', 'islabeya_bump_search_cache' );
add_action( 'edited_product_cat', 'islabeya_bump_search_cache' );
add_action( 'created_product_cat', 'islabeya_bump_search_cache' );
add_action( 'delete_product_cat', 'islabeya_bump_search_cache' );
add_action( 'edited_product_brand', 'islabeya_bump_search_cache' );
add_action( 'created_product_brand', 'islabeya_bump_search_cache' );
add_action( 'delete_product_brand', 'islabeya_bump_search_cache' );
add_action( 'dokan_store_profile_saved', 'islabeya_bump_search_cache' );

/**
 * Cambio de estado de un producto (publicar, despublicar, papelera): también invalida.
 *
 * @param string  $new_status Estado nuevo.
 * @param string  $old_status Estado anterior.
 * @param WP_Post $post       Entrada.
 */
function islabeya_bump_search_on_status( $new_status, $old_status, $post ) {
	if ( $new_status !== $old_status && 'product' === $post->post_type ) {
		islabeya_bump_search_cache();
	}
}
add_action( 'transition_post_status', 'islabeya_bump_search_on_status', 10, 3 );

/**
 * Hasta 6 productos publicados y visibles en búsquedas para un texto (con caché).
 *
 * @param string $q Texto saneado.
 * @return array<int,array{id:int,name:string,price_html:string,url:string}>
 */
function islabeya_search_suggestions( $q ) {
	$key    = 'islabeya_search_' . md5( (int) get_option( 'islabeya_search_cache_v', 1 ) . '|' . mb_strtolower( $q ) );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$vis   = wc_get_product_visibility_term_ids();
	$not   = array( $vis['exclude-from-search'] );
	$query = new WP_Query(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			's'                      => $q,
			'posts_per_page'         => 6,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'orderby'                => 'menu_order title',
			'order'                  => 'ASC',
			'islabeya_sort'          => 'rel', // Igual que el listado de búsqueda: destacados y orden del catálogo.
			'update_post_term_cache' => false,
			'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- 6 resultados, con caché.
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'term_taxonomy_id',
					'terms'    => 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ? array_merge( $not, array( $vis['outofstock'] ) ) : $not,
					'operator' => 'NOT IN',
				),
			),
		)
	);
	$items = array();
	foreach ( $query->posts as $post ) {
		$product = wc_get_product( $post );
		if ( $product ) {
			$items[] = array(
				'id'         => $product->get_id(),
				'name'       => wp_strip_all_tags( $product->get_name() ),
				'price_html' => $product->get_price_html(),
				'url'        => $product->get_permalink(),
			);
		}
	}
	set_transient( $key, $items, HOUR_IN_SECONDS );
	return $items;
}

/**
 * Contrato `islabeya_search_suggest` (§5.1 de la spec 003): `q` de 2 a 100 caracteres → `{items: [...]}`.
 */
function islabeya_ajax_search_suggest() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- sin nonce a propósito: solo lee datos públicos (RF-225.CA3).
	$q   = isset( $_GET['q'] ) && is_string( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$len = mb_strlen( $q );
	if ( $len < 2 || $len > 100 ) {
		wp_send_json_error( array( 'message' => __( 'Escribe al menos 2 caracteres.', 'temaislabeya' ) ), 400 );
	}
	try {
		wp_send_json_success( array( 'items' => islabeya_search_suggestions( $q ) ) );
	} catch ( Throwable $e ) {
		wp_send_json_error( array( 'message' => __( 'No pudimos buscar ahora. Pulsa Buscar para ver los resultados.', 'temaislabeya' ) ), 500 );
	}
}
add_action( 'wp_ajax_islabeya_search_suggest', 'islabeya_ajax_search_suggest' );
add_action( 'wp_ajax_nopriv_islabeya_search_suggest', 'islabeya_ajax_search_suggest' );

/**
 * JS de las sugerencias, en todas las páginas con la cabecera del tema.
 */
function islabeya_enqueue_search() {
	if ( ! islabeya_uses_site_chrome() ) {
		return;
	}
	wp_enqueue_script(
		'islabeya-search-suggest',
		get_template_directory_uri() . '/assets/js/search-suggest.js',
		array(),
		islabeya_asset_version( 'assets/js/search-suggest.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'islabeya-search-suggest',
		'islabeyaSearch',
		array(
			'url'     => admin_url( 'admin-ajax.php' ),
			/* translators: %s: texto buscado. */
			'none'    => __( 'Sin coincidencias para “%s”', 'temaislabeya' ),
			'all'     => __( 'Ver todos los resultados', 'temaislabeya' ),
			'label'   => __( 'Sugerencias', 'temaislabeya' ),
			/* translators: %d: número de sugerencias. */
			'count'   => __( '%d sugerencias', 'temaislabeya' ),
			'failure' => __( 'No pudimos buscar ahora. Pulsa Buscar para ver los resultados.', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_search', 20 );
