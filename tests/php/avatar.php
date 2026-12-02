<?php
/**
 * Autocomprobación de la foto y el logo (T055, P-059, P-060, P-061): validación, 192 px sin EXIF, permisos, avatar,
 * exportador, borrador y borrado de la cuenta. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/avatar.php
 * Crea usuarios y adjuntos temporales y los borra al acabar.
 *
 * @package IslaBeya
 */

require_once ABSPATH . 'wp-admin/includes/user.php';

$islabeya_fail = array();
$islabeya_n    = 0;
$islabeya_chk  = static function ( $name, $ok ) use ( &$islabeya_fail, &$islabeya_n ) {
	++$islabeya_n;
	if ( ! $ok ) {
		$islabeya_fail[] = $name;
	}
};
$islabeya_code = static function ( $res ) {
	return is_wp_error( $res ) ? $res->get_error_code() : 'ok';
};
$islabeya_tmp  = array();
$islabeya_file = static function ( $bytes ) use ( &$islabeya_tmp ) {
	$path           = wp_tempnam( 'prueba.jpg' ); // La extensión no importa: el servidor mira el contenido.
	$islabeya_tmp[] = $path;
	file_put_contents( $path, $bytes );
	return $path;
};
$islabeya_fix  = dirname( __DIR__ ) . '/fixtures/';
$islabeya_exif = $islabeya_fix . 'foto-con-exif.jpg';
$islabeya_sfx  = wp_generate_password( 6, false, false );

// Contrato: textos y estados.
foreach ( array(
	'forbidden' => array( 'No tienes permiso para cambiar esta imagen.', 403 ),
	'type'      => array( 'Elige una imagen JPG, PNG o WebP.', 415 ),
	'size'      => array( 'La imagen supera 5 MB.', 413 ),
	'process'   => array( 'No pudimos guardar la imagen. Inténtalo con otra.', 422 ),
) as $islabeya_c => $islabeya_exp ) {
	$islabeya_e = islabeya_image_error( $islabeya_c );
	$islabeya_chk( "contrato $islabeya_c", $islabeya_e->get_error_message() === $islabeya_exp[0] && $islabeya_e->get_error_data()['status'] === $islabeya_exp[1] );
}

// Validación (P-059).
$islabeya_chk( 'PHP con extensión de imagen', 'type' === $islabeya_code( islabeya_image_check( $islabeya_file( '<?php echo 1;' ) ) ) );
$islabeya_chk( 'HTML', 'type' === $islabeya_code( islabeya_image_check( $islabeya_file( '<html><script>alert(1)</script></html>' ) ) ) );
$islabeya_chk( 'SVG', 'type' === $islabeya_code( islabeya_image_check( $islabeya_file( '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400"><script>1</script></svg>' ) ) ) );
$islabeya_chk( 'archivo vacío', 'type' === $islabeya_code( islabeya_image_check( $islabeya_file( '' ) ) ) );
$islabeya_chk( 'GIF no admitido', 'type' === $islabeya_code( islabeya_image_check( $islabeya_file( base64_decode( 'R0lGODlhAQABAAAAACw=' ) ) ) ) );
$islabeya_chk( 'más de 5 MB', 'size' === $islabeya_code( islabeya_image_check( $islabeya_file( file_get_contents( $islabeya_exif ) . str_repeat( 'a', 5 * MB_IN_BYTES ) ) ) ) );
$islabeya_chk( 'JPEG válido', 'image/jpeg' === islabeya_image_check( $islabeya_exif ) );
$islabeya_png = static function ( $w, $h ) {
	$ihdr = pack( 'NNCCCCC', $w, $h, 8, 2, 0, 0, 0 );
	return "\x89PNG\r\n\x1a\n" . pack( 'N', 13 ) . 'IHDR' . $ihdr . pack( 'N', crc32( 'IHDR' . $ihdr ) ) . pack( 'N', 0 ) . 'IEND' . pack( 'N', crc32( 'IEND' ) );
};
$islabeya_chk( 'bomba de píxeles (30000 × 30000)', 'process' === $islabeya_code( islabeya_image_check( $islabeya_file( $islabeya_png( 30000, 30000 ) ) ) ) );
$islabeya_chk( 'demasiado pequeña (100 × 100)', 'process' === $islabeya_code( islabeya_image_check( $islabeya_file( $islabeya_png( 100, 100 ) ) ) ) );

