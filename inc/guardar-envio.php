<?php 
// ============================================
// GUARDAR TIPO DE ENVÍO EN LA ORDEN
// ============================================

/**
 * Guarda el tipo de envío como metadato en cada ítem de la orden
 * 
 * @param WC_Order_Item_Product $item       El ítem de la orden
 * @param string                $cart_item_key Clave del ítem en el carrito
 * @param array                 $values     Datos del ítem en el carrito
 * @param WC_Order              $order      Objeto de la orden
 */
add_action('woocommerce_checkout_create_order_line_item', 'save_shipping_to_order', 10, 4);

function save_shipping_to_order($item, $cart_item_key, $values, $order) {
    $product_id = $values['product_id'];
    $shipping_type = get_post_meta($product_id, '_shipping_type', true);
    
    if ($shipping_type) {
        $text = '';
        
        if ($shipping_type == 'recogida') {
            $text = 'Recogida en el Local';
        } elseif ($shipping_type == 'gratis-provincia') {
            // Obtener provincias permitidas usando taxonomía nativa
            $provincias_terms = wp_get_post_terms($product_id, 'provincia');
            if (!empty($provincias_terms) && !is_wp_error($provincias_terms)) {
                $first_province = $provincias_terms[0];
                $text = 'Envío gratis - ' . $first_province->name;
            } else {
                $text = 'Envío gratis por provincia';
            }
        } else {
            $text = 'Envío Gratuito';
        }
        
        // Entrega v2: lo elegido (domicilio, cabecera) manda sobre el tipo del producto (recogida).
        $delivery = islabeya_order_line_delivery( $item );
        if ( $delivery && 'recogida' === $shipping_type && 'recogida' !== $delivery['forma'] ) {
            $text = $delivery['etiqueta'];
        }

        // Guardar metadato invisible (para uso interno)
        $item->add_meta_data('_shipping_type', $shipping_type);
        
        // Guardar metadato visible (para mostrar al cliente y admin)
        $item->add_meta_data('Tipo de entrega', $text);
    }
}
/**
 * Copia del transportista en la línea cuya regla es R2 (D2): guarda los valores, no un id, para que
 * cambiar la regla después no altere pedidos ya hechos. Usa la provincia de envío del formulario.
 */
function islabeya_guardar_snapshot_transportista( $item, $cart_item_key, $values ) {
	$product = ! empty( $values['variation_id'] ) ? $values['variation_id'] : $values['product_id'];
	if ( 'R2' !== islabeya_delivery_info( $product, islabeya_checkout_provincia_envio() )['rule'] ) {
		return;
	}
	$rule = islabeya_carrier_rule( $product );
	$item->update_meta_data(
		'_islabeya_carrier_snapshot',
		array(
			'carrier'  => $rule['carrier'],
			'coverage' => $rule['coverage'],
			'days'     => $rule['days'],
		)
	);
}

add_action( 'woocommerce_checkout_create_order_line_item', 'islabeya_guardar_snapshot_transportista', 10, 3 );

/**
 * Emails y pedido: sin la fila «Envío» de WooCommerce cuando no cuesta nada (como el resumen del checkout);
 * el tipo de entrega ya sale en cada producto («Tipo de entrega»). Con coste, la fila se conserva para que el total cuadre.
 */
add_filter(
	'woocommerce_get_order_item_totals',
	static function ( $rows, $order ) {
		if ( (float) $order->get_shipping_total() <= 0 ) {
			unset( $rows['shipping'] );
		}
		return $rows;
	},
	10,
	2
);

/**
 * Entrega REAL de una línea del pedido, para emails y Telegram (misma información que el checkout y la confirmación):
 * tipo (envío gratis a domicilio, a través del transportista o recogida en local), plazo, cobertura, tienda y
 * dirección de recogida, y la nota de identificación. El transportista sale de la copia guardada en el pedido.
 *
 * @param WC_Order_Item_Product $item  Línea.
 * @param WC_Order              $order Pedido.
 * @return array{pickup: bool, text: string, eta: string, note: string, store: string, address: string, phone: string, id: string}
 */
