<?php
/**
 * Personalizador, portada: carrusel principal, beneficios, carruseles de ofertas, bloques intercalados y marcas.
 * Huecos fijos en lugar de repetidores (DT-07, Art. IX): 3 diapositivas, 5 beneficios, 2 banners, 2 tarjetas
 * destacadas, la sección solar, 5 carruseles y 12 marcas. Todo con sanitize_callback y vista previa por recarga.
 *
 * Los valores por defecto son los textos de la REF (con el sustituto de DV-06 en el primer beneficio).
 * Las categorías por defecto se buscan por los slugs sugeridos en RF-206.CA2 (de "a/b" cuenta el último tramo).
 * Las imágenes no llevan valor por defecto aquí: las del tema están en inc/home-defaults.php.
 * La lectura es islabeya_home( 'clave' ), que ya devuelve el valor por defecto.
 *
 * @see RF-204, RF-205, RF-207, RF-209, DT-07, DV-06, T033
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_HOME_SLIDES   = 3;
const ISLABEYA_HOME_BENEFITS = 5;
const ISLABEYA_HOME_BANNERS  = 2;
const ISLABEYA_HOME_FEATURED = 2;
const ISLABEYA_HOME_RAILS    = 5;
const ISLABEYA_HOME_BRANDS   = 12;

/**
 * Iconos permitidos para los beneficios (sprite del tema): los 5 de la REF y algunos más del mismo juego.
 *
 * @return array<string,string>
 */
function islabeya_home_benefit_icons() {
	return array(
		'truck-fast'        => __( 'Camión', 'temaislabeya' ),
		'headset'           => __( 'Auriculares', 'temaislabeya' ),
		'shield-halved'     => __( 'Escudo', 'temaislabeya' ),
		'table-cells-large' => __( 'Cuadrícula', 'temaislabeya' ),
		'store'             => __( 'Tienda', 'temaislabeya' ),
		'credit-card'       => __( 'Tarjeta', 'temaislabeya' ),
		'tags'              => __( 'Etiquetas', 'temaislabeya' ),
		'house'             => __( 'Casa', 'temaislabeya' ),
		'box'               => __( 'Caja', 'temaislabeya' ),
		'location-dot'      => __( 'Ubicación', 'temaislabeya' ),
	);
}

/**
 * Definición de todos los ajustes de la portada, por sección.
 * Cada campo: [ etiqueta, tipo, valor por defecto, límite o lista de opciones ].
 * Tipos: text, textarea, bool, cat (categoría de producto), product, products (hasta 3 IDs), image, url, choice.
 *
 * @return array<string,array{title:string,fields:array<string,array>}>
 */
