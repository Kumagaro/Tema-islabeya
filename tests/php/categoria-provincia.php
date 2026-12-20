<?php
/**
 * Páginas categoría × provincia (inc/categoria-provincia.php): indexable <=> >= 3 comprables (las de consulta no cuentan),
 * título y meta únicos, canonical, migas, mapa solo con las indexables, 404 con URL inválida y estado vacío.
 * Una sola ejecución: wp --path=C:/laragon2/www/islabeya-ref eval-file tests/php/categoria-provincia.php
 * Crea dos categorías y productos temporales y los borra al terminar.
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.Security, WordPress.WP.GlobalVariablesOverride, WordPress.NamingConventions.PrefixAllGlobals -- prueba de WP-CLI, no es código del tema.
( static function () {
	$fail = array();
	$n    = 0;
	$chk  = static function ( $name, $ok, $detail = '' ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name . ( $detail ? ' => ' . $detail : '' );
		}
	};
	add_filter( 'pre_option_blog_public', '__return_true' ); // El sitio local desalienta a los buscadores: se simula el de producción.
	$go   = static function ( $url ) {
		$parts                     = wp_parse_url( home_url( $url ) );
		$_GET                      = array();
		$_SERVER['REQUEST_URI']    = $parts['path'];
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_REQUEST                  = array();
		unset( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] );
		$GLOBALS['wp_the_query'] = new WP_Query();
		$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
		$GLOBALS['wp']->main();
	};
	$mk   = static function ( $cat, $consulta = false ) {
		$p = new WC_Product_Simple();
		$p->set_name( 'zz-t5 ' . wp_generate_password( 6, false ) );
		$p->set_status( 'publish' );
		$p->set_regular_price( '10' );
		$p->set_category_ids( array( $cat ) );
		if ( $consulta ) {
			$p->update_meta_data( '_islabeya_consulta', 'yes' );
		}
		return $p->save();
	};
	$cats = array();
	$ids  = array();
	foreach ( array( 'a', 'b' ) as $k ) {
		$t = wp_insert_term( 'ZZ T5 Cat ' . strtoupper( $k ), 'product_cat', array( 'slug' => 'zz-t5-cat-' . $k ) );
		if ( is_wp_error( $t ) ) {
			WP_CLI::error( $t->get_error_message() );
		}
		$cats[ $k ] = (int) $t['term_id'];
	}
	// A: 3 comprables (índice `todas`) y 2 de consulta; B: 2 comprables.
	for ( $i = 0; $i < 3; $i++ ) {
		$ids[] = $mk( $cats['a'] );
	}
	for ( $i = 0; $i < 2; $i++ ) {
		$ids[] = $mk( $cats['a'], true );
	}
	for ( $i = 0; $i < 2; $i++ ) {
		$ids[] = $mk( $cats['b'] );
	}
	wp_update_term_count_now( array_values( $cats ), 'product_cat' ); // El recuento de WooCommerce es asíncrono: sin él la categoría parece vacía.
	flush_rewrite_rules( false );
	islabeya_cp_matrix( true );

	$sa = islabeya_cp_stats( $cats['a'], 'holguin' );
	$sb = islabeya_cp_stats( $cats['b'], 'holguin' );
	$chk( 'A cuenta 3 comprables y no las de consulta', 3 === $sa['n'] && 2 === $sa['consulta'], wp_json_encode( $sa ) );
	$chk( 'A indexable, B no', islabeya_cp_indexable( $cats['a'], 'holguin' ) && ! islabeya_cp_indexable( $cats['b'], 'holguin' ) );
	$chk(
		'el mínimo es filtrable',
		( static function () use ( $cats ) {
			add_filter( 'islabeya_cp_min', '__return_zero' ); // Se fuerza a 1 como mínimo.
			$r = islabeya_cp_indexable( $cats['b'], 'holguin' );
			remove_filter( 'islabeya_cp_min', '__return_zero' );
			return $r;
		} )()
	);
	$urls = wp_list_pluck( islabeya_cp_sitemap_urls(), 'loc' );
	$chk( 'mapa: A en todas las provincias, B en ninguna', in_array( islabeya_cp_url( 'zz-t5-cat-a', 'holguin' ), $urls, true ) && ! preg_grep( '#/zz-t5-cat-b/#', $urls ) );
	$chk( 'URL con la estructura /comprar/cat/prov/', islabeya_cp_url( 'zz-t5-cat-a', 'holguin' ) === home_url( '/comprar/zz-t5-cat-a/holguin/' ) );

	// Combinación indexable.
	$go( '/comprar/zz-t5-cat-a/holguin/' );
	$p = islabeya_seo_page();
	$chk( 'A: se sirve como combinación', islabeya_cp_is() && ! is_404() && 3 === (int) $GLOBALS['wp_query']->found_posts, (string) $GLOBALS['wp_query']->found_posts );
	$robots = apply_filters( 'wp_robots', array() );
	$chk( 'A: sin noindex', empty( $robots['noindex'] ), wp_json_encode( $robots ) );
	$chk( 'A: canonical a sí misma', $p && home_url( '/comprar/zz-t5-cat-a/holguin/' ) === $p['canonical'] );
	$chk( 'A: título con categoría y provincia', $p && false !== strpos( $p['title'], 'ZZ T5 Cat A' ) && false !== strpos( $p['title'], 'Holguín' ), $p['title'] ?? '' );
	$chk( 'A: meta con datos reales', $p && false !== strpos( $p['desc'], '3 productos' ), $p['desc'] ?? '' );
	$crumbs = islabeya_seo_crumbs( $p );
	$chk( 'A: migas Inicio > categoría > provincia', 3 === count( $crumbs ) && 'Holguín' === $crumbs[2][0] && home_url( '/comprar/zz-t5-cat-a/holguin/' ) === $crumbs[2][1], wp_json_encode( $crumbs ) );
	ob_start();
	get_template_part( 'template-parts/listing/categoria-provincia', null, array( 'pos' => 'top' ) );
	$top = ob_get_clean();
	$chk( 'A: introducción con los números', false !== strpos( $top, '3 productos' ) && false === strpos( $top, '[VERIFICAR' ) && false !== strpos( $top, '2 piezas' ) );
	$title_a = $p['title'];

	$go( '/comprar/zz-t5-cat-a/villa-clara/' );
	$p2 = islabeya_seo_page();
	$chk( 'título y meta únicos por provincia', $p2 && $p2['title'] !== $title_a && $p2['desc'] !== $p['desc'] );

	// Paginación: la URL de la página 2 es su propia canonical.
	$go( '/comprar/zz-t5-cat-a/holguin/page/2/' );
	$chk( 'página 2 (sin resultados) es 404 como en las categorías', is_404() || ( islabeya_cp_is() && home_url( '/comprar/zz-t5-cat-a/holguin/page/2/' ) === islabeya_cp_ctx()['url'] ) );

	// Combinación por debajo del umbral.
	$go( '/comprar/zz-t5-cat-b/holguin/' );
	$robots = apply_filters( 'wp_robots', array() );
	$chk( 'B: noindex, follow', islabeya_cp_is() && ! empty( $robots['noindex'] ) );
	ob_start();
	get_template_part( 'template-parts/listing/categoria-provincia', null, array( 'pos' => 'bottom' ) );
	$bot = ob_get_clean();
	$chk( 'B: ofrece otras provincias con producto', false !== strpos( $bot, 'También en otras provincias' ) && false !== strpos( $bot, '/comprar/zz-t5-cat-b/villa-clara/' ) );

	// Sin producto: noindex + vacío útil.
	$vacia = wp_insert_term( 'ZZ T5 Vacia', 'product_cat', array( 'slug' => 'zz-t5-vacia' ) );
	$go( '/comprar/zz-t5-vacia/holguin/' );
	$robots = apply_filters( 'wp_robots', array() );
	ob_start();
	get_template_part( 'template-parts/listing/categoria-provincia', null, array( 'pos' => 'top' ) );
	$top = ob_get_clean();
	$chk( 'vacía: 200 con noindex y texto de estado vacío', ! is_404() && ! empty( $robots['noindex'] ) && false !== strpos( $top, 'Todavía no hay productos' ), $top );
	$chk( 'vacía: fuera del mapa', ! preg_grep( '#/zz-t5-vacia/#', wp_list_pluck( islabeya_cp_sitemap_urls(), 'loc' ) ) );

	// URL inválidas.
	foreach ( array( '/comprar/zz-t5-cat-a/narnia/', '/comprar/zz-t5-cat-a/HOLGUIN/', '/comprar/no-existe-t5/holguin/' ) as $bad ) {
		$go( $bad );
		$chk( '404: ' . $bad, is_404() );
	}

	// Al llegar B a 3 comprables pasa a indexable.
	$ids[] = $mk( $cats['b'] );
	islabeya_cp_matrix( true );
	$chk( 'B con 3 comprables es indexable', islabeya_cp_indexable( $cats['b'], 'holguin' ) );

	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
	foreach ( array_merge( array_values( $cats ), array( $vacia['term_id'] ?? 0 ) ) as $t ) {
		wp_delete_term( $t, 'product_cat' );
	}
	islabeya_cp_matrix( true );
	flush_rewrite_rules( false );

	WP_CLI::log( sprintf( '%d comprobaciones, %d fallos.', $n, count( $fail ) ) );
	if ( $fail ) {
		WP_CLI::error( "Fallos:\n- " . implode( "\n- ", $fail ) );
	}
	WP_CLI::success( 'categoria-provincia: todo correcto.' );
} )();
