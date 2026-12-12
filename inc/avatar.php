<?php
/**
 * Foto de perfil y logo de tienda (T055; RF-220.CA1, DT-13, P-059 a P-061): contrato `islabeya_upload_image` (§5.1).
 *
 * - Cliente: solo su foto (`avatar`, meta `islabeya_avatar_id`). Vendedor: solo el logo (`store_logo`, que Dokan guarda
 *   como `gravatar` en `dokan_profile_settings`). Siempre la propia persona (Art. VIII.2 y VIII.5).
 * - El servidor no se fía de la extensión ni del Content-Type: mira el tipo real (finfo), limita tamaño y píxeles
 *   antes de decodificar, recorta a un cuadrado de 192 px y lo vuelve a codificar en WebP (sin EXIF ni GPS).
 * - El adjunto es privado, con nombre generado, y se borra al sustituirlo, al quitarlo y al eliminar la cuenta.
 * - Sin JS: el mismo formulario envía por POST y se vuelve a Datos personales (PRG). Con JS: account.js usa AJAX.
 * - De Google (T056) no se guarda ninguna foto.
 *
 * @see RF-220.CA1, DT-13, T055
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_IMG_SIZE       = 192;
const ISLABEYA_IMG_MAX_BYTES  = 5 * MB_IN_BYTES;
const ISLABEYA_IMG_MAX_PIXELS = 24000000; // shortcut: GD decodifica en memoria; 48 MP de algunos móviles se rechazan, subir si hay Imagick.
const ISLABEYA_IMG_TARGETS    = array( 'avatar', 'store_logo', 'store_banner' );

/**
 * Textos de los 4 errores del contrato y su HTTP.
 *
 * @param string $code forbidden|type|size|process.
 * @return array{0:string,1:int} Texto y estado HTTP.
 */
function islabeya_image_error_info( $code ) {
	$all = array(
		'forbidden' => array( 'No tienes permiso para cambiar esta imagen.', 403 ),
		'type'      => array( 'Elige una imagen JPG, PNG o WebP.', 415 ),
		'size'      => array( 'La imagen supera 5 MB.', 413 ),
		'process'   => array( 'No pudimos guardar la imagen. Inténtalo con otra.', 422 ),
	);
	return $all[ $code ] ?? $all['process'];
}

/**
 * Error del contrato.
 *
 * @param string $code forbidden|type|size|process.
 * @param int    $status HTTP; por defecto el del código.
 * @return WP_Error
 */
function islabeya_image_error( $code, $status = 0 ) {
	$info = islabeya_image_error_info( $code );
	return new WP_Error( $code, $info[0], array( 'status' => $status ? $status : $info[1] ) );
}

/**
 * ¿Puede esta persona cambiar esta imagen? Solo la suya; el logo, solo un vendedor.
 *
 * @param int    $user_id Usuario sobre el que se actúa.
 * @param string $target  avatar|store_logo.
 * @return bool
 */
function islabeya_image_can( $user_id, $target ) {
	$user_id = (int) $user_id;
	if ( $user_id < 1 || get_current_user_id() !== $user_id || ! in_array( $target, ISLABEYA_IMG_TARGETS, true ) ) {
		return false;
	}
	return 'avatar' === $target ? ! islabeya_is_seller( $user_id ) : islabeya_is_seller( $user_id ); // Logo y banner, solo de un vendedor.
}

/**
 * Valida el archivo (antes de decodificarlo): tamaño, tipo real y dimensiones.
 *
 * @param string $path Ruta del archivo subido.
 * @return string|WP_Error Tipo MIME real o error del contrato.
 */
