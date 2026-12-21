<?php
/**
 * SEO técnico (inc/seo*.php): títulos, descripciones, canonical, robots, JSON-LD, mapas del sitio, alt y recursos.
 * Una sola ejecución (WP-CLI tarda ~100 s por llamada): primero SIN Yoast, luego con Yoast simulado (se define
 * WPSEO_VERSION y se llaman sus filtros a mano; el plugin real no está en el sitio local).
 *
 * Uso: php wp-cli.phar --path=C:/laragon2/www/islabeya-ref eval-file tests/php/seo.php
 * Crea un producto, una categoría con producto, una vacía y un vendedor temporales y los borra al terminar.
 *
 * @package IslaBeya
 */

( static function () {
	$fail  = array();
	$n     = 0;
	$chk   = static function ( $name, $ok, $detail = '' ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name . ( $detail ? ' => ' . $detail : '' );
		}
	};
	$go    = static function ( $url ) {
		$parts                   = wp_parse_url( home_url( $url ) );
		$_GET                    = array();
		$_SERVER['REQUEST_URI']  = $parts['path'] . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
		$_SERVER['REQUEST_METHOD'] = 'GET';
		parse_str( $parts['query'] ?? '', $_GET );
		$_REQUEST = $_GET;
		unset( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'], $GLOBALS['product'] );
		$GLOBALS['wp_the_query'] = new WP_Query();
		$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
		$GLOBALS['wp']->main();
	};
	$head  = static function () {
		ob_start();
		islabeya_seo_head();
		islabeya_seo_print_jsonld();
		return ob_get_clean();
	};
	$jsons = static function ( $html ) {
		preg_match_all( '#<script type="application/ld\+json">(.*?)</script>#s', $html, $m );
		return array_map( static fn( $j ) => json_decode( $j, true ), $m[1] );
	};
	$empty = static function ( $data, $path = '' ) use ( &$empty ) {
		foreach ( (array) $data as $k => $v ) {
			if ( '' === $v || null === $v || array() === $v ) {
				return $path . '/' . $k;
			}
			if ( is_array( $v ) && ( $e = $empty( $v, $path . '/' . $k ) ) ) {
				return $e;
			}
		}
		return '';
	};

	// ---- Datos temporales ----
	$cat_id   = wp_insert_term( 'Zz Prueba SEO ' . wp_generate_password( 4, false ), 'product_cat', array( 'description' => 'Texto de categoría para pruebas de SEO.' ) )['term_id'];
	$empty_id = wp_insert_term( 'Zz Vacia SEO ' . wp_generate_password( 4, false ), 'product_cat' )['term_id'];
	$seller   = wp_insert_user(
		array(
			'user_login' => 'zzseo' . wp_generate_password( 5, false ),
			'user_pass'  => wp_generate_password( 20 ),
			'user_email' => 'zzseo' . wp_generate_password( 5, false ) . '@example.test',
			'role'       => 'seller',
		)
	);
	update_user_meta( $seller, 'dokan_enable_selling', 'yes' );
	update_user_meta(
		$seller,
		'dokan_profile_settings',
		array(
			'store_name'       => 'ZZ Tienda SEO',
			'vendor_biography' => 'Tienda de pruebas con productos para recoger.',
			'address'          => array(
				'street_1' => 'Calle 1',
				'city'     => 'Santa Clara',
				'state'    => 'VC',
				'country'  => 'CU',
			),
		)
	);
	$product = new WC_Product_Simple();
	$product->set_name( 'NEVERA MILEXUS DE PRUEBA SEO' );
	$product->set_regular_price( '100' );
	$product->set_sale_price( '80' );
	$product->set_status( 'publish' );
	$product->set_category_ids( array( $cat_id ) );
	$product->set_description( "Una nevera <strong>muy</strong> buena.\r\nSegunda línea." );
	$product->save();
	wp_update_post(
		array(
			'ID'          => $product->get_id(),
			'post_author' => $seller,
		)
	);
	update_post_meta( $product->get_id(), '_shipping_type', 'gratuito' );
	$legal = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Política de devoluciones prueba',
			'post_name'    => 'politica-prueba-seo',
			'post_content' => str_repeat( 'Texto legal. ', 20 ),
		)
	);
	$vacia = wp_insert_post(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => 'Vacía',
			'post_name'   => 'zz-vacia-seo',
		)
	);
	delete_transient( 'islabeya_counts_stores' );
	$cat       = get_term( $cat_id, 'product_cat' );
	$cat_url   = get_term_link( $cat );
	$prod_url  = get_permalink( $product->get_id() );
	$store_url = dokan_get_store_url( $seller );

	// =====================  SIN YOAST  =====================
	$chk( 'sin Yoast al empezar', ! defined( 'WPSEO_VERSION' ) );

	$go( '/' );
	$p = islabeya_seo_page();
	$chk( 'portada: tipo', $p && 'home' === $p['type'] );
	$chk( 'portada: título con marca y sin dominio', $p && false !== strpos( $p['title'], '| IslaBeya' ) && false === stripos( $p['title'], 'islabeya.com' ) );
	$chk( 'portada: título <= 70', $p && mb_strlen( $p['title'] ) <= 70, $p['title'] ?? '' );
	$chk( 'portada: descripción 70-165', $p && mb_strlen( $p['desc'] ) >= 70 && mb_strlen( $p['desc'] ) <= 165, (string) ( $p['desc'] ?? '' ) );
	$html = $head();
	$chk( 'portada: meta description', (bool) preg_match( '#<meta name="description" content="[^"]{70,}">#', $html ) );
	$chk( 'portada: canonical', false !== strpos( $html, '<link rel="canonical" href="' . home_url( '/' ) . '">' ) );
	$chk( 'portada: og completos', 4 === count( array_filter( array( 'og:title', 'og:description', 'og:url', 'og:image' ), static fn( $k ) => false !== strpos( $html, 'property="' . $k . '"' ) ) ) );
	$chk( 'portada: twitter:card', false !== strpos( $html, 'name="twitter:card"' ) );
	$ld = $jsons( $html );
	$chk( 'portada: un JSON-LD parseable', 1 === count( $ld ) && is_array( $ld[0] ) );
	$types = $ld ? wp_list_pluck( $ld[0]['@graph'], '@type' ) : array();
	$chk( 'portada: Organization y WebSite', in_array( 'Organization', $types, true ) && in_array( 'WebSite', $types, true ) );
	$chk( 'portada: JSON-LD sin campos vacíos', ! $ld || '' === $empty( $ld[0] ), $ld ? $empty( $ld[0] ) : '' );
	$org = $ld ? $ld[0]['@graph'][0] : array();
	$chk( 'Organization: nombre IslaBeya', 'IslaBeya' === ( $org['name'] ?? '' ) );
	$chk( 'Organization: logo PNG con medidas >= 112', ! empty( $org['logo']['width'] ) && $org['logo']['width'] >= 112 && '.png' === substr( $org['logo']['url'], -4 ) );
	$chk( 'Organization: contactPoint con teléfono y correo', ! empty( $org['contactPoint'][0]['telephone'] ) && ! empty( $org['contactPoint'][0]['email'] ) );
	$chk( 'WebSite: SearchAction a productos', false !== strpos( wp_json_encode( $ld[0]['@graph'][1] ?? array() ), 'post_type=product' ) );

	$go( wp_parse_url( $cat_url, PHP_URL_PATH ) );
	$p = islabeya_seo_page();
	$chk( 'categoría: tipo y palabra clave al inicio', $p && 'category' === $p['type'] && 0 === strpos( $p['title'], $cat->name ), $p['title'] ?? '' );
	$chk( 'categoría: título sin «archivos»', $p && false === stripos( $p['title'], 'archivos' ) );
	$chk( 'categoría: descripción es la de la categoría', $p && 'Texto de categoría para pruebas de SEO.' === $p['desc'], $p['desc'] ?? '' );
	$html = $head();
	$ld   = $jsons( $html );
	$chk( 'categoría: BreadcrumbList y CollectionPage', $ld && in_array( 'BreadcrumbList', wp_list_pluck( $ld[0]['@graph'], '@type' ), true ) && in_array( 'CollectionPage', wp_list_pluck( $ld[0]['@graph'], '@type' ), true ) );
	$chk( 'categoría: ItemList del listado', false !== strpos( wp_json_encode( $ld ), '"ItemList"' ) );
	$chk( 'categoría: JSON-LD sin vacíos', ! $ld || '' === $empty( $ld[0] ) );

	$go( wp_parse_url( $cat_url, PHP_URL_PATH ) . '?orderby=price&min_price=10' );
	$chk( 'listado con parámetros: noindex', islabeya_listing_has_params() && 'noindex, follow' === islabeya_listing_wpseo_robots( 'index, follow' ) );
	$chk( 'listado con parámetros: canonical limpio', false !== strpos( $head(), 'rel="canonical" href="' . $cat_url . '"' ) );

	$go( wp_parse_url( $prod_url, PHP_URL_PATH ) );
	$p = islabeya_seo_page();
	$chk( 'ficha: tipo', $p && 'product' === $p['type'] );
	$chk( 'ficha: título Capitalizado + para Cuba', $p && 0 === strpos( $p['title'], 'Nevera Milexus De Prueba Seo para Cuba' ), $p['title'] ?? '' );
	$chk( 'ficha: descripción con envío real y sin saltos', $p && false !== strpos( $p['desc'], 'Envío gratis a domicilio' ) && ! preg_match( '/[\r\n]/', $p['desc'] ), $p['desc'] ?? '' );
	$chk( 'ficha: og:type product', $p && 'product' === $p['og_type'] );
	$html = $head();
	$ld   = $jsons( $html );
	$chk( 'ficha: WebPage con mainEntity al producto', $ld && false !== strpos( wp_json_encode( $ld[0], JSON_UNESCAPED_SLASHES ), $prod_url . '#product' ) );
	$crumbs = wp_list_pluck( islabeya_seo_crumbs( $p ), 0 );
	$chk( 'ficha: migas Inicio › categoría › producto', 3 === count( $crumbs ) && $cat->name === $crumbs[1], implode( '>', $crumbs ) );
	$sd = new WC_Structured_Data();
	$GLOBALS['product'] = wc_get_product( $product->get_id() );
	$sd->generate_product_data();
	$prod = $sd->get_data()[0] ?? array();
	$chk( 'Product: parseable y sin vacíos', $prod && '' === $empty( $prod ), $empty( $prod ) );
	$chk( 'Product: sin AggregateRating', ! isset( $prod['aggregateRating'] ) );
	$chk( 'Product: sin sku inventado', ! isset( $prod['sku'] ) || '' !== $GLOBALS['product']->get_sku() );
	$offer = $prod['offers'][0] ?? array();
	$chk( 'Offer: itemCondition y seller', ! empty( $offer['itemCondition'] ) && ! empty( $offer['seller']['name'] ), wp_json_encode( $offer ) );
	$ship = $offer['shippingDetails'][0] ?? array();
	$chk( 'Offer: shippingDetails Cuba, gratis, con plazo', 'CU' === ( $ship['shippingDestination']['addressCountry'] ?? '' ) && 0.0 === (float) ( $ship['shippingRate']['value'] ?? 1 ) && isset( $ship['deliveryTime']['transitTime']['minValue'] ), wp_json_encode( $ship ) );
	$chk( 'Offer: sin hasMerchantReturnPolicy sin plazo', ! isset( $offer['hasMerchantReturnPolicy'] ) );
	add_filter( 'islabeya_seo_return_days', static fn() => 14 );
	$prod2  = islabeya_seo_offer_markup( array( 'price' => '80', '@type' => 'Offer' ), wc_get_product( $product->get_id() ) );
	$chk( 'Offer: hasMerchantReturnPolicy con plazo por filtro', 14 === ( $prod2['hasMerchantReturnPolicy']['merchantReturnDays'] ?? 0 ) || ! get_page_by_path( 'politica-de-devoluciones' ) );
	remove_all_filters( 'islabeya_seo_return_days' );
	update_post_meta( $product->get_id(), '_shipping_type', 'recogida' );
	$pickup_ship = islabeya_seo_shipping_details( wc_get_product( $product->get_id() ) );
	$chk( 'Recogida sola: no declara envío gratuito', ! array_filter( $pickup_ship, static fn( $s ) => 0.0 === (float) $s['shippingRate']['value'] ) );
	update_post_meta( $product->get_id(), '_shipping_type', 'gratuito' );

	$go( wp_parse_url( $store_url, PHP_URL_PATH ) );
	$p = islabeya_seo_page();
	$chk( 'tienda: tipo y título', $p && 'store' === $p['type'] && 0 === strpos( $p['title'], 'ZZ Tienda SEO – Santa Clara' ), $p['title'] ?? ( 'sin página; vendor=' . ( islabeya_listing_vendor() ? 'si' : 'no' ) ) );
	$chk( 'tienda: descripción de la biografía', $p && 'Tienda de pruebas con productos para recoger.' === $p['desc'] );
	$chk( 'tienda: canonical /store/{slug}/', $p && $store_url === $p['canonical'] );
	$ld = $jsons( $head() );
	$chk( 'tienda: Store, WebPage y migas', $ld && count( array_intersect( array( 'Store', 'CollectionPage', 'BreadcrumbList' ), wp_list_pluck( $ld[0]['@graph'], '@type' ) ) ) === 3 );
	$store_piece = $ld ? array_values( array_filter( $ld[0]['@graph'], static fn( $g ) => 'Store' === $g['@type'] ) )[0] : array();
	$chk( 'tienda: dirección y areaServed Cuba', 'Santa Clara' === ( $store_piece['address']['addressLocality'] ?? '' ) && 'Cuba' === ( $store_piece['areaServed']['name'] ?? '' ) );
	$chk( 'tienda: JSON-LD sin vacíos', ! $ld || '' === $empty( $ld[0] ), $ld ? $empty( $ld[0] ) : '' );

	$go( '/pagina-que-no-existe-seo/' );
	$chk( '404: noindex con Yoast (wpseo_robots)', is_404() && 'noindex, follow' === apply_filters( 'wpseo_robots', 'index, follow' ) );
	$chk( '404: el tema no gestiona título', null === islabeya_seo_page() );
	$go( '/?s=nevera' );
	$chk( 'búsqueda: wpseo_robots noindex', 'noindex, follow' === apply_filters( 'wpseo_robots', 'index, follow' ) );
	$go( '/?author=1' );
	$chk( '?author=1 no redirige a /author/<login>/', false === islabeya_fallback_no_author_canonical( 'http://x/author/admin/' ) );
	$chk( 'REST users cerrado a visitantes', ! isset( apply_filters( 'rest_endpoints', array( '/wp/v2/users' => array() ) )['/wp/v2/users'] ) );

	$go( '/politica-prueba-seo/' );
	$p = islabeya_seo_page();
	$chk( 'legal: título y descripción', $p && 'legal' === $p['type'] && 0 === strpos( $p['title'], 'Política de devoluciones prueba |' ) && false !== strpos( $p['desc'], 'IslaBeya' ), wp_json_encode( $p ) . ' page=' . (int) is_page() );
	$go( '/?p=' . $product->get_id() );

	// Categoría vacía: noindex.
	$go( '/?product_cat=' . $cat_id );
	$go( wp_parse_url( get_term_link( (int) $empty_id, 'product_cat' ), PHP_URL_PATH ) );
	$chk( 'categoría vacía: noindex (wpseo_robots y wp_robots)', 'noindex, follow' === apply_filters( 'wpseo_robots', 'index, follow' ) && ! empty( apply_filters( 'wp_robots', array() )['noindex'] ) );

	// Mapas del sitio.
	$excluded = islabeya_seo_excluded_page_ids();
	$chk( 'sitemap: página vacía excluida', in_array( $vacia, $excluded, true ) );
	$chk( 'sitemap: página legal con contenido incluida', ! in_array( $legal, $excluded, true ) );
	$chk( 'sitemap: carrito/checkout/mi-cuenta excluidos', ! array_diff( array( wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) ), array_merge( $excluded, array( -1 ) ) ) );
	$chk( 'sitemap: categoría vacía excluida y con producto no', in_array( (int) $empty_id, islabeya_seo_empty_term_ids(), true ) && ! in_array( (int) $cat_id, islabeya_seo_empty_term_ids(), true ) );
	$stores = islabeya_seo_store_urls();
	$mine   = array_values( array_filter( $stores, static fn( $s ) => $s['loc'] === $store_url ) );
	$chk( 'sitemap: tienda activa con productos y lastmod', 1 === count( $mine ) && '' !== $mine[0]['lastmod'], wp_json_encode( $stores ) );
	$provider = wp_sitemaps_get_server()->registry->get_provider( 'tiendas' );
	$chk( 'wp_sitemaps: proveedor tiendas', (bool) $provider && count( $provider->get_url_list( 1 ) ) >= 1 );
	$chk( 'wp_sitemaps: sin proveedor users', empty( wp_sitemaps_get_server()->registry->get_provider( 'users' ) ) );
	$chk( 'wp_sitemaps: solo categorías y marcas', ! array_diff( array_keys( apply_filters( 'wp_sitemaps_taxonomies', array( 'category' => 1, 'product_cat' => 1, 'post_tag' => 1 ) ) ), array( 'product_cat', 'product_brand' ) ) );

	// Alt.
	$att = wp_insert_attachment( array( 'post_title' => 'x', 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ), '', $product->get_id() );
	$chk( 'alt: fallback al nombre del producto', 'Nevera Milexus De Prueba Seo' === islabeya_seo_attachment_attributes( array( 'alt' => '', 'data-islabeya-alt' => 'NEVERA MILEXUS DE PRUEBA SEO' ), get_post( $att ) )['alt'] );
	$chk( 'alt: decorativo intencional intacto', '' === islabeya_seo_attachment_attributes( array( 'alt' => '' ), get_post( $att ) )['alt'] );
	update_post_meta( $att, '_wp_attachment_image_alt', 'Alt propio' );
	$chk( 'alt: el del adjunto manda', 'Alt propio' === islabeya_seo_attachment_attributes( array( 'alt' => 'Alt propio', 'data-islabeya-alt' => 'X' ), get_post( $att ) )['alt'] );

	// Recursos.
	$GLOBALS['wp_scripts'] = new WP_Scripts();
	wp_register_script( 'zz-dokan', content_url( 'plugins/dokan-lite/assets/js/x.js' ), array(), '1', true );
	wp_register_script( 'zz-opti', content_url( 'plugins/opti-behavior/a.js' ), array(), '1', true );
	wp_enqueue_script( 'zz-dokan' );
	wp_enqueue_script( 'zz-opti' );
	wp_enqueue_script( 'moment' );
	$go( '/' );
	islabeya_seo_trim_assets();
	$chk( 'recursos: Dokan y Opti Behavior fuera de la portada', ! wp_script_is( 'zz-dokan', 'queue' ) && ! wp_script_is( 'zz-opti', 'queue' ) );
	$chk( 'recursos: moment suelto fuera para visitantes', ! wp_script_is( 'moment', 'queue' ) );
	wp_enqueue_script( 'zz-opti' );
	$go( wp_parse_url( $prod_url, PHP_URL_PATH ) );
	islabeya_seo_trim_assets();
	$chk( 'recursos: Opti Behavior se conserva en la ficha', wp_script_is( 'zz-opti', 'queue' ) );
	$chk( 'cabeceras: sin session activa no toca nada', null === islabeya_seo_strip_session_headers() );

	// =====================  CON YOAST (simulado)  =====================
	define( 'WPSEO_VERSION', '27.8' );
	$go( '/' );
	ob_start();
	islabeya_seo_head();
	islabeya_seo_print_jsonld();
	$chk( 'Yoast: el tema no imprime metas ni JSON-LD en portada', '' === ob_get_clean() );
	$chk( 'Yoast: wpseo_title portada', false !== strpos( apply_filters( 'wpseo_title', 'islabeya.com' ), '| IslaBeya' ) );
	$chk( 'Yoast: wpseo_metadesc portada', mb_strlen( apply_filters( 'wpseo_metadesc', '' ) ) > 70 );
	$chk( 'Yoast: wpseo_canonical no pisa el existente', 'https://x/y/' === apply_filters( 'wpseo_canonical', 'https://x/y/' ) );
	$go( wp_parse_url( $store_url, PHP_URL_PATH ) );
	$chk( 'Yoast: wpseo_canonical rellena la tienda', $store_url === apply_filters( 'wpseo_canonical', false ) );
	ob_start();
	islabeya_seo_print_jsonld();
	$ld = $jsons( ob_get_clean() );
	$chk( 'Yoast: solo las piezas de tienda (sin Organization duplicada)', 1 === count( $ld ) && ! in_array( 'Organization', wp_list_pluck( $ld[0]['@graph'], '@type' ), true ) );
	$go( wp_parse_url( $prod_url, PHP_URL_PATH ) );
	$chk( 'Yoast: wpseo_opengraph_type product', 'product' === apply_filters( 'wpseo_opengraph_type', 'article' ) );
	$chk( 'Yoast: título de ficha propio', 0 === strpos( apply_filters( 'wpseo_title', 'NEVERA - islabeya.com' ), 'Nevera Milexus' ) );
	update_post_meta( $product->get_id(), '_yoast_wpseo_title', 'Título del editor' );
	update_post_meta( $product->get_id(), '_yoast_wpseo_metadesc', 'Descripción del editor' );
	$chk( 'Yoast: el título del editor manda', 'Título del editor' === apply_filters( 'wpseo_title', 'Título del editor' ) );
	$chk( 'Yoast: la descripción del editor manda', 'Descripción del editor' === apply_filters( 'wpseo_metadesc', 'Descripción del editor' ) );
	$chk( 'Yoast: breadcrumbs de ficha con categoría', 3 === count( apply_filters( 'wpseo_breadcrumb_links', array() ) ) );
	$org = apply_filters(
		'wpseo_schema_organization',
		array(
			'@type' => 'Organization',
			'@id'   => home_url( '/#organization' ),
			'name'  => 'islabeya.com',
			'logo'  => array( '@id' => home_url( '/#/schema/logo/image/' ) ),
		)
	);
	$chk( 'Yoast: wpseo_schema_organization', 'IslaBeya' === $org['name'] && home_url( '/#/schema/logo/image/' ) === $org['logo']['@id'] && $org['logo']['width'] >= 112 );
	$web = apply_filters( 'wpseo_schema_website', array( '@id' => home_url( '/#website' ) ) );
	$chk( 'Yoast: wpseo_schema_website', 'IslaBeya' === $web['name'] && false !== strpos( apply_filters( 'wpseo_json_ld_search_url', '' ), 'post_type=product' ) );
	$ctx = function_exists( 'YoastSEO' ) ? YoastSEO()->meta->for_current_page()->context : null; // Yoast 27 pasa 4 argumentos a este filtro.
	$wp  = apply_filters( 'wpseo_schema_webpage', array( '@type' => 'WebPage' ), $ctx, null, array() );
	$chk( 'Yoast: webpage enlaza el Product', false !== strpos( wp_json_encode( $wp ), '#product' ) );
	$chk( 'Yoast: excluye páginas y categorías de sitemaps', in_array( $vacia, apply_filters( 'wpseo_exclude_from_sitemap_by_post_ids', array() ), true ) && in_array( (int) $empty_id, apply_filters( 'wpseo_exclude_from_sitemap_by_term_ids', array() ), true ) );
	$chk( 'Yoast: autores fuera del sitemap', array() === apply_filters( 'wpseo_sitemap_exclude_author', array( 1 ) ) );
	$idx = apply_filters( 'wpseo_sitemap_index', '' );
	$chk( 'Yoast: tiendas en el índice', false !== strpos( $idx, 'tiendas-sitemap.xml' ) && false !== strpos( $idx, '<lastmod>' ) );
	$go( '/pagina-que-no-existe-seo/' );
	$chk( 'Yoast: 404 noindex', 'noindex, follow' === apply_filters( 'wpseo_robots', 'index, follow' ) );
	$chk( 'llms.txt: descripción limpia', 'Nevera muy buena' === islabeya_seo_llms_description( '<strong>Nevera</strong> 🧊 muy buena' ) );

	// ---- Limpieza ----
	delete_post_meta( $product->get_id(), '_yoast_wpseo_title' );
	wp_delete_post( $product->get_id(), true );
	wp_delete_post( $legal, true );
	wp_delete_post( $vacia, true );
	wp_delete_post( $att, true );
	wp_delete_term( $cat_id, 'product_cat' );
	wp_delete_term( $empty_id, 'product_cat' );
	wp_delete_user( $seller );
	delete_transient( 'islabeya_counts_stores' );

	echo "SEO: {$n} comprobaciones, " . count( $fail ) . " fallos\n";
	foreach ( $fail as $f ) {
		echo "  FALLO: {$f}\n";
	}
} )();
