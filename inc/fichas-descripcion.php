<?php
/**
 * Descripciones de producto por bloques: borrador, revisión humana, publicación por lotes y reversión.
 *
 * Solo usa datos reales de la ficha (título, atributos, categoría, marca, tienda, entrega). Donde falta un dato
 * clave deja `[VERIFICAR: …]` y no se publica con el hueco. Nada se publica solo: borrador -> revisión -> lote.
 * Metas: `_islabeya_desc_borrador`, `_islabeya_titulo_propuesto`, `_islabeya_metadesc_propuesta` (borrador);
 * `_islabeya_metadesc` (publicada); `_islabeya_desc_anterior` (copia para revertir).
 *
 * @see inc/class-islabeya-fichas-cli.php, docs/pasos-fichas-descripcion.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texto en minúsculas y sin tildes, para comparar.
 *
 * @param string $text Texto.
 * @return string
 */
function islabeya_fichas_norm( $text ) {
	return remove_accents( mb_strtolower( (string) $text ) );
}

/**
 * ¿Se excluye de la mejora masiva? Las piezas Sako (solo consulta) tienen su propia descripción.
 *
 * @param WC_Product $product Producto.
 * @return bool
 */
function islabeya_fichas_excluded( $product ) {
	return islabeya_is_consulta( $product ) || false !== strpos( islabeya_fichas_norm( $product->get_name() . ' ' . $product->get_sku() ), 'sako' );
}

/**
 * Tipo de plantilla: motos, baterias, solar, electro, despensa, construccion o generica.
 *
 * @param WC_Product $product Producto.
 * @return string
 */
function islabeya_fichas_tipo( $product ) {
	$cats = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'fields' => 'all' ) );
	$text = $product->get_name();
	foreach ( $cats as $cat ) {
		$text .= ' ' . $cat->name;
		foreach ( get_ancestors( $cat->term_id, 'product_cat' ) as $anc ) {
			$text .= ' ' . get_term( $anc )->name;
		}
	}
	$text = islabeya_fichas_norm( $text );
	$map  = array(
		'baterias'     => '/bateri/',
		'motos'        => '/\bmoto|motocicleta/',
		'solar'        => '/solar|inversor|fotovolt|regulador|mc4/',
		'electro'      => '/freezer|refrigerador|nevera|lavadora|split|exhibidor|olla|licuadora|cocina|televisor|\btv\b|electrodomest|aire acond/',
		'construccion' => '/cemento|cabilla|purlin|plancha|pladur|porcelanato|zinc|construc|ferreter/',
		'despensa'     => '/arroz|azucar|harina|aceite|espagueti|salchicha|mortadela|pollo|refresco|cerveza|malta|vino|levadura|gelatina|wafer|despensa|aliment|bebida|galleta|sorbeto/',
	);
	foreach ( $map as $tipo => $re ) {
		if ( preg_match( $re, $text ) ) {
			return $tipo;
		}
	}
	return 'generica';
}

/**
 * Atributos visibles reales (etiqueta => valor), sin datos de logística o de precio al por mayor.
 *
 * @param WC_Product $product Producto.
 * @return array<string,string>
 */
function islabeya_fichas_attrs( $product ) {
	$rows = array();
	foreach ( $product->get_attributes() as $attr ) {
		if ( ! $attr->get_visible() || $attr->get_variation() ) {
			continue;
		}
		$values = $attr->is_taxonomy() ? wc_get_product_terms( $product->get_id(), $attr->get_name(), array( 'fields' => 'names' ) ) : $attr->get_options();
		$label  = wc_attribute_label( $attr->get_name(), $product );
		$value  = trim( implode( ', ', $values ) );
		if ( '' !== $value && ! preg_match( '/contenedor|precio|tiempo de entrega/', islabeya_fichas_norm( $label ) ) ) {
			$rows[ $label ] = $value;
		}
	}
	return $rows;
}

/**
 * Título propuesto: sentence case si viene en MAYÚSCULAS, espacios limpios y tildes de palabras frecuentes.
 *
 * @param string $name  Título actual.
 * @param string $brand Marca (para conservar su mayúscula inicial).
 * @return string
 */
