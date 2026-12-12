<?php
/**
 * Métodos de cobro (WP-H4; sobrescribe dokan-lite/templates/settings/payment.php).
 *
 * Lista los métodos que el vendedor ya tiene configurados (con «Gestionar») y los que puede añadir, con los mismos
 * enlaces de Dokan (`settings/payment-manage-{método}` y `…-edit`). Conserva las acciones
 * `dokan_payment_settings_before_form` y `dokan_payment_settings_after_form`.
 *
 * Variables de la plantilla: $current_user, $profile_info, $methods, $unused_methods.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- acciones, filtros y variables de Dokan que esta plantilla conserva.

do_action( 'dokan_payment_settings_before_form', $current_user, $profile_info );
?>
<div class="dokan-payment-settings-summary islabeya-set-pay">
	<p class="islabeya-set-card__lead islabeya-set-pay__intro"><?php esc_html_e( 'Estos son los métodos con los que puedes cobrar lo que vendes. Configura al menos uno para poder solicitar tus retiros.', 'temaislabeya' ); ?></p>
	<p class="islabeya-field-error" id="vendor-dashboard-payment-settings-error" role="alert"></p>

	<section class="islabeya-set-card" id="dokan-payment-methods-listing-wrapper" aria-labelledby="islabeya-set-pay-title">
		<div class="islabeya-set-card__head">
			<h2 class="islabeya-set-card__title" id="islabeya-set-pay-title"><?php esc_html_e( 'Tus métodos de cobro', 'temaislabeya' ); ?></h2>
		</div>
		<?php if ( is_array( $methods ) && ! empty( $methods ) ) : ?>
			<ul class="islabeya-set-methods">
				<?php foreach ( $methods as $islabeya_key => $islabeya_method ) : ?>
					<?php $islabeya_title = apply_filters( 'dokan_payment_method_title', $islabeya_method['title'], $islabeya_method ); ?>
					<li class="islabeya-set-method">
						<img class="islabeya-set-method__icon" src="<?php echo esc_url( dokan_withdraw_get_method_icon( $islabeya_key ) ); ?>" alt="" width="40" height="40">
						<span class="islabeya-set-method__text">
							<strong><?php echo esc_html( $islabeya_title ); ?></strong>
							<?php if ( isset( $profile_info['payment'][ $islabeya_key ] ) && '' !== dokan_withdraw_get_method_additional_info( $islabeya_key ) ) : ?>
								<small><?php echo esc_html( dokan_withdraw_get_method_additional_info( $islabeya_key ) ); ?></small>
							<?php endif; ?>
						</span>
						<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( dokan_get_navigation_url( 'settings/payment-manage-' . $islabeya_key . '-edit' ) ); ?>"><?php esc_html_e( 'Gestionar', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php echo esc_html( $islabeya_title ); ?></span></a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="islabeya-set-empty"><?php esc_html_e( 'Todavía no has configurado ningún método de cobro.', 'temaislabeya' ); ?></p>
		<?php endif; ?>
	</section>

	<section class="islabeya-set-card" aria-labelledby="islabeya-set-pay-add-title">
		<div class="islabeya-set-card__head">
			<h2 class="islabeya-set-card__title" id="islabeya-set-pay-add-title"><?php esc_html_e( 'Añadir un método de cobro', 'temaislabeya' ); ?></h2>
		</div>
		<?php if ( is_array( $unused_methods ) && ! empty( $unused_methods ) ) : ?>
			<ul class="islabeya-set-methods">
				<?php foreach ( $unused_methods as $islabeya_key => $islabeya_method ) : ?>
					<?php $islabeya_title = apply_filters( 'dokan_payment_method_title', $islabeya_method['title'], $islabeya_method ); ?>
					<li class="islabeya-set-method">
						<img class="islabeya-set-method__icon" src="<?php echo esc_url( dokan_withdraw_get_method_icon( $islabeya_key ) ); ?>" alt="" width="40" height="40">
						<span class="islabeya-set-method__text"><strong><?php echo esc_html( $islabeya_title ); ?></strong></span>
						<a class="islabeya-btn" href="<?php echo esc_url( dokan_get_navigation_url( 'settings/payment-manage-' . $islabeya_key ) ); ?>"><?php esc_html_e( 'Añadir', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php echo esc_html( $islabeya_title ); ?></span></a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="islabeya-set-empty"><?php esc_html_e( 'No hay más métodos de cobro para añadir.', 'temaislabeya' ); ?></p>
		<?php endif; ?>
	</section>
</div>

<?php do_action( 'dokan_payment_settings_after_form', $current_user, $profile_info ); ?>
