<?php
/**
 * Tamaño de imagen de tarjeta "islabeya_card" (480 × 480, sin recortar la proporción) con los márgenes vacíos
 * quitados en el servidor, al generar los tamaños. La REF lo hace en el navegador con un lienzo; aquí se
 * porta el mismo algoritmo (muestra de 200 px de alto, fondo de la esquina, se ignoran las motas sueltas).
 *
 * - La detección usa GD (también hay GD donde no hay Imagick); el recorte y el guardado, wp_get_image_editor().
 * - El original y los demás tamaños no se tocan.
 * - Imágenes existentes: wp media regenerate --image_size=islabeya_card (TE-009).
 *
 * @see RF-212.CA2, DT-17, DV-18, T032
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_CARD_SIZE = 480;

add_action(
	'after_setup_theme',
	function () {
		add_image_size( 'islabeya_card', ISLABEYA_CARD_SIZE, ISLABEYA_CARD_SIZE, false );
	}
);

/**
 * WordPress no genera islabeya_card por su cuenta: lo genera islabeya_card_metadata() ya recortado.
 *
 * @param array $sizes Tamaños que va a generar WordPress.
 * @return array
 */
function islabeya_card_skip_core( $sizes ) {
	unset( $sizes['islabeya_card'] );
	return $sizes;
}
add_filter( 'intermediate_image_sizes_advanced', 'islabeya_card_skip_core' );

/**
 * Todos los tamaños generados, en WebP (el original subido no se toca). Si el servidor no sabe guardar WebP,
 * WordPress conserva el formato original. Imágenes ya subidas: wp media regenerate (TE-009).
 *
 * @param array $formats Formato de salida por formato de entrada.
 * @return array
 */
function islabeya_webp_sizes( $formats ) {
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	return $formats;
}
add_filter( 'image_editor_output_format', 'islabeya_webp_sizes' );

/**
 * Genera islabeya_card recortado y lo añade a los metadatos del adjunto.
 *
 * @param array $metadata      Metadatos.
 * @param int   $attachment_id Adjunto.
 * @return array
 */
function islabeya_card_metadata( $metadata, $attachment_id ) {
	$file = get_attached_file( $attachment_id );
	if ( ! is_array( $metadata ) || ! $file || ! file_exists( $file ) || ! wp_attachment_is_image( $attachment_id ) ) {
		return $metadata;
	}
	$editor = wp_get_image_editor( $file );
	if ( is_wp_error( $editor ) ) {
		return $metadata;
	}
	$size = $editor->get_size();
	$box  = islabeya_trim_box( $file );
	if ( $box ) {
		list( $x, $y, $w, $h ) = $box;
	} else {
		list( $x, $y, $w, $h ) = array( 0, 0, $size['width'], $size['height'] );
	}
	$k     = min( 1, ISLABEYA_CARD_SIZE / max( $w, $h ) );
	$saved = $editor->crop( $x, $y, $w, $h, max( 1, (int) round( $w * $k ) ), max( 1, (int) round( $h * $k ) ) );
	if ( is_wp_error( $saved ) ) {
		return $metadata;
	}
	// WebP aunque el original sea PNG o JPEG: un PNG fotográfico de 480 px pesa ~220 KB y en WebP ~30 KB (V-211).
	$webp  = wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) );
	$saved = $webp
		? $editor->save( $editor->generate_filename( 'islabeya-card', null, 'webp' ), 'image/webp' )
		: $editor->save( $editor->generate_filename( 'islabeya-card' ) );
	if ( is_wp_error( $saved ) ) {
		return $metadata;
	}
	$metadata['sizes']['islabeya_card'] = array(
		'file'      => $saved['file'],
		'width'     => (int) $saved['width'],
		'height'    => (int) $saved['height'],
		'mime-type' => $saved['mime-type'],
		'filesize'  => (int) ( $saved['filesize'] ?? filesize( $saved['path'] ) ),
	);
	return $metadata;
}
add_filter( 'wp_generate_attachment_metadata', 'islabeya_card_metadata', 10, 2 );

/**
 * Caja del producto dentro de la imagen, sin los márgenes vacíos (algoritmo de la REF).
 *
 * @param string $file Ruta de la imagen.
 * @return int[]|null [x, y, ancho, alto] en píxeles del original, o null si no hay márgenes que quitar.
 */
