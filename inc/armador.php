<?php
/**
 * Armador de kits solares (página del tema `page-templates/armador-kits.php`): lee las piezas Sako del catálogo
 * (meta `_islabeya_kit`), las incrusta como JSON, encola su CSS y JS solo en esa página, da título, descripción,
 * ItemList y FAQPage (sin Offer inventadas), crea la página en la migración y enlaza el armador desde la categoría
 * «Energía solar» y desde las fichas Sako.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_ARMADOR_TEMPLATE = 'page-templates/armador-kits.php';
const ISLABEYA_ARMADOR_SLUG     = 'armador-solar';

/**
 * ¿Es la página del armador?
 *
 * @return bool
 */
function islabeya_is_armador(): bool {
	return is_page() && is_page_template( ISLABEYA_ARMADOR_TEMPLATE );
}

/**
 * URL de la página del armador (la que tiene la plantilla; si no existe aún, la ruta por defecto).
 *
 * @return string
 */
function islabeya_armador_url(): string {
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
	return $pages ? get_permalink( $pages[0] ) : home_url( '/' . ISLABEYA_ARMADOR_SLUG . '/' );
}

/**
 * Piezas del catálogo con datos de kit, en el formato corto que usa el JS (cacheado por versión del catálogo).
 * Claves: id, n nombre, r rol (inv|bat|ess|acc), w vatios, wh Wh, v voltaje de batería, f fase, p paralelo,
 * c vatios a los que aplica (accesorios), e precio EUR, s envío EUR (0 = no consta), u ficha.
 *
 * @return array<int,array>
 */
function islabeya_armador_parts(): array {
	$key = 'islabeya_armador_' . md5( islabeya_catalog_version() . '|' . islabeya_kits_fx() . '|' . get_option( 'islabeya_kits_round' ) . '|img1' );
	$hit = get_transient( $key );
	if ( is_array( $hit ) ) {
		return $hit;
	}
	$ids   = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'meta_key'       => '_islabeya_kit', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'posts_per_page' => 100,
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	$parts = array();
	foreach ( $ids as $id ) {
		$kit     = json_decode( (string) get_post_meta( $id, '_islabeya_kit', true ), true );
		$product = wc_get_product( $id );
		if ( ! $product || ! is_array( $kit ) || empty( $kit['id'] ) || ! in_array( $kit['rol'] ?? '', array( 'inv', 'bat', 'ess', 'acc' ), true ) || (float) $product->get_price() <= 0 ) {
			continue;
		}
		$envio   = (float) get_post_meta( $id, '_islabeya_envio_usd', true );
		$thumb   = get_post_thumbnail_id( $id );
		$img     = $thumb ? wp_get_attachment_image_src( $thumb, 'medium' ) : false;
		$base    = trailingslashit( wp_get_upload_dir()['baseurl'] );
		$rel     = $img && 0 === strpos( $img[0], $base ) ? substr( $img[0], strlen( $base ) ) : '';
		$parts[] = array(
			'id' => sanitize_key( $kit['id'] ),
			'n'  => $product->get_name(),
			'r'  => $kit['rol'],
			'w'  => (int) ( $kit['potencia_w'] ?? 0 ),
			'wh' => (int) ( $kit['capacidad_wh'] ?? 0 ),
			'v'  => (float) ( $kit['voltaje_bat_v'] ?? 0 ),
			'f'  => (string) ( $kit['fase'] ?? '' ),
			'p'  => ! empty( $kit['paralelo'] ),
			'c'  => is_array( $kit['compat_w'] ?? null ) ? array_map( 'intval', $kit['compat_w'] ) : null,
			'e'  => (float) $product->get_price(),
			's'  => $envio > 0 ? islabeya_kits_usd_to_eur( $envio ) : 0,
			'u'  => get_permalink( $id ),
			'i'  => $rel,
			'iw' => $rel ? (int) $img[1] : 0,
			'ih' => $rel ? (int) $img[2] : 0,
		);
	}
	set_transient( $key, $parts, DAY_IN_SECONDS );
	return $parts;
}

