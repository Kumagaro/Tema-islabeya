<?php
/**
 * Datos temporales para tests/e2e/product-videos.spec.mjs: una tienda, un producto con dos fotos, un vídeo WebM
 * (archivo generado por la prueba) y un enlace de YouTube. Se borra todo con `quitar`.
 * wp --path=<sitio> eval-file tests/fixtures/product-videos-datos.php instalar <ruta del .webm>
 * wp --path=<sitio> eval-file tests/fixtures/product-videos-datos.php quitar
 *
 * @package IslaBeya
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.DB.DirectDatabaseQuery, WordPress.WP.AlternativeFunctions -- apoyo de pruebas, no forma parte del tema en producción.

( static function ( $args ) {
	$state = 'islabeya_e2e_videos';
	if ( 'quitar' === ( $args[0] ?? '' ) ) {
		$s = get_option( $state );
		if ( is_array( $s ) ) {
			foreach ( $s['posts'] as $id ) {
				wp_delete_post( $id, true );
			}
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $s['user'] );
		}
		delete_option( $state );
		WP_CLI::line( 'quitado' );
		return;
	}
	$webm = $args[1] ?? '';
	if ( ! is_readable( $webm ) ) {
		WP_CLI::error( 'Falta la ruta del vídeo' );
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$up    = wp_upload_dir();
	$posts = array();
	$user  = wp_insert_user(
		array(
			'user_login' => 'e2evid' . wp_rand( 1000, 9999 ),
			'user_pass'  => wp_generate_password( 20 ),
			'user_email' => 'e2evid' . wp_rand( 1000, 9999 ) . '@example.test',
			'role'       => 'seller',
		)
	);
	update_user_meta( $user, 'dokan_enable_selling', 'yes' );
	update_user_meta(
		$user,
		'dokan_profile_settings',
		array(
			'store_name'       => 'Tienda de vídeos',
			'vendor_biography' => 'Combos y despensa con entrega cuidada en toda la provincia, preparados cada semana por la misma familia desde hace años.',
			'address'          => array(
				'street_1' => 'Calle 5',
				'city'     => 'Santa Clara',
				'country'  => 'CU',
				'state'    => 'Villa Clara',
			),
		)
	);
	update_user_meta( $user, 'islabeya_store_type', 'Combos y despensa' );
	$img = static function ( $n, $color ) use ( $up, &$posts ) {
		$file = trailingslashit( $up['path'] ) . 'e2e-video-foto-' . $n . '.png';
		$im   = imagecreatetruecolor( 600, 600 );
		imagefilledrectangle( $im, 0, 0, 600, 600, imagecolorallocate( $im, $color[0], $color[1], $color[2] ) );
		imagepng( $im, $file );
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'e2e-video-foto-' . $n,
				'post_status'    => 'inherit',
			),
			$file
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
		$posts[] = $id;
		return $id;
	};
	$f1   = $img( 1, array( 230, 200, 120 ) );
	$f2   = $img( 2, array( 120, 200, 230 ) );
	$dest = trailingslashit( $up['path'] ) . 'e2e-video.webm';
	copy( $webm, $dest );
	$vid     = wp_insert_attachment(
		array(
			'post_mime_type' => 'video/webm',
			'post_title'     => 'e2e-video',
			'post_status'    => 'inherit',
			'post_author'    => $user,
		),
		$dest
	);
	$posts[] = $vid;
	$desc    = '';
	for ( $i = 1; $i <= 14; $i++ ) {
		$desc .= "Párrafo $i de la descripción larga del producto de prueba, con texto suficiente para que el bloque de detalles sea más alto que la tarjeta del vendedor y se pueda comprobar que se queda pegada.\n\n";
	}
	$pid = wp_insert_post(
		array(
			'post_type'    => 'product',
			'post_status'  => 'publish',
			'post_title'   => 'Producto de prueba con vídeos',
			'post_content' => $desc,
			'post_author'  => $user,
		)
	);
	update_post_meta( $pid, '_regular_price', '12' );
	update_post_meta( $pid, '_price', '12' );
	update_post_meta( $pid, '_stock_status', 'instock' );
	update_post_meta( $pid, '_shipping_type', 'recogida' );
	set_post_thumbnail( $pid, $f1 );
	update_post_meta( $pid, '_product_image_gallery', (string) $f2 );
	islabeya_videos_store( $pid, array( $vid ), array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ) );
	islabeya_domicilio_tienda_set( $user, array( 'general' => array( 'costo' => '4' ) ) );
	$posts[] = $pid;
	update_option(
		$state,
		array(
			'user'  => $user,
			'posts' => $posts,
		),
		false
	);
	delete_transient( 'islabeya_counts_stores' );
	WP_CLI::line( get_permalink( $pid ) );
} )( $args ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
