<?php
/**
 * Historial de retiros: pestañas por estado (WP-H3; sobrescribe dokan-lite/templates/withdraw/status-listing.php).
 *
 * Mismos enlaces y nonce (`_withdraw_link_nonce`, acción `dokan_withdraw_requests_link`) que los de Dokan.
 *
 * Variable de la plantilla: $current (pending, approved o cancelled).
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_base = dokan_get_navigation_url( 'withdraw-requests' );
$islabeya_tabs = array(
	'pending'   => array(
		'label' => __( 'Pendientes', 'temaislabeya' ),
		'url'   => $islabeya_base,
	),
	'approved'  => array(
		'label' => __( 'Aprobados', 'temaislabeya' ),
		'url'   => add_query_arg(
			array(
				'type'                 => 'approved',
				'_withdraw_link_nonce' => wp_create_nonce( 'dokan_withdraw_requests_link' ),
			),
			$islabeya_base
		),
	),
	'cancelled' => array(
		'label' => __( 'Cancelados', 'temaislabeya' ),
		'url'   => add_query_arg(
			array(
				'type'                 => 'cancelled',
				'_withdraw_link_nonce' => wp_create_nonce( 'dokan_withdraw_requests_link' ),
			),
			$islabeya_base
		),
	),
);
?>
<div class="islabeya-ord-wtop">
	<nav class="islabeya-ord-tabs" aria-label="<?php esc_attr_e( 'Filtrar retiros por estado', 'temaislabeya' ); ?>">
		<ul class="islabeya-ord-tabs__list">
			<?php foreach ( $islabeya_tabs as $islabeya_key => $islabeya_tab ) : ?>
				<li>
					<a class="islabeya-ord-tab islabeya-ord-tab--plain" href="<?php echo esc_url( $islabeya_tab['url'] ); ?>"<?php echo $current === $islabeya_key ? ' aria-current="page"' : ''; ?>>
						<span class="islabeya-ord-tab__name"><?php echo esc_html( $islabeya_tab['label'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( dokan_get_navigation_url( 'withdraw' ) ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Saldo y solicitud', 'temaislabeya' ); ?></a>
</div>
