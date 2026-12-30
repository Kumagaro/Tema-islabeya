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

// Opción A: cada método es un bloque grande (icono, nombre, explicación, marcas y marca de elegido).
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- variables de plantilla.
$islabeya_ui = array(
	'monei'              => array( 'credit-card', __( 'Tarjeta', 'temaislabeya' ), __( 'Crédito o débito', 'temaislabeya' ) ),
	'monei_apple_google' => array( 'wallet', 'Google Pay / Apple Pay', __( 'Paga con tu móvil, sin escribir la tarjeta', 'temaislabeya' ) ),
	'tropipay'           => array( 'wallet', '', __( 'Pago en la web de Tropipay', 'temaislabeya' ) ),
);
list( $islabeya_ico, $islabeya_title, $islabeya_note ) = $islabeya_ui[ $gateway->id ] ?? array( 'wallet', '', '' );
?>
<li class="wc_payment_method payment_method_<?php echo esc_attr( $gateway->id ); ?>">
	<input id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" <?php checked( $gateway->chosen, true ); ?> <?php echo $islabeya_single ? 'hidden' : ''; ?> data-order_button_text="<?php echo esc_attr( $gateway->order_button_text ); ?>" />

	<?php // Sin espacios antes del primer <span>: el JS de MONEI reescribe el primer nodo de texto de la etiqueta. ?>
	<label for="payment_method_<?php echo esc_attr( $gateway->id ); ?>"><span class="islabeya-pay-ico" aria-hidden="true"><?php islabeya_icon( $islabeya_ico ); ?></span>
		<span class="islabeya-pay-text">
			<span class="islabeya-pay-title"><?php echo wp_kses_post( $islabeya_title ? $islabeya_title : $gateway->get_title() ); ?></span>
			<?php if ( $islabeya_note ) : ?>
				<small class="islabeya-pay-note"><?php echo esc_html( $islabeya_note ); ?></small>
			<?php endif; ?>
		</span>
		<span class="islabeya-pay-icons">
			<?php if ( 'monei_apple_google' === $gateway->id && function_exists( 'WC_Monei' ) ) : // Fondos, no <img>: MONEI cambia el primero por el de Apple. ?>
				<?php foreach ( array( 'google' => 'Google Pay', 'apple' => 'Apple Pay' ) as $islabeya_mark => $islabeya_mark_name ) : ?>
					<span class="islabeya-pay-logo" role="img" aria-label="<?php echo esc_attr( $islabeya_mark_name ); ?>" style="background-image:url('<?php echo esc_url( WC_Monei()->image_url( $islabeya_mark . '-logo.svg' ) ); ?>')"></span>
				<?php endforeach; ?>
			<?php else : ?>
				<?php echo $gateway->get_icon(); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped */ // Las marcas de tarjeta aceptadas las añade el JS de MONEI. ?>
			<?php endif; ?>
		</span>
	</label>
	<?php if ( $gateway->has_fields() || $gateway->get_description() || 'tropipay' === $gateway->id ) : ?>
		<div class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?>">
			<?php if ( 'tropipay' === $gateway->id ) : ?>
				<p class="islabeya-pay-redirect"><?php islabeya_icon( 'arrow-right' ); ?><?php esc_html_e( 'Te llevaremos a Tropipay para completar el pago.', 'temaislabeya' ); ?></p>
			<?php endif; ?>
			<?php $gateway->payment_fields(); ?>
		</div>
	<?php endif; ?>
	<span class="islabeya-pay-frame" aria-hidden="true"></span>
</li>