function islabeya_image_check( $path ) {
	$bytes = is_readable( $path ) ? filesize( $path ) : false;
	if ( false === $bytes || 0 === $bytes ) {
		return islabeya_image_error( 'type' );
	}
	if ( $bytes > ISLABEYA_IMG_MAX_BYTES ) {
		return islabeya_image_error( 'size' );
	}
	$finfo = finfo_open( FILEINFO_MIME_TYPE );
	$mime  = $finfo ? (string) finfo_file( $finfo, $path ) : '';
	$types = array(
		'image/jpeg' => IMAGETYPE_JPEG,
		'image/png'  => IMAGETYPE_PNG,
		'image/webp' => IMAGETYPE_WEBP,
	);
	$info  = isset( $types[ $mime ] ) ? @getimagesize( $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- un archivo dañado no debe imprimir avisos.
	if ( ! $info || $info[2] !== $types[ $mime ] ) {
		return islabeya_image_error( 'type' );
	}
	// Cabecera leída, nada decodificado: se corta aquí una bomba de descompresión. Mínimo: lado corto de 192 px.
	if ( $info[0] * $info[1] > ISLABEYA_IMG_MAX_PIXELS || min( $info[0], $info[1] ) < ISLABEYA_IMG_SIZE ) {
		return islabeya_image_error( 'process' );
	}
	return $mime;
}

/**
 * Borra una imagen que subió esta persona (nunca una de la biblioteca de medios que no sea suya).
 *
 * @param int $attachment_id Adjunto.
 * @param int $user_id       Dueño.
 */
function islabeya_image_delete_attachment( $attachment_id, $user_id ) {
	$attachment_id = (int) $attachment_id;
	if ( $attachment_id && get_post_meta( $attachment_id, '_islabeya_upload', true ) && (int) get_post_field( 'post_author', $attachment_id ) === (int) $user_id ) {
		wp_delete_attachment( $attachment_id, true );
	}
}

/**
 * Adjunto actual de un destino.
 *
 * @param int    $user_id Usuario.
 * @param string $target  avatar|store_logo|store_banner.
 * @return int 0 si no hay.
 */
function islabeya_image_current( $user_id, $target ) {
	if ( 'avatar' === $target ) {
		return (int) get_user_meta( $user_id, 'islabeya_avatar_id', true );
	}
	$info = get_user_meta( $user_id, 'dokan_profile_settings', true );
	$key  = 'store_banner' === $target ? 'banner' : 'gravatar'; // Dokan guarda el logo como gravatar.
	return is_array( $info ) ? (int) ( $info[ $key ] ?? 0 ) : 0;
}

/**
 * Apunta el destino a un adjunto (0 lo quita).
 *
 * @param int    $user_id Usuario.
 * @param string $target  avatar|store_logo.
 * @param int    $id      Adjunto.
 */
function islabeya_image_assign( $user_id, $target, $id ) {
	if ( 'avatar' === $target ) {
		$id ? update_user_meta( $user_id, 'islabeya_avatar_id', $id ) : delete_user_meta( $user_id, 'islabeya_avatar_id' );
		return;
	}
	$info = get_user_meta( $user_id, 'dokan_profile_settings', true );
	$info = is_array( $info ) ? $info : array();
	$key  = 'store_banner' === $target ? 'banner' : 'gravatar';
	if ( $id ) {
		$info[ $key ] = $id;
	} else {
		unset( $info[ $key ] );
	}
	update_user_meta( $user_id, 'dokan_profile_settings', $info );
}

/**
 * Procesa y guarda la imagen: valida, recorta a 192 px, WebP sin metadatos, adjunto privado y referencia.
 * No comprueba permisos (lo hace quien llama con islabeya_image_can()).
 *
 * @param int    $user_id Usuario.
 * @param string $target  avatar|store_logo.
 * @param string $path    Archivo subido (no se modifica).
 * @return array{id:int,url:string}|WP_Error
 */
function islabeya_image_store( $user_id, $target, $path ) {
	$mime = islabeya_image_check( $path );
	if ( is_wp_error( $mime ) ) {
		return $mime;
	}
	wp_raise_memory_limit( 'image' );
	$ext = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	)[ $mime ];
	$tmp = wp_tempnam( 'foto.' . $ext ); // Extensión por el tipo real, no por el nombre del usuario.
	if ( ! $tmp || ! copy( $path, $tmp ) ) {
		return islabeya_image_error( 'process', 500 );
	}
	$editor = wp_get_image_editor( $tmp );
	$upload = wp_upload_dir();
	$names  = array(
		'avatar'       => 'foto',
		'store_logo'   => 'logo',
		'store_banner' => 'banner',
	);
	$dest   = trailingslashit( $upload['path'] ) . 'islabeya-' . $names[ $target ] . '-' . wp_generate_password( 16, false, false ) . '.webp';
	$saved  = false;
	if ( ! is_wp_error( $editor ) ) {
		$editor->maybe_exif_rotate();
		$editor->set_quality( 85 );
		$banner = 'store_banner' === $target;
		$done   = $editor->resize( $banner ? dokan_get_vendor_store_banner_width() : ISLABEYA_IMG_SIZE, $banner ? dokan_get_vendor_store_banner_height() : ISLABEYA_IMG_SIZE, true ); // Logo: cuadrado centrado; banner: las medidas de Dokan.
		if ( $banner && is_wp_error( $done ) ) {
			$done = true; // shortcut: un banner más pequeño que las medidas de Dokan se guarda sin recortar (no se amplía).
		}
		$saved = ! is_wp_error( $done ) ? $editor->save( $dest, 'image/webp' ) : $done; // Al volver a codificar se pierden EXIF y GPS.
	}
	wp_delete_file( $tmp );
	if ( ! $saved || is_wp_error( $saved ) || empty( $saved['path'] ) ) {
		return islabeya_image_error( 'process', is_wp_error( $editor ) ? 422 : 500 );
	}
	$id = wp_insert_attachment(
		array(
			'post_title'     => 'islabeya-' . $target . '-' . $user_id,
			'post_mime_type' => 'image/webp',
			'post_status'    => 'private', // Fuera de los listados públicos.
			'post_author'    => $user_id,
		),
		$saved['path'],
		0,
		true
	);
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $saved['path'] );
		return islabeya_image_error( 'process', 500 );
	}
	update_post_meta( $id, '_islabeya_upload', $target );
	wp_update_attachment_metadata(
		$id,
		array(
			'width'  => (int) $saved['width'],
			'height' => (int) $saved['height'],
			'file'   => _wp_relative_upload_path( $saved['path'] ),
		)
	);
	$old = islabeya_image_current( $user_id, $target );
	islabeya_image_assign( $user_id, $target, $id );
	islabeya_image_delete_attachment( $old, $user_id );
	return array(
		'id'  => $id,
		'url' => (string) wp_get_attachment_url( $id ),
	);
}

