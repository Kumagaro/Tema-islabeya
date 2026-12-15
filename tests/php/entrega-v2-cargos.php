<?php
/**
 * Autocomprobación del cargo de domicilio por tienda (inc/domicilio-cargo-tienda.php): se copia al subpedido de la
 * tienda que entrega, Dokan lo suma al neto del vendedor sin comisión (filtro islabeya_domicilio_comision), con 1 y 2
 * tiendas, costo 0, comisión, reembolso, idempotencia, saldo del vendedor, panel y correo. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/entrega-v2-cargos.php
 * Crea vendedores, productos y pedidos temporales (y sus filas de Dokan); todo se deshace al acabar.
 *
 * @package IslaBeya
 */

( static function () {
	global $wpdb;
	$fail = array();
	$n    = 0;
	$chk  = static function ( $name, $ok ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name;
		}
	};
	$eq   = static fn( $a, $b ) => abs( (float) $a - (float) $b ) < 0.005;

	add_filter( 'pre_wp_mail', '__return_true' ); // Sin servidor de correo en pruebas.
	$vendors = array();
	$pids    = array();
	$orders  = array();
	$oids    = array();

	try {
		$mk_vendor = static function ( $name ) use ( &$vendors ) {
			$id = wp_insert_user(
				array(
					'user_login' => 'f2_' . wp_generate_password( 6, false ),
					'user_pass'  => wp_generate_password( 20 ),
					'user_email' => 'f2_' . wp_generate_password( 6, false ) . '@example.test',
					'role'       => 'customer',
				)
			);
			update_user_meta( $id, 'dokan_enable_selling', 'yes' );
			update_user_meta( $id, 'dokan_profile_settings', array( 'store_name' => $name ) );
			$vendors[] = $id;
			return $id;
		};
		$va        = $mk_vendor( 'Tienda A' );
		$vb        = $mk_vendor( 'Tienda B' );
		$mk_prod   = static function ( $vendor ) use ( &$pids ) {
			$p = new WC_Product_Simple();
			$p->set_name( 'Producto f2' );
			$p->set_status( 'publish' );
			$p->set_regular_price( '10' );
			$id = $p->save();
			wp_update_post(
				array(
					'ID'          => $id,
					'post_author' => $vendor,
				)
			);
			$pids[] = $id;
			return $id;
		};
		$pa        = $mk_prod( $va );
		$pb        = $mk_prod( $vb );

		/** Pedido del cliente: productos y cargos [vendor, nombre, importe]; Dokan lo divide como en el checkout. */
		$mk_order = static function ( array $prods, array $fees ) use ( &$orders, &$oids ) {
			$order = wc_create_order();
			foreach ( $prods as $pid ) {
				$item = new WC_Order_Item_Product();
				$item->set_product( wc_get_product( $pid ) );
				$item->set_quantity( 1 );
				$item->set_subtotal( 10 );
				$item->set_total( 10 );
				$order->add_item( $item );
			}
			foreach ( $fees as $f ) {
				$fee = new WC_Order_Item_Fee();
				$fee->set_name( $f[1] );
				$fee->set_total( $f[2] );
				$fee->set_tax_status( 'none' );
				$fee->update_meta_data(
					ISLABEYA_ENTREGA_META,
					array(
						'v'         => 1,
						'vendor_id' => $f[0],
						'tienda'    => $f[1],
					)
				);
				$order->add_item( $fee );
			}
			$order->set_billing_email( 'cliente@example.test' );
			$order->set_status( 'processing' );
			$order->calculate_totals( false );
			$order->save();
			dokan()->order->maybe_split_orders( $order->get_id() );
			$orders[] = $order->get_id();
			$oids[]   = $order->get_id();
			foreach ( dokan()->order->get_child_orders( $order->get_id() ) as $c ) {
				$oids[] = $c->get_id();
			}
			return wc_get_order( $order->get_id() );
		};
		$net      = static function ( $order_id ) use ( $wpdb ) {
			return (float) $wpdb->get_var( $wpdb->prepare( "SELECT net_amount FROM {$wpdb->prefix}dokan_orders WHERE order_id = %d", $order_id ) );
		};
		$children = static function ( $order ) {
			$out = array();
			foreach ( dokan()->order->get_child_orders( $order->get_id() ) as $c ) {
				$out[ (int) $c->get_meta( '_dokan_vendor_id' ) ] = wc_get_order( $c->get_id() );
			}
			return $out;
		};
		$fees_of  = static fn( $o ) => array_values( $o->get_items( 'fee' ) );

		// Referencia sin cargo: neto del vendedor por un producto de 10.
		$ref      = $mk_order( array( $pa ), array() );
		$net_ref  = $net( $ref->get_id() );
		$chk( 'referencia: el vendedor gana algo y no más de 10', $net_ref > 0 && $net_ref <= 10 );

		// A) Dos tiendas: el cargo de cada tienda va a su subpedido y solo a ese.
		$o2 = $mk_order(
			array( $pa, $pb ),
			array(
				array( $va, 'Domicilio – Tienda A', 3.5 ),
				array( $vb, 'Domicilio – Tienda B', 2 ),
			)
		);
		$ch = $children( $o2 );
		$chk( 'dos tiendas: hay un subpedido por tienda', isset( $ch[ $va ], $ch[ $vb ] ) && 2 === count( $ch ) );
		$fa = $fees_of( $ch[ $va ] );
		$fb = $fees_of( $ch[ $vb ] );
		$chk( 'A recibe solo su cargo', 1 === count( $fa ) && 'Domicilio – Tienda A' === $fa[0]->get_name() && $eq( $fa[0]->get_total(), 3.5 ) );
		$chk( 'B recibe solo su cargo', 1 === count( $fb ) && 'Domicilio – Tienda B' === $fb[0]->get_name() && $eq( $fb[0]->get_total(), 2 ) );
		$chk( 'el cargo copiado no lleva impuestos ni pierde el snapshot', $eq( $fa[0]->get_total_tax(), 0 ) && (int) $fa[0]->get_meta( ISLABEYA_ENTREGA_META )['vendor_id'] === $va );
		$chk( 'total del subpedido A = producto + cargo', $eq( $ch[ $va ]->get_total(), 13.5 ) );
		$chk( 'total del subpedido B = producto + cargo', $eq( $ch[ $vb ]->get_total(), 12 ) );
		$chk( 'el pedido del cliente conserva sus 2 cargos y su total', 2 === count( $fees_of( $o2 ) ) && $eq( $o2->get_total(), 25.5 ) );
		$chk( 'neto de A = referencia + 100 % del cargo', $eq( $net( $ch[ $va ]->get_id() ), $net_ref + 3.5 ) );
		$chk( 'neto de B = referencia + 100 % del cargo', $eq( $net( $ch[ $vb ]->get_id() ), $net_ref + 2 ) );
		$chk( 'el pedido padre no cuenta en dokan_orders', 0 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}dokan_orders WHERE order_id = %d", $o2->get_id() ) ) );
		$order_total_a = (float) $wpdb->get_var( $wpdb->prepare( "SELECT order_total FROM {$wpdb->prefix}dokan_orders WHERE order_id = %d", $ch[ $va ]->get_id() ) );
		$chk( 'dokan_orders.order_total de A incluye el cargo', $eq( $order_total_a, 13.5 ) );

		// Saldo del vendedor: el movimiento del pedido es el neto (incluye el domicilio).
		$bal = (float) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(debit) - SUM(credit) FROM {$wpdb->prefix}dokan_vendor_balance WHERE trn_id = %d AND vendor_id = %d", $ch[ $va ]->get_id(), $va ) );
		$chk( 'saldo del vendedor A = neto del subpedido', $eq( $bal, $net( $ch[ $va ]->get_id() ) ) );

		// B) Idempotencia: copiar de nuevo no duplica; rehacer los subpedidos tampoco.
		islabeya_cargo_copiar_a_subpedido( $ch[ $va ], $o2 );
		$chk( 'copiar otra vez no duplica el cargo', 1 === count( $fees_of( $ch[ $va ] ) ) );
		dokan()->order->maybe_split_orders( $o2->get_id(), true );
		$ch2 = $children( wc_get_order( $o2->get_id() ) );
		foreach ( $ch2 as $c ) {
			$oids[] = $c->get_id();
		}
		$chk( 'rehacer subpedidos: 1 cargo cada uno', 2 === count( $ch2 ) && 1 === count( $fees_of( $ch2[ $va ] ) ) && 1 === count( $fees_of( $ch2[ $vb ] ) ) );
		$chk( 'rehacer subpedidos: neto igual y una sola fila por subpedido', $eq( $net( $ch2[ $va ]->get_id() ), $net_ref + 3.5 ) && 1 === (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}dokan_orders WHERE order_id = %d", $ch2[ $va ]->get_id() ) ) );
		$ch = $ch2;

		// C) Reembolso parcial del cargo en el subpedido: el importe y el cargo del padre no se tocan.
		$fee_a  = $fees_of( $ch[ $va ] )[0];
		$refund = wc_create_refund(
			array(
				'order_id'   => $ch[ $va ]->get_id(),
				'amount'     => 1,
				'line_items' => array( $fee_a->get_id() => array( 'refund_total' => 1 ) ),
			)
		);
		$chk( 'reembolso parcial del cargo creado', ! is_wp_error( $refund ) );
		$sub_a = wc_get_order( $ch[ $va ]->get_id() );
		$chk( 'reembolso: el subpedido devuelve 1 del cargo', $eq( $sub_a->get_total_refunded_for_item( $fee_a->get_id(), 'fee' ), 1 ) && $eq( $sub_a->get_total() - $sub_a->get_total_refunded(), 12.5 ) );
		$chk( 'reembolso: el pedido del cliente sigue igual', $eq( wc_get_order( $o2->get_id() )->get_total_refunded(), 0 ) );
		$oc = dokan_get_container()->get( \WeDevs\Dokan\Commission\OrderCommission::class );
		$oc->set_order( $sub_a );
		$oc->calculate();
		$chk( 'reembolso: la ganancia del vendedor baja 1 (el cargo es suyo)', $eq( $oc->get_vendor_total_earning(), $net_ref + 3.5 - 1 ) );

		// D) Una sola tienda: no hay subpedido; el cargo ya está en el pedido y es del vendedor.
		$o1 = $mk_order( array( $pa ), array( array( $va, 'Domicilio – Tienda A', 3.5 ) ) );
		$chk( 'una tienda: sin subpedidos', array() === $children( $o1 ) && (int) $o1->get_meta( '_dokan_vendor_id' ) === $va );
		$chk( 'una tienda: un solo cargo (no se duplica)', 1 === count( $fees_of( $o1 ) ) && $eq( $o1->get_total(), 13.5 ) );
		$chk( 'una tienda: neto = referencia + 100 % del cargo', $eq( $net( $o1->get_id() ), $net_ref + 3.5 ) );

		// E) Costo 0: sin cargo, nada que copiar.
		$o0 = $mk_order( array( $pa, $pb ), array() );
		$c0 = $children( $o0 );
		$chk( 'costo 0: ningún subpedido lleva cargo y el neto no cambia', 0 === count( $fees_of( $c0[ $va ] ) ) && 0 === count( $fees_of( $c0[ $vb ] ) ) && $eq( $net( $c0[ $va ]->get_id() ), $net_ref ) );

		// F) Cargo de otra tienda con un solo vendedor en el pedido: no se copia a quien no corresponde.
		$of = $mk_order( array( $pa, $pb ), array( array( $va, 'Domicilio – Tienda A', 3.5 ) ) );
		$cf = $children( $of );
		$chk( 'cargo solo de A: B no lo recibe', 1 === count( $fees_of( $cf[ $va ] ) ) && 0 === count( $fees_of( $cf[ $vb ] ) ) && $eq( $cf[ $vb ]->get_total(), 10 ) );

		// G) Comisión configurable (filtro): 20 % del cargo para el administrador.
		$pct = static fn() => 20.0;
		add_filter( 'islabeya_domicilio_comision', $pct );
		$oc2 = $mk_order( array( $pa, $pb ), array( array( $va, 'Domicilio – Tienda A', 5 ) ) );
		remove_filter( 'islabeya_domicilio_comision', $pct );
		$cc  = $children( $oc2 );
		$chk( 'comisión 20 %: el vendedor recibe el 80 % del cargo', $eq( $net( $cc[ $va ]->get_id() ), $net_ref + 4 ) );
		$chk( 'comisión por defecto 0 %', $eq( islabeya_cargo_comision( $o1 ), 0 ) );

		// H) Panel del vendedor (detalle) y correo del subpedido muestran el cargo.
		wp_set_current_user( $va );
		$panel = ( static function ( $order_id ) {
			ob_start();
			include get_theme_file_path( 'dokan/orders/details.php' );
			return ob_get_clean();
		} )( $ch[ $va ]->get_id() );
		$plain = static fn( $s ) => trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES, 'UTF-8' ) ) );
		$chk( 'panel del vendedor: muestra «Domicilio – Tienda A» con su importe', false !== strpos( $plain( $panel ), 'Domicilio – Tienda A' ) && false !== strpos( $plain( $panel ), $plain( wc_price( 3.5 ) ) ) );
		$chk( 'panel del vendedor: no muestra el cargo de la otra tienda', false === strpos( $plain( $panel ), 'Tienda B' ) );
		wp_set_current_user( 0 );
		$mail         = WC()->mailer()->emails['WC_Email_New_Order'];
		$mail->object = wc_get_order( $ch[ $va ]->get_id() );
		$html         = $plain( $mail->get_content_html() );
		$chk( 'correo del vendedor: muestra el cargo y su importe', false !== strpos( $html, 'Domicilio – Tienda A' ) && false !== strpos( $html, $plain( wc_price( 3.5 ) ) ) );

		// I) Pedido antiguo (sin snapshot en el cargo): no se toca ni cuenta como domicilio.
		$old = new WC_Order_Item_Fee();
		$old->set_name( 'Cargo antiguo' );
		$chk( 'cargo sin snapshot no es de domicilio', ! islabeya_cargo_es_domicilio( $old ) );
		$chk( 'destinatario sin cargos de domicilio: no cambia', 'admin' === islabeya_cargo_destinatario( 'admin', $ref ) );
		$chk( 'destinatario con cargo de domicilio: vendedor', 'seller' === islabeya_cargo_destinatario( 'admin', $o1 ) );
	} finally {
		wp_set_current_user( 0 );
		foreach ( array_unique( $oids ) as $id ) {
			$o = wc_get_order( $id );
			if ( $o ) {
				foreach ( $o->get_refunds() as $r ) {
					$r->delete( true );
				}
				$o->delete( true );
			}
			$wpdb->delete( $wpdb->prefix . 'dokan_orders', array( 'order_id' => $id ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'dokan_vendor_balance', array( 'trn_id' => $id ), array( '%d' ) );
			$wpdb->delete( $wpdb->prefix . 'dokan_refund', array( 'order_id' => $id ), array( '%d' ) );
		}
		foreach ( $pids as $id ) {
			wp_delete_post( $id, true );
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
	WP_CLI::success( $n . ' comprobaciones del cargo de domicilio por tienda correctas.' );
} )();
