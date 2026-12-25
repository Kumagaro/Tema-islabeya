<?php
/**
 * Páginas especiales del tema (guías, entrega por provincias, «comprar desde», sobre nosotros, preguntas frecuentes).
 *
 * El contenido vive en `content/paginas/<clave>.php` (versionado en git; no hay ACF). Cada archivo devuelve un array con
 * título, meta, bloques tipados, fuentes y fecha de revisión. Cualquier texto con `[VERIFICAR: nota]` es un hueco: no se
 * muestra a los visitantes (el bloque, o el elemento de la lista, se oculta), la página se crea en borrador y los
 * administradores ven un aviso con la lista. La migración (`islabeya_pe_sync`) es idempotente: crea las páginas que faltan
 * con su plantilla y refresca un volcado de texto en `post_content` (para el mapa del sitio y como respaldo).
 *
 * @see docs/pasos-paginas-especiales.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_PE_META      = '_islabeya_pagina';
const ISLABEYA_PE_MIN_WORDS = 120;

/**
 * Plantillas por tipo de página.
 *
 * @return array<string,string> tipo => archivo de plantilla.
 */
function islabeya_pe_templates() {
	return array(
		'guia'           => 'page-templates/guia.php',
		'guia-entrega'   => 'page-templates/guia-entrega.php',
		'comprar-desde'  => 'page-templates/comprar-desde.php',
		'sobre-nosotros' => 'page-templates/sobre-nosotros.php',
		'faq'            => 'page-templates/faq.php',
		'simple'         => 'page-templates/pagina-simple.php',
		'indice'         => 'page-templates/guias-indice.php',
		'harina'         => 'page-templates/harina.php',
	);
}

/**
 * Claves de los archivos de contenido.
 *
 * @return string[]
 */
function islabeya_pe_keys() {
	$keys = array();
	foreach ( (array) glob( get_template_directory() . '/content/paginas/*.php' ) as $file ) {
		$keys[] = basename( $file, '.php' );
	}
	sort( $keys );
	return $keys;
}

/**
 * Contenido normalizado de una página.
 *
 * @param string $key Clave (nombre del archivo sin .php).
 * @return array|null null si no existe.
 */
function islabeya_pe_load( $key ) {
	static $cache = array();
	$key          = sanitize_file_name( (string) $key );
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$file = get_template_directory() . '/content/paginas/' . $key . '.php';
	if ( ! $key || ! is_readable( $file ) ) {
		return null;
	}
	$raw = ( static function ( $f ) {
		return include $f;
	} )( $file );
	if ( ! is_array( $raw ) ) {
		return null;
	}
	$data          = array_merge(
		array(
			'clave'            => $key,
			'slug'             => $key,
			'tipo'             => 'guia',
			'titulo'           => '',
			'h1'               => '',
			'meta_title'       => '',
			'meta_desc'        => '',
			'resumen'          => '',
			'revisado'         => '',
			'autor'            => '',
			'siempre_borrador' => false,
			'borrador_inicial' => false, // Nace en borrador, pero se publica sin --forzar (índice de guías).
			'bloques'          => array(),
			'fuentes'          => array(),
			'relacionadas'     => array(),
		),
		$raw
	);
	$data['h1']    = $data['h1'] ? $data['h1'] : $data['titulo'];
	$cache[ $key ] = $data;
	return $data;
}

/**
 * Hojas de texto de un valor (para detectar huecos y contar palabras). Se saltan las claves que no son texto.
 *
 * @param mixed $value Valor.
 * @return string[]
 */
function islabeya_pe_strings( $value ) {
	$out = array();
	if ( is_string( $value ) ) {
		return array( $value );
	}
	if ( is_array( $value ) ) {
		foreach ( $value as $k => $v ) {
			if ( is_string( $k ) && in_array( $k, array( 'tipo', 'variante', 'icono', 'id', 'pagina', 'url', 'categoria', 'armador', 'tema' ), true ) ) {
				continue;
			}
			$out = array_merge( $out, islabeya_pe_strings( $v ) );
		}
	}
	return $out;
}

/**
 * Notas de los huecos `[VERIFICAR: nota]` de un valor.
 *
 * @param mixed $value Valor.
 * @return string[]
 */
function islabeya_pe_scan( $value ) {
	$notes = array();
	foreach ( islabeya_pe_strings( $value ) as $s ) {
		if ( preg_match_all( '/\[VERIFICAR(?::\s*([^\]]*))?\]/u', $s, $m ) ) {
			foreach ( $m[1] as $note ) {
				$notes[] = trim( $note ) ? trim( $note ) : __( 'Sin detalle', 'temaislabeya' );
			}
		}
	}
	return $notes;
}

