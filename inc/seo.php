<?php
/**
 * SEO técnico del tema: títulos y descripciones por tipo de página, canonical, Open Graph, robots, texto alternativo
 * y llms.txt. Con Yoast activo el tema solo corrige lo que falta (filtros `wpseo_*`; si el editor escribió el título o la
 * descripción en Yoast, manda el editor). Sin Yoast imprime lo mínimo (descripción, canonical, Open Graph, Twitter).
 *
 * @see docs/pasos-seo-1.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_SEO_SITE = 'IslaBeya';

/**
 * ¿Está activo Yoast SEO? (se mira en cada llamada: así se puede simular en las pruebas).
 *
 * @return bool
 */
function islabeya_seo_has_yoast() {
	return defined( 'WPSEO_VERSION' );
}

/**
 * Páginas privadas o de sistema: no se tocan (ya llevan su título y su noindex).
 *
 * @return bool
 */
function islabeya_seo_is_private() {
	return ( function_exists( 'islabeya_is_auth_page' ) && islabeya_is_auth_page() )
		|| ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) )
		|| ( function_exists( 'islabeya_is_wishlist_page' ) && islabeya_is_wishlist_page() )
		|| ( function_exists( 'islabeya_is_private_order_page' ) && islabeya_is_private_order_page() )
		|| ( function_exists( 'islabeya_is_dokan_panel' ) && islabeya_is_dokan_panel() );
}

/**
 * Texto plano recortado en una palabra entera.
 *
 * @param string $text Texto (puede traer HTML o shortcodes).
 * @param int    $max  Longitud máxima.
 * @return string
 */
function islabeya_seo_trim( $text, $max = 158 ) {
	$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $text ) ), ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max - 1 );
	$pos = mb_strrpos( $cut, ' ' );
	return rtrim( $pos ? mb_substr( $cut, 0, $pos ) : $cut, ' ,;:.-' ) . '…';
}

/**
 * Nombre de producto legible: si viene todo en mayúsculas pasa a «Título».
 *
 * @param string $name Nombre.
 * @return string
 */
function islabeya_seo_product_name( $name ) {
	$name = trim( wp_strip_all_tags( $name ) );
	return ( mb_strtoupper( $name ) === $name && mb_strtolower( $name ) !== $name ) ? mb_convert_case( mb_strtolower( $name ), MB_CASE_TITLE ) : $name;
}

/**
 * ¿Es una página legal? (privacidad, devoluciones, términos, cookies).
 *
 * @param WP_Post $page Página.
 * @return bool
 */
