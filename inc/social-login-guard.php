<?php
/**
 * Acceso con Google con Nextend Social Login 3.1.27 (T056, RF-217.CA3, V-210, P-005, P-062).
 * Solo roles `customer` y `seller`, sin la foto de Google, usuarios nuevos como `customer`, sin correo verificado no se
 * entra, y el botón del tema (T051) solo existe si el plugin está activo y Google configurado. Sin plugin no hace nada.
 *
 * @package IslaBeya
 */

/**
 * ¿Pueden entrar con Google todos los roles de la cuenta? Solo {customer, seller} y al menos uno (RF-217.CA3).
 *
 * @param int $user_id Usuario.
 * @return bool
 */
function islabeya_google_role_allowed( $user_id ) {
	$user = get_userdata( (int) $user_id );
	return $user && $user->roles && ! array_diff( $user->roles, array( 'customer', 'seller' ) );
}

/** Aviso de RF-217.CA3 para la pantalla de acceso (texto de la spec; el cuerpo es del tema). */
function islabeya_google_role_alert() {
	return array(
		'title' => 'Esta cuenta debe entrar con su correo y contraseña.',
		'text'  => 'Escríbelos en el formulario para continuar.',
	);
}

/**
 * Aviso de la pantalla de acceso según el código de `?google=` (array vacío si no es uno nuestro).
 *
 * @param string $code rol, existe, correo o cancelado.
 * @return array
 */
function islabeya_google_alert( $code ) {
	$alerts = array(
		'rol'       => islabeya_google_role_alert(),
		'existe'    => array(
			'title' => 'Ya tienes una cuenta con ese correo.',
			'text'  => 'Entra con tu correo y contraseña. Si no la recuerdas, recupérala desde «¿Olvidaste tu contraseña?».',
		),
		'correo'    => array(
			'title' => 'Google no nos ha dado un correo verificado.',
			'text'  => 'Crea tu cuenta con tu correo y contraseña.',
		),
		'cancelado' => array(
			'title' => 'No has dado permiso a Google.',
			'text'  => 'Puedes intentarlo de nuevo o entrar con tu correo y contraseña.',
		),
	);
	return $alerts[ $code ] ?? array();
}

/**
 * Dirección de acceso con el aviso elegido (la pantalla lo pinta en `wp`, más abajo).
 *
 * @param string $code Código de `?google=`.
 * @return string
 */
function islabeya_google_url( $code = 'rol' ) {
	return add_query_arg( 'google', $code, islabeya_url( 'account' ) );
}

/**
 * Filtro del plugin: entra solo si el plugin lo permite y los roles valen.
 *
 * @param bool        $allowed  Lo que ya decide el plugin.
 * @param object|null $provider Proveedor (no se usa).
 * @param int         $user_id  Usuario.
 * @return bool
 */
function islabeya_google_is_login_allowed( $allowed, $provider = null, $user_id = 0 ) {
	return $allowed && islabeya_google_role_allowed( $user_id );
}
add_filter( 'nsl_google_is_login_allowed', 'islabeya_google_is_login_allowed', 10, 3 );

/**
 * Si el plugin rechaza la entrada sin dirección propia, vuelve a la pantalla de acceso del tema con el aviso.
 *
 * @param string $url Dirección del plugin.
 * @return string
 */
function islabeya_google_disabled_redirect( $url ) {
	return '' === $url ? islabeya_google_url() : $url;
}
add_filter( 'nsl_disabled_login_redirect_url', 'islabeya_google_disabled_redirect' );

/**
 * Una cuenta existente nunca se enlaza sola por el correo, sea del rol que sea: el plugin gratuito siempre enlaza por
 * correo verificado y no tiene ajuste para evitarlo. Quien tenga cuenta entra con su contraseña. Las cuentas creadas con
 * Google ya están enlazadas y no pasan por aquí. Rol no permitido: aviso de rol (RF-217.CA3); si no, «ya tienes cuenta».
 *
 * @param bool        $allowed  Lo que ya decide el plugin.
 * @param object|null $provider Proveedor (no se usa).
 * @param int         $user_id  Usuario.
 * @return bool
 */
function islabeya_google_auto_link_allowed( $allowed, $provider = null, $user_id = 0 ) {
	if ( $allowed ) {
		$GLOBALS['islabeya_google_blocked'] = islabeya_google_role_allowed( $user_id ) ? 'existe' : 'rol';
	}
	return false;
}
add_filter( 'nsl_google_auto_link_allowed', 'islabeya_google_auto_link_allowed', 10, 3 );

/**
 * Tras un enlace bloqueado, al aviso del tema.
 *
 * @param string $url Dirección del plugin.
 * @return string
 */
