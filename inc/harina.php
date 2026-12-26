<?php
/**
 * Página «Harina Bonoli» y su sección de portada: datos de venta, imágenes, WhatsApp, estilos, Product y Open Graph.
 * El contenido está en content/paginas/harina-bonoli.php (sistema de inc/pages-especiales.php).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_HARINA_USD_T = 680; // USD por tonelada.
const ISLABEYA_HARINA_MIN_T = 10;
const ISLABEYA_HARINA_SACOS = 40;  // Sacos de 25 kg por tonelada (1 big bag).

/**
 * ¿La página actual es la de la harina?
 *
 * @return bool
 */
function islabeya_harina_is_page() {
	$data = islabeya_pe_current();
	return $data && 'harina' === $data['tipo'];
}

/**
 * Entero con los separadores de la tienda.
 *
 * @param int $n Número.
 * @return string
 */
function islabeya_harina_num( $n ) {
	return number_format( (float) $n, 0, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
}

/**
 * Importe en euros (aproximado, sin céntimos) con el mismo cambio que las piezas solares.
 *
 * @param float $usd Dólares.
 * @return string
 */
function islabeya_harina_eur( $usd ) {
	return islabeya_harina_num( round( $usd / islabeya_kits_fx() ) ) . ' €';
}

/**
 * URL de una imagen de assets/img/harina/.
 *
 * @param string $file Archivo.
 * @return string
 */
function islabeya_harina_url( $file ) {
	return get_template_directory_uri() . '/assets/img/harina/' . $file;
}

/**
 * <img> de una foto (versiones -540, -800 y -1080, relación 4:5).
 *
 * @param string $name  Nombre sin ancho ni extensión.
 * @param string $alt   Texto alternativo.
 * @param string $sizes Atributo sizes.
 * @param bool   $lcp   true: imagen principal (sin lazy, prioridad alta).
 * @return string
 */
function islabeya_harina_img( $name, $alt, $sizes, $lcp = false ) {
	$small = esc_url( islabeya_harina_url( $name . '-540.webp' ) );
	$big   = esc_url( islabeya_harina_url( $name . '-1080.webp' ) );
	$mid   = esc_url( islabeya_harina_url( $name . '-800.webp' ) );
	return sprintf(
		'<img src="%1$s" srcset="%1$s 540w, %6$s 800w, %2$s 1080w" sizes="%3$s" width="1080" height="1350" alt="%4$s" %5$s decoding="async">',
		$small,
		$big,
		esc_attr( $sizes ),
		esc_attr( $alt ),
		$lcp ? 'fetchpriority="high"' : 'loading="lazy"',
		$mid
	);
}

/**
 * Enlace de WhatsApp (número del pie) con las toneladas precargadas; '' si no hay número.
 *
 * @param int $t Toneladas.
 * @return string
 */
function islabeya_harina_wa( $t = ISLABEYA_HARINA_MIN_T ) {
	$n = islabeya_sanitize_digits( islabeya_contact( 'whatsapp' ) );
	/* translators: %d: toneladas. */
	$msg = sprintf( __( 'Hola IslaBeya, quiero consultar un pedido de %d toneladas de Harina Bonoli.', 'temaislabeya' ), $t );
	return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode( $msg ) : '';
}

/**
 * ¿Es la ficha del saco de harina Bonoli (o su versión por contenedor)?
 *
 * @return bool
 */
function islabeya_harina_is_producto() {
	return is_singular( 'product' ) && 0 === strpos( (string) get_post_field( 'post_name', get_queried_object_id() ), 'harina-de-trigo-bonoli' );
}

/** Estilos del banner: portada y ficha del saco. */
function islabeya_harina_banner_enqueue() {
	if ( is_front_page() || islabeya_harina_is_producto() ) {
		wp_enqueue_style( 'islabeya-harina-home', get_template_directory_uri() . '/assets/css/harina-home.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/harina-home.css' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_harina_banner_enqueue', 31 );

/** Estilos y script de la página. */
function islabeya_harina_enqueue() {
	if ( ! islabeya_harina_is_page() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-harina', $uri . '/assets/css/harina.css', array( 'islabeya-pages-especiales' ), islabeya_asset_version( 'assets/css/harina.css' ) );
	wp_enqueue_script( 'islabeya-harina', $uri . '/assets/js/harina.js', array(), islabeya_asset_version( 'assets/js/harina.js' ), array( 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'islabeya_harina_enqueue', 31 );

/** La página no pinta nada de WooCommerce ni usa emojis: fuera sus estilos y scripts (bloquean el primer pintado). */
function islabeya_harina_aligera() {
	if ( ! islabeya_harina_is_page() ) {
		return;
	}
	foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'wc-blocks-style' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	wp_dequeue_style( 'wp-emoji-styles' );
}
add_action( 'wp_enqueue_scripts', 'islabeya_harina_aligera', 100 );

/**
 * Imagen propia para Open Graph.
 *
 * @param array $p Datos de islabeya_seo_page().
 * @return array
 */
function islabeya_harina_seo_page( $p ) {
	if ( islabeya_harina_is_page() ) {
		$p['image_url'] = islabeya_harina_url( 'harina-bonoli-og.jpg' );
	}
	return $p;
}
add_filter( 'islabeya_seo_page', 'islabeya_harina_seo_page', 30 );

// Con Yoast las imágenes de Open Graph y Twitter las imprime Yoast.
add_action(
	'wpseo_add_opengraph_images',
	static function ( $images ) {
		if ( islabeya_harina_is_page() ) {
			$images->add_image(
				array(
					'url'    => islabeya_harina_url( 'harina-bonoli-og.jpg' ),
					'width'  => 1200,
					'height' => 630,
				)
			);
		}
	}
);
add_filter(
	'wpseo_twitter_image',
	static function ( $url ) {
		return islabeya_harina_is_page() ? islabeya_harina_url( 'harina-bonoli-og.jpg' ) : $url;
	}
);

/**
 * Product con su Offer (precio por tonelada y pedido mínimo). Sin reseñas, valoraciones ni disponibilidad.
 *
 * @param array $graph Piezas.
 * @return array
 */
function islabeya_harina_graph( $graph ) {
	$p = islabeya_harina_is_page() ? islabeya_seo_page() : null;
	if ( ! $p || ! is_array( $graph ) || in_array( $p['canonical'] . '#product', array_column( $graph, '@id' ), true ) ) {
		return $graph;
	}
	$graph[] = array(
		'@type'            => 'Product',
		'@id'              => $p['canonical'] . '#product',
		'name'             => 'Harina de trigo Bonoli',
		'description'      => $p['desc'],
		'url'              => $p['canonical'],
		'image'            => array(
			islabeya_harina_url( 'harina-camion-puerto-1080.webp' ),
			islabeya_harina_url( 'harina-bonoli-og.jpg' ),
		),
		'brand'            => array(
			'@type' => 'Brand',
			'name'  => 'Bonoli',
		),
		'countryOfOrigin'  => array(
			'@type' => 'Country',
			'name'  => 'Turquía',
		),
		'mainEntityOfPage' => array( '@id' => $p['canonical'] . '#webpage' ),
		'offers'           => array(
			'@type'              => 'Offer',
			'url'                => $p['canonical'],
			'price'              => ISLABEYA_HARINA_USD_T,
			'priceCurrency'      => 'USD',
			'priceSpecification' => array(
				'@type'         => 'UnitPriceSpecification',
				'price'         => ISLABEYA_HARINA_USD_T,
				'priceCurrency' => 'USD',
				'unitCode'      => 'TNE',
			),
			'eligibleQuantity'   => array(
				'@type'    => 'QuantitativeValue',
				'minValue' => ISLABEYA_HARINA_MIN_T,
				'unitCode' => 'TNE',
			),
			'seller'             => array( '@id' => home_url( '/#organization' ) ),
		),
	);
	$bloques = array_column( islabeya_pe_blocks( islabeya_pe_current() ), null, 'id' );
	foreach ( $bloques['cargamentos']['items'] ?? array() as $it ) {
		if ( ! empty( $it['video'] ) ) {
			$graph[] = array(
				'@type'        => 'VideoObject',
				'@id'          => $p['canonical'] . '#' . $it['id'],
				'name'         => $it['titulo'] . ' · Harina Bonoli',
				'description'  => $it['alt'],
				'thumbnailUrl' => islabeya_harina_url( $it['id'] . '-1080.webp' ),
				'contentUrl'   => islabeya_harina_url( $it['video'] ),
				'uploadDate'   => '2026-12-25',
			);
		}
	}
	return $graph;
}
add_filter( 'islabeya_seo_graph_pieces', 'islabeya_harina_graph', 25 );
add_filter( 'wpseo_schema_graph', 'islabeya_harina_graph', 25 );
