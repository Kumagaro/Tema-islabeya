<?php
/**
 * Imagen de las páginas especiales: fotos de Cuba y de los países de origen incluidas en el tema (nunca de productos)
 * y el mapa esquemático de Cuba por provincias.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/pages-especiales-fotos.php';

/**
 * Tema visual de una página: define el destino del cierre.
 *
 * @param array|null $data Contenido de la página.
 * @return string entrega|comprar|solar|motos|aduana|ayuda
 */
function islabeya_pe_tema( $data ) {
	$slug = (string) ( $data['slug'] ?? '' );
	$map  = array(
		'entrega-por-provincias'          => 'entrega',
		'guia-solar'                      => 'solar',
		'motos-electricas-para-cuba'      => 'motos',
		'que-puedes-enviar-a-cuba-aduana' => 'aduana',
	);
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}
	return 'comprar-desde' === ( $data['tipo'] ?? '' ) ? 'comprar' : 'ayuda';
}

/**
 * Fotos de cada página (claves de islabeya_pe_catalogo()): las 3 primeras van en la cabecera, la 4.ª en el cierre y el
 * resto intercaladas en el texto. `ayuda` es el juego por defecto.
 *
 * @return array<string, string[]>
 */
function islabeya_pe_juegos() {
	return array(
		'comprar-para-cuba-desde-espana'         => array( 'madrid', 'malecon-auto', 'auto-amarillo', 'vinales' ),
		'comprar-para-cuba-desde-estados-unidos' => array( 'miami', 'malecon', 'capitolio-autos', 'palmas' ),
		'comprar-para-cuba-desde-latinoamerica'  => array( 'panama', 'letrero-cuba', 'auto-verde', 'cuba-cielo' ),
		'entrega-por-provincias'                 => array( 'vinales', 'calle-habana', 'malecon-calle', 'bohio' ),
		'guia-solar'                             => array( 'casa-solar', 'instalador', 'paneles', 'valle' ),
		'motos-electricas-para-cuba'             => array( 'moto-capitolio', 'motos-mural', 'motos-calle', 'barrio-chino' ),
		'que-puedes-enviar-a-cuba-aduana'        => array( 'carguero', 'muelle', 'puerto-autos', 'oleaje' ),
		'preguntas-frecuentes'                   => array( 'camioneta', 'barrio-chino', 'palmas', 'malecon-auto' ),
		'sobre-nosotros'                         => array( 'cuba-cielo', 'capitolio', 'bohio', 'calle-habana', 'taxi', 'valle', 'camioneta' ),
		'ayuda'                                  => array( 'valle', 'taxi', 'oleaje', 'capitolio' ),
	);
}

/**
 * Fotos de una página.
 *
 * @param string $clave  Slug de la página (o `ayuda`).
 * @param int    $n      Cuántas.
 * @param int    $offset Desde cuál del juego.
 * @return array[] { id: clave del catálogo, alt }
 */
function islabeya_pe_fotos( $clave, $n, $offset = 0 ) {
	$juegos = islabeya_pe_juegos();
	$cat    = islabeya_pe_catalogo();
	$out    = array();
	foreach ( array_slice( $juegos[ $clave ] ?? $juegos['ayuda'], $offset, $n ) as $id ) {
		$out[] = array(
			'id'  => $id,
			'alt' => $cat[ $id ][0],
		);
	}
	return $out;
}

/**
 * <img> de una foto del catálogo con srcset, dimensiones y alt. Solo la de cabecera va con carga prioritaria.
 * Apunta la foto para los créditos del pie.
 *
 * @param array  $f     Foto de islabeya_pe_fotos().
 * @param string $sizes Atributo sizes.
 * @param bool   $first Imagen de cabecera (LCP).
 * @return string
 */
