<?php
/**
 * Detalle de un pedido del vendedor (WP-H3; sobrescribe dokan-lite/templates/orders/details.php).
 *
 * Resumen y cambio de estado, productos con su envío real por línea, datos del destinatario para la entrega (con el
 * carnet solo si islabeya_order_carnet_for_viewer() lo devuelve: vendedor propietario o administrador/gestor que llegue
 * aquí, p. ej. al ser dueño del pedido o suplantando al vendedor; Dokan no deja abrir pedidos ajenos), cliente, notas y seguimiento.
 * Conserva los ganchos de Dokan (`dokan_order_detail_after_order_items`, `…_after_order_general_details`,
 * `…_after_order_notes`, `dokan_order_details_after_customer_info`, `woocommerce_admin_order_item_*`) y los
 * identificadores y campos que usa el JavaScript y el backend de Dokan (`ul.order-status`, `#dokan-order-status-form`,
 * `#add-order-note`, `#dokan-order-notes`, `#add-shipping-tracking-form`, nonces `dokan_change_status`, `add-order-note`,
 * `delete-order-note`, `add-shipping-tracking-info`).
 *
 * El carnet no se escribe en atributos data-*, ni en scripts, ni en registros: solo como texto de esta página, que no
 * se guarda en cachés (inc/dokan-panel-orders.php).
 *
 * Variable de la plantilla: $order_id.
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- ganchos de Dokan y WooCommerce que esta plantilla conserva.

$islabeya_orders_url = dokan_get_navigation_url( 'orders' );

if ( ! dokan_is_seller_has_order( dokan_get_current_user_id(), $order_id ) ) {
	echo '<div class="dokan-alert dokan-alert-danger"><strong>' . esc_html__( 'Este pedido no es de tu tienda.', 'temaislabeya' ) . '</strong></div>';
	echo '<p><a class="islabeya-btn islabeya-btn--secondary" href="' . esc_url( $islabeya_orders_url ) . '">' . esc_html__( 'Volver a pedidos', 'temaislabeya' ) . '</a></p>';
	return;
}

$islabeya_order = wc_get_order( $order_id );
if ( ! $islabeya_order instanceof WC_Order ) {
	return;
}

$islabeya_statuses  = wc_get_order_statuses();
$islabeya_hide_info = 'on' === dokan_get_option( 'hide_customer_info', 'dokan_selling', 'off' );
$islabeya_can_edit  = current_user_can( 'dokan_manage_order' ) && 'on' === dokan_get_option( 'order_status_change', 'dokan_selling', 'on' ) && ! in_array( $islabeya_order->get_status(), array( 'cancelled', 'refunded' ), true ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- la registra Dokan.
$islabeya_can_note  = current_user_can( 'dokan_manage_order_note' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
$islabeya_date      = islabeya_ord_date( $islabeya_order );
$islabeya_number    = $islabeya_order->get_order_number();
$islabeya_who       = islabeya_ord_recipient( $islabeya_order );
$islabeya_carnet    = islabeya_order_carnet_for_viewer( $islabeya_order ); // Descifrado solo para el vendedor propietario o la administración.
$islabeya_phone_url = static function ( $phone ) {
	$digits = preg_replace( '/[^0-9+]/', '', (string) $phone );
	return '' !== $digits ? 'tel:' . $digits : '';
};
$islabeya_empty     = '<span class="islabeya-ord-muted">' . esc_html__( 'No indicado', 'temaislabeya' ) . '</span>';
?>
<h1 class="islabeya-ord-title">
	<?php
	/* translators: %s: número de pedido. */
	echo esc_html( sprintf( __( 'Pedido n.º %s', 'temaislabeya' ), $islabeya_number ) );
	?>
</h1>