function islabeya_seo_is_legal_page( $page ) {
	return ( (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $page->ID )
		|| (bool) preg_match( '/^(privacy|politica|terminos|terms|cookies|aviso-legal)/', $page->post_name );
}

/**
 * Valor que el editor escribió en Yoast para la página actual (título o descripción), o ''.
 *
 * @param string $what title|desc.
 * @return string
 */
function islabeya_seo_editor_value( $what ) {
	if ( ! islabeya_seo_has_yoast() || ( function_exists( 'islabeya_cp_is' ) && islabeya_cp_is() ) ) { // Categoría × provincia: título y meta propios.
		return '';
	}
	$obj = get_queried_object();
	if ( $obj instanceof WP_Post ) {
		return trim( (string) get_post_meta( $obj->ID, 'title' === $what ? '_yoast_wpseo_title' : '_yoast_wpseo_metadesc', true ) );
	}
	if ( $obj instanceof WP_Term && class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
		$value = WPSEO_Taxonomy_Meta::get_term_meta( $obj, $obj->taxonomy, 'title' === $what ? 'title' : 'desc' );
		return is_string( $value ) ? trim( $value ) : '';
	}
	return '';
}

/**
 * Datos SEO de la página actual: type, title (sin sufijo de marca; la portada lleva el suyo), desc, canonical,
 * og_type e image. Devuelve null si el tema no gestiona esta página (privadas, 404, búsquedas, sin plantilla).
 *
 * @return array|null
 */
function islabeya_seo_page() {
	if ( is_admin() || is_feed() || is_404() || is_search() || islabeya_seo_is_private() ) {
		return null;
	}
	$p      = array(
		'type'      => '',
		'title'     => '',
		'desc'      => '',
		'canonical' => '',
		'og_type'   => 'website',
		'image'     => 0,
	);
	$paged  = max( 1, (int) get_query_var( 'paged' ) );
	$pagina = static function ( $url ) use ( $paged ) {
		return $paged > 1 ? trailingslashit( $url ) . 'page/' . $paged . '/' : $url;
	};

	if ( is_front_page() ) {
		$cats = array_slice( wp_list_pluck( islabeya_header_categories(), 'name' ), 0, 4 );
		$p    = array_merge(
			$p,
			array(
				'type'      => 'home',
				'title'     => __( 'Productos para Cuba con entrega por provincias', 'temaislabeya' ) . ' | ' . ISLABEYA_SEO_SITE,
				'desc'      => islabeya_seo_trim(
					sprintf(
						/* translators: %s: categorías principales. */
						__( 'IslaBeya es un marketplace para comprar productos para Cuba%s, con entrega a domicilio o recogida en tienda según la provincia.', 'temaislabeya' ),
						$cats ? ': ' . wp_sprintf( '%l', array_map( 'mb_strtolower', $cats ) ) : ''
					)
				),
				'canonical' => home_url( '/' ),
			)
		);
	} elseif ( is_singular( 'product' ) ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return null;
		}
		$name   = islabeya_seo_product_name( $product->get_name() );
		$suffix = ' ' . __( 'para Cuba', 'temaislabeya' ) . ' | ' . ISLABEYA_SEO_SITE;
		$info   = islabeya_delivery_info( $product );
		$body   = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
		$p      = array_merge(
			$p,
			array(
				'type'      => 'product',
				'title'     => mb_strlen( $name . $suffix ) <= 65 ? $name . $suffix : $name . ' | ' . ISLABEYA_SEO_SITE,
				'desc'      => islabeya_seo_trim(
					sprintf(
						/* translators: 1: producto, 2: envío o recogida, 3: resumen. */
						__( 'Compra %1$s para Cuba en IslaBeya. %2$s. %3$s', 'temaislabeya' ),
						$name,
						$info['ship']['text'],
						islabeya_seo_trim( $body, 90 )
					)
				),
				'canonical' => get_permalink( $product->get_id() ),
				'og_type'   => 'product',
				'image'     => (int) $product->get_image_id(),
			)
		);
	} elseif ( is_tax( array( 'product_cat', 'product_brand' ) ) ) {
		$term  = get_queried_object();
		$brand = 'product_brand' === $term->taxonomy;
		$desc  = islabeya_seo_trim( term_description( $term->term_id ) );
		$p     = array_merge(
			$p,
			array(
				'type'      => $brand ? 'brand' : 'category',
				'title'     => $brand
					/* translators: %s: marca. */
					? sprintf( __( '%s: productos para Cuba | IslaBeya', 'temaislabeya' ), $term->name )
					/* translators: %s: categoría. */
					: sprintf( __( '%s para Cuba: comprar online | IslaBeya', 'temaislabeya' ), $term->name ),
				'desc'      => $desc ? $desc : islabeya_seo_trim(
					sprintf(
						/* translators: 1: categoría o marca, 2: número de productos con su unidad. */
						__( 'Compra %1$s para Cuba en IslaBeya: %2$s con entrega a domicilio o recogida en tienda según la provincia.', 'temaislabeya' ),
						$term->name,
						islabeya_store_count_text( (int) $term->count )
					)
				),
				'canonical' => $pagina( get_term_link( $term ) ),
				'image'     => (int) get_term_meta( $term->term_id, 'thumbnail_id', true ),
			)
		);
	} elseif ( function_exists( 'islabeya_listing_vendor' ) && islabeya_listing_vendor() ) {
		$vendor = islabeya_listing_vendor();
		$info   = dokan_get_store_info( $vendor->ID );
		$name   = islabeya_store_name( $vendor->ID );
		$city   = ! empty( $info['address']['city'] ) ? (string) $info['address']['city'] : '';
		$bio    = ! empty( $info['vendor_biography'] ) ? islabeya_seo_trim( $info['vendor_biography'] ) : '';
		$p      = array_merge(
			$p,
			array(
				'type'      => 'store',
				/* translators: 1: tienda, 2: ciudad con guion o vacío. */
				'title'     => sprintf( __( '%1$s%2$s | Tienda en IslaBeya', 'temaislabeya' ), $name, $city ? ' – ' . $city : '' ),
				'desc'      => $bio ? $bio : islabeya_seo_trim(
					sprintf(
						/* translators: 1: tienda, 2: lugar, 3: número de productos. */
						__( 'Compra en %1$s%2$s a través de IslaBeya: %3$s con entrega a domicilio o recogida en tienda según la provincia.', 'temaislabeya' ),
						$name,
						$city ? ', ' . $city : '',
						islabeya_store_count_text( (int) $GLOBALS['wp_query']->found_posts )
					)
				),
				'canonical' => $pagina( dokan_get_store_url( $vendor->ID ) ),
				'image'     => ! empty( $info['banner'] ) ? (int) $info['banner'] : ( ! empty( $info['gravatar'] ) ? (int) $info['gravatar'] : 0 ),
			)
		);
	} elseif ( function_exists( 'islabeya_is_store_listing' ) && islabeya_is_store_listing() ) {
		$p = array_merge(
			$p,
			array(
				'type'      => 'stores',
				'title'     => __( 'Tiendas online con entrega en Cuba', 'temaislabeya' ) . ' | ' . ISLABEYA_SEO_SITE,
				'desc'      => islabeya_seo_trim(
					__( 'Conoce las tiendas de IslaBeya con productos para Cuba, entrega a domicilio o recogida en tienda según la provincia. Compara y elige la tuya.', 'temaislabeya' )
				),
				'canonical' => get_permalink( get_queried_object_id() ),
			)
		);
	} elseif ( is_post_type_archive( 'product' ) || ( function_exists( 'is_shop' ) && is_shop() ) ) {
		$offers = function_exists( 'islabeya_listing_filters' ) && islabeya_listing_filters()['oferta'];
		$p      = array_merge(
			$p,
			array(
				'type'      => $offers ? 'offers' : 'shop',
				'title'     => ( $offers ? __( 'Ofertas en productos para Cuba', 'temaislabeya' ) : __( 'Todos los productos para Cuba', 'temaislabeya' ) ) . ' | ' . ISLABEYA_SEO_SITE,
				'desc'      => islabeya_seo_trim(
					$offers
						? __( 'Ofertas de IslaBeya: productos para Cuba con descuento, con entrega a domicilio o recogida en tienda según la provincia.', 'temaislabeya' )
						: __( 'Catálogo de IslaBeya: productos de varias tiendas para Cuba, con entrega a domicilio o recogida en tienda según la provincia.', 'temaislabeya' )
				),
				'canonical' => $pagina( wc_get_page_permalink( 'shop' ) ),
			)
		);
	} elseif ( is_page() ) {
		$page = get_queried_object();
		$p    = array_merge(
			$p,
			array(
				'type'      => islabeya_seo_is_legal_page( $page ) ? 'legal' : 'page',
				'title'     => get_the_title( $page ) . ' | ' . ISLABEYA_SEO_SITE,
				'desc'      => islabeya_seo_is_legal_page( $page )
					/* translators: %s: título de la página. */
					? islabeya_seo_trim( sprintf( __( '%s de IslaBeya, marketplace de productos para Cuba: información para compradores y vendedores.', 'temaislabeya' ), get_the_title( $page ) ) )
					: ( has_excerpt( $page ) ? islabeya_seo_trim( get_the_excerpt( $page ) ) : islabeya_seo_trim( $page->post_content ) ),
				'canonical' => get_permalink( $page ),
				'image'     => (int) get_post_thumbnail_id( $page ),
			)
		);
	} elseif ( is_home() || is_singular( 'post' ) || is_category() ) {
		$obj      = get_queried_object();
		$post     = $obj instanceof WP_Post;
		$blog     = (int) get_option( 'page_for_posts' );
		$blog_url = $blog ? get_permalink( $blog ) : home_url( '/' );
		$p        = array_merge(
			$p,
			array(
				'type'      => 'blog',
				'title'     => ( $post ? get_the_title( $obj ) : ( $obj instanceof WP_Term ? $obj->name : __( 'Blog: guías para comprar productos para Cuba', 'temaislabeya' ) ) ) . ' | ' . ISLABEYA_SEO_SITE,
				'desc'      => $post ? islabeya_seo_trim( has_excerpt( $obj ) ? get_the_excerpt( $obj ) : $obj->post_content ) : islabeya_seo_trim( __( 'Guías y consejos de IslaBeya para comprar y enviar productos a Cuba.', 'temaislabeya' ) ),
				'canonical' => $post ? get_permalink( $obj ) : ( $obj instanceof WP_Term ? $pagina( get_term_link( $obj ) ) : $pagina( $blog_url ) ),
				'og_type'   => $post ? 'article' : 'website',
				'image'     => $post ? (int) get_post_thumbnail_id( $obj ) : 0,
			)
		);
	} else {
		return null;
	}
	return apply_filters( 'islabeya_seo_page', $p );
}

