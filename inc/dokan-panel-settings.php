<?php
/**
 * Panel del vendedor de Dokan (WP-H4): ajustes de la tienda y métodos de cobro con el estilo del tema.
 *
 * Aquí solo hay lo que comparten las plantillas `dokan/settings/*`: encolado de la hoja y el script propios (solo en
 * esas pantallas), validación en el servidor de lo que el formulario nuevo envía de más (teléfono con prefijo,
 * provincia y municipio, horario, imágenes), textos en español de lo que Dokan genera y la «Zona de riesgo». El
 * guardado es el de Dokan sin tocar: mismos campos, nonce (`dokan_store_settings_nonce`, `dokan_payment_settings_nonce`)
 * y la petición AJAX `dokan_settings`.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Es una pantalla de ajustes (tienda o cobros) del panel con la estructura del tema?
 *
 * @return bool
 */
function islabeya_set_is_screen() {
	return function_exists( 'islabeya_dokan_shell_enabled' ) && islabeya_dokan_shell_enabled() && false !== get_query_var( 'settings', false );
}

/**
 * Hoja y script de ajustes: solo en esas pantallas, después de los del panel (H1).
 */
function islabeya_set_assets() {
	if ( ! islabeya_set_is_screen() ) {
		return;
	}
	$uri = get_template_directory_uri();
	islabeya_enqueue_select();
	// Estilos del estado de la tienda y del botón «Dejar de vender» (WP-V): solo usan tokens.
	wp_enqueue_style( 'islabeya-account-seller', $uri . '/assets/css/account-seller.css', array(), islabeya_asset_version( 'assets/css/account-seller.css' ) );
	wp_enqueue_style( 'islabeya-dokan-settings', $uri . '/assets/css/dokan-settings.css', array( 'islabeya-dokan-dashboard', 'islabeya-select', 'islabeya-account-seller' ), islabeya_asset_version( 'assets/css/dokan-settings.css' ) );
	wp_enqueue_script(
		'islabeya-dokan-settings',
		$uri . '/assets/js/dokan-settings.js',
		array( 'islabeya-core', 'jquery' ),
		islabeya_asset_version( 'assets/js/dokan-settings.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'islabeya-dokan-settings',
		'islabeyaSettings',
		array(
			'ajax'          => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'islabeya_upload_image' ),
			'maxBytes'      => ISLABEYA_IMG_MAX_BYTES,
			'minSide'       => ISLABEYA_IMG_SIZE,
			'saved'         => __( 'Ajustes guardados', 'temaislabeya' ),
			'savedLong'     => __( 'Tus ajustes se han guardado.', 'temaislabeya' ),
			'failed'        => __( 'No se pudo guardar. Revisa los avisos e inténtalo de nuevo.', 'temaislabeya' ),
			'requestFailed' => __( 'No pudimos guardar los cambios. Revisa tu conexión e inténtalo de nuevo.', 'temaislabeya' ),
			'logoDone'      => __( 'Logo actualizado', 'temaislabeya' ),
			'bannerDone'    => __( 'Banner actualizado', 'temaislabeya' ),
			'imageRemoved'  => __( 'Imagen quitada', 'temaislabeya' ),
			'imageType'     => islabeya_image_error_info( 'type' )[0],
			'imageSize'     => islabeya_image_error_info( 'size' )[0],
			'imageFail'     => islabeya_image_error_info( 'process' )[0],
			/* translators: %d: píxeles. */
			'imageSmall'    => sprintf( __( 'La imagen es muy pequeña: usa una de al menos %d píxeles de lado.', 'temaislabeya' ), ISLABEYA_IMG_SIZE ),
			'nameEmpty'     => __( 'Ingresa el nombre de tu tienda.', 'temaislabeya' ),
			/* translators: %d: máximo de caracteres. */
			'nameLong'      => sprintf( __( 'El nombre de la tienda puede tener hasta %d caracteres.', 'temaislabeya' ), ISLABEYA_STORE_NAME_MAX ),
			'phoneInvalid'  => __( 'Escribe un teléfono válido con su prefijo.', 'temaislabeya' ),
			'cityNeedsProv' => __( 'Elige primero la provincia.', 'temaislabeya' ),
			'cityEmpty'     => __( 'Elige el municipio.', 'temaislabeya' ),
			'tncEmpty'      => __( 'Escribe los términos y condiciones o desmarca la casilla.', 'temaislabeya' ),
			/* translators: %s: día de la semana. */
			'timeEmpty'     => __( '%s: indica la hora de apertura y la de cierre.', 'temaislabeya' ),
			/* translators: %s: día de la semana. */
			'timeOrder'     => __( '%s: la hora de cierre debe ser posterior a la de apertura.', 'temaislabeya' ),
			'required'      => __( 'Completa este campo.', 'temaislabeya' ),
			'emailInvalid'  => __( 'Escribe un correo válido.', 'temaislabeya' ),
			'summary'       => __( 'Revisa estos campos:', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_set_assets', 102 );

/**
 * Los ajustes llevan datos de cobro: nunca en cachés compartidas.
 */
function islabeya_set_no_cache() {
	if ( islabeya_set_is_screen() ) {
		nocache_headers();
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- constante que leen los plugins de caché.
		}
	}
}
add_action( 'template_redirect', 'islabeya_set_no_cache', 5 );

/**
 * El campo «Tipo de tienda» (inc/store-type.php) se pinta dentro de la tarjeta de datos, con el diseño del tema: se
 * quita su salida por defecto (el guardado, `dokan_store_profile_saved`, sigue igual).
 */
function islabeya_set_replace_store_type_field() {
	remove_action( 'dokan_settings_after_store_name', 'islabeya_store_type_dashboard_field' );
}
add_action( 'init', 'islabeya_set_replace_store_type_field', 20 );

/**
 * Título de la pantalla de ajustes (el panel lo usa como único h1).
 *
 * @param string $fallback Título que traía Dokan.
 * @return string
 */
function islabeya_set_heading( $fallback ) {
	$slug = (string) get_query_var( 'settings', '' );
	if ( 'store' === $slug ) {
		return __( 'Ajustes de la tienda', 'temaislabeya' );
	}
	if ( 'payment' === $slug ) {
		return __( 'Métodos de cobro', 'temaislabeya' );
	}
	if ( 0 === strpos( $slug, 'payment-manage-bank' ) ) {
		return __( 'Cuenta bancaria', 'temaislabeya' );
	}
	if ( 0 === strpos( $slug, 'payment-manage-paypal' ) ) {
		return __( 'PayPal', 'temaislabeya' );
	}
	return $fallback;
}

/**
 * Dirección de la pantalla de ajustes de la tienda (a donde vuelven «Dejar de vender» y «Reactivar»).
 *
 * @return string
 */
function islabeya_set_store_url() {
	return dokan_get_navigation_url( 'settings/store' );
}

/**
 * Campos de dirección que Dokan pide o no (mismo filtro que `dokan_seller_address_fields()`).
 *
 * @return array<string,array{required:int}>
 */
function islabeya_set_address_fields() {
	return apply_filters(
		'dokan_seller_address_fields', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
		array(
			'street_1' => array( 'required' => 0 ),
			'street_2' => array( 'required' => 0 ),
			'city'     => array( 'required' => 0 ),
			'zip'      => array( 'required' => 0 ),
			'country'  => array( 'required' => 1 ),
			'state'    => array( 'required' => 0 ),
		)
	);
}

/**
 * Validación del formulario de la tienda en el servidor, antes de que Dokan guarde (filtro de Dokan
 * `dokan_store_form_validation_error`). Dokan solo comprueba el nombre si llega su botón de envío, y por AJAX no llega:
 * aquí se exige siempre. También construye el teléfono E.164 con prefijo y fija el país (solo Cuba).
 *
 * @param bool|WP_Error $result Resultado de la validación de Dokan.
 * @return bool|WP_Error
 */
function islabeya_set_validate_store( $result ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Dokan verificó el nonce antes de este filtro.
	$error = is_wp_error( $result ) ? $result : new WP_Error();
	$user  = get_current_user_id();
	$info  = (array) get_user_meta( dokan_get_current_user_id(), 'dokan_profile_settings', true );
	$post  = static function ( $key ) {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
	};

	$name = $post( 'dokan_store_name' );
	$msg  = islabeya_store_name_error( $name );
	if ( '' !== $msg ) {
		$error->remove( 'dokan_name' );
		$error->add( 'dokan_name', $msg );
	}

	if ( isset( $_POST['islabeya_phone_national'] ) ) {
		$national = $post( 'islabeya_phone_national' );
		$phone    = '' === $national ? '' : islabeya_phone_e164( $post( 'islabeya_phone_country' ), $national );
		if ( '' !== $national && '' === $phone ) {
			$error->add( 'dokan_phone', __( 'Escribe un teléfono válido con su prefijo.', 'temaislabeya' ) );
		}
		$_POST['setting_phone'] = $phone;
	}

	if ( isset( $_POST['dokan_address'] ) && is_array( $_POST['dokan_address'] ) ) {
		$fields = islabeya_set_address_fields();
		if ( isset( $_POST['dokan_address']['country'] ) ) {
			$_POST['dokan_address']['country'] = 'CU'; // La tienda solo opera en Cuba.
		}
		$state = isset( $_POST['dokan_address']['state'] ) && is_string( $_POST['dokan_address']['state'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dokan_address']['state'] ) ) ) : '';
		$city  = isset( $_POST['dokan_address']['city'] ) && is_string( $_POST['dokan_address']['city'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dokan_address']['city'] ) ) ) : '';
		$prov  = '' !== $state ? islabeya_checkout_provincia_term( $state ) : null;
		if ( '' !== $state && ! $prov ) {
			$error->add( 'dokan_state', __( 'Elige una provincia de la lista.', 'temaislabeya' ) );
		} elseif ( $prov ) {
			$_POST['dokan_address']['state'] = $prov->name; // Nombre canónico del catálogo.
		}
		if ( '' !== $city && '' === $state ) {
			$error->add( 'dokan_city', __( 'Elige primero la provincia.', 'temaislabeya' ) );
		} elseif ( '' !== $city && $prov ) {
			$town = islabeya_checkout_municipio_term( $state, $city );
			if ( $town ) {
				$_POST['dokan_address']['city'] = $town->name;
			} else {
				$error->add( 'dokan_city', __( 'Ese municipio no pertenece a la provincia elegida.', 'temaislabeya' ) );
			}
		}
		foreach ( array( 'street_1', 'city', 'zip', 'state' ) as $key ) {
			$value = isset( $_POST['dokan_address'][ $key ] ) && is_string( $_POST['dokan_address'][ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dokan_address'][ $key ] ) ) ) : '';
			if ( ! empty( $fields[ $key ]['required'] ) && '' === $value ) {
				$error->add( 'dokan_address_' . $key, __( 'Completa la dirección de la tienda.', 'temaislabeya' ) );
				break;
			}
		}
	}

	if ( 'yes' === $post( 'dokan_store_time_enabled' ) ) {
		foreach ( dokan_get_translated_days() as $day => $label ) {
			$status = isset( $_POST[ $day ]['working_status'] ) && is_string( $_POST[ $day ]['working_status'] ) ? sanitize_key( wp_unslash( $_POST[ $day ]['working_status'] ) ) : 'close';
			if ( 'open' !== $status ) {
				continue;
			}
			$open  = isset( $_POST['opening_time'][ $day ] ) && is_string( $_POST['opening_time'][ $day ] ) ? trim( sanitize_text_field( wp_unslash( $_POST['opening_time'][ $day ] ) ) ) : '';
			$close = isset( $_POST['closing_time'][ $day ] ) && is_string( $_POST['closing_time'][ $day ] ) ? trim( sanitize_text_field( wp_unslash( $_POST['closing_time'][ $day ] ) ) ) : '';
			$valid = '/^\d{1,2}:\d{2}\s?(am|pm)$/i';
			if ( ! preg_match( $valid, $open ) || ! preg_match( $valid, $close ) ) {
				/* translators: %s: día de la semana. */
				$error->add( 'dokan_time_' . $day, sprintf( __( '%s: indica la hora de apertura y la de cierre.', 'temaislabeya' ), $label ) );
			} elseif ( dokan_get_timestamp( $open ) >= dokan_get_timestamp( $close ) ) {
				/* translators: %s: día de la semana. */
				$error->add( 'dokan_time_' . $day, sprintf( __( '%s: la hora de cierre debe ser posterior a la de apertura.', 'temaislabeya' ), $label ) );
			}
		}
	}

	if ( 'on' === $post( 'dokan_store_tnc_enable' ) ) {
		$tnc = isset( $_POST['dokan_store_tnc'] ) && is_string( $_POST['dokan_store_tnc'] ) ? wp_strip_all_tags( wp_unslash( $_POST['dokan_store_tnc'] ) ) : '';
		if ( '' === trim( $tnc ) ) {
			$error->remove( 'dokan_tnc_content' );
			$error->add( 'dokan_tnc_content', __( 'Escribe los términos y condiciones o desmarca la casilla.', 'temaislabeya' ) );
		}
	}

	// Logo y banner: solo una imagen de la propia tienda (o la que ya tiene), no el adjunto de otra persona.
	foreach ( array(
		'dokan_gravatar' => 'gravatar',
		'dokan_banner'   => 'banner',
	) as $field => $key ) {
		$id = isset( $_POST[ $field ] ) ? absint( $_POST[ $field ] ) : 0;
		if ( $id && (int) ( $info[ $key ] ?? 0 ) !== $id && (int) get_post_field( 'post_author', $id ) !== $user ) {
			$error->add( 'dokan_image', __( 'Esa imagen no es de tu tienda. Súbela de nuevo.', 'temaislabeya' ) );
			break;
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	return $error->has_errors() ? $error : $result;
}
add_filter( 'dokan_store_form_validation_error', 'islabeya_set_validate_store', 20 );

/**
 * Textos de Dokan Lite que su traducción al español no cubre: errores y avisos de estas pantallas y de la petición
 * AJAX que las guarda.
 *
 * @param string $translation Traducción.
 * @param string $text        Texto original.
 * @param string $domain      Dominio.
 * @return string
 */
function islabeya_set_gettext( $translation, $text, $domain ) {
	static $map = null;
	if ( 'dokan-lite' !== $domain ) {
		return $translation;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- solo decide si traducir.
	$saving = wp_doing_ajax() && isset( $_POST['action'] ) && 'dokan_settings' === $_POST['action'];
	if ( ! $saving && ! islabeya_set_is_screen() ) {
		return $translation;
	}
	if ( null === $map ) {
		$map = array(
			'Your information has been saved successfully' => __( 'Tus ajustes se han guardado.', 'temaislabeya' ),
			'Are you cheating?'                            => __( 'No pudimos comprobar tu sesión. Recarga la página e inténtalo de nuevo.', 'temaislabeya' ),
			'Invalid email'                                => __( 'Escribe un correo válido.', 'temaislabeya' ),
			'Invalid Account Type'                         => __( 'Elige un tipo de cuenta válido.', 'temaislabeya' ),
			'You must attest that the bank account is yours.' => __( 'Confirma que la cuenta bancaria es tuya.', 'temaislabeya' ),
			'Store name required'                          => __( 'Ingresa el nombre de tu tienda.', 'temaislabeya' ),
			'You have no permission to view this page'     => __( 'No tienes permiso para ver esta página.', 'temaislabeya' ),
			'No withdraw method is available. Please contact site admin.' => __( 'No hay ningún método de cobro disponible. Escríbenos y lo revisamos contigo.', 'temaislabeya' ),
			'Invalid withdraw method. Please contact site admin' => __( 'Ese método de cobro no es válido o no está activo.', 'temaislabeya' ),
			'E-mail'                                       => __( 'Correo', 'temaislabeya' ),
			'Disconnect'                                   => __( 'Desconectar', 'temaislabeya' ),
			'No information found.'                        => __( 'Sin datos todavía.', 'temaislabeya' ),
		);
	}
	return $map[ $text ] ?? $translation;
}
add_filter( 'gettext', 'islabeya_set_gettext', 20, 3 );

/**
 * Los avisos de ayuda de Dokan en cobros los pinta la plantilla del tema (con su propio texto).
 *
 * @param string $text Texto de ayuda.
 * @return string
 */
function islabeya_set_help_text( $text ) {
	return islabeya_set_is_screen() ? '' : $text;
}
add_filter( 'dokan_dashboard_settings_helper_text', 'islabeya_set_help_text' );

/**
 * Etiquetas, ayudas y mensajes de la cuenta bancaria en español (Dokan los trae en inglés).
 *
 * @param array $fields Campos con etiqueta y texto de ayuda.
 * @return array
 */
function islabeya_set_bank_placeholders( $fields ) {
	$es = array(
		'ac_name'        => array(
			'label'       => __( 'Titular de la cuenta', 'temaislabeya' ),
			'placeholder' => __( 'Nombre como figura en el banco', 'temaislabeya' ),
		),
		'ac_type'        => array(
			'label'       => __( 'Tipo de cuenta', 'temaislabeya' ),
			'placeholder' => '',
		),
		'ac_number'      => array(
			'label'       => __( 'Número de cuenta', 'temaislabeya' ),
			'placeholder' => '',
		),
		'routing_number' => array(
			'label'       => __( 'Código de enrutamiento', 'temaislabeya' ),
			'placeholder' => '',
		),
		'bank_name'      => array(
			'label'       => __( 'Nombre del banco', 'temaislabeya' ),
			'placeholder' => '',
		),
		'bank_addr'      => array(
			'label'       => __( 'Dirección del banco', 'temaislabeya' ),
			'placeholder' => '',
		),
		'iban'           => array(
			'label'       => __( 'IBAN', 'temaislabeya' ),
			'placeholder' => '',
		),
		'swift'          => array(
			'label'       => __( 'Código SWIFT', 'temaislabeya' ),
			'placeholder' => '',
		),
		'declaration'    => array(
			'label'       => __( 'Declaro que soy titular de esta cuenta y que estoy autorizado a usarla.', 'temaislabeya' ),
			'placeholder' => '',
		),
		'form_caution'   => array(
			'label'       => __( 'Revisa bien los datos de la cuenta', 'temaislabeya' ),
			'placeholder' => __( 'Un nombre o un número incorrectos pueden retrasar tus cobros y generar comisiones.', 'temaislabeya' ),
		),
	);
	foreach ( $es as $key => $texts ) {
		$fields[ $key ] = isset( $fields[ $key ] ) ? array_merge( $fields[ $key ], $texts ) : $texts;
	}
	return $fields;
}
add_filter( 'dokan_bank_payment_fields_placeholders', 'islabeya_set_bank_placeholders' );

/**
 * Mensajes de «campo obligatorio» de la cuenta bancaria en español.
 *
 * @param array $fields Campo => mensaje.
 * @return array
 */
function islabeya_set_bank_required( $fields ) {
	$es = array(
		'ac_name'        => __( 'Escribe el titular de la cuenta.', 'temaislabeya' ),
		'ac_type'        => __( 'Elige el tipo de cuenta.', 'temaislabeya' ),
		'ac_number'      => __( 'Escribe el número de cuenta.', 'temaislabeya' ),
		'routing_number' => __( 'Escribe el código de enrutamiento.', 'temaislabeya' ),
		'bank_name'      => __( 'Escribe el nombre del banco.', 'temaislabeya' ),
		'bank_addr'      => __( 'Escribe la dirección del banco.', 'temaislabeya' ),
		'iban'           => __( 'Escribe el IBAN.', 'temaislabeya' ),
		'swift'          => __( 'Escribe el código SWIFT.', 'temaislabeya' ),
	);
	foreach ( $fields as $key => $message ) {
		$fields[ $key ] = $es[ $key ] ?? $message;
	}
	return $fields;
}
add_filter( 'dokan_bank_payment_required_fields', 'islabeya_set_bank_required', 20 );

/**
 * Hora guardada por Dokan («9:00 am») a «09:00» para el campo de hora; '' si no hay.
 *
 * @param string $day  Clave del día (monday…).
 * @param string $type opening_time|closing_time.
 * @return string
 */
function islabeya_set_time_value( $day, $type ) {
	$value = dokan_get_store_times( $day, $type );
	return '' === $value ? '' : (string) dokan_convert_date_format( $value, 'g:i a', 'H:i' );
}

/**
 * Mensaje de las acciones de la «Zona de riesgo» tras volver del servidor (`?guardado=`).
 *
 * @return string
 */
function islabeya_set_flash_text() {
	$code  = isset( $_GET['guardado'] ) && is_string( $_GET['guardado'] ) ? sanitize_key( wp_unslash( $_GET['guardado'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige un texto.
	$texts = array(
		'baja'       => __( 'Dejaste de vender. Tu tienda y tus productos ya no se ven en IslaBeya; no hemos borrado nada.', 'temaislabeya' ),
		'reactivada' => __( 'Tu tienda vuelve a estar activa y tus productos se han restaurado.', 'temaislabeya' ),
		'solicitud'  => __( 'Hemos enviado tu solicitud. Un administrador revisará tu tienda y te avisaremos por correo.', 'temaislabeya' ),
	);
	return $texts[ $code ] ?? '';
}

/**
 * «Zona de riesgo» al final de los ajustes de la tienda: estado de la tienda y, según el estado, «Dejar de vender» o
 * «Reactivar mi tienda». La lógica (pedidos abiertos, productos, diálogo de confirmación, endpoints y nonces) es la de
 * WP-V (inc/seller-conversion.php).
 */
function islabeya_set_risk_zone() {
	$user_id = get_current_user_id();
	$status  = islabeya_seller_status( $user_id );
	if ( ! in_array( $status, array( 'active', 'stopped', 'pending', 'disabled' ), true ) ) {
		return; // Administración y personal de tienda no gestionan el estado de la tienda.
	}
	$info  = islabeya_seller_status_info( $status );
	$flash = islabeya_set_flash_text();
	$alert = islabeya_seller_error_alert();
	?>
	<section class="islabeya-set-card islabeya-set-risk" id="zona-de-riesgo" aria-labelledby="islabeya-set-risk-title">
		<div class="islabeya-set-card__head">
			<h2 class="islabeya-set-card__title" id="islabeya-set-risk-title"><?php esc_html_e( 'Zona de riesgo', 'temaislabeya' ); ?></h2>
			<p class="islabeya-set-card__lead"><?php esc_html_e( 'Acciones que cambian si tu tienda se ve en IslaBeya. No borran nada.', 'temaislabeya' ); ?></p>
		</div>
		<?php if ( $flash ) : ?>
			<p class="islabeya-set-flash" role="status"><?php islabeya_icon( 'circle-check' ); ?><span><?php echo esc_html( $flash ); ?></span></p>
		<?php endif; ?>
		<?php if ( $alert ) : ?>
			<p class="islabeya-set-flash islabeya-set-flash--error" role="alert"><?php islabeya_icon( 'triangle-exclamation' ); ?><span><strong><?php echo esc_html( $alert['title'] ); ?>.</strong> <?php echo esc_html( $alert['text'] ); ?></span></p>
		<?php endif; ?>
		<div class="islabeya-seller__status islabeya-seller__status--<?php echo esc_attr( $info['tone'] ); ?>">
			<span class="islabeya-seller__icon"><?php islabeya_icon( $info['icon'] ); ?></span>
			<div class="islabeya-seller__body">
				<p class="islabeya-seller__label"><span class="islabeya-sr-only"><?php esc_html_e( 'Estado de la tienda:', 'temaislabeya' ); ?> </span><?php echo esc_html( $info['label'] ); ?></p>
				<p class="islabeya-seller__text"><?php echo esc_html( $info['text'] ); ?></p>
			</div>
		</div>

		<?php if ( 'active' === $status ) : ?>
			<h3 class="islabeya-set-risk__title"><?php esc_html_e( 'Dejar de vender', 'temaislabeya' ); ?></h3>
			<p class="islabeya-set-risk__text"><?php esc_html_e( 'Si ya no quieres vender, desactiva tu tienda. Esto es lo que pasa:', 'temaislabeya' ); ?></p>
			<ul class="islabeya-seller__list">
				<li><?php esc_html_e( 'Productos: tu tienda y tus productos dejan de verse en IslaBeya. Pasan a borrador y no se borran; se restauran si vuelves a vender.', 'temaislabeya' ); ?></li>
				<li><?php esc_html_e( 'Pedidos: solo puedes dejar de vender cuando no tengas pedidos sin completar. Los pedidos terminados y tu historial se conservan.', 'temaislabeya' ); ?></li>
				<li><?php esc_html_e( 'Tu cuenta y tus compras siguen igual. Puedes reactivar la tienda cuando quieras desde aquí.', 'temaislabeya' ); ?></li>
			</ul>
			<?php islabeya_seller_stop_button( array( 'redirect' => islabeya_set_store_url() . '#zona-de-riesgo' ) ); ?>
		<?php elseif ( 'stopped' === $status ) : ?>
			<h3 class="islabeya-set-risk__title"><?php esc_html_e( 'Reactivar mi tienda', 'temaislabeya' ); ?></h3>
			<form class="islabeya-seller__stop" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<p class="islabeya-set-risk__text">
					<?php
					echo esc_html(
						islabeya_seller_needs_approval()
							? __( 'Un administrador revisará tu tienda antes de activarla. Tus productos volverán a publicarse cuando la aprueben.', 'temaislabeya' )
							: __( 'Tu tienda se activa al momento y tus productos vuelven a publicarse tal como estaban.', 'temaislabeya' )
					);
					?>
				</p>
				<input type="hidden" name="action" value="islabeya_resume_selling">
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( islabeya_set_store_url() . '#zona-de-riesgo' ); ?>">
				<?php wp_nonce_field( 'islabeya_resume_selling', 'islabeya_seller_nonce' ); ?>
				<button type="submit" class="islabeya-btn"><?php esc_html_e( 'Reactivar mi tienda', 'temaislabeya' ); ?></button>
			</form>
		<?php else : ?>
			<p class="islabeya-set-risk__text"><a class="islabeya-auth__link" href="<?php echo esc_url( islabeya_seller_account_url() ); ?>"><?php esc_html_e( 'Ver el estado en Mi cuenta', 'temaislabeya' ); ?></a></p>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Campo de formulario de los ajustes: etiqueta visible, ayuda y error asociados por `aria-describedby`. El error lo
 * rellena y muestra dokan-settings.js; sin él el servidor valida igual.
 *
 * Argumentos: `id`, `name`, `label`, `value`, `type`, `required` (bool), `hint`, `maxlength`, `autocomplete`,
 * `inputmode`, `placeholder`, `class` (de la caja), `control` (HTML ya escapado de un select: sustituye al input).
 *
 * @param array $args Argumentos.
 */
function islabeya_set_field( $args ) {
	$a    = wp_parse_args(
		$args,
		array(
			'id'           => '',
			'name'         => '',
			'label'        => '',
			'value'        => '',
			'type'         => 'text',
			'required'     => false,
			'hint'         => '',
			'maxlength'    => 0,
			'autocomplete' => 'off',
			'inputmode'    => '',
			'placeholder'  => '',
			'class'        => '',
			'control'      => '',
		)
	);
	$desc = ( $a['hint'] ? $a['id'] . '-hint ' : '' ) . $a['id'] . '-err';
	?>
	<div class="islabeya-set-field <?php echo esc_attr( $a['class'] ); ?>">
		<label class="islabeya-label" for="<?php echo esc_attr( $a['id'] ); ?>">
			<?php echo esc_html( $a['label'] ); ?>
			<?php if ( $a['required'] ) : ?>
				<span class="islabeya-label__required" aria-hidden="true">*</span>
			<?php else : ?>
				<span class="islabeya-set-optional"><?php esc_html_e( '(opcional)', 'temaislabeya' ); ?></span>
			<?php endif; ?>
		</label>
		<?php if ( $a['control'] ) : ?>
			<?php echo $a['control']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de islabeya_select_html(), ya escapado. ?>
		<?php else : ?>
			<input class="islabeya-field" id="<?php echo esc_attr( $a['id'] ); ?>" name="<?php echo esc_attr( $a['name'] ); ?>" type="<?php echo esc_attr( $a['type'] ); ?>" value="<?php echo esc_attr( $a['value'] ); ?>" autocomplete="<?php echo esc_attr( $a['autocomplete'] ); ?>"<?php echo $a['maxlength'] ? ' maxlength="' . (int) $a['maxlength'] . '"' : ''; ?><?php echo $a['inputmode'] ? ' inputmode="' . esc_attr( $a['inputmode'] ) . '"' : ''; ?><?php echo $a['placeholder'] ? ' placeholder="' . esc_attr( $a['placeholder'] ) . '"' : ''; ?><?php echo $a['required'] ? ' aria-required="true"' : ''; ?> aria-describedby="<?php echo esc_attr( $desc ); ?>">
		<?php endif; ?>
		<?php if ( $a['hint'] ) : ?>
			<p class="islabeya-set-hint" id="<?php echo esc_attr( $a['id'] ); ?>-hint"><?php echo esc_html( $a['hint'] ); ?></p>
		<?php endif; ?>
		<p class="islabeya-field-error" id="<?php echo esc_attr( $a['id'] ); ?>-err" role="alert" hidden></p>
	</div>
	<?php
}
/**
 * Diálogo de confirmación del tema para desconectar un método de cobro: el texto lo pone el script.
 */
function islabeya_set_print_confirm_dialog() {
	if ( ! islabeya_set_is_screen() ) {
		return;
	}
	get_template_part(
		'template-parts/components/dialog',
		null,
		array(
			'id'        => 'islabeya-set-confirm',
			'icon'      => 'circle-exclamation',
			'icon_size' => 36,
			'title'     => __( 'Confirma la acción', 'temaislabeya' ),
			'text'      => __( '¿Quieres continuar?', 'temaislabeya' ),
			'actions'   => array(
				array(
					'label'   => __( 'Cancelar', 'temaislabeya' ),
					'variant' => 'secondary',
				),
				array(
					'label'   => __( 'Confirmar', 'temaislabeya' ),
					'variant' => 'danger',
					'value'   => 'confirm',
				),
			),
		)
	);
}
add_action( 'wp_footer', 'islabeya_set_print_confirm_dialog', 6 );