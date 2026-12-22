<?php
/**
 * Autocomprobación de la entrega v2 (inc/domicilio.php, R1 de inc/delivery-info.php, _shipping_type). Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/entrega-v2.php
 * Crea vendedor, productos y datos de tienda temporales, cambia una cabecera y lo restaura; todo se deshace al acabar.
 *
 * @package IslaBeya
 */

( static function () {
	$islabeya_fail = array();
	$islabeya_n    = 0;
	$islabeya_chk  = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
		++$islabeya_n;
		if ( ! $ok ) {
			$islabeya_fail[] = $name;
		}
	};
	$islabeya_term = static function ( $name, $parent_id = 0 ) {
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

	$islabeya_vendor  = 0;
	$islabeya_pids    = array();
	$islabeya_restore = array();

	try {
		// Cabeceras: siembra (idempotente) y comprobación.
		islabeya_cabeceras_seed();
		$vc    = $islabeya_term( 'Villa Clara' );
		$cam   = $islabeya_term( 'Camagüey' );
		$hol   = $islabeya_term( 'Holguín' );
		$hab   = $islabeya_term( 'La Habana' );
		$sc    = $islabeya_term( 'Santa Clara', $vc );
		$cam_m = $islabeya_term( 'Camagüey', $cam );
		$hol_m = $islabeya_term( 'Holguín', $hol );
		$cam_o = $islabeya_term( 'Florida', $cam );
		$vc_o  = $islabeya_term( 'Caibarién', $vc );
		$hol_o = $islabeya_term( 'Gibara', $hol );
		if ( ! $vc || ! $cam || ! $hol || ! $sc || ! $cam_m || ! $hol_m || ! $cam_o || ! $vc_o || ! $hol_o ) {
			WP_CLI::error( 'Faltan provincias o municipios de prueba (docs/herramientas/datos-ref/provincias.php).' );
		}
		$islabeya_chk( 'cabecera de Villa Clara = Santa Clara', islabeya_provincia_cabecera( $vc ) === $sc );
		$islabeya_chk( 'cabecera de Camagüey = municipio Camagüey', islabeya_provincia_cabecera( $cam ) === $cam_m );
		$hab_v = $islabeya_term( 'Habana Vieja', $hab );
		$islabeya_chk( 'cabecera de La Habana = La Habana Vieja', $hab_v && islabeya_provincia_cabecera( $hab ) === $hab_v );
		$dry = islabeya_cabeceras_seed( true );
		$islabeya_chk( 'seed idempotente: nada nuevo por marcar', ! $dry['marcadas'] );
		$islabeya_chk( 'una sola cabecera por provincia', true === islabeya_provincia_set_cabecera( $vc, $sc ) && 1 === count( array_filter( array_keys( islabeya_domicilio_arbol(), $vc, true ), static fn( $c ) => get_term_meta( $c, '_cabecera', true ) ) ) );
		$islabeya_chk( 'municipio de otra provincia no puede ser cabecera', is_wp_error( islabeya_provincia_set_cabecera( $vc, $cam_m ) ) && islabeya_provincia_cabecera( $vc ) === $sc );

		// Vendedor con tienda en Villa Clara.
		$islabeya_vendor = wp_insert_user(
			array(
				'user_login' => 'ev2_' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password( 20 ),
				'user_email' => 'ev2_' . wp_generate_password( 6, false ) . '@example.test',
				'role'       => 'customer',
			)
		);
		update_user_meta(
			$islabeya_vendor,
			'dokan_profile_settings',
			array(
				'store_name' => 'Tienda Prueba E1',
				'phone'      => '+5355550000',
				'address'    => array(
					'street_1' => 'Calle 1 n.º 2',
					'city'     => 'Santa Clara',
					'state'    => 'Villa Clara',
				),
			)
		);
		$islabeya_new = static function ( $type, $extra = array() ) use ( &$islabeya_pids, $islabeya_vendor ) {
			$p = new WC_Product_Simple();
			$p->set_name( 'Prueba entrega v2' );
			$p->set_status( 'draft' );
			$p->set_regular_price( '10' );
			$id = $p->save();
			wp_update_post(
				array(
					'ID'          => $id,
					'post_author' => $islabeya_vendor,
				)
			);
			update_post_meta( $id, '_shipping_type', $type );
			if ( $extra ) {
				$r = islabeya_domicilio_set( $id, $extra );
				if ( is_wp_error( $r ) ) {
					WP_CLI::error( 'Datos de prueba: ' . $r->get_error_message() );
				}
			}
			$islabeya_pids[] = $id;
			return $id;
		};
		$theme_days   = islabeya_delivery_days();

		// Producto sin zonas = solo recogida.
		$solo = $islabeya_new( 'recogida' );
		$r    = islabeya_domicilio_resolver( $solo, $cam );
		$islabeya_chk( 'sin zonas: domicilio no disponible', ! $r['disponible'] && 'ninguno' === $r['ambito'] );
		$i = islabeya_delivery_info( $solo );
		$islabeya_chk( 'R1 sin zonas: modo recogida, badge recogida, sin pill', 'R1' === $i['rule'] && 'recogida' === $i['mode'] && 'recogida' === $i['badge'] && ! $i['free_pill'] && 0.0 === $i['cost'] );
		$islabeya_chk( 'R1: textos con la provincia de la tienda', 'Recogida en Villa Clara' === $i['ship']['text'] && 'Recogida en Villa Clara' === $i['card'] );
		$islabeya_chk( 'R1: datos de la tienda (dirección, municipio, teléfono, nombre)', 'Calle 1 n.º 2' === $i['pickup']['direccion'] && 'Santa Clara' === $i['pickup']['municipio'] && '+5355550000' === $i['pickup']['telefono'] && 'Tienda Prueba E1' === $i['pickup']['tienda'] && $vc === $i['pickup']['provincia_id'] );
		$islabeya_chk( 'R1: línea de tienda con dirección, municipio y teléfono', false !== strpos( $i['store'], 'Calle 1' ) && false !== strpos( $i['store'], '+5355550000' ) );
		$islabeya_chk( 'solo recogida: solo se compra en la provincia de la tienda', array( $vc => 'Villa Clara' ) === $i['disponibilidad']['provincias'] && 'Solo se vende para recoger en Villa Clara: no disponible para otras provincias' === $i['disponibilidad']['texto'] && 'Este producto solo se puede comprar para recogerlo en Villa Clara' === $i['disponibilidad']['motivo'] );
		$islabeya_chk( 'solo recogida: disponible en la provincia de la tienda y no en otra', islabeya_delivery_disponible( $i, $vc ) && ! islabeya_delivery_disponible( $i, $cam ) && islabeya_delivery_disponible( $i, 0 ) );
		$i = islabeya_delivery_info( $solo, $cam, 0, 'domicilio' );
		$islabeya_chk( 'elegir domicilio sin zona se queda en recogida', 'recogida' === $i['mode'] && 'R1' === $i['rule'] );

		// Jerarquía completa: cada nivel gana al siguiente.
		update_user_meta( $islabeya_vendor, ISLABEYA_DOM_TIENDA_META, '' );
		$full = array(
			'zonas' => array(
				array(
					'provincia'  => $cam,
					'municipios' => array( $cam_o ),
				),
			),
		);
		$prod = $islabeya_new( 'recogida', $full );
		$res  = static fn( $m = 0 ) => islabeya_domicilio_resolver( $prod, $cam, $m );
		$r    = $res();
		$islabeya_chk( 'solo tema: costo 0 y plazo del tema, origen tema', $r['disponible'] && 'cabecera' === $r['ambito'] && 0.0 === $r['costo'] && $r['dias'] === $theme_days && 'tema' === $r['origen'] );
		$islabeya_chk( 'provincia sin municipios = solo cabecera', ! $res( $islabeya_term( 'Nuevitas', $cam ) )['disponible'] && $res( $cam_m )['disponible'] );
		$islabeya_chk( 'municipio marcado: ámbito municipio', 'municipio' === $res( $cam_o )['ambito'] );
		$islabeya_chk( 'municipio de otra provincia no disponible', ! islabeya_domicilio_resolver( $prod, $cam, $vc_o )['disponible'] && ! islabeya_domicilio_resolver( $prod, $hol )['disponible'] );

		$set  = static function ( $tienda, $producto ) use ( $islabeya_vendor, $prod ) {
			$a = islabeya_domicilio_tienda_set( $islabeya_vendor, $tienda );
			$b = islabeya_domicilio_set( $prod, $producto );
			return true === $a && true === $b;
		};
		$tar  = static fn( $c, $a, $b ) => array(
			'costo'    => $c,
			'dias_min' => $a,
			'dias_max' => $b,
		);
		$zona = static fn( $extra = array() ) => array(
			'zonas' => array(
				array(
					'provincia'  => $cam,
					'municipios' => array( $cam_o ),
				) + $extra,
			),
		);

		$tienda = array(
			'general'    => $tar( 5, 10, 20 ),
			'provincias' => array( $cam => $tar( 6, 8, 9 ) ),
			'municipios' => array( $cam_o => $tar( 7, 4, 5 ) ),
		);
		$islabeya_chk( 'guardar tarifas', $set( $tienda, $zona() ) );
		$r = $res( $cam_o );
		$islabeya_chk( 'tienda-municipio gana a tienda-provincia', 7.0 === $r['costo'] && 'tienda-municipio' === $r['origen'] && array( 4, 5 ) === array_values( $r['dias'] ) );
		$r = $res();
		$islabeya_chk( 'tienda-provincia gana a tienda (cabecera)', 6.0 === $r['costo'] && 'tienda-provincia' === $r['origen'] && 8 === $r['dias']['min'] );
		unset( $tienda['provincias'], $tienda['municipios'] );
		$set( $tienda, $zona() );
		$r = $res();
		$islabeya_chk( 'tienda general gana al tema', 5.0 === $r['costo'] && 'tienda' === $r['origen'] && 20 === $r['dias']['max'] );
		$prod_general  = $zona();
		$prod_general += $tar( 3.5, 2, 3 );
		$set( $tienda, $prod_general );
		$r = $res();
		$islabeya_chk( 'producto general gana a la tienda', 3.5 === $r['costo'] && 'producto' === $r['origen'] && 3 === $r['dias']['max'] );
		$set( $tienda, $zona( $tar( 2, 1, 1 ) ) + $tar( 3.5, 2, 3 ) );
		$r = $res();
		$islabeya_chk( 'producto-provincia gana al producto', 2.0 === $r['costo'] && 'producto-provincia' === $r['origen'] );
		$r = $res( $cam_o );
		$islabeya_chk( 'municipio sin tarifa propia hereda la zona', 2.0 === $r['costo'] && 'municipio' === $r['ambito'] );
		$set( $tienda, $zona( $tar( 2, 1, 1 ) + array( 'tarifas' => array( $cam_o => $tar( 0, 5, 6 ) ) ) ) );
		$r = $res( $cam_o );
		$islabeya_chk( 'producto-municipio gana a producto-provincia (costo 0 = gratis, no hereda)', 0.0 === $r['costo'] && 'producto-municipio' === $r['origen'] && 6 === $r['dias']['max'] );
		$r = $res();
		$islabeya_chk( 'la cabecera no usa la tarifa del municipio', 2.0 === $r['costo'] );
		// Costo y plazo se resuelven por separado.
		$set( $tienda, $zona( array( 'costo' => 9 ) ) );
		$r = $res();
		$islabeya_chk( 'costo del producto + plazo de la tienda', 9.0 === $r['costo'] && 'producto-provincia' === $r['origen'] && 'tienda' === $r['origen_dias'] && 20 === $r['dias']['max'] );

		// Provincia sin cabecera: no disponible por cabecera, pero sí por municipio marcado.
		$antes = islabeya_provincia_cabecera( $cam );
		islabeya_provincia_set_cabecera( $cam, 0 );
		$islabeya_restore[] = array( $cam, $antes );
		$islabeya_chk( 'sin cabecera: la provincia sola no está disponible', ! $res()['disponible'] && 0 === islabeya_provincia_cabecera( $cam ) );
		$islabeya_chk( 'sin cabecera: el municipio marcado sí', $res( $cam_o )['disponible'] && ! $res( $cam_m )['disponible'] );
		$zs = islabeya_domicilio_zonas( $prod );
		$islabeya_chk( 'zonas: sin cabecera no lista la cabecera', 0 === $zs[0]['cabecera_id'] && 1 === count( $zs[0]['ambitos'] ) );
		islabeya_provincia_set_cabecera( $cam, $antes );
		$zs = islabeya_domicilio_zonas( $prod );
		$islabeya_chk( 'zonas: cabecera primero, luego municipios', 2 === count( $zs[0]['ambitos'] ) && 'cabecera' === $zs[0]['ambitos'][0]['ambito'] && $cam_m === $zs[0]['ambitos'][0]['municipio_id'] );

		// Validación de JSON hostil.
		$bad = static fn( $raw, $scope = 'producto' ) => islabeya_domicilio_normalize( $raw, $scope );
		$islabeya_chk( 'JSON roto', array_key_exists( 'json', $bad( '{no' )['errors'] ) );
		$islabeya_chk( 'JSON enorme', array_key_exists( 'json', $bad( str_repeat( 'a', ISLABEYA_DOM_MAX_BYTES + 1 ) )['errors'] ) );
		$islabeya_chk( 'versión futura', array_key_exists( 'v', $bad( array( 'v' => 99 ) )['errors'] ) );
		$islabeya_chk( 'provincia inexistente', array_key_exists( 'zonas.0.provincia', $bad( array( 'zonas' => array( array( 'provincia' => 99999999 ) ) ) )['errors'] ) );
		$islabeya_chk( 'municipio como provincia', array_key_exists( 'zonas.0.provincia', $bad( array( 'zonas' => array( array( 'provincia' => $cam_o ) ) ) )['errors'] ) );
		$islabeya_chk(
			'municipio de otra provincia',
			array_key_exists(
				'zonas.0.municipios',
				$bad(
					array(
						'zonas' => array(
							array(
								'provincia'  => $cam,
								'municipios' => array( $vc_o ),
							),
						),
					)
				)['errors']
			)
		);
		$islabeya_chk( 'provincia repetida', array_key_exists( 'zonas.1.provincia', $bad( array( 'zonas' => array( array( 'provincia' => $cam ), array( 'provincia' => $cam ) ) ) )['errors'] ) );
		$islabeya_chk( 'costo negativo', array_key_exists( 'costo', $bad( array( 'costo' => -1 ) )['errors'] ) );
		$islabeya_chk( 'costo con tres decimales', array_key_exists( 'costo', $bad( array( 'costo' => '1.234' ) )['errors'] ) );
		$islabeya_chk( 'costo texto, array o infinito', array_key_exists( 'costo', $bad( array( 'costo' => 'abc' ) )['errors'] ) && array_key_exists( 'costo', $bad( array( 'costo' => array( 1 ) ) )['errors'] ) && array_key_exists( 'costo', $bad( array( 'costo' => INF ) )['errors'] ) );
		$islabeya_chk( 'costo sobre el tope', array_key_exists( 'costo', $bad( array( 'costo' => ISLABEYA_DOM_MAX_COSTO + 1 ) )['errors'] ) );
		$islabeya_chk( 'costo con coma y redondeo', 12.5 === $bad( array( 'costo' => '12,50' ) )['data']['costo'] );
		$islabeya_chk(
			'días no enteros',
			array_key_exists(
				'dias_min',
				$bad(
					array(
						'dias_min' => 1.5,
						'dias_max' => 3,
					)
				)['errors']
			)
		);
		$islabeya_chk(
			'días sobre el tope',
			array_key_exists(
				'dias_max',
				$bad(
					array(
						'dias_min' => 1,
						'dias_max' => 5000,
					)
				)['errors']
			)
		);
		$islabeya_chk(
			'mín mayor que máx',
			array_key_exists(
				'dias_max',
				$bad(
					array(
						'dias_min' => 9,
						'dias_max' => 3,
					)
				)['errors']
			)
		);
		$islabeya_chk( 'solo un extremo del plazo', array_key_exists( 'dias_max', $bad( array( 'dias_min' => 9 ) )['errors'] ) );
		$islabeya_chk( 'tienda: ids ajenos', array_key_exists( 'provincias.' . $cam_o, $bad( array( 'provincias' => array( $cam_o => array( 'costo' => 1 ) ) ), 'tienda' )['errors'] ) && array_key_exists( 'municipios.' . $cam, $bad( array( 'municipios' => array( $cam => array( 'costo' => 1 ) ) ), 'tienda' )['errors'] ) );
		$islabeya_chk( 'tienda: claves no numéricas', array_key_exists( 'provincias.0', $bad( array( 'provincias' => array( '../x' => array( 'costo' => 1 ) ) ), 'tienda' )['errors'] ) );
		$islabeya_chk(
			'campos desconocidos se descartan',
			array( 'v', 'zonas', 'costo', 'dias_min', 'dias_max' ) === array_keys(
				$bad(
					array(
						'x'        => 1,
						'zonas'    => array(),
						'<script>' => 1,
					)
				)['data']
			)
		);
		$islabeya_chk( 'set rechaza y no guarda', is_wp_error( islabeya_domicilio_set( $prod, array( 'costo' => -5 ) ) ) && 9.0 === islabeya_domicilio_get( $prod )['zonas'][0]['costo'] );
		update_post_meta( $prod, ISLABEYA_DOM_META, wp_slash( '{"zonas":[{"provincia":99999999}],"costo":-3}' ) );
		$islabeya_chk( 'get con meta hostil guardado: descarta lo inválido', array() === islabeya_domicilio_get( $prod )['zonas'] && null === islabeya_domicilio_get( $prod )['costo'] && ! islabeya_domicilio_resolver( $prod, $cam )['disponible'] );

		// Badge y textos con/sin otras provincias; recogida + domicilio con elección; costo 0 vs > 0.
		$set(
			$tienda,
			array(
				'zonas' => array(
					array(
						'provincia' => $vc,
						'costo'     => 4,
					),
				),
			)
		);
		$i = islabeya_delivery_info( $prod );
		$islabeya_chk( 'domicilio solo en la provincia de la tienda: sin sufijo', 'recogida-domicilio' === $i['badge'] && 'Recogida en Villa Clara' === $i['card'] );
		$set(
			$tienda,
			array(
				'zonas' => array(
					array( 'provincia' => $vc ),
					array(
						'provincia'  => $hol,
						'municipios' => array( $hol_o ),
						'costo'      => 0,
					),
				),
			)
		);
		$i = islabeya_delivery_info( $prod );
		$islabeya_chk( 'domicilio a otras provincias: badge y sufijo', 'recogida-domicilio' === $i['badge'] && 'Recogida en Villa Clara · Domicilio a otras provincias' === $i['card'] && ! $i['free_pill'] && 'recogida' === $i['mode'] );
		$islabeya_chk( 'recogida + domicilio: tienda y zonas, nada más', array( $vc => 'Villa Clara', $hol => 'Holguín' ) === $i['disponibilidad']['provincias'] && 'Este producto solo se puede comprar para recogerlo en Villa Clara y con domicilio en Holguín' === $i['disponibilidad']['motivo'] && islabeya_delivery_disponible( $i, $hol ) && ! islabeya_delivery_disponible( $i, $cam ) );
		$islabeya_chk( 'zone_lines detalla provincia, municipio, costo y plazo', 3 === count( $i['zone_lines'] ) && false !== strpos( implode( '|', $i['zone_lines'] ), 'Holguín, Gibara: Gratis' ) );
		$i = islabeya_delivery_info( $prod, $hol, $hol_o );
		$islabeya_chk( 'con zona y sin elección: recogida por defecto con info del domicilio', 'recogida' === $i['mode'] && $i['domicilio']['disponible'] );
		$i = islabeya_delivery_info( $prod, $hol, $hol_o, 'domicilio' );
		$islabeya_chk( 'elegir domicilio gratis: modo domicilio, costo 0, sin pill', 'domicilio' === $i['mode'] && 'R1D' === $i['rule'] && 0.0 === $i['cost'] && ! $i['free_pill'] && 'Domicilio a Holguín' === $i['ship']['text'] );
		$i = islabeya_delivery_info( $prod, $vc, 0, 'domicilio' );
		$islabeya_chk( 'domicilio con costo > 0 en la cabecera', 'domicilio' === $i['mode'] && 5.0 === $i['cost'] );
		$i = islabeya_delivery_info( $prod, $cam, 0, 'domicilio' );
		$islabeya_chk( 'zona no admitida con domicilio pedido: recogida', 'recogida' === $i['mode'] && ! $i['domicilio']['disponible'] );
		$islabeya_chk( 'otros tipos no cambian: R3 y sin campos de R1', 'R3' === islabeya_delivery_info( 0 )['rule'] && '' === islabeya_delivery_info( 0 )['badge'] && array() === islabeya_delivery_info( 0 )['pickup'] );
		$islabeya_chk( 'sin restricción (R3): todas las provincias', null === islabeya_delivery_info( 0 )['disponibilidad']['provincias'] && islabeya_delivery_disponible( islabeya_delivery_info( 0 ), $cam ) );
		$islabeya_chk( 'productos sin tienda con provincia reconocida: no se restringe', null === islabeya_delivery_disponibilidad( '', 0, array(), array() )['provincias'] );

		// Cargos del carrito.
		$prod2 = $islabeya_new(
			'recogida',
			array(
				'zonas' => array(
					array(
						'provincia' => $hol,
						'costo'     => 2.25,
						'dias_min'  => 1,
						'dias_max'  => 50,
					),
				),
			)
		);
		$grat  = $islabeya_new( 'gratuito' );
		$items = array(
			'a' => array( 'product_id' => $prod ),
			'b' => array( 'product_id' => $prod2 ),
			'c' => array( 'product_id' => $solo ),
			'd' => array( 'product_id' => $grat ),
		);
		$fees  = islabeya_domicilio_cart_fees(
			$items,
			$hol,
			0,
			array(
				'a' => 'domicilio',
				'b' => 'domicilio',
				'c' => 'domicilio',
				'd' => 'domicilio',
			)
		);
		$islabeya_chk( 'cargos: una tienda, suma de líneas válidas', 1 === count( $fees ) && $islabeya_vendor === $fees[0]['vendor_id'] && 2.25 === $fees[0]['amount'] && 2 === count( $fees[0]['lines'] ) );
		$islabeya_chk( 'cargos: plazo = el más largo y etiqueta', 50 === $fees[0]['dias']['max'] && 'Domicilio – Tienda Prueba E1' === $fees[0]['label'] );
		$islabeya_chk(
			'cargos: sin elección o sin zona no hay cargo',
			array() === islabeya_domicilio_cart_fees( $items, $hol, 0, array() ) && array() === islabeya_domicilio_cart_fees(
				$items,
				$cam,
				0,
				array(
					'a' => 'domicilio',
					'b' => 'domicilio',
				)
			)
		);

		// _shipping_type: lista blanca y precedencia.
		$_POST['shipping_type'] = 'volador';
		save_shipping_type( $solo );
		$islabeya_chk( 'tipo fuera de la lista blanca se ignora', 'recogida' === get_post_meta( $solo, '_shipping_type', true ) );
		$_POST['shipping_type'] = array( 'recogida' );
		save_shipping_type( $solo );
		$_POST['shipping_type'] = 'GRATUITO ';
		save_shipping_type( $solo );
		$islabeya_chk( 'tipo válido se normaliza y guarda', 'gratuito' === get_post_meta( $solo, '_shipping_type', true ) );
		unset( $_POST['shipping_type'] );
		$prov_t = $islabeya_new( 'gratis-provincia' );
		wp_set_object_terms( $prov_t, array( $vc ), 'provincia' );
		$islabeya_chk( 'gratis-provincia con términos = R4', 'R4' === islabeya_delivery_info( $prov_t )['rule'] );
		update_post_meta( $prov_t, '_shipping_type', 'gratuito' );
		$islabeya_chk( 'gratuito explícito manda sobre los términos heredados: R3', 'R3' === islabeya_delivery_info( $prov_t )['rule'] );
	} finally {
		foreach ( $islabeya_restore as $pair ) {
			islabeya_provincia_set_cabecera( $pair[0], $pair[1] );
		}
		foreach ( $islabeya_pids as $id ) {
			wp_delete_post( $id, true );
		}
		if ( $islabeya_vendor ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $islabeya_vendor );
		}
	}

	if ( $islabeya_fail ) {
		WP_CLI::error( "Fallan:\n - " . implode( "\n - ", $islabeya_fail ), false );
		exit( 1 );
	}
	WP_CLI::success( $islabeya_n . ' comprobaciones de la entrega v2 correctas.' );
} )();
