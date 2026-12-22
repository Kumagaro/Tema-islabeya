<?php
/**
 * Datos estructurados (JSON-LD): Organization, WebSite con búsqueda, WebPage, BreadcrumbList, ItemList de listados,
 * tienda (Store) y el Product de WooCommerce completado (marca, galería, envío, devoluciones). Con Yoast se usan sus
 * filtros (`wpseo_schema_*`) para no duplicar; sin Yoast el tema imprime un solo grafo mínimo. El Product lo genera
 * siempre WooCommerce (content-single-product.php) y aquí solo se enriquece. Sin reseñas reales no hay AggregateRating.
 *
 * @see docs/pasos-seo-1.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Quita valores vacíos (cadenas, null, listas vacías) de forma recursiva; conserva 0 y false.
 *
 * @param array $data Datos.
 * @return array
 */
function islabeya_seo_prune( array $data ) {
	foreach ( $data as $key => $value ) {
		if ( is_array( $value ) ) {
			$value = islabeya_seo_prune( $value );
		}
		if ( '' === $value || null === $value || array() === $value ) {
			unset( $data[ $key ] );
		} else {
			$data[ $key ] = $value;
		}
	}
	return $data;
}

/**
 * Logo de la organización: PNG del tema con sus medidas reales.
 *
 * @return array{url:string,width:int,height:int}
 */
function islabeya_seo_logo() {
	$file = get_template_directory() . '/assets/img/Open graph.png';
	$size = is_readable( $file ) ? wp_getimagesize( $file ) : false;
	return array(
		'url'    => get_template_directory_uri() . '/assets/img/Open%20graph.png',
		'width'  => $size ? (int) $size[0] : 0,
		'height' => $size ? (int) $size[1] : 0,
	);
}

/**
 * Organización IslaBeya con los datos del pie (teléfono, correo, dirección, redes).
 *
 * @param array $base Datos que ya trae Yoast (para conservar sus @id).
 * @return array
 */
function islabeya_seo_org( array $base = array() ) {
	$logo         = islabeya_seo_logo();
	$id           = $base['@id'] ?? home_url( '/#organization' );
	$parts        = array_map( 'trim', explode( ',', islabeya_contact( 'address' ) ) );
	$addr         = ( 5 === count( $parts ) && ctype_digit( $parts[2] ) ) ? array(
		'@type'           => 'PostalAddress',
		'streetAddress'   => $parts[0],
		'addressLocality' => $parts[1],
		'postalCode'      => $parts[2],
		'addressRegion'   => $parts[3],
		'addressCountry'  => 'ES',
	) : array();
	$tel          = islabeya_contact( 'phone' );
	$mail         = islabeya_contact( 'email' );
	$org          = array(
		'@type'        => 'Organization',
		'@id'          => $id,
		'name'         => ISLABEYA_SEO_SITE,
		'url'          => home_url( '/' ),
		'description'  => __( 'Marketplace para comprar productos para Cuba, con entrega a domicilio o recogida en tienda por provincias.', 'temaislabeya' ),
		'logo'         => array(
			'@type'      => 'ImageObject',
			'@id'        => $base['logo']['@id'] ?? home_url( '/#logo' ),
			'url'        => $logo['url'],
			'contentUrl' => $logo['url'],
			'width'      => $logo['width'],
			'height'     => $logo['height'],
			'caption'    => ISLABEYA_SEO_SITE,
		),
		'sameAs'       => array_values( array_filter( array( islabeya_contact( 'facebook' ), islabeya_contact( 'instagram' ) ) ) ),
		'email'        => $mail,
		'telephone'    => $tel,
		'address'      => $addr,
		'contactPoint' => array(
			array(
				'@type'             => 'ContactPoint',
				'contactType'       => 'customer service',
				'telephone'         => $tel,
				'email'             => $mail,
				'areaServed'        => array( 'CU', 'ES' ),
				'availableLanguage' => 'es',
			),
		),
	);
	$org['image'] = array( '@id' => $org['logo']['@id'] );
	return islabeya_seo_prune( array_merge( $base, $org ) );
}

/**
 * Sitio web con el buscador de productos.
 *
 * @param array $base Datos que ya trae Yoast.
 * @return array
 */