/**
 * Quita la imagen (adjunto y referencia).
 *
 * @param int    $user_id Usuario.
 * @param string $target  avatar|store_logo.
 */
function islabeya_image_remove( $user_id, $target ) {
	$old = islabeya_image_current( $user_id, $target );
	islabeya_image_assign( $user_id, $target, 0 );
	islabeya_image_delete_attachment( $old, $user_id );
}

/**
 * Logo de la tienda de un vendedor: guarda el archivo ya subido (p. ej. el del registro, T052) como su foto de tienda.
 *
 * @param int    $user_id Vendedor.
 * @param string $path    Archivo subido.
 * @return array{id:int,url:string}|WP_Error
 */
function islabeya_store_logo_upload( $user_id, $path ) {
	return islabeya_image_store( (int) $user_id, 'store_logo', $path );
}

/**
 * URL de la foto de un usuario ('' si no tiene).
 *
 * @param int $user_id Usuario.
 * @return string
 */
function islabeya_avatar_url( $user_id ) {
	$id = (int) get_user_meta( $user_id, 'islabeya_avatar_id', true );
	return $id ? (string) wp_get_attachment_url( $id ) : '';
}

/**
 * `get_avatar()` usa la foto subida (DT-13).
 *
 * @param array $args        Datos del avatar.
 * @param mixed $id_or_email Usuario, correo, comentario o entrada.
 * @return array
 */
function islabeya_pre_avatar_data( $args, $id_or_email ) {
	$user_id = 0;
	if ( is_numeric( $id_or_email ) ) {
		$user_id = (int) $id_or_email;
	} elseif ( $id_or_email instanceof WP_User ) {
		$user_id = $id_or_email->ID;
	} elseif ( $id_or_email instanceof WP_Post ) {
		$user_id = (int) $id_or_email->post_author;
	} elseif ( $id_or_email instanceof WP_Comment ) {
		$user_id = (int) $id_or_email->user_id;
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$user    = get_user_by( 'email', $id_or_email );
		$user_id = $user ? $user->ID : 0;
	}
	$url = $user_id ? islabeya_avatar_url( $user_id ) : '';
	if ( $url ) {
		$args['url']          = $url;
		$args['found_avatar'] = true;
	}
	return $args;
}
add_filter( 'pre_get_avatar_data', 'islabeya_pre_avatar_data', 10, 2 );

/**
 * Responde un error del contrato por AJAX.
 *
 * @param WP_Error $error Error de islabeya_image_error().
 */
function islabeya_image_ajax_fail( $error ) {
	wp_send_json_error( array( 'message' => $error->get_error_message() ), (int) ( $error->get_error_data()['status'] ?? 500 ) );
}

/**
 * Entrada común de las acciones: nonce, destino y permiso.
 *
 * @return string|WP_Error Destino.
 */
