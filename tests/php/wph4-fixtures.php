<?php
/**
 * Datos de prueba de WP-H4 para tests/e2e/wph4-ajustes.spec.mjs (wp eval-file): dos vendedores con perfil, dirección y
 * cobros, y un pedido abierto del vendedor B. Imprime WPH4JSON{...} con ids, cookies y una provincia con sus municipios.
 * Con el argumento borrar elimina los datos listados en tests/e2e/wph4-ids.json (solo esos ids: nunca borra otras filas
 * de dokan_orders).
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.DB.DirectDatabaseQuery, WordPress.WP.GlobalVariablesOverride, WordPress.WP.AlternativeFunctions -- script de prueba, no forma parte del tema en producción.

if ( isset( $args[0] ) && 'borrar' === $args[0] ) {
	global $wpdb;
	$ids = json_decode( (string) file_get_contents( __DIR__ . '/../e2e/wph4-ids.json' ), true );
	foreach ( (array) ( $ids['orders'] ?? array() ) as $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$order->delete( true );
		}
		$wpdb->delete( $wpdb->prefix . 'dokan_orders', array( 'order_id' => (int) $order_id ) );
	}
	foreach ( (array) ( $ids['products'] ?? array() ) as $product_id ) {
		wp_delete_post( (int) $product_id, true );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( (array) ( $ids['users'] ?? array() ) as $user_id ) {
		wp_delete_user( (int) $user_id );
	}
	echo 'borrado';
	return;
}

$tag = 'wph4' . wp_rand( 1000, 9999 );
$out = array( 'tag' => $tag );

$prov   = get_terms(
	array(
		'taxonomy'   => 'provincia',
		'parent'     => 0,
		'hide_empty' => false,
	)
);
$cities = array();
foreach ( (array) $prov as $term ) {
	$kids = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'parent'     => $term->term_id,
			'hide_empty' => false,
		)
	);
	if ( $kids && ! is_wp_error( $kids ) && count( $kids ) > 1 ) {
		$out['province']     = $term->name;
		$out['municipality'] = $kids[0]->name;
		$out['other_city']   = $kids[1]->name;
		break;
	}
}
foreach ( (array) $prov as $term ) {
	if ( ( $out['province'] ?? '' ) !== $term->name ) {
		$out['province_b'] = $term->name;
		break;
	}
}

$mk_user  = function ( $suffix, $store ) use ( $tag ) {
	$login = $tag . $suffix;
	$user  = wp_insert_user(
		array(
			'user_login' => $login,
			'user_pass'  => wp_generate_password( 20 ),
			'user_email' => $login . '@example.test',
			'role'       => 'seller',
			'first_name' => 'Vera',
			'last_name'  => 'Prueba',
		)
	);
	update_user_meta( $user, 'dokan_enable_selling', 'yes' );
	update_user_meta( $user, 'dokan_store_name', $store );
	update_user_meta(
		$user,
		'dokan_profile_settings',
		array(
			'store_name' => $store,
			'address'    => array(
				'street_1' => 'Calle 5 nº 10',
				'city'     => 'Sagua la Grande',
				'zip'      => '',
				'country'  => 'CU',
				'state'    => '',
			),
			'phone'      => '+5355512345',
			'show_email' => 'no',
			'banner'     => 0,
			'payment'    => array(),
		)
	);
	return array(
		'id'      => $user,
		'login'   => $login,
		'cookies' => array(
			array(
				'name'  => LOGGED_IN_COOKIE,
				'value' => wp_generate_auth_cookie( $user, time() + 8 * HOUR_IN_SECONDS, 'logged_in' ),
			),
		),
	);
};
$out['a'] = $mk_user( 'a', 'Tienda A Ajustes' );
$out['b'] = $mk_user( 'b', 'Tienda B Ajustes' );

// Producto y pedido abierto del vendedor B: bloquea «Dejar de vender».
$product = wp_insert_post(
	array(
		'post_type'   => 'product',
		'post_status' => 'publish',
		'post_title'  => 'Producto de prueba ' . $tag,
		'post_author' => $out['b']['id'],
	)
);
update_post_meta( $product, '_regular_price', 10 );
update_post_meta( $product, '_price', 10 );
update_post_meta( $product, '_stock_status', 'instock' );
wp_set_object_terms( $product, 'simple', 'product_type' );
$order = wc_create_order( array( 'status' => 'pending' ) );
$order->add_product( wc_get_product( $product ), 1 );
$order->set_address(
	array(
		'first_name' => 'Cliente',
		'last_name'  => 'Prueba',
		'email'      => 'cliente' . $tag . '@example.test',
	),
	'billing'
);
$order->calculate_totals();
$order->update_meta_data( '_dokan_vendor_id', $out['b']['id'] );
$order->save();
wp_update_post(
	array(
		'ID'          => $order->get_id(),
		'post_author' => $out['b']['id'],
	)
);
if ( function_exists( 'dokan_sync_insert_order' ) ) {
	dokan_sync_insert_order( $order->get_id() );
}
$order->update_status( 'processing' );

$out['order']    = $order->get_id();
$out['products'] = array( $product );
$out['open_b']   = islabeya_seller_open_orders( $out['b']['id'] );
echo 'WPH4JSON' . wp_json_encode( $out );