function islabeya_seo_website( array $base = array() ) {
	$web = array(
		'@type'           => 'WebSite',
		'@id'             => $base['@id'] ?? home_url( '/#website' ),
		'url'             => home_url( '/' ),
		'name'            => ISLABEYA_SEO_SITE,
		'description'     => __( 'Marketplace para comprar productos para Cuba, con entrega por provincias.', 'temaislabeya' ),
		'inLanguage'      => 'es',
		'publisher'       => array( '@id' => home_url( '/#organization' ) ),
		'potentialAction' => array(
			array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => islabeya_seo_search_url(),
				),
				'query-input' => 'required name=search_term_string',
			),
		),
	);
	return islabeya_seo_prune( array_merge( $base, $web ) );
}

/**
 * Plantilla de la URL de búsqueda de productos.
 *
 * @return string
 */
function islabeya_seo_search_url() {
	return home_url( '/?s={search_term_string}&post_type=product' );
}

/**
 * Migas de la página: lista de [nombre, url].
 *
 * @param array $p Datos de islabeya_seo_page().
 * @return array[]
 */
function islabeya_seo_crumbs( $p ) {
	$home   = array( __( 'Inicio', 'temaislabeya' ), home_url( '/' ) );
	$obj    = get_queried_object();
	$crumbs = array( $home );
	switch ( $p['type'] ) {
		case 'product':
			$cats = wc_get_product_terms( $obj->ID, 'product_cat' );
			if ( $cats ) {
				foreach ( array_reverse( get_ancestors( $cats[0]->term_id, 'product_cat', 'taxonomy' ) ) as $up ) {
					$term = get_term( $up, 'product_cat' );
					if ( $term instanceof WP_Term ) {
						$crumbs[] = array( $term->name, get_term_link( $term ) );
					}
				}
				$crumbs[] = array( $cats[0]->name, get_term_link( $cats[0] ) );
			}
			$crumbs[] = array( islabeya_seo_product_name( get_the_title( $obj ) ), $p['canonical'] );
			break;
		case 'category':
		case 'brand':
			foreach ( array_reverse( get_ancestors( $obj->term_id, $obj->taxonomy, 'taxonomy' ) ) as $up ) {
				$term = get_term( $up, $obj->taxonomy );
				if ( $term instanceof WP_Term ) {
					$crumbs[] = array( $term->name, get_term_link( $term ) );
				}
			}
			$crumbs[] = array( $obj->name, get_term_link( $obj ) );
			break;
		case 'shop':
		case 'offers':
			$crumbs[] = array( __( 'Todos los productos', 'temaislabeya' ), wc_get_page_permalink( 'shop' ) );
			break;
		case 'stores':
			$crumbs[] = array( __( 'Tiendas', 'temaislabeya' ), $p['canonical'] );
			break;
		case 'store':
			$crumbs[] = array( __( 'Tiendas', 'temaislabeya' ), islabeya_url( 'stores' ) );
			$crumbs[] = array( islabeya_store_name( islabeya_listing_vendor()->ID ), $p['canonical'] );
			break;
		case 'page':
		case 'legal':
			$crumbs[] = array( get_the_title( $obj ), $p['canonical'] );
			break;
		default:
			return array();
	}
	return apply_filters( 'islabeya_seo_crumbs', $crumbs, $p );
}

/**
 * BreadcrumbList a partir de las migas.
 *
 * @param array  $crumbs Migas.
 * @param string $url    URL de la página (para el @id).
 * @return array
 */
function islabeya_seo_breadcrumb( array $crumbs, $url ) {
	$items = array();
	foreach ( array_values( $crumbs ) as $i => $crumb ) {
		if ( is_wp_error( $crumb[1] ) ) {
			continue;
		}
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => $crumb[0],
			'item'     => $crumb[1],
		);
	}
	return array(
		'@type'           => 'BreadcrumbList',
		'@id'             => $url . '#breadcrumb',
		'itemListElement' => $items,
	);
}

/**
 * ItemList con los productos de la página del listado (solo URLs; el detalle está en cada ficha).
 *
 * @param array $p Datos de islabeya_seo_page().
 * @return array
 */
function islabeya_seo_itemlist( $p ) {
	global $wp_query;
	if ( ! in_array( $p['type'], array( 'category', 'brand', 'shop', 'store' ), true ) || empty( $wp_query->posts ) ) {
		return array();
	}
	$items = array();
	foreach ( array_slice( $wp_query->posts, 0, 24 ) as $i => $post ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'url'      => get_permalink( $post ),
		);
	}
	return array(
		'@type'           => 'ItemList',
		'itemListElement' => $items,
	);
}

