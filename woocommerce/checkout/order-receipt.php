<?php
/**
 * Recibo (pago de un pedido tras el checkout) — tarjeta de RF-216 (T047). La pasarela pinta aquí su formulario
 * (`woocommerce_receipt_{método}`); sin direcciones ni datos personales.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/order-receipt.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.2.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;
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
	<?php islabeya_entrega_render_pedido( $order ); // Cómo se recibirá cada producto (snapshot del pedido). ?>
	<div class="islabeya-done__gateway">
		<?php do_action( 'woocommerce_receipt_' . $order->get_payment_method(), $order->get_id() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>
	</div>
</section>
