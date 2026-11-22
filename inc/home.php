<?php
/**
 * Datos de la portada (front-page.php y template-parts/home/*): descuentos calculados, productos de cada carrusel
 * y encolado de sus recursos. Los textos y las elecciones vienen del Personalizador (customizer-home-blocks.php).
 *
 * @see RF-204 a RF-210, DT-03, DT-07, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// shortcut: cada carrusel pinta como mucho 12 tarjetas; el resto se ve en "Ver todas (N)". Subir si se pide.
const ISLABEYA_HOME_RAIL_LIMIT = 12;

/**
 * Mayor descuento vigente (en %) de una categoría o de una lista de productos (RF-204.CA4). 0 si no hay oferta.
 * Transient de 1 h que se invalida solo cuando cambia cualquier entrada (last_changed de WordPress en la clave).
 * shortcut: recorre los productos en oferta (≈ 2,5 s en staging sin caché); T035 lo sustituye por la meta
 * _islabeya_discount_pct con una sola consulta.
 *
 * @param int   $cat_id      Categoría (0 = ninguna).
 * @param int[] $product_ids Productos (se usan si se dan).
 * @return int
 */
function islabeya_home_max_discount( $cat_id, $product_ids = array() ) {
	$key    = 'islabeya_home_off_' . md5( $cat_id . '|' . implode( ',', $product_ids ) . '|' . wp_cache_get_last_changed( 'posts' ) );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return (int) $cached;
	}
	$on_sale = wc_get_product_ids_on_sale();
	if ( $product_ids ) {
		$ids = array_intersect( $product_ids, $on_sale );
	} elseif ( $cat_id && get_term( $cat_id, 'product_cat' ) instanceof WP_Term ) {
		$ids = wc_get_products(
			array(
				'include'  => $on_sale ? $on_sale : array( 0 ),
				'category' => array( get_term( $cat_id, 'product_cat' )->slug ),
				'status'   => 'publish',
				'limit'    => -1,
				'return'   => 'ids',
			)
		);
	} else {
		$ids = array();
	}
	$max = 0;
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		$max     = $product ? max( $max, islabeya_product_discount_pct( $product ) ) : $max;
	}
	set_transient( $key, $max, HOUR_IN_SECONDS );
	return $max;
}

/**
 * Productos publicados y visibles de una categoría para un carrusel, y su total.
 *
 * @param int $cat_id Categoría.
 * @return array{products:WC_Product[],total:int}
 */
function islabeya_home_rail_products( $cat_id ) {
	$term = $cat_id ? get_term( $cat_id, 'product_cat' ) : null;
	if ( ! $term instanceof WP_Term ) {
		return array(
			'products' => array(),
			'total'    => 0,
		);
	}
	$query = wc_get_products(
		array(
			'category'   => array( $term->slug ),
			'status'     => 'publish',
			'visibility' => 'catalog',
			'limit'      => ISLABEYA_HOME_RAIL_LIMIT,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
			'paginate'   => true,
		)
	);
	return array(
		'products' => $query->products,
		'total'    => (int) $query->total,
	);
}

/**
 * Productos válidos de una lista "1,2,3" del Personalizador.
 *
 * @param string $ids IDs separados por comas.
 * @return WC_Product[]
 */
function islabeya_home_products( $ids ) {
	return array_values( array_filter( array_map( 'wc_get_product', array_filter( array_map( 'absint', explode( ',', (string) $ids ) ) ) ) ) );
}

/**
 * Encola la portada (solo en la portada).
 */
function islabeya_enqueue_home() {
	if ( ! is_front_page() ) {
		return;
	}
	$uri   = get_template_directory_uri();
	$defer = array(
		'in_footer' => true,
		'strategy'  => 'defer',
	);
	wp_enqueue_style( 'islabeya-home', $uri . '/assets/css/home.css', array( 'islabeya-product-card' ), islabeya_asset_version( 'assets/css/home.css' ) );
	foreach ( array( 'hero', 'rails', 'marquee' ) as $script ) {
		wp_enqueue_script( 'islabeya-' . $script, $uri . "/assets/js/{$script}.js", array( 'islabeya-core' ), islabeya_asset_version( "assets/js/{$script}.js" ), $defer );
	}
	wp_localize_script(
		'islabeya-hero',
		'islabeyaMotion',
		array(
			'pause' => __( 'Pausar el movimiento', 'temaislabeya' ),
			'play'  => __( 'Reanudar el movimiento', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_home', 20 );
