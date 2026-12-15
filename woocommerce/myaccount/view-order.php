<?php
/**
 * Detalle de un pedido propio (RF-220.CA2, DV-17): estado con la cronología del seguimiento (T048), productos con
 * variaciones, cantidad y entrega por línea, y el resumen de la confirmación (RF-224): entrega y plazo, pago y total.
 * La propiedad del pedido ya se comprobó en islabeya_account_guard_order() (404 si no es del usuario). Solo datos del
 * propio cliente; nunca el carnet (AU-17).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

global $wp;
$islabeya_order = wc_get_order( absint( $wp->query_vars['view-order'] ?? 0 ) );
if ( ! islabeya_account_can_view_order( $islabeya_order, get_current_user_id() ) ) {
	return; // Defensa en profundidad: la guarda ya respondió 404.
}

$islabeya_status   = islabeya_track_status( $islabeya_order->get_status() );
$islabeya_place    = islabeya_track_place( $islabeya_order );
$islabeya_delivery = islabeya_done_delivery( $islabeya_order );
$islabeya_lines    = array();
foreach ( $islabeya_order->get_items() as $islabeya_item ) {
	$islabeya_lines[] = array( $islabeya_item, islabeya_track_line_delivery( $islabeya_item ) );
}
$islabeya_pickup = $islabeya_lines && ! array_filter( array_column( array_column( $islabeya_lines, 1 ), 'pickup' ), static fn( $p ) => ! $p );
$islabeya_ship   = $islabeya_order->get_shipping_address_1() ? $islabeya_order->get_formatted_shipping_address() : '';
?>
<section class="islabeya-acct__card" aria-labelledby="islabeya-account-title">
	<a class="islabeya-auth__link islabeya-auth__back" href="<?php echo esc_url( islabeya_account_url( 'orders' ) ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Volver a mis compras', 'temaislabeya' ); ?></a>
	<div class="islabeya-acct__head">
		<?php /* translators: %s: número de pedido. */ ?>
		<h2 id="islabeya-account-title"><?php echo esc_html( sprintf( __( 'Pedido %s', 'temaislabeya' ), '#' . $islabeya_order->get_order_number() ) ); ?></h2>
		<p><?php echo esc_html( wc_format_datetime( $islabeya_order->get_date_created() ) ); ?></p>
	</div>
	<p class="islabeya-acct__statusline">
		<span class="islabeya-track__status<?php echo $islabeya_status['problem'] ? ' is-problem' : ''; ?>"><?php islabeya_icon( $islabeya_status['problem'] ? 'circle-exclamation' : 'circle-check' ); ?><?php echo esc_html( $islabeya_status['label'] ); ?></span>
	</p>
	<?php
	get_template_part(
		'template-parts/order/timeline',
		null,
		array(
			'step'   => $islabeya_status['step'],
			'pickup' => $islabeya_pickup,
		)
	);
	?>

	<h3 class="islabeya-track__subtitle"><?php esc_html_e( 'Productos', 'temaislabeya' ); ?></h3>
	<ul class="islabeya-track__items islabeya-acct__lines">
		<?php foreach ( $islabeya_lines as list( $islabeya_item, $islabeya_line ) ) : ?>
			<?php
			$islabeya_product = $islabeya_item->get_product();
			$islabeya_meta    = array();
			foreach ( $islabeya_item->get_formatted_meta_data( '_', true ) as $islabeya_m ) {
				if ( 'Tipo de entrega' === $islabeya_m->key ) {
					continue; // Lo cuenta el bloque de entrega.
				}
				$islabeya_meta[] = wp_strip_all_tags( $islabeya_m->display_key ) . ': ' . wp_strip_all_tags( $islabeya_m->display_value );
			}
			?>
			<li class="islabeya-track__item">
				<span class="islabeya-acct__line-top">
					<span class="islabeya-track__name"><?php echo esc_html( $islabeya_item->get_name() ); ?></span>
					<span class="islabeya-acct__line-price"><?php echo wp_kses_post( $islabeya_order->get_formatted_line_subtotal( $islabeya_item ) ); ?></span>
				</span>
				<?php if ( $islabeya_meta ) : ?>
					<span class="islabeya-track__meta"><?php echo esc_html( implode( ' · ', $islabeya_meta ) ); ?></span>
				<?php elseif ( $islabeya_product && $islabeya_product->is_type( 'variation' ) ) : ?>
					<span class="islabeya-track__meta"><?php echo esc_html( wc_get_formatted_variation( $islabeya_product, true ) ); ?></span>
				<?php endif; ?>
				<?php /* translators: %d: unidades. */ ?>
				<span class="islabeya-track__meta"><?php echo esc_html( sprintf( __( 'Cantidad: %d', 'temaislabeya' ), $islabeya_item->get_quantity() ) ); ?></span>
				<?php echo islabeya_entrega_linea_html( $islabeya_line['view'], 'svg' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php $islabeya_ack = islabeya_entrega_pedido_vista( $islabeya_order )['ack']; ?>
	<?php if ( $islabeya_ack && in_array( true, array_column( array_column( $islabeya_lines, 1 ), 'pickup' ), true ) ) : ?>
		<p class="islabeya-done__note"><?php echo esc_html( islabeya_entrega_ack_texto( $islabeya_ack ) ); ?></p>
	<?php endif; ?>
	<dl class="islabeya-done__summary">
		<dt><?php esc_html_e( 'Productos', 'temaislabeya' ); ?></dt>
		<dd><?php echo esc_html( islabeya_checkout_texto_productos( $islabeya_order->get_item_count() ) ); ?></dd>
		<dt><?php esc_html_e( 'Entrega', 'temaislabeya' ); ?></dt>
		<dd>
			<?php echo esc_html( $islabeya_delivery['text'] ); ?>
			<?php if ( $islabeya_delivery['eta'] ) : ?>
				<span class="islabeya-done__note"><?php islabeya_icon( 'calendar' ); ?><?php echo esc_html( $islabeya_delivery['eta'] ); ?></span>
			<?php endif; ?>
			<?php if ( $islabeya_delivery['coverage'] ) : ?>
				<span class="islabeya-done__note"><?php echo esc_html( $islabeya_delivery['coverage'] ); ?></span>
			<?php endif; ?>
		</dd>
		<?php if ( $islabeya_ship ) : ?>
			<dt><?php esc_html_e( 'Dirección', 'temaislabeya' ); ?></dt>
			<dd><?php echo wp_kses( $islabeya_ship, array( 'br' => array() ) ); ?></dd>
		<?php endif; ?>
		<dt><?php esc_html_e( 'Pago', 'temaislabeya' ); ?></dt>
		<dd><?php echo esc_html( wp_strip_all_tags( $islabeya_order->get_payment_method_title() ) ); ?></dd>
		<?php foreach ( islabeya_entrega_pedido_vista( $islabeya_order )['fees'] as $islabeya_fee ) : ?>
			<dt><?php echo esc_html( $islabeya_fee['name'] ); ?></dt>
			<dd><?php echo wp_kses_post( wc_price( $islabeya_fee['total'], array( 'currency' => $islabeya_order->get_currency() ) ) ); ?></dd>
		<?php endforeach; ?>
		<dt class="islabeya-done__total"><?php esc_html_e( 'Total', 'temaislabeya' ); ?></dt>
		<dd class="islabeya-done__total"><?php echo wp_kses_post( $islabeya_order->get_formatted_order_total() ); ?></dd>
	</dl>

	<div class="islabeya-done__actions">
		<?php if ( $islabeya_order->needs_payment() ) : ?>
			<a class="islabeya-btn islabeya-done__btn" href="<?php echo esc_url( $islabeya_order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'Pagar pedido', 'temaislabeya' ); ?></a>
		<?php endif; ?>
		<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( islabeya_url( 'tracking' ) ); ?>"><?php esc_html_e( 'Rastrear mi pedido', 'temaislabeya' ); ?></a>
	</div>
</section>
