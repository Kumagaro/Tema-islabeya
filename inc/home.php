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
 * Una consulta sobre la meta _islabeya_discount_pct (T035), ordenada de mayor a menor; las subcategorías cuentan.
 *
 * @param int   $cat_id      Categoría (0 = ninguna).
 * @param int[] $product_ids Productos (se usan si se dan).
 * @return int
 */
function islabeya_home_max_discount( $cat_id, $product_ids = array() ) {
	$args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_key'       => ISLABEYA_DISCOUNT_META, // phpcs:ignore WordPress.DB.SlowDBQuery -- una fila, ordenada por la meta.
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- índice de postmeta por clave.
			array(
				'key'     => ISLABEYA_DISCOUNT_META,
				'value'   => 0,
				'compare' => '>',
				'type'    => 'NUMERIC',
			),
		),
	);
	if ( $product_ids ) {
		$args['post__in'] = array_map( 'absint', $product_ids );
	} elseif ( $cat_id ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery -- filtro por categoría del carrusel.
			array(
				'taxonomy' => 'product_cat',
				'terms'    => (int) $cat_id,
			),
		);
	} else {
		return 0;
	}
	$top = get_posts( $args );
	return $top ? (int) get_post_meta( $top[0], ISLABEYA_DISCOUNT_META, true ) : 0;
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
 * Diapositivas de la campaña si está activada y no ha vencido; si no, un array vacío. El HTML es cacheable
 * (RA-16): hero.js retira en el navegador las diapositivas cuyo data-ends ya pasó.
 *
 * @return array<int,array{n:int,url:string,alt:string,ends:string}>
 */
function islabeya_home_campaign() {
	if ( ! islabeya_home( 'campaign_on' ) ) {
		return array();
	}
	try {
		$end = new DateTimeImmutable( (string) islabeya_home( 'campaign_end' ), new DateTimeZone( 'America/Havana' ) );
	} catch ( Exception $e ) {
		return array(); // Fecha vacía o inválida: sin campaña.
	}
	if ( $end->getTimestamp() <= time() ) {
		return array();
	}
	$slides = array();
	foreach ( array( 1, 2, 3 ) as $i ) {
		$cat      = (int) islabeya_home( "camp_{$i}_cat" );
		$link     = $cat ? get_term_link( $cat, 'product_cat' ) : '';
		$slides[] = array(
			'n'    => $i,
			'url'  => $link && ! is_wp_error( $link ) ? $link : wc_get_page_permalink( 'shop' ),
			'alt'  => (string) islabeya_home( "camp_{$i}_alt" ),
			'ends' => $end->format( 'c' ),
		);
	}
	return $slides;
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
	wp_enqueue_style( 'islabeya-rail', $uri . '/assets/css/rail.css', array( 'islabeya-product-card' ), islabeya_asset_version( 'assets/css/rail.css' ) );
	wp_enqueue_style( 'islabeya-home', $uri . '/assets/css/home.css', array( 'islabeya-rail' ), islabeya_asset_version( 'assets/css/home.css' ) );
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