function islabeya_home_blocks() {
	static $blocks = null;
	if ( null !== $blocks ) {
		return $blocks;
	}
	$bg_slide  = array(
		'dark'     => __( 'Oscuro', 'temaislabeya' ),
		'light'    => __( 'Claro', 'temaislabeya' ),
		'graphite' => __( 'Grafito', 'temaislabeya' ),
	);
	$bg_banner = array(
		'green' => __( 'Verde', 'temaislabeya' ),
		'black' => __( 'Negro', 'temaislabeya' ),
	);
	$bg_feat   = array(
		'dark'  => __( 'Oscuro', 'temaislabeya' ),
		'light' => __( 'Claro', 'temaislabeya' ),
	);

	// ---------- Carrusel principal (RF-204) ----------
	$slides = array(
		1 => array( 'Motos exclusivas Torvan', "Muévete con\nestilo", 'Ver motos', 'cat:motos|transporte', 'dark', true, 'moto-torvan-z-max-180cc,moto-torvan-tunder-180cc-fibra-de-carbono|moto-torvan-tunder-180cc' ),
		2 => array( 'Energía solar para tu hogar', "Autonomía\neléctrica", 'Ver kits solares', 'cat:kits-solares|solares', 'light', false, 'panel-solar-monocristalino,bateria-lifepo4-sako-5-kwh,inversor-hibrido-de-red-sako-3-6-kw' ),
		3 => array( 'Motos eléctricas', "Cero gasolina,\ncero ruido", 'Ver eléctricas', 'cat:motos|transporte', 'graphite', true, 'moto-electrica-torvan-zielo,moto-electrica-torvan-72v,moto-electrica-torvan-volt' ),
	);
	$fields = array();
	foreach ( $slides as $i => $d ) {
		/* translators: %d: número de diapositiva. */
		$n                               = sprintf( __( 'Diapositiva %d', 'temaislabeya' ), $i );
		$fields[ "slide_{$i}_kicker" ]   = array( $n . ': ' . __( 'antetítulo', 'temaislabeya' ), 'text', $d[0], 60 );
		$fields[ "slide_{$i}_title" ]    = array( $n . ': ' . __( 'título (un salto de línea como máximo)', 'temaislabeya' ), 'textarea', $d[1], 60 );
		$fields[ "slide_{$i}_button" ]   = array( $n . ': ' . __( 'texto del botón', 'temaislabeya' ), 'text', $d[2], 30 );
		$fields[ "slide_{$i}_cat" ]      = array( $n . ': ' . __( 'categoría (destino y "Hasta X% OFF")', 'temaislabeya' ), 'cat', $d[3], null );
		$fields[ "slide_{$i}_bg" ]       = array( $n . ': ' . __( 'fondo', 'temaislabeya' ), 'choice', $d[4], $bg_slide );
		$fields[ "slide_{$i}_products" ] = array( $n . ': ' . __( 'productos de la imagen (hasta 3 IDs, separados por comas; vacío = los de siempre)', 'temaislabeya' ), 'products', $d[6], 3 );
		for ( $k = 1; $k <= 3; $k++ ) {
			/* translators: %d: posición de la imagen. */
			$fields[ "slide_{$i}_img_{$k}" ] = array( $n . ': ' . sprintf( __( 'imagen %1$d recortada, sin fondo (opcional; si no, la del tema)', 'temaislabeya' ), $k ), 'image', 0, null );
		}
		$fields[ "slide_{$i}_free" ]      = array( $n . ': ' . __( 'mostrar "Envío gratis"', 'temaislabeya' ), 'bool', $d[5], null );
		$fields[ "slide_{$i}_label" ]     = array( $n . ': ' . __( 'etiqueta de texto en lugar de precios (opcional)', 'temaislabeya' ), 'text', 2 === $i ? 'Batería · Panel · Inversor' : '', 40 );
		$fields[ "slide_{$i}_label_sub" ] = array( $n . ': ' . __( 'segunda línea de la etiqueta', 'temaislabeya' ), 'text', 2 === $i ? 'Kit completo' : '', 30 );
	}
	$blocks['islabeya_home_hero'] = array(
		'title'  => __( 'Portada: carrusel principal', 'temaislabeya' ),
		'fields' => $fields,
	);

	// ---------- Campaña (sustituye al carrusel principal hasta su fecha de fin) ----------
	$camp   = array(
		1 => array( 'cat:motos/combustion', 'Black Friday. Motos de combustión Torvan: 15 % de descuento hasta el 3 de diciembre' ),
		2 => array( 'cat:motos/electricas', 'Black Friday. Motos eléctricas Torvan: 10 % de descuento hasta el 3 de diciembre' ),
		3 => array( 'cat:kits-solares', 'Black Friday. Kits solares: 5 % de descuento hasta el 3 de diciembre' ),
	);
	$fields = array(
		'campaign_on'  => array( __( 'Mostrar la campaña en lugar del carrusel principal', 'temaislabeya' ), 'bool', true, null ),
		'campaign_end' => array( __( 'Fin de la campaña (AAAA-MM-DD HH:MM:SS, hora de Cuba; vacío = desactivada)', 'temaislabeya' ), 'text', '2026-12-03 23:59:59', 19 ),
	);
	foreach ( $camp as $i => $d ) {
		/* translators: %d: número de banner de campaña. */
		$n                           = sprintf( __( 'Banner de campaña %d', 'temaislabeya' ), $i );
		$fields[ "camp_{$i}_img_d" ] = array( $n . ': ' . __( 'imagen de escritorio 1920×600 (opcional; si no, la del tema)', 'temaislabeya' ), 'image', 0, null );
		$fields[ "camp_{$i}_img_m" ] = array( $n . ': ' . __( 'imagen móvil 1080×1080 (opcional; si no, la del tema)', 'temaislabeya' ), 'image', 0, null );
		$fields[ "camp_{$i}_cat" ]   = array( $n . ': ' . __( 'categoría de destino', 'temaislabeya' ), 'cat', $d[0], null );
		$fields[ "camp_{$i}_alt" ]   = array( $n . ': ' . __( 'texto alternativo', 'temaislabeya' ), 'text', $d[1], 160 );
	}
	$blocks['islabeya_home_campaign'] = array(
		'title'  => __( 'Portada: campaña', 'temaislabeya' ),
		'fields' => $fields,
	);

	// ---------- Beneficios (RF-205; DV-06 en el primero) ----------
	$benefits = array(
		1 => array( 'truck-fast', 'Entrega a domicilio', 'Recibe tu compra en la puerta de casa' ),
		2 => array( 'headset', 'Servicio al cliente', 'Listos para ayudarte siempre' ),
		3 => array( 'shield-halved', 'Pagos seguros', 'Compra con total confianza' ),
		4 => array( 'table-cells-large', 'Variedad de productos', 'Todo lo que necesitas' ),
		5 => array( 'store', 'Vende tus productos', 'Publica en nuestra plataforma' ),
	);
	$fields   = array();
	foreach ( $benefits as $i => $d ) {
		/* translators: %d: número de beneficio. */
		$n                              = sprintf( __( 'Beneficio %d', 'temaislabeya' ), $i );
		$fields[ "benefit_{$i}_icon" ]  = array( $n . ': ' . __( 'icono', 'temaislabeya' ), 'choice', $d[0], islabeya_home_benefit_icons() );
		$fields[ "benefit_{$i}_title" ] = array( $n . ': ' . __( 'título', 'temaislabeya' ), 'text', $d[1], 40 );
		$fields[ "benefit_{$i}_text" ]  = array( $n . ': ' . __( 'texto', 'temaislabeya' ), 'text', $d[2], 60 );
	}
	$blocks['islabeya_home_benefits'] = array(
		'title'  => __( 'Portada: beneficios', 'temaislabeya' ),
		'fields' => $fields,
	);

	// ---------- Carruseles de ofertas (RF-207) ----------
	$rails  = array(
		1 => 'motos',
		2 => 'electrodomesticos',
		3 => 'despensa',
		4 => 'combo',
		5 => 'kits-solares',
	);
	$fields = array();
	foreach ( $rails as $i => $slug ) {
		/* translators: %d: número de carrusel. */
		$n                           = sprintf( __( 'Carrusel %d', 'temaislabeya' ), $i );
		$fields[ "rail_{$i}_cat" ]   = array( $n . ': ' . __( 'categoría', 'temaislabeya' ), 'cat', 'cat:' . $slug, null );
		$fields[ "rail_{$i}_title" ] = array( $n . ': ' . __( 'título tras "Ofertas en" (vacío = nombre de la categoría)', 'temaislabeya' ), 'text', '', 40 );
	}
	$blocks['islabeya_home_rails'] = array(
		'title'  => __( 'Portada: carruseles de ofertas', 'temaislabeya' ),
		'fields' => $fields,
	);

	// ---------- Bloques intercalados: banners, tarjetas destacadas y sección solar (RF-207) ----------
	$banners = array(
		1 => array( 'Energía solar', 'Hasta 25% de descuento', 'Autonomía para tu hogar', 'Kits solares potentes para no preocuparte por la energía.', 'cat:kits-solares|solares', 'green' ),
		2 => array( 'Motos Torvan', 'Estilo y potencia', 'Elegancia y exclusividad', 'Torvan lo tiene todo: estilo, calidad y durabilidad.', 'cat:motos|transporte', 'black' ),
	);
	$fields  = array();
	foreach ( $banners as $i => $d ) {
		/* translators: %d: número de banner. */
		$n                              = sprintf( __( 'Banner %d', 'temaislabeya' ), $i );
		$fields[ "banner_{$i}_kicker" ] = array( $n . ': ' . __( 'antetítulo', 'temaislabeya' ), 'text', $d[0], 30 );
		$fields[ "banner_{$i}_head" ]   = array( $n . ': ' . __( 'titular de la imagen', 'temaislabeya' ), 'text', $d[1], 40 );
		$fields[ "banner_{$i}_title" ]  = array( $n . ': ' . __( 'título', 'temaislabeya' ), 'text', $d[2], 40 );
		$fields[ "banner_{$i}_text" ]   = array( $n . ': ' . __( 'texto', 'temaislabeya' ), 'text', $d[3], 90 );
		$fields[ "banner_{$i}_cat" ]    = array( $n . ': ' . __( 'categoría de destino', 'temaislabeya' ), 'cat', $d[4], null );
		$fields[ "banner_{$i}_bg" ]     = array( $n . ': ' . __( 'fondo', 'temaislabeya' ), 'choice', $d[5], $bg_banner );
		$fields[ "banner_{$i}_img" ]    = array( $n . ': ' . __( 'imagen', 'temaislabeya' ), 'image', 0, null );
		$fields[ "banner_{$i}_img2" ]   = array( $n . ': ' . __( 'segunda imagen (opcional)', 'temaislabeya' ), 'image', 0, null );
	}
	$featured = array(
		1 => array( 'Torvan RAPTOR', 'Fibra de carbono · 180cc', 'Moto exclusiva disponible en nuestra tienda', 'dark', 'moto-torvan-raptor-180cc-fibra-de-carbono|moto-torvan-raptor-180cc|moto-torvan-raptor-180cc-2' ),
		2 => array( 'Torvan VOLT', 'Eléctrica · Cero gasolina', 'Ligera, silenciosa y lista para la ciudad', 'light', 'moto-electrica-torvan-volt' ),
	);
	foreach ( $featured as $i => $d ) {
		/* translators: %d: número de tarjeta destacada. */
		$n                             = sprintf( __( 'Tarjeta destacada %d', 'temaislabeya' ), $i );
		$fields[ "feat_{$i}_product" ] = array( $n . ': ' . __( 'ID del producto (precio y destino; vacío = el de siempre)', 'temaislabeya' ), 'product', $d[4], null );
		$fields[ "feat_{$i}_title" ]   = array( $n . ': ' . __( 'título', 'temaislabeya' ), 'text', $d[0], 40 );
		$fields[ "feat_{$i}_kicker" ]  = array( $n . ': ' . __( 'antetítulo', 'temaislabeya' ), 'text', $d[1], 40 );
		$fields[ "feat_{$i}_text" ]    = array( $n . ': ' . __( 'texto', 'temaislabeya' ), 'text', $d[2], 80 );
		$fields[ "feat_{$i}_style" ]   = array( $n . ': ' . __( 'estilo', 'temaislabeya' ), 'choice', $d[3], $bg_feat );
	}
	$fields['solar_tag']             = array( __( 'Sección solar: etiqueta', 'temaislabeya' ), 'text', 'Energía solar', 30 );
	$fields['solar_title']           = array( __( 'Sección solar: título', 'temaislabeya' ), 'text', 'Autonomía', 30 );
	$fields['solar_title_strong']    = array( __( 'Sección solar: final del título en negrita', 'temaislabeya' ), 'text', 'eléctrica', 30 );
	$fields['solar_text']            = array( __( 'Sección solar: texto', 'temaislabeya' ), 'textarea', 'Importamos y vendemos equipos solares para tu hogar. Disfruta de libertad energética, incluso cuando se va la corriente.', 200 );
	$fields['solar_button']          = array( __( 'Sección solar: texto del botón', 'temaislabeya' ), 'text', 'Ver kits solares', 30 );
	$fields['solar_cat']             = array( __( 'Sección solar: categoría (destino y "−X%")', 'temaislabeya' ), 'cat', 'cat:kits-solares|solares', null );
	$fields['solar_img_1']           = array( __( 'Sección solar: imagen del panel', 'temaislabeya' ), 'image', 0, null );
	$fields['solar_img_2']           = array( __( 'Sección solar: imagen del inversor', 'temaislabeya' ), 'image', 0, null );
	$fields['solar_img_3']           = array( __( 'Sección solar: imagen de la batería', 'temaislabeya' ), 'image', 0, null );
	$blocks['islabeya_home_inserts'] = array(
		'title'  => __( 'Portada: banners, destacados y sección solar', 'temaislabeya' ),
		'fields' => $fields,
	);

	// ---------- Marcas (RF-209) ----------
	$fields = array();
	for ( $i = 1; $i <= ISLABEYA_HOME_BRANDS; $i++ ) {
		/* translators: %d: número de marca. */
		$n                           = sprintf( __( 'Marca %d', 'temaislabeya' ), $i );
		$fields[ "brand_{$i}_img" ]  = array( $n . ': ' . __( 'logo', 'temaislabeya' ), 'image', 0, null );
		$fields[ "brand_{$i}_name" ] = array(
			$n . ': ' . __( 'nombre (texto alternativo)', 'temaislabeya' ),
			'text',
			array(
				1 => 'Cemento Chagres',
				2 => 'Torvan',
				3 => 'Milexus',
				4 => 'Sako',
				5 => 'Nuevos Tiempos',
			)[ $i ] ?? '',
			40,
		);
		$fields[ "brand_{$i}_link" ] = array( $n . ': ' . __( 'enlace (opcional)', 'temaislabeya' ), 'url', '', null );
	}
	$blocks['islabeya_home_brands'] = array(
		'title'  => __( 'Portada: marcas', 'temaislabeya' ),
		'fields' => $fields,
	);

	return $blocks;
}

