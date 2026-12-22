<?php
/**
 * Panel del vendedor, domicilio (Entrega v2, paquete E2): bloque «Domicilio» del formulario de producto (tipo de envío
 * «Recogida en la tienda») y tarjeta «Domicilio: tarifas y plazos de mi tienda» de Ajustes > Tienda.
 *
 * Los datos y la validación son de inc/domicilio.php (`islabeya_domicilio_set`, `islabeya_domicilio_tienda_set`).
 * Aquí: encolado (solo en esas pantallas), geografía y tarifas para el script, el HTML de los formularios, la
 * traducción del envío del formulario al esquema de datos y el guardado enganchado a Dokan:
 * - producto: `dokan_can_edit_product` (valida; si hay errores Dokan no guarda y vuelve a pintar el formulario) y
 *   `dokan_product_updated` / `dokan_new_product_added` (guarda, como `_shipping_type`);
 * - tienda: `dokan_store_form_validation_error` y `dokan_store_profile_saved`.
 * La vista previa y los textos «Hereda de…» los calcula el script con los mismos niveles que el resolvedor
 * (producto-municipio, producto-provincia, producto, tienda-municipio, tienda-provincia, tienda, tema).
 *
 * @see docs/pasos-entrega-v2-e2.md, docs/spec-entrega-v2.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pantalla del panel donde va la interfaz: `producto`, `tienda` o '' (ninguna).
 *
 * @return string
 */
function islabeya_ent_screen() {
	if ( function_exists( 'islabeya_prod_screen' ) && in_array( islabeya_prod_screen(), array( 'edit', 'new' ), true ) ) {
		return 'producto';
	}
	if ( function_exists( 'islabeya_set_is_screen' ) && islabeya_set_is_screen() && 'store' === (string) get_query_var( 'settings', '' ) ) {
		return 'tienda';
	}
	return '';
}

/**
 * Provincias con sus municipios y su cabecera, para el formulario y el script.
 *
 * @return array<int,array{id:int,nombre:string,cabecera:int,municipios:array<int,array{id:int,nombre:string}>}>
 */
function islabeya_ent_geo() {
	static $geo = null;
	if ( null !== $geo ) {
		return $geo;
	}
	$geo   = array();
	$terms = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'orderby'    => 'name',
		)
	);
	$kids  = array();
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		if ( $t->parent ) {
			$kids[ (int) $t->parent ][] = array(
				'id'     => (int) $t->term_id,
				'nombre' => $t->name,
			);
		}
	}
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		if ( ! $t->parent ) {
			$geo[ (int) $t->term_id ] = array(
				'id'         => (int) $t->term_id,
				'nombre'     => $t->name,
				'cabecera'   => islabeya_provincia_cabecera( $t->term_id ),
				'municipios' => $kids[ (int) $t->term_id ] ?? array(),
			);
		}
	}
	return $geo;
}

/**
 * Nombre de un término (provincia o municipio).
 *
 * @param int $id Término.
 * @return string
 */
function islabeya_ent_name( $id ) {
	$t = get_term( (int) $id, 'provincia' );
	return $t instanceof WP_Term ? $t->name : '';
}

/**
 * Hojas, script y datos de la interfaz de domicilio (solo en el formulario de producto y en Ajustes > Tienda).
 */
