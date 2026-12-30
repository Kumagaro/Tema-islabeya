<?php
/**
 * Iniciar sesión (REF: modo `login`; RF-217). «Continuar con Apple» no se muestra (DV-10).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_state    = islabeya_auth_state();
$islabeya_redirect = isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo vuelve a la página de origen; se valida al usarlo.
?>
<form class="islabeya-auth__card" method="post" action="<?php echo esc_url( islabeya_auth_url( 'login' ) ); ?>" novalidate data-auth-login>
	<h1 class="islabeya-auth__h1">Inicia sesión</h1>
	<?php if ( $islabeya_state['status'] ) : ?>
		<p class="islabeya-auth__status" role="status"><?php echo esc_html( $islabeya_state['status'] ); ?></p>
	<?php endif; ?>
	<?php islabeya_auth_alert(); ?>
	<?php if ( islabeya_social_login_enabled() ) : ?>
		<a class="islabeya-auth__social" href="<?php echo esc_url( apply_filters( 'islabeya_social_login_url', '' ) ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/google-g.webp' ); ?>" alt="" width="18" height="18">Continuar con Google</a>
		<div class="islabeya-auth__or" aria-hidden="true"><span></span>o con tu correo<span></span></div>
	<?php endif; ?>
	<?php
	islabeya_auth_field(
		array(
			'id'           => 'login_email',
			'name'         => 'username',
			'label'        => 'Correo electrónico',
			'autocomplete' => 'username',
			'inputmode'    => 'email',
			'placeholder'  => 'nombre@correo.com',
			'icon'         => 'envelope',
			'value'        => $islabeya_state['values']['username'] ?? '',
			'required'     => true,
		)
	);
	?>
	<div class="islabeya-auth__stack">
		<?php
		islabeya_auth_field(
			array(
				'id'           => 'login_password',
				'name'         => 'password',
				'label'        => 'Contraseña',
				'type'         => 'password',
				'autocomplete' => 'current-password',
				'placeholder'  => 'Escribe tu contraseña',
				'icon'         => 'lock',
				'required'     => true,
				'toggle'       => true,
			)
		);
		?>
		<a class="islabeya-auth__link islabeya-auth__link--end" href="<?php echo esc_url( islabeya_auth_url( 'recover' ) ); ?>">¿Olvidaste tu contraseña?</a>
	</div>
	<label class="islabeya-auth__check">
		<input type="checkbox" name="rememberme" value="forever" checked> Recordarme
	</label>
	<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
	<?php if ( $islabeya_redirect ) : ?>
		<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $islabeya_redirect ); ?>">
	<?php endif; ?>
	<button type="submit" class="islabeya-btn islabeya-btn--block islabeya-auth__submit" name="islabeya_login" value="1" data-auth-submit>Ingresar</button>
	<a class="islabeya-btn islabeya-btn--secondary islabeya-btn--block islabeya-auth__guest" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php islabeya_icon( 'user' ); ?>Continuar como invitado</a>
	<p class="islabeya-auth__switch">¿Aún no tienes cuenta? <a class="islabeya-auth__link" href="<?php echo esc_url( islabeya_auth_url( 'register' ) ); ?>">Créala gratis</a></p>
</form>
