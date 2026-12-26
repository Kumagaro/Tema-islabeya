<?php
/**
 * Páginas especiales (inc/pages-especiales.php): migración idempotente, borrador con huecos [VERIFICAR], aviso solo para
 * administradores, noindex por contenido corto, JSON-LD sin @id repetidos, redirección de /about/ y FAQPage solo con
 * preguntas visibles. Una sola ejecución:
 * php wp-cli.phar --path=C:/laragon2/www/islabeya-ref eval-file tests/php/pages-especiales.php
 * Crea dos archivos de contenido y dos páginas temporales y los borra al terminar.
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.Security, WordPress.WP.GlobalVariablesOverride, WordPress.NamingConventions.PrefixAllGlobals -- prueba de WP-CLI, no es código del tema.
( static function () {
	$fail   = array();
	$n      = 0;
	$chk    = static function ( $name, $ok, $detail = '' ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name . ( $detail ? ' => ' . $detail : '' );
		}
	};
	$go     = static function ( $url ) {
		$parts                     = wp_parse_url( home_url( $url ) );
		$_GET                      = array();
		$_SERVER['REQUEST_URI']    = $parts['path'] . ( isset( $parts['query'] ) ? '?' . $parts['query'] : '' );
		$_SERVER['REQUEST_METHOD'] = 'GET';
		parse_str( $parts['query'] ?? '', $_GET );
		$_REQUEST = $_GET;
		unset( $GLOBALS['wp_query'], $GLOBALS['wp_the_query'], $GLOBALS['post'] );
		$GLOBALS['wp_the_query'] = new WP_Query();
		$GLOBALS['wp_query']     = $GLOBALS['wp_the_query'];
		$GLOBALS['wp']->main();
	};
	$page   = static function ( $key ) {
		$f = islabeya_pe_find( islabeya_pe_load( $key ) );
		return $f['post'];
	};
	$body   = static function () {
		ob_start();
		while ( have_posts() ) {
			the_post();
			$d = islabeya_pe_current();
			get_template_part(
				'template-parts/pages/pagina',
				null,
				array(
					'variante' => $d ? $d['tipo'] : 'guia',
					'toc'      => true,
				)
			);
		}
		return ob_get_clean();
	};
	$jsons  = static function () {
		ob_start();
		if ( defined( 'WPSEO_VERSION' ) ) { // Con Yoast real el grafo lo emite Yoast.
			YoastSEO()->classes->get( \Yoast\WP\SEO\Memoizers\Meta_Tags_Context_Memoizer::class )->clear();
			do_action( 'wpseo_head' );
		} else {
			islabeya_seo_print_jsonld();
		}
		$html = ob_get_clean();
		$out  = array();
		preg_match_all( '#<script[^>]*application/ld\+json[^>]*>(.*?)</script>#s', $html, $m );
		foreach ( $m[1] as $raw ) {
			$j = json_decode( $raw, true );
			if ( is_array( $j ) ) {
				$out[] = $j;
			}
		}
		return $out;
	};
	$pieces = static function ( array $jsons ) {
		$all = array();
		foreach ( $jsons as $j ) {
			foreach ( $j['@graph'] ?? array( $j ) as $piece ) {
				$all[] = $piece;
			}
		}
		return $all;
	};

	$admins = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);
	$admin  = (int) $admins[0];

	// Contenido temporal: uno completo (corto) y uno con hueco.
	$dir = get_template_directory() . '/content/paginas/';
	file_put_contents( $dir . 'zz-prueba-ok.php', "<?php\nreturn array( 'slug' => 'zz-prueba-ok', 'tipo' => 'guia', 'titulo' => 'Prueba ok', 'meta_desc' => 'Meta de prueba', 'bloques' => array( array( 'tipo' => 'texto', 'titulo' => 'Uno', 'parrafos' => array( 'Texto corto.' ) ) ) );\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	file_put_contents( $dir . 'zz-prueba-hueco.php', "<?php\nreturn array( 'slug' => 'zz-prueba-hueco', 'tipo' => 'guia', 'titulo' => 'Prueba hueco', 'bloques' => array( array( 'tipo' => 'texto', 'titulo' => 'Dato', 'parrafos' => array( 'Vale [VERIFICAR: cifra].' ) ) ) );\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$cleanup = static function () use ( $dir ) {
		foreach ( array( 'zz-prueba-ok', 'zz-prueba-hueco' ) as $k ) {
			$f = islabeya_pe_find(
				array(
					'clave' => $k,
					'slug'  => $k,
				)
			);
			if ( $f['post'] ) {
				wp_delete_post( $f['post']->ID, true );
			}
			@unlink( $dir . $k . '.php' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		}
	};

	try {
		// Migración: crea, estados y plantilla; segunda pasada sin cambios.
		$r1 = islabeya_pe_sync();
		$r2 = islabeya_pe_sync();
		$chk( 'migración: segunda pasada sin cambios', array_unique( array_values( $r2 ) ) === array( 'sin cambios' ), wp_json_encode( $r2 ) );
		$chk( 'migración: sin errores ni conflictos', ! array_intersect( $r1, array( 'error', 'conflicto' ) ), wp_json_encode( $r1 ) );
		$ok    = $page( 'zz-prueba-ok' );
		$hueco = $page( 'zz-prueba-hueco' );
		$chk( 'completa y no sensible: publish', $ok && 'publish' === $ok->post_status );
		$chk( 'con hueco: draft', $hueco && 'draft' === $hueco->post_status );
		$chk( 'plantilla asignada', $ok && 'page-templates/guia.php' === get_post_meta( $ok->ID, '_wp_page_template', true ) );
		foreach ( array( 'que-puedes-enviar-a-cuba-aduana', 'comprar-para-cuba-desde-estados-unidos', 'sobre-nosotros', 'preguntas-frecuentes', 'guia-solar', 'motos-electricas-para-cuba', 'comprar-para-cuba-desde-espana', 'comprar-para-cuba-desde-latinoamerica' ) as $k ) {
			$p = $page( $k );
			$chk( "$k existe", (bool) $p );
		}
		$entrega = $page( 'entrega-por-provincias' );
		$chk( 'entrega: sin huecos', array() === islabeya_pe_gaps( islabeya_pe_load( 'entrega-por-provincias' ) ) );
		$chk( 'entrega existe', (bool) $entrega );
		foreach ( array( 'que-puedes-enviar-a-cuba-aduana', 'comprar-para-cuba-desde-estados-unidos' ) as $k ) {
			$chk( "$k sensible: borrador", $page( $k ) && 'draft' === $page( $k )->post_status );
		}
		foreach ( array( 'sobre-nosotros', 'preguntas-frecuentes', 'guia-solar', 'motos-electricas-para-cuba', 'comprar-para-cuba-desde-espana', 'comprar-para-cuba-desde-latinoamerica' ) as $k ) {
			$chk( "$k con huecos: borrador", $page( $k ) && 'draft' === $page( $k )->post_status );
		}

		// Los huecos no se muestran: bloques públicos limpios, lista de huecos para el administrador.
		$faq     = islabeya_pe_load( 'preguntas-frecuentes' );
		$pub     = islabeya_pe_blocks( $faq );
		$visible = islabeya_pe_faq_items( $faq );
		$chk( 'faq: solo preguntas limpias', 12 === count( $visible ), (string) count( $visible ) );
		$chk( 'faq: los dos bloques públicos tienen preguntas limpias', 2 === count( $pub ) );
		$chk( 'sin VERIFICAR en lo público', false === strpos( wp_json_encode( $pub ), 'VERIFICAR' ) );
		$chk( 'dump sin VERIFICAR', false === strpos( islabeya_pe_dump( $faq ), 'VERIFICAR' ) );
		$chk( 'admin ve todos los bloques', 2 === count( islabeya_pe_blocks( $faq, true ) ) );
		$chk( 'lista de huecos con nota', 1 === count( islabeya_pe_gaps( $faq ) ) && 'fecha de revisión' === islabeya_pe_gaps( $faq )[0]['nota'] );

		// Contenido corto: noindex; largo: indexable; fuera del mapa.
		$chk( 'ok corto: menos de 120 palabras', islabeya_pe_words( islabeya_pe_load( 'zz-prueba-ok' ) ) < ISLABEYA_PE_MIN_WORDS );
		$chk( 'entrega: más de 120 palabras', islabeya_pe_words( islabeya_pe_load( 'entrega-por-provincias' ) ) >= ISLABEYA_PE_MIN_WORDS );
		$slugs = apply_filters( 'islabeya_seo_system_slugs', array() );
		$chk( 'mapa: corta excluida', in_array( 'zz-prueba-ok', $slugs, true ) );
		$chk( 'mapa: larga incluida', ! in_array( 'entrega-por-provincias', $slugs, true ) );

		// Visitante: borrador = 404. Administrador: ve la página con el aviso.
		wp_set_current_user( 0 );
		$go( '/?page_id=' . $hueco->ID );
		$chk( 'visitante: borrador da 404', is_404() );
		wp_set_current_user( $admin );
		$go( '/?page_id=' . $hueco->ID );
		$html = $body();
		$chk( 'admin: ve el aviso con huecos', false !== strpos( $html, 'Aviso solo para administradores' ) && false !== strpos( $html, 'cifra' ) );
		$chk( 'admin: un solo h1', 1 === substr_count( $html, '<h1' ) );
		$go( '/?page_id=' . $ok->ID );
		$robots = apply_filters( 'wp_robots', array() );
		$chk( 'noindex en contenido corto', ! empty( $robots['noindex'] ) );
		$chk( 'Yoast: noindex en contenido corto', 'noindex, follow' === apply_filters( 'wpseo_robots', 'index, follow' ) );

		// Página publicada: sin aviso, sin huecos; JSON-LD sin @id repetidos; Article propio.
		wp_set_current_user( 0 );
		$go( '/?page_id=' . $entrega->ID );
		$chk( 'visitante: entrega publicada', ! is_404() && is_page() );
		$html = $body();
		$chk( 'visitante: sin aviso de admin', false === strpos( $html, 'Aviso solo para administradores' ) );
		$chk( 'visitante: sin VERIFICAR', false === strpos( $html, 'VERIFICAR' ) );
		$chk( 'visitante: un solo h1', 1 === substr_count( $html, '<h1' ) );
		$chk( 'tabla de contenidos accesible', false !== strpos( $html, 'aria-labelledby="islabeya-pe-toc-h"' ) && false !== strpos( $html, 'href="#formas-de-entrega"' ) );
		$chk( 'robots: entrega no es contenido corto', ! islabeya_pe_is_thin() );
		$all = $pieces( $jsons() );
		$ids = array_filter( wp_list_pluck( $all, '@id' ) );
		$chk( 'JSON-LD: @id únicos', count( $ids ) === count( array_unique( $ids ) ), implode( ',', $ids ) );
		$types = wp_list_pluck( $all, '@type' );
		$chk( 'JSON-LD: Article presente', in_array( 'Article', $types, true ) );
		$chk( 'JSON-LD: una sola Organization, WebSite y WebPage', 1 === count( array_keys( $types, 'Organization', true ) ) && 1 === count( array_keys( $types, 'WebSite', true ) ) && 1 === count( array_keys( $types, 'WebPage', true ) ) );
		$faq_piece = array_values(
			array_filter(
				$all,
				static function ( $x ) {
					return 'FAQPage' === ( $x['@type'] ?? '' );
				}
			)
		);
		$chk( 'FAQPage con las preguntas visibles', 1 === count( $faq_piece ) && 3 === count( $faq_piece[0]['mainEntity'] ) && 3 === substr_count( $html, '<summary>' ) );

		// FAQ: el FAQPage coincide con lo visible (como administrador, página en borrador, con huecos ocultos al JSON-LD).
		$faq_page = $page( 'preguntas-frecuentes' );
		wp_set_current_user( $admin );
		$go( '/?page_id=' . $faq_page->ID );
		$all = $pieces( $jsons() );
		$q   = array_values(
			array_filter(
				$all,
				static function ( $x ) {
					return 'FAQPage' === ( $x['@type'] ?? '' );
				}
			)
		);
		$chk( 'FAQ: FAQPage solo con preguntas limpias', 1 === count( $q ) && 12 === count( $q[0]['mainEntity'] ) );
		$chk( 'FAQ: sin VERIFICAR en el JSON-LD', false === strpos( wp_json_encode( $q ), 'VERIFICAR' ) );
		$about = $page( 'sobre-nosotros' );
		$go( '/?page_id=' . $about->ID );
		$types = wp_list_pluck( $pieces( $jsons() ), '@type' );
		$chk( 'Sobre nosotros: AboutPage', in_array( 'AboutPage', $types, true ) );
		wp_set_current_user( 0 );

		// Redirección /about/: nada si la nueva está en borrador; 301 cuando se publica.
		$thrower = static function ( $location, $status ) {
			throw new RuntimeException( $location . '|' . $status );
		};
		add_filter( 'wp_redirect', $thrower, 1, 2 );
		$_SERVER['REQUEST_URI'] = '/about/';
		$redir                  = '';
		try {
			islabeya_pe_redirect_about();
		} catch ( RuntimeException $e ) {
			$redir = $e->getMessage();
		}
		$chk( 'about: sin redirección con la nueva en borrador', '' === $redir, $redir );
		wp_update_post(
			array(
				'ID'          => $about->ID,
				'post_status' => 'publish',
			)
		);
		try {
			islabeya_pe_redirect_about();
		} catch ( RuntimeException $e ) {
			$redir = $e->getMessage();
		}
		$chk( 'about: 301 al publicar sobre-nosotros', 0 === strpos( $redir, get_permalink( $about->ID ) . '|301' ), $redir );
		$foot = static function () {
			ob_start();
			load_template( locate_template( 'footer.php' ), false ); // get_footer() usa require_once: solo pinta la primera vez.
			return ob_get_clean();
		};
		$chk( 'pie: enlaza Sobre nosotros al publicarla', false !== strpos( $foot(), 'href="' . get_permalink( $about->ID ) . '"' ) );
		$_SERVER['REQUEST_URI'] = '/otra/';
		$redir                  = '';
		try {
			islabeya_pe_redirect_about();
		} catch ( RuntimeException $e ) {
			$redir = $e->getMessage();
		}
		$chk( 'about: otras rutas no se tocan', '' === $redir );
		wp_update_post(
			array(
				'ID'          => $about->ID,
				'post_status' => 'draft',
			)
		);
		remove_filter( 'wp_redirect', $thrower, 1 );
		$chk( 'pie: sin enlace con la página en borrador', false === strpos( $foot(), '>Sobre nosotros<' ) );

		// Índice de guías: nace en borrador, solo lista las guías publicadas y aparece en pie y migas al publicarlo.
		$idx = $page( 'guias' );
		$chk( 'índice: existe y nace en borrador', $idx && 'draft' === $idx->post_status && 'page-templates/guias-indice.php' === get_post_meta( $idx->ID, '_wp_page_template', true ) );
		$chk( 'índice: publicar no exige --forzar', ! islabeya_pe_gaps( islabeya_pe_load( 'guias' ) ) && ! islabeya_pe_load( 'guias' )['siempre_borrador'] );
		$links = static function () {
			$urls = array();
			foreach ( islabeya_pe_blocks( islabeya_pe_load( 'guias' ) ) as $b ) {
				foreach ( $b['items'] as $it ) {
					if ( empty( $it['armador'] ) ) { // El armador (si está publicado) no es una guía.
						$urls[] = islabeya_pe_link_url( $it );
					}
				}
			}
			return $urls;
		};
		$urls  = $links();
		$chk( 'índice: solo la guía publicada (entrega)', array( get_permalink( $entrega->ID ) ) === $urls, wp_json_encode( $urls ) );
		$chk( 'índice: oculta los grupos sin guías publicadas', ( islabeya_pe_published( 'armador-solar' ) ? 2 : 1 ) === count( islabeya_pe_blocks( islabeya_pe_load( 'guias' ) ) ) );
		$chk( 'pie: sin enlace a Guías con el índice en borrador', false === strpos( $foot(), '>Guías<' ) );
		$go( '/?page_id=' . $entrega->ID );
		$chk( 'miga: sin «Guías» con el índice en borrador', null === islabeya_pe_guides_crumb() );
		wp_update_post(
			array(
				'ID'          => $idx->ID,
				'post_status' => 'publish',
			)
		);
		wp_update_post(
			array(
				'ID'          => $page( 'guia-solar' )->ID,
				'post_status' => 'publish',
			)
		);
		$urls = $links();
		$chk( 'índice: suma la guía solar al publicarla', 2 === count( $urls ) && in_array( get_permalink( $page( 'guia-solar' )->ID ), $urls, true ), wp_json_encode( $urls ) );
		$chk( 'pie: enlaza Guías con el índice publicado', false !== strpos( $foot(), 'href="' . get_permalink( $idx->ID ) . '"' ) );
		$go( '/?page_id=' . $entrega->ID );
		$crumb = islabeya_pe_guides_crumb();
		$chk( 'miga: «Guías» en las guías', $crumb && get_permalink( $idx->ID ) === $crumb[1] );
		$html = $body();
		$chk( 'guía: miga y «Todas las guías» visibles', false !== strpos( $html, 'islabeya-pe__all' ) && 2 === substr_count( $html, 'href="' . get_permalink( $idx->ID ) . '"' ) );
		$crumbs = islabeya_seo_crumbs( islabeya_seo_page() );
		$chk( 'JSON-LD: BreadcrumbList Inicio › Guías › guía', 3 === count( $crumbs ) && get_permalink( $idx->ID ) === $crumbs[1][1], wp_json_encode( $crumbs ) );
		$go( '/?page_id=' . $idx->ID );
		$chk( 'índice: sin miga «Guías» en sí mismo', null === islabeya_pe_guides_crumb() );
		$chk( 'índice: un solo h1', 1 === substr_count( $body(), '<h1' ) );
		wp_update_post(
			array(
				'ID'          => $idx->ID,
				'post_status' => 'draft',
			)
		);
		wp_update_post(
			array(
				'ID'          => $page( 'guia-solar' )->ID,
				'post_status' => 'draft',
			)
		);
		// Imágenes (ronda 3): fotos propias de las guías (sin productos) con alt, dimensiones y srcset; solo la de cabecera es prioritaria.
		$chk( 'tema: la guía solar usa el tema solar y las páginas «comprar desde» el suyo', 'solar' === islabeya_pe_tema( array( 'slug' => 'guia-solar' ) ) && 'comprar' === islabeya_pe_tema( array( 'tipo' => 'comprar-desde' ) ) && 'ayuda' === islabeya_pe_tema( array( 'tipo' => 'faq' ) ) );
		$fotos = islabeya_pe_fotos( 'ayuda', 3 );
		$chk( 'fotos: cada página tiene al menos 4 con alt y su archivo', $fotos && '' !== $fotos[0]['alt'] && ! array_filter(
			islabeya_pe_juegos(),
			static function ( $j ) {
				return count( $j ) < 4 || array_filter(
					$j,
					static function ( $id ) {
						return ! isset( islabeya_pe_catalogo()[ $id ] ) || ! is_file( get_template_directory() . "/assets/img/guias/$id-960.webp" ) || ! is_file( get_template_directory() . "/assets/img/guias/$id-480.webp" );
					}
				);
			}
		) );
		$chk( 'fotos: sin repetir imagen', count( $fotos ) === count( array_unique( wp_list_pluck( $fotos, 'id' ) ) ) );
		if ( $fotos ) {
			$img1 = islabeya_pe_img( $fotos[0], '100vw', true );
			$img2 = islabeya_pe_img( $fotos[0], '100vw' );
			$chk( 'créditos: la foto pintada lleva autor y licencia', false !== strpos( islabeya_pe_creditos(), islabeya_pe_catalogo()[ $fotos[0]['id'] ][2] ) );
			$chk( 'img: width, height, alt y srcset', false !== strpos( $img1, 'width=' ) && false !== strpos( $img1, 'height=' ) && false !== strpos( $img1, 'alt="' ) && false !== strpos( $img1, 'srcset=' ) );
			$chk( 'img: cabecera eager con fetchpriority alto, el resto lazy', false !== strpos( $img1, 'fetchpriority="high"' ) && false === strpos( $img1, 'loading="lazy"' ) && false !== strpos( $img2, 'loading="lazy"' ) && false === strpos( $img2, 'fetchpriority' ) );
		}
		$mapa = islabeya_pe_mapa( 'la-habana' );
		$chk( 'mapa: un punto por provincia con coordenadas y la elegida resaltada', substr_count( $mapa, '<circle' ) === count( array_intersect_key( islabeya_pe_mapa_datos()['prov'], islabeya_disp_provincias() ) ) && 1 === substr_count( $mapa, 'is-sel' ) && false !== strpos( $mapa, 'aria-hidden="true"' ) );
	} finally {
		$cleanup();
	}

	if ( $fail ) {
		WP_CLI::error( "pages-especiales falla:\n" . implode( "\n", $fail ) );
	}
	WP_CLI::success( 'pages-especiales: ' . $n . ' comprobaciones correctas.' );
} )();
