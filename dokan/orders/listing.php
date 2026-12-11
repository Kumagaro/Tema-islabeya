<?php
/**
 * Listado de pedidos (WP-H3; sobrescribe dokan-lite/templates/orders/listing.php).
 *
 * Tabla accesible en escritorio y tarjetas en móvil (la misma tabla con roles explícitos). Conserva el formulario
 * `#order-filter` (POST, `bulk_orders[]`, `status`, nonce `security` de la acción `bulk_order_status_change`), las
 * acciones de fila de Dokan (`woocommerce_admin_order_actions*`, `dokan-mark-order-processing`, `dokan-mark-order-complete`)
 * y las acciones `dokan_order_listing_header_before_action_column` / `dokan_order_listing_row_before_action_field`.
 *
 * Variables de la plantilla: $user_orders, $bulk_order_statuses, $num_of_pages, $page, $page_links, $allow_shipment,
 * $wc_shipping_enabled, $search, $order_status, $filter_date_start, $filter_date_end, $customer_id.
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acciones y filtros de Dokan y WooCommerce que esta plantilla conserva.

$islabeya_orders_url = dokan_get_navigation_url( 'orders' );
$islabeya_bulk_on    = 'on' === dokan_get_option( 'order_status_change', 'dokan_selling', 'on' );
$islabeya_can_manage = current_user_can( 'dokan_manage_order' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- la registra Dokan.
$islabeya_can_view   = current_user_can( 'dokan_view_order' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
$islabeya_shipment   = function_exists( 'dokan_get_order_shipment_current_status' ) && 'on' === ( $allow_shipment ?? 'off' ) && ! empty( $wc_shipping_enabled );
$islabeya_filtered   = ! empty( $search ) || ! empty( $filter_date_start ) || ! empty( $filter_date_end ) || ! empty( $customer_id ) || ( ! empty( $order_status ) && 'all' !== $order_status );

if ( empty( $user_orders ) ) {
	?>
	<section class="islabeya-ord-card islabeya-ord-empty">
		<span class="islabeya-ord-empty__icon" aria-hidden="true"><?php islabeya_icon( $islabeya_filtered ? 'magnifying-glass' : 'bag-shopping' ); ?></span>
		<?php if ( $islabeya_filtered ) : ?>
			<h2 class="islabeya-ord-empty__title"><?php esc_html_e( 'No hay pedidos con estos filtros', 'temaislabeya' ); ?></h2>
			<p class="islabeya-ord-empty__text"><?php esc_html_e( 'Prueba con otro estado, otras fechas o el número completo del pedido.', 'temaislabeya' ); ?></p>
			<a class="islabeya-btn" href="<?php echo esc_url( $islabeya_orders_url ); ?>"><?php esc_html_e( 'Ver todos los pedidos', 'temaislabeya' ); ?></a>
		<?php else : ?>
			<h2 class="islabeya-ord-empty__title"><?php esc_html_e( 'Todavía no tienes pedidos', 'temaislabeya' ); ?></h2>
			<p class="islabeya-ord-empty__text"><?php esc_html_e( 'Cuando alguien compre tus productos, sus pedidos aparecerán aquí para que los prepares y los entregues.', 'temaislabeya' ); ?></p>
			<a class="islabeya-btn" href="<?php echo esc_url( dokan_get_navigation_url( 'products' ) ); ?>"><?php esc_html_e( 'Revisar mis productos', 'temaislabeya' ); ?></a>
		<?php endif; ?>
	</section>
	<?php
	return;
}

// Etiquetas de la acción en lote en español; las que añada un plugin conservan su texto.
$islabeya_bulk_labels = array(
	'-1'            => __( 'Acciones en lote', 'temaislabeya' ),
	'wc-on-hold'    => __( 'Cambiar a «En espera»', 'temaislabeya' ),
	'wc-processing' => __( 'Cambiar a «Procesando»', 'temaislabeya' ),
	'wc-completed'  => __( 'Cambiar a «Completado»', 'temaislabeya' ),
);
$islabeya_bulk_opts   = array();
foreach ( (array) $bulk_order_statuses as $islabeya_key => $islabeya_label ) {
	$islabeya_bulk_opts[ (string) $islabeya_key ] = $islabeya_bulk_labels[ (string) $islabeya_key ] ?? $islabeya_label;
}
?>
<form id="order-filter" method="post" class="islabeya-ord-list">
	<?php if ( $islabeya_bulk_on ) : ?>
		<div class="islabeya-ord-bulk">
			<div class="islabeya-ord-bulk__field">
				<label class="islabeya-label" for="bulk-order-action-selector"><?php esc_html_e( 'Pedidos seleccionados', 'temaislabeya' ); ?></label>
				<?php
				echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
					array(
						'id'      => 'bulk-order-action-selector',
						'name'    => 'status',
						'options' => $islabeya_bulk_opts,
						'value'   => '-1',
					)
				);
				?>
			</div>
			<?php wp_nonce_field( 'bulk_order_status_change', 'security' ); ?>
			<button type="submit" name="bulk_order_status_change" id="bulk-order-action" class="islabeya-btn islabeya-btn--secondary" value="1"><?php esc_html_e( 'Aplicar', 'temaislabeya' ); ?></button>
			<p class="islabeya-ord-bulk__msg islabeya-field-error" id="islabeya-ord-bulk-msg" role="alert" hidden></p>
		</div>
	<?php endif; ?>

	<div class="islabeya-ord-tablewrap">
		<table class="islabeya-ord-table" role="table">
			<caption class="islabeya-sr-only"><?php esc_html_e( 'Lista de pedidos', 'temaislabeya' ); ?></caption>
			<thead role="rowgroup">
				<tr role="row">
					<?php if ( $islabeya_bulk_on ) : ?>
						<th scope="col" role="columnheader" id="cb" class="islabeya-ord-cb">
							<input id="cb-select-all" class="dokan-checkbox" type="checkbox" aria-label="<?php esc_attr_e( 'Seleccionar todos los pedidos de esta página', 'temaislabeya' ); ?>">
						</th>
					<?php endif; ?>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Pedido', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Fecha', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Cliente', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Entrega', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader" class="islabeya-ord-num"><?php esc_html_e( 'Total', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader" class="islabeya-ord-num"><?php esc_html_e( 'Tu ganancia', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Estado', 'temaislabeya' ); ?></th>
					<?php if ( $islabeya_shipment ) : ?>
						<th scope="col" role="columnheader"><?php esc_html_e( 'Seguimiento', 'temaislabeya' ); ?></th>
					<?php endif; ?>
					<?php do_action( 'dokan_order_listing_header_before_action_column' ); ?>
					<?php if ( $islabeya_can_manage ) : ?>
						<th scope="col" role="columnheader"><?php esc_html_e( 'Acciones', 'temaislabeya' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody role="rowgroup">
				<?php foreach ( $user_orders as $islabeya_order ) : ?>
					<?php
					// $islabeya_order es un WC_Order.
					$islabeya_id       = $islabeya_order->get_id();
					$islabeya_number   = $islabeya_order->get_order_number();
					$islabeya_date     = islabeya_ord_date( $islabeya_order );
					$islabeya_who      = trim( $islabeya_order->get_formatted_billing_full_name() );
					$islabeya_delivery = islabeya_ord_delivery_summary( $islabeya_order );
					$islabeya_status   = $islabeya_order->get_status();
					$islabeya_view_url = wp_nonce_url( add_query_arg( array( 'order_id' => $islabeya_id ), $islabeya_orders_url ), 'dokan_view_order' );
					/* translators: %s: número de pedido. */
					$islabeya_row_name = sprintf( __( 'pedido n.º %s', 'temaislabeya' ), $islabeya_number );
					?>
					<tr role="row" class="islabeya-ord-row">
						<?php if ( $islabeya_bulk_on ) : ?>
							<td role="cell" class="dokan-order-select islabeya-ord-cb">
								<input class="cb-select-items dokan-checkbox" type="checkbox" name="bulk_orders[]" value="<?php echo esc_attr( $islabeya_id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: pedido n.º 123. */ __( 'Seleccionar el %s', 'temaislabeya' ), $islabeya_row_name ) ); ?>">
							</td>
						<?php endif; ?>
						<th scope="row" role="rowheader" class="dokan-order-id islabeya-ord-id" data-label="<?php esc_attr_e( 'Pedido', 'temaislabeya' ); ?>">
							<?php if ( $islabeya_can_view ) : ?>
								<a href="<?php echo esc_url( $islabeya_view_url ); ?>"><?php echo esc_html( sprintf( /* translators: %s: número de pedido. */ __( 'Pedido n.º %s', 'temaislabeya' ), $islabeya_number ) ); ?></a>
							<?php else : ?>
								<?php echo esc_html( sprintf( /* translators: %s: número de pedido. */ __( 'Pedido n.º %s', 'temaislabeya' ), $islabeya_number ) ); ?>
							<?php endif; ?>
						</th>
						<td role="cell" class="dokan-order-date" data-label="<?php esc_attr_e( 'Fecha', 'temaislabeya' ); ?>">
							<?php if ( $islabeya_date['iso'] ) : ?>
								<time datetime="<?php echo esc_attr( $islabeya_date['iso'] ); ?>"><?php echo esc_html( $islabeya_date['label'] ); ?></time>
							<?php else : ?>
								<?php echo esc_html( $islabeya_date['label'] ); ?>
							<?php endif; ?>
						</td>
						<td role="cell" class="dokan-order-customer" data-label="<?php esc_attr_e( 'Cliente', 'temaislabeya' ); ?>">
							<?php echo esc_html( '' !== $islabeya_who ? $islabeya_who : __( 'Invitado', 'temaislabeya' ) ); ?>
						</td>
						<td role="cell" class="islabeya-ord-delivery" data-label="<?php esc_attr_e( 'Entrega', 'temaislabeya' ); ?>">
							<span class="islabeya-ord-delivery__text"><?php islabeya_icon( $islabeya_delivery['icon'] ); ?><span><?php echo esc_html( $islabeya_delivery['label'] ); ?></span></span>
						</td>
						<td role="cell" class="dokan-order-total islabeya-ord-num" data-label="<?php esc_attr_e( 'Total', 'temaislabeya' ); ?>">
							<?php echo wp_kses_post( $islabeya_order->get_formatted_order_total() ); ?>
						</td>
						<td role="cell" class="dokan-order-earning islabeya-ord-num" data-label="<?php esc_attr_e( 'Tu ganancia', 'temaislabeya' ); ?>">
							<?php
							echo wp_kses_post(
								wc_price(
									dokan()->commission->get_earning_by_order( $islabeya_order ),
									array(
										'currency' => $islabeya_order->get_currency(),
										'decimals' => wc_get_price_decimals(),
									)
								)
							);
							?>
						</td>
						<td role="cell" class="dokan-order-status" data-label="<?php esc_attr_e( 'Estado', 'temaislabeya' ); ?>">
							<?php echo islabeya_ord_status_badge( $islabeya_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado en la función. ?>
						</td>
						<?php if ( $islabeya_shipment ) : ?>
							<td role="cell" class="dokan-order-shipping-status" data-label="<?php esc_attr_e( 'Seguimiento', 'temaislabeya' ); ?>">
								<?php echo wp_kses_post( dokan_get_order_shipment_current_status( $islabeya_id ) ); ?>
							</td>
						<?php endif; ?>
						<?php do_action( 'dokan_order_listing_row_before_action_field', $islabeya_order ); ?>
						<?php if ( $islabeya_can_manage ) : ?>
							<td role="cell" class="islabeya-ord-actions" data-label="<?php esc_attr_e( 'Acciones', 'temaislabeya' ); ?>">
								<?php
								do_action( 'woocommerce_admin_order_actions_start', $islabeya_order );

								$islabeya_actions = array();
								if ( $islabeya_bulk_on ) {
									if ( in_array( $islabeya_status, array( 'pending', 'on-hold' ), true ) ) {
										$islabeya_actions['processing'] = array(
											'url'    => wp_nonce_url( admin_url( 'admin-ajax.php?action=dokan-mark-order-processing&order_id=' . $islabeya_id ), 'dokan-mark-order-processing' ),
											'name'   => __( 'Pasar a procesando', 'temaislabeya' ),
											'action' => 'processing',
											'icon'   => 'pause',
											/* translators: %s: pedido n.º 123. */
											'confirm_message' => sprintf( __( '¿Pasar el %s a «Procesando»?', 'temaislabeya' ), $islabeya_row_name ),
										);
									}
									if ( in_array( $islabeya_status, array( 'pending', 'on-hold', 'processing' ), true ) ) {
										$islabeya_actions['complete'] = array(
											'url'    => wp_nonce_url( admin_url( 'admin-ajax.php?action=dokan-mark-order-complete&order_id=' . $islabeya_id ), 'dokan-mark-order-complete' ),
											'name'   => __( 'Completar', 'temaislabeya' ),
											'action' => 'complete',
											'icon'   => 'check',
											/* translators: %s: pedido n.º 123. */
											'confirm_message' => sprintf( __( '¿Marcar el %s como completado?', 'temaislabeya' ), $islabeya_row_name ),
										);
									}
								}
								$islabeya_actions['view'] = array(
									'url'    => $islabeya_view_url,
									'name'   => __( 'Ver', 'temaislabeya' ),
									'action' => 'view',
									'icon'   => 'eye',
								);
								$islabeya_actions         = apply_filters( 'woocommerce_admin_order_actions', $islabeya_actions, $islabeya_order );
								?>
								<div class="islabeya-ord-actions__list">
									<?php foreach ( $islabeya_actions as $islabeya_action_key => $islabeya_action ) : ?>
										<?php
										$islabeya_confirm = $islabeya_action['confirm_message'] ?? '';
										$islabeya_icon    = ! empty( $islabeya_action['icon'] ) && false === strpos( (string) $islabeya_action['icon'], '<' ) ? $islabeya_action['icon'] : '';
										?>
										<a class="islabeya-ord-act islabeya-ord-act--<?php echo esc_attr( sanitize_html_class( $islabeya_action['action'] ?? $islabeya_action_key ) ); ?>" href="<?php echo esc_url( $islabeya_action['url'] ); ?>"<?php echo $islabeya_confirm ? ' data-islabeya-confirm="' . esc_attr( $islabeya_confirm ) . '"' : ''; ?>>
											<?php
											if ( $islabeya_icon ) {
												islabeya_icon( $islabeya_icon );
											}
											echo esc_html( $islabeya_action['name'] );
											?>
											<span class="islabeya-sr-only"> <?php echo esc_html( $islabeya_row_name ); ?></span>
										</a>
									<?php endforeach; ?>
								</div>
								<?php do_action( 'woocommerce_admin_order_actions_end', $islabeya_order ); ?>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</form>

<?php if ( ! empty( $num_of_pages ) && $num_of_pages > 1 && ! empty( $page_links ) ) : ?>
	<nav class="islabeya-ord-pager" aria-label="<?php esc_attr_e( 'Paginación de pedidos', 'temaislabeya' ); ?>">
		<p class="islabeya-ord-pager__info">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: página actual, 2: total de páginas. */
					__( 'Página %1$s de %2$s', 'temaislabeya' ),
					number_format_i18n( max( 1, (int) ( $page ?? 1 ) ) ),
					number_format_i18n( (int) $num_of_pages )
				)
			);
			?>
		</p>
		<ul class="islabeya-ord-pager__list">
			<?php foreach ( $page_links as $islabeya_link ) : ?>
				<li><?php echo wp_kses_post( $islabeya_link ); ?></li>
			<?php endforeach; ?>
		</ul>
	</nav>
<?php endif; ?>
