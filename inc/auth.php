<?php
/**
 * Pantallas de acceso (T051; RF-217, RF-218, RF-219): iniciar sesión, crear cuenta, recuperar contraseña,
 * «Revisa tu correo» y «Crea una contraseña nueva». Pantalla completa, sin cabecera ni pie del sitio.
 *
 * - Todo funciona sin JS: formularios POST normales con los nonces de WooCommerce; auth.js solo mejora.
 * - Los errores salen del servidor con los textos de la REF (app.html: submitLogin, submitRegister, emailErr).
 * - Recuperar contraseña da la misma respuesta exista o no la cuenta (no se enumeran usuarios).
 * - Comprador = `customer`; vendedor = flujo de Dokan (`woocommerce_new_customer_data` y `woocommerce_created_customer`).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * ¿Hay acceso con Google? Lo activa T056 (plugin de acceso social) con este filtro; sin plugin, no hay botón.
 *
 * @return bool
 */
function islabeya_social_login_enabled() {
	return (bool) apply_filters( 'islabeya_social_login_enabled', false );
}

/**
 * ¿Es una página de acceso (en cualquier estado de sesión)? Con la plantilla o con el slug.
 *
 * @return bool
 */
function islabeya_is_auth_page() {
	return ( function_exists( 'is_account_page' ) && is_account_page() )
		|| is_page( array( 'registro', 'lost-password' ) )
		|| is_page_template( array( 'page-registro.php', 'page-lost-password.php' ) );
}

/**
 * ¿Se pinta ahora una pantalla de acceso (visitante sin sesión)?
 *
 * @return bool
 */
function islabeya_is_auth_screen() {
	return ( ! is_user_logged_in() || islabeya_auth_state()['created'] ) && islabeya_is_auth_page();
}

/**
 * Dirección de cada pantalla de acceso.
 *
 * @param string $screen login|register|seller|recover.
 * @return string
 */
function islabeya_auth_url( $screen ) {
	switch ( $screen ) {
		case 'register':
			return islabeya_url( 'register' );
		case 'seller':
			return add_query_arg( 'tipo', 'vendedor', islabeya_url( 'register' ) );
		case 'recover':
			return islabeya_page_url( 'lost-password' );
	}
	return islabeya_url( 'account' );
}

/**
 * Estado de la petición (errores por campo, alerta, valores escritos). Lo rellenan los manejadores.
 *
 * @param array|null $patch Valores a fusionar.
 * @return array
 */
function islabeya_auth_state( $patch = null ) {
	static $state = array(
		'errors'  => array(),
		'alert'   => array(),
		'values'  => array(),
		'email'   => '',
		'sent'    => false,
		'status'  => '',
		'reset'   => array(),
		'seller'  => false,
		'created' => array(),
	);
	if ( is_array( $patch ) ) {
		$state = array_merge( $state, $patch );
	}
	return $state;
}

/**
 * Valor de texto enviado por POST (los nonces los comprueba quien llama).
 *
 * @param string $key Campo.
 * @return string
 */
function islabeya_auth_post( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- las contraseñas no se sanean; el nonce se verifica antes.
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
}

/**
 * Texto de error de un correo, el mismo que emailErr() de la REF; '' si es correcto.
 *
 * @param string $value Correo escrito.
 * @return string
 */
function islabeya_auth_email_error( $value ) {
	$value = trim( $value );
	if ( '' === $value ) {
		return 'Ingresa tu correo electrónico.';
	}
	if ( preg_match( '/\s/u', $value ) ) {
		return 'El correo no puede tener espacios.';
	}
	$parts = explode( '@', $value );
	if ( count( $parts ) < 2 ) {
		return 'Al correo le falta el símbolo @ (ej. nombre@correo.com).';
	}
	if ( count( $parts ) > 2 ) {
		return 'El correo solo puede tener un símbolo @.';
	}
	if ( '' === $parts[0] ) {
		return 'Escribe tu usuario antes de la @ (ej. nombre@correo.com).';
	}
	if ( '' === $parts[1] ) {
		return 'Escribe el dominio después de la @ (ej. @gmail.com).';
	}
	if ( '.' === $parts[1][0] || false !== strpos( $parts[1], '..' ) || ! preg_match( '/\.[^.]{2,}$/u', $parts[1] ) ) {
		return 'El dominio del correo no es válido (ej. @gmail.com).';
	}
	if ( ! preg_match( '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/u', $value ) || ! is_email( $value ) ) {
		return 'Revisa cómo escribiste el correo (ej. nombre@correo.com).';
	}
	$typos = array(
		'gmial.com'   => 'gmail.com',
		'gmal.com'    => 'gmail.com',
		'gmai.com'    => 'gmail.com',
		'gamil.com'   => 'gmail.com',
		'gmail.co'    => 'gmail.com',
		'gmail.con'   => 'gmail.com',
		'hotmial.com' => 'hotmail.com',
		'hotmal.com'  => 'hotmail.com',
		'hotmail.co'  => 'hotmail.com',
		'hotmail.con' => 'hotmail.com',
		'yaho.com'    => 'yahoo.com',
		'yahoo.con'   => 'yahoo.com',
		'outlok.com'  => 'outlook.com',
		'outlook.con' => 'outlook.com',
	);
	$fix   = $typos[ strtolower( $parts[1] ) ] ?? '';
	if ( $fix ) {
		return '¿Quisiste decir ' . $parts[0] . '@' . $fix . '? Revisa el dominio.';
	}
	return '';
}

