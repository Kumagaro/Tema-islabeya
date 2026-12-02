<?php
/**
 * «Crea una contraseña nueva» (RF-219.CA1, DV-19): la pantalla de acceso de la REF con los requisitos de RF-218.CA2.
 * La pinta islabeya_auth_render() dentro del panel; WooCommerce valida la clave y cambia la contraseña.
 * Sin la clase lost_reset_password: con ella, el medidor de WooCommerce desactiva el botón hasta una contraseña «fuerte».
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- hook de WooCommerce.
?>
<form class="islabeya-auth__card woocommerce-ResetPassword" method="post" novalidate>
	<div class="islabeya-auth__heading">
		<h1 class="islabeya-auth__h1">Crea una contraseña nueva</h1>
		<p class="islabeya-auth__lead">Elige una contraseña que cumpla todos los requisitos.</p>
	</div>
	<?php islabeya_auth_alert(); ?>
	<?php
	islabeya_auth_field(
		array(
			'id'           => 'password_1',
			'name'         => 'password_1',
			'label'        => 'Nueva contraseña',
			'type'         => 'password',
			'autocomplete' => 'new-password',
			'placeholder'  => 'Crea una contraseña',
			'icon'         => 'lock',
			'required'     => true,
			'toggle'       => true,
			'policy'       => true,
			'describedby'  => 'reset-password-requirements',
		)
	);
	islabeya_auth_password_rules( 'reset-password-requirements', 'reset-password-feedback' );
	islabeya_auth_field(
		array(
			'id'           => 'password_2',
			'name'         => 'password_2',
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
	<input type="hidden" name="reset_key" value="<?php echo esc_attr( $args['key'] ); ?>">
	<input type="hidden" name="reset_login" value="<?php echo esc_attr( $args['login'] ); ?>">
	<input type="hidden" name="wc_reset_password" value="true">
	<?php do_action( 'woocommerce_resetpassword_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- hook de WooCommerce. ?>
	<?php wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>
	<button type="submit" class="islabeya-btn islabeya-btn--block islabeya-auth__submit">Guardar contraseña</button>
</form>
<?php do_action( 'woocommerce_after_reset_password_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- hook de WooCommerce. ?>
