<?php
/**
 * Entrega v2: domicilio opcional en productos de recogida, con costo y plazo definidos por cada tienda.
 * Datos (esquema versionado), cabeceras de provincia, resolvedor de costo y plazo y cargos del carrito.
 * No imprime nada ni lee/escribe el checkout: lo consumen delivery-info.php, la interfaz del vendedor y el checkout.
 *
 * @see docs/spec-entrega-v2.md, docs/pasos-entrega-v2-e1.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_DOM_META        = '_islabeya_domicilio';
const ISLABEYA_DOM_TIENDA_META = '_islabeya_domicilio_tienda';
const ISLABEYA_DOM_VERSION     = 1;
const ISLABEYA_DOM_MAX_COSTO   = 100000;
const ISLABEYA_DOM_MAX_BYTES   = 65536;
const ISLABEYA_DOM_MAX_ITEMS   = 300;

/**
 * Árbol de `provincia`: term_id => padre (0 = provincia). Lista blanca de ids válidos.
 *
 * @return int[]
 */
function islabeya_domicilio_arbol() {
	$tree = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'fields'     => 'id=>parent',
		)
	);
	return is_wp_error( $tree ) ? array() : array_map( 'intval', $tree );
}

/**
 * Costo (número >= 0, dos decimales) o null (hereda). Cadena vacía = null.
 *
 * @param mixed  $v      Valor.
 * @param string $path   Campo para el error.
 * @param array  $errors Errores por campo (por referencia).
 * @return float|null
 */
function islabeya_domicilio_costo( $v, $path, array &$errors ) {
	if ( null === $v || '' === $v ) {
		return null;
	}
	if ( is_string( $v ) && preg_match( '/^\d{1,6}(?:[.,]\d{1,2})?$/', trim( $v ) ) ) {
		$v = (float) str_replace( ',', '.', trim( $v ) );
	}
	if ( ! ( is_int( $v ) || is_float( $v ) ) || ! is_finite( (float) $v ) || $v < 0 || $v > ISLABEYA_DOM_MAX_COSTO ) {
		$errors[ $path ] = __( 'El costo debe ser un número desde 0, con dos decimales como máximo.', 'temaislabeya' );
		return null;
	}
	return round( (float) $v, 2 );
}

/**
 * Días enteros (0 a ISLABEYA_MAX_DAYS) o null (hereda).
 *
 * @param mixed  $v      Valor.
 * @param string $path   Campo para el error.
 * @param array  $errors Errores por campo (por referencia).
 * @return int|null
 */
function islabeya_domicilio_dias( $v, $path, array &$errors ) {
	if ( null === $v || '' === $v ) {
		return null;
	}
	if ( is_string( $v ) && preg_match( '/^\d{1,3}$/', trim( $v ) ) ) {
		$v = (int) $v;
	} elseif ( is_float( $v ) && floor( $v ) === $v ) {
		$v = (int) $v;
	}
	if ( ! is_int( $v ) || $v < 0 || $v > ISLABEYA_MAX_DAYS ) {
		/* translators: %d: máximo de días */
		$errors[ $path ] = sprintf( __( 'Los días deben ser un número entero entre 0 y %d.', 'temaislabeya' ), ISLABEYA_MAX_DAYS );
		return null;
	}
	return $v;
}

/**
 * Tarifa {costo, dias_min, dias_max}; cada campo null = hereda. Los días van los dos o ninguno, mín <= máx.
 *
 * @param mixed  $raw    Datos.
 * @param string $path   Prefijo de los campos para los errores.
 * @param array  $errors Errores por campo (por referencia).
 * @return array{costo:?float,dias_min:?int,dias_max:?int}
 */
function islabeya_domicilio_tarifa( $raw, $path, array &$errors ) {
	$raw = is_array( $raw ) ? $raw : array();
	$out = array(
		'costo'    => islabeya_domicilio_costo( $raw['costo'] ?? null, $path . 'costo', $errors ),
		'dias_min' => islabeya_domicilio_dias( $raw['dias_min'] ?? null, $path . 'dias_min', $errors ),
		'dias_max' => islabeya_domicilio_dias( $raw['dias_max'] ?? null, $path . 'dias_max', $errors ),
	);
	if ( ( null === $out['dias_min'] ) !== ( null === $out['dias_max'] ) && ! isset( $errors[ $path . 'dias_min' ] ) && ! isset( $errors[ $path . 'dias_max' ] ) ) {
		$errors[ $path . 'dias_max' ] = __( 'Indica el plazo mínimo y el máximo, o ninguno.', 'temaislabeya' );
	} elseif ( null !== $out['dias_min'] && null !== $out['dias_max'] && $out['dias_min'] > $out['dias_max'] ) {
		$errors[ $path . 'dias_max' ] = __( 'El plazo máximo no puede ser menor que el mínimo.', 'temaislabeya' );
	}
	return $out;
}

