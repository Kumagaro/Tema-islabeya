<?php
/**
 * Autocomprobación de los vídeos del producto (inc/product-videos.php): enlaces de YouTube/Vimeo, adjuntos MP4/WebM,
 * validación y límites, guardado de Dokan (solo el dueño) y del editor de WooCommerce (nonce y permiso), render de la
 * galería (preload="none", fachada sin terceros), JSON-LD y datos de la tarjeta del vendedor. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/product-videos.php
 * Crea usuarios, adjuntos y productos temporales y los borra al acabar.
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
	$atts  = array();
	$files = array();
	$old   = get_current_user_id();
	$post  = $_POST;

	try {
		// --- Enlaces ---
		$p = static function ( $u ) {
			return islabeya_video_parse_url( $u );
		};
		$yt = 'dQw4w9WgXcQ';
		foreach ( array( "https://www.youtube.com/watch?v=$yt", "https://youtu.be/$yt?t=3", "https://m.youtube.com/watch?v=$yt&list=x", "https://www.youtube.com/shorts/$yt", "https://www.youtube-nocookie.com/embed/$yt", "youtu.be/$yt" ) as $u ) {
			$r = $p( $u );
			$chk( "YouTube válido: $u", $r && 'youtube' === $r['provider'] && $yt === $r['id'] && "https://www.youtube.com/watch?v=$yt" === $r['url'] );
		}
		$r = $p( "https://youtu.be/$yt" );
		$chk( 'YouTube: reproductor sin cookies', 0 === strpos( $r['embed'], 'https://www.youtube-nocookie.com/embed/' ) );
		$r = $p( 'https://vimeo.com/123456789' );
		$chk( 'Vimeo válido', $r && 'vimeo' === $r['provider'] && '123456789' === $r['id'] && false !== strpos( $r['embed'], 'dnt=1' ) );
		$r = $p( 'https://vimeo.com/123456789/abcdef1234' );
		$chk( 'Vimeo con clave de vídeo no listado', $r && 'https://vimeo.com/123456789/abcdef1234' === $r['url'] && false !== strpos( $r['embed'], 'h=abcdef1234' ) );
		$chk( 'Vimeo: player.vimeo.com/video', (bool) $p( 'https://player.vimeo.com/video/123456789' ) );
		foreach ( array( '', 'javascript:alert(1)', 'https://evil.test/watch?v=' . $yt, "https://youtube.com.evil.test/watch?v=$yt", "https://user:pw@www.youtube.com/watch?v=$yt", 'https://www.youtube.com/watch?v=corto', 'https://www.youtube.com/', 'https://vimeo.com/abc', 'https://vimeo.com/12', "https://youtu.be/$yt evil", 'data:text/html;base64,AAAA', str_repeat( 'a', 400 ) ) as $u ) {
			$chk( 'enlace rechazado: ' . substr( $u, 0, 40 ), null === $p( $u ) );
		}

		// --- Adjuntos ---
		$up  = wp_upload_dir();
		$mk  = static function ( $name, $mime, $author, $bytes = 64 ) use ( &$atts, &$files, $up ) {
			$file = trailingslashit( $up['path'] ) . $name;
			file_put_contents( $file, str_repeat( 'x', $bytes ) );
			$files[] = $file;
			$id      = wp_insert_attachment(
				array(
					'post_mime_type' => $mime,
					'post_title'     => $name,
					'post_status'    => 'inherit',
					'post_author'    => $author,
				),
				$file
			);
			$atts[]  = $id;
			return $id;
		};
		$mku = static function ( $suffix ) use ( &$users ) {
			$id      = wp_insert_user(
				array(
					'user_login' => 'pv' . $suffix . wp_rand( 1000, 9999 ),
					'user_pass'  => wp_generate_password( 20 ),
					'user_email' => 'pv' . $suffix . wp_rand( 1000, 9999 ) . '@example.test',
					'role'       => 'seller',
				)
			);
			$users[] = $id;
			update_user_meta( $id, 'dokan_enable_selling', 'yes' );
			update_user_meta( $id, 'dokan_store_name', 'Tienda PV ' . $suffix );
			update_user_meta(
				$id,
				'dokan_profile_settings',
				array(
					'store_name'       => 'Tienda PV ' . $suffix,
					'vendor_biography' => '<b>Combos</b> de la casa',
					'address'          => array(
						'street_1' => 'Calle 5',
						'city'     => 'Santa Clara',
						'country'  => 'CU',
						'state'    => 'Villa Clara',
					),
				)
			);
			return $id;
		};
		$va   = $mku( 'a' );
		$vb   = $mku( 'b' );
		$mp4a = $mk( 'pv-a.mp4', 'video/mp4', $va );
		$webm = $mk( 'pv-a.webm', 'video/webm', $va );
		$mp4b = $mk( 'pv-b.mp4', 'video/mp4', $vb );
		$txt  = $mk( 'pv-a.txt', 'text/plain', $va );
		$big  = $mk( 'pv-big.mp4', 'video/mp4', $va );
		$fh   = fopen( end( $files ), 'r+' );
		ftruncate( $fh, ISLABEYA_VIDEO_MAX_BYTES + 1 );
		fclose( $fh );
		$chk( 'adjunto propio MP4 vale', '' === islabeya_video_file_error( $mp4a, $va ) );
		$chk( 'adjunto propio WebM vale', '' === islabeya_video_file_error( $webm, $va ) );
		$chk( 'adjunto de otro vendedor: rechazado', '' !== islabeya_video_file_error( $mp4b, $va ) );
		$chk( 'adjunto de otro: el administrador sí', '' === islabeya_video_file_error( $mp4b, 1 ) );
		$chk( 'no es vídeo: rechazado', '' !== islabeya_video_file_error( $txt, $va ) );
		$chk( 'más de 64 MB: rechazado', '' !== islabeya_video_file_error( $big, $va ) );
		$chk( 'id que no existe: rechazado', '' !== islabeya_video_file_error( 999999999, $va ) );

		// --- Validación conjunta ---
		$r = islabeya_videos_sanitize( "$mp4a,$mp4a,$webm", array( "https://youtu.be/$yt", "https://www.youtube.com/watch?v=$yt", '' ), $va );
		$chk( 'sanea: sin duplicados y sin errores', array( $mp4a, $webm ) === $r['ids'] && array( "https://www.youtube.com/watch?v=$yt" ) === $r['urls'] && ! $r['errors'] );
		$r = islabeya_videos_sanitize( "$mp4a,$webm", array( "https://youtu.be/$yt", 'https://vimeo.com/123456789' ), $va );
		$chk( 'más de 3 vídeos: error', 4 === count( $r['ids'] ) + count( $r['urls'] ) && $r['errors'] );
		$r = islabeya_videos_sanitize( '', array( '<script>alert(1)</script>', 'https://evil.test/x' ), $va );
		$chk( 'enlaces ajenos: error y nada guardable (las etiquetas se descartan)', 1 === count( $r['errors'] ) && ! $r['urls'] );
		$r = islabeya_videos_sanitize( 'abc,-5,0', array(), $va );
		$chk( 'ids basura se ignoran', ! $r['ids'] && ! $r['errors'] );

		// --- Productos ---
		$mkp = static function ( $author ) use ( &$pids ) {
			$id     = wp_insert_post(
				array(
					'post_type'    => 'product',
					'post_status'  => 'publish',
					'post_title'   => 'Prueba vídeos ' . wp_rand( 1000, 9999 ),
					'post_content' => 'Descripción de prueba',
					'post_author'  => $author,
				)
			);
			$pids[] = $id;
			update_post_meta( $id, '_regular_price', '10' );
			update_post_meta( $id, '_price', '10' );
			return $id;
		};
		$pa = $mkp( $va );

		// Dokan: el dueño guarda; otro vendedor no.
		wp_set_current_user( $vb );
		$_POST = array(
			'islabeya_videos_sent' => '1',
			'islabeya_video_ids'   => (string) $mp4a,
			'islabeya_video_urls'  => array( "https://youtu.be/$yt" ),
		);
		islabeya_videos_dokan_save( $pa );
		$chk( 'Dokan: otro vendedor no guarda', '' === (string) get_post_meta( $pa, ISLABEYA_VIDEO_META_URLS, true ) && '' === (string) get_post_meta( $pa, ISLABEYA_VIDEO_META_IDS, true ) );
		wp_set_current_user( $va );
		$errs = islabeya_videos_dokan_validate( array() );
		$chk( 'Dokan: validación sin errores', array() === $errs );
		islabeya_videos_dokan_save( $pa );
		$chk( 'Dokan: el dueño guarda archivo y enlace', (string) $mp4a === get_post_meta( $pa, ISLABEYA_VIDEO_META_IDS, true ) && array( "https://www.youtube.com/watch?v=$yt" ) === get_post_meta( $pa, ISLABEYA_VIDEO_META_URLS, true ) );
		$_POST = array(
			'islabeya_video_ids'  => (string) $mp4b,
			'islabeya_video_urls' => array( 'https://vimeo.com/123456789' ),
		);
		islabeya_videos_dokan_save( $pa );
		$chk( 'Dokan: sin el marcador del formulario no se toca nada', (string) $mp4a === get_post_meta( $pa, ISLABEYA_VIDEO_META_IDS, true ) );
		$_POST = array(
			'islabeya_videos_sent' => '1',
			'islabeya_video_ids'   => (string) $mp4b,
			'islabeya_video_urls'  => array( 'https://vimeo.com/123456789' ),
		);
		$errs = islabeya_videos_dokan_validate( array() );
		$chk( 'Dokan: vídeo de otro vendedor da error', 1 === count( $errs ) );
		islabeya_videos_dokan_save( $pa );
		$chk( 'Dokan: con errores no cambia lo guardado', (string) $mp4a === get_post_meta( $pa, ISLABEYA_VIDEO_META_IDS, true ) );
		$chk( 'ganchos de Dokan enganchados', has_action( 'dokan_product_updated', 'islabeya_videos_dokan_save' ) && has_action( 'dokan_new_product_added', 'islabeya_videos_dokan_save' ) && has_filter( 'dokan_can_edit_product', 'islabeya_videos_dokan_validate' ) );

		// Editor de WooCommerce: nonce y permiso.
		$_POST = array(
			'islabeya_videos_sent'  => '1',
			'islabeya_video_ids'    => (string) $webm,
			'islabeya_video_urls'   => array( '', '', '' ),
			'islabeya_videos_nonce' => 'mal',
		);
		wp_set_current_user( 1 );
		islabeya_videos_admin_save( $pa );
		$chk( 'WooCommerce: nonce malo no guarda', (string) $mp4a === get_post_meta( $pa, ISLABEYA_VIDEO_META_IDS, true ) );
		$_POST['islabeya_videos_nonce'] = wp_create_nonce( 'islabeya_videos_save' );
		wp_set_current_user( $vb );
		islabeya_videos_admin_save( $pa );
		$chk( 'WooCommerce: sin permiso de edición no guarda', (string) $mp4a === get_post_meta( $pa, ISLABEYA_VIDEO_META_IDS, true ) );
		wp_set_current_user( 1 );
		$_POST['islabeya_videos_nonce'] = wp_create_nonce( 'islabeya_videos_save' );
		islabeya_videos_admin_save( $pa );
		$chk( 'WooCommerce: el administrador guarda y vacía los enlaces', (string) $webm === get_post_meta( $pa, ISLABEYA_VIDEO_META_IDS, true ) && '' === (string) get_post_meta( $pa, ISLABEYA_VIDEO_META_URLS, true ) );
		$chk( 'WooCommerce: gancho y caja enganchados', has_action( 'woocommerce_process_product_meta', 'islabeya_videos_admin_save' ) && has_action( 'add_meta_boxes_product', 'islabeya_videos_metabox' ) );

		// --- Lectura ---
		islabeya_videos_store( $pa, array( $mp4a, $webm ), array( "https://www.youtube.com/watch?v=$yt", 'https://vimeo.com/123456789' ) );
		$prod = wc_get_product( $pa );
		$v    = islabeya_product_videos( $prod );
		$chk( 'lectura: máximo 3, archivos primero', 3 === count( $v ) && 'file' === $v[0]['kind'] && 'file' === $v[1]['kind'] && 'youtube' === $v[2]['kind'] );
		islabeya_videos_store( $pa, array( $mp4a, $webm ), array( "https://www.youtube.com/watch?v=$yt" ) );
		wp_delete_attachment( $webm, true );
		$v = islabeya_product_videos( wc_get_product( $pa ) );
		$chk( 'lectura: adjunto borrado desaparece', 2 === count( $v ) && 'file' === $v[0]['kind'] && 'youtube' === $v[1]['kind'] );
		islabeya_videos_store( $pa, array( $mp4a ), array( "https://www.youtube.com/watch?v=$yt" ) );

		// --- Render de la galería ---
		$GLOBALS['product'] = wc_get_product( $pa );
		ob_start();
		include get_theme_file_path( 'woocommerce/single-product/product-image.php' );
		$html = ob_get_clean();
		$chk( 'render: miniaturas de vídeo', 2 === substr_count( $html, 'islabeya-gallery__thumb--video' ) && false !== strpos( $html, 'Ver vídeo 1' ) );
		$chk( 'render: video con preload none y controles, sin autoplay', false !== strpos( $html, '<video controls preload="none"' ) && ! preg_match( '#<video[^>]*autoplay#', $html ) );
		$chk( 'render: fachada sin iframe ni terceros cargados', false === strpos( $html, '<iframe' ) && false === strpos( $html, 'ytimg' ) && false === strpos( $html, 'src="https://www.youtube' ) );
		$chk( 'render: fachada apunta a youtube-nocookie', false !== strpos( $html, 'data-embed="https://www.youtube-nocookie.com/embed/' . $yt ) );
		$chk( 'render: nombre accesible del botón de la fachada', false !== strpos( $html, 'Reproducir vídeo de YouTube' ) );
		$chk( 'render: panel oculto hasta elegirlo', substr_count( $html, 'data-islabeya-video=' ) === 2 && substr_count( $html, ' hidden>' ) >= 2 );
		islabeya_videos_store( $pa, array(), array() );
		ob_start();
		include get_theme_file_path( 'woocommerce/single-product/product-image.php' );
		$html0 = ob_get_clean();
		$chk( 'render: sin vídeos no cambia la galería', false === strpos( $html0, 'islabeya-gallery__video' ) && false === strpos( $html0, '--video' ) );

		// --- JSON-LD ---
		$thumb = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => 'pv-img',
				'post_status'    => 'inherit',
			),
			'pv-img.jpg'
		);
		$atts[] = $thumb;
		set_post_thumbnail( $pa, $thumb );
		islabeya_videos_store( $pa, array( $mp4a ), array( "https://www.youtube.com/watch?v=$yt" ) );
		$sc = islabeya_videos_schema( wc_get_product( $pa ) );
		$chk( 'JSON-LD: un VideoObject con datos suficientes (solo el archivo)', 1 === count( $sc ) && 'VideoObject' === $sc[0]['@type'] && ! empty( $sc[0]['uploadDate'] ) && ! empty( $sc[0]['thumbnailUrl'] ) && ! empty( $sc[0]['contentUrl'] ) );
		islabeya_videos_store( $pa, array(), array( "https://www.youtube.com/watch?v=$yt" ) );
		$chk( 'JSON-LD: solo enlaces de terceros = sin VideoObject', array() === islabeya_videos_schema( wc_get_product( $pa ) ) );
		$m = islabeya_seo_product_markup( array( '@type' => 'Product' ), wc_get_product( $pa ) );
		$chk( 'JSON-LD: el Product no lleva video si no hay datos', ! isset( $m['video'] ) );

		// --- Tarjeta del vendedor ---
		$store = islabeya_product_store( wc_get_product( $pa ) );
		$chk( 'tarjeta: tienda real', $store && $va === $store['id'] );
		$card = islabeya_store_card_data( $store, array( 'badge' => '', 'cabecera' => false ) );
		$chk( 'tarjeta: ubicación municipio y provincia', 'Santa Clara, Villa Clara' === $card['place'] );
		$chk( 'tarjeta: mensaje sin etiquetas', 'Combos de la casa' === $card['bio'] );
		$chk( 'tarjeta: miembro desde con mes y año', (bool) preg_match( '/\d{4}$/', $card['since'] ) );
		$chk( 'tarjeta: sin formas de entrega si no es recogida ni cabecera', ! $card['pickup'] && ! $card['cabecera'] && '' === $card['home'] );
		islabeya_domicilio_tienda_set( $va, array( 'general' => array( 'costo' => '5,50' ) ) );
		$card = islabeya_store_card_data( $store, array( 'badge' => 'Recogida', 'cabecera' => false ) );
		$chk( 'tarjeta: domicilio por viaje de la tienda', $card['pickup'] && false !== strpos( $card['home'], 'por viaje de Tienda PV a' ) );
		$chk( 'tarjeta: nunca teléfono ni correo', ! array_intersect( array_keys( $card ), array( 'phone', 'email', 'telefono' ) ) );
		$GLOBALS['product'] = wc_get_product( $pa );
		ob_start();
		get_template_part(
			'template-parts/product/vendor-card',
			null,
			array(
				'store'    => $store,
				'delivery' => array( 'badge' => 'Recogida', 'cabecera' => false ),
				'product'  => $GLOBALS['product'],
			)
		);
		$vc = ob_get_clean();
		$chk( 'tarjeta: html con dl y lista de entrega', false !== strpos( $vc, '<dl class="islabeya-pvendor__facts">' ) && false !== strpos( $vc, 'islabeya-pvendor__ways' ) && false !== strpos( $vc, 'Ver tienda' ) );
		$chk( 'tarjeta: sin tablas', false === strpos( $vc, '<table' ) );
		$chk( 'tarjeta: sin datos no pinta filas vacías', false === strpos( $vc, '<dd></dd>' ) );
	} finally {
		$_POST = $post;
		wp_set_current_user( $old );
		foreach ( $pids as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( $atts as $id ) {
			wp_delete_attachment( $id, true );
		}
		foreach ( $files as $f ) {
			if ( is_file( $f ) ) {
				unlink( $f );
			}
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $users as $id ) {
			delete_user_meta( $id, ISLABEYA_DOM_TIENDA_META );
			wp_delete_user( $id );
		}
	}
	WP_CLI::line( $fail ? 'FALLAN: ' . implode( ' | ', $fail ) : "OK $n comprobaciones" );
} )();
