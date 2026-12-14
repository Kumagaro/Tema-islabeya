<?php
/**
 * Autocomprobación de la regla R1-R6 (RF-021) y del modo del paso 2 (RF-044.CA4). Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/delivery-rules.php
 * Crea productos y una regla de transportista temporales y los borra al acabar.
 *
 * @package IslaBeya
 */

$islabeya_ids  = array();
$islabeya_fail = array();
$islabeya_n    = 0;
$islabeya_chk  = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
	++$islabeya_n;
	if ( ! $ok ) {
		$islabeya_fail[] = $name;
	}
};

$islabeya_cat_id = 0;
$islabeya_rules  = static function () use ( &$islabeya_cat_id, &$islabeya_excl ) {
	return array(
		array(
			'active'   => true,
			'category' => $islabeya_cat_id,
			'carrier'  => 'Transportista de prueba',
			'coverage' => 'Cobertura de prueba',
			'min'      => null,
			'max'      => null,
			'excluded' => array( $islabeya_excl ),
		),
	);
};

$islabeya_new = static function ( $type, $cats = array(), $provs = array() ) use ( &$islabeya_ids ) {
	$p = new WC_Product_Simple();
	$p->set_name( 'Prueba reglas R1-R6' );
	$p->set_status( 'draft' );
	$p->set_category_ids( $cats );
	$id = $p->save();
	update_post_meta( $id, '_shipping_type', $type );
	if ( $provs ) {
		wp_set_object_terms( $id, $provs, 'provincia' );
	}
	$islabeya_ids[] = $id;
	return $id;
};

try {
	$islabeya_roots = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'parent'     => 0,
			'number'     => 3,
		)
	);
	if ( count( $islabeya_roots ) < 3 ) {
		WP_CLI::error( 'Hacen falta 3 provincias raíz (docs/herramientas/datos-ref/provincias.php).' );
	}
	list( $islabeya_a, $islabeya_b, $islabeya_c ) = wp_list_pluck( $islabeya_roots, 'term_id' );
	$islabeya_excl                                = $islabeya_c;

	$islabeya_cat = wp_insert_term( 'Prueba reglas ' . wp_generate_password( 6, false ), 'product_cat' );
	if ( is_wp_error( $islabeya_cat ) ) {
		WP_CLI::error( $islabeya_cat->get_error_message() );
	}
	$islabeya_cat_id = $islabeya_cat['term_id'];
	add_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $islabeya_rules );

	$islabeya_r1  = $islabeya_new( 'recogida', array( $islabeya_cat_id ) );
	$islabeya_r2  = $islabeya_new( 'gratuito', array( $islabeya_cat_id ) );
	$islabeya_r3  = $islabeya_new( 'gratuito' );
	$islabeya_r4  = $islabeya_new( 'gratis-provincia', array( $islabeya_cat_id ), array( $islabeya_a ) ); // Provincias mandan sobre R2.
	$islabeya_inf = static function ( $id, $e = 0 ) {
		return islabeya_delivery_info( $id, $e );
	};

	foreach ( array( 0, $islabeya_a, $islabeya_c ) as $islabeya_e ) {
		$islabeya_chk( "R1 E=$islabeya_e", 'R1' === $islabeya_inf( $islabeya_r1, $islabeya_e )['rule'] && 'recogida' === $islabeya_inf( $islabeya_r1, $islabeya_e )['mode'] );
	}
	$islabeya_chk( 'R2 sin E', 'R2' === $islabeya_inf( $islabeya_r2 )['rule'] && 'envio' === $islabeya_inf( $islabeya_r2 )['mode'] );
	$islabeya_chk( 'R2 E incluida', 'R2' === $islabeya_inf( $islabeya_r2, $islabeya_a )['rule'] );
	$islabeya_chk( 'R2b E excluida', 'R2b' === $islabeya_inf( $islabeya_r2, $islabeya_c )['rule'] && 'recogida' === $islabeya_inf( $islabeya_r2, $islabeya_c )['mode'] && ! $islabeya_inf( $islabeya_r2, $islabeya_c )['free_pill'] );
	foreach ( array( 0, $islabeya_a, $islabeya_c ) as $islabeya_e ) {
		$islabeya_chk( "R3 E=$islabeya_e", 'R3' === $islabeya_inf( $islabeya_r3, $islabeya_e )['rule'] && 'envio' === $islabeya_inf( $islabeya_r3, $islabeya_e )['mode'] );
	}
	$islabeya_chk( 'R4 sin E', 'R4' === $islabeya_inf( $islabeya_r4 )['rule'] );
	$islabeya_chk( 'R4 E incluida', 'R4' === $islabeya_inf( $islabeya_r4, $islabeya_a )['rule'] && 'envio' === $islabeya_inf( $islabeya_r4, $islabeya_a )['mode'] );
	$islabeya_chk( 'R5 E excluida', 'R5' === $islabeya_inf( $islabeya_r4, $islabeya_b )['rule'] && 'recogida' === $islabeya_inf( $islabeya_r4, $islabeya_b )['mode'] );

	$islabeya_mode = 'islabeya_checkout_step2_mode';
	$islabeya_chk( 'paso 2 none', 'none' === $islabeya_mode( array( $islabeya_r1 ), $islabeya_a ) );
	$islabeya_chk( 'paso 2 reduced (R2b + R5)', 'reduced' === $islabeya_mode( array( $islabeya_r2, $islabeya_r4 ), $islabeya_c ) );
	$islabeya_chk( 'paso 2 reduced (R1 + R5)', 'reduced' === $islabeya_mode( array( $islabeya_r1, $islabeya_r4 ), $islabeya_b ) );
	$islabeya_chk( 'paso 2 full (R3)', 'full' === $islabeya_mode( array( $islabeya_r3, $islabeya_r4 ), $islabeya_b ) );
	$islabeya_chk( 'paso 2 full (R4)', 'full' === $islabeya_mode( array( $islabeya_r4 ), $islabeya_a ) );
} finally {
	remove_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $islabeya_rules );
	foreach ( $islabeya_ids as $islabeya_id ) {
		wp_delete_post( $islabeya_id, true );
	}
	if ( $islabeya_cat_id ) {
		wp_delete_term( $islabeya_cat_id, 'product_cat' );
	}
}

if ( $islabeya_fail ) {
	WP_CLI::error( "Fallan:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( "$islabeya_n comprobaciones de R1-R6 y paso 2 correctas." );
