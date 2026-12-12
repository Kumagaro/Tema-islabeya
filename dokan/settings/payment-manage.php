<?php
/**
 * Configurar un método de cobro (WP-H4; sobrescribe dokan-lite/templates/settings/payment-manage.php).
 *
 * Conserva el formulario `#payment-form`, el nonce `dokan_payment_settings_nonce`, el contenedor `.payment-field-{método}`,
 * la llamada al callback del método (`$method['callback']`, que pinta sus campos) y la acción
 * `dokan_payment_settings_form_bottom`. Dokan guarda por AJAX (`action=dokan_settings`, `form_id=payment-form`).
 *
 * Variables de la plantilla: $current_user, $profile_info, $method, $method_key y, si vuelve de un alta externa,
 * $connect_status y $status_message.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- acciones, filtros y variables de Dokan que esta plantilla conserva.

$islabeya_title = apply_filters( 'dokan_payment_method_title', $method['title'], $method );
?>
<?php if ( isset( $status_message ) && ! empty( $status_message ) ) : ?>
	<div class="dokan-alert <?php echo ( 'success' === $connect_status ) ? 'dokan-alert-success' : 'dokan-alert-danger'; ?>">
		<?php echo wp_kses_post( $status_message ); ?>
	</div>
<?php endif; ?>

<p class="islabeya-set-back"><a class="islabeya-dsh-link" href="<?php echo esc_url( dokan_get_navigation_url( 'settings/payment' ) ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Volver a métodos de cobro', 'temaislabeya' ); ?></a></p>

<form method="post" id="payment-form" action="" class="dokan-form-horizontal islabeya-set-form" novalidate>

	<?php wp_nonce_field( 'dokan_payment_settings_nonce' ); ?>

	<section class="islabeya-set-card" aria-labelledby="islabeya-set-method-title">
		<div class="islabeya-set-card__head">
			<h2 class="islabeya-set-card__title" id="islabeya-set-method-title"><?php echo esc_html( $islabeya_title ); ?></h2>
			<p class="islabeya-set-card__lead"><?php esc_html_e( 'Guardamos estos datos solo para pagarte. Nadie más los ve.', 'temaislabeya' ); ?></p>
		</div>
		<fieldset class="islabeya-set-fieldset payment-field-<?php echo esc_attr( $method_key ); ?>">
			<legend class="islabeya-sr-only"><?php echo esc_html( $islabeya_title ); ?></legend>
			<div class="dokan-form-group">
				<?php call_user_func( $method['callback'], $profile_info ); ?>
			</div>
		</fieldset>
	</section>

	<?php do_action( 'dokan_payment_settings_form_bottom', $current_user, $profile_info ); ?>

	<?php if ( 'bank' !== $method_key ) : ?>
		<div class="islabeya-set-actions ajax_prev save">
			<input type="submit" name="dokan_update_payment_settings" class="islabeya-btn" value="<?php esc_attr_e( 'Guardar cambios', 'temaislabeya' ); ?>">
		</div>
	<?php endif; ?>
</form>
