<?php
/**
 * Entrega de un pedido ya hecho, presentada igual en todas partes (spec-entrega-v2 §5): emails (HTML y texto plano),
 * Telegram, panel del vendedor, seguimiento y Mi cuenta. Una sola función arma la vista de cada línea desde el
 * snapshot `_islabeya_entrega` (islabeya_order_line_delivery()); los pedidos sin snapshot caen al tipo antiguo
 * (`_shipping_type`), sin inventar costo ni plazo. Tres salidas: texto (plano/Telegram), HTML con estilos en línea
 * (válido en correo y en web) y resumen para el listado.
 *
 * @see docs/pasos-entrega-v2-e5.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Colores (los tokens AA de tokens.css, en hex porque el correo no tiene variables CSS) y emoji de cada forma.
 *
 * @return array<string,array{fg:string,bg:string,border:string,emoji:string}>
 */
function islabeya_entrega_estilos() {
	return array(
		'domicilio' => array(
			'fg'     => '#0a6b47',
			'bg'     => '#e3f5e8',
			'border' => '#9be7af',
			'emoji'  => "\u{1F69A}",
		),
		'recogida'  => array(
			'fg'     => '#8f3b00',
			'bg'     => '#fff1e6',
			'border' => '#f5c9a6',
			'emoji'  => "\u{1F4E6}",
		),
		'cabecera'  => array(
			'fg'     => '#0b4f9c',
			'bg'     => '#e8f1fb',
			'border' => '#a9c8ec',
			'emoji'  => "\u{1F4CD}",
		),
	);
}

/**
 * Tienda de recogida de un pedido antiguo (sin copia en el pedido): la del perfil Dokan del vendedor del producto.
 *
 * @param WC_Order_Item_Product $item Línea.
 * @return array{tienda:string,direccion:string,municipio:string,provincia:string,telefono:string}
 */
