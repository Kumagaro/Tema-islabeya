<?php
/**
 * Retiros pendientes (WP-H3; sobrescribe dokan-lite/templates/withdraw/pending-request-listing.php).
 *
 * El enlace de cancelar conserva la URL y el nonce `dokan_cancel_withdraw` de Dokan; pide confirmación con el diálogo
 * del tema (sin JavaScript sigue funcionando como enlace).
 *
 * Variable de la plantilla: $withdraw_requests (WeDevs\Dokan\Withdraw\Withdraw[]).
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $withdraw_requests ) ) :
	?>
	<section class="islabeya-ord-card islabeya-ord-empty">
		<span class="islabeya-ord-empty__icon" aria-hidden="true"><?php islabeya_icon( 'credit-card' ); ?></span>
		<h2 class="islabeya-ord-empty__title"><?php esc_html_e( 'No tienes solicitudes pendientes', 'temaislabeya' ); ?></h2>
		<p class="islabeya-ord-empty__text"><?php esc_html_e( 'Cuando pidas un retiro, aparecerá aquí hasta que se revise.', 'temaislabeya' ); ?></p>
		<a class="islabeya-btn" href="<?php echo esc_url( dokan_get_navigation_url( 'withdraw' ) . '#islabeya-withdraw-form' ); ?>"><?php esc_html_e( 'Solicitar un retiro', 'temaislabeya' ); ?></a>
	</section>
	<?php
	return;
endif;
?>
<section class="islabeya-ord-card">
	<div class="islabeya-ord-tablewrap">
		<table class="islabeya-ord-table islabeya-ord-table--withdraw" role="table">
			<caption class="islabeya-sr-only"><?php esc_html_e( 'Solicitudes de retiro pendientes', 'temaislabeya' ); ?></caption>
			<thead role="rowgroup">
				<tr role="row">
					<th scope="col" role="columnheader" class="islabeya-ord-num"><?php esc_html_e( 'Importe', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Método', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Fecha', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Estado', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Acciones', 'temaislabeya' ); ?></th>
				</tr>
			</thead>
			<tbody role="rowgroup">
				<?php foreach ( $withdraw_requests as $islabeya_request ) : ?>
					<?php
					$islabeya_state  = islabeya_ord_withdraw_status( $islabeya_request->get_status() );
					$islabeya_cancel = wp_nonce_url(
						add_query_arg(
							array(
								'dokan_handle_withdraw_request' => 'cancel',
								'id' => $islabeya_request->get_id(),
							),
							dokan_get_navigation_url( 'withdraw-requests' )
						),
						'dokan_cancel_withdraw'
					);
					?>
					<tr role="row" class="islabeya-ord-row">
						<th scope="row" role="rowheader" class="islabeya-ord-num islabeya-ord-id" data-label="<?php esc_attr_e( 'Importe', 'temaislabeya' ); ?>"><?php echo wp_kses_post( wc_price( $islabeya_request->get_amount() ) ); ?></th>
						<td role="cell" data-label="<?php esc_attr_e( 'Método', 'temaislabeya' ); ?>"><?php echo esc_html( dokan_withdraw_get_method_title( $islabeya_request->get_method(), $islabeya_request->get_data() ) ); ?></td>
						<td role="cell" data-label="<?php esc_attr_e( 'Fecha', 'temaislabeya' ); ?>"><?php echo esc_html( islabeya_ord_withdraw_date( $islabeya_request->get_date() ) ); ?></td>
						<td role="cell" data-label="<?php esc_attr_e( 'Estado', 'temaislabeya' ); ?>"><span class="islabeya-ord-badge islabeya-ord-badge--<?php echo esc_attr( $islabeya_state['tone'] ); ?>"><?php echo esc_html( $islabeya_state['label'] ); ?></span></td>
						<td role="cell" class="islabeya-ord-actions" data-label="<?php esc_attr_e( 'Acciones', 'temaislabeya' ); ?>">
							<a class="islabeya-ord-act islabeya-ord-act--cancel" href="<?php echo esc_url( $islabeya_cancel ); ?>" data-islabeya-confirm="<?php esc_attr_e( '¿Quieres cancelar esta solicitud de retiro?', 'temaislabeya' ); ?>"><?php esc_html_e( 'Cancelar solicitud', 'temaislabeya' ); ?></a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
