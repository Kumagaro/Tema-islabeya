<?php
/**
 * Contenido del carrito lateral (REF: <!-- CARRITO -->): cabecera "Tu carrito ({n})", líneas con caja de
 * imagen de 72 px (DV-07), − / + y "Eliminar", y pie con subtotal; o el estado vacío con "Ver ofertas".
 * Se pinta en el fragmento del carrito (inc/cart.php), nunca en HTML cacheado.
 *
 * @see RF-215, DV-07, DV-15, T042
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_cart   = WC()->cart;
$islabeya_items  = $islabeya_cart ? $islabeya_cart->get_cart() : array();
$islabeya_estado = $islabeya_items ? islabeya_checkout_estado() : array( 'lineas' => array() );
$islabeya_count  = $islabeya_cart ? (int) $islabeya_cart->get_cart_contents_count() : 0;
?>
<div class="islabeya-cart__head">
	<?php /* translators: %d: número de productos. */ ?>
	<p class="islabeya-cart__title"><?php echo esc_html( sprintf( __( 'Tu carrito (%d)', 'temaislabeya' ), $islabeya_count ) ); ?></p>
	<button type="button" class="islabeya-cart__close" data-islabeya-dialog-close="" aria-label="<?php esc_attr_e( 'Cerrar carrito', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></button>
</div>
<?php if ( ! $islabeya_items ) : ?>
	<div class="islabeya-cart__empty">
		<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/Favicon.svg' ); ?>" alt="" width="56" height="56">
		<p class="islabeya-cart__empty-title"><?php esc_html_e( 'Tu carrito está vacío', 'temaislabeya' ); ?></p>
		<p class="islabeya-cart__empty-text"><?php esc_html_e( 'Explora las ofertas y añade lo que necesites.', 'temaislabeya' ); ?></p>
		<a class="islabeya-btn islabeya-cart__offers" href="<?php echo esc_url( islabeya_url( 'offers' ) ); ?>"><?php esc_html_e( 'Ver ofertas', 'temaislabeya' ); ?></a>
	</div>
<?php else : ?>
	<ul class="islabeya-cart__list">
		<?php
		foreach ( $islabeya_items as $islabeya_key => $islabeya_item ) :
			$islabeya_product = $islabeya_item['data'];
			if ( ! $islabeya_product instanceof WC_Product || ! $islabeya_product->exists() || $islabeya_item['quantity'] < 1 ) {
				continue;
			}
			$islabeya_name = $islabeya_product->get_name();
			$islabeya_qty  = (int) $islabeya_item['quantity'];
			$islabeya_max  = $islabeya_product->get_max_purchase_quantity();
			?>
			<li class="islabeya-cart__item" data-key="<?php echo esc_attr( $islabeya_key ); ?>" data-qty="<?php echo esc_attr( $islabeya_qty ); ?>" data-name="<?php echo esc_attr( $islabeya_name ); ?>">
				<a class="islabeya-cart__media" href="<?php echo esc_url( $islabeya_product->get_permalink( $islabeya_item ) ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo $islabeya_product->get_image( 'thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce. ?>
				</a>
				<div class="islabeya-cart__info">
					<a class="islabeya-cart__name" href="<?php echo esc_url( $islabeya_product->get_permalink( $islabeya_item ) ); ?>"><?php echo esc_html( $islabeya_name ); ?></a>
					<span class="islabeya-cart__line"><?php echo wp_kses_post( $islabeya_cart->get_product_subtotal( $islabeya_product, $islabeya_qty ) ); ?></span>
					<?php echo islabeya_cart_entrega_html( $islabeya_estado['lineas'][ $islabeya_key ] ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
					<?php echo islabeya_cart_line_aviso_html( $islabeya_product ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
					<div class="islabeya-cart__row">
						<?php if ( $islabeya_product->is_sold_individually() ) : ?>
							<?php islabeya_solo_una_unidad(); ?>
						<?php else : ?>
							<div class="islabeya-cart__qty">
								<button type="button" class="islabeya-cart__step" data-step="-1" aria-label="<?php esc_attr_e( 'Quitar una unidad', 'temaislabeya' ); ?>"<?php disabled( $islabeya_qty <= 1 ); ?>>−</button>
								<?php /* translators: %d: unidades. */ ?>
								<span class="islabeya-cart__n" aria-label="<?php echo esc_attr( sprintf( _n( '%d unidad', '%d unidades', $islabeya_qty, 'temaislabeya' ), $islabeya_qty ) ); ?>"><?php echo esc_html( $islabeya_qty ); ?></span>
								<button type="button" class="islabeya-cart__step" data-step="1" aria-label="<?php esc_attr_e( 'Añadir una unidad', 'temaislabeya' ); ?>"<?php disabled( $islabeya_max > 0 && $islabeya_qty >= $islabeya_max ); ?>>+</button>
							</div>
						<?php endif; ?>
						<?php /* translators: %s: producto. */ ?>
						<button type="button" class="islabeya-cart__del" aria-label="<?php echo esc_attr( sprintf( __( 'Eliminar %s del carrito', 'temaislabeya' ), $islabeya_name ) ); ?>"><?php islabeya_icon( 'trash-can-regular' ); ?><?php esc_html_e( 'Eliminar', 'temaislabeya' ); ?></button>
					</div>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
	<div class="islabeya-cart__foot">
		<p class="islabeya-cart__subtotal"><span><?php esc_html_e( 'Subtotal', 'temaislabeya' ); ?></span><strong><?php echo wp_kses_post( $islabeya_cart->get_cart_subtotal() ); ?></strong></p>
		<p class="islabeya-cart__note"><?php esc_html_e( 'El envío se calcula al finalizar la compra.', 'temaislabeya' ); ?></p>
		<a class="islabeya-btn islabeya-cart__checkout" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Finalizar compra', 'temaislabeya' ); ?></a>
		<button type="button" class="islabeya-cart__continue" data-islabeya-dialog-close=""><?php esc_html_e( 'Seguir comprando', 'temaislabeya' ); ?></button>
	</div>
<?php endif; ?>
