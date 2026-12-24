<?php
/**
 * Autocomprobación del índice de disponibilidad `entrega_en` y del filtro `?entrega=` (inc/disponibilidad.php,
 * inc/catalog-filters.php). Se ejecuta con: wp --path=<sitio> eval-file tests/php/disponibilidad.php
 * Crea vendedores, productos, categoría y marca temporales, toca una cabecera y una regla y lo restaura todo al acabar.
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
		return $list ? $list[0] : null;
	};
	$ctx  = array(
		's'        => '',
		'taxonomy' => '',
		'term'     => 0,
		'author'   => 0,
	);
	// IDs que devuelve el listado con esos filtros (la misma consulta que el panel y que la tienda).
	$ids   = static function ( $f ) use ( $ctx ) {
		return islabeya_listing_ids( $ctx, $f );
	};
	$slugs = static function ( $id ) {
		$s = wp_get_object_terms( $id, 'entrega_en', array( 'fields' => 'slugs' ) );
		sort( $s );
		return $s;
	};

	$same = static function ( $a, $b ) {
		sort( $a );
		sort( $b );
		return $a === $b;
	};
	// Recalcula todo el índice a mano (con Action Scheduler los ganchos solo encolan lotes).
	$all_lotes = static function () {
		$last = islabeya_disp_batch( 0, 0 );
		while ( $last ) {
			$last = islabeya_disp_batch( $last, 0 );
		}
	};

	$vendors  = array();
	$pids     = array();
	$cat_id   = 0;
	$brand_id = 0;
	$restore  = array();
	$rules    = null;

	try {
		islabeya_cabeceras_seed();
		$vc  = $term( 'Villa Clara' );
		$cam = $term( 'Camagüey' );
		$hol = $term( 'Holguín' );
		$hab = $term( 'La Habana' );
		$pin = $term( 'Pinar del Río' );
		if ( ! $vc || ! $cam || ! $hol || ! $hab || ! $pin ) {
			WP_CLI::error( 'Faltan provincias de prueba (docs/herramientas/datos-ref/provincias.php).' );
		}
		$cam_m              = $term( 'Camagüey', $cam->term_id );
		$hol_m              = $term( 'Holguín', $hol->term_id );
		$sc                 = $term( 'Santa Clara', $vc->term_id );
		$restore['cab_hab'] = islabeya_provincia_cabecera( $hab->term_id );
		$restore['cab_hol'] = islabeya_provincia_cabecera( $hol->term_id );
		islabeya_provincia_set_cabecera( $hab->term_id, 0 ); // La Habana sin cabecera, como hoy.
		islabeya_provincia_set_cabecera( $hol->term_id, 0 );
		$chk( 'la taxonomía privada existe y no es pública', taxonomy_exists( 'entrega_en' ) && ! get_taxonomy( 'entrega_en' )->public );

		$vendor = static function ( $state, $city = '' ) use ( &$vendors ) {
			$id = wp_insert_user(
				array(
					'user_login' => 'disp_' . wp_generate_password( 6, false ),
					'user_pass'  => wp_generate_password( 20 ),
					'user_email' => 'disp_' . wp_generate_password( 6, false ) . '@example.test',
					'role'       => 'customer',
				)
			);
			update_user_meta(
				$id,
				'dokan_profile_settings',
				array(
					'store_name' => 'Tienda disponibilidad',
					'address'    => $state ? array(
						'street_1' => 'Calle 1',
						'city'     => $city,
						'state'    => $state,
					) : array(),
				)
			);
			$vendors[] = $id;
			return $id;
		};
		$v_vc   = $vendor( 'Villa Clara', 'Santa Clara' );
		$v_none = $vendor( '' );
		$new    = static function ( $vendor_id, $type, $extra = array() ) use ( &$pids ) {
			$p = new WC_Product_Simple();
			$p->set_name( 'Prueba disponibilidad' );
			$p->set_status( 'publish' );
			$p->set_regular_price( '10' );
			$id = $p->save();
			wp_update_post(
				array(
					'ID'          => $id,
					'post_author' => $vendor_id,
				)
			);
			update_post_meta( $id, '_shipping_type', $type );
			if ( $extra ) {
				$r = islabeya_domicilio_set( $id, $extra );
				if ( is_wp_error( $r ) ) {
					WP_CLI::error( 'Datos de prueba: ' . $r->get_error_message() );
				}
			}
			islabeya_disp_reindex( $id ); // Los metadatos se escriben tras el guardado: se recalcula como lo hace Dokan.
			$pids[] = $id;
			return $id;
		};

		// 1. Gratuito -> todas; aparece en cualquier provincia.
		$p1 = $new( $v_vc, 'gratuito' );
		$chk( '1 gratuito -> todas', array( 'todas' ) === $slugs( $p1 ) );
		$chk( '1 gratuito aparece en Villa Clara y La Habana', in_array( $p1, $ids( array( 'entrega' => $vc->slug ) ), true ) && in_array( $p1, $ids( array( 'entrega' => $hab->slug ) ), true ) );

		// 2. Recogida sin zonas -> solo la provincia de la tienda.
		$p2 = $new( $v_vc, 'recogida' );
		$chk( '2 recogida -> provincia de la tienda', array( $vc->slug ) === $slugs( $p2 ) );
		$chk( '2 no aparece en La Habana, sí en Villa Clara', ! in_array( $p2, $ids( array( 'entrega' => $hab->slug ) ), true ) && in_array( $p2, $ids( array( 'entrega' => $vc->slug ) ), true ) );

		// 3. Recogida con domicilio en provincia con cabecera (Camagüey).
		$p3 = $new(
			$v_vc,
			'recogida',
			array(
				'zonas' => array(
					array(
						'provincia'  => $cam->term_id,
						'municipios' => array(),
					),
				),
			)
		);
		$chk( '3 domicilio por producto en provincia con cabecera suma la provincia', $same( $slugs( $p3 ), array( $cam->slug, $vc->slug ) ) );

		// 4. Domicilio en provincia SIN cabecera (La Habana hoy): la zona no cuenta.
		$p4 = $new(
			$v_vc,
			'recogida',
			array(
				'zonas' => array(
					array(
						'provincia'  => $hab->term_id,
						'municipios' => array(),
					),
				),
			)
		);
		$chk( '4 domicilio en provincia sin cabecera no cuenta (La Habana, pendiente del dueño)', array( $vc->slug ) === $slugs( $p4 ) );

		// 5. Motos (regla de transportista, sin provincias asignadas) -> todas.
		$cat    = wp_insert_term( 'Prueba disp ' . wp_generate_password( 6, false ), 'product_cat' );
		$cat_id = $cat['term_id'];
		$rules  = static function () use ( $cat_id, $pin ) {
			return array(
				array(
					'active'   => true,
					'category' => $cat_id,
					'carrier'  => 'Transportista de prueba',
					'coverage' => 'Cobertura de prueba',
					'min'      => null,
					'max'      => null,
					'excluded' => array( $pin->term_id ),
				),
			);
		};
		add_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $rules );
		$p5 = $new( $v_vc, 'gratuito' );
		wp_set_object_terms( $p5, array( $cat_id ), 'product_cat' );
		islabeya_disp_reindex( $p5 );
		$chk( '5 motos (regla de transportista) -> todas', 'R2' === islabeya_delivery_info( $p5 )['rule'] && array( 'todas' ) === $slugs( $p5 ) );
		remove_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $rules );

		// 6. Envío gratis a provincias: la asignada y la de la tienda.
		$p6 = $new( $v_vc, '' );
		wp_set_object_terms( $p6, array( $pin->term_id ), 'provincia' ); // El gancho set_object_terms reindexa solo.
		$chk( '6 envío gratis a provincia -> asignada y la de la tienda, no todas', $same( $slugs( $p6 ), array( $pin->slug, $vc->slug ) ) );
		$chk( '6 no aparece en La Habana', ! in_array( $p6, $ids( array( 'entrega' => $hab->slug ) ), true ) );

		// 7. Tienda sin dirección reconocida -> todas (no restringe).
		$p7 = $new( $v_none, 'recogida' );
		$chk( '7 tienda sin provincia reconocida -> todas', array( 'todas' ) === $slugs( $p7 ) );

		// 8. Cambiar la dirección de la tienda reindexa sus productos.
		update_user_meta(
			$v_vc,
			'dokan_profile_settings',
			array(
				'store_name' => 'Tienda disponibilidad',
				'address'    => array(
					'street_1' => 'Calle 1',
					'city'     => 'Camagüey',
					'state'    => 'Camagüey',
				),
			)
		);
		do_action( 'dokan_store_profile_saved', $v_vc, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- gancho de Dokan.
		$all_lotes(); // Con Action Scheduler el gancho solo encola: se ejecuta el lote a mano.
		$chk( '8 cambiar la dirección de la tienda cambia la provincia de recogida', array( $cam->slug ) === $slugs( $p2 ) );

		// 9. Marcar la cabecera reindexa los productos con domicilio.
		$p9 = $new(
			$v_vc,
			'recogida',
			array(
				'zonas' => array(
					array(
						'provincia'  => $hol->term_id,
						'municipios' => array(),
					),
				),
			)
		);
		$chk( '9 sin cabecera: Holguín no cuenta', array( $cam->slug ) === $slugs( $p9 ) );
		islabeya_provincia_set_cabecera( $hol->term_id, $hol_m->term_id );
		$all_lotes();
		$chk( '9 marcar cabecera: Holguín cuenta', in_array( $hol->slug, $slugs( $p9 ), true ) );

		// 10. Borrador y papelera no aparecen.
		wp_update_post(
			array(
				'ID'          => $p1,
				'post_status' => 'draft',
			)
		);
		$chk( '10 borrador no aparece', ! in_array( $p1, $ids( array( 'entrega' => $vc->slug ) ), true ) );
		wp_update_post(
			array(
				'ID'          => $p1,
				'post_status' => 'publish',
			)
		);
		$chk( '10 publicado vuelve a aparecer', in_array( $p1, $ids( array( 'entrega' => $vc->slug ) ), true ) );
		wp_trash_post( $p1 );
		$chk( '10 papelera no aparece', ! in_array( $p1, $ids( array( 'entrega' => $vc->slug ) ), true ) );
		wp_untrash_post( $p1 );
		wp_update_post(
			array(
				'ID'          => $p1,
				'post_status' => 'publish',
			)
		);

		// 11. Parámetro inválido, municipio o desconocido: se ignora.
		$get = static function ( $v ) {
			$_GET['entrega'] = $v;
			$f               = islabeya_listing_filters()['entrega'];
			unset( $_GET['entrega'] );
			return $f;
		};
		$chk( '11 slug inexistente se ignora', '' === $get( 'no-existe' ) );
		$chk( '11 un municipio se ignora', '' === $get( $sc->slug ) );
		$chk( '11 provincia válida pasa', $vc->slug === $get( $vc->slug ) && is_string( islabeya_listing_url( array( 'entrega' => $vc->slug ) ) ) && false !== strpos( islabeya_listing_url( array( 'entrega' => $vc->slug ) ), 'entrega=' . $vc->slug ) );

		// 12. Combinación con categoría, marca y precio; los números cuadran.
		$brand    = taxonomy_exists( 'product_brand' ) ? wp_insert_term( 'Marca disp ' . wp_generate_password( 6, false ), 'product_brand' ) : null;
		$brand_id = $brand && ! is_wp_error( $brand ) ? $brand['term_id'] : 0;
		$cat_slug = get_term( $cat_id, 'product_cat' )->slug;
		$p12a     = $new( $v_vc, 'gratuito' );
		$p12b     = $new( $v_vc, 'recogida' );
		foreach ( array( $p12a, $p12b ) as $pid ) {
			wp_set_object_terms( $pid, array( $cat_id ), 'product_cat' );
			if ( $brand_id ) {
				wp_set_object_terms( $pid, array( $brand_id ), 'product_brand' );
			}
		}
		$f = array(
			'entrega'   => $cam->slug, // La tienda ya está en Camagüey (caso 8).
			'categoria' => $cat_slug,
			'precio'    => '0-50',
		);
		if ( $brand_id ) {
			$f['marca'] = get_term( $brand_id, 'product_brand' )->slug;
		}
		$got = $ids( $f );
		sort( $got );
		$want = array( $p12a, $p12b );
		sort( $want );
		$chk( '12 entrega + categoría + marca + precio = intersección', $got === $want );
		$f['entrega'] = $hab->slug;
		$chk( '12 con otra provincia solo queda el de todas', array( $p12a ) === $ids( $f ) );
		$base   = $ids( array() );
		$counts = islabeya_entrega_counts( $base );
		$okc    = true;
		foreach ( islabeya_disp_provincias() as $slug => $name ) {
			$okc = $okc && count( $ids( array( 'entrega' => $slug ) ) ) === $counts[ $slug ];
		}
		$chk( '12 los números por provincia coinciden con el listado', $okc );

		// 13. Integridad: un producto sin término se detecta y la migración lo rellena.
		wp_delete_object_term_relationships( $p2, 'entrega_en' );
		$chk( '13 un producto sin índice se detecta', in_array( $p2, islabeya_disp_sin_indice(), true ) );
		$guard = 0;
		while ( ! islabeya_kits_index_step() && ++$guard < 1000 ) {
			continue;
		}
		$chk( '13 el paso de migración rellena el índice y termina', 0 === count( islabeya_disp_sin_indice() ) && array( $cam->slug ) === $slugs( $p2 ) );

		// 14. --dry-run no escribe.
		wp_delete_object_term_relationships( $p2, 'entrega_en' );
		if ( class_exists( 'Islabeya_Disponibilidad_CLI' ) ) {
			ob_start();
			( new Islabeya_Disponibilidad_CLI() )->reindex( array(), array( 'dry-run' => true ) );
			ob_end_clean();
			$chk( '14 dry-run no escribe', in_array( $p2, islabeya_disp_sin_indice(), true ) );
			ob_start();
			( new Islabeya_Disponibilidad_CLI() )->reindex( array(), array() );
			ob_end_clean();
			$chk( '14 reindex escribe y deja 0 sin índice', 0 === count( islabeya_disp_sin_indice() ) );
		} else {
			$chk( '14 el comando existe', false );
		}

		// 15. Producto de consulta: no aparece en ninguna provincia.
		$p15 = $new( $v_none, 'gratuito' );
		update_post_meta( $p15, '_islabeya_consulta', 'yes' );
		islabeya_disp_reindex( $p15 );
		$chk( '15 consulta -> consultar', array( 'consultar' ) === $slugs( $p15 ) );
		$chk( '15 consulta no sale al filtrar por provincia pero sí en el listado completo', ! in_array( $p15, $ids( array( 'entrega' => $vc->slug ) ), true ) && in_array( $p15, $ids( array() ), true ) );

		// 16. Filtros de tipo: Envío gratis, Recogida en tienda y A consultar (se suman con O; consulta ignora la provincia).
		$in = static fn( $id, $f ) => in_array( $id, $ids( $f ), true );
		$chk( '16 envío gratis: el gratuito sí; recogida y consulta no', $in( $p1, array( 'envio' => true ) ) && ! $in( $p2, array( 'envio' => true ) ) && ! $in( $p15, array( 'envio' => true ) ) );
		$chk( '16 recogida: la de tienda sí; gratuito y consulta no', $in( $p2, array( 'recogida' => true ) ) && ! $in( $p1, array( 'recogida' => true ) ) && ! $in( $p15, array( 'recogida' => true ) ) );
		$chk( '16 a consultar: solo las piezas de consulta', $in( $p15, array( 'consulta' => true ) ) && ! $in( $p1, array( 'consulta' => true ) ) && ! $in( $p2, array( 'consulta' => true ) ) );
		$chk( '16 envío gratis + a consultar = unión', $in( $p1, array( 'envio' => true, 'consulta' => true ) ) && $in( $p15, array( 'envio' => true, 'consulta' => true ) ) && ! $in( $p2, array( 'envio' => true, 'consulta' => true ) ) );
		$todas = array( 'envio' => true, 'recogida' => true, 'consulta' => true );
		$chk( '16 las tres casillas juntas = unión de las tres', $in( $p1, $todas ) && $in( $p2, $todas ) && $in( $p15, $todas ) );
		$t0 = microtime( true );
		$ids( $todas + array( 'entrega' => $vc->slug ) );
		$chk( '16 las tres casillas + provincia responden en menos de 5 s (regresión del timeout con meta_query !=/NOT EXISTS)', ( microtime( true ) - $t0 ) < 5 );
		$chk( '16 a consultar + provincia: la consulta no depende de la provincia', $in( $p15, array( 'consulta' => true, 'entrega' => $vc->slug ) ) && ! $in( $p15, array( 'entrega' => $vc->slug ) ) );
		$chk( '16 recogida + provincia: solo la recogida de esa provincia', $in( $p2, array( 'recogida' => true, 'entrega' => $cam->slug ) ) && ! $in( $p2, array( 'recogida' => true, 'entrega' => $vc->slug ) ) );
		$tipos = islabeya_tipo_counts( $ctx, array() );
		$chk( '16 los números de cada tipo coinciden con el listado', count( $ids( array( 'envio' => true ) ) ) === $tipos['envio'] && count( $ids( array( 'recogida' => true ) ) ) === $tipos['recogida'] && count( $ids( array( 'consulta' => true ) ) ) === $tipos['consulta'] );
		$_GET['consulta'] = '1';
		$_GET['recogida'] = '1';
		$_GET['envio']    = 'gratis';
		$fl               = islabeya_listing_filters();
		$url              = islabeya_listing_url( array() );
		unset( $_GET['consulta'], $_GET['recogida'], $_GET['envio'] );
		$chk( '16 parámetros: se leen y viajan en la URL; son parámetros de listado (noindex)', $fl['consulta'] && $fl['recogida'] && $fl['envio'] && false !== strpos( $url, 'consulta=1' ) && false !== strpos( $url, 'recogida=1' ) && false !== strpos( $url, 'envio=gratis' ) && in_array( 'recogida', ISLABEYA_LISTING_PARAMS, true ) && in_array( 'consulta', ISLABEYA_LISTING_PARAMS, true ) );

		// Equivalencia: el filtro devuelve lo mismo que islabeya_delivery_disponible() producto a producto.
		$all = $ids( array() );
		$bad = array();
		foreach ( islabeya_disp_provincias() as $slug => $name ) {
			$pt   = get_term_by( 'slug', $slug, 'provincia' );
			$want = array();
			foreach ( $all as $id ) {
				if ( 'yes' !== get_post_meta( $id, '_islabeya_consulta', true ) && islabeya_delivery_disponible( islabeya_delivery_info( $id ), $pt->term_id ) ) {
					$want[] = $id;
				}
			}
			$got = $ids( array( 'entrega' => $slug ) );
			sort( $want );
			sort( $got );
			if ( $want !== $got ) {
				$bad[] = $slug;
			}
		}
		$chk( 'equivalencia filtro = islabeya_delivery_disponible() en ' . count( $all ) . ' productos (fallan: ' . implode( ',', $bad ) . ')', ! $bad );
	} finally {
		if ( $rules ) {
			remove_filter( 'pre_option_' . ISLABEYA_OPT_RULES, $rules );
		}
		foreach ( $pids as $pid ) {
			wp_delete_post( $pid, true );
		}
		foreach ( $vendors as $vid ) {
			wp_delete_user( $vid );
		}
		if ( $cat_id ) {
			wp_delete_term( $cat_id, 'product_cat' );
		}
		if ( $brand_id ) {
			wp_delete_term( $brand_id, 'product_brand' );
		}
		if ( isset( $hab, $hol ) ) {
			islabeya_provincia_set_cabecera( $hab->term_id, (int) ( $restore['cab_hab'] ?? 0 ) );
			islabeya_provincia_set_cabecera( $hol->term_id, (int) ( $restore['cab_hol'] ?? 0 ) );
		}
		islabeya_disp_reindex_async(); // Deja el índice de los productos reales al día.
	}

	if ( $fail ) {
		WP_CLI::error( "Fallan:\n" . implode( "\n", $fail ) );
	}
	WP_CLI::success( "$n comprobaciones de disponibilidad correctas." );
} )();