function islabeya_ent_assets() {
	$screen = islabeya_ent_screen();
	if ( '' === $screen ) {
		return;
	}
	$uri  = get_template_directory_uri();
	$base = 'producto' === $screen ? 'islabeya-dokan-products' : 'islabeya-dokan-settings';
	wp_enqueue_style( 'islabeya-dokan-entrega', $uri . '/assets/css/dokan-entrega.css', array( $base ), islabeya_asset_version( 'assets/css/dokan-entrega.css' ) );
	wp_enqueue_script(
		'islabeya-dokan-entrega',
		$uri . '/assets/js/dokan-entrega.js',
		array( 'islabeya-core', $base ),
		islabeya_asset_version( 'assets/js/dokan-entrega.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	$vendor = (int) dokan_get_current_user_id();
	$geo    = array();
	foreach ( islabeya_ent_geo() as $p ) {
		$geo[] = $p;
	}
	wp_localize_script(
		'islabeya-dokan-entrega',
		'islabeyaEntrega',
		array(
			'screen'   => $screen,
			'geo'      => $geo,
			'tienda'   => islabeya_domicilio_tienda_get( $vendor ),
			'tema'     => islabeya_delivery_days(),
			'currency' => get_woocommerce_currency(),
			'i18n'     => array(
				'free'         => __( 'gratis', 'temaislabeya' ),
				/* translators: 1: origen, 2: costo y plazo. */
				'inherit'      => __( 'Hereda de %1$s: %2$s', 'temaislabeya' ),
				/* translators: 1: origen del costo, 2: costo, 3: origen del plazo, 4: plazo. */
				'inheritSplit' => __( 'Hereda el costo de %1$s (%2$s) y el plazo de %3$s (%4$s)', 'temaislabeya' ),
				/* translators: 1: días mínimos, 2: días máximos. */
				'days'         => __( '%1$s a %2$s días', 'temaislabeya' ),
				'orig_pg'      => __( 'este producto', 'temaislabeya' ),
				'orig_pp'      => __( 'la provincia de este producto', 'temaislabeya' ),
				'orig_tm'      => __( 'tu tienda (municipio)', 'temaislabeya' ),
				'orig_tp'      => __( 'tu tienda (provincia)', 'temaislabeya' ),
				'orig_tg'      => __( 'tu tienda', 'temaislabeya' ),
				'orig_tema'    => __( 'IslaBeya (valor por defecto)', 'temaislabeya' ),
				'errCosto'     => __( 'El costo debe ser un número desde 0, con dos decimales como máximo.', 'temaislabeya' ),
				'errDias'      => __( 'Escribe los días como número entero, de 0 a 365.', 'temaislabeya' ),
				'errPlazo'     => __( 'Indica el plazo mínimo y el máximo, o ninguno.', 'temaislabeya' ),
				'errPlazoOrd'  => __( 'El plazo máximo no puede ser menor que el mínimo.', 'temaislabeya' ),
				'errZonas'     => __( 'Marca al menos una provincia donde entregas a domicilio.', 'temaislabeya' ),
				'errMunis'     => __( 'Marca al menos un municipio o elige «Solo en la cabecera».', 'temaislabeya' ),
				'errLugar'     => __( 'Elige la provincia de esta tarifa.', 'temaislabeya' ),
				'errDup'       => __( 'Ya tienes una tarifa para ese lugar.', 'temaislabeya' ),
				'errVacia'     => __( 'Escribe un costo o un plazo, o quita esta fila.', 'temaislabeya' ),
				'summary'      => __( 'Revisa los campos marcados en el domicilio.', 'temaislabeya' ),
				'rowAdded'     => __( 'Tarifa añadida', 'temaislabeya' ),
				'rowRemoved'   => __( 'Tarifa quitada', 'temaislabeya' ),
				'wholeProv'    => __( 'Toda la provincia', 'temaislabeya' ),
				'newRow'       => __( 'Tarifa nueva', 'temaislabeya' ),
				'anyMuni'      => __( 'Cualquier municipio', 'temaislabeya' ),
				/* translators: %s: costo. */
				'pay'          => __( 'pagará %s', 'temaislabeya' ),
				'payFree'      => __( 'no pagará nada', 'temaislabeya' ),
				'previewNone'  => __( 'Marca una provincia para ver aquí lo que verá el cliente.', 'temaislabeya' ),
				'previewOff'   => __( 'Sin domicilio, tus clientes solo podrán recoger este producto en tu tienda.', 'temaislabeya' ),
				'previewNoCab' => __( 'Esta provincia no tiene cabecera definida: marca los municipios donde entregas.', 'temaislabeya' ),
				/* translators: 1: lugar del cliente, 2: costo, 3: plazo. */
				'previewRow'   => __( 'Un cliente en %1$s podrá recoger en tu tienda o pedir domicilio: %2$s y lo recibirá en %3$s.', 'temaislabeya' ),
				/* translators: 1: lugar del cliente, 2: costo, 3: plazo. */
				'previewStore' => __( 'Un cliente en %1$s %2$s y lo recibirá en %3$s.', 'temaislabeya' ),
				/* translators: 1: provincia, 2: municipio. */
				'cabecera'     => __( '%s (cabecera)', 'temaislabeya' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_ent_assets', 103 );

// ---------------------------------------------------------------------------------------------------------------------
// Datos del formulario <-> esquema de domicilio.
// ---------------------------------------------------------------------------------------------------------------------

/**
 * Cadena recortada de un valor enviado (lo que no es texto cuenta como vacío).
 *
 * @param mixed $v Valor.
 * @return string
 */
function islabeya_ent_str( $v ) {
	return is_string( $v ) ? trim( $v ) : '';
}

/**
 * Tarifa enviada por el formulario (`costo`, `min`, `max`) en el esquema de domicilio.
 *
 * @param mixed $a Datos del formulario.
 * @return array{costo:string,dias_min:string,dias_max:string}
 */
function islabeya_ent_tarifa_raw( $a ) {
	$a = is_array( $a ) ? $a : array();
	return array(
		'costo'    => islabeya_ent_str( $a['costo'] ?? '' ),
		'dias_min' => islabeya_ent_str( $a['min'] ?? '' ),
		'dias_max' => islabeya_ent_str( $a['max'] ?? '' ),
	);
}

/**
 * Lista de ids marcados (`[id] => 1`) de un arreglo del formulario.
 *
 * @param mixed $a Arreglo.
 * @return int[]
 */
function islabeya_ent_checked( $a ) {
	$out = array();
	foreach ( is_array( $a ) ? array_slice( $a, 0, ISLABEYA_DOM_MAX_ITEMS, true ) : array() as $id => $on ) {
		if ( $on && (int) $id > 0 ) {
			$out[] = (int) $id;
		}
	}
	return $out;
}

/**
 * Convierte lo enviado por el formulario de producto (`islabeya_dom`) en datos de `islabeya_domicilio_set` y valida.
 *
 * @param mixed $in `$_POST['islabeya_dom']` ya sin barras.
 * @return array{raw:array,errors:array<string,string>,map:array<int,int>} `errors` con las claves de campo de
 *         inc/domicilio.php (`zonas.N.costo`…) más `zonas` y `zonas.N.municipios`; `map` N => provincia.
 */
function islabeya_ent_product_raw( $in ) {
	$out = array(
		'raw'    => array(),
		'errors' => array(),
		'map'    => array(),
	);
	if ( ! is_array( $in ) || empty( $in['activo'] ) ) {
		return $out; // Sin domicilio: datos vacíos, borra el meta.
	}
	$raw = array( 'zonas' => array() ) + islabeya_ent_tarifa_raw( $in );
	foreach ( isset( $in['zonas'] ) && is_array( $in['zonas'] ) ? array_slice( $in['zonas'], 0, ISLABEYA_DOM_MAX_ITEMS, true ) : array() as $pid => $z ) {
		if ( ! is_array( $z ) || empty( $z['activa'] ) ) {
			continue;
		}
		$n       = count( $raw['zonas'] );
		$munis   = array();
		$tarifas = array();
		if ( 'municipios' === islabeya_ent_str( $z['modo'] ?? '' ) ) {
			$munis = islabeya_ent_checked( $z['municipios'] ?? array() );
			foreach ( $munis as $m ) {
				$tarifas[ $m ] = islabeya_ent_tarifa_raw( $z['tarifas'][ $m ] ?? array() );
			}
			if ( ! $munis && ! islabeya_provincia_cabecera( (int) $pid ) ) {
				$out['errors'][ 'zonas.' . $n . '.municipios' ] = __( 'Esta provincia no tiene cabecera definida: marca los municipios donde entregas.', 'temaislabeya' );
			} elseif ( ! $munis ) {
				$out['errors'][ 'zonas.' . $n . '.municipios' ] = __( 'Marca al menos un municipio o elige «Solo en la cabecera».', 'temaislabeya' );
			}
		} elseif ( ! islabeya_provincia_cabecera( (int) $pid ) ) {
			$out['errors'][ 'zonas.' . $n . '.municipios' ] = __( 'Esta provincia no tiene cabecera definida: marca los municipios donde entregas.', 'temaislabeya' );
		}
		$raw['zonas'][]   = array(
			'provincia'  => (int) $pid,
			'municipios' => $munis,
			'tarifas'    => $tarifas,
		) + islabeya_ent_tarifa_raw( $z );
		$out['map'][ $n ] = (int) $pid;
	}
	if ( ! $raw['zonas'] ) {
		$out['errors']['zonas'] = __( 'Marca al menos una provincia donde entregas a domicilio.', 'temaislabeya' );
	}
	$out['raw']     = $raw;
	$out['errors'] += islabeya_domicilio_normalize( $raw )['errors'];
	return $out;
}

/**
 * Convierte lo enviado por el formulario de ajustes de tienda (`islabeya_dtm`) en datos de `islabeya_domicilio_tienda_set`.
 *
 * @param mixed $in `$_POST['islabeya_dtm']` ya sin barras.
 * @return array{raw:array,errors:array<string,string>,rows:array<string,int>} `rows`: «provincias.ID» o «municipios.ID» => fila.
 */
function islabeya_ent_store_raw( $in ) {
	$out = array(
		'raw'    => array(),
		'errors' => array(),
		'rows'   => array(),
	);
	$in  = is_array( $in ) ? $in : array();
	$raw = array(
		'general'    => islabeya_ent_tarifa_raw( $in['general'] ?? array() ),
		'provincias' => array(),
		'municipios' => array(),
	);
	$geo = islabeya_ent_geo();
	foreach ( isset( $in['filas'] ) && is_array( $in['filas'] ) ? array_slice( $in['filas'], 0, ISLABEYA_DOM_MAX_ITEMS, true ) : array() as $i => $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$pid = (int) islabeya_ent_str( $row['provincia'] ?? '' );
		$mid = (int) islabeya_ent_str( $row['municipio'] ?? '' );
		$t   = islabeya_ent_tarifa_raw( $row );
		if ( ! $pid && ! $mid && '' === implode( '', $t ) ) {
			continue; // Fila en blanco.
		}
		if ( ! $pid || ! isset( $geo[ $pid ] ) ) {
			$out['errors'][ 'fila.' . $i . '.provincia' ] = __( 'Elige la provincia de esta tarifa.', 'temaislabeya' );
			continue;
		}
		$key = $mid ? 'municipios.' . $mid : 'provincias.' . $pid;
		if ( $mid && ! in_array( $mid, array_column( $geo[ $pid ]['municipios'], 'id' ), true ) ) {
			$out['errors'][ 'fila.' . $i . '.municipio' ] = __( 'Ese municipio no pertenece a la provincia elegida.', 'temaislabeya' );
			continue;
		}
		if ( isset( $out['rows'][ $key ] ) ) {
			$out['errors'][ 'fila.' . $i . '.provincia' ] = __( 'Ya tienes una tarifa para ese lugar.', 'temaislabeya' );
			continue;
		}
		if ( '' === implode( '', $t ) ) {
			$out['errors'][ 'fila.' . $i . '.costo' ] = __( 'Escribe un costo o un plazo, o quita esta fila.', 'temaislabeya' );
			continue;
		}
		$out['rows'][ $key ] = (int) $i;
		$raw[ $mid ? 'municipios' : 'provincias' ][ $mid ? $mid : $pid ] = $t;
	}
	$out['raw'] = $raw;
	// Los errores de campo del esquema se llevan a la fila que los causó.
	foreach ( islabeya_domicilio_normalize( $raw, 'tienda' )['errors'] as $path => $msg ) {
		$p = explode( '.', $path );
		if ( 3 === count( $p ) && isset( $out['rows'][ $p[0] . '.' . $p[1] ] ) ) {
			$out['errors'][ 'fila.' . $out['rows'][ $p[0] . '.' . $p[1] ] . '.' . ( 'dias_max' === $p[2] || 'dias_min' === $p[2] ? substr( $p[2], 5 ) : 'costo' ) ] = $msg;
		} else {
			$out['errors'][ $path ] = $msg;
		}
	}
	return $out;
}

/**
 * Estado de la petición: errores del producto y datos enviados, para volver a pintar el formulario con ellos.
 *
 * @param array|null $set `array( errors, input, map )` para fijarlo; null solo lee.
 * @return array
 */
function islabeya_ent_state( $set = null ) {
	static $state = array();
	if ( null !== $set ) {
		$state = $set;
	}
	return $state;
}

/**
 * Datos enviados por un formulario del panel, sin barras y con los textos saneados (null si no llegaron).
 *
 * @param string $key Clave de `$_POST`.
 * @return mixed
 */
function islabeya_ent_post( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Dokan verifica el nonce antes de los ganchos que llaman aquí.
	return isset( $_POST[ $key ] ) ? map_deep( wp_unslash( $_POST[ $key ] ), 'sanitize_text_field' ) : null;
}

/**
 * Tipo de envío enviado por el formulario de producto.
 *
 * @return string
 */
function islabeya_ent_posted_type() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Dokan verifica el nonce antes de los ganchos que llaman aquí.
	return isset( $_POST['shipping_type'] ) && is_string( $_POST['shipping_type'] ) ? sanitize_key( wp_unslash( $_POST['shipping_type'] ) ) : '';
}

/**
 * Valida el domicilio antes de que Dokan guarde el producto: con errores Dokan no guarda y repinta el formulario.
 *
 * @param array $errors Errores de Dokan.
 * @return array
 */
function islabeya_ent_validate_product( $errors ) {
	$input = islabeya_ent_post( 'islabeya_dom' );
	if ( 'recogida' !== islabeya_ent_posted_type() || null === $input ) {
		return $errors;
	}
	$res = islabeya_ent_product_raw( $input );
	islabeya_ent_state(
		array(
			'errors' => $res['errors'],
			'input'  => $input,
			'map'    => $res['map'],
		)
	);
	foreach ( $res['errors'] as $path => $msg ) {
		$p = explode( '.', $path );
		if ( 'zonas' === $p[0] && isset( $p[1] ) && isset( $res['map'][ (int) $p[1] ] ) ) {
			/* translators: 1: provincia, 2: aviso. */
			$errors[] = sprintf( __( 'Domicilio, %1$s: %2$s', 'temaislabeya' ), islabeya_ent_name( $res['map'][ (int) $p[1] ] ), $msg );
		} else {
			/* translators: %s: aviso. */
			$errors[] = sprintf( __( 'Domicilio: %s', 'temaislabeya' ), $msg );
		}
	}
	return $errors;
}
add_filter( 'dokan_can_edit_product', 'islabeya_ent_validate_product', 20 );

/**
 * Guarda el domicilio del producto (mismo patrón que `_shipping_type`: tras guardar en Dokan). Solo para el dueño del
 * producto y solo si el tipo es «recogida»; con otro tipo los datos se conservan sin tocar.
 *
 * @param int $product_id Producto.
 */
function islabeya_ent_save_product( $product_id ) {
	$input = islabeya_ent_post( 'islabeya_dom' );
	if ( 'recogida' !== islabeya_ent_posted_type() || null === $input || ! function_exists( 'dokan_is_product_author' ) || ! dokan_is_product_author( $product_id ) ) {
		return;
	}
	$res = islabeya_ent_product_raw( $input );
	if ( ! $res['errors'] ) {
		islabeya_domicilio_set( $product_id, $res['raw'] );
	}
}
add_action( 'dokan_new_product_added', 'islabeya_ent_save_product', 25 );
add_action( 'dokan_product_updated', 'islabeya_ent_save_product', 25 );

/**
 * Valida las tarifas de la tienda antes de que Dokan guarde los ajustes (errores en la lista de Dokan).
 *
 * @param WP_Error|mixed $result Resultado de la validación de Dokan.
 * @return WP_Error|mixed
 */
function islabeya_ent_validate_store( $result ) {
	$input = islabeya_ent_post( 'islabeya_dtm' );
	if ( null === $input ) {
		return $result;
	}
	$error = is_wp_error( $result ) ? $result : new WP_Error();
	foreach ( islabeya_ent_store_raw( $input )['errors'] as $path => $msg ) {
		$p = explode( '.', $path );
		if ( 'fila' === $p[0] && isset( $p[1] ) ) {
			/* translators: 1: número de fila, 2: aviso. */
			$error->add( 'islabeya_dtm', sprintf( __( 'Domicilio, tarifa %1$d: %2$s', 'temaislabeya' ), (int) $p[1] + 1, $msg ) );
		} else {
			/* translators: %s: aviso. */
			$error->add( 'islabeya_dtm', sprintf( __( 'Domicilio: %s', 'temaislabeya' ), $msg ) );
		}
	}
	return $error->has_errors() ? $error : $result;
}
add_filter( 'dokan_store_form_validation_error', 'islabeya_ent_validate_store', 30 );

/**
 * Guarda las tarifas de la tienda tras guardar los ajustes de Dokan.
 *
 * @param int $store_id Vendedor.
 */
function islabeya_ent_save_store( $store_id ) {
	$input = islabeya_ent_post( 'islabeya_dtm' );
	if ( null === $input || (int) dokan_get_current_user_id() !== (int) $store_id ) {
		return;
	}
	$res = islabeya_ent_store_raw( $input );
	if ( ! $res['errors'] ) {
		islabeya_domicilio_tienda_set( (int) $store_id, $res['raw'] );
	}
}
add_action( 'dokan_store_profile_saved', 'islabeya_ent_save_store' );

// ---------------------------------------------------------------------------------------------------------------------
// HTML.
// ---------------------------------------------------------------------------------------------------------------------

/**
 * Número para un campo de costo: coma decimal y sin ceros sobrantes.
 *
 * @param mixed $v Número o cadena.
 * @return string
 */
function islabeya_ent_num( $v ) {
	if ( null === $v || '' === $v ) {
		return '';
	}
	return is_numeric( $v ) ? rtrim( rtrim( number_format( (float) $v, 2, ',', '' ), '0' ), ',' ) : (string) $v;
}

/**
 * Los tres campos de una tarifa: costo, plazo mínimo y plazo máximo (los tres opcionales: vacío = hereda). El texto
 * «Hereda de…» y los marcadores los rellena el script (`data-ent-tarifa`).
 *
 * @param array $a `id`, `name` (prefijo del nombre), `v` (valores costo/min/max), `err` (errores costo/min/max),
 *                 `legend` (si va, el grupo es un fieldset con leyenda), `level` (nivel para el script), `hint` (si
 *                 muestra el texto «Hereda de…»), `row` (variante compacta de fila).
 */
function islabeya_ent_tarifa( array $a ) {
	$a      = wp_parse_args(
		$a,
		array(
			'id'     => '',
			'name'   => '',
			'v'      => array(),
			'err'    => array(),
			'legend' => '',
			'level'  => '',
			'hint'   => true,
			'row'    => false,
		)
	);
	$fields = array(
		'costo' => array( sprintf( /* translators: %s: código de moneda. */ __( 'Costo (%s)', 'temaislabeya' ), get_woocommerce_currency() ), 'decimal' ),
		'min'   => array( __( 'Plazo desde (días)', 'temaislabeya' ), 'numeric' ),
		'max'   => array( __( 'Plazo hasta (días)', 'temaislabeya' ), 'numeric' ),
	);
	$tag    = $a['legend'] ? 'fieldset' : 'div';
	?>
	<<?php echo esc_html( $tag ); ?> class="islabeya-ent-tarifa<?php echo $a['row'] ? ' islabeya-ent-tarifa--row' : ''; ?>" data-ent-tarifa="<?php echo esc_attr( $a['level'] ); ?>">
		<?php if ( $a['legend'] ) : ?>
			<legend class="islabeya-ent-tarifa__legend"><?php echo esc_html( $a['legend'] ); ?></legend>
		<?php endif; ?>
		<div class="islabeya-ent-tarifa__grid">
			<?php foreach ( $fields as $key => $f ) : ?>
				<?php
				$fid = $a['id'] . '-' . $key;
				$err = (string) ( $a['err'][ $key ] ?? '' );
				$val = (string) ( $a['v'][ $key ] ?? '' );
				$ids = array_filter( array( $a['hint'] ? $a['id'] . '-hint' : '', $fid . '-err' ) );
				?>
				<div class="islabeya-ent-f">
					<label class="islabeya-label" for="<?php echo esc_attr( $fid ); ?>"><?php echo esc_html( $f[0] ); ?></label>
					<input class="islabeya-field" type="text" inputmode="<?php echo esc_attr( $f[1] ); ?>" autocomplete="off" id="<?php echo esc_attr( $fid ); ?>" name="<?php echo esc_attr( $a['name'] . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $val ); ?>" data-ent-f="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( implode( ' ', $ids ) ); ?>"<?php echo $err ? ' aria-invalid="true"' : ''; ?>>
					<p class="islabeya-field-error" id="<?php echo esc_attr( $fid ); ?>-err" role="alert"<?php echo $err ? '' : ' hidden'; ?>><?php echo esc_html( $err ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $a['hint'] ) : ?>
			<p class="islabeya-ent-hint" id="<?php echo esc_attr( $a['id'] ); ?>-hint" data-ent-hint></p>
		<?php endif; ?>
	</<?php echo esc_html( $tag ); ?>>
	<?php
}

/**
 * Datos de domicilio del producto en la forma del formulario (`islabeya_dom`): los enviados si la petición falló y
 * hay que volver a pintarlos, y si no, los guardados.
 *
 * @param int $post_id Producto.
 * @return array
 */
function islabeya_ent_product_form( $post_id ) {
	$state = islabeya_ent_state();
	if ( ! empty( $state['input'] ) && is_array( $state['input'] ) ) {
		return $state['input'];
	}
	$dom = $post_id ? islabeya_domicilio_get( $post_id ) : array(
		'zonas' => array(),
	);
	if ( empty( $dom['zonas'] ) && null === ( $dom['costo'] ?? null ) && null === ( $dom['dias_min'] ?? null ) ) {
		return array();
	}
	$t    = static function ( $d ) {
		return array(
			'costo' => islabeya_ent_num( $d['costo'] ?? null ),
			'min'   => null === ( $d['dias_min'] ?? null ) ? '' : (string) $d['dias_min'],
			'max'   => null === ( $d['dias_max'] ?? null ) ? '' : (string) $d['dias_max'],
		);
	};
	$form = array( 'activo' => 1 ) + $t( $dom ) + array( 'zonas' => array() );
	foreach ( $dom['zonas'] as $z ) {
		$zone = array(
			'activa' => 1,
			'modo'   => $z['municipios'] ? 'municipios' : 'cabecera',
		) + $t( $z );
		foreach ( $z['municipios'] as $m ) {
			$zone['municipios'][ $m ] = 1;
		}
		foreach ( $z['tarifas'] as $m => $tar ) {
			$zone['tarifas'][ $m ] = $t( $tar );
		}
		$form['zonas'][ $z['provincia'] ] = $zone;
	}
	return $form;
}

/**
 * Errores de campo del producto repintados desde la petición fallida: id de campo sin sufijo => costo/min/max => texto.
 *
 * @return array<string,string>
 */
function islabeya_ent_product_errors() {
	$state = islabeya_ent_state();
	$out   = array();
	foreach ( (array) ( $state['errors'] ?? array() ) as $path => $msg ) {
		$p = explode( '.', $path );
		if ( 'zonas' !== $p[0] || ! isset( $p[1], $state['map'][ (int) $p[1] ] ) ) {
			if ( 'costo' === $p[0] || 'dias_min' === $p[0] || 'dias_max' === $p[0] ) {
				$out[ 'ent-g-' . ( 'costo' === $p[0] ? 'costo' : substr( $p[0], 5 ) ) ] = $msg;
			}
			continue;
		}
		$pid  = $state['map'][ (int) $p[1] ];
		$last = end( $p );
		if ( 'municipios' === $last ) {
			$out[ 'ent-z' . $pid . '-munis' ] = $msg;
		} elseif ( 'tarifas' === ( $p[2] ?? '' ) && isset( $p[3], $p[4] ) ) {
			$out[ 'ent-m' . (int) $p[3] . '-' . ( 'costo' === $p[4] ? 'costo' : substr( $p[4], 5 ) ) ] = $msg;
		} elseif ( in_array( $last, array( 'costo', 'dias_min', 'dias_max' ), true ) ) {
			$out[ 'ent-z' . $pid . '-' . ( 'costo' === $last ? 'costo' : substr( $last, 5 ) ) ] = $msg;
		}
	}
	if ( isset( $state['errors']['zonas'] ) ) {
		$out['ent-zonas'] = $state['errors']['zonas'];
	}
	return $out;
}

/**
 * Bloque «Domicilio (opcional)» del formulario de producto, dentro de la tarjeta «Entrega». Solo se ve con el tipo
 * «Recogida en la tienda» (el script lo muestra u oculta con el selector de tipo).
 *
 * @param int    $post_id Producto.
 * @param string $current Tipo de envío actual.
 */
function islabeya_ent_product_block( $post_id, $current ) {
	$form   = islabeya_ent_product_form( $post_id );
	$errors = islabeya_ent_product_errors();
	$on     = ! empty( $form['activo'] );
	$pickup = $post_id ? islabeya_pickup_info( $post_id ) : array();
	$where  = $pickup ? implode( ', ', array_filter( array( $pickup['provincia'], $pickup['municipio'] ) ) ) : '';
	$link   = function_exists( 'dokan_get_navigation_url' ) ? dokan_get_navigation_url( 'settings/store' ) : '';
	$tv     = static function ( $a ) {
		return array(
			'costo' => (string) ( $a['costo'] ?? '' ),
			'min'   => (string) ( $a['min'] ?? '' ),
			'max'   => (string) ( $a['max'] ?? '' ),
		);
	};
	?>
	<div class="islabeya-ent" id="islabeya-ent" data-ent-product data-pickup="<?php echo esc_attr( $where ); ?>"<?php echo 'recogida' === $current ? '' : ' hidden'; ?>>
		<h3 class="islabeya-ent__title"><?php esc_html_e( 'Domicilio (opcional)', 'temaislabeya' ); ?></h3>

		<?php if ( ! $pickup || ! $pickup['provincia'] || ! $pickup['municipio'] ) : ?>
			<div class="islabeya-ent-note islabeya-ent-note--warn" id="islabeya-ent-nostore">
				<?php islabeya_icon( 'triangle-exclamation' ); ?>
				<p>
					<strong><?php esc_html_e( 'Falta la dirección de tu tienda.', 'temaislabeya' ); ?></strong>
					<?php esc_html_e( 'Para vender con recogida en la tienda necesitamos su provincia y su municipio: tus clientes los verán en la ficha del producto.', 'temaislabeya' ); ?>
					<?php if ( $link ) : ?>
						<a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Completar en Ajustes > Tienda', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
					<?php endif; ?>
				</p>
			</div>
		<?php endif; ?>

		<p class="islabeya-ent-note islabeya-ent-note--info" data-ent-off<?php echo $on ? ' hidden' : ''; ?>>
			<?php islabeya_icon( 'circle-exclamation' ); ?>
			<span>
				<?php
				if ( $where ) {
					/* translators: %s: provincia y municipio de la tienda. */
					printf( esc_html__( 'Sin domicilio, este producto solo se podrá recoger en tu tienda (%s).', 'temaislabeya' ), esc_html( $where ) );
				} else {
					esc_html_e( 'Sin domicilio, este producto solo se podrá recoger en tu tienda.', 'temaislabeya' );
				}
				?>
			</span>
		</p>

		<label class="islabeya-ent-switch">
			<input type="checkbox" name="islabeya_dom[activo]" value="1" id="islabeya-ent-activo" aria-controls="islabeya-ent-panel"<?php checked( $on ); ?>>
			<span class="islabeya-ent-switch__text">
				<strong><?php esc_html_e( 'También entrego a domicilio', 'temaislabeya' ); ?></strong>
				<span><?php esc_html_e( 'Tus clientes de las provincias y municipios que marques podrán pedir que les lleves el producto.', 'temaislabeya' ); ?></span>
			</span>
		</label>

		<div class="islabeya-ent-panel" id="islabeya-ent-panel" data-ent-panel<?php echo $on ? '' : ' hidden'; ?>>
			<div class="islabeya-ent-note islabeya-ent-note--key" role="note">
				<?php islabeya_icon( 'circle-exclamation' ); ?>
				<p>
					<strong><?php esc_html_e( 'Cómo funciona', 'temaislabeya' ); ?></strong>
					<?php esc_html_e( 'Si marcas una provincia, entregas a domicilio solo en su cabecera. Marca también los municipios donde entregas.', 'temaislabeya' ); ?>
				</p>
			</div>

			<fieldset class="islabeya-ent-step" aria-describedby="ent-zonas-err">
				<legend class="islabeya-ent-step__title"><?php esc_html_e( 'Provincias donde entregas', 'temaislabeya' ); ?></legend>
				<div class="islabeya-ent-provs">
					<?php foreach ( islabeya_ent_geo() as $p ) : ?>
						<label class="islabeya-ent-check">
							<input type="checkbox" name="islabeya_dom[zonas][<?php echo esc_attr( $p['id'] ); ?>][activa]" value="1" data-ent-prov="<?php echo esc_attr( $p['id'] ); ?>"<?php checked( ! empty( $form['zonas'][ $p['id'] ]['activa'] ) ); ?>>
							<span><?php echo esc_html( $p['nombre'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<p class="islabeya-field-error" id="ent-zonas-err" role="alert"<?php echo isset( $errors['ent-zonas'] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors['ent-zonas'] ?? '' ); ?></p>
			</fieldset>

			<div class="islabeya-ent-zones">
				<?php foreach ( islabeya_ent_geo() as $p ) : ?>
					<?php
					$zid    = $p['id'];
					$z      = $form['zonas'][ $zid ] ?? array();
					$cab    = $p['cabecera'];
					$modo   = $cab ? ( 'municipios' === ( $z['modo'] ?? '' ) ? 'municipios' : 'cabecera' ) : 'municipios';
					$munis  = array_filter( $p['municipios'], static fn( $m ) => $m['id'] !== $cab );
					$marked = (array) ( $z['municipios'] ?? array() );
					?>
					<section class="islabeya-ent-zone" data-ent-zone="<?php echo esc_attr( $zid ); ?>" aria-labelledby="ent-z<?php echo esc_attr( $zid ); ?>-title"<?php echo empty( $z['activa'] ) ? ' hidden' : ''; ?>>
						<h4 class="islabeya-ent-zone__title" id="ent-z<?php echo esc_attr( $zid ); ?>-title"><?php echo esc_html( $p['nombre'] ); ?></h4>

						<?php if ( $cab ) : ?>
							<p class="islabeya-ent-note islabeya-ent-note--info">
								<?php islabeya_icon( 'circle-exclamation' ); ?>
								<span>
									<?php
									/* translators: %s: nombre de la cabecera de la provincia. */
									printf( esc_html__( 'Entregas a domicilio en la cabecera: %s.', 'temaislabeya' ), '<strong>' . esc_html( islabeya_ent_name( $cab ) ) . '</strong>' );
									?>
								</span>
							</p>
							<fieldset class="islabeya-ent-modo">
								<legend class="islabeya-label"><?php esc_html_e( '¿Dónde más entregas en esta provincia?', 'temaislabeya' ); ?></legend>
								<label class="islabeya-ent-radio"><input type="radio" name="islabeya_dom[zonas][<?php echo esc_attr( $zid ); ?>][modo]" value="cabecera" data-ent-modo<?php checked( $modo, 'cabecera' ); ?>><span><?php esc_html_e( 'Solo en la cabecera', 'temaislabeya' ); ?></span></label>
								<label class="islabeya-ent-radio"><input type="radio" name="islabeya_dom[zonas][<?php echo esc_attr( $zid ); ?>][modo]" value="municipios" data-ent-modo<?php checked( $modo, 'municipios' ); ?>><span><?php esc_html_e( 'Añadir municipios', 'temaislabeya' ); ?></span></label>
							</fieldset>
						<?php else : ?>
							<p class="islabeya-ent-note islabeya-ent-note--warn">
								<?php islabeya_icon( 'triangle-exclamation' ); ?>
								<span><strong><?php esc_html_e( 'Esta provincia no tiene cabecera definida.', 'temaislabeya' ); ?></strong> <?php esc_html_e( 'Marca los municipios donde entregas: sin municipios no se entrega a domicilio aquí.', 'temaislabeya' ); ?></span>
							</p>
							<input type="hidden" name="islabeya_dom[zonas][<?php echo esc_attr( $zid ); ?>][modo]" value="municipios" data-ent-modo-fixed>
						<?php endif; ?>

						<fieldset class="islabeya-ent-munis" data-ent-munis aria-describedby="ent-z<?php echo esc_attr( $zid ); ?>-munis-err"<?php echo 'municipios' === $modo ? '' : ' hidden'; ?>>
							<legend class="islabeya-label"><?php esc_html_e( 'Municipios donde entregas', 'temaislabeya' ); ?></legend>
							<div class="islabeya-ent-provs">
								<?php foreach ( $munis as $m ) : ?>
									<label class="islabeya-ent-check">
										<input type="checkbox" name="islabeya_dom[zonas][<?php echo esc_attr( $zid ); ?>][municipios][<?php echo esc_attr( $m['id'] ); ?>]" value="1" data-ent-muni="<?php echo esc_attr( $m['id'] ); ?>"<?php checked( ! empty( $marked[ $m['id'] ] ) ); ?>>
										<span><?php echo esc_html( $m['nombre'] ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<p class="islabeya-field-error" id="ent-z<?php echo esc_attr( $zid ); ?>-munis-err" role="alert"<?php echo isset( $errors[ 'ent-z' . $zid . '-munis' ] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors[ 'ent-z' . $zid . '-munis' ] ?? '' ); ?></p>
						</fieldset>

						<?php
						islabeya_ent_tarifa(
							array(
								'id'     => 'ent-z' . $zid,
								'name'   => 'islabeya_dom[zonas][' . $zid . ']',
								'v'      => $tv( $z ),
								'err'    => array(
									'costo' => $errors[ 'ent-z' . $zid . '-costo' ] ?? '',
									'min'   => $errors[ 'ent-z' . $zid . '-min' ] ?? '',
									'max'   => $errors[ 'ent-z' . $zid . '-max' ] ?? '',
								),
								'legend' => $cab ? sprintf( /* translators: %s: provincia. */ __( 'Costo y plazo en %s (opcional)', 'temaislabeya' ), $p['nombre'] ) : sprintf( /* translators: %s: provincia. */ __( 'Costo y plazo en los municipios de %s (opcional)', 'temaislabeya' ), $p['nombre'] ),
								'level'  => 'pp:' . $zid,
							)
						);
						?>

						<div class="islabeya-ent-mrows" data-ent-mrows>
							<?php foreach ( $munis as $m ) : ?>
								<?php $mid = $m['id']; ?>
								<div class="islabeya-ent-mrow" data-ent-mrow="<?php echo esc_attr( $mid ); ?>"<?php echo ! empty( $marked[ $mid ] ) ? '' : ' hidden'; ?>>
									<p class="islabeya-ent-mrow__name"><?php echo esc_html( $m['nombre'] ); ?><span class="islabeya-ent-mrow__opt"> <?php esc_html_e( '(costo y plazo propios, opcional)', 'temaislabeya' ); ?></span></p>
									<?php
									islabeya_ent_tarifa(
										array(
											'id'    => 'ent-m' . $mid,
											'name'  => 'islabeya_dom[zonas][' . $zid . '][tarifas][' . $mid . ']',
											'v'     => $tv( (array) ( $z['tarifas'][ $mid ] ?? array() ) ),
											'err'   => array(
												'costo' => $errors[ 'ent-m' . $mid . '-costo' ] ?? '',
												'min'   => $errors[ 'ent-m' . $mid . '-min' ] ?? '',
												'max'   => $errors[ 'ent-m' . $mid . '-max' ] ?? '',
											),
											'level' => 'pm:' . $zid . ':' . $mid,
											'row'   => true,
										)
									);
									?>
								</div>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endforeach; ?>
			</div>

			<?php
			islabeya_ent_tarifa(
				array(
					'id'     => 'ent-g',
					'name'   => 'islabeya_dom',
					'v'      => $tv( $form ),
					'err'    => array(
						'costo' => $errors['ent-g-costo'] ?? '',
						'min'   => $errors['ent-g-min'] ?? '',
						'max'   => $errors['ent-g-max'] ?? '',
					),
					'legend' => __( 'Costo y plazo general de este producto (opcional)', 'temaislabeya' ),
					'level'  => 'pg',
				)
			);
			?>
			<p class="islabeya-ent-help"><?php esc_html_e( 'Manda el más específico: el municipio sobre la provincia, la provincia sobre el costo general del producto, y el producto sobre las tarifas de tu tienda. Lo que dejes vacío se hereda del siguiente nivel.', 'temaislabeya' ); ?>
				<?php esc_html_e( 'Si no pones un costo propio aquí, este producto va en el viaje de tu tienda (se cobra una sola vez por pedido, sean 1 o 10 productos). Si lo pones, el producto se cobra aparte: su costo, una sola vez por pedido y no por unidad.', 'temaislabeya' ); ?>
				<?php if ( function_exists( 'dokan_get_navigation_url' ) ) : ?>
					<a href="<?php echo esc_url( dokan_get_navigation_url( 'settings/store' ) ); ?>#islabeya-set-dom-title" target="_blank" rel="noopener"><?php esc_html_e( 'Tarifas de mi tienda', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
				<?php endif; ?>
			</p>
		</div>

		<section class="islabeya-ent-preview" aria-labelledby="islabeya-ent-preview-title" data-ent-preview>
			<h3 class="islabeya-ent-step__title" id="islabeya-ent-preview-title"><?php esc_html_e( 'Vista previa: lo que verá el cliente', 'temaislabeya' ); ?></h3>
			<ul class="islabeya-ent-preview__list" data-ent-preview-list></ul>
		</section>
	</div>
	<?php
}

/**
 * Fila de tarifa de la tienda (ajustes): provincia, municipio (opcional), costo y plazo, y quitar. La plantilla
 * `__i__` sirve para añadir filas desde el script.
 *
 * @param int|string $i      Índice de la fila.
 * @param array      $row    `provincia`, `municipio`, `costo`, `min`, `max`.
 * @param array      $errors `provincia`, `municipio`, `costo`, `min`, `max` => texto.
 */
function islabeya_ent_store_row( $i, array $row, array $errors = array() ) {
	$geo  = islabeya_ent_geo();
	$prov = (int) ( $row['provincia'] ?? 0 );
	$muni = (int) ( $row['municipio'] ?? 0 );
	$popt = array();
	foreach ( $geo as $p ) {
		$popt[ $p['id'] ] = $p['nombre'];
	}
	$mopt = array( 0 => __( 'Toda la provincia', 'temaislabeya' ) );
	foreach ( $geo[ $prov ]['municipios'] ?? array() as $m ) {
		$mopt[ $m['id'] ] = $m['nombre'];
	}
	$base = 'islabeya-dtm-' . $i;
	$name = 'islabeya_dtm[filas][' . $i . ']';
	?>
	<li class="islabeya-ent-row" data-ent-row>
		<p class="islabeya-ent-row__title" id="<?php echo esc_attr( $base ); ?>-title" data-ent-row-title><?php echo $prov ? esc_html( $popt[ $prov ] . ( $muni ? ', ' . ( $mopt[ $muni ] ?? '' ) : '' ) ) : esc_html__( 'Tarifa nueva', 'temaislabeya' ); ?></p>
		<div class="islabeya-ent-row__place">
			<div class="islabeya-ent-f">
				<label class="islabeya-label" for="<?php echo esc_attr( $base ); ?>-provincia"><?php esc_html_e( 'Provincia', 'temaislabeya' ); ?></label>
				<?php
				echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
					array(
						'id'          => $base . '-provincia',
						'name'        => $name . '[provincia]',
						'options'     => $popt,
						'value'       => $prov,
						'placeholder' => __( 'Elige la provincia', 'temaislabeya' ),
						'attrs'       => array(
							'aria-describedby'  => $base . '-provincia-err',
							'aria-invalid'      => ! empty( $errors['provincia'] ) ? 'true' : null,
							'data-ent-prov-sel' => '',
						),
					)
				);
				?>
				<p class="islabeya-field-error" id="<?php echo esc_attr( $base ); ?>-provincia-err" role="alert"<?php echo ! empty( $errors['provincia'] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors['provincia'] ?? '' ); ?></p>
			</div>
			<div class="islabeya-ent-f">
				<label class="islabeya-label" for="<?php echo esc_attr( $base ); ?>-municipio"><?php esc_html_e( 'Municipio', 'temaislabeya' ); ?></label>
				<?php
				echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
					array(
						'id'       => $base . '-municipio',
						'name'     => $name . '[municipio]',
						'options'  => $mopt,
						'value'    => $muni,
						'disabled' => ! $prov,
						'attrs'    => array(
							'data-isla-disabled-text' => __( 'Elige primero la provincia', 'temaislabeya' ),
							'aria-describedby'        => $base . '-municipio-err',
							'data-ent-muni-sel'       => '',
						),
					)
				);
				?>
				<p class="islabeya-field-error" id="<?php echo esc_attr( $base ); ?>-municipio-err" role="alert"<?php echo ! empty( $errors['municipio'] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors['municipio'] ?? '' ); ?></p>
			</div>
		</div>
		<?php
		islabeya_ent_tarifa(
			array(
				'id'    => $base,
				'name'  => $name,
				'v'     => $row,
				'err'   => $errors,
				'level' => 'row',
				'row'   => true,
			)
		);
		?>
		<button type="button" class="islabeya-ent-row__remove" data-ent-remove><?php islabeya_icon( 'trash-can-regular' ); ?><span><?php esc_html_e( 'Quitar', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( 'esta tarifa', 'temaislabeya' ); ?></span></span></button>
	</li>
	<?php
}

/**
 * Tarjeta «Domicilio: tarifas y plazos de mi tienda» de Ajustes > Tienda (dentro del formulario de Dokan).
 *
 * @param int $vendor_id Vendedor.
 */
function islabeya_ent_store_card( $vendor_id ) {
	$tienda = islabeya_domicilio_tienda_get( $vendor_id );
	$t      = static function ( $d ) {
		return array(
			'costo' => islabeya_ent_num( $d['costo'] ?? null ),
			'min'   => null === ( $d['dias_min'] ?? null ) ? '' : (string) $d['dias_min'],
			'max'   => null === ( $d['dias_max'] ?? null ) ? '' : (string) $d['dias_max'],
		);
	};
	$rows   = array();
	foreach ( $tienda['provincias'] as $pid => $d ) {
		$rows[] = array( 'provincia' => $pid ) + $t( $d );
	}
	foreach ( $tienda['municipios'] as $mid => $d ) {
		$term = get_term( $mid, 'provincia' );
		if ( $term instanceof WP_Term ) {
			$rows[] = array(
				'provincia' => (int) $term->parent,
				'municipio' => $mid,
			) + $t( $d );
		}
	}
	$cur = get_woocommerce_currency();
	?>
	<section class="islabeya-set-card islabeya-ent-store" aria-labelledby="islabeya-set-dom-title" data-ent-store id="domicilio">
		<div class="islabeya-set-card__head">
			<h2 class="islabeya-set-card__title" id="islabeya-set-dom-title"><?php esc_html_e( 'Domicilio: tarifas y plazos de mi tienda', 'temaislabeya' ); ?></h2>
			<p class="islabeya-set-card__lead"><?php esc_html_e( 'Si entregas productos a domicilio, aquí dices cuánto cobras y en cuántos días llegan. Es opcional: lo que dejes vacío usa el valor por defecto de IslaBeya.', 'temaislabeya' ); ?></p>
		</div>

		<div class="islabeya-ent-note islabeya-ent-note--key" role="note">
			<?php islabeya_icon( 'circle-exclamation' ); ?>
			<div>
				<p><strong><?php esc_html_e( 'Cómo se elige la tarifa', 'temaislabeya' ); ?></strong></p>
				<ol class="islabeya-ent-order">
					<li><?php esc_html_e( 'Lo que pongas en el propio producto manda sobre tu tienda.', 'temaislabeya' ); ?></li>
					<li><?php esc_html_e( 'El municipio manda sobre la provincia, y la provincia sobre la tarifa general.', 'temaislabeya' ); ?></li>
					<li><?php esc_html_e( 'El costo de tu tienda es el costo por viaje: se cobra una sola vez por pedido, sean 1 o 10 productos o unidades. Los productos con costo propio se cobran aparte.', 'temaislabeya' ); ?></li>
				</ol>
				<p>
					<?php
					/* translators: %s: código de moneda. */
					echo esc_html( sprintf( __( 'Ejemplo: tarifa general 5 %1$s en 5 a 7 días, Holguín 3 %1$s y Gibara 2 %1$s. Un cliente en Gibara paga 2 %1$s, en cualquier otro lugar de Holguín paga 3 %1$s y en el resto del país, 5 %1$s.', 'temaislabeya' ), $cur ) );
					?>
				</p>
			</div>
		</div>

		<?php
		islabeya_ent_tarifa(
			array(
				'id'     => 'islabeya-dtm-g',
				'name'   => 'islabeya_dtm[general]',
				'v'      => $t( $tienda['general'] ),
				'legend' => __( 'Tarifa general de mi tienda', 'temaislabeya' ),
				'level'  => 'tg',
			)
		);
		?>

		<div class="islabeya-ent-rows">
			<h3 class="islabeya-ent-step__title" id="islabeya-dtm-rows-title"><?php esc_html_e( 'Tarifas por provincia o municipio', 'temaislabeya' ); ?></h3>
			<p class="islabeya-ent-help" id="islabeya-dtm-rows-help"><?php esc_html_e( 'Añade una tarifa para un lugar concreto. Si eliges solo la provincia, vale para todos sus municipios.', 'temaislabeya' ); ?></p>
			<p class="islabeya-ent-empty" data-ent-empty<?php echo $rows ? ' hidden' : ''; ?>><?php esc_html_e( 'Todavía no tienes tarifas por lugar. Pulsa «Añadir tarifa» para crear la primera.', 'temaislabeya' ); ?></p>
			<ul class="islabeya-ent-rowlist" data-ent-rowlist aria-labelledby="islabeya-dtm-rows-title" aria-describedby="islabeya-dtm-rows-help">
				<?php foreach ( $rows as $i => $row ) : ?>
					<?php islabeya_ent_store_row( $i, $row ); ?>
				<?php endforeach; ?>
			</ul>
			<template id="islabeya-ent-row-tpl" data-next="<?php echo esc_attr( count( $rows ) ); ?>">
				<?php islabeya_ent_store_row( '__i__', array() ); ?>
			</template>
			<button type="button" class="islabeya-btn islabeya-btn--secondary islabeya-ent-add" data-ent-add><?php islabeya_icon( 'plus' ); ?><?php esc_html_e( 'Añadir tarifa', 'temaislabeya' ); ?></button>
		</div>

		<section class="islabeya-ent-preview" aria-labelledby="islabeya-dtm-preview-title">
			<h3 class="islabeya-ent-step__title" id="islabeya-dtm-preview-title"><?php esc_html_e( 'Vista previa', 'temaislabeya' ); ?></h3>
			<p class="islabeya-ent-help"><?php esc_html_e( 'Elige un lugar y mira lo que pagaría y esperaría un cliente con un producto que no tiene tarifa propia.', 'temaislabeya' ); ?></p>
			<div class="islabeya-ent-row__place">
				<div class="islabeya-ent-f">
					<label class="islabeya-label" for="islabeya-dtm-pv-prov"><?php esc_html_e( 'Cliente en la provincia', 'temaislabeya' ); ?></label>
					<?php
					$popt = array();
					foreach ( islabeya_ent_geo() as $p ) {
						$popt[ $p['id'] ] = $p['nombre'];
					}
					echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
						array(
							'id'          => 'islabeya-dtm-pv-prov',
							'name'        => '',
							'options'     => $popt,
							'placeholder' => __( 'Elige la provincia', 'temaislabeya' ),
							'attrs'       => array( 'data-ent-pv-prov' => '' ),
						)
					);
					?>
				</div>
				<div class="islabeya-ent-f">
					<label class="islabeya-label" for="islabeya-dtm-pv-muni"><?php esc_html_e( 'y el municipio', 'temaislabeya' ); ?></label>
					<?php
					echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
						array(
							'id'       => 'islabeya-dtm-pv-muni',
							'name'     => '',
							'options'  => array( 0 => __( 'Cualquier municipio', 'temaislabeya' ) ),
							'disabled' => true,
							'attrs'    => array(
								'data-ent-pv-muni'        => '',
								'data-isla-disabled-text' => __( 'Elige primero la provincia', 'temaislabeya' ),
							),
						)
					);
					?>
				</div>
			</div>
			<p class="islabeya-ent-preview__out" data-ent-pv-out role="status"></p>
		</section>
	</section>
	<?php
}

/**
 * Pinta la tarjeta de tarifas en el formulario de ajustes de la tienda (gancho propio de dokan/settings/store-form.php).
 */
function islabeya_ent_store_hook() {
	islabeya_ent_store_card( (int) dokan_get_current_user_id() );
}
add_action( 'islabeya_set_after_address', 'islabeya_ent_store_hook' );
