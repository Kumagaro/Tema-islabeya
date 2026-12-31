<?php
/**
 * Ficha de producto (RF-214, DT-11): datos que la plantilla no calcula por su cuenta, "Comprar ahora"
 * sin JS y los recursos de la página. Galería y ampliación propias: sin PhotoSwipe ni zoom de WooCommerce.
 *
 * @see RF-214, DV-08, DV-09, DV-12 a DV-14, DV-20, T039
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tienda del vendedor del producto (Dokan) o null si es de IslaBeya (autor sin rol de vendedor).
 *
 * @param WC_Product $product Producto.
 * @return array{id:int,name:string,url:string,logo:string,city:string}|null
 */
function islabeya_product_store( $product ) {
	$author = get_userdata( (int) get_post_field( 'post_author', $product->get_id() ) );
	// Cualquier vendedor de Dokan (también un administrador con la venta activada), no solo el rol "seller".
	if ( ! $author || ! function_exists( 'dokan_is_user_seller' ) || ! dokan_is_user_seller( $author->ID ) ) {
		return null;
	}
	$info = dokan_get_store_info( $author->ID );
	return array(
		'id'   => (int) $author->ID,
		'name' => islabeya_store_name( $author->ID ),
		'url'  => dokan_get_store_url( $author->ID ),
		'logo' => ! empty( $info['gravatar'] ) ? (string) wp_get_attachment_image_url( (int) $info['gravatar'], 'thumbnail' ) : '',
		'city' => ! empty( $info['address']['city'] ) ? (string) $info['address']['city'] : '',
	);
}

/**
 * Días de devolución según la Política de devoluciones publicada (14 naturales). 0 en lo que excluye: perecederos
 * e higiene; se trata la categoría entera para no prometer de más.
 *
 * @param WC_Product $product Producto.
 * @return int
 */
function islabeya_return_days( $product ) {
	$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	foreach ( wc_get_product_cat_ids( $id ) as $term_id ) {
		if ( in_array( get_term( $term_id )->slug, array( 'despensa', 'combo', 'limpieza-y-aseo' ), true ) ) {
			return 0;
		}
	}
	return (int) apply_filters( 'islabeya_seo_return_days', 14, $product );
}

/**
 * Filas de "Características" como en la REF: marca, atributos visibles, categoría, vendedor, envío y
 * disponibilidad. El envío nunca dice "A consultar" (DV-09): "Gratis" o lo mismo que la caja de entrega (islabeya_delivery_info).
 *
 * @param WC_Product $product Producto.
 * @return array<int,array{0:string,1:string}>
 */
function islabeya_product_specs( $product ) {
	$rows   = array();
	$brands = taxonomy_exists( 'product_brand' ) ? wp_get_post_terms( $product->get_id(), 'product_brand', array( 'fields' => 'names' ) ) : array();
	if ( $brands && ! is_wp_error( $brands ) ) {
		$rows[] = array( __( 'Marca', 'temaislabeya' ), implode( ', ', $brands ) );
	}
	foreach ( $product->get_attributes() as $attribute ) {
		if ( $attribute->get_visible() && ! $attribute->get_variation() ) {
			$values = $attribute->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) ) : $attribute->get_options();
			$rows[] = array( wc_attribute_label( $attribute->get_name(), $product ), implode( ', ', $values ) );
		}
	}
	$cats = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
	if ( $cats ) {
		$rows[] = array( __( 'Categoría', 'temaislabeya' ), $cats[0] );
	}
	$store = islabeya_product_store( $product );
	if ( $store ) { // Todo producto lo vende una tienda; sin vendedor no se inventa uno.
		$rows[] = array( __( 'Vendido por', 'temaislabeya' ), $store['name'] );
	}
	$info   = islabeya_delivery_info( $product );
	$rows[] = array( __( 'Envío', 'temaislabeya' ), $info['badge'] ? $info['card'] : ( $info['free_pill'] ? __( 'Gratis', 'temaislabeya' ) : $info['ship']['text'] ) );
	$rows[] = array( __( 'Disponibilidad', 'temaislabeya' ), 'consulta' === $info['mode'] ? __( 'A consultar', 'temaislabeya' ) : ( $product->is_in_stock() ? __( 'Disponible', 'temaislabeya' ) : __( 'Agotado', 'temaislabeya' ) ) );
	return $rows;
}

/**
 * Línea del carrito de un producto simple, para pintar la ficha sin JS.
 *
 * @param int $product_id Producto.
 * @return string Clave de la línea o ''.
 */
function islabeya_cart_line_key( $product_id ) {
	foreach ( function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart() : array() as $key => $item ) {
		if ( (int) $item['product_id'] === (int) $product_id && empty( $item['variation_id'] ) ) {
			return $key;
		}
	}
	return '';
}

/**
 * La ficha se cachea (RA-16): si sale pintada con el producto ya en el carrito, esa respuesta no se guarda.
 */