/**
 * ¿La tarifa no define nada?
 *
 * @param array $t Tarifa.
 * @return bool
 */
function islabeya_domicilio_tarifa_vacia( array $t ) {
	return null === $t['costo'] && null === $t['dias_min'] && null === $t['dias_max'];
}

/**
 * Valida y normaliza los datos de domicilio de un producto o de una tienda. Nunca confía en el JSON: lo que no valida
 * se descarta y se anota en `errors` (clave = campo, p. ej. `zonas.0.costo`, `municipios.57.dias_max`).
 *
 * Producto: {v, zonas:[{provincia, municipios[], costo, dias_min, dias_max, tarifas:{<municipio>:{costo,dias_min,dias_max}}}], costo, dias_min, dias_max}.
 * Tienda:   {v, general:{…}, provincias:{<id>:{…}}, municipios:{<id>:{…}}}.
 *
 * @param array|string|null $raw   Datos (arreglo o JSON).
 * @param string            $scope `producto` o `tienda`.
 * @return array{data:array,errors:array<string,string>}
 */
function islabeya_domicilio_normalize( $raw, $scope = 'producto' ) {
	$errors = array();
	if ( is_string( $raw ) ) {
		$raw = '' === trim( $raw ) ? array() : ( strlen( $raw ) > ISLABEYA_DOM_MAX_BYTES ? null : json_decode( $raw, true, 8 ) );
	} elseif ( null === $raw ) {
		$raw = array();
	}
	if ( ! is_array( $raw ) ) {
		$errors['json'] = __( 'Los datos de domicilio no tienen un formato válido.', 'temaislabeya' );
		$raw            = array();
	}
	if ( isset( $raw['v'] ) && (int) $raw['v'] > ISLABEYA_DOM_VERSION ) {
		$errors['v'] = __( 'La versión de los datos de domicilio no es compatible.', 'temaislabeya' );
		$raw         = array();
	}
	$tree = islabeya_domicilio_arbol();

	if ( 'tienda' === $scope ) {
		$data = array(
			'v'          => ISLABEYA_DOM_VERSION,
			'general'    => islabeya_domicilio_tarifa( $raw['general'] ?? array(), 'general.', $errors ),
			'provincias' => array(),
			'municipios' => array(),
		);
		foreach ( array(
			'provincias' => true,
			'municipios' => false,
		) as $key => $root ) {
			$list = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? array_slice( $raw[ $key ], 0, ISLABEYA_DOM_MAX_ITEMS, true ) : array();
			foreach ( $list as $id => $tarifa ) {
				$id = is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ? (int) $id : 0;
				if ( ! isset( $tree[ $id ] ) || ( 0 === $tree[ $id ] ) !== $root ) {
					$errors[ $key . '.' . $id ] = $root ? __( 'Esa provincia no existe.', 'temaislabeya' ) : __( 'Ese municipio no existe.', 'temaislabeya' );
					continue;
				}
				$t = islabeya_domicilio_tarifa( $tarifa, $key . '.' . $id . '.', $errors );
				if ( ! islabeya_domicilio_tarifa_vacia( $t ) ) {
					$data[ $key ][ $id ] = $t;
				}
			}
		}
		return array(
			'data'   => $data,
			'errors' => $errors,
		);
	}

	$data  = array(
		'v'     => ISLABEYA_DOM_VERSION,
		'zonas' => array(),
	) + islabeya_domicilio_tarifa( $raw, '', $errors );
	$zones = isset( $raw['zonas'] ) && is_array( $raw['zonas'] ) ? array_slice( array_values( $raw['zonas'] ), 0, ISLABEYA_DOM_MAX_ITEMS ) : array();
	$seen  = array();
	foreach ( $zones as $i => $zone ) {
		$p    = 'zonas.' . $i . '.';
		$prov = is_array( $zone ) && isset( $zone['provincia'] ) && ( is_int( $zone['provincia'] ) || ( is_string( $zone['provincia'] ) && ctype_digit( $zone['provincia'] ) ) ) ? (int) $zone['provincia'] : 0;
		if ( ! $prov || ! isset( $tree[ $prov ] ) || 0 !== $tree[ $prov ] ) {
			$errors[ $p . 'provincia' ] = __( 'Elige una provincia de la lista.', 'temaislabeya' );
			continue;
		}
		if ( isset( $seen[ $prov ] ) ) {
			$errors[ $p . 'provincia' ] = __( 'Esa provincia ya está en la lista.', 'temaislabeya' );
			continue;
		}
		$seen[ $prov ] = true;
		$munis         = array();
		foreach ( isset( $zone['municipios'] ) && is_array( $zone['municipios'] ) ? array_slice( $zone['municipios'], 0, ISLABEYA_DOM_MAX_ITEMS ) : array() as $m ) {
			$m = is_int( $m ) || ( is_string( $m ) && ctype_digit( $m ) ) ? (int) $m : 0;
			if ( ! $m || ( $tree[ $m ] ?? null ) !== $prov ) {
				$errors[ $p . 'municipios' ] = __( 'Un municipio no pertenece a la provincia elegida.', 'temaislabeya' );
				continue;
			}
			$munis[ $m ] = $m;
		}
		$tarifas = array();
		foreach ( isset( $zone['tarifas'] ) && is_array( $zone['tarifas'] ) ? array_slice( $zone['tarifas'], 0, ISLABEYA_DOM_MAX_ITEMS, true ) : array() as $m => $tarifa ) {
			$m = is_int( $m ) || ( is_string( $m ) && ctype_digit( $m ) ) ? (int) $m : 0;
			if ( ! $m || ( $tree[ $m ] ?? null ) !== $prov ) {
				$errors[ $p . 'tarifas.' . $m ] = __( 'Un municipio no pertenece a la provincia elegida.', 'temaislabeya' );
				continue;
			}
			$t = islabeya_domicilio_tarifa( $tarifa, $p . 'tarifas.' . $m . '.', $errors );
			if ( ! islabeya_domicilio_tarifa_vacia( $t ) ) {
				$tarifas[ $m ] = $t;
			}
		}
		$data['zonas'][] = array(
			'provincia'  => $prov,
			'municipios' => array_values( $munis ),
		) + islabeya_domicilio_tarifa( $zone, $p, $errors ) + array( 'tarifas' => $tarifas );
	}
	return array(
		'data'   => $data,
		'errors' => $errors,
	);
}

