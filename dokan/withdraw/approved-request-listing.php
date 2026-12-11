<?php
/**
 * Retiros aprobados (WP-H3; sobrescribe dokan-lite/templates/withdraw/approved-request-listing.php).
 *
 * Variable de la plantilla: $requests (WeDevs\Dokan\Withdraw\Withdraw[]).
 *
 * @see docs/pasos-wph3-pedidos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_state = islabeya_ord_withdraw_status( 1 );
?>
<section class="islabeya-ord-card">
	<div class="islabeya-ord-tablewrap">
		<table class="islabeya-ord-table islabeya-ord-table--withdraw" role="table">
			<caption class="islabeya-sr-only"><?php esc_html_e( 'Retiros aprobados', 'temaislabeya' ); ?></caption>
			<thead role="rowgroup">
				<tr role="row">
					<th scope="col" role="columnheader" class="islabeya-ord-num"><?php esc_html_e( 'Importe', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Método', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader" class="islabeya-ord-num"><?php esc_html_e( 'Comisión', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader" class="islabeya-ord-num"><?php esc_html_e( 'Recibido', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Fecha', 'temaislabeya' ); ?></th>
					<th scope="col" role="columnheader"><?php esc_html_e( 'Estado', 'temaislabeya' ); ?></th>
				</tr>
			</thead>
			<tbody role="rowgroup">
				<?php foreach ( $requests as $islabeya_row ) : ?>
					<tr role="row" class="islabeya-ord-row">
						<th scope="row" role="rowheader" class="islabeya-ord-num islabeya-ord-id" data-label="<?php esc_attr_e( 'Importe', 'temaislabeya' ); ?>"><?php echo wp_kses_post( wc_price( $islabeya_row->get_amount() ) ); ?></th>
						<td role="cell" data-label="<?php esc_attr_e( 'Método', 'temaislabeya' ); ?>"><?php echo esc_html( dokan_withdraw_get_method_title( $islabeya_row->get_method(), $islabeya_row ) ); ?></td>
						<td role="cell" class="islabeya-ord-num" data-label="<?php esc_attr_e( 'Comisión', 'temaislabeya' ); ?>"><?php echo wp_kses_post( wc_price( $islabeya_row->get_charge() ) ); ?></td>
						<td role="cell" class="islabeya-ord-num" data-label="<?php esc_attr_e( 'Recibido', 'temaislabeya' ); ?>"><?php echo wp_kses_post( wc_price( $islabeya_row->get_receivable_amount() ) ); ?></td>
						<td role="cell" data-label="<?php esc_attr_e( 'Fecha', 'temaislabeya' ); ?>"><?php echo esc_html( islabeya_ord_withdraw_date( $islabeya_row->get_date() ) ); ?></td>
						<td role="cell" data-label="<?php esc_attr_e( 'Estado', 'temaislabeya' ); ?>"><span class="islabeya-ord-badge islabeya-ord-badge--<?php echo esc_attr( $islabeya_state['tone'] ); ?>"><?php echo esc_html( $islabeya_state['label'] ); ?></span></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