/**
 * Imagen para Open Graph: la de la página o la del sitio.
 *
 * @param array $p Datos de islabeya_seo_page().
 * @return string URL.
 */
function islabeya_seo_image_url( $p ) {
	if ( ! empty( $p['image_url'] ) ) { // Imagen del tema (no es un adjunto).
		return $p['image_url'];
	}
	$url = $p['image'] ? wp_get_attachment_image_url( (int) $p['image'], 'large' ) : '';
	return $url ? $url : get_template_directory_uri() . '/assets/img/Open%20graph.png';
}

/*
 * ---------- Yoast: título, descripción, Open Graph y canonical ----------
 */

/**
 * Imagen al compartir cuando Yoast no tiene una propia de la página (corre antes de su imagen por defecto).
 * Twitter usa la misma og:image.
 *
 * @param \Yoast\WP\SEO\Values\Open_Graph\Images $images Imágenes de Yoast.
 * @return \Yoast\WP\SEO\Values\Open_Graph\Images
 */
function islabeya_seo_wpseo_og_image( $images ) {
	$p = $images->has_images() ? null : islabeya_seo_page();
	if ( $p ) {
		$images->add_image_by_url( islabeya_seo_image_url( $p ) );
	}
	return $images;
}
add_filter( 'wpseo_add_opengraph_additional_images', 'islabeya_seo_wpseo_og_image' );

