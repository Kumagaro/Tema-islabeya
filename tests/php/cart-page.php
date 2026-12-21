<?php
/**
 * Migración 2.0.9: repara la página del carrito sin pisar una existente. wp eval-file tests/php/cart-page.php
 * Restaura la opción y borra lo que cree.
 *
 * @package IslaBeya
 */

$orig = get_option( 'woocommerce_cart_page_id' );
$fail = array();
$chk  = static function ( $n, $ok ) use ( &$fail ) {
	if ( ! $ok ) {
		$fail[] = $n;
	}
};
$had = get_page_by_path( 'carrito' );

update_option( 'woocommerce_cart_page_id', 999999 );
islabeya_migrate_cart_page();
$id = (int) get_option( 'woocommerce_cart_page_id' );
$chk( 'crea o reutiliza la página y asigna la opción', $id > 0 && 999999 !== $id && 'publish' === get_post_status( $id ) && 'carrito' === get_post_field( 'post_name', $id ) );
$chk( 'el enlace del carrito apunta a ella', untrailingslashit( wc_get_cart_url() ) === untrailingslashit( get_permalink( $id ) ) );
islabeya_migrate_cart_page();
$chk( 'idempotente: no pisa una página válida', (int) get_option( 'woocommerce_cart_page_id' ) === $id );

if ( ! $had ) {
	wp_delete_post( $id, true );
}
update_option( 'woocommerce_cart_page_id', $orig );
echo $fail ? 'FALLAN: ' . implode( ' | ', $fail ) . "\n" : "3/3 comprobaciones correctas\n";
