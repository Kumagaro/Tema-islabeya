<?php
/**
 * Datos personales (REF: «Datos personales»; RF-220): vista con un lápiz por campo y edición. El teléfono lleva el
 * selector de prefijo de T053 y el servidor compone el E.164. La foto o el logo es el componente de T055 (photo.php).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_user  = wp_get_current_user();
$islabeya_state = islabeya_auth_state();
$islabeya_parts = islabeya_account_phone_parts( (string) get_user_meta( $islabeya_user->ID, 'billing_phone', true ) );
$islabeya_phone = islabeya_account_value( 'phone', $islabeya_parts['national'] );
$islabeya_pais  = islabeya_account_value( 'phone_country', $islabeya_parts['country'] );
$islabeya_done  = $islabeya_user->first_name && $islabeya_user->last_name && $islabeya_user->user_email;
$islabeya_url   = islabeya_account_url( 'edit-account' );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige vista o edición.
$islabeya_edit   = ! $islabeya_done || isset( $_GET['editar'] ) || $islabeya_state['errors'] || $islabeya_state['alert'];
$islabeya_dial   = islabeya_phone_countries()[ $islabeya_parts['country'] ]['dial'] ?? '';
$islabeya_stored = $islabeya_parts['national'] ? ( $islabeya_dial . ' ' . $islabeya_parts['national'] ) : '';
$islabeya_rows   = array(
	array( __( 'Nombre', 'temaislabeya' ), $islabeya_user->first_name, true ),
	array( __( 'Apellidos', 'temaislabeya' ), $islabeya_user->last_name, true ),
	array( __( 'Correo electrónico', 'temaislabeya' ), $islabeya_user->user_email, true, true ),
	array( __( 'Teléfono', 'temaislabeya' ), $islabeya_stored, true ),
	array( __( 'Tipo de cuenta', 'temaislabeya' ), islabeya_is_seller( $islabeya_user->ID ) ? __( 'Vendedor', 'temaislabeya' ) : __( 'Comprador', 'temaislabeya' ), false ),
);
?>
<section class="islabeya-acct__card" aria-labelledby="islabeya-account-title">
	<div class="islabeya-acct__head">
		<h2 id="islabeya-account-title"><?php esc_html_e( 'Datos personales', 'temaislabeya' ); ?></h2>
		<p><?php esc_html_e( 'Se usan para tus pedidos y para contactarte.', 'temaislabeya' ); ?></p>
	</div>
	<?php get_template_part( 'template-parts/account/saved' ); ?>
	<?php get_template_part( 'template-parts/account/photo' ); ?>

	<?php if ( ! $islabeya_edit ) : ?>
		<dl class="islabeya-acct__list">
			<?php foreach ( $islabeya_rows as $islabeya_row ) : ?>
				<div class="islabeya-acct__item">
					<dt><?php echo esc_html( $islabeya_row[0] ); ?></dt>
					<dd<?php echo '' === trim( (string) $islabeya_row[1] ) ? ' class="is-empty"' : ''; ?>>
						<span<?php echo ! empty( $islabeya_row[3] ) ? ' class="islabeya-acct__nowrap" title="' . esc_attr( $islabeya_row[1] ) . '"' : ''; ?>><?php echo esc_html( '' !== trim( (string) $islabeya_row[1] ) ? $islabeya_row[1] : __( 'Sin especificar', 'temaislabeya' ) ); ?></span>
						<?php if ( $islabeya_row[2] ) : ?>
							<a class="islabeya-acct__pen" href="<?php echo esc_url( add_query_arg( 'editar', '1', $islabeya_url ) ); ?>">
								<?php islabeya_icon( 'pen' ); ?>
								<span class="islabeya-sr-only"><?php echo esc_html( sprintf( /* translators: %s: nombre del dato. */ __( 'Editar %s', 'temaislabeya' ), $islabeya_row[0] ) ); ?></span>
							</a>
						<?php endif; ?>
					</dd>
				</div>
			<?php endforeach; ?>
		</dl>
	<?php else : ?>
		<form class="islabeya-acct__form" method="post" action="<?php echo esc_url( $islabeya_url ); ?>" novalidate<?php echo $islabeya_done && ! $islabeya_state['errors'] ? ' data-account-guard="changed"' : ''; ?>>
			<?php islabeya_auth_alert(); ?>
			<div class="islabeya-acct__grid">
				<?php
				islabeya_auth_field(
					array(
						'id'           => 'acct_first_name',
						'name'         => 'first_name',
						'label'        => 'Nombre',
						'autocomplete' => 'given-name',
						'placeholder'  => 'Ej. María',
						'icon'         => 'user',
						'value'        => islabeya_account_value( 'first_name', $islabeya_user->first_name ),
						'required'     => true,
					)
				);
				islabeya_auth_field(
					array(
						'id'           => 'acct_last_name',
						'name'         => 'last_name',
						'label'        => 'Apellidos',
						'autocomplete' => 'family-name',
						'placeholder'  => 'Ej. González Pérez',
						'icon'         => 'user',
						'value'        => islabeya_account_value( 'last_name', $islabeya_user->last_name ),
						'required'     => true,
					)
				);
				?>
			</div>
			<div class="islabeya-acct__grid">
				<?php
				islabeya_auth_field(
					array(
						'id'           => 'acct_email',
						'name'         => 'email',
						'label'        => 'Correo electrónico',
						'autocomplete' => 'email',
						'inputmode'    => 'email',
						'placeholder'  => 'nombre@correo.com',
						'icon'         => 'envelope',
						'value'        => islabeya_account_value( 'email', $islabeya_user->user_email ),
						'required'     => true,
					)
				);
				$islabeya_perr = $islabeya_state['errors']['phone'] ?? '';
				?>
				<div class="islabeya-auth__field">
					<label class="islabeya-label" for="acct_phone">Teléfono <span class="islabeya-auth__optional">(opcional)</span></label>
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
			</div>
			<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
			<input type="hidden" name="islabeya_account" value="datos">
			<div class="islabeya-acct__actions">
				<button type="submit" class="islabeya-btn islabeya-acct__submit" data-account-submit><?php echo esc_html( $islabeya_done ? __( 'Guardar cambios', 'temaislabeya' ) : __( 'Guardar datos', 'temaislabeya' ) ); ?></button>
				<?php if ( $islabeya_done ) : ?>
					<a class="islabeya-auth__link islabeya-auth__back" href="<?php echo esc_url( $islabeya_url ); ?>"><?php esc_html_e( 'Cancelar', 'temaislabeya' ); ?></a>
				<?php endif; ?>
			</div>
		</form>
	<?php endif; ?>
</section>