/**
 * URL de un enlace de bloque (`pagina`, `categoria`, `url` o `armador`); '' si el destino no está disponible.
 *
 * @param array $item Elemento.
 * @return string
 */
function islabeya_pe_link_url( $item ) {
	$item = (array) $item;
	if ( ! empty( $item['pagina'] ) ) {
		$page = islabeya_pe_published( $item['pagina'] );
		return $page ? get_permalink( $page ) : '';
	}
	if ( ! empty( $item['armador'] ) ) {
		$page = islabeya_pe_published( 'armador-solar' );
		return $page ? get_permalink( $page ) : '';
	}
	if ( ! empty( $item['categoria'] ) ) {
		$term = 'energia' === $item['categoria'] ? islabeya_energia_term() : get_term_by( 'slug', $item['categoria'], 'product_cat' );
		$link = $term instanceof WP_Term ? get_term_link( $term ) : '';
		return is_string( $link ) ? $link : '';
	}
	return ! empty( $item['url'] ) ? islabeya_url( $item['url'] ) : '';
}

/** Claves de los bloques que son listas de elementos filtrables uno a uno. */
const ISLABEYA_PE_LIST_KEYS = array( 'items', 'filas' );

/**
 * Versión pública de un bloque: sin los elementos con huecos; null si el bloque queda oculto (hueco en su cuerpo o
 * lista sin elementos limpios).
 *
 * @param array $b Bloque.
 * @return array|null
 */
function islabeya_pe_public_block( array $b ) {
	$lists = array_intersect( ISLABEYA_PE_LIST_KEYS, array_keys( $b ) );
	$shell = array_diff_key( $b, array_flip( ISLABEYA_PE_LIST_KEYS ) );
	if ( islabeya_pe_scan( $shell ) ) {
		return null;
	}
	foreach ( $lists as $k ) {
		$b[ $k ] = array_values(
			array_filter(
				(array) $b[ $k ],
				static function ( $item ) {
					return ! islabeya_pe_scan( $item );
				}
			)
		);
		if ( 'enlaces' === ( $b['tipo'] ?? '' ) && 'items' === $k ) {
			$b[ $k ] = array_values( array_filter( $b[ $k ], 'islabeya_pe_link_url' ) );
		}
		if ( ! $b[ $k ] ) {
			return null;
		}
	}
	return $b;
}

/**
 * Bloques para el visitante (limpios) o para el administrador (todos, marcados con `_huecos`).
 *
 * @param array $data  Contenido.
 * @param bool  $admin true: todos.
 * @return array[]
 */
function islabeya_pe_blocks( array $data, $admin = false ) {
	$out = array();
	foreach ( $data['bloques'] as $i => $b ) {
		if ( ! is_array( $b ) ) {
			continue;
		}
		$b['id'] = $b['id'] ?? ( ! empty( $b['titulo'] ) ? sanitize_title( wp_strip_all_tags( $b['titulo'] ) ) : 'bloque-' . ( $i + 1 ) );
		$gaps    = islabeya_pe_scan( $b );
		if ( $admin ) {
			$b['_huecos'] = $gaps;
			$out[]        = $b;
			continue;
		}
		$pub = ( $gaps || 'enlaces' === ( $b['tipo'] ?? '' ) ) ? islabeya_pe_public_block( $b ) : $b;
		if ( $pub ) {
			$out[] = $pub;
		}
	}
	return $out;
}

/**
 * Lista de huecos de una página: [donde, nota].
 *
 * @param array $data Contenido.
 * @return array<int,array{donde:string,nota:string}>
 */
function islabeya_pe_gaps( array $data ) {
	$gaps = array();
	foreach ( array( 'meta_title', 'meta_desc', 'resumen', 'revisado', 'autor' ) as $f ) {
		foreach ( islabeya_pe_scan( $data[ $f ] ) as $n ) {
			$gaps[] = array(
				'donde' => $f,
				'nota'  => $n,
			);
		}
	}
	foreach ( $data['bloques'] as $i => $b ) {
		$label = ( ! empty( $b['titulo'] ) ? wp_strip_all_tags( $b['titulo'] ) : ( $b['tipo'] ?? 'bloque' ) ) . ' (#' . ( $i + 1 ) . ')';
		foreach ( islabeya_pe_scan( $b ) as $n ) {
			$gaps[] = array(
				'donde' => $label,
				'nota'  => $n,
			);
		}
	}
	foreach ( islabeya_pe_scan( $data['fuentes'] ) as $n ) {
		$gaps[] = array(
			'donde' => 'fuentes',
			'nota'  => $n,
		);
	}
	return $gaps;
}

