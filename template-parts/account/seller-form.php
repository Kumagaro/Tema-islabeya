<?php
/**
 * Formulario «Vender en IslaBeya» para un comprador con sesión (WP-V): los datos de tienda del registro de vendedor
 * (nombre, dirección automática, teléfono con prefijo, logo) sin pedir otra vez correo ni contraseña. Funciona sin JS.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_state  = islabeya_auth_state();
$islabeya_values = $islabeya_state['values'];
$islabeya_errors = $islabeya_state['errors'];
$islabeya_parts  = islabeya_account_phone_parts( (string) get_user_meta( get_current_user_id(), 'billing_phone', true ) );
$islabeya_phone  = $islabeya_values['phone'] ?? $islabeya_parts['national'];
$islabeya_pais   = $islabeya_values['country'] ?? $islabeya_parts['country'];
$islabeya_perr   = $islabeya_errors['phone'] ?? '';
$islabeya_lerr   = $islabeya_errors['logo'] ?? '';
?>
<form class="islabeya-acct__form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( islabeya_seller_account_url() ); ?>" novalidate>
	<?php
	islabeya_auth_field(
		array(
			'id'           => 'acct_shopname',
			'name'         => 'shopname',
			'label'        => 'Nombre de la tienda',
			'autocomplete' => 'organization',
			'placeholder'  => 'Ej. Tienda La Esquina',
			'icon'         => 'store',
			'value'        => $islabeya_values['shopname'] ?? '',
			'required'     => true,
			'describedby'  => 'acct_shopname_hint',
		)
	);
	?>
	<p class="islabeya-auth__hint" id="acct_shopname_hint"><?php esc_html_e( 'La dirección web de tu tienda se crea sola a partir del nombre.', 'temaislabeya' ); ?></p>
	<div class="islabeya-auth__field">
		<label class="islabeya-label" for="acct_phone"><?php esc_html_e( 'Teléfono de la tienda', 'temaislabeya' ); ?> <span class="islabeya-auth__optional">(opcional)</span></label>
		<div class="islabeya-auth__phone">
			<?php
			get_template_part(
				'template-parts/components/phone-prefix',
				null,
				array(
					'id'      => 'acct_phone_country',
					'name'    => 'phone_country',
					'value'   => $islabeya_pais,
					'invalid' => (bool) $islabeya_perr,
				)
			);
			?>
			<div class="islabeya-field-icon">
				<span class="islabeya-field-icon__icon"><?php islabeya_icon( 'phone' ); ?></span>
				<input class="islabeya-field" id="acct_phone" name="phone" type="tel" autocomplete="tel-national" placeholder="5 123 4567" value="<?php echo esc_attr( $islabeya_phone ); ?>"<?php echo $islabeya_perr ? ' aria-invalid="true" aria-describedby="err-acct_phone"' : ''; ?>>
			</div>
		</div>
		<?php if ( $islabeya_perr ) : ?>
			<span class="islabeya-field-error" id="err-acct_phone"><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $islabeya_perr ); ?></span>
		<?php endif; ?>
	</div>
	<div class="islabeya-auth__field">
		<label class="islabeya-label" for="acct_logo"><?php esc_html_e( 'Logo de la tienda', 'temaislabeya' ); ?> <span class="islabeya-auth__optional">(opcional)</span></label>
		<label class="islabeya-upl" for="acct_logo">
			<span class="islabeya-upl__thumb"><?php islabeya_icon( 'camera' ); ?><span class="islabeya-upl__img" hidden data-logo-preview><img alt=""></span></span>
			<span class="islabeya-upl__text"><span class="islabeya-upl__title" data-upl-name>Subir foto</span><span class="islabeya-upl__sub">JPG, PNG o WebP</span></span>
			<input class="islabeya-upl__input" id="acct_logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="acct_logo_hint<?php echo $islabeya_lerr ? ' err-acct_logo' : ''; ?>"<?php echo $islabeya_lerr ? ' aria-invalid="true"' : ''; ?> data-logo-file>
		</label>
		<span class="islabeya-auth__hint" id="acct_logo_hint">JPG, PNG o WebP, de hasta 5 MB. La recortamos en cuadrado. También puedes subirlo después.</span>
		<?php if ( $islabeya_lerr ) : ?>
			<span class="islabeya-field-error" id="err-acct_logo"><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $islabeya_lerr ); ?></span>
		<?php endif; ?>
	</div>
	<div class="islabeya-auth__terms">
		<label class="islabeya-auth__check islabeya-auth__check--terms">
			<input type="checkbox" name="terms" value="1" aria-required="true"<?php checked( ! empty( $islabeya_values['terms'] ) ); ?><?php echo isset( $islabeya_errors['terms'] ) ? ' aria-invalid="true" aria-describedby="err-acct_terms"' : ''; ?>>
			<span>Acepto los <a href="<?php echo esc_url( islabeya_url( 'terms' ) ); ?>" target="_blank" rel="noopener">Términos y condiciones<span class="islabeya-sr-only"> (se abre en otra pestaña)</span></a> y la <a href="<?php echo esc_url( islabeya_url( 'privacy' ) ); ?>" target="_blank" rel="noopener">Política de privacidad<span class="islabeya-sr-only"> (se abre en otra pestaña)</span></a> de IslaBeya para vender. <span class="islabeya-label__required" aria-hidden="true">*</span></span>
		</label>
		<?php if ( isset( $islabeya_errors['terms'] ) ) : ?>
			<span class="islabeya-field-error" id="err-acct_terms"><?php islabeya_icon( 'circle-exclamation' ); ?><?php echo esc_html( $islabeya_errors['terms'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php if ( islabeya_seller_needs_approval() ) : ?>
		<p class="islabeya-seller__note"><?php esc_html_e( 'Un administrador revisará tu solicitud antes de activar la tienda. Te avisaremos por correo.', 'temaislabeya' ); ?></p>
	<?php endif; ?>
	<?php wp_nonce_field( 'islabeya_seller_convert', 'islabeya_seller_nonce' ); ?>
	<input type="hidden" name="islabeya_seller" value="convert">
	<div class="islabeya-acct__actions">
		<button type="submit" class="islabeya-btn islabeya-acct__submit"><?php esc_html_e( 'Abrir mi tienda', 'temaislabeya' ); ?></button>
	</div>
</form>
