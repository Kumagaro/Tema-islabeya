<?php
/**
 * Crear cuenta de comprador o de vendedor (REF: modo `register`; RF-218). El teléfono es opcional y lleva el
 * selector de prefijo de DV-16; la foto de la tienda y la dirección web automática son de T052.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_state  = islabeya_auth_state();
$islabeya_seller = $islabeya_state['seller'];
$islabeya_values = $islabeya_state['values'];
$islabeya_errors = $islabeya_state['errors'];
$islabeya_pchose = $islabeya_values['country'] ?? '';
$islabeya_phone  = isset( $islabeya_errors['phone'] );
?>
<form class="islabeya-auth__card" method="post"<?php echo $islabeya_seller ? ' enctype="multipart/form-data"' : ''; ?> action="<?php echo esc_url( islabeya_auth_url( $islabeya_seller ? 'seller' : 'register' ) ); ?>" novalidate>
	<nav class="islabeya-auth__seg" aria-label="¿Para qué usarás IslaBeya?">
		<a href="<?php echo esc_url( islabeya_auth_url( 'register' ) ); ?>"<?php echo $islabeya_seller ? '' : ' aria-current="page"'; ?>>Quiero comprar</a>
		<a href="<?php echo esc_url( islabeya_auth_url( 'seller' ) ); ?>"<?php echo $islabeya_seller ? ' aria-current="page"' : ''; ?>>Quiero vender</a>
	</nav>
	<h1 class="islabeya-auth__h1">Crea tu cuenta</h1>
	<?php islabeya_auth_alert(); ?>
	<?php
	islabeya_auth_field(
		array(
			'id'           => 'reg_fname',
			'name'         => 'fname',
			'label'        => 'Nombre',
			'autocomplete' => 'given-name',
			'placeholder'  => 'Ej. María',
			'icon'         => 'user',
			'value'        => $islabeya_values['fname'] ?? '',
			'required'     => true,
		)
	);
	islabeya_auth_field(
		array(
			'id'           => 'reg_lname',
			'name'         => 'lname',
			'label'        => 'Apellidos',
			'autocomplete' => 'family-name',
			'placeholder'  => 'Ej. González Pérez',
			'icon'         => 'user',
			'value'        => $islabeya_values['lname'] ?? '',
			'required'     => true,
		)
	);
	islabeya_auth_field(
		array(
			'id'           => 'reg_email',
			'name'         => 'email',
			'label'        => 'Correo electrónico',
			'autocomplete' => 'email',
			'inputmode'    => 'email',
			'placeholder'  => 'nombre@correo.com',
			'icon'         => 'envelope',
			'value'        => $islabeya_values['email'] ?? '',
			'required'     => true,
		)
	);
	?>
	<div class="islabeya-auth__field">
		<label class="islabeya-label" for="reg_phone">Teléfono <span class="islabeya-auth__optional">(opcional)</span></label>
		<div class="islabeya-auth__phone">
			<?php
			get_template_part(
				'template-parts/components/phone-prefix',
				null,
				array(
					'id'      => 'reg_phone_country',
					'name'    => 'phone_country',
					'value'   => isset( islabeya_phone_countries()[ $islabeya_pchose ] ) ? $islabeya_pchose : '',
					'invalid' => $islabeya_phone,
				)
			);
			?>
			<div class="islabeya-field-icon">
				<span class="islabeya-field-icon__icon"><?php islabeya_icon( 'phone' ); ?></span>
				<input class="islabeya-field" id="reg_phone" name="phone" type="tel" autocomplete="tel-national" placeholder="5 123 4567" value="<?php echo esc_attr( $islabeya_values['phone'] ?? '' ); ?>"<?php echo $islabeya_phone ? ' aria-invalid="true" aria-describedby="err-reg_phone"' : ''; ?>>
			</div>
		</div>
		<?php if ( $islabeya_phone ) : ?>
			<span class="islabeya-field-error" id="err-reg_phone"><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $islabeya_errors['phone'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php
	if ( $islabeya_seller ) {
		islabeya_auth_field(
			array(
				'id'           => 'reg_shopname',
				'name'         => 'shopname',
				'label'        => 'Nombre de la tienda',
				'autocomplete' => 'organization',
				'placeholder'  => 'Ej. Tienda La Esquina',
				'icon'         => 'store',
				'value'        => $islabeya_values['shopname'] ?? '',
				'required'     => true,
				'class'        => 'islabeya-auth__field--gap',
			)
		);
		?>
		<div class="islabeya-auth__field">
			<label class="islabeya-label" for="reg_logo">Logo de la tienda <span class="islabeya-auth__optional">(opcional)</span></label>
			<label class="islabeya-upl" for="reg_logo">
				<span class="islabeya-upl__thumb"><?php islabeya_icon( 'camera' ); ?><span class="islabeya-upl__img" hidden data-logo-preview><img alt=""></span></span>
				<span class="islabeya-upl__text"><span class="islabeya-upl__title" data-upl-name>Subir foto</span><span class="islabeya-upl__sub">JPG, PNG o WebP</span></span>
				<input class="islabeya-upl__input" id="reg_logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="reg_logo_hint" data-logo-file>
			</label>
			<span class="islabeya-auth__hint" id="reg_logo_hint">JPG, PNG o WebP, de hasta 5 MB. La recortamos en cuadrado. También puedes subirlo después.</span>
		</div>
		<?php
	}
	islabeya_auth_field(
		array(
			'id'           => 'reg_password',
			'name'         => 'password',
			'label'        => 'Contraseña',
			'type'         => 'password',
			'autocomplete' => 'new-password',
			'placeholder'  => 'Crea una contraseña',
			'icon'         => 'lock',
			'required'     => true,
			'toggle'       => true,
			'policy'       => true,
			'describedby'  => 'password-requirements',
			'class'        => 'islabeya-auth__field--gap',
		)
	);
	islabeya_auth_password_rules( 'password-requirements', 'password-feedback' );
	islabeya_auth_field(
		array(
			'id'           => 'reg_password_confirm',
			'name'         => 'password_confirm',
			'label'        => 'Confirma tu contraseña',
			'type'         => 'password',
			'autocomplete' => 'new-password',
			'placeholder'  => 'Repite tu contraseña',
			'icon'         => 'lock',
			'required'     => true,
			'toggle'       => true,
		)
	);
	?>
	<div class="islabeya-auth__terms">
		<label class="islabeya-auth__check islabeya-auth__check--terms">
			<input type="checkbox" name="terms" value="1" aria-required="true"<?php checked( ! empty( $islabeya_values['terms'] ) ); ?><?php echo isset( $islabeya_errors['terms'] ) ? ' aria-invalid="true" aria-describedby="err-reg_terms"' : ''; ?>>
			<span>Acepto los <a href="<?php echo esc_url( islabeya_url( 'terms' ) ); ?>" target="_blank" rel="noopener">Términos y condiciones<span class="islabeya-sr-only"> (se abre en otra pestaña)</span></a> y la <a href="<?php echo esc_url( islabeya_url( 'privacy' ) ); ?>" target="_blank" rel="noopener">Política de privacidad<span class="islabeya-sr-only"> (se abre en otra pestaña)</span></a> de IslaBeya. <span class="islabeya-label__required" aria-hidden="true">*</span></span>
		</label>
		<?php if ( isset( $islabeya_errors['terms'] ) ) : ?>
			<span class="islabeya-field-error" id="err-reg_terms"><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $islabeya_errors['terms'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
	<input type="hidden" name="tipo" value="<?php echo $islabeya_seller ? 'vendedor' : 'comprador'; ?>">
	<button type="submit" class="islabeya-btn islabeya-btn--block islabeya-auth__submit islabeya-auth__submit--cta" name="islabeya_register" value="1"><?php echo $islabeya_seller ? 'Crear cuenta de vendedor' : 'Crear cuenta'; ?></button>
	<p class="islabeya-auth__switch">¿Ya tienes cuenta? <a class="islabeya-auth__link" href="<?php echo esc_url( islabeya_auth_url( 'login' ) ); ?>">Inicia sesión</a></p>
</form>
