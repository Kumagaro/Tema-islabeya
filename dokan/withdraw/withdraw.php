<?php
/**
 * Retiros del panel del vendedor (WP-H3; sobrescribe dokan-lite/templates/withdraw/withdraw.php).
 *
 * Misma estructura y mismas acciones que la de Dokan (`dokan_withdraw_content_area_header`, `dokan_withdraw_content`…).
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
	do_action( 'dokan_withdraw_content_before' );
	?>

	<div class="dokan-dashboard-content dokan-withdraw-content">
		<?php do_action( 'dokan_withdraw_content_inside_before' ); ?>

		<article class="dokan-withdraw-area islabeya-ord">
			<?php do_action( 'dokan_withdraw_content_area_header' ); ?>

			<div class="entry-content">
				<?php do_action( 'dokan_withdraw_content' ); ?>
			</div>
		</article>

		<?php do_action( 'dokan_withdraw_content_inside_after' ); ?>
	</div>

	<?php
	do_action( 'dokan_dashboard_content_after' );
	do_action( 'dokan_withdraw_content_after' );
	?>
</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