// Usuarios.
$islabeya_a = wp_insert_user(
	array(
		'user_login' => "foto-a-$islabeya_sfx",
		'user_pass'  => wp_generate_password(),
		'user_email' => "foto-a-$islabeya_sfx@example.test",
		'role'       => 'customer',
	)
);
$islabeya_b = wp_insert_user(
	array(
		'user_login' => "foto-b-$islabeya_sfx",
		'user_pass'  => wp_generate_password(),
		'user_email' => "foto-b-$islabeya_sfx@example.test",
		'role'       => 'customer',
	)
);
$islabeya_s = wp_insert_user(
	array(
		'user_login' => "foto-s-$islabeya_sfx",
		'user_pass'  => wp_generate_password(),
		'user_email' => "foto-s-$islabeya_sfx@example.test",
		'role'       => 'seller',
	)
);

// Permisos.
wp_set_current_user( 0 );
$islabeya_chk( 'sin sesión', ! islabeya_image_can( $islabeya_a, 'avatar' ) );
wp_set_current_user( $islabeya_b );
$islabeya_chk( 'otra persona no cambia la foto ajena', ! islabeya_image_can( $islabeya_a, 'avatar' ) );
$islabeya_chk( 'cliente sin logo', ! islabeya_image_can( $islabeya_b, 'store_logo' ) );
$islabeya_chk( 'destino inventado', ! islabeya_image_can( $islabeya_b, 'cover' ) );
$islabeya_chk( 'cliente con su foto', islabeya_image_can( $islabeya_b, 'avatar' ) );
wp_set_current_user( $islabeya_s );
$islabeya_chk( 'vendedor con su logo', islabeya_image_can( $islabeya_s, 'store_logo' ) );
$islabeya_chk( 'vendedor sin foto de cliente', ! islabeya_image_can( $islabeya_s, 'avatar' ) );
$islabeya_chk( 'vendedor sobre otra tienda', ! islabeya_image_can( $islabeya_a, 'store_logo' ) );

// P-060: 192 × 192, WebP y sin EXIF.
$islabeya_chk( 'el original sí lleva EXIF y GPS', false !== strpos( (string) file_get_contents( $islabeya_exif ), 'GPSLatitude' ) );
$islabeya_r = islabeya_image_store( $islabeya_a, 'avatar', $islabeya_exif );
$islabeya_chk( 'subida válida', ! is_wp_error( $islabeya_r ) );
if ( ! is_wp_error( $islabeya_r ) ) {
	$islabeya_path = get_attached_file( $islabeya_r['id'] );
	$islabeya_size = getimagesize( $islabeya_path );
	$islabeya_raw  = (string) file_get_contents( $islabeya_path );
	$islabeya_chk( '192 × 192', 192 === $islabeya_size[0] && 192 === $islabeya_size[1] );
	$islabeya_chk( 'WebP', IMAGETYPE_WEBP === $islabeya_size[2] );
	$islabeya_chk( 'sin EXIF ni GPS', false === stripos( $islabeya_raw, 'Exif' ) && false === strpos( $islabeya_raw, 'GPS' ) && false === strpos( $islabeya_raw, 'FixtureCam' ) );
	$islabeya_chk( 'nombre generado', false === strpos( basename( $islabeya_path ), 'exif' ) && 0 === strpos( basename( $islabeya_path ), 'islabeya-foto-' ) );
	$islabeya_chk( 'adjunto privado del usuario', 'private' === get_post_status( $islabeya_r['id'] ) && (int) get_post_field( 'post_author', $islabeya_r['id'] ) === $islabeya_a );
	$islabeya_chk( 'meta islabeya_avatar_id', (int) get_user_meta( $islabeya_a, 'islabeya_avatar_id', true ) === $islabeya_r['id'] );
	$islabeya_chk( 'get_avatar usa la foto', false !== strpos( (string) get_avatar( $islabeya_a, 96 ), basename( $islabeya_path ) ) );
	$islabeya_chk(
		'islabeya_user_avatar pinta la foto',
		false !== strpos(
			(string) ( function () use ( $islabeya_a ) {
				ob_start();
				islabeya_user_avatar( get_userdata( $islabeya_a ) );
				return ob_get_clean();
			} )(),
			'width="192"'
		)
	);

	// Sustituir borra la anterior.
	$islabeya_r2 = islabeya_image_store( $islabeya_a, 'avatar', $islabeya_exif );
	$islabeya_chk( 'sustituir borra la anterior', ! is_wp_error( $islabeya_r2 ) && ! get_post( $islabeya_r['id'] ) && ! file_exists( $islabeya_path ) );
	$islabeya_r = $islabeya_r2;
}
$islabeya_chk( 'corrupta no cambia la foto', 'process' === $islabeya_code( islabeya_image_store( $islabeya_a, 'avatar', $islabeya_fix . 'foto-corrupta.png' ) ) && ! is_wp_error( $islabeya_r ) && (int) get_user_meta( $islabeya_a, 'islabeya_avatar_id', true ) === $islabeya_r['id'] );

