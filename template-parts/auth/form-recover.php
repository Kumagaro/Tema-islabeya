<?php
/**
 * Recuperar contraseña y «Revisa tu correo» (REF: modo `recover`, formulario y estado enviado; RF-219).
 * El mensaje de «enviado» no cambia exista o no la cuenta.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_state = islabeya_auth_state();
?>
<div class="islabeya-auth__card">
	<a class="islabeya-auth__link islabeya-auth__back" href="<?php echo esc_url( islabeya_auth_url( 'login' ) ); ?>"><?php islabeya_icon( 'chevron-left' ); ?>Volver a iniciar sesión</a>
	<?php if ( $islabeya_state['sent'] ) : ?>
		<div class="islabeya-auth__sent" role="status">
			<span class="islabeya-auth__sent-icon"><?php islabeya_icon( 'envelope' ); ?></span>
			<h1 class="islabeya-auth__h1">Revisa tu correo</h1>
			<p class="islabeya-auth__lead">Si existe una cuenta con <strong><?php echo esc_html( $islabeya_state['email'] ); ?></strong>, recibirás un enlace para restablecer tu contraseña en los próximos minutos.</p>
			<a class="islabeya-btn islabeya-btn--block islabeya-auth__submit" href="<?php echo esc_url( islabeya_auth_url( 'login' ) ); ?>">Volver a iniciar sesión</a>
			<form method="post" action="<?php echo esc_url( islabeya_auth_url( 'recover' ) ); ?>" class="islabeya-auth__resend">
				<input type="hidden" name="user_login" value="<?php echo esc_attr( $islabeya_state['email'] ); ?>">
				<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
				<button type="submit" class="islabeya-auth__link islabeya-auth__linkbtn" name="islabeya_recover" value="1">¿No te llegó? Reenviar enlace</button>
			</form>
		</div>
	<?php else : ?>
		<form class="islabeya-auth__card islabeya-auth__card--inner" method="post" action="<?php echo esc_url( islabeya_auth_url( 'recover' ) ); ?>" novalidate>
			<div class="islabeya-auth__heading">
				<h1 class="islabeya-auth__h1">¿Olvidaste tu contraseña?</h1>
				<p class="islabeya-auth__lead" id="recover-lead">Escribe el correo de tu cuenta y te enviaremos un enlace para crear una nueva.</p>
			</div>
			<?php islabeya_auth_alert(); ?>
			<?php
			islabeya_auth_field(
				array(
					'id'           => 'recover_email',
					'name'         => 'user_login',
					'label'        => 'Correo electrónico',
					'autocomplete' => 'email',
					'inputmode'    => 'email',
					'placeholder'  => 'nombre@correo.com',
					'icon'         => 'envelope',
					'value'        => $islabeya_state['values']['user_login'] ?? '',
					'describedby'  => 'recover-lead',
				)
			);
			?>
			<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
			<button type="submit" class="islabeya-btn islabeya-btn--block islabeya-auth__submit" name="islabeya_recover" value="1">Enviar enlace</button>
		</form>
	<?php endif; ?>
</div>
