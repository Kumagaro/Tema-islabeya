<?php
/**
 * Autocomprobación del importador Sako (T1): dry-run sin escrituras, idempotencia y conversión de precios.
 * Importa de verdad en el sitio si faltan piezas (usar solo en local). wp --path=<sitio> eval-file tests/php/kits-import.php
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
	'fx'    => get_option( 'islabeya_kits_fx', null ),
	'round' => get_option( 'islabeya_kits_round', null ),
);
$islabeya_cnt  = static function () {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('product','attachment') AND post_status <> 'trash'" ); // phpcs:ignore WordPress.DB
};

update_option( 'islabeya_kits_fx', 1.15 );
update_option( 'islabeya_kits_round', 0 );
$islabeya_items = islabeya_kits_items();
$islabeya_chk( '20 piezas', 20 === count( $islabeya_items ) );
$islabeya_chk( 'ids únicos', 20 === count( array_unique( wp_list_pluck( $islabeya_items, 'id' ) ) ) );
$islabeya_chk( 'títulos únicos', 20 === count( array_unique( wp_list_pluck( $islabeya_items, 'title' ) ) ) );
$islabeya_eur = array(
	'inv36' => 356.52,
	'inv5'  => 504.35,
	'inv72' => 800.00,
	'inv12' => 1130.43,
	'bat5'  => 730.43,
	'bat32' => 3000.00,
	'mc4'   => 1.30,
);
foreach ( $islabeya_items as $islabeya_it ) {
	if ( isset( $islabeya_eur[ $islabeya_it['id'] ] ) ) {
		$islabeya_got = islabeya_kits_usd_to_eur( (float) $islabeya_it['price_usd'] );
		$islabeya_chk( 'precio ' . $islabeya_it['id'], $islabeya_got === $islabeya_eur[ $islabeya_it['id'] ] );
	}
}

// Dry-run: no escribe.
$islabeya_a = $islabeya_cnt();
$islabeya_r = islabeya_kits_import( array( 'dry' => true ) );
$islabeya_chk( 'dry-run sin escrituras', $islabeya_cnt() === $islabeya_a );
$islabeya_chk( 'dry-run cuenta 20', 20 === $islabeya_r['created'] + $islabeya_r['skipped'] + $islabeya_r['updated'] );

// Importación real e idempotencia.
islabeya_kits_import();
$islabeya_b = $islabeya_cnt();
$islabeya_r = islabeya_kits_import();
$islabeya_chk( 'segunda vez: 0 cambios', 0 === $islabeya_r['created'] && 0 === $islabeya_r['updated'] && 20 === $islabeya_r['skipped'] && $islabeya_b === $islabeya_cnt() );
$islabeya_p = wc_get_product( wc_get_product_id_by_sku( 'SAKO-inv36' ) );
$islabeya_chk( 'precio guardado', '356.52' === $islabeya_p->get_regular_price() && 'yes' === $islabeya_p->get_meta( '_islabeya_consulta' ) );
$islabeya_chk( 'meta USD y envío', '410' === $islabeya_p->get_meta( '_islabeya_usd' ) && '25' === $islabeya_p->get_meta( '_islabeya_envio_usd' ) );

// Sin recalcular si el factor cambia (salvo --force).
update_option( 'islabeya_kits_fx', 2 );
islabeya_kits_import();
$islabeya_chk( 'sin --force no recalcula', '356.52' === wc_get_product( $islabeya_p->get_id() )->get_regular_price() );
islabeya_kits_import( array( 'force' => true ) );
$islabeya_chk( '--force recalcula', '205' === wc_get_product( $islabeya_p->get_id() )->get_regular_price() && $islabeya_b === $islabeya_cnt() );

// Factor no válido: aborta.
update_option( 'islabeya_kits_fx', 'abc' );
try {
	islabeya_kits_import( array( 'dry' => true ) );
	$islabeya_chk( 'factor inválido aborta', false );
} catch ( RuntimeException $e ) {
	$islabeya_chk( 'factor inválido aborta', true );
}
update_option( 'islabeya_kits_fx', 1.15 );
islabeya_kits_import( array( 'force' => true ) ); // Deja los precios con el factor normal.
$islabeya_chk( 'precio restaurado', '356.52' === wc_get_product( $islabeya_p->get_id() )->get_regular_price() );

foreach ( array( 'fx', 'round' ) as $islabeya_k ) {
	null === $islabeya_old[ $islabeya_k ] ? delete_option( 'islabeya_kits_' . $islabeya_k ) : update_option( 'islabeya_kits_' . $islabeya_k, $islabeya_old[ $islabeya_k ] );
}
if ( $islabeya_fail ) {
	WP_CLI::error( "T1 importador falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'T1 importador: ' . $islabeya_n . ' comprobaciones correctas.' );