/**
 * Une los textos como la REF: «a, b y c».
 *
 * @param string[] $items Textos.
 * @return string
 */
function islabeya_auth_join( $items ) {
	return count( $items ) < 2 ? implode( '', $items ) : implode( ', ', array_slice( $items, 0, -1 ) ) . ' y ' . end( $items );
}

/**
 * Alerta de iniciar sesión (REF: loginAlertTitle y loginAlertText).
 *
 * @param array $errors Errores por campo.
 * @param array $values Valores escritos.
 * @return array{title:string,text:string}
 */
function islabeya_auth_login_alert( $errors, $values ) {
	$miss = array();
	if ( isset( $errors['username'] ) && '' === trim( $values['username'] ?? '' ) ) {
		$miss[] = 'tu correo electrónico';
	}
	if ( isset( $errors['password'] ) ) {
		$miss[] = 'tu contraseña';
	}
	if ( $miss ) {
		return array(
			'title' => 'Faltan campos por completar',
			'text'  => 'Para iniciar sesión completa ' . implode( ' y ', $miss ) . '. Si lo prefieres, puedes continuar como invitado.',
		);
	}
	return array(
		'title' => 'Revisa tu correo electrónico',
		'text'  => $errors['username'] ?? '',
	);
}

/**
 * Alerta de crear cuenta (REF: regAlertTitle y regAlertText).
 *
 * @param array $errors Errores por campo.
 * @param array $values Valores escritos.
 * @return array{title:string,text:string}
 */
function islabeya_auth_register_alert( $errors, $values ) {
	$names = array(
		'fname'            => 'tu nombre',
		'lname'            => 'tus apellidos',
		'email'            => 'tu correo electrónico',
		'password'         => 'una contraseña',
		'password_confirm' => 'la confirmación de la contraseña',
	);
	$miss  = array();
	foreach ( $names as $key => $label ) {
		if ( isset( $errors[ $key ] ) && '' === trim( $values[ $key ] ?? '' ) ) {
			$miss[] = $label;
		}
	}
	$terms = isset( $errors['terms'] );
	if ( $miss || $terms ) {
		if ( ! $miss ) {
			$text = 'Para crear tu cuenta acepta los términos y condiciones.';
		} else {
			$text = 'Para crear tu cuenta completa ' . islabeya_auth_join( $miss ) . ( $terms ? ', y acepta los términos y condiciones.' : '.' );
		}
		return array(
			'title' => 'Faltan campos por completar',
			'text'  => $text,
		);
	}
	$text = '';
	foreach ( array( 'fname', 'lname', 'shopname', 'email', 'phone', 'password', 'password_confirm', 'terms' ) as $key ) {
		if ( isset( $errors[ $key ] ) ) {
			$text = $errors[ $key ];
			break;
		}
	}
	return array(
		'title' => 'Revisa los datos ingresados',
		'text'  => $text,
	);
}

/**
 * ¿La pantalla de crear cuenta es la de vendedor? (`?tipo=vendedor`; en POST, el campo oculto `tipo`).
 *
 * @return bool
 */
function islabeya_auth_is_seller() {
	// phpcs:ignore WordPress.Security.NonceVerification -- solo elige qué pantalla pintar.
	$type = isset( $_POST['tipo'] ) ? sanitize_key( wp_unslash( $_POST['tipo'] ) ) : ( isset( $_GET['tipo'] ) ? sanitize_key( wp_unslash( $_GET['tipo'] ) ) : '' );
	return 'vendedor' === $type && (bool) get_role( 'seller' );
}

