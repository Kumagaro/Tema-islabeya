<?php
/**
 * Autocomprobación del domicilio por viaje (inc/domicilio.php: islabeya_domicilio_viajes y islabeya_domicilio_cart_fees;
 * inc/checkout-entrega-ui.php: islabeya_entrega_costo_html; inc/entrega-pedido.php): una tienda cobra un solo viaje por
 * pedido, el producto con costo propio se cobra aparte una vez, y los pedidos antiguos (costo por línea, sin `viaje`)
 * se siguen leyendo. Se ejecuta con: wp --path=<sitio> eval-file tests/php/entrega-v2-viaje.php
 * Crea vendedores, productos y un pedido temporales y los borra al acabar.
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.AlternativeFunctions -- script de prueba.

( static function () {
	$fail = array();
	$n    = 0;
	$chk  = static function ( $name, $ok ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name;
		}
	};
	$eq   = static fn( $a, $b ) => abs( (float) $a - (float) $b ) < 0.005;
	$pids = array();
	$uids = array();
	$oid  = 0;

	try {
		$prov = get_terms(
			array(
				'taxonomy'   => 'provincia',
				'hide_empty' => false,
				'parent'     => 0,
				'name'       => 'Holguín',
			)
		);
		$hol  = $prov ? (int) $prov[0]->term_id : 0;
		if ( ! $hol ) {
			WP_CLI::error( 'Falta la provincia Holguín.' );
		}
		$tienda_marcada = islabeya_provincia_cabecera( $hol );
		if ( ! $tienda_marcada ) {
			islabeya_cabeceras_seed();
		}

		// A) Reparto puro (sin base de datos).
		$row = static fn( $k, $v, $p, $c, $o ) => array(
			'key'        => $k,
			'vendor_id'  => $v,
			'product_id' => $p,
			'costo'      => $c,
			'origen'     => $o,
		);
		$t   = islabeya_domicilio_viajes( array( $row( 'a', 1, 10, 5, 'tienda' ), $row( 'b', 1, 11, 5, 'tienda' ), $row( 'c', 1, 12, 5, 'tienda' ) ) );
		$chk( '3 líneas de una tienda = un solo viaje de 5', $eq( $t[1]['amount'], 5 ) && $eq( $t[1]['lines']['a']['cobro'], 5 ) && $eq( $t[1]['lines']['b']['cobro'], 0 ) && $t[1]['lines']['a']['primero'] && ! $t[1]['lines']['b']['primero'] );
		$t = islabeya_domicilio_viajes( array( $row( 'a', 1, 10, 5, 'tienda' ), $row( 'b', 2, 20, 3, 'tema' ) ) );
		$chk( 'dos tiendas = dos cargos', 2 === count( $t ) && $eq( $t[1]['amount'], 5 ) && $eq( $t[2]['amount'], 3 ) );
		$t = islabeya_domicilio_viajes( array( $row( 'a', 1, 10, 5, 'tienda' ), $row( 'b', 1, 11, 2, 'producto' ), $row( 'c', 1, 11, 2, 'producto-provincia' ) ) );
		$chk( 'excepción: viaje 5 + costo propio 2 una vez por producto = 7', $eq( $t[1]['amount'], 7 ) && $t[1]['lines']['b']['propio'] && ! $t[1]['lines']['c']['primero'] && $eq( $t[1]['lines']['c']['cobro'], 0 ) );
		$t = islabeya_domicilio_viajes( array( $row( 'a', 1, 11, 0, 'producto' ), $row( 'b', 1, 12, 4, 'producto-municipio' ) ) );
		$chk( 'solo productos con costo propio: sin viaje, suman 4', $eq( $t[1]['amount'], 4 ) && $eq( $t[1]['viaje'], 0 ) );

		// B) Carrito real: vendedor con costo de tienda 5 y un producto con costo propio.
		$vendor = wp_insert_user(
			array(
				'user_login' => 'vj_' . wp_generate_password( 6, false ),
				'user_pass'  => wp_generate_password( 20 ),
				'user_email' => 'vj_' . wp_generate_password( 6, false ) . '@example.test',
				'role'       => 'customer',
			)
		);
		$uids[] = $vendor;
		update_user_meta( $vendor, 'dokan_profile_settings', array( 'store_name' => 'Tienda Viaje' ) );
		islabeya_domicilio_tienda_set(
			$vendor,
			array(
				'general' => array(
					'costo'    => 5,
					'dias_min' => 2,
					'dias_max' => 4,
				),
			)
		);
		$mk = static function ( $costo = null ) use ( &$pids, $vendor, $hol ) {
			$p = new WC_Product_Simple();
			$p->set_name( 'Prueba viaje' );
			$p->set_status( 'draft' );
			$p->set_regular_price( '10' );
			$id = $p->save();
			wp_update_post(
				array(
					'ID'          => $id,
					'post_author' => $vendor,
				)
			);
			update_post_meta( $id, '_shipping_type', 'recogida' );
			$zona = array( 'provincia' => $hol );
			if ( null !== $costo ) {
				$zona['costo'] = $costo;
			}
			islabeya_domicilio_set( $id, array( 'zonas' => array( $zona ) ) );
			$pids[] = $id;
			return $id;
		};
		$p1   = $mk();
		$p2   = $mk();
		$p3   = $mk( 2 );
		$ch   = static fn( array $k ) => array_fill_keys( $k, 'domicilio' );
		$item = static fn( $id, $qty ) => array(
			'product_id' => $id,
			'quantity'   => $qty,
		);
		$f    = islabeya_domicilio_cart_fees( array( 'a' => $item( $p1, 1 ) ), $hol, 0, $ch( array( 'a' ) ) );
		$chk( '1 tienda, 1 unidad: cargo 5', 1 === count( $f ) && $eq( $f[0]['amount'], 5 ) );
		$f = islabeya_domicilio_cart_fees( array( 'a' => $item( $p1, 10 ) ), $hol, 0, $ch( array( 'a' ) ) );
		$chk( '1 tienda, 10 unidades: sigue siendo 5', 1 === count( $f ) && $eq( $f[0]['amount'], 5 ) );
		$f = islabeya_domicilio_cart_fees( array( 'a' => $item( $p1, 3 ), 'b' => $item( $p2, 7 ) ), $hol, 0, $ch( array( 'a', 'b' ) ) );
		$chk( '2 productos de la misma tienda: un solo cargo de 5', 1 === count( $f ) && $eq( $f[0]['amount'], 5 ) && $eq( $f[0]['viaje'], 5 ) );
		$f = islabeya_domicilio_cart_fees( array( 'a' => $item( $p1, 3 ), 'c' => $item( $p3, 4 ) ), $hol, 0, $ch( array( 'a', 'c' ) ) );
		$chk( 'excepción por producto: viaje 5 + propio 2 (no por unidad) = 7', 1 === count( $f ) && $eq( $f[0]['amount'], 7 ) && $f[0]['lines'][1]['propio'] );
		$f = islabeya_domicilio_cart_fees( array( 'a' => $item( $p1, 3 ), 'b' => $item( $p2, 1 ) ), $hol, 0, array( 'a' => 'domicilio' ) );
		$chk( 'solo cuentan las líneas elegidas a domicilio', 1 === count( $f ) && $eq( $f[0]['amount'], 5 ) && 1 === count( $f[0]['lines'] ) );
		$chk( 'plazo del viaje = el de la tienda', 2 === $f[0]['dias']['min'] && 4 === $f[0]['dias']['max'] );

		// C) Texto de cada línea: nuevo (viaje) y antiguo (costo por línea).
		$plain = static fn( $s ) => trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES, 'UTF-8' ) ) );
		$base  = array(
			'forma'    => 'domicilio',
			'rule'     => 'R1',
			'costo'    => 5.0,
			'tienda'   => 'Tienda Viaje',
			'etiqueta' => 'Domicilio a Holguín',
		);
		$chk( 'línea con el viaje: «por viaje de {tienda}»', false !== strpos( $plain( islabeya_entrega_costo_html( $base + array( 'viaje' => array( 'propio' => false, 'primero' => true ) ) ) ), 'por viaje de Tienda Viaje' ) );
		$chk( 'segunda línea de la tienda: «Incluido en el viaje»', 'Incluido en el viaje de Tienda Viaje' === $plain( islabeya_entrega_costo_html( array( 'costo' => 0.0 ) + $base + array( 'viaje' => array( 'propio' => false, 'primero' => false ) ) ) ) );
		$chk( 'sin `viaje` (pedido antiguo): solo su costo', $plain( wc_price( 5 ) ) === $plain( islabeya_entrega_costo_html( $base ) ) && false === strpos( $plain( islabeya_entrega_costo_html( $base ) ), 'viaje' ) );

		$order = wc_create_order();
		$oid   = $order->get_id();
		$mkit  = static function ( $pid, array $snap ) use ( $order ) {
			$it = new WC_Order_Item_Product();
			$it->set_product( wc_get_product( $pid ) );
			$it->set_quantity( 2 );
			$it->update_meta_data( ISLABEYA_ENTREGA_META, $snap );
			$order->add_item( $it );
		};
		$snap  = array(
			'v'       => 1,
			'forma'   => 'domicilio',
			'regla'   => 'R1D',
			'etiqueta' => 'Domicilio a Holguín',
			'costo'   => 3.5,
			'dias'    => array(
				'min' => 2,
				'max' => 4,
			),
			'origen'  => 'producto',
			'destino' => array( 'provincia' => 'Holguín' ),
		);
		$mkit( $p1, $snap ); // Antiguo: sin `viaje`.
		$mkit( $p2, array( 'costo' => 5.0, 'origen' => 'tienda', 'viaje' => array( 'tienda' => 'Tienda Viaje', 'propio' => false, 'primero' => true ) ) + $snap );
		$mkit( $p3, array( 'costo' => 0.0, 'origen' => 'tienda', 'viaje' => array( 'tienda' => 'Tienda Viaje', 'propio' => false, 'primero' => false ) ) + $snap );
		$order->save();
		$order = wc_get_order( $oid );
		$vista = array_values( islabeya_entrega_pedido_vista( $order )['lines'] );
		$rows  = static fn( $v ) => $plain( implode( ' | ', $v['rows'] ) );
		$d0    = islabeya_order_line_delivery( array_values( $order->get_items() )[0] );
		$chk( 'pedido antiguo: se lee sin `viaje`', null === $d0['viaje'] && $eq( $d0['costo'], 3.5 ) );
		$chk( 'pedido antiguo: el texto trae su costo y no dice viaje', false !== strpos( $rows( $vista[0] ), 'Domicilio a Holguín · ' . $plain( wc_price( 3.5 ) ) ) && false === strpos( $rows( $vista[0] ), 'viaje' ) );
		$chk( 'pedido nuevo: primera línea «por viaje de»', false !== strpos( $rows( $vista[1] ), 'por viaje de Tienda Viaje' ) );
		$chk( 'pedido nuevo: segunda línea «Incluido en el viaje»', false !== strpos( $rows( $vista[2] ), 'Incluido en el viaje de Tienda Viaje' ) );
	} finally {
		foreach ( $pids as $id ) {
			wp_delete_post( $id, true );
		}
		if ( $oid ) {
			wp_delete_post( $oid, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $uids as $id ) {
			wp_delete_user( $id );
		}
	}
	WP_CLI::log( sprintf( '%d comprobaciones, %d fallos', $n, count( $fail ) ) );
	foreach ( $fail as $name ) {
		WP_CLI::log( 'FALLA: ' . $name );
	}
	if ( $fail ) {
		WP_CLI::error( 'Hay fallos.' );
	}
	WP_CLI::success( 'Domicilio por viaje: todo bien.' );
} )();