/**
 * Definición de un campo por su clave (sin el prefijo islabeya_home_).
 *
 * @param string $key Clave.
 * @return array|null
 */
function islabeya_home_field( $key ) {
	foreach ( islabeya_home_blocks() as $block ) {
		if ( isset( $block['fields'][ $key ] ) ) {
			return $block['fields'][ $key ];
		}
	}
	return null;
}

/**
 * Valor de un ajuste de la portada, con su valor por defecto (las categorías "cat:slug" se resuelven a su ID).
 *
 * @param string $key Clave sin el prefijo islabeya_home_.
 * @return mixed
 */
function islabeya_home( $key ) {
	$value = get_theme_mod( 'islabeya_home_' . $key, islabeya_home_default( $key ) );
	// Un ID de categoría guardado que ya no existe (otro sitio o categoría borrada) cae al valor por defecto, por slug.
	if ( $value && str_ends_with( $key, '_cat' ) && ! term_exists( (int) $value, 'product_cat' ) ) {
		return islabeya_home_default( $key );
	}
	return $value;
}

/**
 * ID de la primera categoría que exista de una lista de slugs "a|b" (un slug "padre/hijo" usa el último tramo).
 *
 * @param string $spec Candidatos.
 * @return int 0 si ninguna existe.
 */
function islabeya_home_term_id( $spec ) {
	foreach ( explode( '|', $spec ) as $slug ) {
		$term = get_term_by( 'slug', basename( $slug ), 'product_cat' );
		if ( $term ) {
			return (int) $term->term_id;
		}
	}
	return 0;
}

