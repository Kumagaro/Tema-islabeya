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

		// 1) Sin domicilio posible: sin paso de entrega (como hoy).
		$k = $cart( array( $solo ) );
		$post();
		$chk( 'solo recogida sin zonas: modo none, sin paso', 'none' === $est()['mode'] && ! $est()['paso'] );
		$post( 'Villa Clara' );
		$chk( 'solo recogida sin zonas con provincia: sigue none', 'none' === islabeya_checkout_modo() );
		$chk( 'solo recogida: una forma (recogida), casilla necesaria', 1 === $est()['n_formas'] && $est()['recogida'] );

		// 2) Recogida con domicilio posible: paso con provincia opcional.
		$k = $cart( array( $dom_a ) );
		$post();
		$chk( 'recogida con zonas sin provincia: modo optional con paso', 'optional' === $est()['mode'] && $est()['paso'] );
		$post( 'Villa Clara' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'provincia con zona: elegible, por defecto recogida', $l['elegible'] && 'recogida' === $l['forma'] && 'optional' === islabeya_checkout_modo() );
		$chk( 'opción de domicilio: costo, plazo y lugares', 3.5 === $l['opcion']['costo'] && 2 === $l['opcion']['dias']['min'] && false !== strpos( $l['zona_texto'], 'Santa Clara (cabecera)' ) && false !== strpos( $l['zona_texto'], 'Caibarién' ) );
		$post( 'Camagüey' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'provincia sin zona: recogida obligatoria marcada', ! $l['elegible'] && $l['forzada'] && '' !== $l['motivo'] && 'recogida' === $l['forma'] );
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
		$chk( 'moto sin provincia: full (se pide)', 'full' === $est()['mode'] && 'cabecera' === $est()['lineas'][ $k[0] ]['forma'] );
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
		$chk( 'moto en provincia excluida: recogida obligatoria, modo reduced', 'recogida' === $l['forma'] && $l['forzada'] && 'reduced' === islabeya_checkout_modo() );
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

		// 8) Provincias con entrega a domicilio (aviso informativo).
		$cart( array( $dom_a ) );
		$chk( 'provincias con entrega: solo las de la zona', array( $vc => 'Villa Clara' ) === islabeya_checkout_provincias_con_entrega() );
		$cart( array( $dom_a, $prov_p ) );
		$chk( 'provincias con entrega: suma R1 con R4', array( $vc => 'Villa Clara' ) === islabeya_checkout_provincias_con_entrega() );
		$cart( array( $dom_a, $libre ) );
		$chk( 'provincias con entrega: producto gratis a todas = null (todas)', null === islabeya_checkout_provincias_con_entrega() );
		$k = $cart( array( $prov_p ) );
		$post( 'Camagüey' );
		$l = $est()['lineas'][ $k[0] ];
		$chk( 'R4 fuera de su provincia: recogida obligatoria (R5), modo reduced', 'recogida' === $l['forma'] && $l['forzada'] && 'reduced' === islabeya_checkout_modo() );
		$post( 'Villa Clara', 'Santa Clara' );
		$chk( 'R4 en su provincia: domicilio gratis', 'domicilio' === $est()['lineas'][ $k[0] ]['forma'] );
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