function islabeya_fichas_titulo( $name, $brand = '' ) {
	$name    = trim( preg_replace( '/\s+/', ' ', $name ) );
	$letters = preg_replace( '/[^\p{L}]/u', '', $name );
	if ( mb_strlen( $letters ) >= 6 && mb_strlen( preg_replace( '/[^\p{Lu}]/u', '', $letters ) ) / mb_strlen( $letters ) >= 0.7 ) {
		$words = array();
		foreach ( explode( ' ', $name ) as $w ) {
			$keep    = preg_match( '/\d/', $w ) || ( mb_strlen( $w ) <= 3 && mb_strtoupper( $w ) === $w );
			$words[] = $keep ? $w : mb_strtolower( $w );
		}
		$name = implode( ' ', $words );
		$name = mb_strtoupper( mb_substr( $name, 0, 1 ) ) . mb_substr( $name, 1 );
		if ( $brand ) {
			$name = preg_replace( '/\b' . preg_quote( $brand, '/' ) . '\b/iu', $brand, $name );
		}
	}
	$tildes = array(
		'bateria'   => 'batería',
		'baterias'  => 'baterías',
		'electrica' => 'eléctrica',
		'electrico' => 'eléctrico',
		'hibrido'   => 'híbrido',
		'plastica'  => 'plástica',
		'presion'   => 'presión',
		'azucar'    => 'azúcar',
		'lamina'    => 'lámina',
		'camara'    => 'cámara',
		'cafe'      => 'café',
	);
	return preg_replace_callback(
		'/\b(' . implode( '|', array_keys( $tildes ) ) . ')\b/iu',
		static function ( $m ) use ( $tildes ) {
			$new = $tildes[ mb_strtolower( $m[1] ) ];
			return mb_strtoupper( mb_substr( $m[1], 0, 1 ) ) === mb_substr( $m[1], 0, 1 ) ? mb_strtoupper( mb_substr( $new, 0, 1 ) ) . mb_substr( $new, 1 ) : $new;
		},
		$name
	);
}

/**
 * Datos clave por tipo: [etiqueta del hueco, expresión sobre la etiqueta normalizada del atributo].
 *
 * @param string $tipo Tipo de plantilla.
 * @return array<int,array{0:string,1:string}>
 */
function islabeya_fichas_clave( $tipo ) {
	$garantia = array( 'garantía', '/garant/' );
	$claves   = array(
		'motos'        => array( array( 'motor o cilindrada', '/motor|cilindrada/' ), array( 'potencia', '/potencia/' ), array( 'transmisión', '/transmision/' ), array( 'peso', '/peso/' ), $garantia ),
		'baterias'     => array( array( 'voltaje', '/voltaje|tension/' ), array( 'capacidad', '/capacidad/' ), $garantia ),
		'solar'        => array( array( 'potencia', '/potencia/' ), $garantia ),
		'electro'      => array( array( 'capacidad o potencia', '/capacidad|potencia/' ), array( 'voltaje (V)', '/voltaje|tension/' ), array( 'consumo eléctrico', '/consumo/' ), $garantia ),
		'despensa'     => array( array( 'peso o volumen', '/presentacion|peso|volumen/' ) ),
		'construccion' => array( array( 'presentación o medidas', '/presentacion|medida|dimension|peso/' ) ),
	);
	return $claves[ $tipo ] ?? array();
}

/**
 * Genera el borrador de una ficha. No escribe nada.
 *
 * @param WC_Product $product Producto.
 * @return array{html:string,titulo:string,metadesc:string,huecos:string[],tipo:string}
 */