/**
 * Título final para Yoast.
 *
 * @param string $title Título de Yoast.
 * @return string
 */
function islabeya_seo_wpseo_title( $title ) {
	$p = islabeya_seo_page();
	return ( $p && ! islabeya_seo_editor_value( 'title' ) ) ? $p['title'] : $title;
}
add_filter( 'wpseo_title', 'islabeya_seo_wpseo_title', 20 );
add_filter( 'wpseo_opengraph_title', 'islabeya_seo_wpseo_title', 20 );
add_filter( 'wpseo_twitter_title', 'islabeya_seo_wpseo_title', 20 );

/**
 * Descripción final para Yoast.
 *
 * @param string $desc Descripción de Yoast.
 * @return string
 */
function islabeya_seo_wpseo_desc( $desc ) {
	$p = islabeya_seo_page();
	return ( $p && $p['desc'] && ! islabeya_seo_editor_value( 'desc' ) ) ? $p['desc'] : $desc;
}
add_filter( 'wpseo_metadesc', 'islabeya_seo_wpseo_desc', 20 );
add_filter( 'wpseo_opengraph_desc', 'islabeya_seo_wpseo_desc', 20 );
add_filter( 'wpseo_twitter_description', 'islabeya_seo_wpseo_desc', 20 );

/**
 * Tipo de Open Graph: producto y artículo reales; el resto, sitio.
 *
 * @param string $type Tipo de Yoast.
 * @return string
 */
