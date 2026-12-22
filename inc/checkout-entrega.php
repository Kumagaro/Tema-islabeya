<?php
/**
 * Checkout con entrega mixta (spec-entrega-v2 §4 y §5): cómo recibirá el cliente CADA línea del carrito según la
 * provincia/municipio de entrega y su elección (recogida, domicilio o cabecera de provincia), cargos de domicilio por
 * tienda, validación en servidor y copia (snapshot) de la entrega en cada línea del pedido.
 *
 * Todo sale del servidor: el cliente solo envía provincia, municipio y su elección por línea (`islabeya_entrega[clave]`);
 * costos y plazos se recalculan siempre aquí. La pintura está en inc/checkout-entrega-ui.php.
 *
 * @see docs/spec-entrega-v2.md, docs/pasos-entrega-v2-e4.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_ENTREGA_META    = '_islabeya_entrega';
const ISLABEYA_ENTREGA_VERSION = 1;

/**
 * Datos enviados por el formulario del checkout: `post_data` de la revisión AJAX más el POST (nunca la sesión).
 *
 * @return array
 */
function islabeya_checkout_post() {
	$post = array();
	if ( ! empty( $_POST['post_data'] ) && is_string( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		parse_str( wp_unslash( $_POST['post_data'] ), $post ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	return array_merge( $post, wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
}

/**
 * Municipio de entrega (término hijo de la provincia elegida); 0 si no hay o no es de esa provincia.
 *
 * @return int term_id.
 */
function islabeya_checkout_municipio_envio() {
	$post  = islabeya_checkout_post();
	$state = isset( $post['shipping_state'] ) && is_string( $post['shipping_state'] ) ? sanitize_text_field( $post['shipping_state'] ) : '';
	$city  = isset( $post['shipping_city'] ) && is_string( $post['shipping_city'] ) ? sanitize_text_field( $post['shipping_city'] ) : '';
	$term  = islabeya_checkout_municipio_term( $state, $city );
	return $term ? (int) $term->term_id : 0;
}

/**
 * Elección del cliente por línea (`islabeya_entrega[clave]` = recogida|domicilio), solo claves de carrito con valor válido.
 *
 * @return array<string,string>
 */
function islabeya_checkout_elecciones() {
	$raw = islabeya_checkout_post()['islabeya_entrega'] ?? array();
	$out = array();
	foreach ( is_array( $raw ) ? $raw : array() as $key => $value ) {
		if ( is_string( $key ) && is_string( $value ) && preg_match( '/^[a-f0-9]{32}$/', $key ) && in_array( $value, array( 'recogida', 'domicilio' ), true ) ) {
			$out[ $key ] = $value;
		}
	}
	return $out;
}

/**
 * Estado de la entrega del carrito para una provincia, municipio y elecciones (por defecto, las del formulario).
 *
 * Forma de cada línea: `recogida`, `domicilio` o `cabecera` (motos y regla de transportista: solo hasta la cabecera).
 * - Productos de recogida (R1) con domicilio en la provincia: `elegible`; el cliente elige (por defecto, recogida).
 *   Con `domicilio` y un municipio fuera de la zona, la línea sigue en `domicilio` con `valida` falso (el servidor la rechaza).
 * - Sin domicilio en la provincia (o excluidos por R2b/R5): recogida obligatoria (`forzada`).
 *
 * Modo del paso «Entrega» (siempre se muestra, con provincia y datos del destinatario o de quien recoge obligatorios):
 * `recogida` (nada se lleva: no se pide dirección), `cabecera` (se pide solo hasta la cabecera de provincia) o `full`
 * (hay domicilio: dirección completa).
 *
 * Disponibilidad por provincia (spec §4): una línea cuyo producto no se puede comprar para la provincia elegida queda
 * `bloqueada` (con `motivo_bloqueo`) y el paso y el envío final la rechazan; `restriccion` avisa de dónde sí se vende.
 *
 * @param int|null   $province  Provincia (term_id raíz); null = la del formulario.
 * @param int|null   $municipio Municipio (term_id); null = el del formulario; 0 = cabecera.
 * @param array|null $choices   Elecciones por clave de línea; null = las del formulario.
 * @return array{lineas:array<string,array>,provincia_id:int,provincia:string,municipio_id:int,formas:array<string,int>,n_formas:int,recogida:bool,bloqueadas:string[],mode:string}
 */
function islabeya_checkout_estado( $province = null, $municipio = null, $choices = null ) {
	$province  = null === $province ? islabeya_checkout_provincia_envio() : (int) $province;
	$municipio = null === $municipio ? islabeya_checkout_municipio_envio() : (int) $municipio;
	$choices   = null === $choices ? islabeya_checkout_elecciones() : $choices;
	$term      = $province ? get_term( $province, 'provincia' ) : null;
	$estado    = array(
		'lineas'       => array(),
		'provincia_id' => $province,
		'provincia'    => $term instanceof WP_Term ? $term->name : '',
		'municipio_id' => $municipio,
		'formas'       => array(
			'domicilio' => 0,
			'cabecera'  => 0,
			'recogida'  => 0,
		),
		'n_formas'     => 0,
		'recogida'     => false,
		'bloqueadas'   => array(),
		'mode'         => 'recogida',
	);
	if ( ! WC()->cart || WC()->cart->is_empty() ) {
		return $estado;
	}
	foreach ( WC()->cart->get_cart() as $key => $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof WC_Product ) {
			continue;
		}
		$pid    = ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'];
		$parent = (int) $item['product_id'];
		$info   = islabeya_delivery_info( $pid, $province );
		$rule   = $info['rule'];
		$choice = $choices[ $key ] ?? 'recogida';
		$seller = islabeya_product_store( wc_get_product( $parent ) );
		$line   = array(
			'key'               => (string) $key,
			'nombre'            => $product->get_name(),
			'qty'               => (int) $item['quantity'],
			'product_id'        => $parent,
			'vendor_id'         => (int) get_post_field( 'post_author', $parent ),
			'tienda'            => $seller ? $seller['name'] : '',
			'rule'              => $rule,
			'forma'             => 'recogida',
			'elegible'          => false,
			'eleccion'          => 'recogida',
			'eleccion_invalida' => false,
			'valida'            => true,
			'forzada'           => false,
			'motivo'            => '',
			'etiqueta'          => $info['ship']['text'],
			'nota'              => $info['note'],
			'costo'             => 0.0,
			'dias'              => $info['days'],
			'origen'            => '',
			'opcion'            => null,
			'zona_texto'        => '',
			'destino'           => array(
				'provincia_id' => 0,
				'provincia'    => '',
				'municipio_id' => 0,
				'municipio'    => '',
			),
			'pickup'            => array(),
			'hay_zonas'         => false,
			'bloqueada'         => ! islabeya_delivery_disponible( $info, $province ),
			'motivo_bloqueo'    => $info['disponibilidad']['motivo'],
			'restriccion'       => $info['disponibilidad']['texto'],
		);

		if ( 'R1' === $rule ) {
			$line['pickup'] = islabeya_pickup_info( $parent );
			$zona           = null;
			foreach ( islabeya_domicilio_zonas( $product ) as $z ) {
				if ( $z['ambitos'] ) {
					$line['hay_zonas'] = true;
					if ( $province && $z['provincia_id'] === $province ) {
						$zona = $z;
					}
				}
			}
			if ( $zona ) {
				$line['elegible']   = true;
				$line['eleccion']   = $choice;
				$res                = islabeya_domicilio_resolver( $product, $province, $municipio );
				$line['valida']     = $res['disponible'];
				$costos             = wp_list_pluck( $zona['ambitos'], 'costo' );
				$ref                = $res['disponible'] ? $res : $zona['ambitos'][0];
				$line['opcion']     = array(
					'costo'  => $res['disponible'] ? $res['costo'] : (float) min( $costos ),
					'desde'  => ! $res['disponible'] && count( array_unique( $costos ) ) > 1,
					'dias'   => $ref['dias'],
					'origen' => $ref['origen'],
				);
				$line['zona_texto'] = implode(
					', ',
					array_map(
						static function ( $a ) {
							return 'cabecera' === $a['ambito'] ? $a['municipio'] . ' (' . __( 'cabecera', 'temaislabeya' ) . ')' : $a['municipio'];
						},
						$zona['ambitos']
					)
				);
				if ( 'domicilio' === $choice ) {
					$line['forma']  = 'domicilio';
					$line['costo']  = $res['disponible'] ? $res['costo'] : 0.0;
					$line['dias']   = $line['opcion']['dias'];
					$line['origen'] = $res['disponible'] ? $res['origen'] : '';
					/* translators: %s: provincia */
					$line['etiqueta'] = sprintf( __( 'Domicilio a %s', 'temaislabeya' ), $estado['provincia'] );
				}
			} else {
				$line['eleccion_invalida'] = 'domicilio' === $choice;
				if ( $province && $line['hay_zonas'] ) {
					/* translators: %s: provincia */
					$line['motivo']  = sprintf( __( 'No lo llevamos a domicilio a %s: solo se recoge en la tienda.', 'temaislabeya' ), $estado['provincia'] );
					$line['forzada'] = true;
				}
			}
		} elseif ( in_array( $rule, array( 'R2b', 'R5' ), true ) ) {
			$line['forma']   = 'recogida';
			$line['forzada'] = true;
			$line['pickup']  = islabeya_pickup_info( $parent );
			/* translators: %s: provincia */
			$line['motivo'] = sprintf( __( 'No lo llevamos a domicilio a %s: solo se recoge en la tienda.', 'temaislabeya' ), $estado['provincia'] );
		} elseif ( 'R2' === $rule ) {
			$line['forma']  = 'cabecera';
			$line['origen'] = 'transportista';
		} else {
			$line['forma']  = 'domicilio';
			$line['origen'] = 'gratis';
		}
		if ( 'domicilio' === $line['forma'] || 'cabecera' === $line['forma'] ) {
			$line['destino']['provincia_id'] = $province;
			$line['destino']['provincia']    = $estado['provincia'];
			if ( 'cabecera' === $line['forma'] && $province && islabeya_provincia_cabecera( $province ) ) {
				$line['destino']['municipio_id'] = islabeya_provincia_cabecera( $province );
				$line['destino']['municipio']    = get_term( $line['destino']['municipio_id'], 'provincia' )->name;
			} elseif ( 'domicilio' === $line['forma'] && $municipio ) {
				$line['destino']['municipio_id'] = $municipio;
				$line['destino']['municipio']    = get_term( $municipio, 'provincia' )->name;
			}
		}
		if ( $line['bloqueada'] ) {
			/* translators: %s: provincia */
			$line['motivo']         = sprintf( __( 'No disponible en %s.', 'temaislabeya' ), $estado['provincia'] );
			$estado['bloqueadas'][] = (string) $key;
		}
		++$estado['formas'][ $line['forma'] ];
		$estado['lineas'][ $key ] = $line;
	}
	// Domicilio por viaje: un cargo por tienda; las líneas llevan su parte para pintarlo igual en todas partes.
	$rows = array();
	foreach ( $estado['lineas'] as $key => $l ) {
		if ( 'R1' === $l['rule'] && 'domicilio' === $l['forma'] && $l['valida'] ) {
			$rows[] = array(
				'key'        => (string) $key,
				'vendor_id'  => $l['vendor_id'],
				'product_id' => $l['product_id'],
				'costo'      => $l['costo'],
				'origen'     => $l['origen'],
			);
		}
	}
	foreach ( islabeya_domicilio_viajes( $rows ) as $t ) {
		foreach ( $t['lines'] as $key => $v ) {
			$estado['lineas'][ $key ]['viaje'] = $v;
			$estado['lineas'][ $key ]['costo'] = $v['cobro'];
		}
	}
	$estado['n_formas'] = count( array_filter( $estado['formas'] ) );
	$estado['recogida'] = $estado['formas']['recogida'] > 0;

	if ( $estado['formas']['domicilio'] ) {
		$estado['mode'] = 'full';
	} elseif ( $estado['formas']['cabecera'] ) {
		$estado['mode'] = 'cabecera';
	}
	return $estado;
}

/**
 * Cargos de domicilio por tienda: `add_fee` por tienda con importe > 0, sin impuestos (spec §4/§7.3). Solo cuentan las
 * líneas de recogida con domicilio elegido y válido; el importe sale de islabeya_domicilio_cart_fees(), nunca del cliente.
 *
 * @param WC_Cart $cart Carrito.
 */
function islabeya_checkout_cargos_domicilio( $cart ) {
	if ( ( is_admin() && ! wp_doing_ajax() ) || ! islabeya_checkout_provincia_envio() ) {
		return;
	}
	$estado  = islabeya_checkout_estado();
	$choices = array();
	foreach ( $estado['lineas'] as $key => $l ) {
		if ( 'R1' === $l['rule'] && 'domicilio' === $l['forma'] && $l['valida'] ) {
			$choices[ $key ] = 'domicilio';
		}
	}
	if ( ! $choices ) {
		return;
	}
	$fees = islabeya_domicilio_cart_fees( $cart->get_cart(), $estado['provincia_id'], $estado['municipio_id'], $choices );
	islabeya_checkout_cargos( $fees );
	foreach ( $fees as $fee ) {
		if ( $fee['amount'] > 0 ) {
			$cart->add_fee( $fee['label'], $fee['amount'], false );
		}
	}
}
add_action( 'woocommerce_cart_calculate_fees', 'islabeya_checkout_cargos_domicilio' );

/**
 * Cargos calculados en esta petición (para guardar su vendedor y líneas en el pedido).
 *
 * @param array|null $set Para fijarlos.
 * @return array[]
 */
function islabeya_checkout_cargos( $set = null ) {
	static $fees = array();
	if ( null !== $set ) {
		$fees = $set;
	}
	return $fees;
}

/**
 * Pedido: el cargo de domicilio lleva su tienda y las líneas que cubre.
 *
 * @param WC_Order_Item_Fee $item Cargo.
 * @param string            $fee_key Clave del cargo.
 * @param object            $fee  Cargo del carrito.
 */
function islabeya_checkout_guardar_cargo( $item, $fee_key, $fee ) {
	foreach ( islabeya_checkout_cargos() as $f ) {
		if ( $f['label'] === $fee->name ) {
			$item->update_meta_data(
				ISLABEYA_ENTREGA_META,
				array(
					'v'         => ISLABEYA_ENTREGA_VERSION,
					'vendor_id' => $f['vendor_id'],
					'tienda'    => $f['store'],
					'dias'      => $f['dias'],
					'lineas'    => wp_list_pluck( $f['lines'], 'product_id' ),
				)
			);
		}
	}
}
add_action( 'woocommerce_checkout_create_order_fee_item', 'islabeya_checkout_guardar_cargo', 10, 3 );

/**
 * Snapshot de la entrega en cada línea del pedido (esquema versionado): forma, destino, costo, plazo, origen del
 * precio y datos de recogida. Los emails, Telegram, el panel y la confirmación lo leen con islabeya_order_line_delivery().
 *
 * @param WC_Order_Item_Product $item Línea.
 * @param string                $key  Clave del carrito.
 */
function islabeya_checkout_guardar_entrega_linea( $item, $key ) {
	$l = islabeya_checkout_estado()['lineas'][ $key ] ?? null;
	if ( ! $l ) {
		return;
	}
	$pk   = $l['pickup'];
	$data = array(
		'v'        => ISLABEYA_ENTREGA_VERSION,
		'forma'    => $l['forma'],
		'regla'    => 'domicilio' === $l['forma'] && 'R1' === $l['rule'] ? 'R1D' : $l['rule'],
		'etiqueta' => $l['etiqueta'],
		'costo'    => $l['costo'],
		'dias'     => $l['dias'],
		'origen'   => $l['origen'],
		'nota'     => $l['nota'],
		'destino'  => $l['destino'],
		'viaje'    => isset( $l['viaje'] ) ? array(
			'tienda'  => $l['tienda'],
			'propio'  => $l['viaje']['propio'],
			'primero' => $l['viaje']['primero'],
		) : null,
		'tienda'   => 'recogida' === $l['forma'] && $pk ? array(
			'vendor_id' => $pk['vendor_id'],
			'nombre'    => $pk['tienda'],
			'direccion' => $pk['direccion'],
			'municipio' => $pk['municipio'],
			'provincia' => $pk['provincia'],
			'telefono'  => $pk['telefono'],
		) : array(),
	);
	$item->update_meta_data( ISLABEYA_ENTREGA_META, $data );
}
add_action( 'woocommerce_checkout_create_order_line_item', 'islabeya_checkout_guardar_entrega_linea', 9, 2 );

/**
 * Pedido: casilla de recogida aceptada (obligatoria si hay recogida; ver islabeya_checkout_errores()).
 *
 * @param WC_Order $order Pedido.
 */
function islabeya_checkout_guardar_aceptacion( $order ) {
	if ( islabeya_checkout_estado()['recogida'] ) {
		$order->update_meta_data( '_islabeya_ack_recogida', time() );
	}
}
add_action( 'woocommerce_checkout_create_order', 'islabeya_checkout_guardar_aceptacion', 10 );

/**
 * Entrega guardada de una línea del pedido; null si el pedido es anterior a la entrega v2 o el dato no es válido.
 *
 * @param WC_Order_Item_Product $item Línea.
 * @return array{v:int,forma:string,regla:string,etiqueta:string,costo:float,dias:array{min:int,max:int},origen:string,nota:string,destino:array,tienda:array}|null
 */
function islabeya_order_line_delivery( $item ) {
	$d = $item->get_meta( ISLABEYA_ENTREGA_META );
	if ( ! is_array( $d ) || ! in_array( $d['forma'] ?? '', array( 'recogida', 'domicilio', 'cabecera' ), true ) ) {
		return null;
	}
	$days = isset( $d['dias']['min'], $d['dias']['max'] ) ? array(
		'min' => (int) $d['dias']['min'],
		'max' => (int) $d['dias']['max'],
	) : islabeya_delivery_days();
	return array(
		'v'        => (int) ( $d['v'] ?? 1 ),
		'forma'    => $d['forma'],
		'regla'    => (string) ( $d['regla'] ?? '' ),
		'etiqueta' => (string) ( $d['etiqueta'] ?? '' ),
		'costo'    => (float) ( $d['costo'] ?? 0 ),
		'dias'     => $days,
		'origen'   => (string) ( $d['origen'] ?? '' ),
		'nota'     => (string) ( $d['nota'] ?? '' ),
		'destino'  => (array) ( $d['destino'] ?? array() ) + array(
			'provincia_id' => 0,
			'provincia'    => '',
			'municipio_id' => 0,
			'municipio'    => '',
		),
		'tienda'   => (array) ( $d['tienda'] ?? array() ),
		'viaje'    => isset( $d['viaje']['primero'] ) ? array(
			'tienda'  => (string) ( $d['viaje']['tienda'] ?? '' ),
			'propio'  => ! empty( $d['viaje']['propio'] ),
			'primero' => ! empty( $d['viaje']['primero'] ),
		) : null, // Pedidos anteriores: costo por línea, sin «viaje».
	);
}

/**
 * Entrega de cada línea de un pedido en el formato que pinta islabeya_entrega_render(); vacío si ninguna línea tiene
 * entrega guardada (pedido anterior a la entrega v2).
 *
 * @param WC_Order $order Pedido.
 * @return array[]
 */
function islabeya_order_entrega_lineas( $order ) {
	$out = array();
	foreach ( $order->get_items() as $id => $item ) {
		$d = islabeya_order_line_delivery( $item );
		if ( ! $d ) {
			continue;
		}
		$out[ $id ] = array(
			'nombre'   => $item->get_name(),
			'qty'      => (int) $item->get_quantity(),
			'forma'    => $d['forma'],
			'regla'    => $d['regla'],
			'etiqueta' => $d['etiqueta'],
			'nota'     => $d['nota'],
			'costo'    => $d['costo'],
			'dias'     => $d['dias'],
			'destino'  => $d['destino'],
			'viaje'    => $d['viaje'],
			'pickup'   => $d['tienda'] ? array(
				'tienda'    => $d['tienda']['nombre'] ?? '',
				'direccion' => $d['tienda']['direccion'] ?? '',
				'municipio' => $d['tienda']['municipio'] ?? '',
				'provincia' => $d['tienda']['provincia'] ?? '',
				'telefono'  => $d['tienda']['telefono'] ?? '',
			) : array(),
		);
	}
	return $out;
}
