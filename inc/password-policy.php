<?php
/**
 * Política de contraseñas (RF-218.CA2, D12): 8 caracteres, una letra y un número.
 * El PHP es la fuente; assets/js/password-policy.js es solo el espejo y recibe los textos de aquí.
 * Las cuentas existentes no se tocan: solo se valida al crear o cambiar una contraseña.
 *
 * @package IslaBeya
 */

/**
 * Reglas de la política. Mismo orden y códigos que el espejo JS.
 *
 * @return array<string,array{label:string,error:string}>
 */
function islabeya_password_policy_rules() {
	return array(
		'length' => array(
			'label' => __( 'Mínimo 8 caracteres', 'temaislabeya' ),
			'error' => __( 'Usa al menos 8 caracteres.', 'temaislabeya' ),
		),
		'letter' => array(
			'label' => __( 'Al menos una letra', 'temaislabeya' ),
			'error' => __( 'Incluye al menos una letra.', 'temaislabeya' ),
		),
		'number' => array(
			'label' => __( 'Al menos un número', 'temaislabeya' ),
			'error' => __( 'Incluye al menos un número.', 'temaislabeya' ),
		),
	);
}

/**
 * Códigos de las reglas que la contraseña no cumple.
 *
 * @param string $password Contraseña tal cual se escribió (sin recortar espacios).
 * @return string[]
 */
function islabeya_password_policy_failed( string $password ): array {
	$ok = array(
		'length' => mb_strlen( $password, 'UTF-8' ) >= 8, // Puntos de código, igual que [...str].length en JS.
		'letter' => 1 === preg_match( '/\p{L}/u', $password ),
		'number' => 1 === preg_match( '/\p{Nd}/u', $password ),
	);

	return array_keys( array_filter( $ok, static fn( $v ) => ! $v ) );
}

/**
 * Textos de error de las reglas incumplidas (vacía si cumple).
 *
 * @param string $password Contraseña a validar.
 * @return string[]
 */
function islabeya_password_policy_errors( string $password ): array {
	$rules = islabeya_password_policy_rules();

	return array_map(
		static fn( $code ) => $rules[ $code ]['error'],
		islabeya_password_policy_failed( $password )
	);
}

/**
 * Añade los errores de política a un WP_Error, un aviso por regla.
 *
 * @param WP_Error $errors   Errores a ampliar.
 * @param string   $password Contraseña ya sin barras de escape.
 */
function islabeya_password_policy_add_errors( WP_Error $errors, string $password ): void {
	$rules = islabeya_password_policy_rules();
	foreach ( islabeya_password_policy_failed( $password ) as $code ) {
		$errors->add( 'islabeya_password_' . $code, $rules[ $code ]['error'] );
	}
}

/** Registro de WooCommerce y de vendedor de Dokan (Dokan usa los filtros de WooCommerce). */
add_filter(
	'woocommerce_registration_errors',
	static function ( $errors ) {
		if ( $errors instanceof WP_Error && isset( $_POST['password'] ) && is_string( $_POST['password'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce ya verificó el nonce.
			islabeya_password_policy_add_errors( $errors, wp_unslash( $_POST['password'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Las contraseñas no se sanean.
		}
		return $errors;
	}
);

/** Restablecimiento (formulario de WooCommerce: password_1; wp-login: pass1). */
add_action(
	'validate_password_reset',
	static function ( $errors ) {
		foreach ( array( 'password_1', 'pass1' ) as $key ) {
			if ( $errors instanceof WP_Error && isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Lo verifica quien lanza el hook.
				islabeya_password_policy_add_errors( $errors, wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Las contraseñas no se sanean.
				break;
			}
		}
	}
);

/** Cambio en Mi cuenta: una contraseña vacía significa «no cambiar». */
add_action(
	'woocommerce_save_account_details_errors',
	static function ( $errors ) {
		if ( $errors instanceof WP_Error && ! empty( $_POST['password_1'] ) && is_string( $_POST['password_1'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce ya verificó el nonce.
			islabeya_password_policy_add_errors( $errors, wp_unslash( $_POST['password_1'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Las contraseñas no se sanean.
		}
	}
);

/** Datos para el espejo JS: textos y reglas salen de PHP. */
function islabeya_password_policy_script_data(): array {
	return array(
		'rules'     => islabeya_password_policy_rules(),
		'minLength' => 8,
		'ok'        => __( 'La contraseña cumple los requisitos.', 'temaislabeya' ),
		'missing'   => __( 'Aún falta:', 'temaislabeya' ),
	);
}

/** Espejo JS en las páginas donde se crea o cambia una contraseña. */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! islabeya_is_auth_page() ) {
			return;
		}
		wp_enqueue_script( 'islabeya-password-policy', get_template_directory_uri() . '/assets/js/password-policy.js', array(), '1.0', true );
		wp_localize_script( 'islabeya-password-policy', 'islabeyaPasswordPolicy', islabeya_password_policy_script_data() );
	}
);