function islabeya_google_autolink_redirect( $url ) {
	return empty( $GLOBALS['islabeya_google_blocked'] ) ? $url : islabeya_google_url( $GLOBALS['islabeya_google_blocked'] );
}
add_filter( 'nsl_autolink_error_redirect_url', 'islabeya_google_autolink_redirect' );

// Registro rechazado (sin correo verificado): aviso del tema en lugar del de Nextend.
add_filter(
	'nsl_disabled_register_redirect_url',
	static function () {
		return islabeya_google_url( 'correo' );
	}
);

// Permiso cancelado en Google (vuelve con `error` y sin `code`): aviso del tema en vez de pedirlo otra vez.
add_action(
	'google_login_action_before',
	static function () {
		if ( isset( $_GET['error'] ) && ! isset( $_GET['code'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo redirige a un aviso.
			wp_safe_redirect( islabeya_google_url( 'cancelado' ) );
			exit;
		}
	}
);

/**
 * Cuenta nueva: siempre `customer`, aunque cambie el rol por defecto del sitio.
 *
 * @param int $user_id Usuario nuevo.
 */
function islabeya_google_new_user_role( $user_id ) {
	$user = get_userdata( (int) $user_id );
	if ( $user && array( 'customer' ) !== $user->roles ) {
		$user->set_role( 'customer' );
	}
}
add_action( 'nsl_register_new_user', 'islabeya_google_new_user_role' );

/**
 * Registro: sin correo o con correo no verificado se rechaza.
 *
 * @param array    $data     Datos del usuario nuevo.
 * @param object   $provider Proveedor.
 * @param WP_Error $errors   Errores del registro.
 * @return array
 */
function islabeya_google_registration_data( $data, $provider, $errors ) {
	if ( empty( $data['email'] ) || ( $provider && ! $provider->getProviderEmailVerificationStatus() ) ) {
		$errors->add( 'email', 'Google no nos ha dado un correo verificado. Crea tu cuenta con tu correo y contraseña.' );
	}
	return $data;
}
add_filter( 'nsl_registration_user_data', 'islabeya_google_registration_data', 10, 3 );

/** Sin la foto de Google (RF-217.CA3): el plugin no la guarda ni la usa; la foto es solo `islabeya_avatar_id` (inc/avatar.php). */
// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- API del plugin.
add_filter( 'nsl_avatar_store', '__return_false' );
add_action(
	'init',
	static function () {
		remove_all_actions( 'nsl_update_avatar' );
	},
	99
);

/**
 * ¿Hay acceso con Google? Decisión del dueño (2026-12-24, revierte la del 2026-12-01): se activa con
 * `define( 'ISLABEYA_GOOGLE_LOGIN', true );` en wp-config.php y exige el plugin activo con Google habilitado y
 * probado. Sin la constante no hay botón y el formulario de correo y contraseña es la única vía.
 */
add_filter(
	'islabeya_social_login_enabled',
	static function () {
		return defined( 'ISLABEYA_GOOGLE_LOGIN' ) && ISLABEYA_GOOGLE_LOGIN
			&& class_exists( 'NextendSocialLogin', false ) && isset( NextendSocialLogin::$enabledProviders['google'] );
	}
);
add_filter(
	'islabeya_social_login_url',
	static function ( $url ) {
		return isset( NextendSocialLogin::$enabledProviders['google'] ) ? NextendSocialLogin::$enabledProviders['google']->getLoginUrl() : $url;
	}
);

add_action(
	'wp',
	static function () {
		// RA-9: ni el CSS ni el JS del plugin en las páginas públicas; el botón es del tema.
		remove_action( 'wp_head', 'NextendSocialLogin::styles', 100 );
		remove_action( 'wp_print_footer_scripts', 'NextendSocialLogin::scripts', 100 );
		// El aviso lo pinta el tema, no la ventana flotante de Nextend (con CSS y JS en línea).
		foreach ( $GLOBALS['wp_filter']['wp_print_footer_scripts']->callbacks ?? array() as $islabeya_callbacks ) {
			foreach ( $islabeya_callbacks as $islabeya_cb ) {
				if ( is_array( $islabeya_cb['function'] ) && $islabeya_cb['function'][0] instanceof NSL\Notices ) {
					remove_action( 'wp_print_footer_scripts', $islabeya_cb['function'], 10 );
				}
			}
		}
		$islabeya_alert = isset( $_GET['google'] ) ? islabeya_google_alert( sanitize_key( wp_unslash( $_GET['google'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige un aviso.
		if ( $islabeya_alert && function_exists( 'islabeya_auth_state' ) ) {
			islabeya_auth_state( array( 'alert' => $islabeya_alert ) );
		}
	},
	1
);