/**
 * Campo de texto de la cabecera sin huecos ('' si tiene uno).
 *
 * @param array  $data Contenido.
 * @param string $f    Campo.
 * @return string
 */
function islabeya_pe_field( array $data, $f ) {
	$v = (string) ( $data[ $f ] ?? '' );
	return islabeya_pe_scan( $v ) ? '' : $v;
}

/**
 * Palabras propias visibles al público (cabecera + bloques limpios + fuentes limpias).
 *
 * @param array $data Contenido.
 * @return int
 */
function islabeya_pe_words( array $data ) {
	$text = array( islabeya_pe_field( $data, 'resumen' ) );
	foreach ( islabeya_pe_blocks( $data ) as $b ) {
		$text = array_merge( $text, islabeya_pe_strings( $b ) );
	}
	$n = preg_match_all( '/[\p{L}\p{N}]+/u', wp_strip_all_tags( implode( ' ', $text ) ) );
	return (int) $n;
}

/**
 * Volcado de texto plano de lo público (post_content).
 *
 * @param array $data Contenido.
 * @return string
 */
function islabeya_pe_dump( array $data ) {
	$out  = islabeya_pe_field( $data, 'resumen' ) ? '<p>' . esc_html( wp_strip_all_tags( $data['resumen'] ) ) . "</p>\n" : '';
	$skip = array( 'tipo', 'variante', 'icono', 'id', 'pagina', 'url', 'categoria', 'armador' );
	foreach ( islabeya_pe_blocks( $data ) as $b ) {
		foreach ( islabeya_pe_strings( array_diff_key( $b, array_flip( $skip ) ) ) as $s ) {
			$s = trim( wp_strip_all_tags( $s ) );
			if ( $s ) {
				$out .= '<p>' . esc_html( $s ) . "</p>\n";
			}
		}
	}
	return $out;
}

/**
 * Contenido de la página actual si es una página especial; null si no.
 *
 * @return array|null
 */
function islabeya_pe_current() {
	if ( ! is_page() ) {
		return null;
	}
	$key = (string) get_post_meta( get_queried_object_id(), ISLABEYA_PE_META, true );
	return $key ? islabeya_pe_load( $key ) : null;
}

/**
 * ¿La página actual usa una plantilla de páginas especiales (con o sin archivo de contenido)?
 *
 * @return bool
 */
function islabeya_pe_is_special() {
	return is_page() && ( islabeya_pe_current() || is_page_template( array_values( islabeya_pe_templates() ) ) );
}

/**
 * Página publicada por su slug.
 *
 * @param string $slug Slug.
 * @return WP_Post|null
 */
function islabeya_pe_published( $slug ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	return $page && 'publish' === $page->post_status ? $page : null;
}

/**
 * Sustituye los enlaces con marcador: `{pagina:slug}` (solo si la página está publicada; si no, queda el texto sin enlace),
 * `{armador}` (idem, página del armador) y `{url:clave}` (islabeya_url). Después, solo HTML en línea permitido.
 *
 * @param string $html Texto con HTML en línea.
 * @return string
 */
function islabeya_pe_text( $html ) {
	$html = preg_replace_callback(
		'/<a href="\{(pagina|url|armador)(?::([a-z0-9\-\/]+))?\}"([^>]*)>(.*?)<\/a>/su',
		static function ( $m ) {
			if ( 'url' === $m[1] ) {
				return '<a href="' . esc_url( islabeya_url( $m[2] ) ) . '"' . $m[3] . '>' . $m[4] . '</a>';
			}
			$page = islabeya_pe_published( 'armador' === $m[1] ? 'armador-solar' : $m[2] );
			return $page ? '<a href="' . esc_url( get_permalink( $page ) ) . '"' . $m[3] . '>' . $m[4] . '</a>' : $m[4];
		},
		(string) $html
	);
	return wp_kses(
		$html,
		array(
			'a'      => array(
				'href'   => true,
				'rel'    => true,
				'target' => true,
			),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
			'code'   => array(),
		)
	);
}

/**
 * Fecha legible (j de F de Y) de un 'Y-m-d'; '' si no es una fecha.
 *
 * @param string $ymd Fecha.
 * @return string
 */