/**
 * Producto padre de un producto o variación.
 *
 * @param WC_Product|int $product Producto o variación.
 * @return int 0 si no existe.
 */
function islabeya_domicilio_parent_id( $product ) {
	$product = wc_get_product( $product );
	return $product ? ( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : 0;
}

/**
 * Datos de domicilio del producto (normalizados; lo inválido o desactualizado se descarta).
 *
 * @param WC_Product|int $product Producto o variación (se usa el padre).
 * @return array
 */
function islabeya_domicilio_get( $product ) {
	$id = islabeya_domicilio_parent_id( $product );
	return islabeya_domicilio_normalize( $id ? get_post_meta( $id, ISLABEYA_DOM_META, true ) : '' )['data'];
}

/**
 * Guarda los datos de domicilio del producto. No comprueba permisos: lo hace quien llama. Sin datos, borra el meta.
 *
 * @param int               $product_id Producto padre.
 * @param array|string|null $raw        Datos (p. ej. lo enviado por POST).
 * @return true|WP_Error Con errores por campo en `get_error_data()`; en error no guarda nada.
 */
function islabeya_domicilio_set( $product_id, $raw ) {
	$res = islabeya_domicilio_normalize( $raw );
	if ( $res['errors'] ) {
		return new WP_Error( 'islabeya_domicilio_invalido', implode( ' ', $res['errors'] ), $res['errors'] );
	}
	$d = $res['data'];
	if ( ! $d['zonas'] && null === $d['costo'] && null === $d['dias_min'] ) {
		delete_post_meta( (int) $product_id, ISLABEYA_DOM_META );
	} else {
		update_post_meta( (int) $product_id, ISLABEYA_DOM_META, wp_slash( wp_json_encode( $d ) ) );
	}
	return true;
}

/**
 * Tarifas de la tienda (usuario vendedor), normalizadas.
 *
 * @param int $vendor_id Usuario vendedor.
 * @return array
 */
function islabeya_domicilio_tienda_get( $vendor_id ) {
	return islabeya_domicilio_normalize( get_user_meta( (int) $vendor_id, ISLABEYA_DOM_TIENDA_META, true ), 'tienda' )['data'];
}

/**
 * Guarda las tarifas de la tienda. No comprueba permisos: lo hace quien llama.
 *
 * @param int               $vendor_id Usuario vendedor.
 * @param array|string|null $raw       Datos.
 * @return true|WP_Error Con errores por campo en `get_error_data()`; en error no guarda nada.
 */
function islabeya_domicilio_tienda_set( $vendor_id, $raw ) {
	$res = islabeya_domicilio_normalize( $raw, 'tienda' );
	if ( $res['errors'] ) {
		return new WP_Error( 'islabeya_domicilio_invalido', implode( ' ', $res['errors'] ), $res['errors'] );
	}
	$d = $res['data'];
	if ( islabeya_domicilio_tarifa_vacia( $d['general'] ) && ! $d['provincias'] && ! $d['municipios'] ) {
		delete_user_meta( (int) $vendor_id, ISLABEYA_DOM_TIENDA_META );
	} else {
		update_user_meta( (int) $vendor_id, ISLABEYA_DOM_TIENDA_META, wp_slash( wp_json_encode( $d ) ) );
	}
	return true;
}

/**
 * Cabecera de una provincia: el municipio hijo con el meta de término `_cabecera`. 0 si no hay o si hay más de uno.
 *
 * @param int $provincia_id Término raíz de `provincia`.
 * @return int term_id del municipio.
 */
function islabeya_provincia_cabecera( $provincia_id ) {
	$provincia_id = (int) $provincia_id;
	$cached       = wp_cache_get( 'cabecera_' . $provincia_id, 'islabeya' );
	if ( false !== $cached ) {
		return (int) $cached;
	}
	$ids = $provincia_id ? get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'parent'     => $provincia_id,
			'fields'     => 'ids',
			'number'     => 2,
			'meta_key'   => '_cabecera', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	) : array();
	$out = is_array( $ids ) && 1 === count( $ids ) ? (int) $ids[0] : 0;
	wp_cache_set( 'cabecera_' . $provincia_id, $out, 'islabeya' );
	return $out;
}

