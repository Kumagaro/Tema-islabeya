<?php
/**
 * Autocomprobación de los productos de solo consulta (T1). Requiere los productos Sako importados (wp islabeya kits import).
 * wp --path=<sitio> eval-file tests/php/consulta.php
 *
 * @package IslaBeya
 */

$islabeya_fail = array();
$islabeya_n    = 0;
$islabeya_chk  = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
	++$islabeya_n;
	if ( ! $ok ) {
		$islabeya_fail[] = $name;
	}
};
$islabeya_old  = array(
	'wa'  => get_option( 'islabeya_kits_wa', null ),
	'mod' => get_theme_mod( 'islabeya_footer_whatsapp', null ),
);

$islabeya_id = wc_get_product_id_by_sku( 'SAKO-bat5' );
$islabeya_p  = wc_get_product( $islabeya_id );
$islabeya_chk( 'producto importado', (bool) $islabeya_p );
$islabeya_chk( 'consulta', islabeya_is_consulta( $islabeya_p ) );
$islabeya_chk( 'no comprable', ! $islabeya_p->is_purchasable() );

// Carrito: método interno (lo que usa ?add-to-cart=ID) y Store API.
wc_load_cart();
WC()->cart->empty_cart();
$islabeya_chk( 'add_to_cart falla', false === WC()->cart->add_to_cart( $islabeya_id, 1 ) );
$islabeya_chk( 'carrito vacío', 0 === WC()->cart->get_cart_contents_count() );
wc_clear_notices();
$islabeya_req = new WP_REST_Request( 'POST', '/wc/store/v1/cart/add-item' );
$islabeya_req->set_body_params(
	array(
		'id'       => $islabeya_id,
		'quantity' => 1,
	)
);
$islabeya_res = rest_do_request( $islabeya_req );
$islabeya_chk( 'Store API rechaza', $islabeya_res->get_status() >= 400 );
$islabeya_chk( 'carrito vacío tras Store API', 0 === WC()->cart->get_cart_contents_count() );

// Un producto normal sigue siendo comprable.
$islabeya_any = wc_get_products(
	array(
		'limit'  => 60,
		'status' => 'publish',
		'type'   => 'simple',
	)
);
$islabeya_ok  = false;
foreach ( $islabeya_any as $islabeya_q ) {
	if ( ! islabeya_is_consulta( $islabeya_q ) && $islabeya_q->is_purchasable() ) {
		$islabeya_ok = true;
		break;
	}
}
$islabeya_chk( 'producto normal comprable', $islabeya_ok );

// WhatsApp.
update_option( 'islabeya_kits_wa', '+34 600 111 222' );
$islabeya_url = islabeya_consulta_wa_url( $islabeya_p );
$islabeya_txt = rawurldecode( (string) wp_parse_url( $islabeya_url, PHP_URL_QUERY ) );
$islabeya_chk( 'wa.me con número', 0 === strpos( $islabeya_url, 'https://wa.me/34600111222?text=' ) );
$islabeya_chk( 'mensaje: nombre', false !== strpos( $islabeya_txt, $islabeya_p->get_name() ) );
$islabeya_chk( 'mensaje: capacidad', false !== strpos( $islabeya_txt, 'Capacidad: 5,12 kWh' ) );
$islabeya_chk( 'mensaje: precio EUR', false !== strpos( $islabeya_txt, number_format( 730.43, wc_get_price_decimals(), wc_get_price_decimal_separator(), wc_get_price_thousand_separator() ) ) );
$islabeya_chk( 'mensaje: Cuba', false !== strpos( $islabeya_txt, 'Cuba' ) );
update_option( 'islabeya_kits_wa', '' );
set_theme_mod( 'islabeya_footer_whatsapp', 'sin número' );
$islabeya_chk( 'sin número: vacío', '' === islabeya_consulta_wa_url( $islabeya_p ) );

// Entrega.
$islabeya_d = islabeya_delivery_info( $islabeya_p );
$islabeya_chk( 'entrega: consulta', 'consulta' === $islabeya_d['mode'] && 'consulta' === $islabeya_d['rule'] );
$islabeya_chk( 'entrega: sin «Envío gratis»', ! $islabeya_d['free_pill'] && false === stripos( $islabeya_d['ship']['text'], 'gratis' ) );
$islabeya_chk( 'entrega: aviso', '' !== $islabeya_d['disponibilidad']['texto'] );
$islabeya_chk( 'filtro envío gratis excluye consulta', ! in_array( $islabeya_p->get_id(), islabeya_delivery_type_ids( 'gratis' ), true ) && in_array( $islabeya_p->get_id(), islabeya_delivery_type_ids( 'consulta' ), true ) );

// Envío aparte: 80 USD = 69,57 EUR.
$islabeya_i = islabeya_consulta_info( $islabeya_p );
$islabeya_chk( 'envío aparte', 80.0 === $islabeya_i['envio_usd'] && 69.57 === $islabeya_i['envio_eur'] );
$islabeya_chk( 'sin envío en la web: sin línea', '' === islabeya_consulta_envio_html( islabeya_consulta_info( wc_get_product( wc_get_product_id_by_sku( 'SAKO-bat20' ) ) ) ) );

// Schema: precio EUR, sin availability ni shippingDetails.
$islabeya_o = islabeya_seo_offer_markup(
	array(
		'@type'         => 'Offer',
		'price'         => '730.43',
		'priceCurrency' => 'EUR',
		'availability'  => 'https://schema.org/InStock',
	),
	$islabeya_p
);
$islabeya_chk( 'schema: precio', '730.43' === $islabeya_o['price'] && 'EUR' === $islabeya_o['priceCurrency'] );
$islabeya_chk( 'schema: sin availability', ! isset( $islabeya_o['availability'] ) );
$islabeya_chk( 'schema: sin shippingDetails', ! isset( $islabeya_o['shippingDetails'] ) );

null === $islabeya_old['wa'] ? delete_option( 'islabeya_kits_wa' ) : update_option( 'islabeya_kits_wa', $islabeya_old['wa'] );
null === $islabeya_old['mod'] ? remove_theme_mod( 'islabeya_footer_whatsapp' ) : set_theme_mod( 'islabeya_footer_whatsapp', $islabeya_old['mod'] );

if ( $islabeya_fail ) {
	WP_CLI::error( "T1 consulta falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'T1 consulta: ' . $islabeya_n . ' comprobaciones correctas.' );
