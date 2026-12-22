<?php
/**
 * Vídeos del producto: hasta 3 por producto, como archivos MP4/WebM de la biblioteca de medios o como enlaces de
 * YouTube/Vimeo. Los ve la galería de la ficha; el administrador los edita en el editor de WooCommerce y el vendedor
 * en el formulario de producto de Dokan (mismo campo y mismas reglas).
 *
 * Metas del producto: `_islabeya_video_ids` (ids de adjuntos separados por comas) y `_islabeya_video_urls` (lista de
 * enlaces canónicos). Privacidad y rendimiento: nada de terceros hasta que la persona pulsa (fachada) y los archivos
 * se pintan con `preload="none"`.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_VIDEO_MAX       = 3;
const ISLABEYA_VIDEO_MAX_BYTES = 67108864; // 64 MB: por encima el vídeo no carga bien en móvil; recomendado menos de 20 MB.
const ISLABEYA_VIDEO_MIMES     = array( 'video/mp4', 'video/webm' );
const ISLABEYA_VIDEO_META_IDS  = '_islabeya_video_ids';
const ISLABEYA_VIDEO_META_URLS = '_islabeya_video_urls';

/**
 * Reconoce un enlace de YouTube o Vimeo y devuelve su forma canónica y la URL del reproductor (sin cookies en YouTube).
 *
 * @param string $url Enlace pegado.
 * @return array{provider:string,id:string,url:string,embed:string,label:string}|null null si no es un enlace válido.
 */
function islabeya_video_parse_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || strlen( $url ) > 300 || preg_match( '/\s/', $url ) ) {
		return null;
	}
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		$url = 'https://' . $url; // «youtu.be/…» pegado sin protocolo.
	}
	$p = wp_parse_url( $url );
	if ( empty( $p['host'] ) || isset( $p['user'] ) || isset( $p['pass'] ) ) {
		return null;
	}
	$host = preg_replace( '/^www\./', '', strtolower( $p['host'] ) );
	$path = isset( $p['path'] ) ? $p['path'] : '';
	$q    = array();
	if ( ! empty( $p['query'] ) ) {
		parse_str( $p['query'], $q );
	}

	$yt = '';
	if ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com' ), true ) ) {
		if ( '/watch' === rtrim( $path, '/' ) && ! empty( $q['v'] ) && is_string( $q['v'] ) ) {
			$yt = $q['v'];
		} elseif ( preg_match( '#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})(?:/|$)#', $path, $m ) ) {
			$yt = $m[1];
		}
	} elseif ( 'youtu.be' === $host && preg_match( '#^/([A-Za-z0-9_-]{11})(?:/|$)#', $path, $m ) ) {
		$yt = $m[1];
	}
	if ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $yt ) ) {
		return array(
			'provider' => 'youtube',
			'id'       => $yt,
			'url'      => 'https://www.youtube.com/watch?v=' . $yt,
			'embed'    => 'https://www.youtube-nocookie.com/embed/' . $yt . '?autoplay=1&rel=0&playsinline=1',
			'label'    => 'YouTube',
		);
	}

	if ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) && preg_match( '#^/(?:video/)?(\d{6,12})(?:/([A-Za-z0-9]{6,20}))?/?$#', $path, $m ) ) {
		$hash = isset( $m[2] ) ? $m[2] : '';
		if ( '' === $hash && ! empty( $q['h'] ) && is_string( $q['h'] ) && preg_match( '/^[A-Za-z0-9]{6,20}$/', $q['h'] ) ) {
			$hash = $q['h']; // Vídeos no listados: el enlace lleva una clave.
		}
		return array(
			'provider' => 'vimeo',
			'id'       => $m[1],
			'url'      => 'https://vimeo.com/' . $m[1] . ( '' !== $hash ? '/' . $hash : '' ),
			'embed'    => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1' . ( '' !== $hash ? '&h=' . $hash : '' ),
			'label'    => 'Vimeo',
		);
	}
	return null;
}

/**
 * Comprueba un adjunto como vídeo del producto: tipo MIME permitido, tamaño y que la persona pueda usarlo (el
 * vendedor solo los suyos; quien gestiona la tienda, cualquiera).
 *
 * @param int $attachment_id Adjunto.
 * @param int $user_id       Quien guarda (0 = usuaria actual).
 * @return string Vacío si vale; si no, el motivo en español.
 */
