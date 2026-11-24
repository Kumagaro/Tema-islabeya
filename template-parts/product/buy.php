<?php
/**
 * Compra de la ficha (REF: "Cantidad", "Comprar ahora" y "Añadir al carrito"/"Ir al carrito"), dentro del
 * formulario nativo de WooCommerce. "Comprar ahora" es otro botón de envío: añade y va al pago
 * (islabeya_buy_now_redirect). La papelera de "Ir al carrito" llega en F3 (ACLARAR-123).
 * Sin JS: campo de cantidad nativo y los dos botones envían el formulario.
 *
 * Args: 'product' (WC_Product), 'in_cart' (bool: solo en simples).
 *
 * @see RF-214, DV-03, T039
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_product = $args['product'];
$islabeya_in_cart = ! empty( $args['in_cart'] );
?>
<div class="islabeya-buy__qty">
	<span class="islabeya-buy__qty-label" aria-hidden="true"><?php esc_html_e( 'Cantidad', 'temaislabeya' ); ?></span>
	<div class="islabeya-qty" data-islabeya-qty>
		<button type="button" class="islabeya-qty__btn" data-step="-1" aria-label="<?php esc_attr_e( 'Menos', 'temaislabeya' ); ?>">−</button>
		<?php
		woocommerce_quantity_input(
			array(
				'min_value'   => $islabeya_product->get_min_purchase_quantity(),
				'max_value'   => $islabeya_product->get_max_purchase_quantity(),
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- valor reenviado por WooCommerce tras un error; wc_stock_amount lo sanea.
				'input_value' => isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : $islabeya_product->get_min_purchase_quantity(),
			)
		);
		?>
		<button type="button" class="islabeya-qty__btn" data-step="1" aria-label="<?php esc_attr_e( 'Más', 'temaislabeya' ); ?>">+</button>
	</div>
	<span class="islabeya-buy__stock" data-islabeya-stock><?php echo $islabeya_product->is_in_stock() ? esc_html__( 'Disponible', 'temaislabeya' ) : esc_html__( 'Agotado', 'temaislabeya' ); ?></span>
</div>
<div class="islabeya-buy__actions">
	<button type="submit" name="islabeya_buy_now" value="1" class="islabeya-btn islabeya-buy__now single_add_to_cart_button"><?php esc_html_e( 'Comprar ahora', 'temaislabeya' ); ?></button>
	<?php if ( $islabeya_in_cart ) : ?>
		<a class="islabeya-btn islabeya-btn--light" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Ir al carrito', 'temaislabeya' ); ?></a>
	<?php else : ?>
		<button type="submit" class="islabeya-btn islabeya-btn--light single_add_to_cart_button"><?php esc_html_e( 'Añadir al carrito', 'temaislabeya' ); ?></button>
	<?php endif; ?>
</div>