const ISLABEYA_STORE_NAME_MAX = 60;
const ISLABEYA_STORE_SLUG_MAX = 40; // La columna user_nicename admite 50: deja sitio al sufijo.

/**
 * Direcciones que una tienda no puede tomar (RF-218.CA3): rutas del tema y de WordPress y las tiendas retiradas (RF-058).
 *
 * @return string[]
 */
function islabeya_reserved_store_slugs() {
	$list = array_merge(
		ISLABEYA_RETIRED_STORES,
		array( 'tienda', 'store', 'admin', 'administrator', 'wp-admin', 'wp-json', 'wp-content', 'feed', 'author', 'page', 'mi-cuenta', 'my-account', 'registro', 'lost-password', 'checkout', 'carrito', 'cart', 'order-tracking', 'dashboard', 'store-listing', 'my-orders', 'vendor-onboarding' )
	);
	return (array) apply_filters( 'islabeya_reserved_store_slugs', $list );
}

/**
 * Dirección web de la tienda a partir de su nombre: minúsculas, sin tildes ni símbolos, y única (-2, -3…) frente a
 * otros usuarios (Dokan usa `user_nicename`) y a los nombres reservados (RF-218.CA3, P-054).
 *
 * @param string $name    Nombre de la tienda.
 * @param int    $user_id Persona que la pide (su propia dirección actual no cuenta como ocupada).
 * @return string
 */
function islabeya_unique_store_slug( $name, $user_id = 0 ) {
	$base = trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( remove_accents( $name ) ) ), '-' ); // Sin emoji ni símbolos.
	$base = rtrim( substr( $base, 0, ISLABEYA_STORE_SLUG_MAX ), '-' );
	$base = '' === $base ? 'tienda' : $base;
	$slug = $base;
	$n    = 2;
	while ( in_array( $slug, islabeya_reserved_store_slugs(), true ) || ( get_user_by( 'slug', $slug ) && (int) get_user_by( 'slug', $slug )->ID !== (int) $user_id ) ) {
		$slug = $base . '-' . $n;
		++$n;
	}
	return $slug;
}

// El teléfono es opcional también para vendedores (RF-218.CA3); Dokan lo exigía.
add_filter(
	'dokan_seller_registration_required_fields',
	static function ( $fields ) {
		unset( $fields['phone'] );
		return $fields;
	}
);

/**
 * Alerta de «formulario caducado» (nonce inválido).
 *
 * @return array{title:string,text:string}
 */
function islabeya_auth_expired_alert() {
	return array(
		'title' => 'El formulario expiró',
		'text'  => 'Recarga la página e inténtalo de nuevo.',
	);
}

/** Iniciar sesión: nonce de WooCommerce, mismo mensaje con datos incorrectos exista o no la cuenta. */
function islabeya_auth_login() {
	$email  = trim( islabeya_auth_post( 'username' ) );
	$pass   = islabeya_auth_post( 'password' );
	$values = array( 'username' => $email );
	islabeya_auth_state( array( 'values' => $values ) );

	if ( ! wp_verify_nonce( islabeya_auth_post( 'woocommerce-login-nonce' ), 'woocommerce-login' ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_auth_expired_alert() ) );
		return;
	}

	$errors = array();
	// La pantalla pide el correo (REF), pero las cuentas antiguas pueden entrar con su nombre de usuario:
	// sin «@» no se valida como correo y se prueba como usuario (shortcut: sin pista visual del nombre de usuario).
	$mail = false === strpos( $email, '@' ) && '' !== $email ? '' : islabeya_auth_email_error( $email );
	if ( '' !== $mail ) {
		$errors['username'] = $mail;
	}
	if ( '' === $pass ) {
		$errors['password'] = 'Ingresa tu contraseña.';
	}
	if ( $errors ) {
		islabeya_auth_state(
			array(
				'errors' => $errors,
				'alert'  => islabeya_auth_login_alert( $errors, $values ),
			)
		);
		return;
	}

	$user = get_user_by( 'email', $email );
	$done = wp_signon(
		array(
			'user_login'    => $user ? $user->user_login : $email,
			'user_password' => $pass,
			'remember'      => '' !== islabeya_auth_post( 'rememberme' ),
		),
		is_ssl()
	);
	if ( is_wp_error( $done ) ) {
		islabeya_auth_state(
			array(
				'alert' => array(
					'title' => 'No pudimos iniciar sesión',
					'text'  => 'El correo o la contraseña no son correctos. Revisa tus datos o recupera tu contraseña.',
				),
			)
		);
		return;
	}

	$redirect = wp_validate_redirect( esc_url_raw( islabeya_auth_post( 'redirect_to' ) ), home_url( '/' ) );
	$redirect = '' === $redirect ? home_url( '/' ) : $redirect; // Sin redirect_to, wp_validate_redirect() devuelve ''.
	wp_safe_redirect( $redirect );
	exit;
}

