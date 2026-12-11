<?php
/**
 * Cabecera de Retiros (WP-H3; sobrescribe dokan-lite/templates/withdraw/header.php).
 *
 * El <h1> pasa a ser el título único de la página (template-dokan-panel.php). El contenedor
 * `#dokan-withdraw-request-popup` se conserva: el JavaScript de Dokan inicializa su ventana sobre él (aquí nunca se
 * abre: la solicitud va en el formulario de la página).
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

global $wp;
$islabeya_is_history = isset( $wp->query_vars['withdraw-requests'] );
?>
<header class="dokan-dashboard-header">
	<h1 class="entry-title"><?php echo esc_html( $islabeya_is_history ? __( 'Historial de retiros', 'temaislabeya' ) : __( 'Retiros', 'temaislabeya' ) ); ?></h1>
	<div id="dokan-withdraw-request-popup" aria-hidden="true" hidden data-izimodal-title="<?php esc_attr_e( 'Solicitar retiro', 'temaislabeya' ); ?>"></div>
</header>
