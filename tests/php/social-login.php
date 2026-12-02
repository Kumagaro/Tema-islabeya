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
}
foreach ( array( 'customer', 'seller' ) as $islabeya_role ) {
	if ( ! get_role( $islabeya_role ) ) {
		continue;
	}
	$islabeya_id = $islabeya_make( $islabeya_role );
	$islabeya_chk( "$islabeya_role permitido", true === apply_filters( 'nsl_google_is_login_allowed', true, null, $islabeya_id ) );
	$islabeya_chk( "$islabeya_role se enlaza", true === apply_filters( 'nsl_google_auto_link_allowed', true, null, $islabeya_id ) );
}
$islabeya_mixed = get_userdata( $islabeya_make( 'customer' ) );
$islabeya_mixed->add_role( 'administrator' );
$islabeya_chk( 'customer + administrator bloqueado', ! islabeya_google_role_allowed( $islabeya_mixed->ID ) );
$islabeya_chk( 'usuario inexistente bloqueado', ! islabeya_google_role_allowed( 0 ) );
$islabeya_chk( 'el plugin dice no, se respeta', false === apply_filters( 'nsl_google_is_login_allowed', false, null, $islabeya_make( 'customer' ) ) );

// El rechazo vuelve a la pantalla de acceso del tema con el aviso; si el plugin ya trae su dirección, no se toca.
$islabeya_chk( 'redirección propia', 'http://x/' === apply_filters( 'nsl_disabled_login_redirect_url', 'http://x/' ) );
$islabeya_chk( 'redirección al aviso', false !== strpos( apply_filters( 'nsl_disabled_login_redirect_url', '' ), 'google=rol' ) );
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

foreach ( $islabeya_ids as $islabeya_uid ) {
	wp_delete_user( $islabeya_uid );
}
echo $islabeya_fail ? 'FALLA: ' . implode( ', ', $islabeya_fail ) . "\n" : "OK: $islabeya_n comprobaciones\n";
exit( $islabeya_fail ? 1 : 0 );