// Exportador y borrador (P-061).
$islabeya_exp = islabeya_image_exporter( "foto-a-$islabeya_sfx@example.test" );
$islabeya_chk( 'exportador con la URL', 1 === count( $islabeya_exp['data'] ) && ! is_wp_error( $islabeya_r ) && $islabeya_r['url'] === $islabeya_exp['data'][0]['data'][0]['value'] );
$islabeya_chk( 'exportador sin foto', array() === islabeya_image_exporter( "foto-b-$islabeya_sfx@example.test" )['data'] );

// Logo de la tienda (Dokan).
$islabeya_l    = islabeya_store_logo_upload( $islabeya_s, $islabeya_exif );
$islabeya_info = get_user_meta( $islabeya_s, 'dokan_profile_settings', true );
$islabeya_chk( 'logo en gravatar de Dokan', ! is_wp_error( $islabeya_l ) && (int) ( $islabeya_info['gravatar'] ?? 0 ) === $islabeya_l['id'] );
$islabeya_chk( 'las tarjetas lo leen', ! is_wp_error( $islabeya_l ) && '' !== (string) wp_get_attachment_image_url( (int) dokan_get_store_info( $islabeya_s )['gravatar'], 'thumbnail' ) );
islabeya_image_remove( $islabeya_s, 'store_logo' );
$islabeya_chk( 'quitar logo', ! is_wp_error( $islabeya_l ) && ! get_post( $islabeya_l['id'] ) && empty( get_user_meta( $islabeya_s, 'dokan_profile_settings', true )['gravatar'] ) );

$islabeya_er = islabeya_image_eraser( "foto-a-$islabeya_sfx@example.test" );
$islabeya_chk( 'borrador quita la foto', true === $islabeya_er['items_removed'] && ! is_wp_error( $islabeya_r ) && ! get_post( $islabeya_r['id'] ) && '' === (string) get_user_meta( $islabeya_a, 'islabeya_avatar_id', true ) );
$islabeya_chk( 'borrador sin foto no quita nada', false === islabeya_image_eraser( "foto-a-$islabeya_sfx@example.test" )['items_removed'] );

// Borrar la cuenta borra el adjunto.
$islabeya_r  = islabeya_image_store( $islabeya_a, 'avatar', $islabeya_exif );
$islabeya_id = is_wp_error( $islabeya_r ) ? 0 : $islabeya_r['id'];
wp_delete_user( $islabeya_a );
$islabeya_chk( 'borrar la cuenta borra el adjunto', $islabeya_id && ! get_post( $islabeya_id ) );

// Limpieza.
foreach ( array( $islabeya_b, $islabeya_s ) as $islabeya_u ) {
	wp_delete_user( $islabeya_u );
}
foreach ( $islabeya_tmp as $islabeya_t ) {
	wp_delete_file( $islabeya_t );
}
wp_set_current_user( 0 );

if ( $islabeya_fail ) {
	WP_CLI::error( "T055 falla:\n" . implode( "\n", $islabeya_fail ) );
}
WP_CLI::success( 'T055: ' . $islabeya_n . ' comprobaciones de foto y logo correctas.' );