/**
 * Foto de una pieza (object-fit: contain por CSS; width/height para no mover la página). '' si no hay foto.
 *
 * @param array $part Pieza de islabeya_armador_parts().
 * @return string HTML.
 */
function islabeya_armador_img( array $part ): string {
	if ( empty( $part['i'] ) ) {
		return '';
	}
	$kinds = array(
		'inv' => __( 'inversor', 'temaislabeya' ),
		'bat' => __( 'batería de litio', 'temaislabeya' ),
		'ess' => __( 'batería todo en uno con inversor', 'temaislabeya' ),
		'acc' => __( 'accesorio de instalación', 'temaislabeya' ),
	);
	return sprintf(
		'<img src="%s" alt="%s" width="%d" height="%d" loading="lazy" decoding="async">',
		esc_url( trailingslashit( wp_get_upload_dir()['baseurl'] ) . $part['i'] ),
		esc_attr( ( $kinds[ $part['r'] ] ?? '' ) . ' ' . $part['n'] ),
		(int) $part['iw'],
		(int) $part['ih']
	);
}

/**
 * Datos que lee el JS: piezas y base del enlace de WhatsApp ('' si no hay número).
 *
 * @return array
 */
function islabeya_armador_data(): array {
	$n = islabeya_kits_wa_number();
	return array(
		'piezas' => islabeya_armador_parts(),
		'ub'     => trailingslashit( wp_get_upload_dir()['baseurl'] ),
		'wa'     => '' !== $n ? 'https://wa.me/' . $n : '',
		// Formato de precio de WooCommerce (separadores, decimales, símbolo y posición).
		'fmt'    => array(
			'dec' => wc_get_price_decimal_separator(),
			'mil' => wc_get_price_thousand_separator(),
			'n'   => wc_get_price_decimals(),
			'sim' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'pos' => get_option( 'woocommerce_currency_pos', 'left' ),
		),
	);
}

/**
 * Preguntas frecuentes (visibles en la página y en el FAQPage). Sin cifras de autonomía ni de ahorro.
 *
 * @return array<int,array{0:string,1:string}>
 */
function islabeya_armador_faq(): array {
	return array(
		array(
			__( '¿Qué hace el armador de kits?', 'temaislabeya' ),
			__( 'Le dices qué equipos quieres mantener encendidos y cuántas horas sin corriente quieres cubrir. Con esos datos te sugiere un inversor, una batería y los accesorios del catálogo que encajan. Es una orientación, no un proyecto de instalación.', 'temaislabeya' ),
		),
		array(
			__( '¿Venden paneles solares?', 'temaislabeya' ),
			__( 'No. Por ahora vendemos inversores, baterías y accesorios. Los paneles los consigues aparte; el armador te lo recuerda siempre y puedes indicarnos los que tienes al consultar.', 'temaislabeya' ),
		),
		array(
			__( '¿Qué son kW y kWh?', 'temaislabeya' ),
			__( 'El kW (kilovatio) mide cuánta potencia piden tus equipos a la vez: es lo que tiene que aguantar el inversor. El kWh (kilovatio-hora) mide cuánta energía gastan durante un tiempo: es lo que tiene que guardar la batería.', 'temaislabeya' ),
		),
		array(
			__( '¿Cómo se calcula el tamaño?', 'temaislabeya' ),
			__( 'Sumamos la potencia de los equipos que se usan a la vez y añadimos un margen del 25 %. Para la batería sumamos la energía que gastan en las horas de apagón y contamos que se aprovecha el 90 % de su capacidad. Los vatios y las horas de cada equipo son valores típicos que puedes cambiar: mira la etiqueta de tu equipo. Todo es orientativo.', 'temaislabeya' ),
		),
		array(
			__( '¿Las piezas son compatibles entre sí?', 'temaislabeya' ),
			__( 'Solo afirmamos lo que declara el catálogo. Cuando un dato no consta, lo marcamos como «por confirmar» y lo confirmas con nosotros por WhatsApp antes de comprar.', 'temaislabeya' ),
		),
		array(
			__( '¿Cuánto cuestan las piezas?', 'temaislabeya' ),
			__( 'Mostramos un precio de referencia en euros. La disponibilidad y el precio final se confirman por WhatsApp. El envío a Cuba se muestra aparte, no está sumado al total.', 'temaislabeya' ),
		),
		array(
			__( '¿Cómo compro?', 'temaislabeya' ),
			__( 'Estas piezas no se compran con el carrito: pulsa «Consultar disponibilidad por WhatsApp» y te enviamos el mensaje con tu lista de piezas ya escrito.', 'temaislabeya' ),
		),
		array(
			__( '¿Incluye instalación?', 'temaislabeya' ),
			__( 'No. Vendemos solo las piezas y te ayudamos a saber qué necesitas.', 'temaislabeya' ),
		),
	);
}

