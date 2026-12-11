<?php
/**
 * Buscador, filtro de fechas y exportación de pedidos (WP-H3; sobrescribe dokan-lite/templates/orders/date-export.php).
 *
 * Mismos parámetros que Dokan: `search` (número de pedido), `order_date_start`, `order_date_end`, `order_status`,
 * `customer_id` y el nonce `seller_order_filter_nonce` (acción `seller-order-filter-nonce`); la exportación sigue con sus
 * campos `dokan_order_export_all` / `dokan_order_export_filtered` y el nonce `dokan_vendor_order_export_nonce`. El selector
 * de fechas de Dokan (jQuery daterangepicker) pasa a dos campos de fecha nativos, accesibles y con etiqueta visible.
 *
 * Variables de la plantilla: $customer_id, $user_string, $search, $filter_date_start, $filter_date_end, $order_status.
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_orders_url = dokan_get_navigation_url( 'orders' );
$islabeya_counts     = dokan_count_orders( dokan_get_current_user_id() );
if ( empty( $islabeya_counts->total ) ) {
	return; // Sin pedidos no hay nada que buscar ni exportar: lo explica el listado.
}

$islabeya_date   = static function ( $value ) {
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? (string) $value : '';
};
$islabeya_from   = $islabeya_date( $filter_date_start ?? '' );
$islabeya_to     = $islabeya_date( $filter_date_end ?? '' );
$islabeya_search = (string) ( $search ?? '' );
$islabeya_status = (string) ( $order_status ?? 'all' );
$islabeya_active = '' !== $islabeya_search || '' !== $islabeya_from || '' !== $islabeya_to || ! empty( $customer_id );
?>
<section class="islabeya-ord-card islabeya-ord-filters" aria-labelledby="islabeya-ord-filters-title">
	<h2 class="islabeya-sr-only" id="islabeya-ord-filters-title"><?php esc_html_e( 'Buscar y filtrar pedidos', 'temaislabeya' ); ?></h2>
	<form method="get" action="<?php echo esc_url( $islabeya_orders_url ); ?>" class="islabeya-ord-filters__form" id="islabeya-ord-filter-form" novalidate>
		<div class="islabeya-ord-field">
			<label class="islabeya-label" for="islabeya-ord-search"><?php esc_html_e( 'Número de pedido', 'temaislabeya' ); ?></label>
			<div class="islabeya-field-icon">
				<span class="islabeya-field-icon__icon"><?php islabeya_icon( 'magnifying-glass' ); ?></span>
				<input type="search" id="islabeya-ord-search" name="search" class="islabeya-field" value="<?php echo esc_attr( $islabeya_search ); ?>" inputmode="numeric" pattern="[0-9]*" autocomplete="off" placeholder="<?php esc_attr_e( 'Ej.: 1234', 'temaislabeya' ); ?>">
			</div>
		</div>
		<div class="islabeya-ord-field">
			<label class="islabeya-label" for="order_filter_start_date"><?php esc_html_e( 'Desde', 'temaislabeya' ); ?></label>
			<input type="date" id="order_filter_start_date" name="order_date_start" class="islabeya-field" value="<?php echo esc_attr( $islabeya_from ); ?>" autocomplete="off">
		</div>
		<div class="islabeya-ord-field">
			<label class="islabeya-label" for="order_filter_end_date"><?php esc_html_e( 'Hasta', 'temaislabeya' ); ?></label>
			<input type="date" id="order_filter_end_date" name="order_date_end" class="islabeya-field" value="<?php echo esc_attr( $islabeya_to ); ?>" autocomplete="off" aria-describedby="islabeya-ord-date-error">
			<p class="islabeya-field-error" id="islabeya-ord-date-error" role="alert" hidden></p>
		</div>
		<input type="hidden" name="order_status" value="<?php echo esc_attr( $islabeya_status ); ?>">
		<?php if ( ! empty( $customer_id ) ) : ?>
			<input type="hidden" name="customer_id" value="<?php echo esc_attr( $customer_id ); ?>">
		<?php endif; ?>
		<?php wp_nonce_field( 'seller-order-filter-nonce', 'seller_order_filter_nonce', false ); ?>
		<div class="islabeya-ord-filters__actions">
			<button type="submit" name="dokan_order_filter" class="islabeya-btn"><?php islabeya_icon( 'filter' ); ?><?php esc_html_e( 'Filtrar', 'temaislabeya' ); ?></button>
			<?php if ( $islabeya_active ) : ?>
				<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( $islabeya_orders_url ); ?>"><?php esc_html_e( 'Quitar filtros', 'temaislabeya' ); ?></a>
			<?php endif; ?>
		</div>
	</form>

	<?php if ( current_user_can( 'seller' ) || current_user_can( 'dokan_export_order' ) ) : // phpcs:ignore WordPress.WP.Capabilities.Unknown -- las registra Dokan. ?>
		<form method="post" class="islabeya-ord-export" data-islabeya-export>
			<?php wp_nonce_field( 'dokan_vendor_order_export_action', 'dokan_vendor_order_export_nonce' ); ?>
			<input type="hidden" name="order_date_start" value="<?php echo esc_attr( $islabeya_from ); ?>">
			<input type="hidden" name="order_date_end" value="<?php echo esc_attr( $islabeya_to ); ?>">
			<input type="hidden" name="order_status" value="<?php echo esc_attr( $islabeya_status ); ?>">
			<input type="hidden" name="search" value="<?php echo esc_attr( $islabeya_search ); ?>">
			<span class="islabeya-ord-export__title"><?php esc_html_e( 'Exportar a CSV', 'temaislabeya' ); ?></span>
			<button type="submit" name="dokan_order_export_all" class="islabeya-btn islabeya-btn--secondary"><?php esc_html_e( 'Todos los pedidos', 'temaislabeya' ); ?></button>
			<button type="submit" name="dokan_order_export_filtered" class="islabeya-btn islabeya-btn--secondary"><?php esc_html_e( 'Pedidos filtrados', 'temaislabeya' ); ?></button>
		</form>
	<?php endif; ?>
</section>
