<?php
/**
 * Pago de un pedido pendiente — tarjeta de RF-216 con el selector de método y los campos de la pasarela de T046
 * (checkout/payment-method.php y checkout.css). Sin direcciones ni datos personales.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-pay.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.2.0
 *
 * @var WC_Order $order
 * @var array    $available_gateways
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- ganchos y variables de las plantillas de WooCommerce.
$islabeya_multi = count( (array) $available_gateways ) > 1;
/* translators: %s: total del pedido. */
$islabeya_button = sprintf( __( 'Pagar %s', 'temaislabeya' ), html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ) );
?>
<section class="islabeya-done__card islabeya-done__card--pay">
	<span class="islabeya-done__icon islabeya-done__icon--pay"><?php islabeya_icon( 'credit-card' ); ?></span>
	<h1 class="islabeya-done__title"><?php esc_html_e( 'Finaliza el pago de tu pedido', 'temaislabeya' ); ?></h1>
	<p class="islabeya-done__text">
		<?php
		/* translators: 1: número de pedido, 2: total. */
		printf( wp_kses( __( 'Pedido <strong>%1$s</strong> · Total <strong>%2$s</strong>', 'temaislabeya' ), array( 'strong' => array() ) ), esc_html( $order->get_order_number() ), wp_kses_post( $order->get_formatted_order_total() ) );
		?>
	</p>

	<form id="order_review" method="post" class="islabeya-done__form">

		<?php do_action( 'woocommerce_pay_order_before_payment' ); ?>

		<div id="payment" class="islabeya-checkout-payment">
			<?php if ( $order->needs_payment() ) : ?>
				<ul class="wc_payment_methods payment_methods methods<?php echo $islabeya_multi ? '' : ' islabeya-pay--single'; ?>">
					<?php
					if ( ! empty( $available_gateways ) ) {
						foreach ( $available_gateways as $gateway ) {
							wc_get_template(
								'checkout/payment-method.php',
								array(
									'gateway'        => $gateway,
									'islabeya_multi' => $islabeya_multi,
								)
							);
						}
					} else {
						echo '<li class="islabeya-pay__none">';
						echo wp_kses_post( apply_filters( 'woocommerce_no_available_payment_methods_message', esc_html__( 'Sorry, it seems that there are no available payment methods for your location. Please contact us if you require assistance or wish to make alternate arrangements.', 'woocommerce' ) ) ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
						echo '</li>';
					}
					?>
				</ul>
			<?php endif; ?>
			<div class="form-row place-order">
				<input type="hidden" name="woocommerce_pay" value="1" />

				<?php wc_get_template( 'checkout/terms.php' ); ?>

				<?php do_action( 'woocommerce_pay_order_before_submit' ); ?>

				<?php echo apply_filters( 'woocommerce_pay_order_button_html', '<button type="submit" class="islabeya-btn islabeya-btn--block islabeya-checkout-place" id="place_order" value="' . esc_attr( $islabeya_button ) . '" data-value="' . esc_attr( $islabeya_button ) . '">' . esc_html( $islabeya_button ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- botón de WooCommerce. ?>

				<?php do_action( 'woocommerce_pay_order_after_submit' ); ?>

				<?php wp_nonce_field( 'woocommerce-pay', 'woocommerce-pay-nonce' ); ?>
			</div>
		</div>

	</form>
</section>
