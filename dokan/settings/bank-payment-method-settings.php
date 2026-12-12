<?php
/**
 * Cuenta bancaria (WP-H4; sobrescribe dokan-lite/templates/settings/bank-payment-method-settings.php).
 *
 * Mismos nombres de campo (`settings[bank][ac_name|ac_type|ac_number|routing_number|bank_name|bank_addr|iban|swift|declaration]`),
 * mismos botones para Dokan (`.ajax_prev.save` con `dokan_update_payment_settings` y `.dokan_payment_disconnect_btn`, que su
 * JavaScript envía por AJAX) y el mismo filtro de etiquetas (`dokan_bank_payment_fields_placeholders`). Los obligatorios
 * (`$required_fields`) se validan antes de enviar con el error junto al campo; sin el atributo `required` para que no
 * salten además los mensajes de jQuery Validate.
 *
 * Variables de la plantilla: $ac_name, $ac_type, $routing_number, $ac_number, $bank_name, $bank_addr, $iban, $swift,
 * $save_or_add_btn_text, $required_fields, $fields_placeholders, $connected.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_stored   = (array) get_user_meta( dokan_get_current_user_id(), 'dokan_profile_settings', true );
$islabeya_declared = ! empty( $islabeya_stored['payment']['bank']['declaration'] );
$islabeya_label    = static function ( $key ) use ( $fields_placeholders ) {
	return ! empty( $fields_placeholders[ $key ]['label'] ) ? $fields_placeholders[ $key ]['label'] : '';
};
$islabeya_text     = array(
	'ac_name'        => array( $ac_name, 'text' ),
	'ac_number'      => array( $ac_number, 'text' ),
	'routing_number' => array( $routing_number, 'text' ),
	'bank_name'      => array( $bank_name, 'text' ),
	'iban'           => array( $iban, 'text' ),
	'swift'          => array( $swift, 'text' ),
);
$islabeya_save     = __( 'Save', 'dokan-lite' ) === $save_or_add_btn_text ? __( 'Guardar cambios', 'temaislabeya' ) : __( 'Añadir cuenta', 'temaislabeya' );
?>
<div class="dokan-bank-settings-template islabeya-set-grid" data-set-bank>
	<?php
	foreach ( array( 'ac_name', 'ac_type', 'ac_number', 'routing_number', 'bank_name', 'bank_addr', 'iban', 'swift' ) as $islabeya_key ) :
		$islabeya_id  = 'islabeya-bank-' . $islabeya_key;
		$islabeya_req = ! empty( $required_fields[ $islabeya_key ] );
		$islabeya_msg = $islabeya_req ? $required_fields[ $islabeya_key ] : '';
		$islabeya_box = 'islabeya-set-field' . ( in_array( $islabeya_key, array( 'bank_addr', 'ac_name' ), true ) ? ' islabeya-set-field--wide' : '' );
		?>
		<div class="<?php echo esc_attr( $islabeya_box ); ?>">
			<label class="islabeya-label" for="<?php echo esc_attr( $islabeya_id ); ?>">
				<?php echo esc_html( $islabeya_label( $islabeya_key ) ); ?>
				<?php if ( $islabeya_req ) : ?>
					<span class="islabeya-label__required" aria-hidden="true">*</span>
				<?php else : ?>
					<span class="islabeya-set-optional"><?php esc_html_e( '(opcional)', 'temaislabeya' ); ?></span>
				<?php endif; ?>
			</label>
			<?php if ( 'ac_type' === $islabeya_key ) : ?>
				<?php
				echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
					array(
						'id'          => $islabeya_id,
						'name'        => 'settings[bank][ac_type]',
						'options'     => array(
							'personal' => __( 'Personal', 'temaislabeya' ),
							'business' => __( 'Empresa', 'temaislabeya' ),
						),
						'value'       => $ac_type,
						'placeholder' => __( 'Elige el tipo de cuenta', 'temaislabeya' ),
						'attrs'       => array(
							'aria-describedby'  => $islabeya_id . '-err',
							'aria-required'     => $islabeya_req ? 'true' : null,
							'data-set-required' => $islabeya_req ? $islabeya_msg : null,
						),
					)
				);
				?>
			<?php elseif ( 'bank_addr' === $islabeya_key ) : ?>
				<textarea class="islabeya-field islabeya-set-textarea" id="<?php echo esc_attr( $islabeya_id ); ?>" name="settings[bank][bank_addr]" rows="3" aria-describedby="<?php echo esc_attr( $islabeya_id ); ?>-err"<?php echo $islabeya_req ? ' aria-required="true" data-set-required="' . esc_attr( $islabeya_msg ) . '"' : ''; ?>><?php echo esc_textarea( $bank_addr ); ?></textarea>
			<?php else : ?>
				<input class="islabeya-field" id="<?php echo esc_attr( $islabeya_id ); ?>" name="settings[bank][<?php echo esc_attr( $islabeya_key ); ?>]" type="text" value="<?php echo esc_attr( $islabeya_text[ $islabeya_key ][0] ); ?>" autocomplete="off" aria-describedby="<?php echo esc_attr( $islabeya_id ); ?>-err"<?php echo $islabeya_req ? ' aria-required="true" data-set-required="' . esc_attr( $islabeya_msg ) . '"' : ''; ?>>
			<?php endif; ?>
			<p class="islabeya-field-error" id="<?php echo esc_attr( $islabeya_id ); ?>-err" role="alert" hidden></p>
		</div>
	<?php endforeach; ?>

	<div class="islabeya-set-field islabeya-set-field--wide">
		<label class="islabeya-set-check" for="declaration">
			<input id="declaration" name="settings[bank][declaration]" type="checkbox"<?php checked( $islabeya_declared ); ?> aria-describedby="declaration-err" data-set-required="<?php esc_attr_e( 'Confirma que la cuenta bancaria es tuya.', 'temaislabeya' ); ?>">
			<span><?php echo esc_html( $islabeya_label( 'declaration' ) ); ?></span>
		</label>
		<p class="islabeya-field-error" id="declaration-err" role="alert" hidden></p>
	</div>

	<?php if ( ! empty( $fields_placeholders['form_caution']['label'] ) || ! empty( $fields_placeholders['form_caution']['placeholder'] ) ) : ?>
		<p class="islabeya-set-flash islabeya-set-flash--warn islabeya-set-field--wide" role="note">
			<?php islabeya_icon( 'triangle-exclamation' ); ?>
			<span><strong><?php echo esc_html( $fields_placeholders['form_caution']['label'] ?? '' ); ?>.</strong> <?php echo esc_html( $fields_placeholders['form_caution']['placeholder'] ?? '' ); ?></span>
		</p>
	<?php endif; ?>

	<?php if ( ! isset( $_GET['page'] ) || 'dokan-seller-setup' !== sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="islabeya-set-actions islabeya-set-field--wide">
			<button class="ajax_prev save islabeya-btn" type="submit" name="dokan_update_payment_settings"><?php echo esc_html( $islabeya_save ); ?></button>
			<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( dokan_get_navigation_url( 'settings/payment' ) ); ?>"><?php esc_html_e( 'Cancelar', 'temaislabeya' ); ?></a>
			<input type="hidden" name="dokan_update_payment_settings">
			<button class="ajax_prev disconnect dokan_payment_disconnect_btn islabeya-btn islabeya-btn--danger <?php echo $connected ? '' : 'dokan-hide'; ?>" type="button" name="settings[bank][disconnect]" data-set-confirm="<?php esc_attr_e( '¿Quieres desconectar esta cuenta bancaria? Tendrás que volver a añadirla para cobrar con ella.', 'temaislabeya' ); ?>"><?php esc_html_e( 'Desconectar cuenta', 'temaislabeya' ); ?></button>
		</div>
	<?php endif; ?>
</div>