function islabeya_pe_date( $ymd ) {
	$ts = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $ymd ) ? strtotime( $ymd . ' 12:00:00' ) : 0;
	return $ts ? wp_date( 'j \d\e F \d\e Y', $ts ) : '';
}

/*
 * ---------- Migración: crear y refrescar las páginas ----------
 */

/**
 * Página ya creada para una clave, o la que ocupa su slug.
 *
 * @param array $data Contenido.
 * @return array{post:?WP_Post,propia:bool}
 */
function islabeya_pe_find( array $data ) {
	$ours = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'any',
			'numberposts'      => 1,
			'meta_key'         => ISLABEYA_PE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $data['clave'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'suppress_filters' => true,
		)
	);
	if ( $ours ) {
		return array(
			'post'   => $ours[0],
			'propia' => true,
		);
	}
	$taken = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'any',
			'numberposts'      => 1,
			'name'             => $data['slug'],
			'suppress_filters' => true,
		)
	);
	return array(
		'post'   => $taken ? $taken[0] : null,
		'propia' => false,
	);
}

/**
 * Crea las páginas que faltan y refresca el volcado de las que ya existen. Idempotente. Nunca cambia el estado de una
 * página existente ni pisa una página ajena que ocupe el slug.
 *
 * @return array<string,string> clave => creada|actualizada|sin cambios|conflicto|error.
 */
function islabeya_pe_sync() {
	$res = array();
	foreach ( islabeya_pe_keys() as $key ) {
		$data = islabeya_pe_load( $key );
		if ( ! $data ) {
			$res[ $key ] = 'error';
			continue;
		}
		$tpl   = islabeya_pe_templates()[ $data['tipo'] ] ?? islabeya_pe_templates()['simple'];
		$dump  = islabeya_pe_dump( $data );
		$hash  = md5( $dump . '|' . $tpl . '|' . $data['titulo'] );
		$found = islabeya_pe_find( $data );
		$draft = $data['siempre_borrador'] || $data['borrador_inicial'] || islabeya_pe_gaps( $data );
		$post  = $found['post'];
		if ( $post && ! $found['propia'] ) {
			$res[ $key ] = 'conflicto';
			continue;
		}
		if ( ! $post ) {
			$id          = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_title'   => $data['titulo'],
					'post_name'    => $data['slug'],
					'post_status'  => $draft ? 'draft' : 'publish',
					'post_content' => $dump,
					'meta_input'   => array(
						ISLABEYA_PE_META        => $key,
						'_wp_page_template'     => $tpl,
						'_islabeya_pagina_hash' => $hash,
					),
				),
				true
			);
			$res[ $key ] = is_wp_error( $id ) ? 'error' : 'creada';
			continue;
		}
		if ( get_post_meta( $post->ID, '_islabeya_pagina_hash', true ) === $hash ) {
			$res[ $key ] = 'sin cambios';
			continue;
		}
		wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => $dump,
			)
		);
		update_post_meta( $post->ID, '_wp_page_template', $tpl );
		update_post_meta( $post->ID, '_islabeya_pagina_hash', $hash );
		$res[ $key ] = 'actualizada';
	}
	return $res;
}

/** Hash del conjunto de archivos de contenido (para saber si hay que sincronizar). */
function islabeya_pe_files_hash() {
	$h = '';
	foreach ( islabeya_pe_keys() as $key ) {
		$h .= $key . md5_file( get_template_directory() . '/content/paginas/' . $key . '.php' );
	}
	return md5( $h );
}

/** Sincroniza en el administrador cuando cambian los archivos de contenido. */
function islabeya_pe_maybe_sync() {
	if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$hash = islabeya_pe_files_hash();
	if ( get_option( 'islabeya_pe_hash' ) === $hash ) {
		return;
	}
	islabeya_pe_sync();
	update_option( 'islabeya_pe_hash', $hash, false );
}
add_action( 'admin_init', 'islabeya_pe_maybe_sync' );

/*
 * ---------- Cabecera, estilos y aviso a administradores ----------
 */

