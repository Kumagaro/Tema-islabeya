<?php
/**
 * Seguridad (REF: «Cambiar contraseña»; RF-220): contraseña actual, nueva (política de T050 con su espejo JS) y
 * confirmación. Al cambiarla se cierran las sesiones de los demás dispositivos.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-acct__card" aria-labelledby="islabeya-account-title">
	<div class="islabeya-acct__head">
		<h2 id="islabeya-account-title"><?php esc_html_e( 'Cambiar contraseña', 'temaislabeya' ); ?></h2>
		<p><?php esc_html_e( 'Usa una contraseña que no utilices en otros sitios.', 'temaislabeya' ); ?></p>
	</div>
	<?php get_template_part( 'template-parts/account/saved' ); ?>
	<form class="islabeya-acct__form" method="post" action="<?php echo esc_url( islabeya_account_url( ISLABEYA_ACCOUNT_ENDPOINT ) ); ?>" novalidate data-account-guard="filled">
		<?php
		islabeya_auth_alert();
		islabeya_auth_field(
			array(
				'id'           => 'acct_password_current',
				'name'         => 'password_current',
				'label'        => 'Contraseña actual',
				'type'         => 'password',
				'autocomplete' => 'current-password',
				'placeholder'  => 'Escribe tu contraseña actual',
				'icon'         => 'lock',
				'required'     => true,
				'toggle'       => true,
			)
		);
		?>
		<div class="islabeya-acct__grid">
			<?php
			islabeya_auth_field(
				array(
					'id'           => 'acct_password_1',
					'name'         => 'password_1',
					'label'        => 'Nueva contraseña',
					'type'         => 'password',
					'autocomplete' => 'new-password',
					'placeholder'  => 'Crea una contraseña nueva',
					'icon'         => 'lock',
					'required'     => true,
					'toggle'       => true,
					'policy'       => true,
					'describedby'  => 'acct-password-requirements',
				)
			);
			islabeya_auth_field(
				array(
					'id'           => 'acct_password_2',
					'name'         => 'password_2',
					'label'        => 'Confirma la nueva contraseña',
					'type'         => 'password',
					'autocomplete' => 'new-password',
					'placeholder'  => 'Repite la nueva contraseña',
					'icon'         => 'lock',
					'required'     => true,
					'toggle'       => true,
				)
			);
			?>
		</div>
		<?php islabeya_auth_password_rules( 'acct-password-requirements', 'acct-password-feedback' ); ?>
		<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
		<input type="hidden" name="islabeya_account" value="seguridad">
		<div class="islabeya-acct__actions">
			<button type="submit" class="islabeya-btn islabeya-acct__submit" data-account-submit><?php esc_html_e( 'Actualizar contraseña', 'temaislabeya' ); ?></button>
		</div>
	</form>
</section>