/** Crear cuenta de comprador o de vendedor (Dokan). */
function islabeya_auth_register() {
	$seller = islabeya_auth_is_seller();
	$values = array(
		'fname'    => trim( sanitize_text_field( islabeya_auth_post( 'fname' ) ) ),
		'lname'    => trim( sanitize_text_field( islabeya_auth_post( 'lname' ) ) ),
		'shopname' => trim( sanitize_text_field( islabeya_auth_post( 'shopname' ) ) ),
		'email'    => trim( islabeya_auth_post( 'email' ) ),
		'phone'    => trim( sanitize_text_field( islabeya_auth_post( 'phone' ) ) ),
		'country'  => strtoupper( sanitize_text_field( islabeya_auth_post( 'phone_country' ) ) ),
		'terms'    => '' !== islabeya_auth_post( 'terms' ) ? '1' : '',
	);
	$pass   = islabeya_auth_post( 'password' );
	$pass2  = islabeya_auth_post( 'password_confirm' );
	islabeya_auth_state( array( 'values' => $values ) );

	if ( ! wp_verify_nonce( islabeya_auth_post( 'woocommerce-register-nonce' ), 'woocommerce-register' ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_auth_expired_alert() ) );
		return;
	}

	// Mismo orden y textos que submitRegister de la REF; el teléfono, con el texto del checkout (DV-16).
	$errors = array();
	if ( '' === $values['fname'] ) {
		$errors['fname'] = 'Ingresa tu nombre.';
	}
	if ( '' === $values['lname'] ) {
		$errors['lname'] = 'Ingresa tus apellidos.';
	}
	if ( $seller && '' !== islabeya_store_name_error( $values['shopname'] ) ) {
		$errors['shopname'] = islabeya_store_name_error( $values['shopname'] ); // Mismo texto en el alta de vendedor y al abrir tienda desde Mi cuenta.
	}
	$mail = islabeya_auth_email_error( $values['email'] );
	if ( '' !== $mail ) {
		$errors['email'] = $mail;
	} elseif ( email_exists( $values['email'] ) ) {
		$errors['email'] = 'Ya existe una cuenta con ese correo electrónico.';
	}
	$e164 = '';
	if ( '' !== $values['phone'] ) {
		$e164 = islabeya_phone_e164( $values['country'], $values['phone'] );
		if ( '' === $e164 ) {
			$errors['phone'] = 'Escribe un teléfono válido con su prefijo.';
		}
	}
	if ( islabeya_password_policy_failed( $pass ) ) {
		$errors['password'] = 'La contraseña aún no cumple los requisitos.';
	}
	if ( '' === $pass2 ) {
		$errors['password_confirm'] = 'Repite tu contraseña.';
	} elseif ( $pass2 !== $pass ) {
		$errors['password_confirm'] = 'Las contraseñas no coinciden.';
	}
	if ( '' === $values['terms'] ) {
		$errors['terms'] = 'Debes aceptar los términos y condiciones.';
	}
	if ( $errors ) {
		islabeya_auth_state(
			array(
				'errors' => $errors,
				'alert'  => islabeya_auth_register_alert(
					$errors,
					$values + array(
						'password'         => $pass,
						'password_confirm' => $pass2,
					)
				),
			)
		);
		return;
	}

	// Dokan lee estos campos de $_POST (validación, rol, nombres y ajustes de la tienda).
	$_POST['role']  = $seller ? 'seller' : 'customer';
	$_POST['fname'] = $values['fname'];
	$_POST['lname'] = $values['lname'];
	$_POST['phone'] = $e164;
	if ( $seller ) {
		$_POST['shopname'] = $values['shopname'];
		$_POST['shopurl']  = islabeya_unique_store_slug( $values['shopname'] );
	}

	$user_id = wc_create_new_customer(
		sanitize_email( $values['email'] ),
		'',
		$pass,
		array(
			'first_name' => $values['fname'],
			'last_name'  => $values['lname'],
		)
	);
	if ( is_wp_error( $user_id ) ) {
		islabeya_auth_state(
			array(
				'alert' => array(
					'title' => 'No pudimos crear tu cuenta',
					'text'  => 'Revisa los datos e inténtalo de nuevo.',
				),
			)
		);
		return;
	}
	if ( '' !== $e164 ) {
		update_user_meta( $user_id, 'billing_phone', $e164 );
	}
	wc_set_customer_auth_cookie( $user_id );
	if ( ! $seller ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
	islabeya_auth_state( array( 'created' => islabeya_auth_seller_created( $user_id ) ) ); // page-registro.php pinta el resultado.
}