/** Estilos de las páginas especiales (reemplazan los de lectura legal). */
function islabeya_pe_enqueue() {
	if ( ! islabeya_pe_is_special() ) {
		return;
	}
	wp_dequeue_style( 'islabeya-legal' );
	wp_enqueue_style( 'islabeya-pages-especiales', get_template_directory_uri() . '/assets/css/pages-especiales.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/pages-especiales.css' ) );
	wp_enqueue_script( 'islabeya-pages-especiales', get_template_directory_uri() . '/assets/js/pages-especiales.js', array(), islabeya_asset_version( 'assets/js/pages-especiales.js' ), array( 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'islabeya_pe_enqueue', 30 );

/**
 * Índice de guías (clave `guias`) si está publicado; null si no.
 *
 * @return WP_Post|null
 */
function islabeya_pe_guides_index() {
	$page = islabeya_pe_published( 'guias' );
	return $page && 'guias' === get_post_meta( $page->ID, ISLABEYA_PE_META, true ) ? $page : null;
}

/**
 * Miga «Guías» [texto, url] para las guías de la página actual si el índice está publicado; null si no aplica.
 *
 * @return array|null
 */
function islabeya_pe_guides_crumb() {
	$data  = islabeya_pe_current();
	$index = $data && in_array( $data['tipo'], array( 'guia', 'guia-entrega', 'comprar-desde' ), true ) ? islabeya_pe_guides_index() : null;
	return $index ? array( get_the_title( $index ), get_permalink( $index ) ) : null;
}

// Migas del JSON-LD y de Yoast con «Guías» antes de la página, como las visibles.
add_filter(
	'islabeya_seo_crumbs',
	static function ( $crumbs ) {
		$g = islabeya_pe_guides_crumb();
		if ( $g && $crumbs ) {
			array_splice( $crumbs, -1, 0, array( $g ) );
		}
		return $crumbs;
	},
	20
);
add_filter(
	'wpseo_breadcrumb_links',
	static function ( $links ) {
		$g = islabeya_pe_guides_crumb();
		if ( $g && $links ) {
			array_splice(
				$links,
				-1,
				0,
				array(
					array(
						'url'  => $g[1],
						'text' => $g[0],
					),
				)
			);
		}
		return $links;
	},
	20
);

/**
 * Datos de una página especial para el administrador: estado, huecos y si es sensible.
 *
 * @param array $data Contenido.
 * @return array
 */
function islabeya_pe_admin_info( array $data ) {
	return array(
		'estado'   => get_post_status( get_queried_object_id() ),
		'huecos'   => islabeya_pe_gaps( $data ),
		'sensible' => (bool) $data['siempre_borrador'],
	);
}

/*
 * ---------- SEO: title, meta, robots y JSON-LD con los filtros del tema ----------
 */

/**
 * Título, descripción y tipo de Open Graph de las páginas especiales.
 *
 * @param array $p Datos de islabeya_seo_page().
 * @return array
 */
function islabeya_pe_seo_page( $p ) {
	$data = islabeya_pe_current();
	if ( ! $data ) {
		return $p;
	}
	$title = islabeya_pe_field( $data, 'meta_title' );
	$desc  = islabeya_pe_field( $data, 'meta_desc' );
	if ( $title ) {
		$p['title'] = $title . ' | ' . ISLABEYA_SEO_SITE;
	}
	if ( $desc ) {
		$p['desc'] = $desc;
	}
	if ( in_array( $data['tipo'], array( 'guia', 'guia-entrega' ), true ) ) {
		$p['og_type'] = 'article';
	}
	return $p;
}
add_filter( 'islabeya_seo_page', 'islabeya_pe_seo_page', 20 );

/**
 * ¿La página especial actual es demasiado corta para indexarse?
 *
 * @return bool
 */
function islabeya_pe_is_thin() {
	$data = islabeya_pe_current();
	return $data && islabeya_pe_words( $data ) < ISLABEYA_PE_MIN_WORDS;
}

/**
 * Marca noindex las páginas con menos de 120 palabras propias (sin Yoast).
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_pe_wp_robots( $robots ) {
	return islabeya_pe_is_thin() ? wp_robots_no_robots( $robots ) : $robots;
}
add_filter( 'wp_robots', 'islabeya_pe_wp_robots' );

/**
 * Marca noindex las páginas con menos de 120 palabras propias (Yoast).
 *
 * @param string $robots Valor de Yoast.
 * @return string
 */
function islabeya_pe_wpseo_robots( $robots ) {
	return islabeya_pe_is_thin() ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'islabeya_pe_wpseo_robots', 30 );

/**
 * Las páginas especiales cortas salen del mapa del sitio (mismo criterio que el noindex).
 *
 * @param string[] $slugs Slugs de sistema.
 * @return string[]
 */
function islabeya_pe_sitemap_slugs( $slugs ) {
	foreach ( islabeya_pe_keys() as $key ) {
		$data = islabeya_pe_load( $key );
		if ( $data && islabeya_pe_words( $data ) < ISLABEYA_PE_MIN_WORDS ) {
			$slugs[] = $data['slug'];
		}
	}
	return $slugs;
}
add_filter( 'islabeya_seo_system_slugs', 'islabeya_pe_sitemap_slugs' );

/**
 * Piezas Article, FAQPage y tipo de página, con @id propios; no repite Organization, WebSite, WebPage ni migas.
 *
 * @param array $graph Piezas.
 * @param array $p     Datos de islabeya_seo_page().
 * @return array
 */
function islabeya_pe_graph( $graph, $p ) {
	$data = islabeya_pe_current();
	if ( ! $data || ! is_array( $graph ) ) {
		return $graph;
	}
	$have  = array_filter( wp_list_pluck( $graph, '@id' ) );
	$types = array_merge( array(), ...array_map( static fn( $piece ) => (array) ( $piece['@type'] ?? array() ), $graph ) );
	$url   = $p['canonical'];
	$page  = get_queried_object();
	if ( 'sobre-nosotros' === $data['tipo'] ) {
		foreach ( $graph as $i => $piece ) {
			if ( isset( $piece['@type'] ) && in_array( 'WebPage', (array) $piece['@type'], true ) ) {
				$graph[ $i ]['@type'] = 'AboutPage';
			}
		}
	}
	if ( in_array( $data['tipo'], array( 'guia', 'guia-entrega' ), true ) && ! in_array( $url . '#article', $have, true ) && ! in_array( 'Article', $types, true ) ) {
		$modified = islabeya_pe_scan( $data['revisado'] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $data['revisado'] ) ? get_post_modified_time( 'c', true, $page ) : $data['revisado'];
		$graph[]  = array(
			'@type'            => 'Article',
			'@id'              => $url . '#article',
			'headline'         => mb_substr( $data['h1'], 0, 110 ),
			'description'      => $p['desc'],
			'inLanguage'       => 'es',
			'datePublished'    => get_post_time( 'c', true, $page ),
			'dateModified'     => $modified,
			'author'           => array( '@id' => home_url( '/#organization' ) ),
			'publisher'        => array( '@id' => home_url( '/#organization' ) ),
			'mainEntityOfPage' => array( '@id' => $url . '#webpage' ),
		);
	}
	$faq = islabeya_pe_faq_items( $data );
	if ( $faq && ! in_array( $url . '#faq', $have, true ) && ! in_array( 'FAQPage', $types, true ) ) {
		$qs = array();
		foreach ( $faq as $it ) {
			$qs[] = array(
				'@type'          => 'Question',
				'name'           => wp_strip_all_tags( $it['p'] ),
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => wp_strip_all_tags( islabeya_pe_text( $it['r'] ) ),
				),
			);
		}
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => $url . '#faq',
			'url'        => $url,
			'isPartOf'   => array( '@id' => $url . '#webpage' ),
			'inLanguage' => 'es',
			'mainEntity' => $qs,
		);
	}
	return $graph;
}
add_filter( 'islabeya_seo_graph_pieces', 'islabeya_pe_graph', 20, 2 );