function islabeya_trim_box( $file ) {
	if ( ! function_exists( 'imagecreatefromstring' ) ) {
		return null;
	}
	$src = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions -- formato no admitido por GD: se deja sin recortar.
	if ( ! $src ) {
		return null;
	}
	$nw = imagesx( $src );
	$nh = imagesy( $src );
	$h  = min( 200, $nh );
	$w2 = max( 1, (int) round( $nw * $h / $nh ) );
	$s  = imagecreatetruecolor( $w2, $h );
	imagealphablending( $s, false );
	imagesavealpha( $s, true );
	imagefill( $s, 0, 0, imagecolorallocatealpha( $s, 0, 0, 0, 127 ) );
	imagecopyresampled( $s, $src, 0, 0, 0, 0, $w2, $h, $nw, $nh );
	imagedestroy( $src );

	$px     = function ( $x, $y ) use ( $s ) {
		$c = imagecolorat( $s, $x, $y );
		return array( ( $c >> 16 ) & 255, ( $c >> 8 ) & 255, $c & 255, 255 - (int) round( ( ( $c >> 24 ) & 127 ) * 255 / 127 ) );
	};
	$corner = $px( 0, 0 );
	$opaque = $corner[3] > 200;
	$rows   = array_fill( 0, $h, 0 );
	$cols   = array_fill( 0, $w2, 0 );
	for ( $y = 0; $y < $h; $y++ ) {
		for ( $x = 0; $x < $w2; $x++ ) {
			$p    = $px( $x, $y );
			$same = $opaque && $p[3] > 200 && abs( $p[0] - $corner[0] ) + abs( $p[1] - $corner[1] ) + abs( $p[2] - $corner[2] ) < 30;
			if ( $p[3] >= 24 && ! $same ) {
				++$rows[ $y ];
				++$cols[ $x ];
			}
		}
	}
	imagedestroy( $s );

	list( $top, $bot ) = islabeya_trim_span( $rows, max( 1, $w2 * 0.012 ) );
	list( $lft, $rgt ) = islabeya_trim_span( $cols, max( 1, $h * 0.012 ) );
	$f_t               = $top / $h;
	$f_b               = ( $h - 1 - $bot ) / $h;
	$f_l               = $lft / $w2;
	$f_r               = ( $w2 - 1 - $rgt ) / $w2;
	if ( ( $bot - $top ) < $h * 0.1 || ( $rgt - $lft ) < $w2 * 0.1 || ( $f_b < 0.015 && $f_t < 0.03 && $f_l < 0.03 && $f_r < 0.03 ) ) {
		return null;
	}
	$sx_px = $nw / $w2;
	$sy_px = $nh / $h;
	$pad   = $opaque ? 0 : 0.01;
	$sx    = max( 0, ( $lft - $w2 * $pad ) * $sx_px );
	$sy    = max( 0, ( $top - $h * $pad ) * $sy_px );
	$ex    = min( $nw, ( $rgt + 1 + $w2 * $pad ) * $sx_px );
	$ey    = min( $nh, ( $bot + 1 ) * $sy_px );
	return array( (int) floor( $sx ), (int) floor( $sy ), (int) max( 1, round( $ex - $sx ) ), (int) max( 1, round( $ey - $sy ) ) );
}

/**
 * Primer y último índice con masa relevante; ignora las motas lejanas (como span() de la REF).
 *
 * @param int[] $arr Cuenta de píxeles con contenido por fila o columna.
 * @param float $thr Umbral mínimo.
 * @return int[] [inicio, fin].
 */
function islabeya_trim_span( $arr, $thr ) {
	$runs  = array();
	$start = -1;
	$mass  = 0;
	$n     = count( $arr );
	for ( $j = 0; $j <= $n; $j++ ) {
		$on = $j < $n && $arr[ $j ] > $thr;
		if ( $on ) {
			if ( $start < 0 ) {
				$start = $j;
				$mass  = 0;
			}
			$mass += $arr[ $j ];
		} elseif ( $start >= 0 ) {
			$runs[] = array( $start, $j - 1, $mass );
			$start  = -1;
		}
	}
	if ( ! $runs ) {
		return array( 0, $n - 1 );
	}
	$big  = max( array_column( $runs, 2 ) );
	$keep = array_values( array_filter( $runs, fn( $r ) => $r[2] >= $big * 0.04 ) );
	$near = $n * 0.03;
	foreach ( $runs as $r ) {
		if ( in_array( $r, $keep, true ) ) {
			continue;
		}
		foreach ( $keep as $k ) {
			if ( $r[0] - $k[1] <= $near && $k[0] - $r[1] <= $near ) {
				$keep[] = $r;
				break;
			}
		}
	}
	usort( $keep, fn( $a, $b ) => $a[0] <=> $b[0] );
	return array( $keep[0][0], end( $keep )[1] );
}
