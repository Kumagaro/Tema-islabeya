<?php
/**
 * Autocomprobación de las descripciones de producto por bloques (T7). Usa productos reales del sitio local
 * (75 despensa, 51 electrodoméstico, 33 moto) y deja todo como estaba.
 * wp --path=<sitio> eval-file tests/php/fichas-descripcion.php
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
$islabeya_run  = static function ( $cmd ) {
	return WP_CLI::runcommand(
		'islabeya fichas ' . $cmd,
		array(
			'return'     => 'all',
			'launch'     => false,
			'exit_error' => false,
		)
	);
};
$islabeya_keys = array( '_islabeya_desc_borrador', '_islabeya_titulo_propuesto', '_islabeya_metadesc_propuesta', '_islabeya_metadesc', '_islabeya_desc_anterior' );
$islabeya_ids  = array( 75, 51, 33, 139 );
$islabeya_snap = array();
foreach ( $islabeya_ids as $islabeya_i ) {
	foreach ( $islabeya_keys as $islabeya_k ) {
		$islabeya_snap[ $islabeya_i ][ $islabeya_k ] = metadata_exists( 'post', $islabeya_i, $islabeya_k ) ? get_post_meta( $islabeya_i, $islabeya_k, true ) : null;
		delete_post_meta( $islabeya_i, $islabeya_k );
	}
}
$islabeya_state = static function ( $id ) {
	$p = get_post( $id );
	return array( $p->post_content, $p->post_title, $p->post_name, $p->post_status, get_post_meta( $id, '_price', true ), get_post_meta( $id, '_stock_status', true ), get_post_meta( $id, '_stock', true ) );
};
$islabeya_orig  = array();
foreach ( $islabeya_ids as $islabeya_i ) {
	$islabeya_orig[ $islabeya_i ] = $islabeya_state( $islabeya_i );
}

// Borrador: sin cifras inventadas, huecos marcados y sin tocar el título real.
foreach ( array( 75, 51, 33 ) as $islabeya_i ) {
	$islabeya_p     = wc_get_product( $islabeya_i );
	$islabeya_b     = islabeya_fichas_save_draft( $islabeya_p );
	$islabeya_info  = islabeya_delivery_info( $islabeya_p );
	$islabeya_store = islabeya_product_store( $islabeya_p );
	$islabeya_src   = $islabeya_p->get_name() . ' ' . implode( ' ', islabeya_fichas_attrs( $islabeya_p ) ) . ' ' . $islabeya_info['ship']['text'] . ' ' . $islabeya_info['note'] . ' ' . ( $islabeya_store ? $islabeya_store['name'] : '' );
	preg_match_all( '/\d+/', wp_strip_all_tags( $islabeya_b['html'] . ' ' . $islabeya_b['metadesc'] ), $islabeya_nums );
	preg_match_all( '/\d+/', $islabeya_src, $islabeya_real );
	$islabeya_chk( "$islabeya_i: sin cifras inventadas", ! array_diff( $islabeya_nums[0], $islabeya_real[0] ) );
	$islabeya_chk( "$islabeya_i: meta <=155", mb_strlen( $islabeya_b['metadesc'] ) <= 155 && '' !== $islabeya_b['metadesc'] );
	$islabeya_chk( "$islabeya_i: título real intacto", get_the_title( $islabeya_i ) === $islabeya_orig[ $islabeya_i ][1] && $islabeya_state( $islabeya_i )[0] === $islabeya_orig[ $islabeya_i ][0] );
	$islabeya_chk( "$islabeya_i: bloques", false !== strpos( $islabeya_b['html'], '<h3>Qué es</h3>' ) && false !== strpos( $islabeya_b['html'], '<h3>Entrega</h3>' ) );
}
$islabeya_chk( 'electro: huecos marcados', false !== strpos( (string) get_post_meta( 51, '_islabeya_desc_borrador', true ), '[VERIFICAR: voltaje' ) );
$islabeya_chk( 'despensa completa: sin huecos', false === strpos( (string) get_post_meta( 75, '_islabeya_desc_borrador', true ), '[VERIFICAR' ) );
$islabeya_chk( 'tipos', 'motos' === islabeya_fichas_tipo( wc_get_product( 33 ) ) && 'electro' === islabeya_fichas_tipo( wc_get_product( 51 ) ) && 'despensa' === islabeya_fichas_tipo( wc_get_product( 75 ) ) );
$islabeya_t = islabeya_fichas_titulo( 'BATERIA TORVAN LIFEPO4 72V 45AH', 'Torvan' );
$islabeya_chk( 'título propuesto desde MAYÚSCULAS', 0 === strpos( $islabeya_t, 'Batería Torvan' ) && false !== strpos( $islabeya_t, '72V' ) );
$islabeya_chk( 'título normal no se toca', 'Moto Torvan Alfa 150cc' === islabeya_fichas_titulo( 'Moto Torvan Alfa 150cc', 'Torvan' ) );

// Sako/consulta excluido y dry-run sin escrituras.
$islabeya_sako = wc_get_product_id_by_sku( 'SAKO-bat5' );
if ( $islabeya_sako ) {
	$islabeya_chk( 'Sako excluido', islabeya_fichas_excluded( wc_get_product( $islabeya_sako ) ) );
	$islabeya_run( 'borrador --ids=' . $islabeya_sako );
	$islabeya_chk( 'Sako sin borrador', ! metadata_exists( 'post', $islabeya_sako, '_islabeya_desc_borrador' ) );
}
$islabeya_run( 'borrador --ids=139 --dry-run' );
$islabeya_chk( 'dry-run no escribe', ! metadata_exists( 'post', 139, '_islabeya_desc_borrador' ) );
$islabeya_r = $islabeya_run( 'publicar --ids=75 --dry-run' );
$islabeya_chk( 'publicar dry-run no escribe', $islabeya_state( 75 )[0] === $islabeya_orig[75][0] && ! metadata_exists( 'post', 75, '_islabeya_desc_anterior' ) );

// Publicar: tope de 10, bloqueo por [VERIFICAR, copia y reversión.
$islabeya_r = $islabeya_run( 'publicar --ids=1,2,3,4,5,6,7,8,9,10,11' );
$islabeya_chk( 'tope de 10', 0 !== $islabeya_r->return_code && $islabeya_state( 75 )[0] === $islabeya_orig[75][0] );
$islabeya_run( 'publicar --ids=51' );
$islabeya_chk( 'bloqueo por [VERIFICAR', $islabeya_state( 51 )[0] === $islabeya_orig[51][0] && ! metadata_exists( 'post', 51, '_islabeya_desc_anterior' ) );
$islabeya_run( 'publicar --ids=75 --titulo' );
$islabeya_now = $islabeya_state( 75 );
$islabeya_chk( 'publicada', false !== strpos( $islabeya_now[0], '<h3>Qué es</h3>' ) );
$islabeya_chk( 'details sobrevive al filtrado', false !== strpos( $islabeya_now[0], '<details>' ) );
$islabeya_chk( 'mantiene slug, estado, precio y stock', array_slice( $islabeya_now, 2 ) === array_slice( $islabeya_orig[75], 2 ) );
$islabeya_prev = json_decode( (string) get_post_meta( 75, '_islabeya_desc_anterior', true ), true );
$islabeya_chk( 'copia anterior con fecha', is_array( $islabeya_prev ) && $islabeya_prev['descripcion'] === $islabeya_orig[75][0] && ! empty( $islabeya_prev['fecha'] ) );
$islabeya_run( 'publicar --ids=75' );
$islabeya_prev = json_decode( (string) get_post_meta( 75, '_islabeya_desc_anterior', true ), true );
$islabeya_chk( 'segunda publicación conserva la copia original', $islabeya_prev['descripcion'] === $islabeya_orig[75][0] );
$islabeya_chk( 'meta description publicada', (string) get_post_meta( 75, '_islabeya_metadesc', true ) === (string) get_post_meta( 75, '_islabeya_metadesc_propuesta', true ) );
// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- la prueba simula la consulta de una ficha.
$GLOBALS['wp_query']     = new WP_Query(
	array(
		'p'         => 75,
		'post_type' => 'product',
	)
);
$GLOBALS['wp_the_query'] = $GLOBALS['wp_query'];
$islabeya_seo            = islabeya_fichas_seo_page(
	array(
		'type' => 'product',
		'desc' => 'x',
	)
);
$islabeya_chk( 'filtro SEO usa la meta publicada', is_singular( 'product' ) && (string) get_post_meta( 75, '_islabeya_metadesc', true ) === $islabeya_seo['desc'] );
$islabeya_chk( 'revertir', islabeya_fichas_revert( 75 ) && $islabeya_state( 75 ) === $islabeya_orig[75] );
$islabeya_chk( 'revertir idempotente', ! islabeya_fichas_revert( 75 ) && $islabeya_state( 75 ) === $islabeya_orig[75] && ! metadata_exists( 'post', 75, '_islabeya_metadesc' ) );

// Limpieza: restaura exactamente lo que había.
// phpcs:ignore WordPress.WP.DiscouragedFunctions.wp_reset_query_wp_reset_query
wp_reset_query();
// phpcs:enable WordPress.WP.GlobalVariablesOverride.Prohibited
foreach ( $islabeya_ids as $islabeya_i ) {
	foreach ( $islabeya_keys as $islabeya_k ) {
		delete_post_meta( $islabeya_i, $islabeya_k );
		if ( null !== $islabeya_snap[ $islabeya_i ][ $islabeya_k ] ) {
			update_post_meta( $islabeya_i, $islabeya_k, wp_slash( $islabeya_snap[ $islabeya_i ][ $islabeya_k ] ) );
		}
	}
	$islabeya_chk( "$islabeya_i: queda como estaba", $islabeya_state( $islabeya_i ) === $islabeya_orig[ $islabeya_i ] );
}

if ( $islabeya_fail ) {
	WP_CLI::error( "T7 fichas falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'T7 fichas: ' . $islabeya_n . ' comprobaciones correctas.' );