function islabeya_seo_wpseo_og_type( $type ) {
	$p = islabeya_seo_page();
	return $p ? $p['og_type'] : $type;
}
add_filter( 'wpseo_opengraph_type', 'islabeya_seo_wpseo_og_type', 20 );

/**
 * Canonical: solo donde Yoast no da ninguno (tiendas, listados con filtros u orden) y siempre la versión limpia.
 *
 * @param string|false $canonical URL de Yoast.
 * @return string|false
 */
function islabeya_seo_wpseo_canonical( $canonical ) {
	if ( $canonical ) {
		return $canonical;
	}
	$p = islabeya_seo_page();
	return $p && $p['canonical'] ? $p['canonical'] : $canonical;
}
add_filter( 'wpseo_canonical', 'islabeya_seo_wpseo_canonical', 20 );

/**
 * Yoast no imprime canonical en páginas noindex; el filtro de entrega y la combinación vacía de categoría × provincia
 * lo necesitan (auto-referente limpio, sin `?entrega=`).
 */
function islabeya_seo_noindex_canonical() {
	$p = islabeya_seo_has_yoast() ? islabeya_seo_page() : null;
	if ( $p && $p['canonical'] && ( ( function_exists( 'islabeya_listing_noindex' ) && islabeya_listing_noindex() ) || ( function_exists( 'islabeya_cp_noindex' ) && islabeya_cp_noindex() ) ) ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $p['canonical'] ) );
	}
}
add_action( 'wp_head', 'islabeya_seo_noindex_canonical', 2 );

/*
 * ---------- Sin Yoast: título, descripción, canonical, Open Graph y Twitter ----------
 */

/**
 * Título de la pestaña sin Yoast: el de islabeya_seo_page() ya lleva la marca.
 *
 * @param string $title Título previo.
 * @return string
 */
function islabeya_seo_pre_title( $title ) {
	$p = islabeya_seo_has_yoast() ? null : islabeya_seo_page();
	return $p ? $p['title'] : $title;
}
add_filter( 'pre_get_document_title', 'islabeya_seo_pre_title', 20 );

/**
 * Metas del <head> sin Yoast.
 */
function islabeya_seo_head() {
	if ( islabeya_seo_has_yoast() ) {
		return;
	}
	$p = islabeya_seo_page();
	if ( ! $p ) {
		return;
	}
	remove_action( 'wp_head', 'rel_canonical' ); // El canonical lo imprime el tema (también en listados y tiendas).
	$meta = static function ( $attr, $name, $value ) {
		if ( '' !== (string) $value ) {
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attr ), esc_attr( $name ), esc_attr( $value ) );
		}
	};
	$meta( 'name', 'description', $p['desc'] );
	if ( $p['canonical'] ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $p['canonical'] ) );
	}
	$meta( 'property', 'og:locale', get_locale() );
	$meta( 'property', 'og:type', $p['og_type'] );
	$meta( 'property', 'og:title', $p['title'] );
	$meta( 'property', 'og:description', $p['desc'] );
	$meta( 'property', 'og:url', $p['canonical'] );
	$meta( 'property', 'og:site_name', ISLABEYA_SEO_SITE );
	$meta( 'property', 'og:image', islabeya_seo_image_url( $p ) );
	$meta( 'name', 'twitter:card', 'summary_large_image' );
}
add_action( 'wp_head', 'islabeya_seo_head', 1 );

