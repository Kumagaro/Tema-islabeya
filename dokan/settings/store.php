<?php
/**
 * Pantalla de ajustes del panel (WP-H4; sobrescribe dokan-lite/templates/settings/store.php).
 *
 * Misma estructura y mismas acciones que la de Dokan (`dokan_settings_content_area_header`, `dokan_settings_content`…).
 * Sirve a los ajustes de la tienda y a los métodos de cobro.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acciones de Dokan que esta plantilla conserva.

do_action( 'dokan_dashboard_wrap_start' );
?>

<div class="dokan-dashboard-wrap islabeya-set-wrap">
	<?php
	do_action( 'dokan_dashboard_content_before' );
	do_action( 'dokan_dashboard_settings_content_before' );
	?>

	<div class="dokan-dashboard-content dokan-settings-content">
		<?php do_action( 'dokan_settings_content_inside_before' ); ?>

		<article class="dokan-settings-area islabeya-set">
			<?php
			do_action( 'dokan_settings_content_area_header' );
			do_action( 'dokan_settings_content' );
			?>
		</article>
	</div>
</div>

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
