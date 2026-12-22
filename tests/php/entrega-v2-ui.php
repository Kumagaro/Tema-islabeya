<?php
/**
 * Autocomprobación de la interfaz de domicilio del vendedor (inc/dokan-entrega.php, paquete E2): traducción del
 * formulario al esquema, validación con errores por campo, guardado enganchado a Dokan (propiedad del producto, tipo de
 * envío), tarifas de la tienda, y avisos del HTML. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/entrega-v2-ui.php
 * Crea vendedores y productos temporales y los borra al acabar.
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.Security.NonceVerification, WordPress.DB.DirectDatabaseQuery, WordPress.WP.AlternativeFunctions -- script de prueba, no forma parte del tema en producción.

( static function () {
	$fail  = array();
	$n     = 0;
	$chk   = static function ( $name, $ok ) use ( &$fail, &$n ) {
		++$n;
		if ( ! $ok ) {
			$fail[] = $name;
		}
	};
	$users = array();
	$pids  = array();
	$old   = get_current_user_id();
	$post  = $_POST;
	$hab_cab = 0;
	$hab_id  = 0;

	try {
		// La Habana = La Habana Vieja (dueño); aquí se quita para probar la provincia sin cabecera, y se restaura al acabar.
		$hab_term = get_term_by( 'name', 'La Habana', 'provincia' );
		$hab_id   = $hab_term ? (int) $hab_term->term_id : 0;
		$hab_cab  = $hab_id ? islabeya_provincia_cabecera( $hab_id ) : 0;
		if ( $hab_id ) {
			islabeya_provincia_set_cabecera( $hab_id, 0 );
		}
		$geo = islabeya_ent_geo();
		$by  = array();
		foreach ( $geo as $p ) {
			$by[ $p['nombre'] ] = $p;
		}
		$vc  = $by['Villa Clara'];
		$hab = $by['La Habana'];
		$hol = $by['Holguín'];
		$chk( 'ganchos de Dokan enganchados', has_action( 'dokan_product_updated', 'islabeya_ent_save_product' ) && has_action( 'dokan_new_product_added', 'islabeya_ent_save_product' ) && has_filter( 'dokan_can_edit_product', 'islabeya_ent_validate_product' ) && has_action( 'dokan_store_profile_saved', 'islabeya_ent_save_store' ) && has_filter( 'dokan_store_form_validation_error', 'islabeya_ent_validate_store' ) );
		$chk( 'geo: 15 provincias', 15 === count( $geo ) );
		$chk( 'geo: Villa Clara con cabecera', $vc['cabecera'] > 0 );
		$chk( 'geo: La Habana sin cabecera', 0 === $hab['cabecera'] );
		$vc_muni = array_values( array_filter( $vc['municipios'], static fn( $m ) => $m['id'] !== $vc['cabecera'] ) );
		$vc_m1   = $vc_muni[0]['id'];
		$vc_m2   = $vc_muni[1]['id'];
		$hab_m1  = $hab['municipios'][0]['id'];

		// --- Formulario de producto -> esquema ---
		$r = islabeya_ent_product_raw( array() );
		$chk( 'sin interruptor: vacío y sin errores', array() === $r['raw'] && ! $r['errors'] );
		$r = islabeya_ent_product_raw( array( 'activo' => '1' ) );
		$chk( 'activo sin provincias: error zonas', isset( $r['errors']['zonas'] ) );

		$form = array(
			'activo' => '1',
			'costo'  => '5,50',
			'min'    => '5',
			'max'    => '7',
			'zonas'  => array(
				$vc['id']  => array(
					'activa' => '1',
					'modo'   => 'cabecera',
					'costo'  => '3',
					'min'    => '2',
					'max'    => '4',
				),
				$hol['id'] => array(
					'activa' => '1',
					'modo'   => 'cabecera',
				),
			),
		);
		$r    = islabeya_ent_product_raw( $form );
		$chk( 'provincia solo cabecera: sin errores', ! $r['errors'] );
		$chk( 'provincia solo cabecera: sin municipios', array() === $r['raw']['zonas'][0]['municipios'] );
		$chk(
			'mapa fila => provincia',
			array(
				0 => $vc['id'],
				1 => $hol['id'],
			) === $r['map']
		);

		$form['zonas'][ $hab['id'] ] = array(
			'activa' => '1',
			'modo'   => 'cabecera',
		);
		$r                           = islabeya_ent_product_raw( $form );
		$chk( 'sin cabecera y sin municipios: error de municipios', isset( $r['errors']['zonas.2.municipios'] ) );
		$form['zonas'][ $hab['id'] ]['modo'] = 'municipios';
		$r                                   = islabeya_ent_product_raw( $form );
		$chk( 'municipios sin marcar: error', isset( $r['errors']['zonas.2.municipios'] ) );
		$form['zonas'][ $hab['id'] ]['municipios'] = array( $hab_m1 => '1' );
		$form['zonas'][ $vc['id'] ]['modo']        = 'municipios';
		$form['zonas'][ $vc['id'] ]['municipios']  = array(
			$vc_m1 => '1',
			$vc_m2 => '1',
		);
		$form['zonas'][ $vc['id'] ]['tarifas']     = array(
			$vc_m1 => array(
				'costo' => '0',
				'min'   => '1',
				'max'   => '2',
			),
			// Un municipio sin marcar: su tarifa se descarta.
			999999 => array( 'costo' => '9' ),
		);
		$r = islabeya_ent_product_raw( $form );
		$chk( 'formulario completo sin errores', ! $r['errors'] );
		$chk( 'tarifa de municipio sin marcar descartada', array_keys( islabeya_domicilio_normalize( $r['raw'] )['data']['zonas'][0]['tarifas'] ) === array( $vc_m1 ) );

		$bad                                = $form;
		$bad['zonas'][ $vc['id'] ]['costo'] = 'abc';
		$bad['zonas'][ $vc['id'] ]['min']   = '9';
		$bad['zonas'][ $vc['id'] ]['max']   = '';
		$bad['min']                         = '10';
		$bad['max']                         = '2';
		$r                                  = islabeya_ent_product_raw( $bad );
		$chk( 'costo inválido: error por campo', isset( $r['errors']['zonas.0.costo'] ) );
		$chk( 'plazo incompleto: error por campo', isset( $r['errors']['zonas.0.dias_max'] ) );
		$chk( 'plazo general al revés: error', isset( $r['errors']['dias_max'] ) );
		$bad = $form;
		$bad['zonas'][ $vc['id'] ]['tarifas'][ $vc_m1 ]['costo'] = '-1';
		$r = islabeya_ent_product_raw( $bad );
		$chk( 'costo negativo de municipio: error por campo', isset( $r['errors'][ 'zonas.0.tarifas.' . $vc_m1 . '.costo' ] ) );
		$r = islabeya_ent_product_raw(
			array(
				'activo' => '1',
				'zonas'  => array(
					'x' => array(
						'activa' => '1',
						'costo'  => array( 'a' ),
					),
				),
			)
		);
		$chk( 'datos que no son texto no rompen', ! empty( $r['errors'] ) );

		// --- Guardado enganchado a Dokan ---
		$mk  = static function ( $suffix, $address ) use ( &$users ) {
			$id      = wp_insert_user(
				array(
					'user_login' => 'e2ui' . $suffix . wp_rand( 1000, 9999 ),
					'user_pass'  => wp_generate_password( 20 ),
					'user_email' => 'e2ui' . $suffix . wp_rand( 1000, 9999 ) . '@example.test',
					'role'       => 'seller',
				)
			);
			$users[] = $id;
			update_user_meta( $id, 'dokan_enable_selling', 'yes' );
			update_user_meta( $id, 'dokan_store_name', 'Tienda ' . $suffix );
			update_user_meta(
				$id,
				'dokan_profile_settings',
				array(
					'store_name' => 'Tienda ' . $suffix,
					'address'    => $address,
				)
			);
			return $id;
		};
		$a   = $mk(
			'a',
			array(
				'street_1' => 'Calle 5',
				'city'     => 'Santa Clara',
				'country'  => 'CU',
				'state'    => 'Villa Clara',
			)
		);
		$b   = $mk(
			'b',
			array(
				'street_1' => 'Calle 6',
				'city'     => '',
				'country'  => 'CU',
				'state'    => '',
			)
		);
		$mkp = static function ( $author ) use ( &$pids ) {
			$id     = wp_insert_post(
				array(
					'post_type'   => 'product',
					'post_status' => 'publish',
					'post_title'  => 'Prueba E2 ' . wp_rand( 1000, 9999 ),
					'post_author' => $author,
				)
			);
			$pids[] = $id;
			update_post_meta( $id, '_shipping_type', 'recogida' );
			return $id;
		};
		$pa  = $mkp( $a );
		$pb  = $mkp( $b );

		$_POST = array(
			'shipping_type' => 'recogida',
			'islabeya_dom'  => wp_slash( $form ),
		);
		wp_set_current_user( $b ); // Otro vendedor: no es el dueño del producto.
		islabeya_ent_save_product( $pa );
		$chk( 'otro vendedor no guarda en un producto ajeno', '' === (string) get_post_meta( $pa, ISLABEYA_DOM_META, true ) );
		wp_set_current_user( $a );
		$chk( 'validación sin errores no añade nada', array() === apply_filters( 'dokan_can_edit_product', array() ) );
		islabeya_ent_save_product( $pa );
		$dom = islabeya_domicilio_get( $pa );
		$chk( 'guardado: dos provincias y plazo general', 3 === count( $dom['zonas'] ) && 5 === $dom['dias_min'] && 5.5 === $dom['costo'] );
		$chk( 'guardado: municipios de Villa Clara', array( $vc_m1, $vc_m2 ) === $dom['zonas'][0]['municipios'] );
		$res = islabeya_domicilio_resolver( $pa, $vc['id'], $vc_m1 );
		$chk( 'resolver: tarifa del municipio manda (gratis 1 a 2 días)', 0.0 === $res['costo'] && 1 === $res['dias']['min'] && 'producto-municipio' === $res['origen'] );
		$res = islabeya_domicilio_resolver( $pa, $vc['id'], $vc_m2 );
		$chk( 'resolver: otro municipio usa la provincia (3 EUR)', 3.0 === $res['costo'] && 'producto-provincia' === $res['origen'] );
		$res = islabeya_domicilio_resolver( $pa, $hol['id'] );
		$chk( 'resolver: Holguín usa el general del producto', 5.5 === $res['costo'] && 'producto' === $res['origen'] );

		// El formulario se repinta con lo guardado.
		$_POST = array();
		islabeya_ent_state( array() );
		$back = islabeya_ent_product_form( $pa );
		$chk( 'formulario desde lo guardado: activo y provincias', ! empty( $back['activo'] ) && 'municipios' === $back['zonas'][ $vc['id'] ]['modo'] && 'cabecera' === $back['zonas'][ $hol['id'] ]['modo'] );
		$chk( 'formulario desde lo guardado: costo con coma', '5,5' === $back['costo'] && '3' === $back['zonas'][ $vc['id'] ]['costo'] );

		// Con error el servidor no guarda y devuelve mensajes con la provincia.
		$_POST = array(
			'shipping_type' => 'recogida',
			'islabeya_dom'  => wp_slash( $bad ),
		);
		$errs  = apply_filters( 'dokan_can_edit_product', array() );
		$chk( 'validación: mensajes con la provincia', ! empty( $errs ) && false !== strpos( implode( ' ', $errs ), 'Villa Clara' ) );
		islabeya_ent_save_product( $pa );
		$chk( 'con errores no se guarda (se conserva lo anterior)', 5.5 === islabeya_domicilio_get( $pa )['costo'] );
		$chk( 'errores repintables por campo', isset( islabeya_ent_product_errors()[ 'ent-m' . $vc_m1 . '-costo' ] ) );
		islabeya_ent_state( array() );

		$_POST = array(
			'shipping_type' => 'gratuito',
			'islabeya_dom'  => wp_slash( array() ),
		);
		islabeya_ent_save_product( $pa );
		$chk( 'otro tipo de envío: no toca el domicilio', 3 === count( islabeya_domicilio_get( $pa )['zonas'] ) );
		$_POST = array(
			'shipping_type' => 'recogida',
			'islabeya_dom'  => array(),
		);
		islabeya_ent_save_product( $pa );
		$chk( 'interruptor apagado: borra el domicilio', '' === (string) get_post_meta( $pa, ISLABEYA_DOM_META, true ) );
		$_POST = array(
			'shipping_type' => 'recogida',
			'islabeya_dom'  => 'cadena',
		);
		islabeya_ent_save_product( $pa );
		$chk( 'valor que no es arreglo: sin domicilio ni error fatal', '' === (string) get_post_meta( $pa, ISLABEYA_DOM_META, true ) );

		// --- Tarifas de la tienda ---
		$rows = array(
			'general' => array(
				'costo' => '4,5',
				'min'   => '3',
				'max'   => '5',
			),
			'filas'   => array(
				0 => array(
					'provincia' => (string) $hol['id'],
					'municipio' => '',
					'costo'     => '3',
					'min'       => '',
					'max'       => '',
				),
				1 => array(
					'provincia' => (string) $vc['id'],
					'municipio' => (string) $vc_m1,
					'costo'     => '1,25',
					'min'       => '1',
					'max'       => '2',
				),
				2 => array(
					'provincia' => '',
					'municipio' => '',
					'costo'     => '',
					'min'       => '',
					'max'       => '',
				),
			),
		);
		$r    = islabeya_ent_store_raw( $rows );
		$chk( 'tienda: fila en blanco ignorada y sin errores', ! $r['errors'] && 2 === count( $r['rows'] ) );
		$bad             = $rows;
		$bad['filas'][3] = $bad['filas'][0];
		$r               = islabeya_ent_store_raw( $bad );
		$chk( 'tienda: lugar repetido', isset( $r['errors']['fila.3.provincia'] ) );
		$bad             = $rows;
		$bad['filas'][3] = array(
			'provincia' => (string) $hab['id'],
			'costo'     => '',
			'min'       => '',
			'max'       => '',
		);
		$r               = islabeya_ent_store_raw( $bad );
		$chk( 'tienda: fila sin valores', isset( $r['errors']['fila.3.costo'] ) );
		$bad             = $rows;
		$bad['filas'][3] = array(
			'provincia' => '',
			'costo'     => '2',
		);
		$r               = islabeya_ent_store_raw( $bad );
		$chk( 'tienda: sin provincia', isset( $r['errors']['fila.3.provincia'] ) );
		$bad             = $rows;
		$bad['filas'][3] = array(
			'provincia' => (string) $hab['id'],
			'municipio' => (string) $vc_m1,
			'costo'     => '2',
		);
		$r               = islabeya_ent_store_raw( $bad );
		$chk( 'tienda: municipio de otra provincia', isset( $r['errors']['fila.3.municipio'] ) );
		$bad                      = $rows;
		$bad['filas'][0]['costo'] = 'x';
		$bad['filas'][1]['min']   = '9';
		$r                        = islabeya_ent_store_raw( $bad );
		$chk( 'tienda: errores del esquema llevados a la fila', isset( $r['errors']['fila.0.costo'], $r['errors']['fila.1.max'] ) );

		$_POST = array( 'islabeya_dtm' => wp_slash( $bad ) );
		$res   = apply_filters( 'dokan_store_form_validation_error', true );
		$chk( 'tienda: validación devuelve WP_Error con la fila', is_wp_error( $res ) && false !== strpos( implode( ' ', $res->get_error_messages() ), 'tarifa 1' ) );
		$_POST = array( 'islabeya_dtm' => wp_slash( $rows ) );
		$res   = apply_filters( 'dokan_store_form_validation_error', true );
		$chk( 'tienda: validación correcta no añade errores de domicilio', ! is_wp_error( $res ) || false === strpos( implode( ' ', $res->get_error_messages() ), 'Domicilio' ) );
		wp_set_current_user( $b );
		islabeya_ent_save_store( $a );
		$chk( 'tienda: otro usuario no guarda en la tienda ajena', ! islabeya_domicilio_tienda_get( $a )['provincias'] );
		wp_set_current_user( $a );
		islabeya_ent_save_store( $a );
		$t = islabeya_domicilio_tienda_get( $a );
		$chk( 'tienda: guardado general, provincia y municipio', 4.5 === $t['general']['costo'] && 3.0 === $t['provincias'][ $hol['id'] ]['costo'] && 1.25 === $t['municipios'][ $vc_m1 ]['costo'] );
		$_POST = array();
		islabeya_ent_save_store( $a );
		$chk( 'tienda: sin campos (asistente de Dokan) no cambia nada', 4.5 === islabeya_domicilio_tienda_get( $a )['general']['costo'] );
		$_POST = array( 'islabeya_dtm' => array() );
		islabeya_ent_save_store( $a );
		$chk( 'tienda: vaciar el formulario borra las tarifas', '' === (string) get_user_meta( $a, ISLABEYA_DOM_TIENDA_META, true ) );

		// --- HTML: avisos ---
		$_POST = array();
		islabeya_ent_state( array() );
		ob_start();
		islabeya_ent_product_block( $pa, 'recogida' );
		$html_a = ob_get_clean();
		$chk( 'aviso: solo recogida con provincia y municipio de la tienda', false !== strpos( $html_a, 'Sin domicilio, este producto solo se podrá recoger en tu tienda (Villa Clara, Santa Clara).' ) );
		$chk( 'aviso: provincia = solo cabecera', false !== strpos( $html_a, 'Si marcas una provincia, entregas a domicilio solo en su cabecera. Marca también los municipios donde entregas.' ) );
		$chk( 'aviso: nombre de la cabecera', false !== strpos( $html_a, 'Entregas a domicilio en la cabecera: <strong>Santa Clara</strong>.' ) );
		$chk( 'aviso: provincia sin cabecera', false !== strpos( $html_a, 'no tiene cabecera definida' ) );
		$chk( 'sin aviso de dirección con la tienda completa', false === strpos( $html_a, 'Falta la dirección de tu tienda' ) );
		$chk( 'sin interruptor marcado: panel oculto', 1 === preg_match( '/id="islabeya-ent-panel"[^>]* hidden/', $html_a ) );
		ob_start();
		islabeya_ent_product_block( $pb, 'recogida' );
		$html_b = ob_get_clean();
		$chk( 'aviso: tienda sin dirección completa', false !== strpos( $html_b, 'Falta la dirección de tu tienda' ) );
		ob_start();
		islabeya_ent_product_block( $pb, 'gratuito' );
		$chk( 'con otro tipo el bloque sale oculto', 1 === preg_match( '/id="islabeya-ent"[^>]* hidden/', ob_get_clean() ) );
		ob_start();
		islabeya_ent_store_card( $a );
		$html_s = ob_get_clean();
		$chk( 'tarjeta de la tienda', false !== strpos( $html_s, 'Domicilio: tarifas y plazos de mi tienda' ) && false !== strpos( $html_s, 'islabeya-ent-row-tpl' ) );
	} finally {
		if ( $hab_id ) {
			islabeya_provincia_set_cabecera( $hab_id, $hab_cab );
		}
		$_POST = $post;
		wp_set_current_user( $old );
		foreach ( $pids as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $users as $id ) {
			wp_delete_user( $id );
		}
	}
	WP_CLI::line( $fail ? 'FALLAN: ' . implode( ' | ', $fail ) : "OK $n comprobaciones" );
} )();