// Con Yoast el grafo lo emite Yoast: se le añaden las mismas piezas (Article, FAQPage, AboutPage).
add_filter(
	'wpseo_schema_graph',
	static function ( $graph ) {
		$p = islabeya_seo_page();
		return $p ? islabeya_pe_graph( $graph, $p ) : $graph;
	},
	20
);

/**
 * Preguntas visibles al público de la página (las mismas que pinta el HTML).
 *
 * @param array $data Contenido.
 * @return array<int,array{p:string,r:string}>
 */
function islabeya_pe_faq_items( array $data ) {
	$out = array();
	foreach ( islabeya_pe_blocks( $data ) as $b ) {
		if ( 'faq' === ( $b['tipo'] ?? '' ) ) {
			foreach ( $b['items'] as $it ) {
				$out[] = $it;
			}
		}
	}
	return $out;
}

/*
 * ---------- Redirección /about/ → Sobre nosotros (solo con la nueva página publicada) ----------
 */

/** 301 de /about/ a /sobre-nosotros/ cuando esta está publicada. */
function islabeya_pe_redirect_about() {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home && 0 === strpos( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) + 1 );
	}
	if ( 'about' !== $path ) {
		return;
	}
	$target = islabeya_pe_published( 'sobre-nosotros' );
	if ( $target ) {
		wp_safe_redirect( get_permalink( $target ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'islabeya_pe_redirect_about', 1 );
