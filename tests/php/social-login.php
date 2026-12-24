<?php
/**
 * Autocomprobación del acceso con Google (T056, RF-217.CA3, P-005, P-062): llama a los filtros de
 * `inc/social-login-guard.php` con usuarios de cada rol. No usa la red ni las claves de Google. Se ejecuta con:
 * wp --path=<sitio> eval-file tests/php/social-login.php
 * Crea usuarios temporales y los borra al acabar.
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
$islabeya_sfx  = strtolower( wp_generate_password( 6, false, false ) );
$islabeya_ids  = array();
$islabeya_make = static function ( $role ) use ( &$islabeya_ids, $islabeya_sfx ) {
	$id             = wp_insert_user(
		array(
			'user_login' => "g-$role-$islabeya_sfx-" . count( $islabeya_ids ),
			'user_pass'  => wp_generate_password(),
			'user_email' => "g-$role-$islabeya_sfx" . count( $islabeya_ids ) . "@example.test",
			'role'       => $role,
		)
	);
	$islabeya_ids[] = $id;
	return $id;
};

// P-005 y P-062: roles bloqueados y permitidos, por el filtro del plugin y por el enlace automático.
foreach ( array( 'administrator', 'editor', 'shop_manager', 'subscriber' ) as $islabeya_role ) {
	$islabeya_id = $islabeya_make( $islabeya_role );
	$islabeya_chk( "$islabeya_role bloqueado", false === apply_filters( 'nsl_google_is_login_allowed', true, null, $islabeya_id ) );
	$islabeya_chk( "$islabeya_role no se enlaza", false === apply_filters( 'nsl_google_auto_link_allowed', true, null, $islabeya_id ) );
	$islabeya_chk( "$islabeya_role avisa de rol", 'rol' === $GLOBALS['islabeya_google_blocked'] );
}
foreach ( array( 'customer', 'seller' ) as $islabeya_role ) {
	if ( ! get_role( $islabeya_role ) ) {
		continue;
	}
	$islabeya_id = $islabeya_make( $islabeya_role );
	$islabeya_chk( "$islabeya_role permitido", true === apply_filters( 'nsl_google_is_login_allowed', true, null, $islabeya_id ) );
	$islabeya_chk( "$islabeya_role no se enlaza solo por el correo", false === apply_filters( 'nsl_google_auto_link_allowed', true, null, $islabeya_id ) );
	$islabeya_chk( "$islabeya_role avisa ya tienes cuenta", 'existe' === $GLOBALS['islabeya_google_blocked'] );
}
$islabeya_mixed = get_userdata( $islabeya_make( 'customer' ) );
$islabeya_mixed->add_role( 'administrator' );
$islabeya_chk( 'customer + administrator bloqueado', ! islabeya_google_role_allowed( $islabeya_mixed->ID ) );
$islabeya_chk( 'usuario inexistente bloqueado', ! islabeya_google_role_allowed( 0 ) );
$islabeya_chk( 'el plugin dice no, se respeta', false === apply_filters( 'nsl_google_is_login_allowed', false, null, $islabeya_make( 'customer' ) ) );

// El rechazo vuelve a la pantalla de acceso del tema con el aviso; si el plugin ya trae su dirección, no se toca.
$islabeya_chk( 'redirección propia', 'http://x/' === apply_filters( 'nsl_disabled_login_redirect_url', 'http://x/' ) );
$islabeya_chk( 'redirección al aviso', false !== strpos( apply_filters( 'nsl_disabled_login_redirect_url', '' ), 'google=rol' ) );
$islabeya_chk( 'enlace bloqueado: aviso del tema', false !== strpos( apply_filters( 'nsl_autolink_error_redirect_url', 'http://x/' ), 'google=' ) );
$islabeya_chk( 'registro rechazado: aviso del tema', false !== strpos( apply_filters( 'nsl_disabled_register_redirect_url', 'http://x/' ), 'google=correo' ) );
foreach ( array( 'rol', 'existe', 'correo', 'cancelado' ) as $islabeya_code ) {
	$islabeya_chk( "aviso $islabeya_code", ! empty( islabeya_google_alert( $islabeya_code )['title'] ) );
}
$islabeya_chk( 'código desconocido sin aviso', array() === islabeya_google_alert( 'x' ) );
$islabeya_chk( 'aviso con el texto de la spec', 'Esta cuenta debe entrar con su correo y contraseña.' === islabeya_google_role_alert()['title'] );

// Usuario nuevo = customer, aunque el rol por defecto sea otro.
$islabeya_new = $islabeya_make( 'subscriber' );
do_action( 'nsl_register_new_user', $islabeya_new, null );
$islabeya_chk( 'nuevo = customer', array( 'customer' ) === get_userdata( $islabeya_new )->roles );

// Correo: sin correo o no verificado se rechaza; verificado pasa.
$islabeya_prov = new class( true ) {
	public function __construct( private bool $ok ) {}
	public function getProviderEmailVerificationStatus() {
		return $this->ok;
	}
};
$islabeya_try  = static function ( $email, $ok ) use ( $islabeya_prov ) {
	$errors = new WP_Error();
	apply_filters( 'nsl_registration_user_data', array( 'email' => $email ), $ok ? $islabeya_prov : new class() {
		public function getProviderEmailVerificationStatus() {
			return false;
		}
	}, $errors );
	return (bool) $errors->get_error_code();
};
$islabeya_chk( 'sin correo rechazado', $islabeya_try( '', true ) );
$islabeya_chk( 'correo no verificado rechazado', $islabeya_try( 'a@example.test', false ) );
$islabeya_chk( 'correo verificado admitido', ! $islabeya_try( 'a@example.test', true ) );

// Sin foto de Google: el plugin no la guarda y nada escribe la foto propia.
$islabeya_chk( 'nsl_avatar_store = false', false === apply_filters( 'nsl_avatar_store', 1, $islabeya_new, null ) );
$islabeya_chk( 'sin nsl_update_avatar', ! has_action( 'nsl_update_avatar' ) );
$islabeya_chk( 'sin islabeya_avatar_id', '' === (string) get_user_meta( $islabeya_new, 'islabeya_avatar_id', true ) );
$islabeya_chk( 'sin avatar de Google', '' === (string) get_user_meta( $islabeya_new, 'user_avatar', true ) );

// Sin plugin activo, el botón no existe (la función solo mira la clase del plugin).
$islabeya_chk( 'botón según el plugin', islabeya_social_login_enabled() === ( class_exists( 'NextendSocialLogin', false ) && isset( NextendSocialLogin::$enabledProviders['google'] ) ) );

// Flujo interno de Nextend con un Google simulado (sin red): registro, enlace por correo, roles y cancelación.
if ( class_exists( 'NextendSocialLogin', false ) && isset( NextendSocialLogin::$enabledProviders['google'] ) ) {
	// Nextend deja un gancho `user_register` tras crear una cuenta: los usuarios de apoyo se crean antes de los flujos.
	$islabeya_pre   = array();
	foreach ( array( 'customer', 'seller', 'administrator', 'shop_manager', 'linked' ) as $islabeya_role ) {
		if ( get_role( 'linked' === $islabeya_role ? 'administrator' : $islabeya_role ) ) {
			$islabeya_pre[ $islabeya_role ] = $islabeya_make( 'linked' === $islabeya_role ? 'administrator' : $islabeya_role );
		}
	}
	add_filter( 'send_auth_cookies', '__return_false' );
	add_filter( 'pre_wp_mail', '__return_true' );
	add_filter(
		'wp_redirect',
		static function ( $url ) {
			throw new Exception( 'R|' . $url );
		},
		1
	);
	$islabeya_g    = new class() extends NextendSocialProviderGoogle {
		public $sim = array();
		public function getAuthUserData( $key ) {
			return $this->sim[ $key ] ?? '';
		}
		public function getProviderEmailVerificationStatus() {
			return ! empty( $this->sim['verified'] );
		}
		public function redirectWithAuthenticationError( $url ) {
			throw new Exception( 'E|' . $url );
		}
		public function redirectToLastLocation( $notice = false ) {
			throw new Exception( 'OK' );
		}
		public function redirectToLoginForm() {
			throw new Exception( 'LOGIN' );
		}
		public function deleteLoginPersistentData() {}
		public function deleteTokenPersistentData() {}
	};
	$islabeya_sim  = static function ( $email, $verified = true ) use ( $islabeya_sfx ) {
		static $n = 0;
		return array(
			'id'         => "g-$islabeya_sfx-" . ++$n,
			'email'      => $email,
			'first_name' => "Prueba$islabeya_sfx",
			'last_name'  => 'Google',
			'picture'    => 'https://example.test/foto.jpg',
			'verified'   => $verified,
		);
	};
	$islabeya_flow = static function ( $sim ) use ( $islabeya_g ) {
		$islabeya_g->sim = $sim;
		wp_set_current_user( 0 );
		try {
			( new NextendSocialUser( $islabeya_g, array() ) )->liveConnectGetUserProfile();
			return 'FIN';
		} catch ( Exception $e ) {
			return $e->getMessage();
		}
	};
	$islabeya_link = static function ( $sim ) use ( $islabeya_g ) {
		return (int) $islabeya_g->getUserIDByProviderIdentifier( $sim['id'] );
	};

	// Cuenta nueva con correo verificado: customer, enlazada, con sesión y sin foto de Google.
	$islabeya_s1 = $islabeya_sim( "g-nuevo-$islabeya_sfx@example.test" );
	$islabeya_r  = $islabeya_flow( $islabeya_s1 );
	$islabeya_u  = get_user_by( 'email', $islabeya_s1['email'] );
	$islabeya_chk( 'flujo nuevo: termina con sesión', 'OK' === $islabeya_r && $islabeya_u && get_current_user_id() === $islabeya_u->ID );
	if ( $islabeya_u ) {
		$islabeya_ids[] = $islabeya_u->ID;
		$islabeya_chk( 'flujo nuevo: rol customer', array( 'customer' ) === $islabeya_u->roles );
		$islabeya_chk( 'flujo nuevo: enlazada', $islabeya_link( $islabeya_s1 ) === $islabeya_u->ID );
		$islabeya_chk( 'flujo nuevo: sin foto', ! preg_grep( '/avatar/i', array_keys( get_user_meta( $islabeya_u->ID ) ) ) );
		$islabeya_chk( 'flujo enlazada: entra otra vez', 'OK' === $islabeya_flow( $islabeya_s1 ) && get_current_user_id() === $islabeya_u->ID );
	}

	// Correo sin verificar o ausente: no se crea la cuenta y vuelve al aviso.
	$islabeya_s2 = $islabeya_sim( "g-sinverif-$islabeya_sfx@example.test", false );
	$islabeya_r  = $islabeya_flow( $islabeya_s2 );
	$islabeya_chk( 'flujo sin verificar: aviso correo', false !== strpos( $islabeya_r, 'google=correo' ) && ! get_user_by( 'email', $islabeya_s2['email'] ) );
	$islabeya_chk( 'flujo sin correo: aviso correo', false !== strpos( $islabeya_flow( $islabeya_sim( '' ) ), 'google=correo' ) );

	// Correo de una cuenta existente: nunca se enlaza sola, sea cliente, vendedor o de otro rol.
	foreach ( array(
		'customer'      => 'existe',
		'seller'        => 'existe',
		'administrator' => 'rol',
		'shop_manager'  => 'rol',
	) as $islabeya_role => $islabeya_code ) {
		if ( ! isset( $islabeya_pre[ $islabeya_role ] ) ) {
			continue;
		}
		$islabeya_s3 = $islabeya_sim( get_userdata( $islabeya_pre[ $islabeya_role ] )->user_email );
		$islabeya_r  = $islabeya_flow( $islabeya_s3 );
		$islabeya_chk( "flujo $islabeya_role existente: aviso $islabeya_code", false !== strpos( $islabeya_r, "google=$islabeya_code" ) && 0 === $islabeya_link( $islabeya_s3 ) && 0 === get_current_user_id() );
	}

	// Administrador ya enlazado a mano: el filtro de rol corta la entrada.
	$islabeya_s4 = $islabeya_sim( "g-otro-$islabeya_sfx@example.test" );
	$islabeya_g->linkUserToProviderIdentifier( $islabeya_pre['linked'], $islabeya_s4['id'] );
	$islabeya_chk( 'flujo admin enlazado: rechazado con aviso', false !== strpos( $islabeya_flow( $islabeya_s4 ), 'google=rol' ) && 0 === get_current_user_id() );

	// Permiso cancelado en Google: vuelve con `error` y sin `code`.
	$_GET['error'] = 'access_denied';
	try {
		do_action( 'google_login_action_before', $islabeya_g );
		$islabeya_r = 'FIN';
	} catch ( Exception $e ) {
		$islabeya_r = $e->getMessage();
	}
	unset( $_GET['error'] );
	$islabeya_chk( 'cancelar: aviso cancelado', false !== strpos( $islabeya_r, 'google=cancelado' ) );
	wp_set_current_user( 0 );
}

foreach ( $islabeya_ids as $islabeya_uid ) {
	wp_delete_user( $islabeya_uid );
}
echo $islabeya_fail ? 'FALLA: ' . implode( ', ', $islabeya_fail ) . "\n" : "OK: $islabeya_n comprobaciones\n";
exit( $islabeya_fail ? 1 : 0 );
