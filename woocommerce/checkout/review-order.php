<?php
/**
 * Resumen del pedido del checkout (REF: Productos, Envío, Total). Los productos van en la columna «Tu pedido»
 * (form-checkout.php); aquí solo los importes, que calcula WooCommerce (D3). Va dentro de payment.php, así que
 * se refresca con el fragmento .woocommerce-checkout-payment.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 5.2.0
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- ganchos y variables de las plantillas de WooCommerce.

$islabeya_cart     = WC()->cart;
$islabeya_shipping = (float) $islabeya_cart->get_shipping_total() + (float) $islabeya_cart->get_shipping_tax();
?>
<div class="islabeya-review-table woocommerce-checkout-review-order-table">
	<div class="islabeya-review-table__fila">
		<?php /* translators: %d: número de productos. */ ?>
		<span class="islabeya-review-table__label"><?php echo esc_html( sprintf( __( 'Productos (%d)', 'temaislabeya' ), $islabeya_cart->get_cart_contents_count() ) ); ?></span>
		<span class="islabeya-review-table__valor"><?php echo wp_kses_post( $islabeya_cart->get_cart_subtotal() ); ?></span>
	</div>

	<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>

	<?php foreach ( $islabeya_cart->get_coupons() as $islabeya_code => $islabeya_coupon ) : ?>
		<div class="islabeya-review-table__fila cart-discount coupon-<?php echo esc_attr( sanitize_title( $islabeya_code ) ); ?>">
			<span class="islabeya-review-table__label"><?php wc_cart_totals_coupon_label( $islabeya_coupon ); ?></span>
			<span class="islabeya-review-table__valor"><?php wc_cart_totals_coupon_html( $islabeya_coupon ); ?></span>
		</div>
	<?php endforeach; ?>

	<?php foreach ( $islabeya_cart->get_fees() as $islabeya_fee ) : ?>
		<div class="islabeya-review-table__fila fee">
			<span class="islabeya-review-table__label"><?php echo esc_html( $islabeya_fee->name ); ?></span>
			<span class="islabeya-review-table__valor"><?php wc_cart_totals_fee_html( $islabeya_fee ); ?></span>
		</div>
	<?php endforeach; ?>

	<?php if ( wc_tax_enabled() && ! $islabeya_cart->display_prices_including_tax() ) : ?>
		<?php if ( 'itemized' === get_option( 'woocommerce_tax_total_display' ) ) : ?>
			<?php foreach ( $islabeya_cart->get_tax_totals() as $islabeya_code => $islabeya_tax ) : ?>
				<div class="islabeya-review-table__fila tax-rate tax-rate-<?php echo esc_attr( sanitize_title( $islabeya_code ) ); ?>">
					<span class="islabeya-review-table__label"><?php echo esc_html( $islabeya_tax->label ); ?></span>
					<span class="islabeya-review-table__valor"><?php echo wp_kses_post( $islabeya_tax->formatted_amount ); ?></span>
				</div>
			<?php endforeach; ?>
		<?php else : ?>
			<div class="islabeya-review-table__fila tax-total">
				<span class="islabeya-review-table__label"><?php echo esc_html( WC()->countries->tax_or_vat() ); ?></span>
				<span class="islabeya-review-table__valor"><?php wc_cart_totals_taxes_total_html(); ?></span>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>

	<div class="islabeya-review-table__fila">
		<span class="islabeya-review-table__label"><?php esc_html_e( 'Envío', 'temaislabeya' ); ?></span>
		<span class="islabeya-review-table__valor<?php echo $islabeya_shipping > 0 ? '' : ' islabeya-review-table__valor--free'; ?>"><?php echo $islabeya_shipping > 0 ? wp_kses_post( wc_price( $islabeya_shipping ) ) : esc_html__( 'Gratis', 'temaislabeya' ); ?></span>
	</div>

	<?php
	if ( function_exists( 'islabeya_checkout_cupon_columna_derecha' ) ) {
		islabeya_checkout_cupon_columna_derecha();
	}
	do_action( 'woocommerce_review_order_before_order_total' );
	?>

	<div class="islabeya-review-table__fila islabeya-review-table__fila--total order-total">
		<span class="islabeya-review-table__label"><?php esc_html_e( 'Total', 'temaislabeya' ); ?></span>
		<span class="islabeya-review-table__valor"><?php wc_cart_totals_order_total_html(); ?></span>
	</div>

	<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>
</div>
