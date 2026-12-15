<?php
/**
 * Autocomprobación de lo que muestra un pedido ya hecho (inc/entrega-pedido.php): correos HTML y de texto, Telegram,
 * seguimiento y vistas del vendedor dicen lo mismo, por línea, que el checkout. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/entrega-v2-pedidos.php
 * Crea dos vendedores, productos y pedidos temporales; todo se deshace al acabar. Usa las cabeceras ya sembradas.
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

		$mk_order = static function ( array $lines, array $fees = array(), $ack = 0, $legacy = array() ) use ( &$orders, $cart, $post ) {
			$order    = wc_create_order();
			$orders[] = $order;
			$k        = $cart( array_column( $lines, 0 ) );
			foreach ( $lines as $i => $l ) {
				$item = new WC_Order_Item_Product();
				$item->set_product( wc_get_product( $l[0] ) );
				$item->set_quantity( 1 );
				if ( empty( $legacy[ $i ] ) ) {
					islabeya_checkout_guardar_entrega_linea( $item, $k[ $i ] );
				} else {
					foreach ( $legacy[ $i ] as $mk => $mv ) {
						$item->add_meta_data( $mk, $mv );
					}
				}
				$order->add_item( $item );
			}
			foreach ( $fees as $name => $amount ) {
				$fee = new WC_Order_Item_Fee();
				$fee->set_name( $name );
				$fee->set_total( $amount );
				$fee->update_meta_data( ISLABEYA_ENTREGA_META, array( 'v' => 1 ) );
				$order->add_item( $fee );
			}
			$order->set_billing_email( 'cliente@example.test' );
			$order->set_billing_first_name( 'Cliente' );
			$order->set_shipping_state( 'Villa Clara' );
			$order->set_shipping_country( 'CU' );
			if ( $ack ) {
				$order->update_meta_data( '_islabeya_ack_recogida', $ack );
			}
			$order->calculate_totals( false );
			$order->save();
			return wc_get_order( $order->get_id() );
		};
		$plain    = static fn( $s ) => trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES, 'UTF-8' ) ) );
		$price    = static fn( $n ) => $plain( wc_price( $n ) );
		$surfaces = static function ( $order ) use ( $plain ) {
			$tg = islabeya_tg_build_message( $order );
			ob_start();
			wc_get_template( 'order/tracking.php', array( 'order' => $order ) );
			$track         = ob_get_clean();
			$mail          = WC()->mailer()->emails['WC_Email_Customer_Processing_Order'];
			$mail->object  = $order;
			$admin         = WC()->mailer()->emails['WC_Email_New_Order'];
			$admin->object = $order;
			$hold          = WC()->mailer()->emails['WC_Email_Customer_On_Hold_Order'];
			$hold->object  = $order;
			ob_start();
			islabeya_email_plain_entrega( $order, false, true );
			$plain_out = ob_get_clean();
			return array(
				'correo (HTML)'     => $plain( islabeya_email_render_products_list( $order ) ),
				'pedido procesando' => $plain( $mail->get_content_html() ),
				'correo admin'      => $plain( $admin->get_content_html() ),
				'texto plano'       => $plain( implode( ' ', islabeya_entrega_pedido_texto( $order ) ) ),
				'correo plano'      => $plain( $plain_out ),
				'Telegram'          => $plain( str_replace( '\\', '', $tg ) ),
				'seguimiento'       => $plain( $track ),
			);
		};
		$has      = static function ( $name, $needles, $order ) use ( $surfaces, $chk ) {
			foreach ( $surfaces( $order ) as $surface => $text ) {
				$totals = in_array( $surface, array( 'pedido procesando', 'correo admin', 'Telegram', 'texto plano', 'correo plano' ), true ); // Cargos y casilla: resumen del pedido, no la lista de productos ni el seguimiento (sin importes).
				foreach ( $needles as $needle ) {
					if ( ! $totals && ( 0 === strpos( $needle, 'Domicilio –' ) || 0 === strpos( $needle, 'Recogida aceptada' ) ) ) {
						continue;
					}
					$chk( $name . ' / ' . $surface . ' dice «' . $needle . '»', false !== stripos( $text, $needle ) );
				}
			}
		};
		$sin      = static function ( $name, $needles, $order ) use ( $surfaces, $chk ) {
			foreach ( $surfaces( $order ) as $surface => $text ) {
				foreach ( $needles as $needle ) {
					$chk( $name . ' / ' . $surface . ' NO dice «' . $needle . '»', false === stripos( $text, $needle ) );
				}
			}
		};

		$ack = time();
		// A) Recogida sola.
		$post( 'Villa Clara' );
		$o = $mk_order( array( array( $solo ) ), array(), $ack );
		$has( 'recogida', array( 'Lo recoges tú', 'Recoge en: Tienda A', 'Calle 1 n.º 2', 'Santa Clara', '+5355550000', 'Presentar identificación y comprobante de compra', 'Recogida aceptada' ), $o );
		$sin( 'recogida', array( 'gratis', 'Te lo llevamos a casa', 'Plazo:' ), $o );

		// B) Domicilio con costo y plazo.
		$k = $cart( array( $dom_a ) );
		$post( 'Villa Clara', 'Caibarién', array( $k[0] => 'domicilio' ), true );
		$o = $mk_order( array( array( $dom_a ) ), array( 'Domicilio – Tienda A' => 3.5 ), 0 );
		$has( 'domicilio', array( 'Te lo llevamos a casa', $price( 3.5 ), '2 a 4 días', 'Caibarién, Villa Clara', 'Domicilio – Tienda A', 'Presentar identificación y comprobante de compra' ), $o );
		$sin( 'domicilio', array( 'Lo recoges tú', 'Recogida aceptada' ), $o );
		$v = islabeya_entrega_pedido_vista( $o );
		$chk( 'domicilio: un cargo en la vista del pedido', 1 === count( $v['fees'] ) && 3.5 === $v['fees'][0]['total'] );

		// C) Cabecera (moto).
		$k = $cart( array( $moto ) );
		$post( 'Villa Clara' );
		$o = $mk_order( array( array( $moto ) ) );
		$has( 'cabecera', array( 'Entrega en la cabecera de Villa Clara', 'Moto de prueba', 'Hasta las cabeceras de provincia', 'Se entrega en Santa Clara' ), $o );
		$sin( 'cabecera', array( 'Lo recoges tú', 'Te lo llevamos a casa' ), $o );

		// D) Mixto con dos tiendas: cada línea con su forma, el mismo texto en todas partes.
		$k = $cart( array( $dom_a, $dom_b, $solo, $moto ) );
		$post(
			'Villa Clara',
			'Santa Clara',
			array(
				$k[0] => 'domicilio',
				$k[1] => 'domicilio',
			),
			true
		);
		$o = $mk_order(
			array( array( $dom_a ), array( $dom_b ), array( $solo ), array( $moto ) ),
			array(
				'Domicilio – Tienda A' => 3.5,
				'Domicilio – Tienda B' => 2.0,
			),
			$ack
		);
		$has( 'mixto', array( 'Te lo llevamos a casa', 'Lo recoges tú', 'Entrega en la cabecera de Villa Clara', $price( 3.5 ), $price( 2 ), '2 a 4 días', '3 a 6 días', 'Domicilio – Tienda B', 'Recogida aceptada' ), $o );
		$p = islabeya_entrega_pedido_vista( $o );
		$chk( 'mixto: formas por línea domicilio, domicilio, recogida, cabecera', array( 'domicilio', 'domicilio', 'recogida', 'cabecera' ) === array_values( wp_list_pluck( $p['lines'], 'forma' ) ) && 2 === count( $p['fees'] ) );
		$chk( 'mixto: resumen del listado = Mixto', 0 === strpos( islabeya_entrega_resumen( $p )['label'], 'Mixto: ' ) );
		$html = islabeya_email_render_products_list( $o );
		$chk( 'correo: estilos en línea, sin hojas ni imágenes externas para los bloques', false !== strpos( $html, 'background:#e3f5e8' ) && false !== strpos( $html, 'background:#fff1e6' ) && false !== strpos( $html, 'background:#e8f1fb' ) && 0 === preg_match( '/<(link|style)\b/i', $html ) );
		$web = islabeya_entrega_linea_html( $p['lines'][ array_key_first( $p['lines'] ) ], 'svg' );
		$chk( 'web: icono svg y mismo título', false !== strpos( $web, '<svg' ) && false !== strpos( $web, 'Te lo llevamos a casa' ) );
		foreach ( array(
			'domicilio' => array( '#0a6b47', '#e3f5e8' ),
			'recogida'  => array( '#8f3b00', '#fff1e6' ),
			'cabecera'  => array( '#0b4f9c', '#e8f1fb' ),
		) as $f => $c ) {
			$ratio = static function ( $a, $b ) {
				$l = static function ( $h ) {
					$rgb = array_map( static fn( $x ) => hexdec( $x ) / 255, str_split( ltrim( $h, '#' ), 2 ) );
					$rgb = array_map( static fn( $x ) => $x <= 0.03928 ? $x / 12.92 : pow( ( $x + 0.055 ) / 1.055, 2.4 ), $rgb );
					return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
				};
				$x = $l( $a );
				$y = $l( $b );
				return ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 );
			};
			$chk( 'contraste AA del bloque ' . $f, $ratio( $c[0], $c[1] ) >= 4.5 );
		}

		// E) Pedidos antiguos sin snapshot: por _shipping_type, sin costo ni plazo inventados, sin errores.
		$k = $cart( array( $solo, $libre ) );
		$post( 'Villa Clara' );
		$o = $mk_order(
			array( array( $solo ), array( $libre ) ),
			array(),
			0,
			array(
				array(
					'_shipping_type'  => 'recogida',
					'Tipo de entrega' => 'Recogida en el Local',
				),
				array(
					'_shipping_type'  => 'gratuito',
					'Tipo de entrega' => 'Envío Gratuito',
				),
			)
		);
		$has( 'antiguo', array( 'Lo recoges tú', 'Recoge en: Tienda A', 'Envío Gratuito' ), $o );
		$sin( 'antiguo', array( 'Plazo:', 'Entrega estimada', 'Recogida aceptada', 'Domicilio –' ), $o );
		$p = islabeya_entrega_pedido_vista( $o );
		$chk( 'antiguo: formas por _shipping_type', array( 'recogida', 'domicilio' ) === array_values( wp_list_pluck( $p['lines'], 'forma' ) ) && ! array_filter( wp_list_pluck( $p['lines'], 'costo' ), static fn( $c ) => null !== $c ) && ! array_filter( wp_list_pluck( $p['lines'], 'dias' ) ) );
		$d = islabeya_track_line_delivery( array_values( $o->get_items() )[0] );
		$chk( 'antiguo: seguimiento sigue dando recogida', $d['pickup'] && 'Lo recoges tú' === $d['text'] );

		// Listado y panel del vendedor.
		$chk( 'listado: pedido antiguo mixto', 0 === strpos( islabeya_ord_delivery_summary( $o )['label'], 'Mixto' ) );
		$solo_rec = $mk_order( array( array( $solo ) ) );
		$chk( 'listado: solo recogida = Recogida en local', 'Recogida en local' === islabeya_ord_delivery_summary( $solo_rec )['label'] );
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
	WP_CLI::success( $n . ' comprobaciones de la entrega en pedidos correctas.' );
} )();