function islabeya_entrega_tienda_antigua( $item ) {
	$product = $item->get_product();
	$pk      = $product ? islabeya_pickup_info( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : array();
	return array_intersect_key( (array) $pk, array_flip( array( 'tienda', 'direccion', 'municipio', 'provincia', 'telefono' ) ) ) + array(
		'tienda'    => '',
		'direccion' => '',
		'municipio' => '',
		'provincia' => '',
		'telefono'  => '',
	);
}

/**
 * Vista de una línea del pedido: forma, título, filas de texto y plazo. Lee el snapshot; sin él usa `_shipping_type`.
 *
 * @param WC_Order_Item_Product $item  Línea.
 * @param WC_Order              $order Pedido.
 * @return array{forma:string,titulo:string,nombre:string,qty:int,rows:string[],id:string,legacy:bool,costo:?float,dias:?array}
 */
function islabeya_entrega_linea_vista( $item, $order ) {
	$d           = islabeya_order_line_delivery( $item );
	$start       = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
	$rows        = array();
	$view_titulo = islabeya_entrega_formas( $d['destino']['provincia'] ?? '' )[ $d ? $d['forma'] : 'domicilio' ]['titulo'];
	$costo       = null;
	$dias        = null;
	if ( $d ) {
		$forma = $d['forma'];
		if ( 'recogida' === $forma ) {
			$pk     = $d['tienda'] + array(
				'nombre'    => '',
				'direccion' => '',
				'municipio' => '',
				'provincia' => '',
				'telefono'  => '',
			);
			$place  = implode( ', ', array_filter( array( $pk['municipio'], $pk['provincia'] ) ) );
			$rows[] = $pk['nombre'] ? sprintf( /* translators: %s: tienda */ __( 'Recoge en: %s', 'temaislabeya' ), $pk['nombre'] ) : __( 'El vendedor te contactará para acordar la recogida.', 'temaislabeya' );
			foreach ( array( $pk['direccion'], $place ) as $r ) {
				$rows[] = $r;
			}
			$rows[] = $pk['telefono'] ? sprintf( /* translators: %s: teléfono */ __( 'Teléfono: %s', 'temaislabeya' ), $pk['telefono'] ) : '';
		} else {
			$r1d   = 'R1D' === $d['regla'];
			$dias  = $d['dias'];
			$costo = $r1d ? $d['costo'] : null;
			$place = implode( ', ', array_filter( array( $d['destino']['municipio'], $d['destino']['provincia'] ) ) );
			if ( 'cabecera' === $forma ) {
				$rows[] = $d['etiqueta'] === $view_titulo ? '' : $d['etiqueta'];
				$rows[] = $d['destino']['municipio'] ? sprintf( /* translators: %s: municipio */ __( 'Se entrega en %s', 'temaislabeya' ), $d['destino']['municipio'] ) : '';
				$rows[] = $d['nota'];
			} else {
				$rows[] = $d['etiqueta'] . ( $r1d ? ' · ' . wp_strip_all_tags( html_entity_decode( islabeya_entrega_precio( $d['costo'], $order->get_currency() ), ENT_QUOTES, 'UTF-8' ) ) : '' );
				$rows[] = $r1d ? $place : '';
				$rows[] = $d['nota'];
			}
			$rows[] = sprintf(
				/* translators: %s: plazo en días */
				__( 'Plazo: %s', 'temaislabeya' ),
				islabeya_entrega_dias( $dias )
			);
			$rows[] = sprintf(
				/* translators: 1: fecha inicial, 2: fecha final */
				__( 'Entrega estimada: del %1$s al %2$s', 'temaislabeya' ),
				wp_date( 'j M', $start + $dias['min'] * DAY_IN_SECONDS ),
				wp_date( 'j M', $start + $dias['max'] * DAY_IN_SECONDS )
			);
		}
	} else { // Pedido anterior a la entrega v2: solo lo que se guardó entonces; ni costo ni plazo inventados.
		$snapshot = $item->get_meta( '_islabeya_carrier_snapshot' );
		$forma    = ! is_array( $snapshot ) && 'recogida' === $item->get_meta( '_shipping_type' ) ? 'recogida' : 'domicilio';
		if ( 'recogida' === $forma ) {
			$pk     = islabeya_entrega_tienda_antigua( $item );
			$rows[] = $pk['tienda'] ? sprintf( /* translators: %s: tienda */ __( 'Recoge en: %s', 'temaislabeya' ), $pk['tienda'] ) : __( 'El vendedor te contactará para acordar la recogida.', 'temaislabeya' );
			$rows[] = $pk['direccion'];
			$rows[] = $pk['municipio'];
			$rows[] = $pk['telefono'] ? sprintf( /* translators: %s: teléfono */ __( 'Teléfono: %s', 'temaislabeya' ), $pk['telefono'] ) : '';
		} elseif ( is_array( $snapshot ) && ! empty( $snapshot['carrier'] ) ) {
			$rows[] = sprintf( /* translators: %s: transportista */ __( 'Envío gratis a través de %s', 'temaislabeya' ), $snapshot['carrier'] );
			$rows[] = (string) ( $snapshot['coverage'] ?? '' );
		} else {
			$label  = (string) $item->get_meta( 'Tipo de entrega' );
			$rows[] = '' !== $label ? $label : __( 'Envío a domicilio', 'temaislabeya' );
		}
	}
	return array(
		'forma'  => $forma,
		'titulo' => islabeya_entrega_formas( $d['destino']['provincia'] ?? '' )[ $forma ]['titulo'],
		'nombre' => $item->get_name(),
		'qty'    => (int) $item->get_quantity(),
		'rows'   => array_values( array_filter( array_map( 'trim', $rows ) ) ),
		'id'     => __( 'Importante: Presentar identificación y comprobante de compra.', 'temaislabeya' ),
		'legacy' => ! $d,
		'costo'  => $costo,
		'dias'   => $dias,
	);
}

/**
 * Entrega de todo el pedido: líneas, cargos de domicilio y aceptación de la recogida.
 *
 * @param WC_Order $order Pedido.
 * @return array{lines:array[],fees:array<int,array{name:string,total:float}>,ack:int}
 */
function islabeya_entrega_pedido_vista( $order ) {
	$lines = array();
	foreach ( $order->get_items( 'line_item' ) as $id => $item ) {
		$lines[ $id ] = islabeya_entrega_linea_vista( $item, $order );
	}
	$fees = array();
	foreach ( $order->get_items( 'fee' ) as $fee ) {
		if ( is_array( $fee->get_meta( ISLABEYA_ENTREGA_META ) ) ) {
			$fees[] = array(
				'name'  => $fee->get_name(),
				'total' => (float) $fee->get_total(),
			);
		}
	}
	$parent = $order->get_parent_id() ? wc_get_order( $order->get_parent_id() ) : null; // Los pedidos de vendedor de Dokan no copian la casilla.
	$ack    = (int) $order->get_meta( '_islabeya_ack_recogida' );
	if ( ! $ack && $parent ) {
		$ack = (int) $parent->get_meta( '_islabeya_ack_recogida' );
	}
	return array(
		'lines' => $lines,
		'fees'  => $fees,
		'ack'   => $ack,
	);
}

/**
 * Texto de la aceptación de recogida.
 *
 * @param int $ts Marca de tiempo.
 * @return string
 */
function islabeya_entrega_ack_texto( $ts ) {
	/* translators: %s: fecha */
	return sprintf( __( 'Recogida aceptada: «Entiendo que debo recoger estos productos en la tienda» (%s).', 'temaislabeya' ), wp_date( 'j M Y H:i', $ts ) );
}

/**
 * Una línea como texto plano: título, producto y filas. Para correos de texto y Telegram.
 *
 * @param array $v Vista de islabeya_entrega_linea_vista().
 * @return string[]
 */
function islabeya_entrega_linea_texto( array $v ) {
	return array_merge( array( $v['titulo'] ), $v['rows'], array( $v['id'] ) );
}

/**
 * Pedido completo como texto plano (una línea de texto por elemento): lo usan los correos de texto y Telegram.
 *
 * @param WC_Order $order Pedido.
 * @return string[]
 */
function islabeya_entrega_pedido_texto( $order ) {
	$p   = islabeya_entrega_pedido_vista( $order );
	$out = array();
	foreach ( $p['lines'] as $v ) {
		$out[] = $v['qty'] . 'x ' . $v['nombre'];
		foreach ( islabeya_entrega_linea_texto( $v ) as $l ) {
			$out[] = '  ' . $l;
		}
	}
	foreach ( $p['fees'] as $f ) {
		$out[] = $f['name'] . ': ' . wp_strip_all_tags( html_entity_decode( wc_price( $f['total'], array( 'currency' => $order->get_currency() ) ), ENT_QUOTES, 'UTF-8' ) );
	}
	if ( $p['ack'] ) {
		$out[] = islabeya_entrega_ack_texto( $p['ack'] );
	}
	return $out;
}

/**
 * Bloque HTML de una línea con estilos en línea (correo y web): color e icono de la forma, siempre con texto.
 *
 * @param array  $v     Vista de islabeya_entrega_linea_vista().
 * @param string $icons 'emoji' (correo, sin imágenes externas) o 'svg' (web, iconos del tema).
 * @return string
 */
function islabeya_entrega_linea_html( array $v, $icons = 'emoji' ) {
	$s     = islabeya_entrega_estilos()[ $v['forma'] ];
	$icono = 'svg' === $icons ? islabeya_icon_html( islabeya_entrega_formas()[ $v['forma'] ]['icono'] ) : $s['emoji'];
	$html  = '<div class="islabeya-entrega-linea islabeya-entrega-linea--' . esc_attr( $v['forma'] ) . '" style="margin:8px 0 0 0;padding:10px 12px;background:' . $s['bg'] . ';border:1px solid ' . $s['border'] . ';border-radius:8px;color:' . $s['fg'] . ';font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.5;">';
	$html .= '<div class="islabeya-entrega-linea__titulo" style="font-weight:700;font-size:14px;"><span aria-hidden="true">' . $icono . '</span> ' . esc_html( $v['titulo'] ) . '</div>';
	foreach ( $v['rows'] as $r ) {
		$html .= '<div class="islabeya-entrega-linea__dato">' . esc_html( $r ) . '</div>';
	}
	return $html . '<div class="islabeya-ord-ship__id islabeya-entrega-linea__id" style="margin-top:4px;font-weight:600;">' . esc_html( $v['id'] ) . '</div></div>';
}

/**
 * Resumen de la entrega de un pedido para el listado del vendedor: icono y etiqueta.
 *
 * @param array $p Vista de islabeya_entrega_pedido_vista().
 * @return array{icon:string,label:string}
 */
function islabeya_entrega_resumen( array $p ) {
	$formas = array_values( array_unique( wp_list_pluck( $p['lines'], 'forma' ) ) );
	$names  = array(
		'recogida'  => __( 'Recogida en local', 'temaislabeya' ),
		'domicilio' => __( 'Domicilio', 'temaislabeya' ),
		'cabecera'  => __( 'Cabecera de provincia', 'temaislabeya' ),
	);
	$icons  = array(
		'recogida'  => 'box',
		'domicilio' => 'truck-fast',
		'cabecera'  => 'location-dot',
	);
	if ( count( $formas ) > 1 ) {
		return array(
			'icon'  => 'truck-fast',
			/* translators: %s: formas de entrega */
			'label' => sprintf( __( 'Mixto: %s', 'temaislabeya' ), mb_strtolower( implode( ', ', array_map( static fn( $f ) => $names[ $f ], $formas ) ) ) ),
		);
	}
	$f     = $formas[0] ?? 'domicilio';
	$first = reset( $p['lines'] );
	return array(
		'icon'  => $icons[ $f ],
		'label' => 'domicilio' === $f && $first && $first['legacy'] ? $first['rows'][0] : $names[ $f ],
	);
}

/**
 * Correos de texto plano: tras el detalle del pedido, la entrega de cada línea (los HTML la llevan en la lista de productos).
 *
 * @param WC_Order $order      Pedido.
 * @param bool     $sent_to_admin Si es para administración.
 * @param bool     $plain_text    Si es texto plano.
 */
function islabeya_email_plain_entrega( $order, $sent_to_admin, $plain_text ) {
	if ( $plain_text && $order instanceof WC_Order ) {
		echo "\n" . wp_strip_all_tags( implode( "\n", islabeya_entrega_pedido_texto( $order ) ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- texto plano.
	}
}
add_action( 'woocommerce_email_order_details', 'islabeya_email_plain_entrega', 11, 3 );
