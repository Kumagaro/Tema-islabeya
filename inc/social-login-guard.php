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

/** Dirección de acceso con el aviso de rol (la pantalla lo pinta en `wp`, más abajo). */
function islabeya_google_role_url() {
	return add_query_arg( 'google', 'rol', islabeya_url( 'account' ) );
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
	return '' === $url ? islabeya_google_role_url() : $url;
}
add_filter( 'nsl_disabled_login_redirect_url', 'islabeya_google_disabled_redirect' );

/**
 * Una cuenta existente de otro rol no se enlaza sola por el correo (RF-217.CA3).
 *
 * @param bool        $allowed  Lo que ya decide el plugin.
 * @param object|null $provider Proveedor (no se usa).
 * @param int         $user_id  Usuario.
 * @return bool
 */
function islabeya_google_auto_link_allowed( $allowed, $provider = null, $user_id = 0 ) {
	if ( $allowed && ! islabeya_google_role_allowed( $user_id ) ) {
		$GLOBALS['islabeya_google_blocked'] = true;
		return false;
	}
	return $allowed;
}
add_filter( 'nsl_google_auto_link_allowed', 'islabeya_google_auto_link_allowed', 10, 3 );

/**
 * Tras un enlace bloqueado por rol, al aviso del tema.
 *
 * @param string $url Dirección del plugin.
 * @return string
 */
function islabeya_google_autolink_redirect( $url ) {
	return empty( $GLOBALS['islabeya_google_blocked'] ) ? $url : islabeya_google_role_url();
}
add_filter( 'nsl_autolink_error_redirect_url', 'islabeya_google_autolink_redirect' );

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
 * ¿Hay acceso con Google? Decisión del aprobador (2026-12-01): **fuera del lanzamiento**; se activa después con
 * `define( 'ISLABEYA_GOOGLE_LOGIN', true );` en wp-config.php. Además exige el plugin activo con Google habilitado
 * y probado (sin red). Sin la constante no hay botón y el formulario de correo y contraseña es la única vía.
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
		if ( isset( $_GET['google'] ) && 'rol' === $_GET['google'] && function_exists( 'islabeya_auth_state' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige un aviso.
			islabeya_auth_state( array( 'alert' => islabeya_google_role_alert() ) );
		}
	},
	1
);