function islabeya_video_file_error( $attachment_id, $user_id = 0 ) {
	$attachment_id = (int) $attachment_id;
	$user_id       = $user_id ? (int) $user_id : get_current_user_id();
	if ( 'attachment' !== get_post_type( $attachment_id ) || ! in_array( get_post_mime_type( $attachment_id ), ISLABEYA_VIDEO_MIMES, true ) ) {
		return __( 'Solo se admiten vídeos MP4 o WebM.', 'temaislabeya' );
	}
	if ( ! user_can( $user_id, 'manage_woocommerce' ) && (int) get_post_field( 'post_author', $attachment_id ) !== $user_id ) {
		return __( 'Ese vídeo no es tuyo: sube uno desde tu cuenta.', 'temaislabeya' );
	}
	$file = get_attached_file( $attachment_id );
	if ( ! $file || ! is_readable( $file ) ) {
		return __( 'No se encuentra el archivo del vídeo.', 'temaislabeya' );
	}
	if ( filesize( $file ) > ISLABEYA_VIDEO_MAX_BYTES ) {
		return __( 'El vídeo pesa más de 64 MB. Comprímelo o usa un enlace de YouTube o Vimeo.', 'temaislabeya' );
	}
	return '';
}

/**
 * Valida y normaliza lo enviado por un formulario. No guarda nada.
 *
 * @param string|array $ids_raw  Ids de adjuntos (lista separada por comas o arreglo).
 * @param string|array $urls_raw Enlaces.
 * @param int          $user_id  Quien guarda (0 = usuaria actual).
 * @return array{ids:int[],urls:string[],errors:string[]}
 */
function islabeya_videos_sanitize( $ids_raw, $urls_raw, $user_id = 0 ) {
	$errors = array();
	$ids    = array();
	$urls   = array();
	$ids_in = is_array( $ids_raw ) ? $ids_raw : explode( ',', (string) $ids_raw );
	foreach ( $ids_in as $id ) {
		$id = ctype_digit( trim( (string) $id ) ) ? absint( $id ) : 0; // Solo dígitos: «-5» no se convierte en 5.
		if ( ! $id || in_array( $id, $ids, true ) ) {
			continue;
		}
		$why = islabeya_video_file_error( $id, $user_id );
		if ( '' === $why ) {
			$ids[] = $id;
		} else {
			$errors[] = $why;
		}
	}
	foreach ( (array) $urls_raw as $raw ) {
		$raw = is_string( $raw ) ? trim( sanitize_text_field( $raw ) ) : '';
		if ( '' === $raw ) {
			continue;
		}
		$v = islabeya_video_parse_url( $raw );
		if ( ! $v ) {
			/* translators: %s: enlace escrito. */
			$errors[] = sprintf( __( 'El enlace «%s» no es de YouTube ni de Vimeo.', 'temaislabeya' ), mb_substr( $raw, 0, 60 ) );
		} elseif ( ! in_array( $v['url'], $urls, true ) ) {
			$urls[] = $v['url'];
		}
	}
	if ( count( $ids ) + count( $urls ) > ISLABEYA_VIDEO_MAX ) {
		/* translators: %d: máximo de vídeos. */
		$errors[] = sprintf( __( 'Puedes añadir hasta %d vídeos por producto.', 'temaislabeya' ), ISLABEYA_VIDEO_MAX );
	}
	return array(
		'ids'    => $ids,
		'urls'   => $urls,
		'errors' => array_values( array_unique( $errors ) ),
	);
}

/**
 * Guarda los vídeos ya validados (listas vacías = se borran). No comprueba permisos: lo hace quien llama.
 *
 * @param int      $product_id Producto.
 * @param int[]    $ids        Adjuntos.
 * @param string[] $urls       Enlaces canónicos.
 */
function islabeya_videos_store( $product_id, array $ids, array $urls ) {
	if ( $ids ) {
		update_post_meta( $product_id, ISLABEYA_VIDEO_META_IDS, implode( ',', array_map( 'absint', $ids ) ) );
	} else {
		delete_post_meta( $product_id, ISLABEYA_VIDEO_META_IDS );
	}
	if ( $urls ) {
		update_post_meta( $product_id, ISLABEYA_VIDEO_META_URLS, array_values( $urls ) );
	} else {
		delete_post_meta( $product_id, ISLABEYA_VIDEO_META_URLS );
	}
}

/**
 * Vídeos de un producto listos para pintar (archivos primero, luego enlaces; máximo 3). Descarta lo que ya no vale
 * (adjunto borrado o de otro tipo, enlace corrupto).
 *
 * @param WC_Product $product Producto (una variación usa los de su padre).
 * @return array<int,array{kind:string,label:string,src:string,mime:string,embed:string,url:string,id:int}>
 */