function islabeya_pe_img( array $f, $sizes, $first = false ) {
	islabeya_pe_usadas( $f['id'] );
	$base = get_template_directory_uri() . '/assets/img/guias/' . $f['id'];
	return sprintf(
		'<img class="islabeya-pe__img" src="%1$s" srcset="%2$s" sizes="%3$s" width="960" height="%4$d" alt="%5$s" decoding="async" %6$s>',
		esc_url( $base . '-960.webp' ),
		esc_attr( esc_url( $base . '-480.webp' ) . ' 480w, ' . esc_url( $base . '-960.webp' ) . ' 960w' ),
		esc_attr( $sizes ),
		(int) islabeya_pe_catalogo()[ $f['id'] ][4],
		esc_attr( $f['alt'] ),
		$first ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"'
	);
}

/**
 * Fotos pintadas en la petición.
 *
 * @param string $id Clave a apuntar; vacía, solo consulta.
 * @return string[]
 */
function islabeya_pe_usadas( $id = '' ) {
	static $ids = array();
	if ( $id ) {
		$ids[ $id ] = $id;
	}
	return array_values( $ids );
}

/**
 * Atribución de las fotos pintadas (la exigen las licencias CC BY y CC BY-SA). Llamar después de pintarlas.
 *
 * @return string HTML.
 */
function islabeya_pe_creditos() {
	$cat   = islabeya_pe_catalogo();
	$items = array();
	foreach ( islabeya_pe_usadas() as $id ) {
		list( $alt, $autor, $licencia, $url ) = $cat[ $id ];
		$items[] = sprintf( '<li><a href="%1$s" rel="noopener nofollow" target="_blank">%2$s</a>: %3$s, %4$s</li>', esc_url( $url ), esc_html( $alt ), esc_html( $autor ), esc_html( $licencia ) );
	}
	if ( ! $items ) {
		return '';
	}
	return '<details class="islabeya-pe__creditos"><summary class="islabeya-pe__creditos-t">' . esc_html__( 'Créditos de las fotografías (Wikimedia Commons, recortadas)', 'temaislabeya' ) . '</summary><ul>' . implode( '', $items ) . '</ul></details>';
}

/**
 * Coordenadas (lon, lat) de las capitales de provincia, y contorno esquemático de la isla principal.
 *
 * @return array{prov: array, costa: array, label: array}
 */
function islabeya_pe_mapa_datos() {
	return array(
		'prov'  => array(
			'pinar-del-rio'    => array( -83.70, 22.42 ),
			'artemisa'         => array( -82.76, 22.81 ),
			'la-habana'        => array( -82.37, 23.13 ),
			'mayabeque'        => array( -82.15, 22.96 ),
			'matanzas'         => array( -81.58, 23.05 ),
			'villa-clara'      => array( -79.97, 22.41 ),
			'cienfuegos'       => array( -80.45, 22.15 ),
			'sancti-spiritus'  => array( -79.44, 21.93 ),
			'ciego-de-avila'   => array( -78.76, 21.85 ),
			'camaguey'         => array( -77.92, 21.38 ),
			'las-tunas'        => array( -76.95, 20.96 ),
			'holguin'          => array( -76.26, 20.89 ),
			'granma'           => array( -76.65, 20.38 ),
			'santiago-de-cuba' => array( -75.83, 20.02 ),
			'guantanamo'       => array( -75.21, 20.14 ),
		),
		// Posición de la etiqueta: dx, dy, ancla (s=start, m=middle, e=end).
		'label' => array(
			'pinar-del-rio'    => array( 0, 17, 'm' ),
			'artemisa'         => array( -9, 4, 'e' ),
			'la-habana'        => array( -8, -6, 'e' ),
			'mayabeque'        => array( 6, 18, 's' ),
			'matanzas'         => array( 5, -11, 'm' ),
			'villa-clara'      => array( 0, -11, 'm' ),
			'cienfuegos'       => array( -8, 15, 'e' ),
			'sancti-spiritus'  => array( 0, 17, 'm' ),
			'ciego-de-avila'   => array( 5, -11, 's' ),
			'camaguey'         => array( -9, 4, 'e' ),
			'las-tunas'        => array( 0, 19, 'm' ),
			'holguin'          => array( 6, -9, 's' ),
			'granma'           => array( -8, 15, 'e' ),
			'santiago-de-cuba' => array( 0, 18, 'm' ),
			'guantanamo'       => array( 8, -8, 's' ),
		),
		'costa' => array(
			array( -84.95, 21.90 ),
			array( -84.40, 22.20 ),
			array( -83.70, 22.75 ),
			array( -83.00, 22.98 ),
			array( -82.40, 23.12 ),
			array( -81.60, 23.12 ),
			array( -80.80, 23.10 ),
			array( -80.10, 22.95 ),
			array( -79.40, 22.70 ),
			array( -78.60, 22.45 ),
			array( -78.00, 22.10 ),
			array( -77.30, 21.60 ),
			array( -76.50, 21.20 ),
			array( -75.70, 21.00 ),
			array( -74.90, 20.70 ),
			array( -74.40, 20.35 ),
			array( -74.15, 20.20 ),
			array( -74.60, 20.00 ),
			array( -75.30, 19.90 ),
			array( -76.00, 19.95 ),
			array( -76.80, 19.97 ),
			array( -77.40, 19.88 ),
			array( -77.25, 20.30 ),
			array( -77.70, 20.60 ),
			array( -78.00, 20.75 ),
			array( -78.60, 21.45 ),
			array( -79.30, 21.60 ),
			array( -79.90, 21.78 ),
			array( -80.50, 22.05 ),
			array( -81.10, 22.05 ),
			array( -81.80, 22.40 ),
			array( -82.40, 22.60 ),
			array( -83.20, 22.30 ),
			array( -84.20, 21.88 ),
		),
	);
}