function islabeya_order_line_shipping( $item, $order ) {
	$place    = islabeya_track_place( $order );
	$product  = $item->get_product();
	$info     = $product ? islabeya_delivery_info( $product, $place['province_id'] ) : null;
	$snapshot = $item->get_meta( '_islabeya_carrier_snapshot' );
	$snapshot = is_array( $snapshot ) && ! empty( $snapshot['carrier'] ) ? $snapshot : array();
	$pickup   = ! $snapshot && ( $info ? 'recogida' === $info['mode'] : 'recogida' === $item->get_meta( '_shipping_type' ) );
	$days     = isset( $snapshot['days']['min'], $snapshot['days']['max'] ) ? $snapshot['days'] : ( $info ? $info['days'] : islabeya_delivery_days() );
	$start    = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
	$out      = array(
		'pickup'  => $pickup,
		'text'    => $pickup ? __( 'Recogida en local', 'temaislabeya' ) : ( $snapshot ? sprintf( __( 'Envío gratis a través de %s', 'temaislabeya' ), $snapshot['carrier'] ) : ( $info ? $info['ship']['text'] : __( 'Envío gratis a domicilio', 'temaislabeya' ) ) ),
		'eta'     => '',
		'note'    => $snapshot ? (string) ( $snapshot['coverage'] ?? '' ) : ( $info && ! $pickup ? $info['note'] : '' ),
		'store'   => '',
		'address' => '',
		'phone'   => '',
		'id'      => __( 'Importante: Presentar identificación y comprobante de compra.', 'temaislabeya' ),
	);
	if ( ! $pickup ) {
		$out['eta'] = sprintf( __( 'Entrega estimada: del %1$s al %2$s', 'temaislabeya' ), wp_date( 'j M', $start + (int) $days['min'] * DAY_IN_SECONDS ), wp_date( 'j M', $start + (int) $days['max'] * DAY_IN_SECONDS ) );
		return $out;
	}
	$parent = $product ? wc_get_product( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id() ) : null;
	$seller = $parent ? islabeya_product_store( $parent ) : null;
	$dokan  = $parent && function_exists( 'obtener_direccion_dokan_checkout' ) ? obtener_direccion_dokan_checkout( (int) get_post_field( 'post_author', $parent->get_id() ) ) : false;
	if ( $dokan ) {
		$a                = $dokan['address_data'];
		$out['store']     = $seller ? $seller['name'] : $dokan['store_name'];
		$out['address']   = $dokan['has_address'] ? implode( ', ', array_filter( array( $a['street_1'], $a['street_2'], $a['city'] ) ) ) : '';
		$out['phone']     = (string) $dokan['phone'];
	}
	return $out;
}

/**
 * Líneas de la entrega de una línea como texto plano (etiqueta => texto), sin vacías: lo comparten los emails y Telegram.
 *
 * @param array $s Resultado de islabeya_order_line_shipping().
 * @return string[]
 */
function islabeya_order_line_shipping_lines( $s ) {
	$lines = array( $s['text'] );
	if ( $s['pickup'] ) {
		$store = trim( $s['store'] . ( $s['address'] ? ' · ' . $s['address'] : '' ) . ( $s['phone'] ? ' · ' . $s['phone'] : '' ), ' ·' );
		$lines[] = $store ? __( 'Recoger en: ', 'temaislabeya' ) . $store : __( 'El vendedor te contactará para acordar la recogida.', 'temaislabeya' );
	} else {
		$lines[] = $s['eta'];
		$lines[] = $s['note'];
	}
	$lines[] = $s['id'];
	return array_values( array_filter( $lines ) );
}

/**
 * Carnet enmascarado: solo los 3 últimos dígitos («••••••••123»). Para los correos al cliente.
 *
 * @param string $card Carnet.
 * @return string
 */
function islabeya_carnet_mask( $card ) {
	$card = preg_replace( '/\D/', '', (string) $card );
	if ( '' === $card ) {
		return '';
	}
	return strlen( $card ) < 8 ? str_repeat( '•', strlen( $card ) ) : str_repeat( '•', strlen( $card ) - 3 ) . substr( $card, -3 );
}