/**
 * Marca la cabecera de una provincia (una sola: quita la anterior) o la quita (`$municipio_id` = 0).
 *
 * @param int $provincia_id Término raíz de `provincia`.
 * @param int $municipio_id Municipio hijo de esa provincia, o 0.
 * @return true|WP_Error
 */
function islabeya_provincia_set_cabecera( $provincia_id, $municipio_id ) {
	$provincia_id = (int) $provincia_id;
	$municipio_id = (int) $municipio_id;
	$tree         = islabeya_domicilio_arbol();
	if ( ! $provincia_id || ( $tree[ $provincia_id ] ?? null ) !== 0 || ( $municipio_id && ( $tree[ $municipio_id ] ?? null ) !== $provincia_id ) ) {
		return new WP_Error( 'islabeya_cabecera_invalida', __( 'El municipio no pertenece a la provincia.', 'temaislabeya' ) );
	}
	foreach ( array_keys( $tree, $provincia_id, true ) as $child ) {
		delete_term_meta( $child, '_cabecera' );
	}
	if ( $municipio_id ) {
		update_term_meta( $municipio_id, '_cabecera', 1 );
	}
	wp_cache_delete( 'cabecera_' . $provincia_id, 'islabeya' );
	return true;
}

/**
 * Siembra la cabecera de cada provincia leyendo la taxonomía. Idempotente: no toca las que ya tienen una. No adivina:
 * si el nombre no coincide con exactamente un municipio, la deja sin marcar. La Habana = municipio «Habana Vieja», La Habana Vieja (decisión del dueño, 2026-12-22).
 *
 * @param bool $dry Solo calcular.
 * @return array{marcadas:array<string,string>,ya:array<string,string>,pendientes:array<string,string>} Por nombre de provincia.
 */
function islabeya_cabeceras_seed( $dry = false ) {
	$norm = static function ( $s ) {
		return strtolower( remove_accents( trim( (string) $s ) ) );
	};
	// Capital de cada provincia (null = por decidir; hoy ninguna). Mayabeque: San José de las Lajas; Granma: Bayamo; Villa Clara: Santa Clara.
	$map   = array(
		'artemisa'         => 'artemisa',
		'camaguey'         => 'camaguey',
		'ciego de avila'   => 'ciego de avila',
		'cienfuegos'       => 'cienfuegos',
		'granma'           => 'bayamo',
		'guantanamo'       => 'guantanamo',
		'holguin'          => 'holguin',
		'la habana'        => 'habana vieja',
		'las tunas'        => 'las tunas',
		'matanzas'         => 'matanzas',
		'mayabeque'        => 'san jose de las lajas',
		'pinar del rio'    => 'pinar del rio',
		'sancti spiritus'  => 'sancti spiritus',
		'santiago de cuba' => 'santiago de cuba',
		'villa clara'      => 'santa clara',
	);
	$out   = array(
		'marcadas'   => array(),
		'ya'         => array(),
		'pendientes' => array(),
	);
	$roots = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'parent'     => 0,
		)
	);
	foreach ( is_wp_error( $roots ) ? array() : $roots as $root ) {
		$key = $norm( $root->name );
		$cab = islabeya_provincia_cabecera( $root->term_id );
		if ( $cab ) {
			$out['ya'][ $root->name ] = get_term( $cab )->name;
			continue;
		}
		if ( ! array_key_exists( $key, $map ) ) {
			$out['pendientes'][ $root->name ] = __( 'No está en la lista de provincias de Cuba.', 'temaislabeya' );
			continue;
		}
		if ( null === $map[ $key ] ) {
			$out['pendientes'][ $root->name ] = __( 'Cabecera por decidir.', 'temaislabeya' );
			continue;
		}
		$found = array_values(
			array_filter(
				get_terms(
					array(
						'taxonomy'   => 'provincia',
						'hide_empty' => false,
						'parent'     => $root->term_id,
					)
				),
				static function ( $t ) use ( $norm, $map, $key ) {
					return $norm( $t->name ) === $map[ $key ];
				}
			)
		);
		if ( 1 !== count( $found ) ) {
			$out['pendientes'][ $root->name ] = count( $found ) ? __( 'Hay más de un municipio con ese nombre.', 'temaislabeya' ) : __( 'No hay un municipio con el nombre de la cabecera.', 'temaislabeya' );
			continue;
		}
		if ( ! $dry ) {
			islabeya_provincia_set_cabecera( $root->term_id, $found[0]->term_id );
		}
		$out['marcadas'][ $root->name ] = $found[0]->name;
	}
	return $out;
}

