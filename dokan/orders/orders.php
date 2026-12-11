<?php
/**
 * Pedidos del panel del vendedor (WP-H3; sobrescribe dokan-lite/templates/orders/orders.php).
 *
 * Misma estructura y mismas acciones que la de Dokan: el filtro de estados, el listado y el detalle los imprimen
 * orders/orders-status-filter.php, orders/date-export.php, orders/listing.php y orders/details.php.
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acciones de Dokan que esta plantilla conserva.

do_action( 'dokan_dashboard_wrap_start' );
?>

<div class="dokan-dashboard-wrap islabeya-ord-wrap">
	<?php
	do_action( 'dokan_dashboard_content_before' );
	do_action( 'dokan_order_content_before' );
	?>

	<div class="dokan-dashboard-content dokan-orders-content">
		<?php do_action( 'dokan_order_content_inside_before' ); ?>

		<article class="dokan-orders-area islabeya-ord">
			<?php do_action( 'dokan_order_inside_content' ); ?>
		</article>

		<?php do_action( 'dokan_order_content_inside_after' ); ?>
	</div>

	<?php
	do_action( 'dokan_dashboard_content_after' );
	do_action( 'dokan_order_content_after' );
	?>
</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
