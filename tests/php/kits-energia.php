<?php
/**
 * Categoría de energía (Sako): el importador nunca crea una segunda y la migración unifica la «Energía solar» duplicada.
 * Crea y borra sus propios términos y producto (zz-*); usar solo en local. wp --path=<sitio> eval-file tests/php/kits-energia.php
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
islabeya_kits_unify_energia(); // Deja el sitio ya corregido (idempotente).
$islabeya_real = islabeya_energia_term( false );
$islabeya_chk( 'existe una categoría de energía real', (bool) $islabeya_real );
$islabeya_real_id = (int) $islabeya_real->term_id;
$islabeya_dup     = get_term_by( 'slug', 'energia-solar', 'product_cat' );
$islabeya_chk( 'no queda «Energía solar» duplicada', ! $islabeya_dup || $islabeya_real_id === (int) $islabeya_dup->term_id );

// Importar de nuevo (dry) no crea categorías.
$islabeya_cats = (int) wp_count_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
islabeya_kits_import( array( 'dry' => true ) );
$islabeya_chk( 'dry-run no crea categorías', $islabeya_cats === (int) wp_count_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) );

// Caso con duplicada: se mueven hijas y piezas Sako y se borra.
$islabeya_d  = wp_insert_term( 'Energía solar', 'product_cat', array( 'slug' => 'energia-solar' ) );
$islabeya_k  = wp_insert_term( 'ZZ Hija', 'product_cat', array( 'parent' => $islabeya_d['term_id'] ) );
$islabeya_p  = new WC_Product_Simple();
$islabeya_p->set_name( 'zz pieza sako' );
$islabeya_p->set_category_ids( array( $islabeya_d['term_id'], $islabeya_k['term_id'] ) );
$islabeya_p->update_meta_data( '_islabeya_kit_id', 'zz' );
$islabeya_pid = $islabeya_p->save();
islabeya_kits_unify_energia();
islabeya_kits_unify_energia(); // Idempotente.
$islabeya_chk( 'la duplicada se borra', ! get_term_by( 'slug', 'energia-solar', 'product_cat' ) );
$islabeya_cur = wc_get_product( $islabeya_pid )->get_category_ids();
$islabeya_chk( 'la pieza queda en Energía', in_array( $islabeya_real_id, $islabeya_cur, true ) );
$islabeya_chk( 'la hija cuelga de Energía', (int) get_term( $islabeya_k['term_id'], 'product_cat' )->parent === $islabeya_real_id );
$islabeya_chk( 'islabeya_energia_term sigue igual', (int) islabeya_energia_term()->term_id === $islabeya_real_id );

// Duplicada con un producto real: no se toca.
$islabeya_d2 = wp_insert_term( 'Energía solar', 'product_cat', array( 'slug' => 'energia-solar' ) );
$islabeya_r  = new WC_Product_Simple();
$islabeya_r->set_name( 'zz producto real' );
$islabeya_r->set_category_ids( array( $islabeya_d2['term_id'] ) );
$islabeya_rid = $islabeya_r->save();
islabeya_kits_unify_energia();
$islabeya_chk( 'con producto real no se borra', (bool) get_term_by( 'slug', 'energia-solar', 'product_cat' ) );

// Limpieza.
wp_delete_post( $islabeya_rid, true );
wp_delete_post( $islabeya_pid, true );
wp_delete_term( $islabeya_d2['term_id'], 'product_cat' );
wp_delete_term( $islabeya_k['term_id'], 'product_cat' );

echo $islabeya_fail ? "FALLAN:\n - " . implode( "\n - ", $islabeya_fail ) . "\n" : "OK: $islabeya_n comprobaciones\n";
