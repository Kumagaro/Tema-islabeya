<?php
/**
 * Compra de la ficha (REF: "Cantidad", "Comprar ahora" y "Añadir al carrito"/"Ir al carrito"), dentro del
 * formulario nativo de WooCommerce. "Comprar ahora" es otro botón de envío: añade y va al pago
 * (islabeya_buy_now_redirect). La papelera de "Ir al carrito" llega en F3 (ACLARAR-123).
 * Sin JS: campo de cantidad nativo y los dos botones envían el formulario.
 *
 * El HTML no depende del carrito (la ficha se cachea, RA-16): se pintan "Añadir al carrito" y el grupo
 * "Ir al carrito" + papelera, y product-card.js muestra uno u otro con el fragmento #islabeya-cart-ids.
 *
 * En los de una sola unidad que ya están en el carrito quedan solo "Ir al carrito" y "Eliminar".
 *
 * Args: 'product' (WC_Product).
 *
 * @see RF-214, DV-03, T039
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_product = $args['product'];
$islabeya_single  = $islabeya_product->is_sold_individually();
$islabeya_key     = $islabeya_single && $islabeya_product->is_type( 'simple' ) ? islabeya_cart_line_key( $islabeya_product->get_id() ) : '';
?>
<div class="islabeya-buy__qty">
	<?php if ( $islabeya_single ) : ?>
		<?php islabeya_solo_una_unidad(); // Sin campo, WooCommerce añade 1. ?>
	<?php else : ?>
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
	<?php endif; ?>
	<span class="islabeya-buy__stock" data-islabeya-stock><?php echo $islabeya_product->is_in_stock() ? esc_html__( 'Disponible', 'temaislabeya' ) : esc_html__( 'Agotado', 'temaislabeya' ); ?></span>
</div>
<div class="islabeya-buy__actions">
	<button type="submit" name="islabeya_buy_now" value="1" class="islabeya-btn islabeya-buy__now single_add_to_cart_button"<?php echo $islabeya_single ? ' data-islabeya-incart="no"' : ''; ?><?php echo $islabeya_key ? ' hidden' : ''; ?>><?php esc_html_e( 'Comprar ahora', 'temaislabeya' ); ?></button>
	<button type="submit" class="islabeya-btn islabeya-btn--light single_add_to_cart_button" data-islabeya-incart="no"<?php echo $islabeya_key ? ' hidden' : ''; ?>><?php esc_html_e( 'Añadir al carrito', 'temaislabeya' ); ?></button>
	<?php
	if ( $islabeya_single ) {
		get_template_part( 'template-parts/product/incart', null, array( 'product' => $islabeya_product, 'key' => $islabeya_key ) );
	} elseif ( $islabeya_product->is_type( 'simple' ) ) {
		?>
		<div class="islabeya-buy__incart" data-islabeya-incart="yes" hidden>
			<a class="islabeya-btn islabeya-btn--light" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-islabeya-cart-open><?php esc_html_e( 'Ir al carrito', 'temaislabeya' ); ?></a>
			<button type="button" class="islabeya-btn islabeya-btn--secondary islabeya-buy__del" data-islabeya-cart-remove="<?php echo esc_attr( $islabeya_product->get_id() ); ?>" aria-label="<?php esc_attr_e( 'Quitar del carrito', 'temaislabeya' ); ?>"><?php islabeya_icon( 'trash-can-regular' ); ?></button>
		</div>
		<?php
	}
	?>
</div>