function islabeya_product_nocache_in_cart() {
	if ( is_product() && islabeya_cart_line_key( get_queried_object_id() ) ) {
		wc_maybe_define_constant( 'DONOTCACHEPAGE', true );
		nocache_headers();
	}
}
add_action( 'template_redirect', 'islabeya_product_nocache_in_cart' );

/**
 * "Comprar ahora" es un segundo botón del formulario nativo: WooCommerce añade el producto (con sus
 * validaciones) y aquí se manda al pago. No vacía el carrito (AU-07 de la spec 001). Funciona sin JS.
 *
 * @param string $url Destino tras añadir.
 * @return string
 */
function islabeya_buy_now_redirect( $url ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- el formulario de WooCommerce ya se ha procesado; solo se lee el botón pulsado.
	return isset( $_REQUEST['islabeya_buy_now'] ) ? wc_get_checkout_url() : $url;
}
add_filter( 'woocommerce_add_to_cart_redirect', 'islabeya_buy_now_redirect', 99 );

/**
 * Sin aviso "Se ha añadido al carrito" cuando se va directo al pago.
 *
 * @param string $message Aviso.
 * @return string
 */
function islabeya_buy_now_message( $message ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo se lee el botón pulsado.
	return isset( $_REQUEST['islabeya_buy_now'] ) ? '' : $message;
}
add_filter( 'wc_add_to_cart_message_html', 'islabeya_buy_now_message' );

/**
 * Estilos y JS de la ficha (y el carril de "También te puede interesar").
 */
