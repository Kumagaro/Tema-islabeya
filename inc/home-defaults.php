<?php
/**
 * Imágenes por defecto de la portada: viven en el tema (assets/img/), así se ven en cualquier entorno sin
 * configurar nada. El Personalizador puede sustituir cada una con un adjunto (islabeya_home_image()).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Mapa clave del Personalizador => [ archivo relativo a assets/img/, ancho, alto ].
 *
 * @return array<string,array{0:string,1:int,2:int}>
 */
function islabeya_home_defaults() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map = array(
		// Carrusel principal (recortes sin fondo).
		'slide_1_img_1'    => array( 'home/torvan-zmax-180.webp', 480, 641 ),
		'slide_1_img_2'    => array( 'home/torvan-tunder-180-fc.webp', 480, 648 ),
		'slide_2_img_1'    => array( 'home/panel-solar.webp', 264, 372 ),
		'slide_2_img_2'    => array( 'home/bateria-lifepo4.webp', 455, 732 ),
		'slide_2_img_3'    => array( 'home/inversor-hibrido.webp', 480, 657 ),
		'slide_3_img_1'    => array( 'home/torvan-zielo.webp', 480, 543 ),
		'slide_3_img_2'    => array( 'home/torvan-72v.webp', 480, 503 ),
		'slide_3_img_3'    => array( 'home/torvan-volt.webp', 480, 475 ),
		// «Disfruta de IslaBeya».
			'banner_1_img' => array( 'home/panel-solar.webp', 264, 372 ),
		'banner_1_img2'    => array( 'home/bateria-lifepo4.webp', 455, 732 ),
		'banner_2_img'     => array( 'home/torvan-raptor-180-fc.webp', 516, 643 ),
		// Tarjetas destacadas.
		'feat_1_img'       => array( 'home/torvan-raptor-180-fc.webp', 516, 643 ),
		'feat_2_img'       => array( 'home/torvan-volt.webp', 480, 475 ),
		// Sección solar.
		'solar_img_1'      => array( 'home/panel-solar.webp', 264, 372 ),
		'solar_img_2'      => array( 'home/inversor-hibrido.webp', 480, 657 ),
		'solar_img_3'      => array( 'home/bateria-lifepo4.webp', 455, 732 ),
		// Marcas (logos SVG: el alto/ancho es el de su viewBox).
		'brand_1_img'      => array( 'home/marca-cemento-chagres.svg', 2332, 639 ),
		'brand_2_img'      => array( 'home/marca-torvan.svg', 1909, 359 ),
		'brand_3_img'      => array( 'home/marca-milexus.svg', 758, 115 ),
		'brand_4_img'      => array( 'home/marca-sako.svg', 1883, 805 ),
		'brand_5_img'      => array( 'home/marca-nuevos-tiempos.webp', 128, 47 ),
	);
	// Campaña Black Friday: 1 combustión, 2 eléctricas, 3 solares; escritorio 1920×600 y móvil 1080×1080.
	foreach ( array(
		1 => 'combustion',
		2 => 'electricas',
		3 => 'solares',
	) as $i => $name ) {
		$map[ "camp_{$i}_img_d" ] = array( "banners/black-friday-{$name}-escritorio.webp", 1920, 600 );
		$map[ "camp_{$i}_img_m" ] = array( "banners/black-friday-{$name}-movil.webp", 1080, 1080 );
	}
	return $map;
}

/**
 * Datos de la imagen de un ajuste: la del Personalizador si es un adjunto válido; si no, la del tema.
 *
 * @param string $key Clave sin el prefijo islabeya_home_.
 * @return array{url:string,width:int,height:int}|null Null si no hay ni adjunto ni imagen del tema.
 */
function islabeya_home_image_data( $key ) {
	$id = (int) islabeya_home( $key );
	if ( $id && wp_attachment_is_image( $id ) ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		if ( $src ) {
			return array(
				'url'    => $src[0],
				'width'  => (int) $src[1],
				'height' => (int) $src[2],
			);
		}
	}
	$def = islabeya_home_defaults()[ $key ] ?? null;
	return $def ? array(
		'url'    => get_template_directory_uri() . '/assets/img/' . $def[0],
		'width'  => $def[1],
		'height' => $def[2],
	) : null;
}

/**
 * `<img>` de un ajuste de imagen de la portada: el adjunto (con srcset) o, si no hay, el del tema.
 *
 * @param string               $key  Clave sin el prefijo islabeya_home_.
 * @param array<string,string> $attr Atributos (class, alt, loading, fetchpriority...).
 * @param string               $size Tamaño del adjunto.
 * @return string HTML ya escapado; vacío si no hay imagen.
 */
function islabeya_home_image( $key, $attr = array(), $size = 'medium_large' ) {
	$id = (int) islabeya_home( $key );
	if ( $id && wp_attachment_is_image( $id ) ) {
		return wp_get_attachment_image( $id, $size, false, $attr );
	}
	$data = islabeya_home_image_data( $key );
	if ( ! $data ) {
		return '';
	}
	$attr = array_merge(
		array(
			'src'      => $data['url'],
			'width'    => $data['width'],
			'height'   => $data['height'],
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
		),
		$attr
	);
	$html = '';
	foreach ( $attr as $name => $value ) {
		$html .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
	}
	return '<img' . $html . '>';
}