/**
 * Costo y plazo del domicilio de un producto en una zona (spec §3). Sin zona del producto = no disponible.
 * Jerarquía, de más a menos específica (cada campo —costo y plazo— se resuelve por separado): producto-municipio,
 * producto-provincia, producto, tienda-municipio, tienda-provincia, tienda, tema. No mira `_shipping_type`.
 *
 * @param WC_Product|int $product      Producto o variación (se usa el padre).
 * @param int            $provincia_id Provincia (término raíz de `provincia`).
 * @param int            $municipio_id Municipio; 0 = la cabecera de la provincia.
 * @return array{disponible:bool,ambito:string,costo:float,dias:array{min:int,max:int},origen:string,origen_dias:string,municipio_id:int}
 *         `ambito`: cabecera, municipio o ninguno; `origen`: nivel del costo; `origen_dias`: nivel del plazo.
 */
function islabeya_domicilio_resolver( $product, $provincia_id, $municipio_id = 0 ) {
	$provincia_id = (int) $provincia_id;
	$municipio_id = (int) $municipio_id;
	$none         = array(
		'disponible'   => false,
		'ambito'       => 'ninguno',
		'costo'        => 0.0,
		'dias'         => islabeya_delivery_days(),
		'origen'       => 'tema',
		'origen_dias'  => 'tema',
		'municipio_id' => 0,
	);
	$id           = $provincia_id ? islabeya_domicilio_parent_id( $product ) : 0;
	if ( ! $id ) {
		return $none;
	}
	$dom  = islabeya_domicilio_get( $id );
	$zona = null;
	foreach ( $dom['zonas'] as $z ) {
		if ( $z['provincia'] === $provincia_id ) {
			$zona = $z;
			break;
		}
	}
	if ( ! $zona ) {
		return $none;
	}
	$cab = islabeya_provincia_cabecera( $provincia_id );
	if ( ! $municipio_id ) {
		$municipio_id = $cab; // Sin cabecera marcada no hay domicilio "a la provincia".
	}
	if ( ! $municipio_id ) {
		return $none;
	}
	if ( $municipio_id === $cab ) {
		$ambito = 'cabecera';
	} elseif ( in_array( $municipio_id, $zona['municipios'], true ) ) {
		$ambito = 'municipio';
	} else {
		return $none;
	}
	$vendor = (int) get_post_field( 'post_author', $id );
	$tienda = $vendor ? islabeya_domicilio_tienda_get( $vendor ) : array(
		'general'    => array(),
		'provincias' => array(),
		'municipios' => array(),
	);
	$levels = array(
		'producto-municipio' => $zona['tarifas'][ $municipio_id ] ?? array(),
		'producto-provincia' => $zona,
		'producto'           => $dom,
		'tienda-municipio'   => $tienda['municipios'][ $municipio_id ] ?? array(),
		'tienda-provincia'   => $tienda['provincias'][ $provincia_id ] ?? array(),
		'tienda'             => $tienda['general'],
	);
	$out    = array(
		'disponible'   => true,
		'ambito'       => $ambito,
		'costo'        => 0.0,
		'dias'         => islabeya_delivery_days(),
		'origen'       => 'tema',
		'origen_dias'  => 'tema',
		'municipio_id' => $municipio_id,
	);
	foreach ( $levels as $name => $t ) {
		if ( 'tema' === $out['origen'] && isset( $t['costo'] ) ) {
			$out['costo']  = (float) $t['costo'];
			$out['origen'] = $name;
		}
		if ( 'tema' === $out['origen_dias'] && isset( $t['dias_min'], $t['dias_max'] ) ) {
			$out['dias']        = array(
				'min' => (int) $t['dias_min'],
				'max' => (int) $t['dias_max'],
			);
			$out['origen_dias'] = $name;
		}
	}
	return $out;
}