/**
 * Enlace a la guía solar si existe una página publicada con uno de los slugs habituales; '' si no.
 *
 * @return string
 */
function islabeya_armador_guia_url(): string {
	foreach ( array( 'guias/energia-solar', 'guia-solar', 'guias/solar' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page && 'publish' === $page->post_status ) {
			return get_permalink( $page );
		}
	}
	return '';
}

/** CSS y JS: solo en la página del armador (el JS con `defer`). */
function islabeya_enqueue_armador() {
	if ( ! islabeya_is_armador() ) {
		return;
	}
	wp_dequeue_style( 'islabeya-legal' ); // No lo usa.
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-armador', $uri . '/assets/css/armador.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/armador.css' ) );
	$defer = array(
		'in_footer' => true,
		'strategy'  => 'defer',
	);
	wp_enqueue_script( 'islabeya-armador-core', $uri . '/assets/js/armador-core.js', array(), islabeya_asset_version( 'assets/js/armador-core.js' ), $defer );
	wp_enqueue_script( 'islabeya-armador', $uri . '/assets/js/armador.js', array( 'islabeya-armador-core' ), islabeya_asset_version( 'assets/js/armador.js' ), $defer );
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_armador', 30 );

/**
 * Título y descripción de la página del armador.
 *
 * @param array $p Datos de islabeya_seo_page().
 * @return array
 */
function islabeya_armador_seo_page( $p ) {
	if ( ! islabeya_is_armador() ) {
		return $p;
	}
	$p['title'] = __( 'Armador de kits solares: inversor y batería para Cuba', 'temaislabeya' ) . ' | ' . ISLABEYA_SEO_SITE;
	$p['desc']  = islabeya_seo_trim( __( 'Indica tus equipos y las horas sin corriente y te sugerimos inversor, batería y accesorios del catálogo. Precio de referencia en euros; consulta la disponibilidad por WhatsApp.', 'temaislabeya' ) );
	return $p;
}
add_filter( 'islabeya_seo_page', 'islabeya_armador_seo_page' );

/**
 * JSON-LD propio de la página: ItemList de las piezas (cada una enlaza a su ficha, sin Offer) y FAQPage de las
 * preguntas visibles. Bloque aparte con @id propios: no repite Organization, WebSite ni BreadcrumbList.
 */
function islabeya_armador_schema() {
	if ( ! islabeya_is_armador() ) {
		return;
	}
	$url   = get_permalink();
	$items = array();
	foreach ( islabeya_armador_parts() as $i => $part ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'url'      => $part['u'],
			'name'     => $part['n'],
		);
	}
	$faq = array();
	foreach ( islabeya_armador_faq() as $row ) {
		$faq[] = array(
			'@type'          => 'Question',
			'name'           => $row[0],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $row[1],
			),
		);
	}
	$graph = array(
		'@context' => 'https://schema.org',
		'@graph'   => array_filter(
			array(
				$items ? array(
					'@type'           => 'ItemList',
					'@id'             => $url . '#piezas',
					'name'            => __( 'Piezas del armador de kits solares', 'temaislabeya' ),
					'itemListElement' => $items,
				) : null,
				array(
					'@type'      => 'FAQPage',
					'@id'        => $url . '#faq',
					'mainEntity' => $faq,
				),
			)
		),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON con JSON_HEX_TAG.
}
add_action( 'wp_head', 'islabeya_armador_schema', 30 );

