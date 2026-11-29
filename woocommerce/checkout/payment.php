<?php
/**
 * Checkout Payment Section
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/payment.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 9.8.0
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- ganchos y variables de las plantillas de WooCommerce.

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}

// IslaBeya (T045): este bloque es el paso «Método de pago» más el resumen y el botón de confirmar, así que
// WooCommerce lo refresca entero (fragmento .woocommerce-checkout-payment) con cada recálculo.
$islabeya_step = 'none' === islabeya_checkout_modo() ? 2 : 3;
?>
<div id="payment" class="woocommerce-checkout-payment islabeya-checkout-payment">
	<fieldset class="islabeya-checkout-step islabeya-checkout-step--payment" id="islabeya-step-<?php echo esc_attr( $islabeya_step ); ?>" data-step="<?php echo esc_attr( $islabeya_step ); ?>">
		<legend class="islabeya-checkout-step__header">
			<span class="islabeya-checkout-step__num"><?php echo esc_html( $islabeya_step ); ?></span>
			<h3 class="islabeya-checkout-step__title"><?php esc_html_e( 'Método de pago', 'temaislabeya' ); ?></h3>
		</legend>
		<div class="islabeya-checkout-step__body">
			<?php if ( WC()->cart && WC()->cart->needs_payment() ) : ?>
				<ul class="wc_payment_methods payment_methods methods<?php echo count( (array) $available_gateways ) > 1 ? '' : ' islabeya-pay--single'; ?>">
					<?php
					if ( ! empty( $available_gateways ) ) {
						foreach ( $available_gateways as $gateway ) {
							wc_get_template(
								'checkout/payment-method.php',
								array(
									'gateway'        => $gateway,
									'islabeya_multi' => count( $available_gateways ) > 1,
								)
							);
						}
					} else {
						echo '<li>';
						wc_print_notice( apply_filters( 'woocommerce_no_available_payment_methods_message', WC()->customer->get_billing_country() ? esc_html__( 'Sorry, it seems that there are no available payment methods. Please contact us if you require assistance or wish to make alternate arrangements.', 'woocommerce' ) : esc_html__( 'Please fill in your details above to see available payment methods.', 'woocommerce' ) ), 'notice' ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
						echo '</li>';
					}
					?>
				</ul>
			<?php endif; ?>
		</div>
		<div class="islabeya-checkout-step__actions">
			<button type="button" class="islabeya-link-button islabeya-checkout-btn islabeya-checkout-btn--back" data-step="<?php echo esc_attr( $islabeya_step ); ?>"><?php esc_html_e( 'Volver', 'temaislabeya' ); ?></button>
		</div>
	</fieldset>

	<div id="order_review" class="woocommerce-checkout-review-order">
		<?php wc_get_template( 'checkout/review-order.php' ); ?>
	</div>

	<div class="form-row place-order">
		<noscript>
			<?php
			/* translators: $1 and $2 opening and closing emphasis tags respectively */
			printf( esc_html__( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce' ), '<em>', '</em>' );
			?>
			<br/><button type="submit" class="button alt<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'woocommerce' ); ?></button>
		</noscript>

		<?php wc_get_template( 'checkout/terms.php' ); ?>

		<?php do_action( 'woocommerce_review_order_before_submit' ); ?>

		<?php echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="islabeya-btn islabeya-btn--block islabeya-checkout-place' . esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ) . '" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( wp_strip_all_tags( $order_button_text ) ) . '" data-value="' . esc_attr( wp_strip_all_tags( $order_button_text ) ) . '">' . wp_kses_post( $order_button_text ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- botón de WooCommerce. ?>

		<?php do_action( 'woocommerce_review_order_after_submit' ); ?>

		<?php /* translators: %s: enlace a los términos. */ ?>
		<p class="islabeya-checkout-legal"><?php islabeya_icon( 'shield-halved' ); ?><span><?php esc_html_e( 'Compra protegida ·', 'temaislabeya' ); ?> <?php printf( esc_html__( 'Al confirmar aceptas los %s', 'temaislabeya' ), '<a href="' . esc_url( islabeya_url( 'terms' ) ) . '">' . esc_html__( 'términos de IslaBeya', 'temaislabeya' ) . '</a>' ); ?></span></p>

		<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
	</div>
</div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