/**
 * Tras crear el vendedor: guarda el logo opcional (con la validación de inc/avatar.php) y reúne lo que ve la persona.
 * La tienda ya existe; un logo inválido no la deshace.
 *
 * @param int $user_id Vendedor nuevo.
 * @return array{url:string,enabled:bool,logo:string} Dirección de la tienda, si ya puede vender y '' o el motivo del logo.
 */
function islabeya_auth_seller_created( $user_id ) {
	$logo = '';
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce verificado en islabeya_auth_register(); solo se leen el error y la ruta temporal.
	$file = isset( $_FILES['logo'] ) && is_array( $_FILES['logo'] ) ? $_FILES['logo'] : array();
	$err  = $file['error'] ?? UPLOAD_ERR_NO_FILE;
	if ( UPLOAD_ERR_NO_FILE !== $err ) {
		$tmp   = is_string( $file['tmp_name'] ?? null ) ? $file['tmp_name'] : '';
		$saved = UPLOAD_ERR_OK === $err && is_uploaded_file( $tmp )
			? islabeya_store_logo_upload( $user_id, $tmp )
			: islabeya_image_error( UPLOAD_ERR_INI_SIZE === $err || UPLOAD_ERR_FORM_SIZE === $err ? 'size' : 'process' );
		$logo  = is_wp_error( $saved ) ? $saved->get_error_message() : '';
	}
	return array(
		'url'     => dokan_get_store_url( $user_id ),
		'enabled' => dokan_is_seller_enabled( $user_id ),
		'logo'    => $logo,
	);
}

/** Recuperar contraseña: la respuesta es idéntica exista o no el correo. */
function islabeya_auth_recover() {
	$email = trim( islabeya_auth_post( 'user_login' ) );
	islabeya_auth_state( array( 'values' => array( 'user_login' => $email ) ) );

	if ( ! wp_verify_nonce( islabeya_auth_post( 'woocommerce-lost-password-nonce' ), 'lost_password' ) ) {
		islabeya_auth_state( array( 'alert' => islabeya_auth_expired_alert() ) );
		return;
	}
	$mail = islabeya_auth_email_error( $email );
	if ( '' !== $mail ) {
		$errors = array( 'user_login' => $mail );
		islabeya_auth_state(
			array(
				'errors' => $errors,
				'alert'  => array(
					'title' => 'Revisa tu correo electrónico',
					'text'  => $mail,
				),
			)
		);
		return;
	}

	$user = get_user_by( 'email', $email );
	if ( $user ) {
		// WooCommerce pasa el dato por sanitize_user(), que quita acentos y más: un usuario así no se encontraba y no salía
		// correo. Entonces se le da el correo.
		$_POST['user_login'] = wp_slash( sanitize_user( $user->user_login ) === $user->user_login ? $user->user_login : $user->user_email );
		WC_Shortcode_My_Account::retrieve_password(); // Envía el correo de WooCommerce con el enlace.
	}
	wc_clear_notices();
	islabeya_auth_state(
		array(
			'sent'  => true,
			'email' => $email,
		)
	);
}

/**
 * «Crea una contraseña nueva»: comprueba aquí las contraseñas con los textos de la REF; si están bien, la
 * deja a WooCommerce (clave, cambio de contraseña y redirección).
 */
function islabeya_auth_reset_precheck() {
	if ( ! wp_verify_nonce( islabeya_auth_post( 'woocommerce-reset-password-nonce' ), 'reset_password' ) ) {
		return;
	}
	$pass   = islabeya_auth_post( 'password_1' );
	$pass2  = islabeya_auth_post( 'password_2' );
	$errors = array();
	if ( islabeya_password_policy_failed( $pass ) ) {
		$errors['password_1'] = 'La contraseña aún no cumple los requisitos.';
	}
	if ( '' === $pass2 ) {
		$errors['password_2'] = 'Repite tu contraseña.';
	} elseif ( $pass2 !== $pass ) {
		$errors['password_2'] = 'Las contraseñas no coinciden.';
	}
	if ( $errors ) {
		unset( $_POST['wc_reset_password'] ); // WooCommerce no procesa este envío.
		islabeya_auth_state(
			array(
				'errors' => $errors,
				'alert'  => array(
					'title' => 'Revisa los datos ingresados',
					'text'  => reset( $errors ),
				),
			)
		);
	}
}