function islabeya_product_videos( $product ) {
	$pid   = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$items = array();
	foreach ( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $pid, ISLABEYA_VIDEO_META_IDS, true ) ) ) ) as $id ) {
		$mime = get_post_mime_type( $id );
		$src  = in_array( $mime, ISLABEYA_VIDEO_MIMES, true ) ? wp_get_attachment_url( $id ) : '';
		if ( $src ) {
			$items[] = array(
				'kind'  => 'file',
				'label' => '',
				'src'   => $src,
				'mime'  => $mime,
				'embed' => '',
				'url'   => $src,
				'id'    => $id,
			);
		}
	}
	$urls = get_post_meta( $pid, ISLABEYA_VIDEO_META_URLS, true );
	foreach ( is_array( $urls ) ? $urls : array() as $url ) {
		$v = islabeya_video_parse_url( $url );
		if ( $v ) {
			$items[] = array(
				'kind'  => $v['provider'],
				'label' => $v['label'],
				'src'   => '',
				'mime'  => '',
				'embed' => $v['embed'],
				'url'   => $v['url'],
				'id'    => 0,
			);
		}
	}
	return array_slice( $items, 0, ISLABEYA_VIDEO_MAX );
}

/**
 * VideoObject para los archivos del producto (los enlaces de YouTube/Vimeo no traen fecha de subida, que Google exige:
 * sin datos suficientes no se declara nada). Va dentro del Product, sin añadir tipos sueltos al grafo de Yoast.
 *
 * @param WC_Product $product Producto.
 * @return array[]
 */
function islabeya_videos_schema( $product ) {
	$thumb = $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'full' ) : '';
	$desc  = wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() );
	$out   = array();
	foreach ( islabeya_product_videos( $product ) as $n => $v ) {
		if ( 'file' !== $v['kind'] || ! $thumb || '' === trim( $desc ) ) {
			continue;
		}
		$out[] = array(
			'@type'        => 'VideoObject',
			/* translators: 1: nombre del producto, 2: número de vídeo. */
			'name'         => sprintf( __( '%1$s, vídeo %2$d', 'temaislabeya' ), $product->get_name(), $n + 1 ),
			'description'  => mb_substr( $desc, 0, 300 ),
			'thumbnailUrl' => $thumb,
			'uploadDate'   => mysql2date( 'c', get_post_field( 'post_date_gmt', $v['id'] ), false ),
			'contentUrl'   => $v['src'],
		);
	}
	return $out;
}

/*
 * ---------- Campo de edición (editor de WooCommerce y formulario de Dokan) ----------
 */

/**
 * Lo enviado en la última petición (para repintar el campo tras un error), o null.
 *
 * @return array{ids:string,urls:string[]}|null
 */