/**
 * Pieza WebPage (o CollectionPage en los listados).
 *
 * @param array $p    Datos de islabeya_seo_page().
 * @param array $base Pieza que ya trae Yoast.
 * @return array
 */
function islabeya_seo_webpage( $p, array $base = array() ) {
	$collection = in_array( $p['type'], array( 'category', 'brand', 'shop', 'offers', 'store', 'stores' ), true );
	$page       = array(
		'@type'       => $collection ? 'CollectionPage' : 'WebPage',
		'@id'         => $base['@id'] ?? $p['canonical'] . '#webpage',
		'url'         => $p['canonical'],
		'name'        => $p['title'],
		'description' => $p['desc'],
		'inLanguage'  => 'es',
		'isPartOf'    => array( '@id' => home_url( '/#website' ) ),
	);
	if ( 'product' === $p['type'] ) {
		$page['mainEntity'] = array( '@id' => get_permalink( get_queried_object_id() ) . '#product' );
	} elseif ( islabeya_seo_itemlist( $p ) ) {
		$page['mainEntity'] = islabeya_seo_itemlist( $p );
	}
	if ( islabeya_seo_crumbs( $p ) ) {
		$page['breadcrumb'] = array( '@id' => $p['canonical'] . '#breadcrumb' );
	}
	return islabeya_seo_prune( array_merge( $base, $page ) );
}

/**
 * Tienda del vendedor: Store con nombre, logo, dirección de recogida y zona de servicio.
 *
 * @param WP_User $vendor Vendedor.
 * @param string  $url    URL de la tienda.
 * @return array
 */
function islabeya_seo_store_piece( $vendor, $url ) {
	$info   = dokan_get_store_info( $vendor->ID );
	$addr   = isset( $info['address'] ) && is_array( $info['address'] ) ? $info['address'] : array();
	$state  = ! empty( $addr['state'] ) ? (string) $addr['state'] : '';
	$states = function_exists( 'WC' ) && WC()->countries ? WC()->countries->get_states( 'CU' ) : array();
	$logo   = ! empty( $info['gravatar'] ) ? (string) wp_get_attachment_image_url( (int) $info['gravatar'], 'full' ) : '';
	return islabeya_seo_prune(
		array(
			'@type'              => 'Store',
			'@id'                => $url . '#store',
			'name'               => islabeya_store_name( $vendor->ID ),
			'url'                => $url,
			'image'              => $logo,
			'logo'               => $logo,
			'description'        => ! empty( $info['vendor_biography'] ) ? islabeya_seo_trim( $info['vendor_biography'], 300 ) : '',
			'address'            => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $addr['street_1'] ?? '',
				'addressLocality' => $addr['city'] ?? '',
				'addressRegion'   => $states[ $state ] ?? $state,
				'addressCountry'  => $addr['country'] ?? '',
			),
			'areaServed'         => array(
				'@type' => 'Country',
				'name'  => 'Cuba',
			),
			'parentOrganization' => array( '@id' => home_url( '/#organization' ) ),
		)
	);
}

/**
 * Grafo completo de la página (sin Yoast) o solo las piezas que Yoast no da (tienda).
 *
 * @param bool $only_missing true: solo WebPage, migas y Store (tiendas con Yoast).
 * @return array
 */
function islabeya_seo_graph( $only_missing = false ) {
	$p = islabeya_seo_page();
	if ( ! $p ) {
		return array();
	}
	$graph = array();
	if ( ! $only_missing ) {
		$graph[] = islabeya_seo_org();
		$graph[] = islabeya_seo_website();
	}
	$graph[] = islabeya_seo_webpage( $p );
	$crumbs  = islabeya_seo_crumbs( $p );
	if ( $crumbs ) {
		$graph[] = islabeya_seo_breadcrumb( $crumbs, $p['canonical'] );
	}
	if ( 'store' === $p['type'] ) {
		$graph[] = islabeya_seo_store_piece( islabeya_listing_vendor(), $p['canonical'] );
	}
	return apply_filters( 'islabeya_seo_graph_pieces', $graph, $p );
}

/**
 * Imprime el JSON-LD: el grafo mínimo sin Yoast; con Yoast, solo las piezas de la tienda individual.
 */
function islabeya_seo_print_jsonld() {
	$yoast = islabeya_seo_has_yoast();
	$p     = islabeya_seo_page();
	if ( ! $p || ( $yoast && 'store' !== $p['type'] ) ) {
		return;
	}
	$graph = islabeya_seo_graph( $yoast );
	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON con JSON_HEX_TAG.
	}
}
add_action( 'wp_head', 'islabeya_seo_print_jsonld', 5 );

