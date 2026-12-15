<?php
// Crea comprador, vendedor y admin de prueba (smoke-final) y devuelve sesiones y URLs en JSON tras "SMOKEJSON".
$tag = 'smk' . wp_rand( 10000, 99999 );
$ck  = function ( $user ) {
	$c = array();
	foreach ( array( array( LOGGED_IN_COOKIE, 'logged_in' ) ) as $x ) {
		$c[] = array( 'name' => $x[0], 'value' => wp_generate_auth_cookie( $user, time() + 8 * HOUR_IN_SECONDS, $x[1] ) );
	}
	return $c;
};
$out = array( 'tag' => $tag, 'ids' => array(), 'orders' => array(), 'urls' => array() );

// Comprador con dirección y un pedido en proceso y otro pendiente de pago.
$buyer = wp_insert_user( array( 'user_login' => $tag . 'c', 'user_pass' => wp_generate_password( 20 ), 'user_email' => $tag . 'c@example.test', 'role' => 'customer', 'first_name' => 'Carla', 'last_name' => 'Prueba' ) );
foreach ( array( 'billing', 'shipping' ) as $t ) {
	update_user_meta( $buyer, "{$t}_first_name", 'Carla' );
	update_user_meta( $buyer, "{$t}_last_name", 'Prueba' );
	update_user_meta( $buyer, "{$t}_address_1", 'Calle 1 entre A y B' );
	update_user_meta( $buyer, "{$t}_country", 'CU' );
	update_user_meta( $buyer, "{$t}_state", 'La Habana' );
	update_user_meta( $buyer, "{$t}_city", 'Plaza de la Revolución' );
}
update_user_meta( $buyer, 'billing_email', $tag . 'c@example.test' );
update_user_meta( $buyer, 'billing_phone', '+53 51234567' );
$out['ids'][]            = $buyer;
$out['buyer']            = array( 'id' => $buyer, 'email' => $tag . 'c@example.test', 'cookies' => $ck( $buyer ) );
$mk = function ( $estado ) use ( $buyer, $tag ) {
	$o = wc_create_order( array( 'customer_id' => $buyer ) );
	$o->add_product( wc_get_product( 154 ), 1 );
	$o->add_product( wc_get_product( 153 ), 2 );
	foreach ( array( 'billing', 'shipping' ) as $t ) {
		$o->{"set_{$t}_first_name"}( 'Carla' );
		$o->{"set_{$t}_last_name"}( 'Prueba' );
		$o->{"set_{$t}_address_1"}( 'Calle 1 entre A y B' );
		$o->{"set_{$t}_country"}( 'CU' );
		$o->{"set_{$t}_state"}( 'La Habana' );
		$o->{"set_{$t}_city"}( 'Plaza de la Revolución' );
	}
	$o->set_billing_email( $tag . 'c@example.test' );
	$o->set_billing_phone( '+53 51234567' );
	$o->set_payment_method( 'islabeya_test' );
	$o->set_payment_method_title( 'Pago de prueba (solo local)' );
	$o->calculate_totals();
	$o->set_status( $estado );
	$o->save();
	return $o;
};
$o1 = $mk( 'processing' );
$o2 = $mk( 'pending' );
$out['orders'] = array( $o1->get_id(), $o2->get_id() );
$out['urls']['recibido'] = $o1->get_checkout_order_received_url();
$out['urls']['pago']     = $o2->get_checkout_payment_url();
$out['urls']['ver']      = $o1->get_view_order_url();
$out['order']            = array( 'id' => $o1->get_id(), 'email' => $tag . 'c@example.test' );
$key = get_password_reset_key( get_user_by( 'ID', $buyer ) );
$out['urls']['reset'] = '/mi-cuenta/lost-password/?key=' . $key . '&id=' . $buyer;