function islabeya_image_request_target() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- el nonce se comprueba justo debajo.
	$nonce  = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	$target = isset( $_POST['target'] ) && is_string( $_POST['target'] ) ? sanitize_key( wp_unslash( $_POST['target'] ) ) : '';
	// phpcs:enable
	if ( empty( $_POST ) && ! empty( $_SERVER['CONTENT_LENGTH'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- sin datos: PHP descartó un envío mayor que post_max_size.
		return islabeya_image_error( 'size' );
	}
	if ( ! is_user_logged_in() || ! wp_verify_nonce( $nonce, 'islabeya_upload_image' ) || ! islabeya_image_can( get_current_user_id(), $target ) ) {
		return islabeya_image_error( 'forbidden' );
	}
	return $target;
}

/**
 * Archivo subido por la petición, ya con los errores de PHP traducidos.
 *
 * @return string|WP_Error Ruta temporal.
 */
function islabeya_image_request_file() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce ya verificado; solo se leen error y ruta temporal.
	$file = isset( $_FILES['file'] ) && is_array( $_FILES['file'] ) ? $_FILES['file'] : array();
	$err  = $file['error'] ?? UPLOAD_ERR_NO_FILE;
	if ( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err ) {
		return islabeya_image_error( 'size' );
	}
	if ( UPLOAD_ERR_NO_FILE === $err ) {
		return islabeya_image_error( 'type' );
	}
	$tmp = is_string( $file['tmp_name'] ?? null ) ? $file['tmp_name'] : '';
	return UPLOAD_ERR_OK === $err && is_uploaded_file( $tmp ) ? $tmp : islabeya_image_error( 'process', 500 );
}

/** Acción AJAX `islabeya_upload_image`. */
function islabeya_image_ajax_upload() {
	$target = islabeya_image_request_target();
	$path   = is_wp_error( $target ) ? $target : islabeya_image_request_file();
	$stored = is_wp_error( $path ) ? $path : islabeya_image_store( get_current_user_id(), $target, $path );
	if ( is_wp_error( $stored ) ) {
		islabeya_image_ajax_fail( $stored );
	}
	wp_send_json_success(
		array(
			'url' => $stored['url'],
			'id'  => $stored['id'],
		)
	);
}
add_action( 'wp_ajax_islabeya_upload_image', 'islabeya_image_ajax_upload' );
add_action( 'wp_ajax_nopriv_islabeya_upload_image', 'islabeya_image_ajax_upload' ); // Sin sesión: el mismo error en JSON.

/** Acción AJAX `islabeya_remove_image`: quitar la foto o el logo. */
function islabeya_image_ajax_remove() {
	$target = islabeya_image_request_target();
	if ( is_wp_error( $target ) ) {
		islabeya_image_ajax_fail( $target );
	}
	islabeya_image_remove( get_current_user_id(), $target );
	wp_send_json_success();
}
add_action( 'wp_ajax_islabeya_remove_image', 'islabeya_image_ajax_remove' );
add_action( 'wp_ajax_nopriv_islabeya_remove_image', 'islabeya_image_ajax_remove' );

/**
 * Sin JS: el formulario de Datos personales envía por POST (multipart) y se vuelve a la pestaña con el aviso o el error.
 */
function islabeya_image_handle_form() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- islabeya_image_request_target() verifica el nonce.
	$op = isset( $_POST['islabeya_photo'] ) && is_string( $_POST['islabeya_photo'] ) ? sanitize_key( wp_unslash( $_POST['islabeya_photo'] ) ) : '';
	if ( ! in_array( $op, array( 'upload', 'remove' ), true ) ) {
		return;
	}
	$base   = islabeya_account_url( 'edit-account' );
	$target = islabeya_image_request_target();
	$path   = is_wp_error( $target ) || 'remove' === $op ? $target : islabeya_image_request_file();
	if ( ! is_wp_error( $path ) && 'upload' === $op ) {
		$path = islabeya_image_store( get_current_user_id(), $target, $path );
	} elseif ( ! is_wp_error( $path ) ) {
		islabeya_image_remove( get_current_user_id(), $target );
	}
	$kind = 'avatar' === $target ? 'foto' : 'logo';
	$url  = is_wp_error( $path )
		? add_query_arg( 'foto_error', $path->get_error_code(), $base )
		: add_query_arg( 'guardado', 'upload' === $op ? $kind : 'quitada', $base );
	wp_safe_redirect( $url . '#foto-perfil' );
	exit;
}
add_action( 'wp_loaded', 'islabeya_image_handle_form', 9 );

