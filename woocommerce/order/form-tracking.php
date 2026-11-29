<?php
/**
 * Formulario de seguimiento de pedido (RF-227): número de pedido y correo, ambos obligatorios, en una tarjeta
 * como la de «Pedido confirmado» de la REF. POST normal, sin JS; mismo nonce y nombres de campo que el nativo.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 7.0.1
 *
 * @var string $state Estado de la consulta: form, invalid, error o limit.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- plantilla de WooCommerce; el nonce lo comprueba islabeya_track_init().
$state   = $state ?? 'form';
$message = islabeya_track_message( $state );
$limit   = 'limit' === $state;
$fields  = array(
	array( 'orderid', 'box', 'text', __( 'Número de pedido', 'temaislabeya' ), __( 'Lo encuentras en el correo de confirmación.', 'temaislabeya' ), 'off' ),
	array( 'order_email', 'envelope', 'email', __( 'Correo electrónico', 'temaislabeya' ), __( 'El que usaste al comprar.', 'temaislabeya' ), 'email' ),
);
?>
<section class="islabeya-track__card" aria-labelledby="islabeya-track-titulo">
	<h2 class="islabeya-track__title" id="islabeya-track-titulo"><?php esc_html_e( 'Consulta tu pedido', 'temaislabeya' ); ?></h2>
	<p class="islabeya-track__intro"><?php esc_html_e( 'Escribe el número de pedido y el correo con el que compraste. Te mostramos su estado y sus productos, sin datos personales.', 'temaislabeya' ); ?></p>

	<?php if ( $message ) : ?>
		<div class="islabeya-alert islabeya-track__alert" role="alert">
			<?php islabeya_icon( 'triangle-exclamation', 'islabeya-track__alert-icon' ); ?>
			<span><?php echo esc_html( $message ); ?></span>
		</div>
	<?php endif; ?>

	<form class="islabeya-track__form woocommerce-form woocommerce-form-track-order track_order" method="post" action="<?php echo esc_url( get_permalink() ); ?>">
		<?php do_action( 'woocommerce_order_tracking_form_start' ); ?>
		<?php foreach ( $fields as list( $name, $icon, $input_type, $label, $help, $auto ) ) : ?>
			<div class="islabeya-track__row">
				<label class="islabeya-label" for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?> <span class="islabeya-label__required" aria-hidden="true">*</span></label>
				<span class="islabeya-field-icon">
					<span class="islabeya-field-icon__icon"><?php islabeya_icon( $icon ); ?></span>
					<input class="islabeya-field" type="<?php echo esc_attr( $input_type ); ?>" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $name ); ?>" value="<?php echo isset( $_POST[ $name ] ) ? esc_attr( wc_clean( wp_unslash( $_POST[ $name ] ) ) ) : ''; ?>" autocomplete="<?php echo esc_attr( $auto ); ?>" aria-describedby="<?php echo esc_attr( $name ); ?>-ayuda" required<?php echo $message && ! $limit ? ' aria-invalid="true"' : ''; ?>>
				</span>
				<span class="islabeya-track__help" id="<?php echo esc_attr( $name ); ?>-ayuda"><?php echo esc_html( $help ); ?></span>
			</div>
		<?php endforeach; ?>
		<?php do_action( 'woocommerce_order_tracking_form' ); ?>
		<button type="submit" class="islabeya-btn islabeya-btn--block" name="track" value="1"><?php esc_html_e( 'Rastrear pedido', 'temaislabeya' ); ?></button>
		<?php wp_nonce_field( 'woocommerce-order_tracking', 'woocommerce-order-tracking-nonce' ); ?>
		<?php do_action( 'woocommerce_order_tracking_form_end' ); ?>
	</form>
</section>