/**
 * Valor por defecto de un ajuste de la portada: sin IDs; las categorías "cat:slug|otro" se resuelven por slug (o 0)
 * y los productos (tipos product y products) por slug en islabeya_home_product(s), así que aquí son 0 y vacío.
 *
 * @param string $key Clave sin el prefijo islabeya_home_.
 * @return mixed
 */
function islabeya_home_default( $key ) {
	$field = islabeya_home_field( $key );
	if ( $field && 'product' === $field[1] ) {
		return 0;
	}
	if ( $field && 'products' === $field[1] ) {
		return '';
	}
	$default = $field ? $field[2] : '';
	return is_string( $default ) && 0 === strpos( $default, 'cat:' ) ? islabeya_home_term_id( substr( $default, 4 ) ) : $default;
}

/**
 * Producto publicado de un ajuste de la portada: el ID guardado si es válido; si no, el primer slug por defecto que exista.
 *
 * @param string $key Clave sin el prefijo islabeya_home_ (tipo product).
 * @return WC_Product|null
 */
function islabeya_home_product( $key ) {
	$list = islabeya_home_slug_products( (int) islabeya_home( $key ), islabeya_home_field( $key )[2] );
	return $list ? $list[0] : null;
}

/**
 * Productos publicados de un ajuste de la portada (tipo products, "1,2,3"): los IDs guardados que sean válidos o, si
 * no hay ninguno, los slugs por defecto ("a,b|c": coma separa productos, | candidatos de un mismo producto).
 *
 * @param string $key Clave sin el prefijo islabeya_home_.
 * @return WC_Product[]
 */