/**
 * Destinatario del correo que se está generando: 'admin', 'customer' o '' (no es un correo).
 *
 * @param string|null $set Para fijarlo.
 * @return string
 */
function islabeya_email_audience( $set = null ) {
	static $audience = '';
	if ( null !== $set ) {
		$audience = $set;
	}
	return $audience;
}
add_action(
	'woocommerce_email_before_order_table',
	static function ( $order, $sent_to_admin ) {
		islabeya_email_audience( $sent_to_admin ? 'admin' : 'customer' );
	},
	1,
	2
);
add_action(
	'woocommerce_email_footer',
	static function () {
		islabeya_email_audience( '' );
	},
	99
);

/**
 * Cómo se muestra el carnet a quien genera la salida: 'full' (gestión de pedidos en el admin, correo al administrador,
 * vendedor Dokan del pedido), 'mask' (correo al cliente) o 'none' (web pública y Mi cuenta: nunca, AU-17).
 *
 * @param WC_Order $order Pedido.
 * @return string
 */
function islabeya_carnet_view( $order ) {
	$audience = islabeya_email_audience();
	if ( 'admin' === $audience ) {
		return 'full';
	}
	if ( 'customer' === $audience ) {
		return 'mask';
	}
	if ( is_admin() && current_user_can( 'manage_woocommerce' ) ) { // No edit_shop_orders: los vendedores de Dokan la tienen.
		return 'full';
	}
	$uid = get_current_user_id();
	if ( $uid && function_exists( 'dokan_get_seller_id_by_order' ) && $order instanceof WC_Order && (int) dokan_get_seller_id_by_order( $order->get_id() ) === $uid && (int) $order->get_customer_id() !== $uid ) {
		return 'full';
	}
	return 'none';
}

/**
 * Datos del destinatario que no salen en la dirección estándar: nº de casa, teléfono de entrega y carnet.
 * Por defecto el carnet sale enmascarado (correos al cliente); `$mask = false` solo para administración y Telegram.
 *
 * @param WC_Order $order Pedido.
 * @param bool     $mask  Enmascarar el carnet.
 * @return string[] Etiqueta => valor, sin vacíos.
 */
function islabeya_order_shipping_extra( $order, $mask = true ) {
	$card = islabeya_order_carnet( $order );
	if ( '' === $card && ! $mask && islabeya_order_carnet_unreadable( $order ) ) {
		$card = __( '(cifrado: no se puede descifrar)', 'temaislabeya' );
	}
	$rows = array(
		__( 'Nº casa/Edificio', 'temaislabeya' )   => $order->get_meta( '_shipping_house_number' ),
		__( 'Teléfono de entrega', 'temaislabeya' ) => $order->get_shipping_phone() ? $order->get_shipping_phone() : $order->get_meta( '_shipping_phone' ),
		__( 'Carnet de identidad', 'temaislabeya' ) => $mask ? islabeya_carnet_mask( $card ) : $card,
	);
	return array_filter( array_map( 'trim', array_map( 'strval', $rows ) ) );
}

/**
 * Exportador y borrado de datos personales de WordPress: el carnet y demás datos de envío del pedido se exportan y se
 * anonimizan al borrar (los exporta/borra WooCommerce con estas listas).
 */
add_filter(
	'woocommerce_privacy_export_order_personal_data_meta',
	static function ( $meta ) {
		return $meta + array(
			'_shipping_identity_card' => __( 'Carnet de identidad del destinatario', 'temaislabeya' ),
			'_billing_identity_card'  => __( 'Carnet de identidad del comprador', 'temaislabeya' ),
			'_shipping_house_number'  => __( 'Nº casa/Edificio de entrega', 'temaislabeya' ),
		);
	}
);
add_filter(
	'woocommerce_privacy_remove_order_personal_data_meta',
	static function ( $meta ) {
		return $meta + array(
			'_shipping_identity_card' => 'text',
			'_shipping_carnet'        => 'text',
			'_billing_identity_card'  => 'text',
			'_billing_carnet'         => 'text',
			'_shipping_house_number'  => 'text',
			'_shipping_phone'         => 'phone',
			'_shipping_email'         => 'email',
		);
	}
);