/** Reparte los POST de las pantallas de acceso antes que WooCommerce (wp_loaded, prioridad 10; el de WooCommerce es 20). */
function islabeya_auth_handle_post() {
	if ( 'POST' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) || is_user_logged_in() ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- cada manejador verifica su nonce.
	if ( isset( $_POST['islabeya_login'] ) ) {
		islabeya_auth_login();
	} elseif ( isset( $_POST['islabeya_register'] ) ) {
		islabeya_auth_register();
	} elseif ( isset( $_POST['islabeya_recover'] ) ) {
		islabeya_auth_recover();
	} elseif ( isset( $_POST['wc_reset_password'], $_POST['password_1'] ) ) {
		islabeya_auth_reset_precheck();
	}
	// phpcs:enable
}
add_action( 'wp_loaded', 'islabeya_auth_handle_post', 10 );

/**
 * Pantalla de acceso de la página de Mi cuenta para quien no tiene sesión.
 * La clave del correo (`?show-reset-form` y cookie de WooCommerce) lleva a «Crea una contraseña nueva».
 *
 * @return string login|reset|recover
 */
function islabeya_auth_account_screen() {
	if ( ! is_wc_endpoint_url( 'lost-password' ) ) {
		return 'login';
	}
	if ( empty( $_GET['show-reset-form'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige la pantalla.
		wp_safe_redirect( islabeya_auth_url( 'recover' ) );
		exit;
	}
	$cookie = isset( $_COOKIE[ 'wp-resetpass-' . COOKIEHASH ] ) ? wp_unslash( $_COOKIE[ 'wp-resetpass-' . COOKIEHASH ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- se limpia abajo.
	if ( is_string( $cookie ) && 0 < strpos( $cookie, ':' ) ) {
		list( $rp_id, $rp_key ) = array_map( 'wc_clean', explode( ':', $cookie, 2 ) );
		$userdata               = get_userdata( absint( $rp_id ) );
		$rp_login               = $userdata ? $userdata->user_login : '';
		$user                   = WC_Shortcode_My_Account::check_password_reset_key( $rp_key, $rp_login );
		if ( is_object( $user ) && ! is_wp_error( $user ) ) {
			islabeya_auth_state(
				array(
					'reset' => array(
						'key'   => $rp_key,
						'login' => $rp_login,
					),
				)
			);
			return 'reset';
		}
	}
	wc_clear_notices();
	islabeya_auth_state(
		array(
			'alert' => array(
				'title' => 'El enlace ya no sirve',
				'text'  => 'No es válido o caducó. Escribe tu correo y te enviamos uno nuevo.',
			),
		)
	);
	return 'recover';
}

/**
 * Pinta una pantalla de acceso completa (cabecera y pie a pantalla completa).
 *
 * @param string $screen login|register|recover|reset.
 */
function islabeya_auth_render( $screen ) {
	// Avisos de WooCommerce (p. ej. del restablecimiento) a la alerta de la pantalla.
	$state = islabeya_auth_state();
	if ( function_exists( 'wc_get_notices' ) ) {
		$texts = array();
		foreach ( wc_get_notices( 'error' ) as $notice ) {
			$texts[] = wp_strip_all_tags( is_array( $notice ) ? $notice['notice'] : $notice );
		}
		wc_clear_notices();
		if ( $texts && ! $state['alert'] ) {
			islabeya_auth_state(
				array(
					'alert' => array(
						'title' => 'Revisa los datos ingresados',
						'text'  => implode( ' ', $texts ),
					),
				)
			);
		}
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo muestra un aviso.
	if ( 'login' === $screen && isset( $_GET['password-reset'] ) && 'true' === $_GET['password-reset'] ) {
		islabeya_auth_state( array( 'status' => 'Tu contraseña se actualizó. Ya puedes iniciar sesión con la nueva contraseña.' ) );
	}
	islabeya_auth_state(
		array(
			'screen' => $screen,
			'seller' => 'register' === $screen && islabeya_auth_is_seller(),
		)
	);

	get_header( 'fullheight' );
	get_template_part( 'template-parts/auth/screen', null, array( 'screen' => $screen ) );
	get_footer( 'fullheight' );
}

/**
 * Campo de la pantalla de acceso: etiqueta, icono, ojo de contraseña y error junto al campo (REF: .ib-icw).
 *
 * @param array $args id, name, label, type, autocomplete, placeholder, icon, value, required, inputmode, toggle,
 *                    optional (texto «(opcional)»), policy (nueva contraseña: la sigue password-policy.js), describedby.
 */
function islabeya_auth_field( $args ) {
	$a     = wp_parse_args(
		$args,
		array(
			'id'           => '',
			'name'         => '',
			'label'        => '',
			'type'         => 'text',
			'autocomplete' => '',
			'placeholder'  => '',
			'icon'         => '',
			'value'        => '',
			'required'     => false,
			'inputmode'    => '',
			'toggle'       => false,
			'optional'     => false,
			'policy'       => false,
			'describedby'  => '',
			'class'        => '',
		)
	);
	$error = islabeya_auth_state()['errors'][ $a['name'] ] ?? '';
	$desc  = trim( $a['describedby'] . ( $error ? ' err-' . $a['id'] : '' ) );
	?>
	<div class="islabeya-auth__field <?php echo esc_attr( $a['class'] ); ?>">
		<label class="islabeya-label" for="<?php echo esc_attr( $a['id'] ); ?>">
			<?php echo esc_html( $a['label'] ); ?>
			<?php if ( $a['required'] ) : ?>
				<span class="islabeya-label__required" aria-hidden="true">*</span>
			<?php elseif ( $a['optional'] ) : ?>
				<span class="islabeya-auth__optional">(opcional)</span>
			<?php endif; ?>
		</label>
		<div class="islabeya-auth__control">
			<div class="islabeya-field-icon">
				<span class="islabeya-field-icon__icon"><?php islabeya_icon( $a['icon'] ); ?></span>
				<input class="islabeya-field" id="<?php echo esc_attr( $a['id'] ); ?>" name="<?php echo esc_attr( $a['name'] ); ?>" type="<?php echo esc_attr( $a['type'] ); ?>"<?php echo $a['inputmode'] ? ' inputmode="' . esc_attr( $a['inputmode'] ) . '"' : ''; ?> autocomplete="<?php echo esc_attr( $a['autocomplete'] ); ?>" placeholder="<?php echo esc_attr( $a['placeholder'] ); ?>" value="<?php echo esc_attr( $a['value'] ); ?>"<?php echo $a['required'] ? ' aria-required="true"' : ''; ?><?php echo $error ? ' aria-invalid="true"' : ''; ?><?php echo $desc ? ' aria-describedby="' . esc_attr( $desc ) . '"' : ''; ?><?php echo $a['toggle'] ? ' data-auth-password' : ''; ?><?php echo $a['policy'] ? ' data-password-policy' : ''; ?>>
			</div>
			<?php if ( $a['toggle'] ) : ?>
				<button type="button" class="islabeya-auth__eye" hidden aria-pressed="false" aria-controls="<?php echo esc_attr( $a['id'] ); ?>" aria-label="<?php esc_attr_e( 'Mostrar contraseña', 'temaislabeya' ); ?>" data-show-label="<?php esc_attr_e( 'Mostrar contraseña', 'temaislabeya' ); ?>" data-hide-label="<?php esc_attr_e( 'Ocultar contraseña', 'temaislabeya' ); ?>">
					<?php islabeya_icon( 'eye', 'islabeya-auth__eye-on' ); ?>
					<?php islabeya_icon( 'eye-slash', 'islabeya-auth__eye-off' ); ?>
				</button>
			<?php endif; ?>
		</div>
		<?php if ( $error ) : ?>
			<span class="islabeya-field-error" id="err-<?php echo esc_attr( $a['id'] ); ?>"><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $error ); ?></span>
		<?php endif; ?>
	</div>
	<?php
}

/** Alerta de errores del formulario (REF: loginAlert y regAlert). */
function islabeya_auth_alert() {
	$alert = islabeya_auth_state()['alert'];
	if ( ! $alert ) {
		return;
	}
	?>
	<div class="islabeya-alert islabeya-auth__alert" role="alert" tabindex="-1" data-auth-alert>
		<?php islabeya_icon( 'triangle-exclamation', 'islabeya-auth__alert-icon' ); ?>
		<div class="islabeya-auth__alert-text">
			<span class="islabeya-auth__alert-title"><?php echo esc_html( $alert['title'] ); ?></span>
			<span class="islabeya-auth__alert-body"><?php echo esc_html( $alert['text'] ); ?></span>
		</div>
	</div>
	<?php
}

/**
 * Requisitos de la contraseña (RF-218.CA2); T050 (password-policy.js) los marca y escribe el aviso para lectores.
 *
 * @param string $list_id     Id de la lista.
 * @param string $feedback_id Id del aviso para lectores de pantalla.
 */
function islabeya_auth_password_rules( $list_id, $feedback_id ) {
	?>
	<ul class="islabeya-auth__rules" id="<?php echo esc_attr( $list_id ); ?>" aria-label="<?php esc_attr_e( 'Requisitos de la contraseña', 'temaislabeya' ); ?>">
		<?php foreach ( islabeya_password_policy_rules() as $code => $rule ) : ?>
			<li data-password-rule="<?php echo esc_attr( $code ); ?>">
				<?php islabeya_icon( 'circle-dot', 'islabeya-auth__rule-off' ); ?>
				<?php islabeya_icon( 'check', 'islabeya-auth__rule-on' ); ?>
				<?php echo esc_html( $rule['label'] ); ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<p class="islabeya-sr-only" id="<?php echo esc_attr( $feedback_id ); ?>" data-password-feedback aria-live="polite"></p>
	<?php
}

/** Hoja y script de las pantallas de acceso y de los formularios de Mi cuenta (T054); el prefijo, en la cabecera (T053). */
function islabeya_enqueue_auth() {
	if ( ! islabeya_is_auth_screen() && ! islabeya_is_account_area() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-auth', $uri . '/assets/css/auth.css', array( 'islabeya-base' ), islabeya_asset_version( 'assets/css/auth.css' ) );
	wp_enqueue_script(
		'islabeya-auth',
		$uri . '/assets/js/auth.js',
		array(),
		islabeya_asset_version( 'assets/js/auth.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	if ( is_page_template( 'page-registro.php' ) || is_page( 'registro' ) ) {
		islabeya_enqueue_phone_prefix();
	}
}
add_action( 'wp_enqueue_scripts', 'islabeya_enqueue_auth', 20 );

/** Sin caché en las pantallas de acceso (llevan nonces y datos escritos). */
function islabeya_auth_headers() {
	if ( ! islabeya_is_auth_page() ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- constante de las cachés.
	}
	header( 'Cache-Control: no-store, private' );
	header( 'Pragma: no-cache' );
}
add_action( 'template_redirect', 'islabeya_auth_headers', 1 );

/**
 * Sin indexar (RNF-205), con Yoast.
 *
 * @param string $robots Valor de Yoast.
 * @return string
 */
function islabeya_auth_wpseo_robots( $robots ) {
	return islabeya_is_auth_page() ? 'noindex, follow' : $robots;
}
add_filter( 'wpseo_robots', 'islabeya_auth_wpseo_robots' );

/**
 * Sin indexar, sin Yoast.
 *
 * @param array $robots Directivas.
 * @return array
 */
function islabeya_auth_wp_robots( $robots ) {
	if ( islabeya_is_auth_page() ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
		unset( $robots['index'], $robots['nofollow'] );
	}
	return $robots;
}
add_filter( 'wp_robots', 'islabeya_auth_wp_robots', 99 ); // Después de WooCommerce, que añade nofollow a Mi cuenta.

/**
 * Descripción de la pantalla de acceso (sobria, en español). Con Yoast no se imprime: usa la suya.
 */
function islabeya_auth_meta_description() {
	if ( defined( 'WPSEO_VERSION' ) || ! islabeya_is_auth_page() ) {
		return;
	}
	$texts  = array(
		'login'    => 'Inicia sesión en tu cuenta de IslaBeya para ver tus pedidos y tus productos favoritos.',
		'register' => 'Crea tu cuenta de IslaBeya para comprar o vender en la tienda.',
		'recover'  => 'Recupera el acceso a tu cuenta de IslaBeya con el correo con el que te registraste.',
		'reset'    => 'Elige una nueva contraseña para tu cuenta de IslaBeya.',
		'created'  => 'Tu cuenta de IslaBeya está lista.',
	);
	$screen = (string) ( islabeya_auth_state()['screen'] ?? 'login' );
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $texts[ $screen ] ?? $texts['login'] ) );
}
add_action( 'wp_head', 'islabeya_auth_meta_description', 1 );

/** La página antigua /olvide-mi-contrasena/ (shortcode de otro plugin, con cabecera y pie) lleva a la pantalla de recuperar. */
function islabeya_legacy_lost_password_redirect() {
	if ( is_page( 'olvide-mi-contrasena' ) ) {
		wp_safe_redirect( islabeya_page_url( 'lost-password' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'islabeya_legacy_lost_password_redirect', 1 );