function islabeya_enqueue_product_page() {
	if ( ! is_product() ) {
		return;
	}
	$uri   = get_template_directory_uri();
	$defer = array(
		'in_footer' => true,
		'strategy'  => 'defer',
	);
	wp_enqueue_style( 'islabeya-rail', $uri . '/assets/css/rail.css', array( 'islabeya-product-card' ), islabeya_asset_version( 'assets/css/rail.css' ) );
	wp_enqueue_style( 'islabeya-listing', $uri . '/assets/css/listing.css', array( 'islabeya-product-card', 'islabeya-header' ), islabeya_asset_version( 'assets/css/listing.css' ) );
	wp_enqueue_script( 'islabeya-listing', $uri . '/assets/js/listing.js', array(), islabeya_asset_version( 'assets/js/listing.js' ), $defer );
	// Migas, barra y aviso para visitantes: los del listado (listing.css y listing.js).
	wp_enqueue_style( 'islabeya-product', $uri . '/assets/css/product.css', array( 'islabeya-rail', 'islabeya-listing' ), islabeya_asset_version( 'assets/css/product.css' ) );
	wp_enqueue_script( 'islabeya-rails', $uri . '/assets/js/rails.js', array( 'islabeya-core' ), islabeya_asset_version( 'assets/js/rails.js' ), $defer );
	// jQuery por el evento found_variation del formulario nativo de WooCommerce (C-4).
	wp_enqueue_script( 'islabeya-product', $uri . '/assets/js/product.js', array( 'jquery', 'islabeya-core' ), islabeya_asset_version( 'assets/js/product.js' ), $defer );
	wp_localize_script(
		'islabeya-product',
		'islabeyaProduct',
		array(
			/* translators: 1: número de foto, 2: total. */
			'photo'    => __( 'Foto %1$d de %2$d', 'temaislabeya' ),
			'inStock'  => __( 'Disponible', 'temaislabeya' ),
			'outStock' => __( 'Agotado', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_product_page', 20 );

/**
 * Sin JS, el formulario de un producto variable llega con los atributos pero sin variation_id, y WooCommerce
 * 10.7 ya no busca la variación por su cuenta. Se busca aquí, antes de su manejador (wp_loaded, 20), para que
 * la compra funcione sin JS (P-047, Art. VII). Con JS, variation_id ya viene relleno y esto no hace nada.
 */
function islabeya_find_variation_without_js() {
	// phpcs:disable WordPress.Security.NonceVerification -- igual que WooCommerce: el alta al carrito no lleva nonce.
	if ( empty( $_REQUEST['add-to-cart'] ) || ! empty( $_REQUEST['variation_id'] ) || ! is_numeric( $_REQUEST['add-to-cart'] ) ) {
		return;
	}
	$product = wc_get_product( absint( $_REQUEST['add-to-cart'] ) );
	if ( ! $product || ! $product->is_type( 'variable' ) ) {
		return;
	}
	$attributes = array();
	foreach ( $_REQUEST as $key => $value ) {
		if ( is_string( $value ) && 0 === strpos( (string) $key, 'attribute_' ) ) {
			$attributes[ sanitize_title( wp_unslash( $key ) ) ] = wc_clean( wp_unslash( $value ) );
		}
	}
	// phpcs:enable
	$variation_id = $attributes ? ( new WC_Product_Data_Store_CPT() )->find_matching_product_variation( $product, $attributes ) : 0;
	if ( $variation_id ) {
		$_REQUEST['variation_id'] = $variation_id;
		$_POST['variation_id']    = $variation_id;
	}
}
add_action( 'wp_loaded', 'islabeya_find_variation_without_js', 19 );

/**
 * Zona del cliente con sesión para la caja de recogida: provincia/municipio de envío o, si faltan, de facturación.
 * Invitado o sin dirección reconocida: null (la caja solo muestra la lista).
 *
 * @param WC_Product $product Producto de recogida.
 * @return array{ok:bool,place:string,costo:float,dias:array}|null
 */
function islabeya_pickup_customer_zone( $product ) {
	if ( ! is_user_logged_in() || ! function_exists( 'islabeya_checkout_provincia_term' ) ) {
		return null;
	}
	$customer = new WC_Customer( get_current_user_id() );
	$state    = $customer->get_shipping_state() ? $customer->get_shipping_state() : $customer->get_billing_state();
	$city     = $customer->get_shipping_state() ? $customer->get_shipping_city() : $customer->get_billing_city();
	$prov     = islabeya_checkout_provincia_term( $state );
	if ( ! $prov ) {
		return null;
	}
	$muni = islabeya_checkout_municipio_term( $state, $city );
	$res  = islabeya_domicilio_resolver( $product, $prov->term_id, $muni ? $muni->term_id : 0 );
	return array(
		'ok'    => (bool) $res['disponible'],
		'place' => ( $muni && 'municipio' === $res['ambito'] ) ? $muni->name . ', ' . $prov->name : $prov->name,
		'ambit' => $res['ambito'],
		'costo' => (float) $res['costo'],
		'dias'  => $res['dias'],
	);
}

/**
 * Datos de la tarjeta «Información del vendedor» de la ficha. Solo datos reales de Dokan y del tema; lo que falta
 * se omite (la plantilla no pinta filas vacías). Sin teléfono, correo ni dirección exacta.
 *
 * @param array $store    Resultado de islabeya_product_store().
 * @param array $delivery Resultado de islabeya_delivery_info() del producto.
 * @return array{type:string,place:string,rating:float,reviews:int,products:int,since:string,bio:string,pickup:bool,cabecera:bool,home:string}
 */
function islabeya_store_card_data( array $store, array $delivery ) {
	$id     = (int) $store['id'];
	$info   = dokan_get_store_info( $id );
	$info   = is_array( $info ) ? $info : array();
	$state  = ! empty( $info['address']['state'] ) ? (string) $info['address']['state'] : '';
	$rating = function_exists( 'dokan_get_seller_rating' ) ? dokan_get_seller_rating( $id ) : array();
	$user   = get_userdata( $id );
	$count  = 0;
	foreach ( islabeya_header_stores() as $row ) { // Lista cacheada: tiendas con productos disponibles.
		if ( (int) $row['id'] === $id ) {
			$count = (int) $row['count'];
			break;
		}
	}
	$home = '';
	if ( ! empty( $delivery['badge'] ) ) { // Los costos de la tienda solo cuentan en los productos de recogida (domicilio por viaje).
		$rates = islabeya_domicilio_tienda_get( $id );
		$costs = array();
		foreach ( array_merge( array( $rates['general'] ), array_values( $rates['provincias'] ), array_values( $rates['municipios'] ) ) as $rate ) {
			if ( null !== $rate['costo'] ) {
				$costs[] = (float) $rate['costo'];
			}
		}
		if ( $costs ) {
			$min  = min( $costs );
			$cost = $min > 0 ? wp_strip_all_tags( wc_price( $min ) ) : __( 'Gratis', 'temaislabeya' );
			/* translators: 1: costo (o «Gratis»), 2: nombre de la tienda. */
			$home = sprintf( count( array_unique( $costs ) ) > 1 ? __( 'Domicilio desde %1$s por viaje de %2$s', 'temaislabeya' ) : __( 'Domicilio: %1$s por viaje de %2$s', 'temaislabeya' ), html_entity_decode( $cost, ENT_QUOTES, 'UTF-8' ), $store['name'] );
		}
	}
	return array(
		'type'     => islabeya_store_type( $id ),
		'place'    => implode( ', ', array_filter( array( $store['city'], $state ) ) ),
		'rating'   => ! empty( $rating['rating'] ) && is_numeric( $rating['rating'] ) ? (float) $rating['rating'] : 0.0,
		'reviews'  => (int) ( $rating['count'] ?? 0 ),
		'products' => $count,
		'since'    => $user && $user->user_registered ? date_i18n( 'F Y', strtotime( $user->user_registered ) ) : '',
		'bio'      => ! empty( $info['vendor_biography'] ) ? wp_strip_all_tags( (string) $info['vendor_biography'] ) : '',
		'pickup'   => ! empty( $delivery['badge'] ),
		'cabecera' => ! empty( $delivery['cabecera'] ),
		'home'     => $home,
	);
}