// Favoritos del comprador (YITH: YITH_WCWL()->add() no crea la lista desde WP-CLI).
try {
	wp_set_current_user( $buyer );
	$w = YITH_WCWL_Wishlist_Factory::get_default_wishlist( $buyer );
	if ( ! $w ) {
		$w = new YITH_WCWL_Wishlist();
		$w->set_user_id( $buyer );
		$w->set_name( 'Favoritos' );
		$w->set_privacy( 0 );
		$w->set_token( wp_generate_password( 12, false ) );
		$w->save();
	}
	foreach ( array( 154, 153 ) as $pid ) {
		$it = new YITH_WCWL_Wishlist_Item();
		$it->set_product_id( $pid );
		$it->set_wishlist_id( $w->get_id() );
		$it->set_user_id( $buyer );
		$it->save();
	}
	wp_set_current_user( 0 );
} catch ( Throwable $e ) {
	$out['wl_error'] = $e->getMessage();
}

// Vendedor con tienda aprobada, un producto y un pedido.
$sel = wp_insert_user( array( 'user_login' => $tag . 's', 'user_pass' => wp_generate_password( 20 ), 'user_email' => $tag . 's@example.test', 'role' => 'seller', 'first_name' => 'Vera', 'last_name' => 'Vendedora' ) );
update_user_meta( $sel, 'dokan_enable_selling', 'yes' );
update_user_meta( $sel, 'dokan_profile_settings', array( 'store_name' => 'Tienda Smoke ' . $tag, 'address' => array( 'city' => 'Sagua' ) ) );
$out['ids'][] = $sel;
$p = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 'publish', 'post_title' => 'Producto smoke ' . $tag, 'post_author' => $sel ) );
update_post_meta( $p, '_regular_price', 15 );
update_post_meta( $p, '_price', 15 );
update_post_meta( $p, '_stock_status', 'instock' );
wp_set_object_terms( $p, 'simple', 'product_type' );
$out['product_seller'] = $p;
$so = wc_create_order( array( 'status' => 'pending' ) );
$so->add_product( wc_get_product( $p ), 2 );
$so->set_address( array( 'first_name' => 'Cliente', 'last_name' => 'Uno', 'email' => 'cliente@example.test' ), 'billing' );
$so->calculate_totals();
$so->update_meta_data( '_dokan_vendor_id', $sel );
$so->save();
wp_update_post( array( 'ID' => $so->get_id(), 'post_author' => $sel ) );
if ( function_exists( 'dokan_sync_insert_order' ) ) {
	dokan_sync_insert_order( $so->get_id() );
}
$so->update_status( 'processing' );
$out['orders'][] = $so->get_id();
$out['seller'] = array( 'id' => $sel, 'slug' => get_userdata( $sel )->user_nicename, 'cookies' => $ck( $sel ) );

// Administrador.
$adm = wp_insert_user( array( 'user_login' => $tag . 'a', 'user_pass' => wp_generate_password( 20 ), 'user_email' => $tag . 'a@example.test', 'role' => 'administrator' ) );
$out['ids'][] = $adm;
$out['admin'] = array( 'id' => $adm, 'cookies' => $ck( $adm ) );

// URLs del catálogo.
$cat = get_term_by( 'slug', 'despensa', 'product_cat' );
$out['urls']['cat'] = $cat ? wp_make_link_relative( get_term_link( $cat ) ) : '';
$brands = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => true, 'number' => 1 ) );
$out['urls']['brand'] = ( $brands && ! is_wp_error( $brands ) ) ? wp_make_link_relative( get_term_link( $brands[0] ) ) : '';
foreach ( array( 154, 180, 147, 153 ) as $id ) {
	$out['urls'][ 'p' . $id ] = wp_make_link_relative( get_permalink( $id ) );
}
$out['urls']['storeSeller'] = wp_make_link_relative( dokan_get_store_url( 3 ) );
$out['urls']['storeNew']    = wp_make_link_relative( dokan_get_store_url( $sel ) );
$posts = get_posts( array( 'numberposts' => 1 ) );
$out['urls']['post'] = $posts ? wp_make_link_relative( get_permalink( $posts[0] ) ) : '';
$out['urls']['wishlist'] = wp_make_link_relative( get_permalink( 711 ) );
$out['urls']['author'] = '/author/' . get_userdata( 3 )->user_nicename . '/';
echo 'SMOKEJSON' . wp_json_encode( $out );
