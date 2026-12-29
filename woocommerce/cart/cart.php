<?php
/**
 * Página del carrito (RF-215.CA3, DV-19): para quien llega sin JS (o al enlace directo). Usa los componentes
 * del carrito lateral: líneas con caja de 72 px, cantidad, "Eliminar", subtotal y "Finalizar compra".
 * Formulario nativo de WooCommerce (C-5): cambia cantidades con "Actualizar carrito" y elimina con su enlace
 * con nonce. Sin `noindex` en el HTML: lo pone islabeya_cart_page_robots() (RNF-205).
 *
 * @see RF-215, DV-07, DV-15, DV-19, T043
 *
 * @package WooCommerce\Templates
 * @version 10.1.0
 */

defined( 'ABSPATH' ) || exit;

$islabeya_cart   = WC()->cart;
$islabeya_estado = islabeya_checkout_estado();

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- ganchos de WooCommerce en su plantilla.
do_action( 'woocommerce_before_cart' );
?>
<div class="islabeya-cart-page">
	<?php /* translators: %d: número de productos. */ ?>
	<h1 class="islabeya-cart-page__title"><?php echo esc_html( sprintf( __( 'Tu carrito (%d)', 'temaislabeya' ), $islabeya_cart->get_cart_contents_count() ) ); ?></h1>
	<form class="woocommerce-cart-form islabeya-cart-page__form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
		<?php do_action( 'woocommerce_before_cart_table' ); ?>
		<ul class="islabeya-cart__list islabeya-cart-page__list">
			<?php
			do_action( 'woocommerce_before_cart_contents' );
			foreach ( $islabeya_cart->get_cart() as $islabeya_key => $islabeya_item ) :
				$islabeya_product = apply_filters( 'woocommerce_cart_item_product', $islabeya_item['data'], $islabeya_item, $islabeya_key );
				if ( ! $islabeya_product || ! $islabeya_product->exists() || $islabeya_item['quantity'] < 1 || ! apply_filters( 'woocommerce_cart_item_visible', true, $islabeya_item, $islabeya_key ) ) {
					continue;
				}
				$islabeya_name = $islabeya_product->get_name();
				$islabeya_link = $islabeya_product->is_visible() ? $islabeya_product->get_permalink( $islabeya_item ) : '';
				?>
				<li class="islabeya-cart__item">
					<span class="islabeya-cart__media" aria-hidden="true"><?php echo $islabeya_product->get_image( 'thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce. ?></span>
					<div class="islabeya-cart__info">
						<?php if ( $islabeya_link ) : ?>
							<a class="islabeya-cart__name" href="<?php echo esc_url( $islabeya_link ); ?>"><?php echo esc_html( $islabeya_name ); ?></a>
						<?php else : ?>
							<span class="islabeya-cart__name"><?php echo esc_html( $islabeya_name ); ?></span>
						<?php endif; ?>
						<?php echo wc_get_formatted_cart_item_data( $islabeya_item ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce (atributos de la variación). ?>
						<span class="islabeya-cart__line"><?php echo wp_kses_post( $islabeya_cart->get_product_subtotal( $islabeya_product, $islabeya_item['quantity'] ) ); ?></span>
						<?php echo islabeya_cart_entrega_html( $islabeya_estado['lineas'][ $islabeya_key ] ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
						<?php echo islabeya_cart_line_aviso_html( $islabeya_product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
						<div class="islabeya-cart__row">
							<?php
							if ( $islabeya_product->is_sold_individually() ) {
								printf( '<input type="hidden" name="cart[%s][qty]" value="1">', esc_attr( $islabeya_key ) );
								islabeya_solo_una_unidad();
							} else {
								woocommerce_quantity_input(
									array(
										'input_name'   => "cart[{$islabeya_key}][qty]",
										'input_value'  => $islabeya_item['quantity'],
										'max_value'    => $islabeya_product->get_max_purchase_quantity(),
										'min_value'    => '0',
										'product_name' => $islabeya_name,
									),
									$islabeya_product
								);
							}
							?>
							<?php /* translators: %s: producto. */ ?>
							<a class="islabeya-cart__del" href="<?php echo esc_url( wc_get_cart_remove_url( $islabeya_key ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Eliminar %s del carrito', 'temaislabeya' ), $islabeya_name ) ); ?>"><?php islabeya_icon( 'trash-can-regular' ); ?><?php esc_html_e( 'Eliminar', 'temaislabeya' ); ?></a>
						</div>
					</div>
				</li>
				<?php
			endforeach;
			do_action( 'woocommerce_cart_contents' );
			?>
		</ul>
		<div class="islabeya-cart-page__actions">
			<button type="submit" class="islabeya-btn islabeya-btn--secondary" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'woocommerce' ); ?>"><?php esc_html_e( 'Actualizar carrito', 'temaislabeya' ); ?></button>
			<?php do_action( 'woocommerce_cart_actions' ); ?>
			<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
		</div>
		<?php do_action( 'woocommerce_after_cart_contents' ); ?>
		<?php do_action( 'woocommerce_after_cart_table' ); ?>
	</form>

	<div class="islabeya-cart__foot islabeya-cart-page__foot">
		<p class="islabeya-cart__subtotal"><span><?php esc_html_e( 'Subtotal', 'temaislabeya' ); ?></span><strong><?php echo wp_kses_post( $islabeya_cart->get_cart_subtotal() ); ?></strong></p>
		<p class="islabeya-cart__note"><?php esc_html_e( 'El envío se calcula al finalizar la compra.', 'temaislabeya' ); ?></p>
		<a class="islabeya-btn islabeya-cart__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Finalizar compra', 'temaislabeya' ); ?></a>
		<a class="islabeya-cart__continue" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Seguir comprando', 'temaislabeya' ); ?></a>
	</div>
</div>
<?php
do_action( 'woocommerce_after_cart' );
// phpcs:enable