function islabeya_fichas_build( $product ) {
	$tipo    = islabeya_fichas_tipo( $product );
	$attrs   = islabeya_fichas_attrs( $product );
	$brands  = wp_get_post_terms( $product->get_id(), 'product_brand', array( 'fields' => 'names' ) );
	$brand   = $brands && ! is_wp_error( $brands ) ? $brands[0] : '';
	$titulo  = islabeya_fichas_titulo( $product->get_name(), $brand );
	$store   = islabeya_product_store( $product );
	$info    = islabeya_delivery_info( $product );
	$entrega = trim( $info['ship']['text'] . '. ' . ( $info['note'] ? rtrim( $info['note'], '.' ) . '.' : '' ) );

	$nombres = array(
		'motos'        => 'una moto',
		'baterias'     => 'una batería',
		'solar'        => 'un equipo de energía solar',
		'electro'      => 'un electrodoméstico',
		'despensa'     => 'un producto de despensa',
		'construccion' => 'un material de construcción',
		'generica'     => 'un producto',
	);
	$uso     = array(
		'motos'        => 'Una moto para moverte a diario por la ciudad y la carretera. Antes de comprar, revisa en las características el motor, los frenos y el peso.',
		'baterias'     => 'Almacena energía para el equipo que vayas a alimentar. Comprueba que el voltaje y la capacidad coincidan con lo que necesitas antes de comprar.',
		'solar'        => 'Sirve para montar o ampliar una instalación solar en casa. Comprueba que sea compatible con el resto de tu equipo.',
		'electro'      => 'Un electrodoméstico para el hogar o el negocio. Antes de comprar, mira la capacidad y comprueba que el voltaje sea el de tu instalación.',
		'despensa'     => 'Alimento o bebida para la compra del hogar o el negocio. Fíjate en la presentación (peso o volumen) para saber cuánto compras.',
		'construccion' => 'Material para obras y reparaciones. Fíjate en la presentación y en las medidas para calcular cuánto necesitas.',
		'generica'     => 'Mira las características y la forma de entrega, y consulta con la tienda si tienes dudas.',
	);

	$tipo_attr = isset( $attrs['Tipo'] ) && 'motos' === $tipo ? ' de ' . mb_strtolower( $attrs['Tipo'] ) : '';
	$que_es    = $titulo . ' es ' . $nombres[ $tipo ] . $tipo_attr . ( $brand ? ' de la marca ' . $brand : '' ) . '.';

	$incluye = array();
	$lista   = array();
	foreach ( $attrs as $label => $value ) {
		if ( preg_match( '/incluye|contenido/', islabeya_fichas_norm( $label ) ) ) {
			$incluye[ $label ] = $value;
		} else {
			$lista[ $label ] = $value;
		}
	}
	$huecos = array();
	$items  = '';
	foreach ( $lista as $label => $value ) {
		$items .= '<li><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $value ) . '</li>';
	}
	foreach ( islabeya_fichas_clave( $tipo ) as $clave ) {
		$ok = false;
		foreach ( array_keys( $lista ) as $label ) {
			$ok = $ok || preg_match( $clave[1], islabeya_fichas_norm( $label ) );
		}
		if ( ! $ok ) {
			$huecos[] = $clave[0];
			$items   .= '<li><strong>' . esc_html( ucfirst( $clave[0] ) ) . ':</strong> [VERIFICAR: ' . esc_html( $clave[0] ) . ']</li>';
		}
	}

	$html  = '<h3>Qué es</h3><p>' . esc_html( $que_es ) . '</p>';
	$html .= '<h3>Para qué sirve y para quién</h3><p>' . esc_html( $uso[ $tipo ] ) . '</p>';
	if ( $items ) {
		$html .= '<h3>Características</h3><ul>' . $items . '</ul>';
	}
	if ( $incluye ) {
		$html .= '<h3>Qué incluye</h3><ul>';
		foreach ( $incluye as $value ) {
			$html .= '<li>' . esc_html( $value ) . '</li>';
		}
		$html .= '</ul>';
	}
	$html .= '<h3>Entrega</h3><p>' . esc_html( $entrega ) . '</p>';

	$faq = array();
	foreach ( $lista as $label => $value ) {
		if ( preg_match( '/motor|capacidad|presentacion|potencia/', islabeya_fichas_norm( $label ) ) ) {
			$faq[] = array( '¿Cuál es su ' . mb_strtolower( $label ) . '?', ucfirst( mb_strtolower( $label ) ) . ': ' . $value . '.' );
			break;
		}
	}
	$faq[] = array( '¿Cómo lo recibo?', $entrega );
	if ( $store ) {
		$faq[] = array( '¿Quién lo vende?', 'Lo vende la tienda ' . $store['name'] . '.' );
	}
	$faq = array_slice( $faq, 0, 3 );
	if ( count( $faq ) >= 2 ) {
		$html .= '<h3>Preguntas frecuentes</h3>';
		foreach ( $faq as $qa ) {
			$html .= '<details><summary>' . esc_html( $qa[0] ) . '</summary><p>' . esc_html( $qa[1] ) . '</p></details>';
		}
	}

	// Meta description: nombre + primeros datos reales + entrega, sin pasar de 155 caracteres.
	$bits = array();
	foreach ( array_slice( $lista, 0, 3, true ) as $label => $value ) {
		$bits[] = mb_strtolower( $label ) . ' ' . $value;
	}
	$tail = ' ' . $info['ship']['text'] . '. Compra en IslaBeya.';
	while ( true ) {
		$meta = $titulo . ( $bits ? ': ' . implode( ', ', $bits ) : '' ) . '.' . $tail;
		if ( mb_strlen( $meta ) <= 155 || ! $bits ) {
			break;
		}
		array_pop( $bits );
	}
	if ( mb_strlen( $meta ) > 155 ) {
		$meta = mb_substr( $meta, 0, 154 ) . '…';
	}

	return array(
		'html'     => $html,
		'titulo'   => $titulo,
		'metadesc' => $meta,
		'huecos'   => $huecos,
		'tipo'     => $tipo,
	);
}