/**
 * Zonas de domicilio de un producto con su costo y plazo ya resueltos, para tarjeta, ficha y formularios.
 *
 * @param WC_Product|int $product Producto o variación.
 * @return array[] Cada una: provincia_id, provincia, cabecera_id (0 = sin cabecera marcada), ambitos (lista de
 *                 {municipio_id, municipio, ambito, costo, dias, origen, origen_dias}; la cabecera primero).
 */
function islabeya_domicilio_zonas( $product ) {
	$out = array();
	foreach ( islabeya_domicilio_get( $product )['zonas'] as $z ) {
		$term = get_term( $z['provincia'], 'provincia' );
		$cab  = islabeya_provincia_cabecera( $z['provincia'] );
		$list = array();
		foreach ( array_unique( array_merge( $cab ? array( $cab ) : array(), $z['municipios'] ) ) as $m ) {
			$r = islabeya_domicilio_resolver( $product, $z['provincia'], $m );
			if ( $r['disponible'] ) {
				$list[] = array(
					'municipio_id' => $m,
					'municipio'    => get_term( $m, 'provincia' )->name,
					'ambito'       => $r['ambito'],
					'costo'        => $r['costo'],
					'dias'         => $r['dias'],
					'origen'       => $r['origen'],
					'origen_dias'  => $r['origen_dias'],
				);
			}
		}
		$out[] = array(
			'provincia_id' => $z['provincia'],
			'provincia'    => $term instanceof WP_Term ? $term->name : '',
			'cabecera_id'  => $cab,
			'ambitos'      => $list,
		);
	}
	return $out;
}

/**
 * Tienda donde se recoge un producto, leída del perfil de Dokan del vendedor.
 *
 * @param int $product_id Producto padre.
 * @return array{vendor_id:int,tienda:string,provincia:string,provincia_id:int,municipio:string,municipio_id:int,direccion:string,telefono:string}
 */
function islabeya_pickup_info( $product_id ) {
	$vendor = (int) get_post_field( 'post_author', $product_id );
	$info   = $vendor && function_exists( 'dokan_get_store_info' ) ? dokan_get_store_info( $vendor ) : array();
	$addr   = is_array( $info ) && ! empty( $info['address'] ) && is_array( $info['address'] ) ? $info['address'] : array();
	$prov   = ! empty( $addr['state'] ) ? islabeya_checkout_provincia_term( (string) $addr['state'] ) : null;
	$muni   = $prov && ! empty( $addr['city'] ) ? islabeya_checkout_municipio_term( $prov->name, (string) $addr['city'] ) : null;
	return array(
		'vendor_id'    => $vendor,
		'tienda'       => $vendor ? islabeya_store_name( $vendor ) : '',
		'provincia'    => $prov ? $prov->name : '',
		'provincia_id' => $prov ? (int) $prov->term_id : 0,
		'municipio'    => $muni ? $muni->name : '',
		'municipio_id' => $muni ? (int) $muni->term_id : 0,
		'direccion'    => trim( implode( ', ', array_filter( array( (string) ( $addr['street_1'] ?? '' ), (string) ( $addr['street_2'] ?? '' ) ) ) ) ),
		'telefono'     => is_array( $info ) && ! empty( $info['phone'] ) ? (string) $info['phone'] : '',
	);
}

/**
 * Completa la información de entrega de un producto de recogida (R1): datos de la tienda, zonas de domicilio, textos y,
 * si el cliente eligió domicilio y la zona lo admite, el modo `domicilio`.
 *
 * @param array          $info      Resultado base de recogida (islabeya_delivery_info).
 * @param WC_Product|int $product   Producto o variación.
 * @param int            $province  Provincia de envío (0 si no hay).
 * @param int            $municipio Municipio de envío (0 = cabecera).
 * @param string         $choice    `recogida` o `domicilio`.
 * @return array
 */
