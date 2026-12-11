<?php
/**
 * Filtro de pedidos por estado, con contadores (WP-H3; sobrescribe dokan-lite/templates/orders/orders-status-filter.php).
 *
 * En el listado: pestañas con enlaces a `?order_status=…&seller_order_filter_nonce=…` (los mismos que los de Dokan, con
 * sus filtros `dokan_vendor_dashboard_excluded_order_statuses` y `dokan_vendor_dashboard_order_listing_statuses`). En el
 * detalle de un pedido solo se conserva la acción `dokan_order_status_filter_before` (el botón de volver es del detalle).
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- ganchos de Dokan que esta plantilla conserva.

if ( isset( $_GET['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo decide qué se pinta; el detalle comprueba su nonce.
	ob_start();
	/** Dokan 4.0.0: contenido antes del filtro de estados. */
	do_action( 'dokan_order_status_filter_before', absint( $_GET['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$islabeya_before = trim( ob_get_clean() );
	if ( '' !== $islabeya_before ) {
		echo '<div class="islabeya-ord-before">' . $islabeya_before . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- salida de la acción de Dokan.
	}
	return;
}

$islabeya_orders_url = dokan_get_navigation_url( 'orders' );
$islabeya_counts     = dokan_count_orders( dokan_get_current_user_id() );
$islabeya_total      = (int) ( $islabeya_counts->total ?? 0 );
$islabeya_nonce      = wp_create_nonce( 'seller-order-filter-nonce' );
$islabeya_current    = 'all';

if ( isset( $_GET['seller_order_filter_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['seller_order_filter_nonce'] ) ), 'seller-order-filter-nonce' ) ) {
	$islabeya_current = isset( $_GET['order_status'] ) ? sanitize_text_field( wp_unslash( $_GET['order_status'] ) ) : $islabeya_current;
}

$islabeya_excluded = array_flip( (array) apply_filters( 'dokan_vendor_dashboard_excluded_order_statuses', array( 'wc-checkout-draft' ) ) );
$islabeya_statuses = array_merge( array( 'all' => __( 'Todos', 'temaislabeya' ) ), array_diff_key( wc_get_order_statuses(), $islabeya_excluded ) );
/** Estados del listado (Dokan 3.10.4). */
$islabeya_statuses = apply_filters( 'dokan_vendor_dashboard_order_listing_statuses', $islabeya_statuses );

// Sin pedidos todavía no hay nada que filtrar: lo explica el estado vacío del listado.
if ( ! $islabeya_total ) {
	return;
}
?>
<nav class="islabeya-ord-tabs" aria-label="<?php esc_attr_e( 'Filtrar pedidos por estado', 'temaislabeya' ); ?>">
	<ul class="islabeya-ord-tabs__list">
		<?php foreach ( $islabeya_statuses as $islabeya_key => $islabeya_label ) : ?>
			<?php
			$islabeya_count  = 'all' === $islabeya_key ? $islabeya_total : (int) ( $islabeya_counts->{$islabeya_key} ?? 0 );
			$islabeya_active = $islabeya_current === $islabeya_key;
			$islabeya_url    = add_query_arg(
				array(
					'order_status'              => $islabeya_key,
					'seller_order_filter_nonce' => $islabeya_nonce,
				),
				$islabeya_orders_url
			);
			?>
			<li>
				<a class="islabeya-ord-tab<?php echo $islabeya_count ? '' : ' is-empty'; ?>" href="<?php echo esc_url( $islabeya_url ); ?>"<?php echo $islabeya_active ? ' aria-current="page"' : ''; ?>>
					<span class="islabeya-ord-tab__name"><?php echo esc_html( $islabeya_label ); ?></span>
					<span class="islabeya-ord-tab__count"><?php echo esc_html( number_format_i18n( $islabeya_count ) ); ?><span class="islabeya-sr-only"> <?php echo esc_html( _n( 'pedido', 'pedidos', $islabeya_count, 'temaislabeya' ) ); ?></span></span>
				</a>
			</li>
		<?php endforeach; ?>
		<?php do_action( 'dokan_status_listing_item', $islabeya_counts ); ?>
	</ul>
</nav>
