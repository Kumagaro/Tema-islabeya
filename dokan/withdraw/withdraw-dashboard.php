<?php
/**
 * Pantalla de Retiros: saldo, solicitud, último pago y métodos (WP-H3; sobrescribe
 * dokan-lite/templates/withdraw/withdraw-dashboard.php).
 *
 * Conserva todas las acciones `dokan_withdraw_content_after_*` y el contenedor de métodos con su nonce
 * (`#dokan-withdraw-payment-method-list`, `data-security`, botones `.dokan-withdraw-make-default-button`, que maneja el
 * JavaScript de Dokan). La solicitud ya no abre una ventana de Dokan: el formulario va en la propia página
 * (`dokan_send_withdraw_request_popup_form_content`) con los mismos campos y la misma petición AJAX.
 *
 * Variables de la plantilla: $balance (HTML con formato), $withdraw_limit, $threshold, $payment_details (HTML),
 * $active_methods, $default_method.
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acciones de Dokan que esta plantilla conserva.

$islabeya_manual   = dokan_withdraw_is_manual_request_enabled();
$islabeya_history  = dokan_get_navigation_url( 'withdraw-requests' );
$islabeya_methods  = dokan_get_seller_active_withdraw_methods();
$islabeya_settings = dokan_get_navigation_url( 'settings/payment' );
?>
<div class="islabeya-ord-stats">
	<section class="islabeya-ord-card islabeya-ord-stat islabeya-ord-stat--balance" aria-labelledby="islabeya-withdraw-balance-title">
		<h2 class="islabeya-ord-stat__label" id="islabeya-withdraw-balance-title"><?php islabeya_icon( 'credit-card' ); ?><?php esc_html_e( 'Saldo disponible', 'temaislabeya' ); ?></h2>
		<p class="islabeya-ord-stat__value" id="islabeya-withdraw-balance"><?php echo wp_kses_post( $balance ); ?></p>
		<?php do_action( 'dokan_withdraw_content_after_balance' ); ?>
		<?php if ( $islabeya_manual ) : ?>
			<a class="islabeya-btn" href="#islabeya-withdraw-form"><?php esc_html_e( 'Solicitar retiro', 'temaislabeya' ); ?></a>
		<?php endif; ?>
		<?php do_action( 'dokan_withdraw_content_after_balance_button' ); ?>
	</section>

	<?php if ( 0 !== (float) $withdraw_limit ) : ?>
		<section class="islabeya-ord-card islabeya-ord-stat" aria-labelledby="islabeya-withdraw-min-title">
			<h2 class="islabeya-ord-stat__label" id="islabeya-withdraw-min-title"><?php esc_html_e( 'Importe mínimo', 'temaislabeya' ); ?></h2>
			<p class="islabeya-ord-stat__value islabeya-ord-stat__value--sm"><?php echo wp_kses_post( wc_price( $withdraw_limit ) ); ?></p>
			<p class="islabeya-ord-stat__hint"><?php esc_html_e( 'Es lo mínimo que puedes retirar en cada solicitud.', 'temaislabeya' ); ?></p>
		</section>
	<?php endif; ?>

	<?php if ( 0 !== (int) $threshold ) : ?>
		<section class="islabeya-ord-card islabeya-ord-stat" aria-labelledby="islabeya-withdraw-threshold-title">
			<h2 class="islabeya-ord-stat__label" id="islabeya-withdraw-threshold-title"><?php esc_html_e( 'Plazo de espera', 'temaislabeya' ); ?></h2>
			<p class="islabeya-ord-stat__value islabeya-ord-stat__value--sm">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: número de días. */
						_n( '%s día', '%s días', (int) $threshold, 'temaislabeya' ),
						number_format_i18n( (int) $threshold )
					)
				);
				?>
			</p>
			<p class="islabeya-ord-stat__hint"><?php esc_html_e( 'Los pedidos cuentan para tu saldo pasado este plazo.', 'temaislabeya' ); ?></p>
		</section>
	<?php endif; ?>
</div>

<?php do_action( 'dokan_withdraw_content_after_balance_section' ); ?>

