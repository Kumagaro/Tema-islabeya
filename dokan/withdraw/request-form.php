<?php
/**
 * Formulario de solicitud de retiro (WP-H3; sobrescribe dokan-lite/templates/withdraw/request-form.php).
 *
 * Mismos campos, identificadores y nonce que el de Dokan (`#withdraw-method` / `withdraw_method`, `#withdraw-amount` /
 * `withdraw_amount`, nonce `dokan_withdraw_nonce` de la acción `dokan_withdraw`, botón `#dokan-withdraw-request-submit`):
 * el JavaScript de Dokan calcula la comisión y envía la petición AJAX `dokan_handle_withdraw_request`. El script del tema
 * valida antes (campo obligatorio, importe válido y no mayor que el saldo) y asocia los errores al campo.
 *
 * Variables de la plantilla: $payment_methods, $withdraw_charges, $withdraw_method, $amount.
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $payment_methods ) ) :
	?>
	<div class="dokan-alert dokan-alert-warning">
		<strong>
			<?php esc_html_e( 'No hay ningún método de cobro disponible. Configura uno para poder retirar tu saldo.', 'temaislabeya' ); ?>
			<a href="<?php echo esc_url( dokan_get_navigation_url( 'settings/payment' ) ); ?>"><?php esc_html_e( 'Configurar métodos de cobro', 'temaislabeya' ); ?></a>
		</strong>
	</div>
	<?php
	return;
endif;

$islabeya_balance = (float) dokan()->withdraw->get_user_balance( dokan_get_current_user_id() );
$islabeya_limit   = (float) dokan_get_option( 'withdraw_limit', 'dokan_withdraw', 0 );
?>
<div class="islabeya-ord-wform withdraw" id="dokan-handle-withdraw-request" data-balance="<?php echo esc_attr( wc_format_decimal( $islabeya_balance ) ); ?>" data-min="<?php echo esc_attr( wc_format_decimal( $islabeya_limit ) ); ?>" data-min-label="<?php echo esc_attr( wp_strip_all_tags( wc_price( $islabeya_limit ) ) ); ?>">
	<div class="islabeya-ord-field">
		<label class="islabeya-label" for="withdraw-method"><?php esc_html_e( 'Método de cobro', 'temaislabeya' ); ?> <span class="islabeya-label__required" aria-hidden="true">*</span></label>
		<span class="islabeya-select">
			<select class="islabeya-field" required name="withdraw_method" id="withdraw-method" data-isla-select>
				<?php foreach ( $payment_methods as $islabeya_method_name ) : ?>
					<?php
					$islabeya_fixed      = isset( $withdraw_charges[ $islabeya_method_name ]['fixed'] ) ? $withdraw_charges[ $islabeya_method_name ]['fixed'] : '';
					$islabeya_percentage = isset( $withdraw_charges[ $islabeya_method_name ]['percentage'] ) ? $withdraw_charges[ $islabeya_method_name ]['percentage'] : '';
					?>
					<option data-charge-fixed="<?php echo esc_attr( $islabeya_fixed ); ?>" data-charge-percentage="<?php echo esc_attr( $islabeya_percentage ); ?>" value="<?php echo esc_attr( $islabeya_method_name ); ?>" <?php selected( $withdraw_method, $islabeya_method_name ); ?>>
						<?php echo esc_html( dokan_withdraw_get_method_title( $islabeya_method_name ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</span>
	</div>

	<div class="islabeya-ord-field">
		<label class="islabeya-label" for="withdraw-amount"><?php esc_html_e( 'Importe a retirar', 'temaislabeya' ); ?> <span class="islabeya-label__required" aria-hidden="true">*</span></label>
		<div class="islabeya-ord-money">
			<span class="islabeya-ord-money__sym" aria-hidden="true"><?php echo esc_html( get_woocommerce_currency_symbol() ); ?></span>
			<input name="withdraw_amount" required class="wc_input_price islabeya-field" id="withdraw-amount" type="text" inputmode="decimal" autocomplete="off" placeholder="0<?php echo esc_attr( wc_get_price_decimal_separator() ); ?>00" value="<?php echo esc_attr( wc_format_localized_price( $amount ) ); ?>" aria-describedby="islabeya-withdraw-hint islabeya-withdraw-error">
		</div>
		<p class="islabeya-ord-hint" id="islabeya-withdraw-hint"><?php esc_html_e( 'Puedes retirar todo tu saldo o una parte.', 'temaislabeya' ); ?></p>
		<p class="islabeya-field-error" id="islabeya-withdraw-error" role="alert" hidden></p>
	</div>

	<dl class="islabeya-ord-wcalc">
		<div class="islabeya-ord-wcalc__row" id="dokan-withdraw-charge-section">
			<dt><?php esc_html_e( 'Comisión del retiro', 'temaislabeya' ); ?></dt>
			<dd id="dokan-withdraw-charge-section-text"></dd>
		</div>
		<div class="islabeya-ord-wcalc__row" id="dokan-withdraw-revivable-section">
			<dt><?php esc_html_e( 'Importe que recibirás', 'temaislabeya' ); ?></dt>
			<dd id="dokan-withdraw-revivable-section-text"></dd>
		</div>
	</dl>

	<div class="ajax_prev footer islabeya-ord-wform__actions">
		<?php wp_nonce_field( 'dokan_withdraw', 'dokan_withdraw_nonce' ); ?>
		<button type="submit" id="dokan-withdraw-request-submit" class="islabeya-btn"><?php esc_html_e( 'Enviar solicitud', 'temaislabeya' ); ?></button>
		<input type="hidden" name="dokan_handle_withdraw_request" value="approval">
	</div>
</div>