function islabeya_videos_posted() {
	// phpcs:disable WordPress.Security.NonceVerification -- solo repinta lo escrito; quien guarda verifica el nonce.
	if ( empty( $_POST['islabeya_videos_sent'] ) ) {
		return null;
	}
	$urls = isset( $_POST['islabeya_video_urls'] ) && is_array( $_POST['islabeya_video_urls'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['islabeya_video_urls'] ) ) : array();
	$ids  = isset( $_POST['islabeya_video_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['islabeya_video_ids'] ) ) : '';
	// phpcs:enable
	return array(
		'ids'  => $ids,
		'urls' => $urls,
	);
}

/**
 * Campo «Vídeos del producto»: archivos de la biblioteca (selector de medios) y tres casillas de enlace.
 *
 * @param int $post_id Producto (0 = nuevo).
 */
function islabeya_videos_fields( $post_id ) {
	$posted = islabeya_videos_posted();
	$ids    = $posted ? $posted['ids'] : (string) get_post_meta( $post_id, ISLABEYA_VIDEO_META_IDS, true );
	$urls   = $posted ? $posted['urls'] : get_post_meta( $post_id, ISLABEYA_VIDEO_META_URLS, true );
	$urls   = array_pad( is_array( $urls ) ? array_values( $urls ) : array(), ISLABEYA_VIDEO_MAX, '' );
	$files  = array_filter( array_map( 'absint', explode( ',', $ids ) ) );
	?>
	<div class="islabeya-vid-edit" data-islabeya-vid-edit data-max="<?php echo (int) ISLABEYA_VIDEO_MAX; ?>">
		<input type="hidden" name="islabeya_videos_sent" value="1">
		<input type="hidden" name="islabeya_video_ids" value="<?php echo esc_attr( implode( ',', $files ) ); ?>" data-vid-ids>
		<p class="islabeya-vid-edit__help" id="islabeya-vid-help-<?php echo (int) $post_id; ?>">
			<?php
			/* translators: %d: máximo de vídeos. */
			echo esc_html( sprintf( __( 'Hasta %d vídeos en total. Sube un archivo MP4 o WebM (hasta 64 MB; mejor menos de 20 MB) o pega un enlace de YouTube o Vimeo. Se ven en la galería, tras las fotos.', 'temaislabeya' ), ISLABEYA_VIDEO_MAX ) );
			?>
		</p>
		<ul class="islabeya-vid-edit__files" data-vid-files>
			<?php foreach ( $files as $id ) : ?>
				<li data-id="<?php echo (int) $id; ?>">
					<span><?php echo esc_html( wp_basename( (string) get_attached_file( $id ) ) ); ?></span>
					<button type="button" class="islabeya-vid-edit__rm" data-vid-remove aria-label="<?php /* translators: %s: nombre del archivo. */ echo esc_attr( sprintf( __( 'Quitar el vídeo %s', 'temaislabeya' ), wp_basename( (string) get_attached_file( $id ) ) ) ); ?>"><?php esc_html_e( 'Quitar', 'temaislabeya' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
		<p><button type="button" class="islabeya-vid-edit__add button islabeya-btn islabeya-btn--secondary" data-vid-add aria-describedby="islabeya-vid-help-<?php echo (int) $post_id; ?>"><?php esc_html_e( 'Subir o elegir un vídeo', 'temaislabeya' ); ?></button></p>
		<?php foreach ( $urls as $n => $url ) : ?>
			<p class="islabeya-vid-edit__url">
				<label for="islabeya-vid-url-<?php echo (int) $post_id . '-' . (int) $n; ?>">
					<?php
					/* translators: %d: número de enlace. */
					echo esc_html( sprintf( __( 'Enlace de YouTube o Vimeo %d', 'temaislabeya' ), $n + 1 ) );
					?>
				</label>
				<input type="url" id="islabeya-vid-url-<?php echo (int) $post_id . '-' . (int) $n; ?>" name="islabeya_video_urls[]" value="<?php echo esc_attr( (string) $url ); ?>" maxlength="300" inputmode="url" autocomplete="off" placeholder="https://www.youtube.com/watch?v=…" data-vid-url>
			</p>
		<?php endforeach; ?>
		<p class="islabeya-vid-edit__msg" role="status" data-vid-msg></p>
	</div>
	<?php
}

/**
 * Hoja y script del campo, más el selector de medios de WordPress.
 */
function islabeya_videos_edit_assets() {
	$uri = get_template_directory_uri();
	wp_enqueue_media();
	wp_enqueue_style( 'islabeya-product-videos-edit', $uri . '/assets/css/product-videos-edit.css', array(), islabeya_asset_version( 'assets/css/product-videos-edit.css' ) );
	wp_enqueue_script( 'islabeya-product-videos-edit', $uri . '/assets/js/product-videos-edit.js', array(), islabeya_asset_version( 'assets/js/product-videos-edit.js' ), true );
	wp_localize_script(
		'islabeya-product-videos-edit',
		'islabeyaVidEdit',
		array(
			'title'  => __( 'Vídeo del producto', 'temaislabeya' ),
			'button' => __( 'Usar este vídeo', 'temaislabeya' ),
			'remove' => __( 'Quitar', 'temaislabeya' ),
			/* translators: %s: nombre del archivo. */
			'removeLabel' => __( 'Quitar el vídeo %s', 'temaislabeya' ),
			'maxMsg'      => sprintf(
				/* translators: %d: máximo de vídeos. */
				__( 'Puedes añadir hasta %d vídeos por producto.', 'temaislabeya' ),
				ISLABEYA_VIDEO_MAX
			),
			'typeMsg'     => __( 'Solo se admiten vídeos MP4 o WebM.', 'temaislabeya' ),
			'sizeMsg'     => __( 'El vídeo pesa más de 64 MB. Comprímelo o usa un enlace de YouTube o Vimeo.', 'temaislabeya' ),
			'maxBytes'    => ISLABEYA_VIDEO_MAX_BYTES,
		)
	);
}

/**
 * Editor de WooCommerce (administración): caja «Vídeos del producto».
 */
function islabeya_videos_metabox() {
	add_meta_box( 'islabeya-videos', __( 'Vídeos del producto', 'temaislabeya' ), 'islabeya_videos_metabox_render', 'product', 'normal', 'default' );
}
add_action( 'add_meta_boxes_product', 'islabeya_videos_metabox' );

/**
 * Contenido de la caja del editor de WooCommerce.
 *
 * @param WP_Post $post Producto.
 */
function islabeya_videos_metabox_render( $post ) {
	wp_nonce_field( 'islabeya_videos_save', 'islabeya_videos_nonce' );
	islabeya_videos_fields( (int) $post->ID );
}

/**
 * Hojas del editor de WooCommerce.
 *
 * @param string $hook Pantalla de administración.
 */
function islabeya_videos_admin_assets( $hook ) {
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'product' === get_post_type() ) {
		islabeya_videos_edit_assets();
	}
}
add_action( 'admin_enqueue_scripts', 'islabeya_videos_admin_assets' );

/**
 * Guarda desde el editor de WooCommerce: nonce y permiso de edición del producto; con errores no guarda y avisa.
 *
 * @param int $post_id Producto.
 */
function islabeya_videos_admin_save( $post_id ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- el nonce se comprueba en la línea siguiente.
	if ( ! isset( $_POST['islabeya_videos_nonce'], $_POST['islabeya_videos_sent'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['islabeya_videos_nonce'] ) ), 'islabeya_videos_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$posted = islabeya_videos_posted();
	// phpcs:enable
	$res = islabeya_videos_sanitize( $posted['ids'], $posted['urls'] );
	if ( $res['errors'] ) {
		foreach ( $res['errors'] as $msg ) {
			/* translators: %s: motivo. */
			WC_Admin_Meta_Boxes::add_error( sprintf( __( 'Vídeos del producto: %s', 'temaislabeya' ), $msg ) );
		}
		return;
	}
	islabeya_videos_store( $post_id, $res['ids'], $res['urls'] );
}
add_action( 'woocommerce_process_product_meta', 'islabeya_videos_admin_save' );

/*
 * ---------- Formulario de producto de Dokan ----------
 */

/**
 * Tarjeta «Vídeos» del formulario de producto del vendedor (bajo «Imágenes»).
 *
 * @param int $post_id Producto (0 = nuevo).
 */
function islabeya_prod_videos_card( $post_id ) {
	?>
	<section class="islabeya-prod-card islabeya-prod-videos" aria-labelledby="islabeya-prod-videos-title">
		<h2 class="islabeya-prod-card__title" id="islabeya-prod-videos-title"><?php esc_html_e( 'Vídeos del producto', 'temaislabeya' ); ?></h2>
		<?php islabeya_videos_fields( (int) $post_id ); ?>
	</section>
	<?php
}

/**
 * Carga el selector de medios y el script del campo en el formulario de producto de Dokan.
 */
function islabeya_videos_dokan_assets() {
	if ( function_exists( 'islabeya_prod_screen' ) && in_array( islabeya_prod_screen(), array( 'new', 'edit' ), true ) ) {
		islabeya_videos_edit_assets();
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_videos_dokan_assets', 104 );

/**
 * Valida los vídeos antes de que Dokan guarde el producto: con errores Dokan no guarda y los enseña.
 *
 * @param array $errors Errores de Dokan.
 * @return array
 */
function islabeya_videos_dokan_validate( $errors ) {
	$posted = islabeya_videos_posted();
	if ( ! $posted ) {
		return $errors;
	}
	foreach ( islabeya_videos_sanitize( $posted['ids'], $posted['urls'] )['errors'] as $msg ) {
		/* translators: %s: motivo. */
		$errors[] = sprintf( __( 'Vídeos: %s', 'temaislabeya' ), $msg );
	}
	return $errors;
}
add_filter( 'dokan_can_edit_product', 'islabeya_videos_dokan_validate', 21 );

/**
 * Guarda los vídeos del producto de Dokan: solo el dueño del producto y solo si el formulario los envió (sin el
 * marcador, otro formulario o un envío antiguo, no se tocan).
 *
 * @param int $product_id Producto.
 */
function islabeya_videos_dokan_save( $product_id ) {
	$posted = islabeya_videos_posted();
	if ( ! $posted || ! function_exists( 'dokan_is_product_author' ) || ! dokan_is_product_author( $product_id ) ) {
		return;
	}
	$res = islabeya_videos_sanitize( $posted['ids'], $posted['urls'] );
	if ( ! $res['errors'] ) {
		islabeya_videos_store( $product_id, $res['ids'], $res['urls'] );
	}
}
add_action( 'dokan_new_product_added', 'islabeya_videos_dokan_save', 26 );
add_action( 'dokan_product_updated', 'islabeya_videos_dokan_save', 26 );