function islabeya_delivery_info_recogida( array $info, $product, $province, $municipio, $choice ) {
	$id    = islabeya_domicilio_parent_id( $product );
	$pk    = islabeya_pickup_info( $id );
	$zones = islabeya_domicilio_zonas( $product );
	$any   = false;
	$otras = false;
	foreach ( $zones as $z ) {
		if ( $z['ambitos'] ) {
			$any   = true;
			$otras = $otras || $z['provincia_id'] !== $pk['provincia_id'];
		}
	}
	$base = $pk['provincia']
		/* translators: %s: provincia de la tienda */
		? sprintf( __( 'Recogida en %s', 'temaislabeya' ), $pk['provincia'] )
		: __( 'Recogida en tienda', 'temaislabeya' );

	$info['pickup']         = $pk;
	$info['delivery_zones'] = $zones;
	$info['badge']          = $any ? 'recogida-domicilio' : 'recogida';
	$info['ship']['text']   = $base;
	$info['card']           = $otras ? $base . ' · ' . __( 'Domicilio a otras provincias', 'temaislabeya' ) : $base;
	$info['store']          = implode( ' · ', array_filter( array( $pk['direccion'], $pk['municipio'], $pk['telefono'] ) ) );
	$info['disponibilidad'] = islabeya_delivery_disponibilidad(
		$pk['provincia'],
		$pk['provincia_id'],
		wp_list_pluck( array_filter( $zones, static fn( $z ) => $z['ambitos'] ), 'provincia', 'provincia_id' ),
		array()
	);
	$info['zone_lines']     = array();
	foreach ( $zones as $z ) {
		foreach ( $z['ambitos'] as $a ) {
			$info['zone_lines'][] = sprintf(
				/* translators: 1: provincia, 2: municipio, 3: costo, 4: días mínimo, 5: días máximo */
				__( '%1$s, %2$s: %3$s · %4$d a %5$d días', 'temaislabeya' ),
				$z['provincia'],
				$a['municipio'],
				$a['costo'] > 0 ? wp_strip_all_tags( wc_price( $a['costo'] ) ) : __( 'Gratis', 'temaislabeya' ),
				$a['dias']['min'],
				$a['dias']['max']
			);
		}
	}

	$info['domicilio'] = $province ? islabeya_domicilio_resolver( $product, $province, $municipio ) : null;
	if ( 'domicilio' === $choice && $info['domicilio'] && $info['domicilio']['disponible'] ) {
		$r            = $info['domicilio'];
		$term         = get_term( $province, 'provincia' );
		$info['rule'] = 'R1D';
		$info['mode'] = 'domicilio';
		$info['cost'] = $r['costo'];
		$info['days'] = $r['dias'];
		$info['eta']  = islabeya_delivery_eta( $r['dias'] );
		$info['ship'] = array(
			'icon' => 'truck-fast',
			/* translators: %s: provincia */
			'text' => sprintf( __( 'Domicilio a %s', 'temaislabeya' ), $term instanceof WP_Term ? $term->name : '' ),
		);
	}
	return $info;
}

/**
 * Reparto del domicilio en «viajes»: una tienda cobra UN solo viaje por pedido, sean 1 o 10 productos o unidades. Una línea
 * cuyo costo viene del propio producto (origen `producto*`) no entra en el viaje: paga su costo una sola vez por producto
 * (no por unidad) y se suma. Las demás comparten el viaje (costo de la tienda o del tema; si difieren, el mayor), que se
 * asigna a la primera de ellas.
 *
 * @param array[] $rows Líneas de domicilio: key, vendor_id, product_id, costo, origen.
 * @return array<int,array{viaje:float,amount:float,lines:array<string,array{propio:bool,primero:bool,cobro:float}>}> Por vendedor.
 */
function islabeya_domicilio_viajes( array $rows ) {
	$out  = array();
	$seen = array();
	foreach ( $rows as $r ) {
		$v      = (int) $r['vendor_id'];
		$propio = 0 === strpos( (string) $r['origen'], 'producto' );
		$out[ $v ] = $out[ $v ] ?? array(
			'viaje'  => 0.0,
			'amount' => 0.0,
			'lines'  => array(),
		);
		if ( $propio ) {
			$primero = empty( $seen[ $v ]['p'][ $r['product_id'] ] );
			$seen[ $v ]['p'][ $r['product_id'] ] = true;
			$cobro   = $primero ? (float) $r['costo'] : 0.0;
		} else {
			$primero = empty( $seen[ $v ]['viaje'] );
			if ( $primero ) {
				$seen[ $v ]['viaje'] = (string) $r['key'];
			}
			$out[ $v ]['viaje'] = max( $out[ $v ]['viaje'], (float) $r['costo'] );
			$cobro   = 0.0;
		}
		$out[ $v ]['lines'][ $r['key'] ] = array(
			'propio'  => $propio,
			'primero' => $primero,
			'cobro'   => $cobro,
		);
	}
	foreach ( $out as $v => $t ) {
		$total = $t['viaje']; // 0 si ninguna línea comparte viaje.
		if ( ! empty( $seen[ $v ]['viaje'] ) ) {
			$out[ $v ]['lines'][ $seen[ $v ]['viaje'] ]['cobro'] = $t['viaje'];
		}
		foreach ( $t['lines'] as $l ) {
			$total += $l['cobro'];
		}
		$out[ $v ]['amount'] = round( $total, 2 );
	}
	return $out;
}