function islabeya_home_products( $key ) {
	return islabeya_home_slug_products( (string) islabeya_home( $key ), islabeya_home_field( $key )[2] );
}

/**
 * Productos de una lista de IDs (publicados) o, si no queda ninguno, de la lista de slugs por defecto.
 *
 * @param int|string $ids  IDs ("1,2" o uno).
 * @param string     $spec Slugs por defecto.
 * @return WC_Product[]
 */
function islabeya_home_slug_products( $ids, $spec ) {
	$out = array();
	foreach ( array_filter( array_map( 'absint', explode( ',', (string) $ids ) ) ) as $id ) {
		$product = wc_get_product( $id );
		if ( $product && 'publish' === $product->get_status() ) {
			$out[] = $product;
		}
	}
	if ( ! $out ) {
		foreach ( explode( ',', $spec ) as $candidates ) {
			foreach ( explode( '|', $candidates ) as $slug ) {
				$post    = '' === $slug ? null : get_page_by_path( $slug, OBJECT, 'product' );
				$product = $post && 'publish' === $post->post_status ? wc_get_product( $post ) : null;
				if ( $product ) {
					$out[] = $product;
					break;
				}
			}
		}
	}
	return $out;
}
/**
 * Función de saneado de un campo según su tipo (los valores no válidos se guardan vacíos o como 0).
 *
 * @param array $field Definición.
 * @return callable
 */
