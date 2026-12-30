<?php
/**
 * Datos de prueba de WP-H3 para tests/e2e/wph3-pedidos.spec.mjs (wp eval-file): dos vendedores, un administrador y
 * 12 pedidos del vendedor A (con carnet cifrado por los ganchos del tema) y 1 del B. Imprime WPH3JSON{...} con ids y
 * cookies. Con el argumento orrar elimina los datos listados en tests/e2e/wph3-ids.json (solo esos ids: nunca borra
 * otras filas de dokan_orders).
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.DB.DirectDatabaseQuery, WordPress.WP.GlobalVariablesOverride, WordPress.WP.AlternativeFunctions -- script de prueba, no forma parte del tema en producción.

if ( isset( $args[0] ) && 'borrar' === $args[0] ) {
	global $wpdb;
	$ids = json_decode( (string) file_get_contents( __DIR__ . '/../e2e/wph3-ids.json' ), true );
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
	// Retiros de prueba (solo los de estos vendedores).
	foreach ( (array) ( $ids['users'] ?? array() ) as $user_id ) {
		$wpdb->delete( $wpdb->prefix . 'dokan_withdraw', array( 'user_id' => (int) $user_id ) );
	}
	echo 'borrado';
	return;
}
$tag  = 'wph3' . wp_rand( 1000, 9999 );
$out  = array( 'tag' => $tag );
$prov = get_terms(
	array(
		'taxonomy'   => 'provincia',
		'parent'     => 0,
		'hide_empty' => false,
		'number'     => 1,
	)
);
$prov = ( $prov && ! is_wp_error( $prov ) ) ? $prov[0]->name : 'La Habana';

$mk_user = function ( $role, $suffix, $store = '' ) use ( $tag ) {
	$login = $tag . $suffix;
	$user  = wp_insert_user(
		array(
			'user_login' => $login,
			'user_pass'  => wp_generate_password( 20 ),
			'user_email' => $login . '@example.test',
			'role'       => $role,
			'first_name' => 'Vera',
			'last_name'  => 'Prueba',
		)
	);
	if ( 'seller' === $role ) {
		update_user_meta( $user, 'dokan_enable_selling', 'yes' );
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
				'payment'    => array(
					'paypal' => array( 'email' => $login . '@example.test' ),
					'bank'   => array(
						'ac_name'        => 'Vera',
						'ac_number'      => '123',
						'bank_name'      => 'Banco',
						'routing_number' => '1',
						'iban'           => '',
					),
				),
			)
		);
	}
	$ck = array();
	foreach ( array( array( LOGGED_IN_COOKIE, 'logged_in' ) ) as $c ) {
		$ck[] = array(
			'name'  => $c[0],
			'value' => wp_generate_auth_cookie( $user, time() + 8 * HOUR_IN_SECONDS, $c[1] ),
		);
	}
	return array(
		'id'      => $user,
		'cookies' => $ck,
	);
};

$out['a']     = $mk_user( 'seller', 'a', 'Tienda A Pedidos' );
$out['b']     = $mk_user( 'seller', 'b', 'Tienda B Pedidos' );
$out['admin'] = $mk_user( 'administrator', 'adm' );

$mk_product = function ( $title, $author, $type ) {
	$p = wp_insert_post(
		array(
			'post_type'   => 'product',
			'post_status' => 'publish',
			'post_title'  => $title,
			'post_author' => $author,
		)
	);
	update_post_meta( $p, '_regular_price', 12 );
	update_post_meta( $p, '_price', 12 );
	update_post_meta( $p, '_stock_status', 'instock' );
	wp_set_object_terms( $p, 'simple', 'product_type' );
	if ( $type ) {
		update_post_meta( $p, '_shipping_type', $type );
	}
	return $p;
};
$pa_home    = $mk_product( 'Aceite de cocina ' . $tag, $out['a']['id'], '' );
$pa_pickup  = $mk_product( 'Arroz recogida ' . $tag, $out['a']['id'], 'recogida' );
$pb_home    = $mk_product( 'Jabón tienda B ' . $tag, $out['b']['id'], '' );

$out['orders'] = array();
$mk_order      = function ( $seller, $products, $status, $n, $days ) use ( $prov, $tag ) {
	$order = wc_create_order( array( 'status' => 'pending' ) );
	foreach ( $products as $i => $pid ) {
		$item = $order->add_product( wc_get_product( $pid ), 1 + $i + ( $n % 2 ) );
		// Como en el checkout: el tipo de envío queda guardado en la línea.
		if ( get_post_meta( $pid, '_shipping_type', true ) ) {
			wc_add_order_item_meta( $item, '_shipping_type', get_post_meta( $pid, '_shipping_type', true ) );
		}
	}
	$order->set_address(
		array(
			'first_name' => 'Cliente',
			'last_name'  => 'Número ' . $n,
			'email'      => 'cliente' . $n . '@example.test',
			'phone'      => '+5355500' . str_pad( $n, 3, '0', STR_PAD_LEFT ),
		),
		'billing'
	);
	$order->set_address(
		array(
			'first_name' => 'Marta',
			'last_name'  => 'Destino ' . $n,
			'address_1'  => 'Calle ' . $n . ' entre 3 y 5',
			'city'       => 'Sagua la Grande',
			'state'      => $prov,
			'country'    => 'CU',
			'phone'      => '+5355511' . str_pad( $n, 3, '0', STR_PAD_LEFT ),
		),
		'shipping'
	);
	$order->update_meta_data( '_shipping_house_number', 'Edif. ' . $n . ', apto 2' );
	$order->update_meta_data( '_shipping_identity_card', '85041' . str_pad( $n, 6, '0', STR_PAD_LEFT ) );
	$order->set_payment_method_title( 'Transferencia bancaria' );
	if ( 3 === $n ) {
		$order->set_customer_note( 'Dejar con el vecino si no estoy.' );
	}
	$order->calculate_totals();
	$order->update_meta_data( '_dokan_vendor_id', $seller );
	$order->save();
	wp_update_post(
		array(
			'ID'          => $order->get_id(),
			'post_author' => $seller,
		)
	);
	if ( function_exists( 'dokan_sync_insert_order' ) ) {
		dokan_sync_insert_order( $order->get_id() );
	}
	$order->update_status( $status );
	$order->set_date_created( time() - ( $n * 2 * DAY_IN_SECONDS ) - $days );
	$order->save();
	return $order->get_id();
};
$estados       = array( 'completed', 'processing', 'processing', 'on-hold', 'completed', 'cancelled', 'pending', 'processing', 'completed', 'on-hold', 'processing', 'completed' );
foreach ( $estados as $i => $estado ) {
	$n               = $i + 1;
	$prod            = 0 === $i % 3 ? array( $pa_home ) : ( 1 === $i % 3 ? array( $pa_pickup ) : array( $pa_home, $pa_pickup ) );
	$out['orders'][] = $mk_order( $out['a']['id'], $prod, $estado, $n, 0 );
}
$out['order_b']  = $mk_order( $out['b']['id'], array( $pb_home ), 'processing', 50, 0 );
$out['products'] = array( $pa_home, $pa_pickup, $pb_home );

$out['diag'] = array(
	'hpos'      => class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(),
	'balance_a' => function_exists( 'dokan_get_seller_balance' ) ? dokan_get_seller_balance( $out['a']['id'], false ) : null,
	'limit'     => dokan_get_option( 'withdraw_limit', 'dokan_withdraw', 'x' ),
	'methods'   => dokan_withdraw_get_active_methods(),
	'seller_m'  => dokan_get_seller_active_withdraw_methods( $out['a']['id'] ),
	'manual'    => dokan_withdraw_is_manual_request_enabled(),
	'locale'    => get_locale(),
	'prov'      => $prov,
	'threshold' => dokan_get_withdraw_threshold( $out['a']['id'] ),
	'carnet_ok' => islabeya_order_carnet( wc_get_order( $out['orders'][1] ) ),
);
echo 'WPH3JSON' . wp_json_encode( $out );
