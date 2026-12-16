<?php
/**
 * Checkout shipping information form - VERSIÓN IslaBeya
 *
 * - SIEMPRE muestra la dirección de envío (sin checkbox "¿Enviar a otra dirección?").
 * - Sin notas de pedido (campos adicionales eliminados).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-shipping.php.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 * @global WC_Checkout $checkout
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- ganchos y variables de las plantillas de WooCommerce.
?>
<div class="woocommerce-shipping-fields">
	<?php // Modo con el que se pintó el paso: si la provincia lo cambia, el servidor lo devuelve de nuevo (islabeya_checkout_fragmento_entrega). ?>
	<input type="hidden" name="islabeya_step2_mode" value="<?php echo esc_attr( islabeya_checkout_modo() ); ?>" />
	<?php echo islabeya_entrega_paso_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. Aviso de formas de entrega, bloques y elección por producto. ?>
	<?php if ( true === WC()->cart->needs_shipping_address() ) : ?>

		<?php
		/**
		 * Obligatorio para WooCommerce: sin este flag marcado, el core y el JS
		 * tratan el envío como igual a la facturación y sobrescriben
		 * shipping_country con billing_country (p. ej. CR).
		 * El checkout de IslaBeya siempre usa dirección de envío separada (Cuba).
		 */
		?>
		<div id="ship-to-different-address" class="islabeya-ship-to-different">
			<input
				id="ship-to-different-address-checkbox"
				class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox"
				type="checkbox"
				name="ship_to_different_address"
				value="1"
				checked="checked"
				readonly
				aria-hidden="true"
				tabindex="-1"
			/>
		</div>

		<div class="shipping_address">

			<?php do_action( 'woocommerce_before_checkout_shipping_form', $checkout ); ?>

			<div class="woocommerce-shipping-fields__field-wrapper islabeya-checkout-fields">
				<?php
				// Campos nativos de WooCommerce en el orden de functions.php (la provincia de envío primero). Sin domicilio
				// ('recogida' o 'cabecera') no se piden municipio, dirección ni nº de casa; el destinatario o quien recoge
				// (nombre, teléfono y carnet) y la provincia se piden siempre.
				$islabeya_mode = islabeya_checkout_modo();
				foreach ( $checkout->get_checkout_fields( 'shipping' ) as $key => $field ) {
					if ( 'full' !== $islabeya_mode && in_array( $key, islabeya_checkout_campos_sin_cabecera(), true ) ) {
						continue;
					}
					if ( 'recogida' === $islabeya_mode && 'shipping_first_name' === $key ) {
						echo '<h4 class="islabeya-checkout-subtitle">' . esc_html__( 'Persona que recogerá', 'temaislabeya' ) . '</h4>';
						echo '<p class="islabeya-checkout-aviso">' . esc_html__( 'Indica quién recogerá el pedido en la tienda: nombre, teléfono y carnet de identidad.', 'temaislabeya' ) . '</p>';
					}
					woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
				}
				?>
			</div>

			<?php do_action( 'woocommerce_after_checkout_shipping_form', $checkout ); ?>

		</div>

	<?php endif; ?>
</div>

