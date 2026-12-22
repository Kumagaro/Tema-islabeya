<?php
/**
 * Portada, bloques nuevos (template-parts/home/{provincia,how,kit,solar-piezas,guides}.php): se ocultan cuando su
 * destino no existe o no está publicado, el selector es un formulario GET que no varía por cookie y ninguno lleva h1.
 * php wp-cli.phar --path=C:/laragon2/www/islabeya-ref eval-file tests/php/portada-novedades.php
 * Cambia un instante el estado de dos páginas y el slug de una categoría y lo restaura al terminar.
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.Security, WordPress.WP.GlobalVariablesOverride, WordPress.NamingConventions.PrefixAllGlobals -- prueba de WP-CLI, no es código del tema.
( static function () {
	$fail = array();
	$n    = 0;
	$chk  = static function ( $name, $ok ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name;
		}
	};
	$part = static function ( $name ) {
		ob_start();
		get_template_part( 'template-parts/home/' . $name );
		return (string) ob_get_clean();
	};
	$page = static function ( $slug ) {
		$p = get_page_by_path( $slug, OBJECT, 'page' );
		return $p ? $p : null;
	};
	$set  = static function ( $id, $status ) {
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $status,
			)
		);
		clean_post_cache( $id );
	};

	// Todos los bloques: sin h1.
	foreach ( array( 'provincia', 'how', 'kit', 'solar-piezas', 'guides' ) as $b ) {
		$chk( "sin h1: $b", false === strpos( $part( $b ), '<h1' ) );
	}

	// Provincia: formulario GET a la tienda, mismo HTML con y sin cookie.
	$html = $part( 'provincia' );
	$chk( 'provincia: form GET', (bool) preg_match( '/<form[^>]+method="get"/', $html ) );
	$chk( 'provincia: select entrega', false !== strpos( $html, 'name="entrega"' ) );
	$chk( 'provincia: tantas opciones como provincias', substr_count( $html, '<option' ) === count( islabeya_disp_provincias() ) + 1 );
	$_COOKIE['islabeya_provincia'] = 'la-habana';
	$chk( 'provincia: no varía por cookie', $html === $part( 'provincia' ) );
	unset( $_COOKIE['islabeya_provincia'] );

	// Cómo funciona: 3 pasos.
	$chk( 'how: 3 pasos', 3 === substr_count( $part( 'how' ), 'islabeya-how__step"' ) );

	// Armador: se oculta si la página no está publicada.
	$arm = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'meta_key'       => '_wp_page_template',
			'meta_value'     => defined( 'ISLABEYA_ARMADOR_TEMPLATE' ) ? ISLABEYA_ARMADOR_TEMPLATE : '-',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $arm ) {
		$old = get_post_status( $arm[0] );
		$set( $arm[0], 'publish' );
		$chk( 'kit: visible con la página publicada', false !== strpos( $part( 'kit' ), 'islabeya-kit' ) );
		$set( $arm[0], 'draft' );
		$chk( 'kit: oculto con la página en borrador', '' === trim( $part( 'kit' ) ) );
		$set( $arm[0], $old );
	} else {
		$chk( 'kit: oculto sin página', '' === trim( $part( 'kit' ) ) );
	}

	// Guías: solo las publicadas.
	$ent = $page( 'entrega-por-provincias' );
	if ( $ent ) {
		$old = $ent->post_status;
		$set( $ent->ID, 'publish' );
		$chk( 'guides: muestra la guía publicada', false !== strpos( $part( 'guides' ), 'entrega-por-provincias' ) );
		$set( $ent->ID, 'draft' );
		$chk( 'guides: oculta con la guía en borrador', false === strpos( $part( 'guides' ), 'entrega-por-provincias' ) );
		$set( $ent->ID, $old );
	}
	foreach ( islabeya_home_guides() as $g ) {
		$chk( 'guides: solo páginas publicadas (' . $g['url'] . ')', (bool) url_to_postid( $g['url'] ) );
	}

	// Piezas solares: oculto sin la categoría.
	$root = islabeya_energia_term();
	if ( $root ) {
		$chk( 'piezas: máximo 4 tarjetas', substr_count( $part( 'solar-piezas' ), 'islabeya-pcard' ) >= 1 && count( islabeya_home_solar_pieces()['products'] ) <= 4 );
		$orig = array( $root->name, $root->slug );
		wp_update_term( $root->term_id, 'product_cat', array( 'name' => 'zz tmp', 'slug' => 'zz-tmp-energia' ) );
		$chk( 'piezas: oculto sin la categoría', '' === trim( $part( 'solar-piezas' ) ) );
		wp_update_term( $root->term_id, 'product_cat', array( 'name' => $orig[0], 'slug' => $orig[1] ) );
	}

	echo $fail ? "FALLAN:\n - " . implode( "\n - ", $fail ) . "\n" : "OK: $n comprobaciones\n";
} )();
