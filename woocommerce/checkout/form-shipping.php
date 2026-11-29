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
				// Campos nativos de WooCommerce en el orden de functions.php (la provincia de envío primero).
				// 'reduced' (todo se recoge con esa provincia, RF-044.CA4): solo provincia y carnet del comprador.
				$islabeya_reduced = 'reduced' === islabeya_checkout_modo();
				$islabeya_billing = $checkout->get_checkout_fields( 'billing' );
				foreach ( $checkout->get_checkout_fields( 'shipping' ) as $key => $field ) {
					if ( $islabeya_reduced && 'shipping_state' !== $key && 'shipping_country' !== $key ) {
						continue;
					}
					woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
					if ( $islabeya_reduced && 'shipping_state' === $key ) {
						echo '<p class="islabeya-checkout-aviso">' . esc_html__( 'Con esta provincia, recogerás tu pedido en la tienda.', 'temaislabeya' ) . '</p>';
						if ( isset( $islabeya_billing['billing_identity_card'] ) ) {
							woocommerce_form_field( 'billing_identity_card', $islabeya_billing['billing_identity_card'], $checkout->get_value( 'billing_identity_card' ) );
						}
					}
				}
				?>
			</div>

			<?php do_action( 'woocommerce_after_checkout_shipping_form', $checkout ); ?>

		</div>

	<?php endif; ?>
</div>

