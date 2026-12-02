<?php
/**
 * Autocomprobación de la dirección web de la tienda (T052, RF-218.CA3, P-054): minúsculas, sin tildes ni símbolos, longitud
 * máxima, reservados y unicidad (-2, -3…). Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/store-slug.php
 * Crea usuarios temporales y los borra al acabar.
 *
 * @package IslaBeya
 */

require_once ABSPATH . 'wp-admin/includes/user.php';

$islabeya_fail = array();
$islabeya_n    = 0;
$islabeya_chk  = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
	++$islabeya_n;
	if ( ! $ok ) {
		$islabeya_fail[] = $name;
	}
};
$islabeya_sfx  = strtolower( wp_generate_password( 6, false, false ) );
$islabeya_ids  = array();
$islabeya_make = static function ( $nicename ) use ( &$islabeya_ids, $islabeya_sfx ) {
	$id             = wp_insert_user(
		array(
			'user_login'    => 'slug-' . $islabeya_sfx . '-' . count( $islabeya_ids ),
			'user_pass'     => wp_generate_password(),
			'user_email'    => 'slug-' . $islabeya_sfx . count( $islabeya_ids ) . '@example.test',
			'user_nicename' => $nicename,
			'role'          => 'customer',
		)
	);
	$islabeya_ids[] = $id;
	return $id;
};

$islabeya_base = 'cafe-' . $islabeya_sfx;

// P-054: dos y tres tiendas con el mismo nombre.
$islabeya_chk( 'primera', islabeya_unique_store_slug( 'Café ' . $islabeya_sfx ) === $islabeya_base );
$islabeya_make( $islabeya_base );
$islabeya_chk( 'segunda -2', islabeya_unique_store_slug( 'Café ' . $islabeya_sfx ) === $islabeya_base . '-2' );
$islabeya_make( $islabeya_base . '-2' );
$islabeya_chk( 'tercera -3', islabeya_unique_store_slug( 'CAFÉ ' . $islabeya_sfx ) === $islabeya_base . '-3' );

// Tildes, mayúsculas, símbolos, emoji.
$islabeya_chk( 'tildes y eñe', islabeya_unique_store_slug( 'Ñandú Ángel ' . $islabeya_sfx ) === 'nandu-angel-' . $islabeya_sfx );
$islabeya_chk( 'símbolos', islabeya_unique_store_slug( "  --Mi & Tienda!! $islabeya_sfx  " ) === 'mi-tienda-' . $islabeya_sfx );
$islabeya_chk( 'emoji', islabeya_unique_store_slug( "Flores \u{1F339} $islabeya_sfx" ) === 'flores-' . $islabeya_sfx );
$islabeya_chk( 'solo símbolos o emoji', 'tienda-2' === islabeya_unique_store_slug( "\u{1F600}\u{1F600} !!!" ) );
$islabeya_chk( 'cadena vacía', 'tienda-2' === islabeya_unique_store_slug( '' ) );

// Reservados.
foreach ( array( 'sdexpress', 'SDDosel', 'admin', 'Tienda', 'wp-admin', 'Mi cuenta', 'checkout', 'carrito' ) as $islabeya_r ) {
	$islabeya_s = islabeya_unique_store_slug( $islabeya_r );
	$islabeya_chk( "reservado $islabeya_r", ! in_array( $islabeya_s, islabeya_reserved_store_slugs(), true ) && preg_match( '/-2$/', $islabeya_s ) );
}
add_filter(
	'islabeya_reserved_store_slugs',
	static function ( $slugs ) use ( $islabeya_sfx ) {
		$slugs[] = 'reservada-' . $islabeya_sfx;
		return $slugs;
	}
);
$islabeya_chk( 'lista filtrable', islabeya_unique_store_slug( 'Reservada ' . $islabeya_sfx ) === 'reservada-' . $islabeya_sfx . '-2' );

// Longitud: con varios sufijos nunca pasa de 50 (user_nicename).
$islabeya_long = islabeya_unique_store_slug( str_repeat( 'abcdefghi ', 20 ) );
$islabeya_chk( 'larga', strlen( $islabeya_long ) <= ISLABEYA_STORE_SLUG_MAX && ! str_ends_with( $islabeya_long, '-' ) );
$islabeya_make( $islabeya_long );
$islabeya_chk( 'larga repetida', islabeya_unique_store_slug( str_repeat( 'abcdefghi ', 20 ) ) === $islabeya_long . '-2' && strlen( $islabeya_long ) + 2 <= 50 );

// Contra un user_nicename existente de otra cuenta (no solo de vendedores).
$islabeya_make( 'otra-' . $islabeya_sfx );
$islabeya_chk( 'nicename ajeno', islabeya_unique_store_slug( 'Otra ' . $islabeya_sfx ) === 'otra-' . $islabeya_sfx . '-2' );

foreach ( $islabeya_ids as $islabeya_u ) {
	wp_delete_user( $islabeya_u );
}

if ( $islabeya_fail ) {
	WP_CLI::error( "T052 falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'T052: ' . $islabeya_n . ' comprobaciones de la dirección de la tienda correctas.' );
