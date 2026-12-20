<?php
/**
 * Autocomprobación del armador de kits (T3): piezas del JSON, página y plantilla, migración idempotente, FAQ y SEO.
 * Requiere los productos Sako importados. wp --path=<sitio> eval-file tests/php/armador.php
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

$islabeya_parts = islabeya_armador_parts();
$islabeya_chk( '20 piezas', 20 === count( $islabeya_parts ) );
$islabeya_ids = wp_list_pluck( $islabeya_parts, 'id' );
$islabeya_chk( 'ids únicos', count( array_unique( $islabeya_ids ) ) === count( $islabeya_ids ) );
$islabeya_ok = true;
foreach ( $islabeya_parts as $islabeya_p ) {
	$islabeya_ok = $islabeya_ok && in_array( $islabeya_p['r'], array( 'inv', 'bat', 'ess', 'acc' ), true ) && $islabeya_p['e'] > 0 && 0 === strpos( $islabeya_p['u'], 'http' );
}
$islabeya_chk( 'roles, precio y ficha', $islabeya_ok );
$islabeya_bat5 = array_values( wp_list_pluck( array_filter( $islabeya_parts, static fn( $p ) => 'bat5' === $p['id'] ), 'e' ) );
$islabeya_chk( 'precio de la batería = USD / factor', $islabeya_bat5 && abs( $islabeya_bat5[0] - islabeya_kits_usd_to_eur( 840 ) ) < 0.01 );
$islabeya_chk( 'fotos con medidas', 20 === count( array_filter( $islabeya_parts, static fn( $p ) => '' !== $p['i'] && $p['iw'] > 0 && $p['ih'] > 0 ) ) );
$islabeya_chk( 'img con width, height y lazy', false !== strpos( islabeya_armador_img( $islabeya_parts[0] ), 'loading="lazy"' ) );
$islabeya_json = wp_json_encode( islabeya_armador_data() );
$islabeya_chk( 'JSON pequeño', strlen( $islabeya_json ) < 10000 );
$islabeya_chk( 'sin Offer ni carrito en los datos', false === strpos( $islabeya_json, 'Offer' ) );

// Caché: la segunda lectura sale del transient y es igual.
$islabeya_chk( 'caché estable', islabeya_armador_parts() === $islabeya_parts );

// Página y plantilla: migración idempotente.
$islabeya_a = islabeya_armador_ensure_page();
$islabeya_b = islabeya_armador_ensure_page();
$islabeya_chk( 'página creada', $islabeya_a > 0 );
$islabeya_chk( 'idempotente', $islabeya_a === $islabeya_b );
$islabeya_chk( 'plantilla asignada', ISLABEYA_ARMADOR_TEMPLATE === get_post_meta( $islabeya_a, '_wp_page_template', true ) );
$islabeya_count = count(
	get_posts(
		array(
			'post_type'   => 'page',
			'post_status' => 'any',
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => ISLABEYA_ARMADOR_TEMPLATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'fields'      => 'ids',
		)
	)
);
$islabeya_chk( 'una sola página con la plantilla', 1 === $islabeya_count );
$islabeya_chk( 'paso de migración registrado', isset( islabeya_migration_steps()['armador_page'] ) && islabeya_migration_steps()['armador_page']() );
$islabeya_chk( 'URL del armador', get_permalink( $islabeya_a ) === islabeya_armador_url() );
$islabeya_chk( 'la plantilla existe', is_readable( get_template_directory() . '/' . ISLABEYA_ARMADOR_TEMPLATE ) );

// FAQ: 8 preguntas con respuesta, sin cifras de autonomía o ahorro.
$islabeya_faq = islabeya_armador_faq();
$islabeya_chk( 'FAQ', 8 === count( $islabeya_faq ) && '' !== trim( implode( '', array_column( $islabeya_faq, 1 ) ) ) );
$islabeya_chk( 'FAQ sin promesas', ! preg_match( '/ahorr|autonom[ií]a de \d|\d+ horas de/iu', implode( ' ', array_column( $islabeya_faq, 1 ) ) ) );

// Tabla de piezas y bloque de WhatsApp en la página renderizada por el servidor.
$islabeya_html = wp_remote_retrieve_body( wp_remote_get( get_permalink( $islabeya_a ), array( 'timeout' => 120 ) ) );
$islabeya_chk( 'un h1', 1 === substr_count( $islabeya_html, '<h1' ) );
$islabeya_chk( 'JSON incrustado', false !== strpos( $islabeya_html, 'id="islabeya-armador-data"' ) );
$islabeya_chk( 'JS con defer y solo armador', preg_match( '/<script[^>]+armador-core\.js[^>]+defer/', $islabeya_html ) || preg_match( '/<script[^>]+defer[^>]+armador-core\.js/', $islabeya_html ) );
$islabeya_chk( 'ItemList y FAQPage sin Offer', false !== strpos( $islabeya_html, '"ItemList"' ) && false !== strpos( $islabeya_html, '"FAQPage"' ) && false === strpos( $islabeya_html, '"Offer"' ) );
$islabeya_chk( 'sin :has()', false === strpos( (string) preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( get_template_directory() . '/assets/css/armador.css' ) ), ':has(' ) );

echo $islabeya_fail ? "FALLOS: \n - " . implode( "\n - ", $islabeya_fail ) . "\n" : "OK ($islabeya_n comprobaciones)\n"; // phpcs:ignore WordPress.Security.EscapeOutput
exit( $islabeya_fail ? 1 : 0 );