/**
 * Guarda el borrador de un producto (no toca la descripción publicada).
 *
 * @param WC_Product $product Producto.
 * @return array Resultado de islabeya_fichas_build().
 */
function islabeya_fichas_save_draft( $product ) {
	$b  = islabeya_fichas_build( $product );
	$id = $product->get_id();
	update_post_meta( $id, '_islabeya_desc_borrador', wp_slash( $b['html'] ) );
	update_post_meta( $id, '_islabeya_titulo_propuesto', wp_slash( $b['titulo'] ) );
	update_post_meta( $id, '_islabeya_metadesc_propuesta', wp_slash( $b['metadesc'] ) );
	return $b;
}

/**
 * Publica el borrador de un producto guardando la copia anterior. Mantiene estado, slug, precio y stock.
 *
 * @param WC_Product $product Producto.
 * @param bool       $titulo  Aplicar también el título propuesto.
 * @return string Vacío si todo fue bien; si no, el motivo por el que se omitió.
 */
function islabeya_fichas_publish( $product, $titulo = false ) {
	$id    = $product->get_id();
	$html  = (string) get_post_meta( $id, '_islabeya_desc_borrador', true );
	$prop  = (string) get_post_meta( $id, '_islabeya_titulo_propuesto', true );
	$meta  = (string) get_post_meta( $id, '_islabeya_metadesc_propuesta', true );
	$post  = get_post( $id );
	$datos = array(
		'ID'           => $id,
		'post_content' => wp_slash( $html ),
	);
	if ( '' === $html ) {
		return 'sin borrador';
	}
	if ( ! metadata_exists( 'post', $id, '_islabeya_desc_anterior' ) ) { // La primera copia manda: así revertir vuelve siempre al original.
		update_post_meta(
			$id,
			'_islabeya_desc_anterior',
			wp_slash(
				wp_json_encode(
					array(
						'fecha'       => gmdate( 'c' ),
						'descripcion' => $post->post_content,
						'titulo'      => $post->post_title,
						'metadesc'    => get_post_meta( $id, '_islabeya_metadesc', true ),
					)
				)
			)
		);
	}
	if ( $titulo && '' !== $prop ) {
		$datos['post_title'] = wp_slash( $prop );
	}
	wp_update_post( $datos );
	$meta ? update_post_meta( $id, '_islabeya_metadesc', wp_slash( $meta ) ) : delete_post_meta( $id, '_islabeya_metadesc' );
	clean_post_cache( $id );
	wc_delete_product_transients( $id );
	return '';
}

/**
 * Revierte una ficha a la descripción (y título) anteriores. Idempotente.
 *
 * @param int $id ID del producto.
 * @return bool True si revirtió; false si no había copia.
 */
function islabeya_fichas_revert( $id ) {
	$raw  = get_post_meta( $id, '_islabeya_desc_anterior', true );
	$prev = $raw ? json_decode( $raw, true ) : null;
	if ( ! is_array( $prev ) ) {
		return false;
	}
	wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => wp_slash( $prev['descripcion'] ),
			'post_title'   => wp_slash( $prev['titulo'] ),
		)
	);
	$prev['metadesc'] ? update_post_meta( $id, '_islabeya_metadesc', wp_slash( $prev['metadesc'] ) ) : delete_post_meta( $id, '_islabeya_metadesc' );
	delete_post_meta( $id, '_islabeya_desc_anterior' );
	clean_post_cache( $id );
	wc_delete_product_transients( $id );
	return true;
}

/**
 * Meta description de la ficha: usa la propuesta ya publicada (`_islabeya_metadesc`) en lugar de la derivada.
 *
 * @param array|null $p Datos de islabeya_seo_page().
 * @return array|null
 */
function islabeya_fichas_seo_page( $p ) {
	if ( is_array( $p ) && 'product' === ( $p['type'] ?? '' ) && is_singular( 'product' ) ) {
		$m = get_post_meta( get_queried_object_id(), '_islabeya_metadesc', true );
		if ( $m ) {
			$p['desc'] = $m;
		}
	}
	return $p;
}
add_filter( 'islabeya_seo_page', 'islabeya_fichas_seo_page', 20 );