/**
 * Mapa esquemático de Cuba con un punto por provincia (las que existen en la taxonomía del tema). Decorativo: la lista
 * de provincias de la guía es el equivalente accesible. La provincia elegida se resalta.
 *
 * @param string $sel Slug de la provincia elegida.
 * @return string SVG.
 */
function islabeya_pe_mapa( $sel = '' ) {
	$d    = islabeya_pe_mapa_datos();
	$k    = 56;
	$cos  = cos( deg2rad( 22 ) );
	$proj = static function ( $p ) use ( $k, $cos ) {
		return array( round( ( $p[0] + 85.2 ) * $cos * $k + 20, 1 ), round( ( 23.5 - $p[1] ) * $k + 22, 1 ) );
	};
	$pts  = array_map( $proj, $d['costa'] );
	$n    = count( $pts );
	$mid  = static function ( $a, $b ) {
		return round( ( $a[0] + $b[0] ) / 2, 1 ) . ' ' . round( ( $a[1] + $b[1] ) / 2, 1 );
	};
	$path = 'M' . $mid( $pts[ $n - 1 ], $pts[0] );
	for ( $i = 0; $i < $n; $i++ ) {
		$path .= ' Q' . $pts[ $i ][0] . ' ' . $pts[ $i ][1] . ' ' . $mid( $pts[ $i ], $pts[ ( $i + 1 ) % $n ] );
	}
	$names = function_exists( 'islabeya_disp_provincias' ) ? islabeya_disp_provincias() : array();
	$svg   = '<svg class="islabeya-pe__mapsvg" viewBox="0 0 660 246" width="660" height="246" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">';
	$svg  .= '<path class="islabeya-pe__land" d="' . esc_attr( $path ) . ' Z"/>';
	foreach ( $d['prov'] as $slug => $ll ) {
		if ( ! isset( $names[ $slug ] ) ) {
			continue;
		}
		$p    = $proj( $ll );
		$l    = $d['label'][ $slug ];
		$cls  = 'islabeya-pe__dot' . ( $sel === $slug ? ' is-sel' : '' );
		$svg .= '<g class="' . $cls . '"><circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="5"/>';
		$svg .= '<text x="' . ( $p[0] + $l[0] ) . '" y="' . ( $p[1] + $l[1] ) . '" text-anchor="' . ( 'm' === $l[2] ? 'middle' : ( 'e' === $l[2] ? 'end' : 'start' ) ) . '">' . esc_html( $names[ $slug ] ) . '</text></g>';
	}
	return $svg . '</svg>';
}
