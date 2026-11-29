<?php
/**
 * Output a single payment method
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/payment-method.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see         https://woocommerce.com/document/template-structure/
 * @package     WooCommerce\Templates
 * @version     3.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// IslaBeya (T046): con una sola pasarela el radio va oculto (se sigue enviando) y solo se ve su caja. Sin JS todas
// las cajas están visibles; el CSS solo oculta las no elegidas con html.islabeya-js.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variable de plantilla.
$islabeya_single = isset( $islabeya_multi ) && ! $islabeya_multi;
?>
<li class="wc_payment_method payment_method_<?php echo esc_attr( $gateway->id ); ?>">
	<input id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" <?php checked( $gateway->chosen, true ); ?> <?php echo $islabeya_single ? 'hidden' : ''; ?> data-order_button_text="<?php echo esc_attr( $gateway->order_button_text ); ?>" />

	<label for="payment_method_<?php echo esc_attr( $gateway->id ); ?>">
		<span class="islabeya-pay-title"><?php echo wp_kses_post( $gateway->get_title() ); ?></span>
		<span class="islabeya-pay-icons"><?php echo $gateway->get_icon(); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ ?></span>
	</label>
	<?php if ( $gateway->has_fields() || $gateway->get_description() || 'tropipay' === $gateway->id ) : ?>
		<div class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?>">
			<?php if ( 'tropipay' === $gateway->id ) : ?>
				<p class="islabeya-pay-redirect"><?php islabeya_icon( 'arrow-right' ); ?><?php esc_html_e( 'Te llevaremos a Tropipay para completar el pago.', 'temaislabeya' ); ?></p>
			<?php endif; ?>
			<?php $gateway->payment_fields(); ?>
		</div>
	<?php endif; ?>
</li>
