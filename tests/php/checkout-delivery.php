<?php
/**
 * Autocomprobación del resumen de envío del checkout con provincia (T062) y del snapshot de transportista R2. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/checkout-delivery.php
 * Crea producto, categoría, regla y pedido temporales y los borra al acabar.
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

$islabeya_cat_id = 0;
$islabeya_rules  = static function () use ( &$islabeya_cat_id ) {
	return array(
		array(
			'active'   => true,
			'category' => $islabeya_cat_id,
			'carrier'  => 'Transportista de prueba',
			'coverage' => 'Cobertura de prueba',
			'min'      => 3,
			'max'      => 7,
			'excluded' => array(),
		),
	);
};
$islabeya_pid    = 0;
$islabeya_order  = null;

try {
	$islabeya_root = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'parent'     => 0,
			'number'     => 1,
		)
	);
	if ( ! $islabeya_root ) {
		WP_CLI::error( 'Falta alguna provincia raíz (docs/herramientas/datos-ref/provincias.php).' );
	}
	$islabeya_cat = wp_insert_term( 'Prueba checkout ' . wp_generate_password( 6, false ), 'product_cat' );
	if ( is_wp_error( $islabeya_cat ) ) {
		WP_CLI::error( $islabeya_cat->get_error_message() );
	}
	$islabeya_cat_id = $islabeya_cat['term_id'];
	add_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $islabeya_rules );

	$islabeya_p = new WC_Product_Simple();
	$islabeya_p->set_name( 'Prueba checkout entrega' );
	$islabeya_p->set_status( 'draft' );
	$islabeya_p->set_regular_price( '10' );
	$islabeya_p->set_category_ids( array( $islabeya_cat_id ) );
	$islabeya_pid = $islabeya_p->save();
	update_post_meta( $islabeya_pid, '_shipping_type', 'gratuito' );

	// Provincia de envío: del formulario (post_data), convertida a término raíz.
	$_POST['post_data'] = 'shipping_state=' . rawurlencode( $islabeya_root[0]->name );
	$islabeya_chk( 'provincia desde post_data', islabeya_checkout_provincia_envio() === $islabeya_root[0]->term_id );
	unset( $_POST['post_data'] );
	$islabeya_chk( 'sin formulario, 0', 0 === islabeya_checkout_provincia_envio() );

	// Estado de entrega de la línea: R2 -> cabecera de provincia con el transportista de la regla; R1 -> recogida.
	wc_load_cart();
	WC()->cart->empty_cart();
	add_filter( 'woocommerce_is_purchasable', '__return_true', 99 );
	$islabeya_p->set_status( 'publish' );
	$islabeya_p->save();
	$islabeya_key = WC()->cart->add_to_cart( $islabeya_pid );
	$islabeya_est = islabeya_checkout_estado( $islabeya_root[0]->term_id, 0, array() )['lineas'][ $islabeya_key ];
	$islabeya_chk( 'resumen R2', 'cabecera' === $islabeya_est['forma'] && false !== strpos( $islabeya_est['etiqueta'], 'Transportista de prueba' ) && 'Cobertura de prueba' === $islabeya_est['nota'] );
	update_post_meta( $islabeya_pid, '_shipping_type', 'recogida' );
	$islabeya_chk( 'resumen R1', 'recogida' === islabeya_checkout_estado( $islabeya_root[0]->term_id, 0, array() )['lineas'][ $islabeya_key ]['forma'] );
	update_post_meta( $islabeya_pid, '_shipping_type', 'gratuito' );

	// Snapshot: el hook de línea guarda los valores de la regla.
	$islabeya_order = wc_create_order();
	$islabeya_item  = new WC_Order_Item_Product();
	$islabeya_item->set_product( $islabeya_p );
	islabeya_guardar_snapshot_transportista( $islabeya_item, 'k', array( 'product_id' => $islabeya_pid ) );
	$islabeya_order->add_item( $islabeya_item );
	$islabeya_order->save();
	$islabeya_snap = wc_get_order( $islabeya_order->get_id() )->get_items();
	$islabeya_snap = reset( $islabeya_snap )->get_meta( '_islabeya_carrier_snapshot' );
	$islabeya_chk( 'snapshot R2', is_array( $islabeya_snap ) && 'Transportista de prueba' === $islabeya_snap['carrier'] && 'Cobertura de prueba' === $islabeya_snap['coverage'] && 3 === $islabeya_snap['days']['min'] );

	// R1 no guarda snapshot.
	update_post_meta( $islabeya_pid, '_shipping_type', 'recogida' );
	$islabeya_item2 = new WC_Order_Item_Product();
	islabeya_guardar_snapshot_transportista( $islabeya_item2, 'k', array( 'product_id' => $islabeya_pid ) );
	$islabeya_chk( 'sin snapshot en R1', '' === $islabeya_item2->get_meta( '_islabeya_carrier_snapshot' ) );
} finally {
	remove_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $islabeya_rules );
	remove_filter( 'woocommerce_is_purchasable', '__return_true', 99 );
	if ( WC()->cart ) {
		WC()->cart->empty_cart();
	}
	if ( $islabeya_order ) {
		$islabeya_order->delete( true );
	}
	if ( $islabeya_pid ) {
		wp_delete_post( $islabeya_pid, true );
	}
	if ( $islabeya_cat_id ) {
		wp_delete_term( $islabeya_cat_id, 'product_cat' );
	}
}

if ( $islabeya_fail ) {
	WP_CLI::error( "Fallan:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( "$islabeya_n comprobaciones del checkout y del snapshot correctas." );
