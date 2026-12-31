<?php
/**
 * "Ir al carrito" + quitar, en la ficha y en su barra de móvil. product-card.js lo muestra según el carrito.
 * Son enlaces: sin JS van al carrito y quitan la línea.
 *
 * Args: 'product' (WC_Product), 'key' (línea del carrito pintada en el servidor, o ''), 'compact' (solo papelera).
 *
 * @see RF-214, ACLARAR-123
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_compact = ! empty( $args['compact'] );
?>
<div class="islabeya-buy__incart" data-islabeya-incart="yes"<?php echo $args['key'] ? '' : ' hidden'; ?>>
	<a class="islabeya-btn islabeya-btn--light" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-islabeya-cart-open><?php esc_html_e( 'Ir al carrito', 'temaislabeya' ); ?></a>
	<a class="islabeya-btn islabeya-btn--secondary islabeya-buy__del<?php echo $islabeya_compact ? '' : ' islabeya-buy__del--texto'; ?>" href="<?php echo esc_url( $args['key'] ? wc_get_cart_remove_url( $args['key'] ) : wc_get_cart_url() ); ?>" data-islabeya-cart-remove="<?php echo esc_attr( $args['product']->get_id() ); ?>" rel="nofollow"<?php echo $islabeya_compact ? ' aria-label="' . esc_attr__( 'Eliminar del carrito', 'temaislabeya' ) . '"' : ''; ?>>
		<?php islabeya_icon( 'trash-can-regular' ); ?>
		<?php if ( ! $islabeya_compact ) : ?>
			<span><?php esc_html_e( 'Eliminar', 'temaislabeya' ); ?></span>
		<?php endif; ?>
	</a>
</div>