/**
 * Error del envío sin JS (texto del contrato) para pintar junto al control; '' si no hay.
 *
 * @return string
 */
function islabeya_image_form_error() {
	$code = isset( $_GET['foto_error'] ) && is_string( $_GET['foto_error'] ) ? sanitize_key( wp_unslash( $_GET['foto_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige un texto.
	return in_array( $code, array( 'forbidden', 'type', 'size', 'process' ), true ) ? islabeya_image_error_info( $code )[0] : '';
}

/** Botón de la cámara junto al avatar del menú lateral: lleva a la foto en Datos personales (RF-220). */
function islabeya_image_camera_link() {
	if ( ! islabeya_image_can( get_current_user_id(), islabeya_is_seller( get_current_user_id() ) ? 'store_logo' : 'avatar' ) ) {
		return;
	}
	printf(
		'<a class="islabeya-acct__cam" href="%s"><span class="islabeya-sr-only">%s</span>',
		esc_url( islabeya_account_url( 'edit-account' ) . '#foto-perfil' ),
		esc_html( islabeya_is_seller( get_current_user_id() ) ? __( 'Cambiar el logo de la tienda', 'temaislabeya' ) : __( 'Cambiar la foto de perfil', 'temaislabeya' ) )
	);
	islabeya_icon( 'camera' );
	echo '</a>';
}
add_action( 'islabeya_account_avatar_actions', 'islabeya_image_camera_link' );

/**
 * Al eliminar la cuenta se borran la foto y el logo (Art. VIII.10, P-061). `delete_user` corre antes de borrar sus metadatos.
 *
 * @param int $user_id Usuario.
 */
function islabeya_image_on_delete_user( $user_id ) {
	foreach ( ISLABEYA_IMG_TARGETS as $target ) {
		islabeya_image_delete_attachment( islabeya_image_current( $user_id, $target ), $user_id );
	}
}
add_action( 'delete_user', 'islabeya_image_on_delete_user' );

/**
 * Exportador de datos personales: la URL de la foto y del logo.
 *
 * @param string $email Correo de la persona.
 * @return array{data:array,done:bool}
 */
function islabeya_image_exporter( $email ) {
	$user = get_user_by( 'email', $email );
	$data = array();
	foreach ( array(
		'avatar'     => __( 'Foto de perfil', 'temaislabeya' ),
		'store_logo' => __( 'Logo de la tienda', 'temaislabeya' ),
	) as $target => $label ) {
		$id = $user ? islabeya_image_current( $user->ID, $target ) : 0;
		if ( $id && wp_get_attachment_url( $id ) ) {
			$data[] = array(
				'group_id'    => 'islabeya-imagen',
				'group_label' => __( 'Imágenes subidas', 'temaislabeya' ),
				'item_id'     => 'islabeya-' . $target . '-' . $id,
				'data'        => array(
					array(
						'name'  => $label,
						'value' => wp_get_attachment_url( $id ),
					),
				),
			);
		}
	}
	return array(
		'data' => $data,
		'done' => true,
	);
}
add_filter(
	'wp_privacy_personal_data_exporters',
	static function ( $exporters ) {
		$exporters['islabeya-imagen'] = array(
			'exporter_friendly_name' => __( 'Foto de perfil y logo de IslaBeya', 'temaislabeya' ),
			'callback'               => 'islabeya_image_exporter',
		);
		return $exporters;
	}
);

/**
 * Borrador de datos personales: quita la foto y el logo.
 *
 * @param string $email Correo de la persona.
 * @return array{items_removed:bool,items_retained:bool,messages:array,done:bool}
 */
function islabeya_image_eraser( $email ) {
	$user    = get_user_by( 'email', $email );
	$removed = false;
	foreach ( $user ? ISLABEYA_IMG_TARGETS : array() as $target ) {
		if ( islabeya_image_current( $user->ID, $target ) ) {
			islabeya_image_remove( $user->ID, $target );
			$removed = true;
		}
	}
	return array(
		'items_removed'  => $removed,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);
}
add_filter(
	'wp_privacy_personal_data_erasers',
	static function ( $erasers ) {
		$erasers['islabeya-imagen'] = array(
			'eraser_friendly_name' => __( 'Foto de perfil y logo de IslaBeya', 'temaislabeya' ),
			'callback'             => 'islabeya_image_eraser',
		);
		return $erasers;
	}
);