/*
 * ---------- Yoast ----------
 */

add_filter(
	'wpseo_schema_organization',
	static function ( $data ) {
		return islabeya_seo_org( is_array( $data ) ? $data : array() );
	}
);

add_filter(
	'wpseo_schema_website',
	static function ( $data ) {
		return islabeya_seo_website( is_array( $data ) ? $data : array() );
	}
);

add_filter(
	'wpseo_json_ld_search_url',
	static function () {
		return islabeya_seo_search_url();
	}
);

/**
 * WebPage de Yoast: enlaza el Product de WooCommerce (mainEntity) y añade el ItemList del listado.
 */
add_filter(
	'wpseo_schema_webpage',
	static function ( $data ) {
		$p = islabeya_seo_page();
		if ( ! $p || ! is_array( $data ) ) {
			return $data;
		}
		if ( 'product' === $p['type'] ) {
			$data['mainEntity'] = array( array( '@id' => get_permalink( get_queried_object_id() ) . '#product' ) );
		} elseif ( islabeya_seo_itemlist( $p ) ) {
			$data['mainEntity'] = islabeya_seo_itemlist( $p );
		}
		return $data;
	}
);

/**
 * Migas de la ficha con la categoría (como las visibles): Inicio › Categoría › Producto.
 */
add_filter(
	'wpseo_breadcrumb_links',
	static function ( $links ) {
		$p = islabeya_seo_page();
		if ( ! $p || 'product' !== $p['type'] ) {
			return $links;
		}
		$links = array();
		foreach ( islabeya_seo_crumbs( $p ) as $crumb ) {
			$links[] = array(
				'url'  => $crumb[1],
				'text' => $crumb[0],
			);
		}
		return $links;
	}
);

/*
 * ---------- Product de WooCommerce ----------
 */

/**
 * Envío del producto (OfferShippingDetails) con la regla de entrega real. Recogida sola: sin envío declarado.
 *
 * @param WC_Product $product Producto.
 * @return array[]
 */
function islabeya_seo_shipping_details( $product ) {
	$info     = islabeya_delivery_info( $product );
	$currency = get_woocommerce_currency();
	$build    = static function ( $rate, $min, $max, $region = '' ) use ( $currency ) {
		return islabeya_seo_prune(
			array(
				'@type'               => 'OfferShippingDetails',
				'shippingRate'        => array(
					'@type'    => 'MonetaryAmount',
					'value'    => (float) $rate,
					'currency' => $currency,
				),
				'shippingDestination' => array(
					'@type'          => 'DefinedRegion',
					'addressCountry' => 'CU',
					'addressRegion'  => $region,
				),
				'deliveryTime'        => array(
					'@type'       => 'ShippingDeliveryTime',
					'transitTime' => array(
						'@type'    => 'QuantitativeValue',
						'minValue' => (int) $min,
						'maxValue' => (int) $max,
						'unitCode' => 'DAY',
					),
				),
			)
		);
	};
	$out      = array();
	if ( 'R1' === $info['rule'] ) { // Recogida en tienda: solo se declara el domicilio de las zonas que lo ofrecen.
		foreach ( $info['delivery_zones'] as $zone ) {
			if ( empty( $zone['ambitos'] ) ) {
				continue;
			}
			$out[] = $build(
				min( wp_list_pluck( $zone['ambitos'], 'costo' ) ),
				min( array_map( static fn( $a ) => $a['dias']['min'], $zone['ambitos'] ) ),
				max( array_map( static fn( $a ) => $a['dias']['max'], $zone['ambitos'] ) ),
				$zone['provincia']
			);
		}
	} elseif ( 'envio' === $info['mode'] && $info['free_pill'] ) {
		$id      = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$regions = array();
		if ( 'R4' === $info['rule'] ) {
			$terms = wp_get_post_terms( $id, 'provincia' );
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				if ( ! $term->parent ) {
					$regions[] = $term->name;
				}
			}
		}
		foreach ( $regions ? $regions : array( '' ) as $region ) {
			$out[] = $build( 0, $info['days']['min'], $info['days']['max'], $region );
		}
	}
	return $out;
}

/**
 * Producto: marca, galería, descripción limpia, SKU/MPN/GTIN solo si existen y enlace con la página.
 *
 * @param array      $markup  Datos de WooCommerce.
 * @param WC_Product $product Producto.
 * @return array
 */