<div class="islabeya-ord-detail dokan-order-details-wrap">
	<div class="islabeya-ord-toolbar">
		<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( $islabeya_orders_url ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Volver a pedidos', 'temaislabeya' ); ?></a>
		<p class="islabeya-ord-toolbar__date">
			<?php islabeya_icon( 'calendar' ); ?>
			<span class="islabeya-sr-only"><?php esc_html_e( 'Fecha del pedido:', 'temaislabeya' ); ?></span>
			<?php if ( $islabeya_date['iso'] ) : ?>
				<time datetime="<?php echo esc_attr( $islabeya_date['iso'] ); ?>"><?php echo esc_html( $islabeya_date['label'] ); ?></time>
			<?php else : ?>
				<?php echo esc_html( $islabeya_date['label'] ); ?>
			<?php endif; ?>
		</p>
		<button type="button" class="islabeya-btn islabeya-btn--secondary islabeya-ord-print" data-islabeya-print hidden><?php esc_html_e( 'Imprimir albarán', 'temaislabeya' ); ?></button>
	</div>

		<section class="islabeya-ord-card" aria-labelledby="islabeya-ord-summary-title">
			<h2 class="islabeya-ord-card__title" id="islabeya-ord-summary-title"><?php esc_html_e( 'Resumen', 'temaislabeya' ); ?></h2>
			<ul class="islabeya-ord-kv islabeya-ord-kv--grid order-status list-unstyled">
				<li class="islabeya-ord-kv__row">
					<span class="islabeya-ord-kv__k"><?php esc_html_e( 'Estado', 'temaislabeya' ); ?></span>
					<span class="islabeya-ord-kv__v islabeya-ord-status-live" role="status"><?php echo islabeya_ord_status_badge( $islabeya_order->get_status(), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?></span>
					<?php if ( $islabeya_can_edit ) : ?>
						<a href="#" class="dokan-edit-status islabeya-ord-linkbtn" role="button"><?php esc_html_e( 'Cambiar estado', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php echo esc_html( sprintf( /* translators: %s: número de pedido. */ __( 'del pedido n.º %s', 'temaislabeya' ), $islabeya_number ) ); ?></span></a>
					<?php endif; ?>
				</li>
				<?php if ( $islabeya_can_edit ) : ?>
					<li class="dokan-hide islabeya-ord-status-edit">
						<form id="dokan-order-status-form" action="" method="post" class="islabeya-ord-statusform">
							<label class="islabeya-label" for="order_status"><?php esc_html_e( 'Nuevo estado del pedido', 'temaislabeya' ); ?></label>
							<?php
							echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
								array(
									'id'      => 'order_status',
									'name'    => 'order_status',
									'options' => $islabeya_statuses,
									'value'   => 'wc-' . $islabeya_order->get_status(),
								)
							);
							?>
							<input type="hidden" name="order_id" value="<?php echo esc_attr( $islabeya_order->get_id() ); ?>">
							<input type="hidden" name="action" value="dokan_change_status">
							<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'dokan_change_status' ) ); ?>">
							<div class="islabeya-ord-statusform__actions">
								<button type="submit" class="islabeya-btn" name="dokan_change_status" value="<?php esc_attr_e( 'Actualizar', 'temaislabeya' ); ?>"><?php esc_html_e( 'Actualizar estado', 'temaislabeya' ); ?></button>
								<a href="#" class="dokan-cancel-status islabeya-btn islabeya-btn--secondary" role="button"><?php esc_html_e( 'Cancelar', 'temaislabeya' ); ?></a>
							</div>
						</form>
					</li>
				<?php endif; ?>
				<li class="islabeya-ord-kv__row earning-from-order">
					<span class="islabeya-ord-kv__k"><?php esc_html_e( 'Tu ganancia', 'temaislabeya' ); ?></span>
					<span class="islabeya-ord-kv__v"><?php echo wp_kses_post( wc_price( dokan()->commission->get_earning_by_order( $islabeya_order ) ) ); ?></span>
				</li>
				<li class="islabeya-ord-kv__row">
					<span class="islabeya-ord-kv__k"><?php esc_html_e( 'Total del pedido', 'temaislabeya' ); ?></span>
					<span class="islabeya-ord-kv__v"><?php echo wp_kses_post( $islabeya_order->get_formatted_order_total() ); ?></span>
				</li>
				<?php if ( $islabeya_order->get_payment_method_title() ) : ?>
					<li class="islabeya-ord-kv__row">
						<span class="islabeya-ord-kv__k"><?php esc_html_e( 'Método de pago', 'temaislabeya' ); ?></span>
						<span class="islabeya-ord-kv__v"><?php echo esc_html( $islabeya_order->get_payment_method_title() ); ?></span>
					</li>
				<?php endif; ?>
			</ul>
		</section>

		<?php do_action( 'dokan_order_detail_after_order_general_details', $islabeya_order ); ?>

	<div class="islabeya-ord-grid">
		<div class="islabeya-ord-main">

			<section class="islabeya-ord-card" aria-labelledby="islabeya-ord-items-title">
				<h2 class="islabeya-ord-card__title" id="islabeya-ord-items-title"><?php esc_html_e( 'Productos', 'temaislabeya' ); ?></h2>
				<div class="islabeya-ord-tablewrap" id="woocommerce-order-items">
					<table class="islabeya-ord-items order-items" role="table">
						<caption class="islabeya-sr-only"><?php esc_html_e( 'Productos del pedido y su entrega', 'temaislabeya' ); ?></caption>
						<thead role="rowgroup">
							<tr role="row">
								<th scope="col" role="columnheader" class="item"><?php esc_html_e( 'Producto y entrega', 'temaislabeya' ); ?></th>
								<?php do_action( 'woocommerce_admin_order_item_headers', $islabeya_order ); ?>
								<th scope="col" role="columnheader" class="quantity islabeya-ord-num"><?php esc_html_e( 'Cant.', 'temaislabeya' ); ?></th>
								<th scope="col" role="columnheader" class="line_cost islabeya-ord-num"><?php esc_html_e( 'Total', 'temaislabeya' ); ?></th>
							</tr>
						</thead>
						<tbody role="rowgroup" id="order_items_list">
							<?php foreach ( $islabeya_order->get_items( apply_filters( 'woocommerce_admin_order_item_types', array( 'line_item', 'fee' ) ) ) as $islabeya_item_id => $islabeya_item ) : ?>
								<?php if ( 'line_item' === $islabeya_item->get_type() ) : ?>
									<?php
									$islabeya_product = $islabeya_item->get_product();
									$islabeya_ship    = islabeya_order_line_shipping( $islabeya_item, $islabeya_order );
									$islabeya_meta    = array_filter(
										$islabeya_item->get_formatted_meta_data(),
										static fn( $meta ) => 'Tipo de entrega' !== $meta->key // Ya lo cuenta el bloque de entrega real.
									);
									?>
									<tr role="row" class="item" data-order_item_id="<?php echo esc_attr( $islabeya_item_id ); ?>">
										<th scope="row" role="rowheader" class="islabeya-ord-item" data-label="<?php esc_attr_e( 'Producto y entrega', 'temaislabeya' ); ?>">
											<div class="islabeya-ord-item__head">
												<span class="islabeya-ord-item__thumb">
													<?php echo $islabeya_product ? wp_kses_post( $islabeya_product->get_image( 'thumbnail', array( 'alt' => '' ) ) ) : wp_kses_post( wc_placeholder_img( 'thumbnail', array( 'alt' => '' ) ) ); ?>
												</span>
												<span class="islabeya-ord-item__info">
													<?php if ( $islabeya_product ) : ?>
														<a class="islabeya-ord-item__name" href="<?php echo esc_url( get_permalink( $islabeya_product->get_id() ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $islabeya_item->get_name() ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
													<?php else : ?>
														<span class="islabeya-ord-item__name"><?php echo esc_html( $islabeya_item->get_name() ); ?></span>
													<?php endif; ?>
													<?php if ( $islabeya_product && $islabeya_product->get_sku() ) : ?>
														<span class="islabeya-ord-item__sku"><?php echo esc_html( sprintf( /* translators: %s: SKU. */ __( 'Referencia: %s', 'temaislabeya' ), $islabeya_product->get_sku() ) ); ?></span>
													<?php endif; ?>
													<?php foreach ( $islabeya_meta as $islabeya_m ) : ?>
														<span class="islabeya-ord-item__sku"><?php echo esc_html( wp_strip_all_tags( $islabeya_m->display_key ) . ': ' . wp_strip_all_tags( $islabeya_m->display_value ) ); ?></span>
													<?php endforeach; ?>
												</span>
											</div>
											<div class="islabeya-ord-ship">
												<p class="islabeya-ord-ship__main"><?php islabeya_icon( $islabeya_ship['pickup'] ? 'store' : 'truck-fast' ); ?><strong><?php echo esc_html( $islabeya_ship['text'] ); ?></strong></p>
												<?php if ( $islabeya_ship['pickup'] ) : ?>
													<?php
													$islabeya_place = trim( implode( ' · ', array_filter( array( $islabeya_ship['store'], $islabeya_ship['address'], $islabeya_ship['phone'] ) ) ) );
													?>
													<p class="islabeya-ord-ship__line">
														<?php
														echo esc_html( '' !== $islabeya_place ? __( 'El cliente recoge en: ', 'temaislabeya' ) . $islabeya_place : __( 'El cliente recoge en tu local; acuerda con él la recogida.', 'temaislabeya' ) );
														?>
													</p>
												<?php else : ?>
													<?php if ( $islabeya_ship['eta'] ) : ?>
														<p class="islabeya-ord-ship__line"><?php echo esc_html( $islabeya_ship['eta'] ); ?></p>
													<?php endif; ?>
													<?php if ( $islabeya_ship['note'] ) : ?>
														<p class="islabeya-ord-ship__line"><?php echo esc_html( $islabeya_ship['note'] ); ?></p>
													<?php endif; ?>
												<?php endif; ?>
												<p class="islabeya-ord-ship__id"><?php echo esc_html( $islabeya_ship['id'] ); ?></p>
											</div>
										</th>
										<?php do_action( 'woocommerce_admin_order_item_values', $islabeya_product, $islabeya_item, absint( $islabeya_item_id ) ); ?>
										<td role="cell" class="islabeya-ord-num" data-label="<?php esc_attr_e( 'Cant.', 'temaislabeya' ); ?>"><?php echo esc_html( $islabeya_item->get_quantity() ); ?></td>
										<td role="cell" class="line_cost islabeya-ord-num" data-label="<?php esc_attr_e( 'Total', 'temaislabeya' ); ?>">
											<?php
											if ( $islabeya_item->get_subtotal() !== $islabeya_item->get_total() ) {
												echo wp_kses_post( '<del>' . wc_price( $islabeya_item->get_subtotal(), array( 'currency' => $islabeya_order->get_currency() ) ) . '</del> ' );
											}
											echo wp_kses_post( wc_price( $islabeya_item->get_total(), array( 'currency' => $islabeya_order->get_currency() ) ) );
											?>
										</td>
									</tr>
								<?php else : ?>
									<tr role="row" class="fee" data-order_item_id="<?php echo esc_attr( $islabeya_item_id ); ?>">
										<th scope="row" role="rowheader" class="islabeya-ord-item" data-label="<?php esc_attr_e( 'Concepto', 'temaislabeya' ); ?>"><span class="islabeya-ord-item__name"><?php echo esc_html( $islabeya_item->get_name() ); ?></span></th>
										<?php do_action( 'woocommerce_admin_order_item_values', null, $islabeya_item, absint( $islabeya_item_id ) ); ?>
										<td role="cell" class="islabeya-ord-num" data-label="<?php esc_attr_e( 'Cant.', 'temaislabeya' ); ?>">1</td>
										<td role="cell" class="line_cost islabeya-ord-num" data-label="<?php esc_attr_e( 'Total', 'temaislabeya' ); ?>"><?php echo wp_kses_post( wc_price( $islabeya_item->get_total(), array( 'currency' => $islabeya_order->get_currency() ) ) ); ?></td>
									</tr>
								<?php endif; ?>
								<?php do_action( 'woocommerce_order_item_' . $islabeya_item->get_type() . '_html', $islabeya_item_id, $islabeya_item, $islabeya_order ); ?>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php
				$islabeya_totals = $islabeya_order->get_order_item_totals();
				unset( $islabeya_totals['payment_method'], $islabeya_totals['order_note'] );
				if ( $islabeya_totals ) :
					?>
					<dl class="islabeya-ord-totals">
						<?php foreach ( $islabeya_totals as $islabeya_key => $islabeya_total ) : ?>
							<div class="islabeya-ord-totals__row<?php echo 'order_total' === $islabeya_key ? ' is-total' : ''; ?>">
								<dt><?php echo esc_html( trim( wp_strip_all_tags( $islabeya_total['label'] ), " :\t\n\r" ) ); ?></dt>
								<dd><?php echo wp_kses_post( $islabeya_total['value'] ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>

				<?php
				$islabeya_coupons = $islabeya_order->get_items( 'coupon' );
				if ( $islabeya_coupons ) :
					?>
					<p class="islabeya-ord-coupons">
						<?php esc_html_e( 'Cupones aplicados:', 'temaislabeya' ); ?>
						<?php foreach ( $islabeya_coupons as $islabeya_coupon ) : ?>
							<span class="islabeya-ord-chip"><?php echo esc_html( $islabeya_coupon->get_name() ); ?></span>
						<?php endforeach; ?>
					</p>
				<?php endif; ?>
			</section>

			<?php do_action( 'dokan_order_detail_after_order_items', $islabeya_order ); ?>

			<section class="islabeya-ord-card islabeya-ord-recipient" aria-labelledby="islabeya-ord-recipient-title">
				<h2 class="islabeya-ord-card__title" id="islabeya-ord-recipient-title"><?php esc_html_e( 'Datos para la entrega', 'temaislabeya' ); ?></h2>
				<dl class="islabeya-ord-dl">
					<div><dt><?php esc_html_e( 'Destinatario', 'temaislabeya' ); ?></dt><dd><?php echo '' !== $islabeya_who['name'] ? esc_html( $islabeya_who['name'] ) : $islabeya_empty; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado arriba. ?></dd></div>
					<div><dt><?php esc_html_e( 'Dirección', 'temaislabeya' ); ?></dt><dd><?php echo '' !== $islabeya_who['address'] ? esc_html( $islabeya_who['address'] ) : $islabeya_empty; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
					<div><dt><?php esc_html_e( 'Provincia', 'temaislabeya' ); ?></dt><dd><?php echo '' !== $islabeya_who['province'] ? esc_html( $islabeya_who['province'] ) : $islabeya_empty; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
					<div><dt><?php esc_html_e( 'Municipio', 'temaislabeya' ); ?></dt><dd><?php echo '' !== $islabeya_who['municipality'] ? esc_html( $islabeya_who['municipality'] ) : $islabeya_empty; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
					<div><dt><?php esc_html_e( 'Nº de casa o edificio', 'temaislabeya' ); ?></dt><dd><?php echo '' !== $islabeya_who['house'] ? esc_html( $islabeya_who['house'] ) : $islabeya_empty; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
					<div>
						<dt><?php esc_html_e( 'Teléfono de entrega', 'temaislabeya' ); ?></dt>
						<dd>
							<?php if ( '' !== $islabeya_who['phone'] && $islabeya_phone_url( $islabeya_who['phone'] ) ) : ?>
								<a href="<?php echo esc_url( $islabeya_phone_url( $islabeya_who['phone'] ) ); ?>"><?php echo esc_html( $islabeya_who['phone'] ); ?></a>
							<?php else : ?>
								<?php echo '' !== $islabeya_who['phone'] ? esc_html( $islabeya_who['phone'] ) : $islabeya_empty; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>
						</dd>
					</div>
				</dl>

				<?php if ( '' !== $islabeya_carnet ) : ?>
					<div class="islabeya-ord-carnet" role="group" aria-labelledby="islabeya-ord-carnet-label">
						<p class="islabeya-ord-carnet__label" id="islabeya-ord-carnet-label"><?php islabeya_icon( 'lock' ); ?><?php esc_html_e( 'Carnet de identidad del destinatario', 'temaislabeya' ); ?></p>
						<p class="islabeya-ord-carnet__value"><?php echo esc_html( $islabeya_carnet ); ?></p>
						<p class="islabeya-ord-carnet__warn"><?php esc_html_e( 'Dato sensible: úsalo solo para la entrega.', 'temaislabeya' ); ?></p>
					</div>
				<?php endif; ?>

				<?php
				$islabeya_customer_note = 'no' !== get_option( 'woocommerce_enable_order_comments' ) ? $islabeya_order->get_customer_note() : '';
				if ( $islabeya_customer_note ) :
					?>
					<div class="islabeya-ord-callout customer-note">
						<p class="islabeya-ord-callout__title"><?php islabeya_icon( 'note-sticky' ); ?><?php esc_html_e( 'Nota del cliente', 'temaislabeya' ); ?></p>
						<p><?php echo wp_kses_post( $islabeya_customer_note ); ?></p>
					</div>
				<?php endif; ?>
			</section>

			<?php if ( $islabeya_order->has_downloadable_item() ) : ?>
				<section class="islabeya-ord-card" aria-labelledby="islabeya-ord-downloads-title">
					<h2 class="islabeya-ord-card__title" id="islabeya-ord-downloads-title"><?php esc_html_e( 'Permisos de descarga', 'temaislabeya' ); ?></h2>
					<?php dokan_get_template_part( 'orders/downloadable', '', array( 'order' => $islabeya_order ) ); ?>
				</section>
			<?php endif; ?>
		</div>

		<div class="islabeya-ord-aside">
			<?php if ( ! $islabeya_hide_info && ( $islabeya_order->get_formatted_billing_address() || $islabeya_order->get_formatted_shipping_address() ) ) : ?>
				<section class="islabeya-ord-card" aria-labelledby="islabeya-ord-customer-title">
					<h2 class="islabeya-ord-card__title" id="islabeya-ord-customer-title"><?php esc_html_e( 'Cliente', 'temaislabeya' ); ?></h2>
					<ul class="islabeya-ord-kv islabeya-ord-kv--list customer-details list-unstyled">
						<li class="islabeya-ord-kv__row">
							<span class="islabeya-ord-kv__k"><?php esc_html_e( 'Nombre', 'temaislabeya' ); ?></span>
							<span class="islabeya-ord-kv__v"><?php echo esc_html( $islabeya_order->get_formatted_billing_full_name() ); ?></span>
						</li>
						<?php if ( $islabeya_order->get_billing_email() ) : ?>
							<li class="islabeya-ord-kv__row">
								<span class="islabeya-ord-kv__k"><?php esc_html_e( 'Correo', 'temaislabeya' ); ?></span>
								<span class="islabeya-ord-kv__v"><a href="mailto:<?php echo esc_attr( $islabeya_order->get_billing_email() ); ?>"><?php echo esc_html( $islabeya_order->get_billing_email() ); ?></a></span>
							</li>
						<?php endif; ?>
						<?php if ( $islabeya_order->get_billing_phone() ) : ?>
							<li class="islabeya-ord-kv__row">
								<span class="islabeya-ord-kv__k"><?php esc_html_e( 'Teléfono', 'temaislabeya' ); ?></span>
								<span class="islabeya-ord-kv__v">
									<?php if ( $islabeya_phone_url( $islabeya_order->get_billing_phone() ) ) : ?>
										<a href="<?php echo esc_url( $islabeya_phone_url( $islabeya_order->get_billing_phone() ) ); ?>"><?php echo esc_html( $islabeya_order->get_billing_phone() ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $islabeya_order->get_billing_phone() ); ?>
									<?php endif; ?>
								</span>
							</li>
						<?php endif; ?>
						<?php do_action( 'dokan_order_details_after_customer_info', $islabeya_order ); ?>
					</ul>
				</section>
			<?php endif; ?>

			<section class="islabeya-ord-card" aria-labelledby="islabeya-ord-notes-title">
				<h2 class="islabeya-ord-card__title" id="islabeya-ord-notes-title"><?php esc_html_e( 'Notas del pedido', 'temaislabeya' ); ?></h2>
				<div id="dokan-order-notes">
					<?php
					remove_filter( 'comments_clauses', array( 'WC_Comments', 'exclude_order_comments' ), 10 );
					$islabeya_notes = get_comments(
						array(
							'post_id' => $order_id,
							'approve' => 'approve',
							'type'    => 'order_note',
							'status'  => 1,
						)
					);
					?>
					<ul class="order_notes list-unstyled">
						<?php if ( $islabeya_notes ) : ?>
							<?php foreach ( $islabeya_notes as $islabeya_note ) : ?>
								<?php $islabeya_note_customer = (bool) get_comment_meta( $islabeya_note->comment_ID, 'is_customer_note', true ); ?>
								<li rel="<?php echo esc_attr( absint( $islabeya_note->comment_ID ) ); ?>" class="note<?php echo $islabeya_note_customer ? ' customer-note' : ''; ?>">
									<div class="note_content"><?php echo wp_kses_post( wpautop( wptexturize( $islabeya_note->comment_content ) ) ); ?></div>
									<p class="meta">
										<?php echo esc_html( $islabeya_note_customer ? __( 'Nota para el cliente', 'temaislabeya' ) : __( 'Nota privada', 'temaislabeya' ) ); ?>
										·
										<?php
										echo esc_html(
											sprintf(
												/* translators: %s: tiempo transcurrido («3 horas»). */
												__( 'añadida hace %s', 'temaislabeya' ),
												human_time_diff( dokan_current_datetime()->setTimezone( new DateTimeZone( 'UTC' ) )->modify( $islabeya_note->comment_date_gmt )->getTimestamp(), time() )
											)
										);
										?>
										<?php if ( $islabeya_can_note ) : ?>
											<a href="#" class="delete_note"><?php esc_html_e( 'Borrar nota', 'temaislabeya' ); ?></a>
										<?php endif; ?>
									</p>
								</li>
							<?php endforeach; ?>
						<?php else : ?>
							<li class="islabeya-ord-notes__none"><?php esc_html_e( 'Este pedido todavía no tiene notas.', 'temaislabeya' ); ?></li>
						<?php endif; ?>
					</ul>
					<?php add_filter( 'comments_clauses', array( 'WC_Comments', 'exclude_order_comments' ), 10, 1 ); ?>

					<?php if ( $islabeya_can_note ) : ?>
						<form class="islabeya-ord-noteform dokan-form-inline" id="add-order-note" role="form" method="post">
							<h3 class="islabeya-ord-subtitle"><?php esc_html_e( 'Añadir una nota', 'temaislabeya' ); ?></h3>
							<div class="islabeya-ord-field">
								<label class="islabeya-label" for="add-note-content"><?php esc_html_e( 'Nota', 'temaislabeya' ); ?></label>
								<textarea id="add-note-content" name="note" class="islabeya-field islabeya-ord-textarea" rows="3" aria-describedby="islabeya-ord-note-error"></textarea>
								<p class="islabeya-field-error" id="islabeya-ord-note-error" role="alert" hidden></p>
							</div>
							<div class="islabeya-ord-field order_note_type">
								<label class="islabeya-label" for="order_note_type"><?php esc_html_e( 'Quién la ve', 'temaislabeya' ); ?></label>
								<?php
								echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
									array(
										'id'      => 'order_note_type',
										'name'    => 'note_type',
										'class'   => 'islabeya-field dokan-form-control',
										'options' => array(
											'customer' => __( 'Nota para el cliente (se le avisa)', 'temaislabeya' ),
											'private'  => __( 'Nota privada (solo tú)', 'temaislabeya' ),
										),
										'value'   => 'customer',
									)
								);
								?>
							</div>
							<input type="hidden" name="security" value="<?php echo esc_attr( wp_create_nonce( 'add-order-note' ) ); ?>">
							<input type="hidden" name="delete-note-security" id="delete-note-security" value="<?php echo esc_attr( wp_create_nonce( 'delete-order-note' ) ); ?>">
							<input type="hidden" name="post_id" value="<?php echo esc_attr( $islabeya_order->get_id() ); ?>">
							<input type="hidden" name="action" value="dokan_add_order_note">
							<button type="submit" name="add_order_note" class="add_note islabeya-btn" value="<?php esc_attr_e( 'Añadir nota', 'temaislabeya' ); ?>"><?php esc_html_e( 'Añadir nota', 'temaislabeya' ); ?></button>
						</form>
					<?php endif; ?>

					<?php if ( ! dokan()->is_pro_exists() || 'on' !== dokan_get_option( 'enabled', 'dokan_shipping_status_setting' ) ) : ?>
						<div class="islabeya-ord-tracking">
							<h3 class="islabeya-ord-subtitle"><?php esc_html_e( 'Seguimiento del envío', 'temaislabeya' ); ?></h3>
							<input type="button" id="dokan-add-tracking-number" name="add_tracking_number" class="islabeya-btn islabeya-btn--secondary" value="<?php esc_attr_e( 'Añadir número de seguimiento', 'temaislabeya' ); ?>">
							<form id="add-shipping-tracking-form" method="post" class="dokan-hide islabeya-ord-trackform">
								<div class="islabeya-ord-field">
									<label class="islabeya-label" for="shipping_provider"><?php esc_html_e( 'Transportista o enlace de seguimiento', 'temaislabeya' ); ?></label>
									<input type="text" name="shipping_provider" id="shipping_provider" class="islabeya-field" value="" autocomplete="off">
								</div>
								<div class="islabeya-ord-field">
									<label class="islabeya-label" for="tracking_number"><?php esc_html_e( 'Número de seguimiento', 'temaislabeya' ); ?></label>
									<input type="text" name="tracking_number" id="tracking_number" class="islabeya-field" value="" autocomplete="off">
								</div>
								<div class="islabeya-ord-field">
									<label class="islabeya-label" for="shipped-date"><?php esc_html_e( 'Fecha de envío', 'temaislabeya' ); ?></label>
									<input type="text" name="shipped_date" id="shipped-date" class="islabeya-field" value="" autocomplete="off" placeholder="<?php echo esc_attr( wp_date( get_option( 'date_format' ) ) ); ?>">
								</div>
								<input type="hidden" name="security" id="security" value="<?php echo esc_attr( wp_create_nonce( 'add-shipping-tracking-info' ) ); ?>">
								<input type="hidden" name="post_id" id="post-id" value="<?php echo esc_attr( $islabeya_order->get_id() ); ?>">
								<input type="hidden" name="action" id="action" value="dokan_add_shipping_tracking_info">
								<div class="islabeya-ord-statusform__actions">
									<input id="add-tracking-details" type="button" class="islabeya-btn" value="<?php esc_attr_e( 'Guardar seguimiento', 'temaislabeya' ); ?>">
									<button type="button" class="islabeya-btn islabeya-btn--secondary" id="dokan-cancel-tracking-note"><?php esc_html_e( 'Cerrar', 'temaislabeya' ); ?></button>
								</div>
							</form>
						</div>
					<?php endif; ?>
				</div>
			</section>

			<?php do_action( 'dokan_order_detail_after_order_notes', $islabeya_order ); ?>
		</div>
	</div>
</div>
