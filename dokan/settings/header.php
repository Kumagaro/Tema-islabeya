<?php
/**
 * Cabecera de los ajustes (WP-H4; sobrescribe dokan-lite/templates/settings/header.php).
 *
 * Conserva `header.dokan-dashboard-header` (el JavaScript de Dokan se desplaza a él al guardar) y el botón superior
 * `.dokan-update-setting-top-button`, que Dokan enlaza con el botón de envío del formulario de la tienda. El título es el
 * único h1 de la página: el panel lo toma de aquí y, si la cabecera se queda vacía (cobros), la oculta.
 *
 * Variables de la plantilla: $heading, $is_store_setting.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_title = islabeya_set_heading( wp_strip_all_tags( (string) $heading ) );

if ( empty( $is_store_setting ) ) {
	// Sin espacios entre las etiquetas: al sacar el h1, el panel deja la cabecera vacía (`:empty`) y no ocupa sitio.
	echo '<header class="dokan-dashboard-header islabeya-set-head"><h1 class="entry-title islabeya-set-head__title">' . esc_html( $islabeya_title ) . '</h1></header>';
	return;
}
?>
<header class="dokan-dashboard-header islabeya-set-head">
	<h1 class="entry-title islabeya-set-head__title"><?php echo esc_html( $islabeya_title ); ?></h1>
	<p class="islabeya-set-head__lead"><?php esc_html_e( 'Así te ven tus compradores. Los cambios se aplican en cuanto guardas.', 'temaislabeya' ); ?></p>
	<span class="dokan-update-setting-top">
		<button type="button" class="dokan-update-setting-top-button islabeya-btn"><?php esc_html_e( 'Guardar cambios', 'temaislabeya' ); ?></button>
	</span>
</header>
