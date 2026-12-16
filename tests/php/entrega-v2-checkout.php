<?php
/**
 * Autocomprobación del checkout con entrega mixta (inc/checkout-entrega.php, checkout-entrega-ui.php y validación). Se
 * ejecuta con: wp --path=<sitio> eval-file tests/php/entrega-v2-checkout.php
 * Crea dos vendedores, productos, una categoría con regla de transportista, un carrito y pedidos temporales; todo se
 * deshace al acabar. Usa las cabeceras ya sembradas (wp islabeya seed-cabeceras).
 *
 * @package IslaBeya
 */

( static function () {
	$fail = array();
	$n    = 0;
	$chk  = static function ( $name, $ok ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name;
		}
	};
	$term = static function ( $name, $parent_id = 0 ) {
		$list = get_terms(
			array(
				'taxonomy'   => 'provincia',
				'hide_empty' => false,
				'name'       => $name,
				'parent'     => $parent_id,
			)
		);
		return $list ? (int) $list[0]->term_id : 0;
	};

	$vendors  = array();
	$pids     = array();
	$orders   = array();
	$cat_id   = 0;
	$cat_ids  = array();
	$rules    = static function () use ( &$cat_id, &$excluded ) {
		return array(
			array(
				'active'   => true,
				'category' => $cat_id,
				'carrier'  => 'Moto de prueba',
				'coverage' => 'Hasta las cabeceras de provincia',
				'min'      => 3,
				'max'      => 7,
				'excluded' => $excluded,
			),
		);
	};
	$excluded = array();

	try {
		islabeya_cabeceras_seed();
		$vc    = $term( 'Villa Clara' );
		$cam   = $term( 'Camagüey' );
		$hol   = $term( 'Holguín' );
		$sc    = $term( 'Santa Clara', $vc );
		$vc_o  = $term( 'Caibarién', $vc );
		$vc_x  = $term( 'Remedios', $vc );
		$cam_m = $term( 'Camagüey', $cam );
		if ( ! $vc || ! $cam || ! $hol || ! $sc || ! $vc_o || ! $vc_x || ! $cam_m ) {
			WP_CLI::error( 'Faltan provincias o municipios de prueba.' );
		}
		$chk( 'cabecera de Villa Clara = Santa Clara', islabeya_provincia_cabecera( $vc ) === $sc );

		$cat = wp_insert_term( 'Prueba e4 ' . wp_generate_password( 6, false ), 'product_cat' );
		if ( is_wp_error( $cat ) ) {
			WP_CLI::error( $cat->get_error_message() );
		}
		$cat_id = $cat['term_id'];
		add_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $rules );

		$mk_vendor = static function ( $name, $state, $city ) use ( &$vendors ) {
			$id = wp_insert_user(
				array(
					'user_login' => 'e4_' . wp_generate_password( 6, false ),
					'user_pass'  => wp_generate_password( 20 ),
					'user_email' => 'e4_' . wp_generate_password( 6, false ) . '@example.test',
					'role'       => 'customer',
				)
			);
			update_user_meta(
				$id,
				'dokan_profile_settings',
				array(
					'store_name' => $name,
					'phone'      => '+5355550000',
					'address'    => array(
						'street_1' => 'Calle 1 n.º 2',
						'city'     => $city,
						'state'    => $state,
					),
				)
			);
			$vendors[] = $id;
			return $id;
		};
		$va        = $mk_vendor( 'Tienda A', 'Villa Clara', 'Santa Clara' );
		$vb        = $mk_vendor( 'Tienda B', 'Camagüey', 'Camagüey' );

		$mk     = static function ( $name, $vendor, $type, $dom = array(), $price = '10' ) use ( &$pids ) {
			$p = new WC_Product_Simple();
			$p->set_name( $name );
			$p->set_status( 'publish' );
			$p->set_regular_price( $price );
			$id = $p->save();
			wp_update_post(
				array(
					'ID'          => $id,
					'post_author' => $vendor,
				)
			);
			update_post_meta( $id, '_shipping_type', $type );
			if ( $dom ) {
				$r = islabeya_domicilio_set( $id, $dom );
				if ( is_wp_error( $r ) ) {
					WP_CLI::error( 'Datos de prueba: ' . $r->get_error_message() );
				}
			}
			$pids[] = $id;
			return $id;
		};
		$solo   = $mk( 'Solo recogida', $va, 'recogida' );
		$dom_a  = $mk(
			'Con domicilio A',
			$va,
			'recogida',
			array(
				'zonas' => array(
					array(
						'provincia'  => $vc,
						'municipios' => array( $vc_o ),
						'costo'      => 3.5,
						'dias_min'   => 2,
						'dias_max'   => 4,
					),
				),
			)
		);
		$dom_b  = $mk(
			'Con domicilio B',
			$vb,
			'recogida',
			array(
				'zonas' => array(
					array(
						'provincia' => $vc,
						'costo'     => 2,
						'dias_min'  => 3,
						'dias_max'  => 6,
					),
				),
			)
		);
		$gratis = $mk( 'Domicilio gratis', $va, 'recogida', array( 'zonas' => array( array( 'provincia' => $vc ) ) ) ); // Costo 0.
		$libre  = $mk( 'Envio gratis', $va, 'gratuito' );
		$moto   = $mk( 'Moto', $va, 'gratuito' );
		wp_set_object_terms( $moto, array( $cat_id ), 'product_cat' );
		$prov_p = $mk( 'Gratis a Villa Clara', $va, 'gratis-provincia' );
		wp_set_object_terms( $prov_p, array( $vc ), 'provincia' );
		$prov_b = $mk( 'Gratis a Villa Clara (tienda B)', $vb, 'gratis-provincia' );
		wp_set_object_terms( $prov_b, array( $vc ), 'provincia' );
		$dom_c  = $mk( 'Domicilio a Holguín', $va, 'recogida', array( 'zonas' => array( array( 'provincia' => $hol ) ) ) );

		add_filter( 'woocommerce_is_purchasable', '__return_true', 99 );
		wc_load_cart();
		$cart  = static function ( array $ids ) {
			WC()->cart->empty_cart();
			$keys = array();
			foreach ( $ids as $i => $id ) {
				$q          = is_array( $id ) ? $id[1] : 1;
				$id         = is_array( $id ) ? $id[0] : $id;
				$keys[ $i ] = WC()->cart->add_to_cart( $id, $q );
			}
			return $keys;
		};
		$post  = static function ( $state = '', $city = '', array $choices = array(), $ack = false ) {
			$_POST = array_filter(
				array(
					'shipping_state'        => $state,
					'shipping_city'         => $city,
					'islabeya_entrega'      => $choices,
					'islabeya_ack_recogida' => $ack ? '1' : '',
				)
			);
		};
		$est   = static fn() => islabeya_checkout_estado();
		$codes = static function ( $step = 0 ) {
			( new ReflectionProperty( WC_Checkout::class, 'fields' ) )->setValue( WC()->checkout(), null );
			return wp_list_pluck( islabeya_checkout_errores( array(), $step ), 'code' );
		};

		// 1) Sin domicilio posible: el paso de entrega siempre existe (modo recogida: provincia y persona que recoge).
		$k = $cart( array( $solo ) );
		$post();
		$chk( 'solo recogida sin zonas: modo recogida (el paso se muestra siempre)', 'recogida' === $est()['mode'] && array() === $est()['bloqueadas'] );
		$post( 'Villa Clara' );
		$chk( 'solo recogida con la provincia de la tienda: modo recogida, nada bloqueado', 'recogida' === islabeya_checkout_modo() && array() === $est()['bloqueadas'] );
		$chk( 'solo recogida: una forma (recogida), casilla necesaria', 1 === $est()['n_formas'] && $est()['recogida'] );

		// 2) Recogida con domicilio posible: la provincia es obligatoria, como siempre.
		$k = $cart( array( $dom_a ) );
		$post();
		$chk( 'recogida con zonas sin provincia: modo recogida', 'recogida' === $est()['mode'] );
		$post( 'Villa Clara' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'provincia con zona: elegible, por defecto recogida', $l['elegible'] && 'recogida' === $l['forma'] && 'recogida' === islabeya_checkout_modo() );
		$chk( 'opción de domicilio: costo, plazo y lugares', 3.5 === $l['opcion']['costo'] && 2 === $l['opcion']['dias']['min'] && false !== strpos( $l['zona_texto'], 'Santa Clara (cabecera)' ) && false !== strpos( $l['zona_texto'], 'Caibarién' ) );
		$post( 'Camagüey' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'provincia sin zona ni tienda: la línea queda bloqueada', ! $l['elegible'] && $l['bloqueada'] && 'No disponible en Camagüey.' === $l['motivo'] && 'recogida' === $l['forma'] && array( $k[0] ) === $est()['bloqueadas'] );
		$post( 'Villa Clara', '', array( $k[0] => 'domicilio' ) );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'elegir domicilio (cabecera): domicilio válido, modo full, costo 3.5', 'domicilio' === $l['forma'] && $l['valida'] && 3.5 === $l['costo'] && 'full' === islabeya_checkout_modo() && 'cabecera' === ( islabeya_domicilio_resolver( $dom_a, $vc )['ambito'] ) );
		$post( 'Villa Clara', 'Caibarién', array( $k[0] => 'domicilio' ) );
		$chk( 'municipio marcado: válido', $est()['lineas'][ $k[0] ]['valida'] );
		$post( 'Villa Clara', 'Remedios', array( $k[0] => 'domicilio' ) );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'municipio fuera de zona: línea inválida', 'domicilio' === $l['forma'] && ! $l['valida'] );
		$chk( 'municipio fuera de zona: el servidor lo rechaza en shipping_city', in_array( 'islabeya_entrega_municipio', $codes(), true ) );
		$post( 'Camagüey', '', array( $k[0] => 'domicilio' ) );
		$chk( 'domicilio sin zona en la provincia: elección inválida y rechazada', $est()['lineas'][ $k[0] ]['eleccion_invalida'] && in_array( 'islabeya_entrega_zona', $codes(), true ) );
		$post( 'Villa Clara', 'Santa Clara', array( $k[0] => 'basura' ) );
		$chk( 'elección con valor desconocido se ignora (recogida)', 'recogida' === $est()['lineas'][ $k[0] ]['forma'] );
		$_POST = array(
			'shipping_state'   => 'Villa Clara',
			'islabeya_entrega' => array( 'no-es-clave' => 'domicilio' ),
		);
		$chk( 'clave de línea inventada se ignora', array() === islabeya_checkout_elecciones() );
		$_POST = array(
			'post_data' => 'shipping_state=Villa+Clara&shipping_city=Caibari%C3%A9n&islabeya_entrega%5B' . $k[0] . '%5D=domicilio',
		);
		$chk( 'lee post_data (AJAX de revisión): provincia, municipio y elección', $vc === islabeya_checkout_provincia_envio() && $vc_o === islabeya_checkout_municipio_envio() && array( $k[0] => 'domicilio' ) === islabeya_checkout_elecciones() );

		// 3) Motos: solo provincia.
		$k = $cart( array( $moto ) );
		$post();
		$chk( 'moto sin provincia: modo cabecera (se pide la provincia)', 'cabecera' === $est()['mode'] && 'cabecera' === $est()['lineas'][ $k[0] ]['forma'] );
		$post( 'Villa Clara' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'moto con provincia: modo cabecera, destino la cabecera', 'cabecera' === islabeya_checkout_modo() && 'cabecera' === $l['forma'] && 'Santa Clara' === $l['destino']['municipio'] && 'Villa Clara' === $l['destino']['provincia'] );
		( new ReflectionProperty( WC_Checkout::class, 'fields' ) )->setValue( WC()->checkout(), null );
		$wc_fields = wp_list_pluck( islabeya_checkout_errores_wc( array(), 2 ), 'field' );
		sort( $wc_fields );
		$chk( 'moto: paso 2 pide provincia, destinatario y teléfono; no municipio, dirección ni nº de casa', array( 'shipping_first_name', 'shipping_last_name', 'shipping_phone', 'shipping_state' ) === $wc_fields );
		$own = wp_list_pluck( islabeya_checkout_errores( array( 'shipping_state' => 'Villa Clara' ), 2 ), 'field' );
		sort( $own );
		$chk( 'moto: propios piden carnet y teléfono del destinatario, no municipio', array( 'shipping_identity_card', 'shipping_phone' ) === $own );
		$d = islabeya_checkout_rellenar_envio_recogida( array( 'billing_city' => 'X' ) );
		$chk( 'moto: sin carnet de facturación (es el del destinatario)', ! isset( WC()->checkout()->get_checkout_fields( 'billing' )['billing_identity_card'] ) );
		$chk( 'moto: el servidor pone municipio (cabecera) y dirección', 'Santa Clara' === $d['shipping_city'] && 'Cabecera de Villa Clara' === $d['shipping_address_1'] && 'CU' === $d['shipping_country'] );
		$err = new WP_Error();
		foreach ( array( 'shipping_city_required', 'shipping_address_1_required', 'shipping_house_number_required', 'shipping_phone_required', 'shipping_state_required' ) as $c ) {
			$err->add( $c, 'x' );
		}
		islabeya_checkout_limpiar_errores_envio_recogida( array(), $err );
		$chk( 'moto: se quitan errores de municipio, dirección y casa, no los demás', array( 'shipping_phone_required', 'shipping_state_required' ) === array_values( $err->get_error_codes() ) );
		$excluded = array( $hol );
		$post( 'Holguín' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'moto en provincia excluida: recogida obligatoria y nunca bloqueada, modo recogida', 'recogida' === $l['forma'] && $l['forzada'] && ! $l['bloqueada'] && 'recogida' === islabeya_checkout_modo() );
		$excluded = array();

		// 4) Moto + domicilio: la dirección vale solo para lo que va a domicilio.
		$k = $cart( array( $moto, $dom_a, $solo ) );
		$post( 'Villa Clara', 'Santa Clara', array( $k[1] => 'domicilio' ) );
		$e = $est();
		$chk( 'moto + domicilio + recogida: 3 formas, modo full', 3 === $e['n_formas'] && 'full' === $e['mode'] && 1 === $e['formas']['cabecera'] && 1 === $e['formas']['domicilio'] && 1 === $e['formas']['recogida'] );
		$chk( 'moto + domicilio: la moto sigue en cabecera de Villa Clara', 'cabecera' === $e['lineas'][ $k[0] ]['forma'] && 'Villa Clara' === $e['lineas'][ $k[0] ]['destino']['provincia'] );
		$post( 'Villa Clara', 'Santa Clara', array( $k[1] => 'domicilio' ), false );
		$chk( 'con recogida y sin casilla: se pide en el envío final', in_array( 'islabeya_ack_recogida', $codes( 0 ), true ) );
		$chk( 'la casilla no se exige en los pasos 1 y 2', ! in_array( 'islabeya_ack_recogida', $codes( 2 ), true ) && ! in_array( 'islabeya_ack_recogida', $codes( 1 ), true ) );
		$post( 'Villa Clara', 'Santa Clara', array( $k[1] => 'domicilio' ), true );
		$chk( 'con la casilla marcada no hay error de casilla', ! in_array( 'islabeya_ack_recogida', $codes( 0 ), true ) );
		$k2 = $cart( array( $libre, $moto ) );
		$post( 'Villa Clara', 'Santa Clara' );
		$chk( 'sin recogida no se pide la casilla', ! $est()['recogida'] && ! in_array( 'islabeya_ack_recogida', $codes( 0 ), true ) );

		// 5) Cargos por tienda: dos tiendas, costos distintos, sin impuestos.
		$k  = $cart( array( array( $dom_a, 3 ), $dom_b, $gratis, $solo ) );
		$ch = array(
			$k[0] => 'domicilio',
			$k[1] => 'domicilio',
			$k[2] => 'domicilio',
		);
		$post( 'Villa Clara', 'Santa Clara', $ch, true );
		WC()->cart->calculate_totals();
		$fees = array();
		foreach ( WC()->cart->get_fees() as $f ) {
			$fees[ $f->name ] = (float) $f->total;
		}
		$chk( 'dos tiendas: dos cargos «Domicilio – Tienda X»', 2 === count( $fees ) && isset( $fees['Domicilio – Tienda A'], $fees['Domicilio – Tienda B'] ) );
		$chk( 'cargo de A = 3.50 (sin multiplicar por cantidad) y B = 2.00; el de costo 0 no suma', 3.5 === $fees['Domicilio – Tienda A'] && 2.0 === $fees['Domicilio – Tienda B'] );
		$chk( 'el cargo no lleva impuestos', 0.0 === (float) array_sum( wp_list_pluck( WC()->cart->get_fees(), 'tax' ) ) );
		$chk( 'total = productos (3x10+10+10+10) + cargos', abs( (float) WC()->cart->get_total( 'edit' ) - ( 60 + 5.5 ) ) < 0.001 );
		add_filter(
			'islabeya_domicilio_cart_fees',
			$by_unit = static function ( $fees, $items ) {
				foreach ( $fees as &$f ) {
					$f['amount'] = 0.0;
					foreach ( $f['lines'] as $line ) {
						$f['amount'] += $line['costo'] * $items[ $line['key'] ]['quantity'];
					}
				}
				return $fees;
			},
			10,
			2
		);
		WC()->cart->calculate_totals();
		$chk( 'la convención es cambiable con el filtro (por unidad: 10.50)', abs( (float) WC()->cart->get_fee_total() - 12.5 ) < 0.001 );
		remove_filter( 'islabeya_domicilio_cart_fees', $by_unit, 10 );
		$post( 'Villa Clara', 'Santa Clara', array(), true );
		WC()->cart->calculate_totals();
		$chk( 'todo en recogida: ningún cargo', 0 === count( WC()->cart->get_fees() ) );
		$post( 'Villa Clara', 'Remedios', $ch, true );
		WC()->cart->calculate_totals();
		$chk( 'municipio fuera de zona: ningún cargo (el costo nunca sale del cliente)', 0 === count( WC()->cart->get_fees() ) );
		$_POST = array(
			'shipping_state'     => 'Villa Clara',
			'shipping_city'      => 'Santa Clara',
			'islabeya_entrega'   => $ch,
			'islabeya_costo'     => '0',
			'fee'                => '0',
			'islabeya_domicilio' => '0',
		);
		WC()->cart->calculate_totals();
		$chk( 'manipular campos de costo no cambia el cargo', abs( (float) WC()->cart->get_fee_total() - 5.5 ) < 0.001 );
		$_POST = array();
		WC()->cart->calculate_totals();
		$chk( 'sin formulario (carrito, mini carrito) no hay cargos', 0 === count( WC()->cart->get_fees() ) );

		// 6) Snapshot y pantalla de pedido.
		$k = $cart( array( $dom_a, $solo, $moto ) );
		$post( 'Villa Clara', 'Caibarién', array( $k[0] => 'domicilio' ), true );
		$order    = wc_create_order();
		$orders[] = $order;
		foreach ( array( $dom_a, $solo, $moto ) as $i => $pid ) {
			$item = new WC_Order_Item_Product();
			$item->set_product( wc_get_product( $pid ) );
			$item->set_quantity( 2 );
			islabeya_checkout_guardar_entrega_linea( $item, $k[ $i ] );
			$order->add_item( $item );
		}
		islabeya_checkout_guardar_aceptacion( $order );
		$order->save();
		$order = wc_get_order( $order->get_id() );
		$items = array_values( $order->get_items() );
		$d0    = islabeya_order_line_delivery( $items[0] );
		$d1    = islabeya_order_line_delivery( $items[1] );
		$d2    = islabeya_order_line_delivery( $items[2] );
		$chk( 'snapshot domicilio: forma, regla, costo, plazo, origen, destino', 'domicilio' === $d0['forma'] && 'R1D' === $d0['regla'] && 3.5 === $d0['costo'] && 2 === $d0['dias']['min'] && 4 === $d0['dias']['max'] && 'producto-provincia' === $d0['origen'] && 'Caibarién' === $d0['destino']['municipio'] && 'Villa Clara' === $d0['destino']['provincia'] && 1 === $d0['v'] );
		$chk( 'snapshot recogida: tienda, dirección, teléfono', 'recogida' === $d1['forma'] && 'Tienda A' === $d1['tienda']['nombre'] && 'Calle 1 n.º 2' === $d1['tienda']['direccion'] && '+5355550000' === $d1['tienda']['telefono'] && 'Santa Clara' === $d1['tienda']['municipio'] );
		$chk( 'snapshot moto: cabecera, transportista y nota', 'cabecera' === $d2['forma'] && 'R2' === $d2['regla'] && false !== strpos( $d2['etiqueta'], 'Moto de prueba' ) && 'Hasta las cabeceras de provincia' === $d2['nota'] && 'Santa Clara' === $d2['destino']['municipio'] );
		$chk( 'el pedido guarda la aceptación de recogida', (int) $order->get_meta( '_islabeya_ack_recogida' ) > 0 );
		$legacy = new WC_Order_Item_Product();
		$chk( 'pedido sin snapshot: null (pedidos anteriores)', null === islabeya_order_line_delivery( $legacy ) );
		ob_start();
		$had  = islabeya_entrega_render_pedido( $order );
		$html = ob_get_clean();
		$chk( 'confirmación: tres bloques con su color e icono y textos', $had && false !== strpos( $html, 'islabeya-entrega-bloque--domicilio' ) && false !== strpos( $html, 'islabeya-entrega-bloque--recogida' ) && false !== strpos( $html, 'islabeya-entrega-bloque--cabecera' ) && false !== strpos( $html, 'Te lo llevamos a casa' ) && false !== strpos( $html, 'Lo recoges tú' ) && false !== strpos( $html, 'Entrega en la cabecera de Villa Clara' ) && false !== strpos( $html, 'Tu pedido tiene 3 formas de entrega' ) );
		$chk( 'confirmación: tienda de recogida con dirección y teléfono', false !== strpos( $html, 'Tienda A' ) && false !== strpos( $html, 'Calle 1 n.º 2' ) && false !== strpos( $html, '+5355550000' ) );
		$other    = wc_create_order();
		$orders[] = $other;
		ob_start();
		$chk( 'pedido sin entrega guardada: no pinta nada y devuelve false', false === islabeya_entrega_render_pedido( $other ) && '' === ob_get_clean() );

		// 7) Pintura del paso y del pago con carrito vivo.
		$k = $cart( array( $dom_a, $solo, $moto ) );
		$post( 'Villa Clara', 'Santa Clara', array( $k[0] => 'domicilio' ) );
		$step = islabeya_entrega_paso_html();
		$chk( 'paso: aviso de 3 formas, radios de elección con costo y plazo en la opción', false !== strpos( $step, 'Tu pedido tiene 3 formas de entrega' ) && false !== strpos( $step, 'Lo recojo en la tienda' ) && false !== strpos( $step, 'Quiero que me lo lleven' ) && false !== strpos( $step, '2 a 4 días' ) && false !== strpos( $step, 'name="islabeya_entrega[' . $k[0] . ']"' ) );
		$chk( 'paso: la elección actual viene marcada', 1 === preg_match( '/value="domicilio"\s+checked/', $step ) );
		ob_start();
		islabeya_entrega_pago();
		$pay = ob_get_clean();
		$chk( 'pago: resumen y casilla obligatoria con su texto', false !== strpos( $pay, 'Así recibirás tu pedido' ) && false !== strpos( $pay, 'Entiendo que debo recoger estos productos en la tienda' ) && false !== strpos( $pay, 'aria-required="true"' ) );
		$k = $cart( array( $libre ) );
		$post( 'Villa Clara' );
		ob_start();
		islabeya_entrega_pago();
		$pay = ob_get_clean();
		$chk( 'pago sin recogida: sin casilla', false === strpos( $pay, 'islabeya_ack_recogida' ) );

		// 8) Dónde se puede comprar cada producto (spec §4): bloqueo por provincia en el paso y en el envío final.
		$post( 'Camagüey' );
		$k = $cart( array( $solo ) );
		$e = $est();
		$chk( 'solo recogida (tienda en Villa Clara) con Camagüey: bloqueada', array( $k[0] ) === $e['bloqueadas'] && $e['lineas'][ $k[0] ]['bloqueada'] );
		$chk(
			'solo recogida: el motivo dice dónde sí se puede comprar',
			'Este producto solo se puede comprar para recogerlo en Villa Clara' === $e['lineas'][ $k[0] ]['motivo_bloqueo'] && 'Solo se vende para recoger en Villa Clara: no disponible para otras provincias' === $e['lineas'][ $k[0] ]['restriccion']
		);
		$errs = islabeya_checkout_errores( array( 'shipping_state' => 'Camagüey' ), 2 );
		$nd   = array_values( array_filter( $errs, static fn( $x ) => 'islabeya_entrega_no_disponible' === $x['code'] ) );
		$chk( 'paso 2: error asociado a la provincia con producto y provincia', 1 === count( $nd ) && 'shipping_state' === $nd[0]['field'] && false !== strpos( $nd[0]['message'], 'Solo recogida' ) && false !== strpos( $nd[0]['message'], 'Camagüey' ) );
		$chk( 'envío final: el servidor devuelve el mismo error', in_array( 'islabeya_entrega_no_disponible', $codes( 0 ), true ) && ! in_array( 'islabeya_entrega_no_disponible', $codes( 1 ), true ) );
		$step = islabeya_entrega_paso_html();
		$chk(
			'paso: aviso rojo con alerta, motivo, «Quitar del carrito» por producto y «Cambiar provincia»',
			false !== strpos( $step, 'role="alert"' ) && false !== strpos( $step, 'Hay productos que no podemos entregar a Camagüey' ) && false !== strpos( $step, 'Este producto solo se puede comprar para recogerlo en Villa Clara' ) && false !== strpos( $step, 'islabeya-entrega-bloqueo__quitar' ) && false !== strpos( $step, 'data-key="' . $k[0] . '"' ) && false !== strpos( $step, 'Cambiar provincia' ) && false !== strpos( $step, 'No disponible en Camagüey.' )
		);
		$post( 'Villa Clara' );
		$chk( 'solo recogida con la provincia de la tienda: sin error ni aviso', array() === $est()['bloqueadas'] && ! in_array( 'islabeya_entrega_no_disponible', $codes( 0 ), true ) && false === strpos( islabeya_entrega_paso_html(), 'islabeya-entrega-bloqueo' ) );
		$post();
		$chk( 'sin provincia no hay bloqueo (la provincia es obligatoria por otro error)', array() === $est()['bloqueadas'] );
		$post( 'Camagüey', '', array( $k[0] => 'domicilio' ) );
		$chk( 'manipulación: pedir domicilio de un producto de recogida no lo desbloquea', array( $k[0] ) === $est()['bloqueadas'] && in_array( 'islabeya_entrega_no_disponible', $codes( 2 ), true ) );
		$_POST = array( 'post_data' => 'shipping_state=Camag%C3%BCey' );
		$chk( 'AJAX de revisión (post_data): también se bloquea', array( $k[0] ) === $est()['bloqueadas'] );
		$post( 'Provincia inventada' );
		$chk( 'provincia inventada: no se da por válida (error de provincia, sin bloqueo)', array() === $est()['bloqueadas'] && in_array( 'islabeya_shipping_geo', $codes( 2 ), true ) );

		// Recogida con domicilio: la tienda y las zonas.
		$k = $cart( array( $dom_a ) );
		$post( 'Villa Clara' );
		$chk( 'recogida + domicilio en Villa Clara (tienda y zona): permitido', array() === $est()['bloqueadas'] );
		$post( 'Camagüey' );
		$e = $est();
		$chk( 'recogida + domicilio: Camagüey bloqueada, con el motivo', array( $k[0] ) === $e['bloqueadas'] && 'Este producto solo se puede comprar para recogerlo en Villa Clara' === $e['lineas'][ $k[0] ]['motivo_bloqueo'] );
		$k = $cart( array( $dom_c ) );
		$post( 'Holguín' );
		$chk( 'zona de domicilio en otra provincia (Holguín): permitido y elegible', array() === $est()['bloqueadas'] && $est()['lineas'][ $k[0] ]['elegible'] );
		$post( 'Villa Clara' );
		$chk( 'esa misma tienda (Villa Clara) sin zona allí: permitido, recogida obligatoria', array() === $est()['bloqueadas'] && $est()['lineas'][ $k[0] ]['forzada'] );
		$post( 'Camagüey' );
		$e = $est();
		$chk(
			'otra provincia: bloqueada, el motivo nombra la tienda y la zona',
			array( $k[0] ) === $e['bloqueadas'] && 'Este producto solo se puede comprar para recogerlo en Villa Clara y con domicilio en Holguín' === $e['lineas'][ $k[0] ]['motivo_bloqueo']
		);

		// R3 (envío gratis a todas), R2 (motos, cabecera) y R4/R5 (provincias asignadas más recogida en la tienda).
		foreach ( array( 'Camagüey', 'Holguín', 'Villa Clara' ) as $p ) {
			$k = $cart( array( $libre, $moto ) );
			$post( $p );
			$chk( "R3 y R2 (moto) llegan a todas las provincias: $p", array() === $est()['bloqueadas'] );
		}
		$k = $cart( array( $prov_p ) );
		$post( 'Camagüey' );
		$e = $est();
		$l = $e['lineas'][ $k[0] ];
		$chk( 'R4 fuera de su provincia (la tienda también está en Villa Clara): bloqueada, recogida y modo recogida', $l['bloqueada'] && 'recogida' === $l['forma'] && 'recogida' === $e['mode'] );
		$chk( 'R4: el motivo no ofrece recogida donde ya hay envío gratis', 'Este producto solo se puede comprar con envío gratis a Villa Clara' === $l['motivo_bloqueo'] );
		$post( 'Villa Clara', 'Santa Clara' );
		$chk( 'R4 en su provincia: domicilio gratis, no bloqueada', 'domicilio' === $est()['lineas'][ $k[0] ]['forma'] && array() === $est()['bloqueadas'] );
		$k = $cart( array( $prov_b ) );
		$post( 'Camagüey' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'R4 con la tienda en otra provincia (Camagüey): permitido y recogida en la tienda (R5)', ! $l['bloqueada'] && 'recogida' === $l['forma'] && 'R5' === $l['rule'] );
		$post( 'Villa Clara', 'Santa Clara' );
		$chk( 'R4: la provincia asignada (Villa Clara): permitido, domicilio gratis', ! $est()['lineas'][ $k[0] ]['bloqueada'] && 'domicilio' === $est()['lineas'][ $k[0] ]['forma'] );
		$post( 'Holguín' );
		$e = $est();
		$chk( 'R4: ni asignada ni tienda (Holguín): bloqueada con la lista', $e['lineas'][ $k[0] ]['bloqueada'] && 'Este producto solo se puede comprar para recogerlo en Camagüey y con envío gratis a Villa Clara' === $e['lineas'][ $k[0] ]['motivo_bloqueo'] );

		// Carrito mixto con un producto no disponible: solo se señala ese.
		$k = $cart( array( $libre, $solo, $dom_a, $moto ) );
		$post( 'Camagüey' );
		$e = $est();
		$chk( 'mixto en Camagüey: solo se bloquean los dos de recogida de Villa Clara', array( $k[1], $k[2] ) === $e['bloqueadas'] && ! $e['lineas'][ $k[0] ]['bloqueada'] && ! $e['lineas'][ $k[3] ]['bloqueada'] );
		$nd = array_values( array_filter( islabeya_checkout_errores( array( 'shipping_state' => 'Camagüey' ), 2 ), static fn( $x ) => 'islabeya_entrega_no_disponible' === $x['code'] ) );
		$chk( 'mixto: un solo error con los productos afectados, no los demás', 1 === count( $nd ) && false !== strpos( $nd[0]['message'], 'Solo recogida' ) && false !== strpos( $nd[0]['message'], 'Con domicilio A' ) && false === strpos( $nd[0]['message'], 'Envio gratis' ) && false === strpos( $nd[0]['message'], 'Moto' ) );
		$post( 'Villa Clara', 'Santa Clara' );
		$chk( 'mixto en Villa Clara: nada bloqueado', array() === $est()['bloqueadas'] );

		// Quien recibe o recoge: datos obligatorios en TODOS los pedidos y sin dirección cuando no hay domicilio.
		$field_list = static function ( $step ) {
			( new ReflectionProperty( WC_Checkout::class, 'fields' ) )->setValue( WC()->checkout(), null );
			$f = wp_list_pluck( islabeya_checkout_errores_wc( array(), $step ), 'field' );
			sort( $f );
			return $f;
		};
		$k = $cart( array( $solo ) );
		$post( 'Villa Clara' );
		$chk( 'solo recogida: el paso pide provincia, nombre, apellidos y teléfono, sin municipio ni dirección', array( 'shipping_first_name', 'shipping_last_name', 'shipping_phone', 'shipping_state' ) === $field_list( 2 ) );
		$own = wp_list_pluck( islabeya_checkout_errores( array( 'shipping_state' => 'Villa Clara' ), 2 ), 'field' );
		sort( $own );
		$chk( 'solo recogida: carnet y teléfono +53 de quien recoge obligatorios', array( 'shipping_identity_card', 'shipping_phone' ) === $own );
		$chk( 'solo recogida: el carnet no se pide en el paso 1 (ni como comprador)', ! isset( WC()->checkout()->get_checkout_fields( 'billing' )['billing_identity_card'] ) );
		$d = islabeya_checkout_rellenar_envio_recogida(
			array(
				'billing_address_1' => 'Calle Fact',
				'billing_city'      => 'Madrid',
			)
		);
		$chk( 'solo recogida: país Cuba y lo que no se pide se copia de la facturación', 'CU' === $d['shipping_country'] && 'Calle Fact' === $d['shipping_address_1'] );
		$k = $cart( array( $moto ) );
		$post( 'Villa Clara' );
		$chk( 'moto: mismos datos obligatorios del destinatario', array( 'shipping_first_name', 'shipping_last_name', 'shipping_phone', 'shipping_state' ) === $field_list( 2 ) );
		$k = $cart( array( $libre ) );
		$post( 'Villa Clara', 'Santa Clara' );
		$chk( 'domicilio: además municipio, dirección y nº de casa', array( 'shipping_address_1', 'shipping_city', 'shipping_first_name', 'shipping_house_number', 'shipping_last_name', 'shipping_phone', 'shipping_state' ) === $field_list( 2 ) );
		$k   = $cart( array( $solo ) );
		$tpl = static function () {
			ob_start();
			wc_get_template( 'checkout/form-shipping.php', array( 'checkout' => WC()->checkout() ) );
			return ob_get_clean();
		};
		$post( 'Villa Clara' );
		$html = $tpl();
		$chk(
			'plantilla del paso (solo recogida): «Persona que recogerá», carnet y teléfono visibles; sin dirección',
			false !== strpos( $html, 'Persona que recogerá' ) && false !== strpos( $html, 'shipping_identity_card' ) && false !== strpos( $html, 'shipping_phone' ) && false === strpos( $html, 'shipping_address_1' ) && false === strpos( $html, 'shipping_house_number' )
		);
	} finally {
		$_POST = array();
		remove_filter( 'woocommerce_is_purchasable', '__return_true', 99 );
		remove_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $rules );
		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}
		foreach ( $orders as $o ) {
			$o->delete( true );
		}
		foreach ( $pids as $id ) {
			wp_delete_post( $id, true );
		}
		if ( $cat_id ) {
			wp_delete_term( $cat_id, 'product_cat' );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $vendors as $v ) {
			wp_delete_user( $v );
		}
	}

	if ( $fail ) {
		WP_CLI::error( "Fallan:\n - " . implode( "\n - ", $fail ), false );
		exit( 1 );
	}
	WP_CLI::success( $n . ' comprobaciones del checkout con entrega mixta correctas.' );
} )();