/*
 * ---------- Robots con Yoast (wp_robots no se imprime cuando Yoast está activo) ----------
 */

/**
 * Páginas sin valor en buscadores: 404, fechas, etiquetas, autor, búsqueda y adjuntos.
 *
 * @return bool
 */
function islabeya_seo_is_noindex_type() {
	return is_404() || is_date() || is_tag() || is_author() || is_search() || is_attachment() || islabeya_seo_is_empty_term();
}

/**
 * ¿Es una categoría o marca de producto sin productos?
 *
 * @return bool
 */
function islabeya_seo_is_empty_term() {
	$term = is_tax( array( 'product_cat', 'product_brand' ) ) ? get_queried_object() : null;
	if ( ! $term instanceof WP_Term ) {
		return false;
	}
	$kids = get_terms(
		array(
			'taxonomy'   => $term->taxonomy,
			'child_of'   => $term->term_id,
			'fields'     => 'count',
			'hide_empty' => true,
		)
	);
	return 0 === (int) $term->count && ! (int) $kids;
}

/**
 * Robots de Yoast: 404, etiquetas, fechas, autor, búsqueda, adjuntos, categorías vacías y condiciones de tienda.
 *
 * @param string $robots Valor de Yoast.
 * @return string
 */
function islabeya_seo_wpseo_robots( $robots ) {
	$toc = function_exists( 'islabeya_store_toc_seller' ) && islabeya_store_toc_seller();
	return ( $toc || islabeya_seo_is_noindex_type() ) ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'islabeya_seo_wpseo_robots', 20 );

/**
 * Lo mismo sin Yoast (categorías vacías; lo demás ya lo hacen fallbacks.php y dokan-store-pages.php).
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_seo_wp_robots( $robots ) {
	return islabeya_seo_is_empty_term() ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'islabeya_seo_wp_robots' );

/*
 * ---------- Texto alternativo ----------
 */

/**
 * Alt de una imagen de producto: el del adjunto o, si está vacío, el nombre del producto.
 *
 * @param int    $attachment_id Adjunto.
 * @param string $fallback      Nombre del producto, tienda o categoría.
 * @return string
 */
function islabeya_seo_image_alt( $attachment_id, $fallback ) {
	$alt = trim( (string) get_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', true ) );
	return '' !== $alt ? $alt : islabeya_seo_product_name( $fallback );
}

/**
 * Las imágenes que se piden con `islabeya_alt_fallback` (tarjetas de producto) toman el nombre si no tienen alt.
 * Las decorativas (alt="" explícito sin esa marca) no se tocan.
 *
 * @param array   $attr       Atributos.
 * @param WP_Post $attachment Adjunto.
 * @return array
 */
function islabeya_seo_attachment_attributes( $attr, $attachment ) {
	if ( isset( $attr['data-islabeya-alt'] ) ) {
		if ( '' === trim( (string) ( $attr['alt'] ?? '' ) ) ) {
			$attr['alt'] = islabeya_seo_image_alt( $attachment->ID, (string) $attr['data-islabeya-alt'] );
		}
		unset( $attr['data-islabeya-alt'] );
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'islabeya_seo_attachment_attributes', 20, 2 );

/*
 * ---------- llms.txt de Yoast ----------
 */

/**
 * Descripción de cada enlace de llms.txt sin HTML, emojis ni saltos.
 *
 * @param string $description Descripción de Yoast.
 * @return string
 */
function islabeya_seo_llms_description( $description ) {
	$text = preg_replace( '/[\x{1F000}-\x{1FFFF}\x{2600}-\x{27BF}\x{FE0F}]/u', '', (string) $description );
	return islabeya_seo_trim( $text, 160 );
}
add_filter( 'wpseo_llmstxt_link_description', 'islabeya_seo_llms_description', 20 );
