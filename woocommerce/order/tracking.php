<?php
/**
 * Resultado del seguimiento (RF-227.CA3, H-12): solo número, fecha, estado, productos con variaciones y cantidad,
 * entrega de cada línea, provincia y municipio. Nunca nombre, teléfono, correo, carnet ni dirección exacta; el
 * detalle completo está en «Mis compras», con sesión (por eso no se llama a las acciones de direcciones).
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.6.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- plantilla de WooCommerce.
$track_status = islabeya_track_status( $order->get_status() );
$place        = islabeya_track_place( $order );
$lines        = array();
foreach ( $order->get_items() as $item ) {
	$lines[] = array( $item, islabeya_track_line_delivery( $item, $place['province_id'] ) );
}
$all_pickup = $lines && ! array_filter( array_column( array_column( $lines, 1 ), 'pickup' ), static fn( $p ) => ! $p );
$steps      = array(
	1 => __( 'Recibido', 'temaislabeya' ),
	2 => __( 'En preparación', 'temaislabeya' ),
	3 => $all_pickup ? __( 'Listo para recoger', 'temaislabeya' ) : __( 'Enviado', 'temaislabeya' ),
	4 => __( 'Entregado', 'temaislabeya' ),
);
?>
<section class="islabeya-track__card islabeya-track__card--result" aria-labelledby="islabeya-track-titulo">
	<h2 class="islabeya-track__title" id="islabeya-track-titulo">
		<?php /* translators: %s: número de pedido. */ ?>
		<?php echo esc_html( sprintf( __( 'Pedido %s', 'temaislabeya' ), '#' . $order->get_order_number() ) ); ?>
	</h2>
	<dl class="islabeya-track__facts">
		<dt><?php esc_html_e( 'Fecha', 'temaislabeya' ); ?></dt>
		<dd><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></dd>
		<dt><?php esc_html_e( 'Estado', 'temaislabeya' ); ?></dt>
		<dd><span class="islabeya-track__status<?php echo $track_status['problem'] ? ' is-problem' : ''; ?>"><?php islabeya_icon( $track_status['problem'] ? 'circle-exclamation' : 'circle-check' ); ?><?php echo esc_html( $track_status['label'] ); ?></span></dd>
		<?php if ( $place['province'] || $place['municipality'] ) : ?>
			<dt><?php esc_html_e( 'Entrega en', 'temaislabeya' ); ?></dt>
			<dd><?php echo esc_html( implode( ', ', array_filter( array( $place['municipality'], $place['province'] ) ) ) ); ?></dd>
		<?php endif; ?>
	</dl>

	<?php if ( $track_status['step'] ) : ?>
		<ol class="islabeya-track__steps" aria-label="<?php esc_attr_e( 'Progreso del pedido', 'temaislabeya' ); ?>">
			<?php foreach ( $steps as $n => $label ) : ?>
				<?php $class = $n < $track_status['step'] ? 'is-done' : ( $n === $track_status['step'] ? 'is-current' : '' ); ?>
				<li class="islabeya-track__step <?php echo esc_attr( $class ); ?>"<?php echo 'is-current' === $class ? ' aria-current="step"' : ''; ?>>
					<span class="islabeya-track__dot"><?php islabeya_icon( 'is-done' === $class ? 'check' : 'circle-dot' ); ?></span>
					<span><?php echo esc_html( $label ); ?><span class="islabeya-sr-only"><?php echo esc_html( 'is-done' === $class ? __( ': completado', 'temaislabeya' ) : ( 'is-current' === $class ? __( ': paso actual', 'temaislabeya' ) : __( ': pendiente', 'temaislabeya' ) ) ); ?></span></span>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>

	<h3 class="islabeya-track__subtitle"><?php esc_html_e( 'Productos', 'temaislabeya' ); ?></h3>
	<ul class="islabeya-track__items">
		<?php foreach ( $lines as list( $item, $delivery ) ) : ?>
			<?php $product = $item->get_product(); ?>
			<li class="islabeya-track__item">
				<span class="islabeya-track__name"><?php echo esc_html( $item->get_name() ); ?></span>
				<?php if ( $product && $product->is_type( 'variation' ) ) : ?>
					<span class="islabeya-track__meta"><?php echo esc_html( wc_get_formatted_variation( $product, true ) ); ?></span>
				<?php endif; ?>
				<?php /* translators: %d: unidades. */ ?>
				<span class="islabeya-track__meta"><?php echo esc_html( sprintf( __( 'Cantidad: %d', 'temaislabeya' ), $item->get_quantity() ) ); ?></span>
				<span class="islabeya-track__delivery"><?php islabeya_icon( $delivery['icon'] ); ?><?php echo esc_html( $delivery['text'] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>

	<a class="islabeya-btn islabeya-btn--secondary islabeya-btn--block" href="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Consultar otro pedido', 'temaislabeya' ); ?></a>
</section>