function islabeya_home_sanitizer( $field ) {
	list( , $type, , $extra ) = $field;
	switch ( $type ) {
		case 'text':
			return fn( $v ) => mb_substr( sanitize_text_field( (string) $v ), 0, $extra );
		case 'textarea':
			// Un salto de línea como máximo (el título de la diapositiva va en dos líneas, como la REF).
			return fn( $v ) => mb_substr( implode( "\n", array_slice( preg_split( '/\R/', sanitize_textarea_field( (string) $v ) ), 0, 2 ) ), 0, $extra );
		case 'bool':
			return 'wp_validate_boolean';
		case 'cat':
			return function ( $v ) {
				$term = get_term( absint( $v ), 'product_cat' );
				return $term instanceof WP_Term ? (int) $term->term_id : 0;
			};
		case 'product':
			return 'islabeya_sanitize_day_deal';
		case 'products':
			return function ( $v ) use ( $extra ) {
				$ids = array_filter( array_map( 'islabeya_sanitize_day_deal', preg_split( '/[\s,]+/', (string) $v ) ) );
				return implode( ',', array_slice( array_values( array_unique( $ids ) ), 0, $extra ) );
			};
		case 'image':
			return fn( $v ) => wp_attachment_is_image( absint( $v ) ) ? absint( $v ) : 0;
		case 'url':
			return 'esc_url_raw';
		case 'choice':
			return fn( $v ) => array_key_exists( (string) $v, $extra ) ? (string) $v : (string) array_key_first( $extra );
	}
	return 'sanitize_text_field';
}

/**
 * Registra las secciones y los controles de la portada.
 *
 * @param WP_Customize_Manager $wp_customize Personalizador.
 */
function islabeya_customize_home_blocks( $wp_customize ) {
	$cats = array( 0 => __( '— Ninguna —', 'temaislabeya' ) );
	foreach ( get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	) as $term ) {
		if ( $term instanceof WP_Term ) {
			$cats[ $term->term_id ] = $term->name;
		}
	}
	$priority = 31;
	foreach ( islabeya_home_blocks() as $section => $block ) {
		$wp_customize->add_section(
			$section,
			array(
				'title'    => $block['title'],
				'panel'    => 'islabeya',
				'priority' => $priority++,
			)
		);
		foreach ( $block['fields'] as $key => $field ) {
			$id = 'islabeya_home_' . $key;
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => islabeya_home_default( $key ),
					'type'              => 'theme_mod',
					'sanitize_callback' => islabeya_home_sanitizer( $field ),
					'transport'         => 'refresh',
				)
			);
			$args = array(
				'label'   => $field[0],
				'section' => $section,
			);
			switch ( $field[1] ) {
				case 'image':
					$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, $args + array( 'mime_type' => 'image' ) ) );
					continue 2;
				case 'cat':
					$args += array(
						'type'    => 'select',
						'choices' => $cats,
					);
					break;
				case 'choice':
					$args += array(
						'type'    => 'select',
						'choices' => $field[3],
					);
					break;
				case 'bool':
					$args['type'] = 'checkbox';
					break;
				case 'product':
					$args += array(
						'type'        => 'number',
						'input_attrs' => array( 'min' => 0 ),
					);
					break;
				default:
					$args['type'] = $field[1];
			}
			$wp_customize->add_control( $id, $args );
		}
	}
}
add_action( 'customize_register', 'islabeya_customize_home_blocks', 20 );