/**
 * Crea la página del armador si no existe ninguna con su plantilla (idempotente; nunca toca una existente).
 *
 * @return int ID de la página (0 si no se pudo crear).
 */
function islabeya_armador_ensure_page(): int {
	$have = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => ISLABEYA_ARMADOR_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	if ( $have ) {
		return (int) $have[0];
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Armador de kits solares', 'temaislabeya' ),
			'post_name'    => ISLABEYA_ARMADOR_SLUG,
			'post_content' => '',
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_wp_page_template', ISLABEYA_ARMADOR_TEMPLATE );
	return (int) $id;
}

/**
 * Paso de migración: crea la página del armador.
 *
 * @return bool true: no queda nada por migrar.
 */
function islabeya_armador_page_step(): bool {
	islabeya_armador_ensure_page();
	return true;
}

/**
 * ¿Es esta categoría «Energía solar» o una de sus hijas?
 *
 * @param WP_Term|null $term Término de product_cat.
 * @return bool
 */
function islabeya_armador_is_solar_term( $term ): bool {
	if ( ! $term instanceof WP_Term || 'product_cat' !== $term->taxonomy ) {
		return false;
	}
	$solar = get_term_by( 'slug', 'energia-solar', 'product_cat' );
	return $solar && ( (int) $solar->term_id === (int) $term->term_id || term_is_ancestor_of( $solar, $term, 'product_cat' ) );
}

/**
 * Línea discreta «¿No sabes qué elegir? Arma tu kit».
 *
 * @return string HTML.
 */
function islabeya_armador_nudge_html(): string {
	return '<p class="islabeya-armador-nudge">' . esc_html__( '¿No sabes qué elegir?', 'temaislabeya' ) . ' <a href="' . esc_url( islabeya_armador_url() ) . '">' . esc_html__( 'Arma tu kit', 'temaislabeya' ) . '</a></p>';
}

/** Enlace al armador sobre el listado de la categoría «Energía solar» y sus hijas. */
function islabeya_armador_nudge_category() {
	if ( is_tax( 'product_cat' ) && islabeya_armador_is_solar_term( get_queried_object() ) ) {
		echo islabeya_armador_nudge_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro.
	}
}
add_action( 'woocommerce_before_shop_loop', 'islabeya_armador_nudge_category', 5 );

/**
 * Enlace al armador bajo la descripción de las fichas con datos de kit.
 *
 * @param WC_Product $product Producto.
 */
function islabeya_armador_nudge_product( $product ) {
	if ( $product instanceof WC_Product && '' !== (string) get_post_meta( $product->get_id(), '_islabeya_kit', true ) ) {
		echo islabeya_armador_nudge_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro.
	}
}
add_action( 'islabeya_product_after_desc', 'islabeya_armador_nudge_product' );

/** Estilo mínimo de esa línea (no carga armador.css fuera de su página). */
function islabeya_armador_nudge_css() {
	$cat = is_tax( 'product_cat' ) && islabeya_armador_is_solar_term( get_queried_object() );
	if ( $cat || is_singular( 'product' ) ) {
		wp_add_inline_style( 'islabeya-base', '.islabeya-armador-nudge{margin:12px 0;font-size:15px;color:var(--islabeya-color-text-secondary)}.islabeya-armador-nudge a{font-weight:700;text-decoration:underline}' );
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_armador_nudge_css', 30 );