<?php if ( $islabeya_manual ) : ?>
	<section class="islabeya-ord-card islabeya-ord-request" id="islabeya-withdraw-form" tabindex="-1" aria-labelledby="islabeya-withdraw-form-title">
		<h2 class="islabeya-ord-card__title" id="islabeya-withdraw-form-title"><?php esc_html_e( 'Solicitar un retiro', 'temaislabeya' ); ?></h2>
		<div id="withdraw-request-popup" class="islabeya-ord-request__body">
			<div id="dokan-send-withdraw-request-popup-form">
				<?php do_action( 'dokan_send_withdraw_request_popup_form_content' ); ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<section class="islabeya-ord-card" aria-labelledby="islabeya-withdraw-last-title">
	<div class="islabeya-ord-card__head">
		<h2 class="islabeya-ord-card__title" id="islabeya-withdraw-last-title"><?php esc_html_e( 'Último pago', 'temaislabeya' ); ?></h2>
		<a class="islabeya-btn islabeya-btn--secondary" id="dokan-withdraw-display-requests-button" href="<?php echo esc_url( $islabeya_history ); ?>"><?php esc_html_e( 'Ver historial de retiros', 'temaislabeya' ); ?></a>
	</div>
	<p class="islabeya-ord-last"><?php echo wp_kses_post( $payment_details ); ?></p>
	<?php do_action( 'dokan_withdraw_content_after_last_payment' ); ?>
	<?php do_action( 'dokan_withdraw_content_after_last_payment_button' ); ?>
</section>

<?php
// Solicitudes pendientes (Dokan las imprime con este gancho, tras el último pago): solo hay tarjeta si hay algo.
ob_start();
do_action( 'dokan_withdraw_content_after_last_payment_section' );
$islabeya_after_last = trim( ob_get_clean() );
if ( '' !== $islabeya_after_last ) :
	?>
	<section class="islabeya-ord-card islabeya-ord-pending">
		<?php echo $islabeya_after_last; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- salida de plantillas de Dokan y del tema. ?>
	</section>
<?php endif; ?>

<?php do_action( 'dokan_withdraw_content_after_payment_details_section' ); ?>

<section class="islabeya-ord-card" id="dokan-withdraw-payment-method-list" data-security="<?php echo esc_attr( wp_create_nonce( 'dokan_withdraw_make_default' ) ); ?>" aria-labelledby="islabeya-withdraw-methods-title">
	<h2 class="islabeya-ord-card__title" id="islabeya-withdraw-methods-title"><?php esc_html_e( 'Métodos de cobro', 'temaislabeya' ); ?></h2>
	<?php if ( empty( $active_methods ) ) : ?>
		<p class="islabeya-ord-last"><?php esc_html_e( 'El administrador todavía no ha activado métodos de cobro.', 'temaislabeya' ); ?></p>
	<?php else : ?>
		<ul class="islabeya-ord-methods">
			<?php
			foreach ( $active_methods as $islabeya_method ) :
				$islabeya_icon     = dokan_withdraw_get_method_icon( $islabeya_method );
				$islabeya_info     = dokan_withdraw_get_method_additional_info( $islabeya_method );
				$islabeya_title    = dokan_withdraw_get_method_title( $islabeya_method );
				$islabeya_has_data = in_array( $islabeya_method, $islabeya_methods, true );
				?>
				<li class="islabeya-ord-method">
					<span class="islabeya-ord-method__id">
						<img src="<?php echo esc_url( $islabeya_icon ); ?>" width="40" height="40" alt="" class="dokan-withdraw-method-logo">
						<span class="islabeya-ord-method__text">
							<strong><?php echo esc_html( $islabeya_title ); ?></strong>
							<?php if ( $islabeya_info ) : ?>
								<small><?php echo esc_html( $islabeya_info ); ?></small>
							<?php endif; ?>
						</span>
					</span>
					<span class="islabeya-ord-method__action">
						<?php if ( $islabeya_has_data && $default_method === $islabeya_method ) : ?>
							<span class="islabeya-ord-badge islabeya-ord-badge--ok"><?php islabeya_icon( 'circle-check' ); ?><?php esc_html_e( 'Predeterminado', 'temaislabeya' ); ?></span>
						<?php elseif ( $islabeya_has_data ) : ?>
							<button type="button" class="islabeya-btn islabeya-btn--secondary dokan-withdraw-make-default-button" data-method="<?php echo esc_attr( $islabeya_method ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: método de cobro. */ __( 'Usar %s como método predeterminado', 'temaislabeya' ), $islabeya_title ) ); ?>"><?php esc_html_e( 'Usar como predeterminado', 'temaislabeya' ); ?></button>
						<?php else : ?>
							<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( $islabeya_settings ); ?>" data-method="<?php echo esc_attr( $islabeya_method ); ?>"><?php esc_html_e( 'Configurar', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php echo esc_html( $islabeya_title ); ?></span></a>
						<?php endif; ?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php do_action( 'dokan_withdraw_content_after_payment_methods_list' ); ?>
</section>

<?php do_action( 'dokan_withdraw_content_after_payment_methods_section' ); ?>