function islabeya_seo_product_markup( $markup, $product ) {
	$id     = $product->get_id();
	$brands = taxonomy_exists( 'product_brand' ) ? wp_get_post_terms( $id, 'product_brand', array( 'fields' => 'names' ) ) : array();
	if ( $brands && ! is_wp_error( $brands ) ) {
		$markup['brand'] = array(
			'@type' => 'Brand',
			'name'  => $brands[0],
		);
	}
	$images = array();
	foreach ( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) as $image_id ) {
		$url = $image_id ? wp_get_attachment_image_url( (int) $image_id, 'full' ) : '';
		if ( $url ) {
			$images[] = $url;
		}
	}
	if ( $images ) {
		$markup['image'] = $images;
	}
	$body = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
	if ( $body ) {
		$markup['description'] = islabeya_seo_trim( $body, 5000 );
	}
	if ( '' === (string) $product->get_sku() ) {
		unset( $markup['sku'] ); // WooCommerce pone el ID interno: no es un SKU real.
	}
	$mpn = (string) apply_filters( 'islabeya_seo_product_mpn', get_post_meta( $id, '_mpn', true ), $product );
	if ( '' !== $mpn ) {
		$markup['mpn'] = $mpn;
	}
	$gtin = method_exists( $product, 'get_global_unique_id' ) ? (string) $product->get_global_unique_id() : '';
	if ( '' !== $gtin ) {
		$markup['gtin'] = $gtin;
	}
	$videos = function_exists( 'islabeya_videos_schema' ) ? islabeya_videos_schema( $product ) : array();
	if ( $videos ) {
		$markup['video'] = $videos;
	}
	$markup['name']             = islabeya_seo_product_name( $product->get_name() );
	$markup['mainEntityOfPage'] = array( '@id' => get_permalink( $id ) . '#webpage' );
	return islabeya_seo_prune( $markup );
}
add_filter( 'woocommerce_structured_data_product', 'islabeya_seo_product_markup', 20, 2 );

/**
 * Oferta: vendedor real (tienda), estado, envío, devoluciones (si hay plazo) y vigencia del precio.
 *
 * @param array      $offer   Oferta de WooCommerce.
 * @param WC_Product $product Producto.
 * @return array
 */
function islabeya_seo_offer_markup( $offer, $product ) {
	if ( ! is_array( $offer ) || ! $offer ) {
		return $offer;
	}
	$store                  = islabeya_product_store( $product );
	$offer['seller']        = array(
		'@type' => 'Organization',
		'name'  => $store ? $store['name'] : ISLABEYA_SEO_SITE,
		'url'   => $store ? $store['url'] : home_url( '/' ),
	);
	$offer['itemCondition'] = (string) apply_filters( 'islabeya_seo_item_condition', 'https://schema.org/NewCondition', $product );
	$to                     = $product->get_date_on_sale_to();
	if ( $to && $product->is_on_sale() ) {
		$offer['priceValidUntil'] = $to->date( 'Y-m-d' );
	}
	if ( empty( $offer['price'] ) && ! empty( $offer['priceSpecification'][0]['price'] ) ) {
		$offer['price']         = $offer['priceSpecification'][0]['price'];
		$offer['priceCurrency'] = get_woocommerce_currency();
	}
	// Solo consulta: precio de referencia, sin «availability» (no se sabe si hay existencias; InStock sería falso) y sin envío.
	$shipping = islabeya_is_consulta( $product ) ? array() : islabeya_seo_shipping_details( $product );
	if ( islabeya_is_consulta( $product ) ) {
		unset( $offer['availability'] );
	}
	if ( $shipping ) {
		$offer['shippingDetails'] = $shipping;
	}
	// Sin plazo escrito en la política no se inventa ninguno: el campo solo sale si un filtro da los días.
	$days   = (int) apply_filters( 'islabeya_seo_return_days', 0 );
	$policy = get_page_by_path( 'politica-de-devoluciones' );
	if ( $days > 0 && $policy ) {
		$offer['hasMerchantReturnPolicy'] = array(
			'@type'                => 'MerchantReturnPolicy',
			'applicableCountry'    => 'CU',
			'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
			'merchantReturnDays'   => $days,
			'merchantReturnLink'   => get_permalink( $policy ),
		);
	}
	return islabeya_seo_prune( $offer );
}
add_filter( 'woocommerce_structured_data_product_offer', 'islabeya_seo_offer_markup', 20, 2 );