/**
 * Cargos de domicilio por tienda para un carrito, listos para `WC()->cart->add_fee()` (no los aplica). Solo cuentan las
 * líneas de recogida que el cliente eligió «domicilio» y cuya zona lo admite. Regla del viaje (ver
 * islabeya_domicilio_viajes()): un cargo por tienda y pedido, sin importar productos ni unidades; el producto con costo
 * propio se cobra aparte, una vez. Plazo de la tienda = el más largo de sus líneas.
 *
 * @param array[]  $items        Líneas con `product_id` (y `variation_id`) o `data` (WC_Product), como `WC()->cart->get_cart()`.
 * @param int      $provincia_id Provincia de envío.
 * @param int      $municipio_id Municipio de envío (0 = cabecera).
 * @param string[] $choices      Por clave de línea: `domicilio` o `recogida` (por defecto).
 * @return array[] Cada una: vendor_id, store, label, amount (float; puede ser 0), viaje (float), dias {min,max}, lines (key, product_id, costo, dias, origen, ambito, propio, primero, cobro).
 */
function islabeya_domicilio_cart_fees( array $items, $provincia_id, $municipio_id, array $choices ) {
	$fees = array();
	$rows = array();
	foreach ( $items as $key => $item ) {
		if ( 'domicilio' !== ( $choices[ $key ] ?? 'recogida' ) ) {
			continue;
		}
		$product = isset( $item['data'] ) && $item['data'] instanceof WC_Product ? $item['data'] : wc_get_product( ! empty( $item['variation_id'] ) ? $item['variation_id'] : ( $item['product_id'] ?? 0 ) );
		$id      = $product ? islabeya_domicilio_parent_id( $product ) : 0;
		if ( ! $id || 'recogida' !== get_post_meta( $id, '_shipping_type', true ) ) {
			continue;
		}
		$r = islabeya_domicilio_resolver( $product, $provincia_id, $municipio_id );
		if ( ! $r['disponible'] ) {
			continue;
		}
		$vendor = (int) get_post_field( 'post_author', $id );
		if ( ! isset( $fees[ $vendor ] ) ) {
			$store           = islabeya_store_name( $vendor );
			$fees[ $vendor ] = array(
				'vendor_id' => $vendor,
				'store'     => $store,
				/* translators: %s: nombre de la tienda */
				'label'     => sprintf( __( 'Domicilio – %s', 'temaislabeya' ), $store ),
				'amount'    => 0.0,
				'viaje'     => 0.0,
				'dias'      => array(
					'min' => 0,
					'max' => 0,
				),
				'lines'     => array(),
			);
		}
		$fees[ $vendor ]['dias']['min'] = max( $fees[ $vendor ]['dias']['min'], $r['dias']['min'] );
		$fees[ $vendor ]['dias']['max'] = max( $fees[ $vendor ]['dias']['max'], $r['dias']['max'] );
		$fees[ $vendor ]['lines'][]     = array(
			'key'        => $key,
			'product_id' => $id,
			'costo'      => $r['costo'],
			'dias'       => $r['dias'],
			'origen'     => $r['origen'],
			'ambito'     => $r['ambito'],
		);
		$rows[]                         = array(
			'key'        => (string) $key,
			'vendor_id'  => $vendor,
			'product_id' => $id,
			'costo'      => $r['costo'],
			'origen'     => $r['origen'],
		);
	}
	foreach ( islabeya_domicilio_viajes( $rows ) as $vendor => $t ) {
		$fees[ $vendor ]['amount'] = $t['amount'];
		$fees[ $vendor ]['viaje']  = $t['viaje'];
		foreach ( $fees[ $vendor ]['lines'] as $i => $l ) {
			$fees[ $vendor ]['lines'][ $i ] += $t['lines'][ (string) $l['key'] ];
		}
	}
	/**
	 * Cargos por tienda ya calculados: permite cambiar la convención sin tocar el checkout.
	 *
	 * @param array[] $fees         Cargos (ver el retorno de la función).
	 * @param array[] $items        Líneas del carrito.
	 * @param int     $provincia_id Provincia de envío.
	 * @param int     $municipio_id Municipio de envío.
	 */
	return apply_filters( 'islabeya_domicilio_cart_fees', array_values( $fees ), $items, (int) $provincia_id, (int) $municipio_id );
}
