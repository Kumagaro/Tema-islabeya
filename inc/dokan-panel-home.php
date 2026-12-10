<?php
/**
 * Pantalla de inicio del panel del vendedor (WP-H1): datos de Dokan Lite que pinta dokan/dashboard/dashboard.php.
 * Nada se inventa: son las mismas cifras y funciones que usan los widgets de Dokan Lite.
 *
 * @see docs/pasos-wph1-panel.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ventas del mes en curso por día: los pedidos del vendedor (completados, en proceso y en espera, como el gráfico
 * «Sales this Month» de Dokan Lite) sumados por día. Usa dokan()->order->all(), que funciona con HPOS; la consulta
 * del gráfico de Lite (dokan_get_order_report_data()) lee la tabla de entradas y con HPOS no encuentra nada.
 * Tope de 500 pedidos por mes en esta tarjeta.
 *
 * @param int $seller Vendedor.
 * @return array{days:array<int,array{sales:float,orders:int}>,sales:float,orders:int,max:float}
 */
function islabeya_dsh_month_sales( $seller ) {
	$now    = dokan_current_datetime();
	$today  = (int) $now->format( 'j' );
	$result = array(
		'days'   => array(),
		'sales'  => 0.0,
		'orders' => 0,
		'max'    => 0.0,
	);
	for ( $day = 1; $day <= $today; $day++ ) {
		$result['days'][ $day ] = array(
			'sales'  => 0.0,
			'orders' => 0,
		);
	}

	$orders = dokan()->order->all(
		array(
			'seller_id' => $seller,
			'status'    => array( 'wc-completed', 'wc-processing', 'wc-on-hold' ),
			'date'      => array(
				'from' => $now->modify( 'first day of this month' )->format( 'Y-m-d' ),
				'to'   => $now->format( 'Y-m-d' ),
			),
			'limit'     => 500,
			'return'    => 'objects',
		)
	);

	foreach ( is_array( $orders ) ? $orders : array() as $order ) {
		$created = $order instanceof WC_Order ? $order->get_date_created() : null;
		$day     = $created ? (int) $created->date_i18n( 'j' ) : 0;
		if ( ! isset( $result['days'][ $day ] ) ) {
			continue;
		}
		$total                            = (float) $order->get_total();
		$result['days'][ $day ]['sales'] += $total;
		++$result['days'][ $day ]['orders'];
		$result['sales'] += $total;
		++$result['orders'];
		$result['max'] = max( $result['max'], $result['days'][ $day ]['sales'] );
	}
	return $result;
}

/**
 * Últimos pedidos del vendedor (Dokan Lite: dokan()->order->all()).
 *
 * @param int $seller Vendedor.
 * @param int $limit  Cuántos.
 * @return WC_Order[]
 */
function islabeya_dsh_recent_orders( $seller, $limit = 5 ) {
	$orders = dokan()->order->all(
		array(
			'seller_id' => $seller,
			'limit'     => $limit,
			'paged'     => 1,
			'return'    => 'objects',
		)
	);
	return is_array( $orders ) ? array_filter( $orders, static fn( $order ) => $order instanceof WC_Order ) : array();
}

/**
 * Estado de un pedido para la píldora: clase de color según el estado de WooCommerce.
 *
 * @param string $status Estado sin el prefijo wc-.
 * @return string
 */
function islabeya_dsh_status_tone( $status ) {
	$tones = array(
		'completed'  => 'ok',
		'processing' => 'info',
		'on-hold'    => 'warn',
		'pending'    => 'neutral',
		'cancelled'  => 'bad',
		'failed'     => 'bad',
		'refunded'   => 'bad',
	);
	return isset( $tones[ $status ] ) ? $tones[ $status ] : 'neutral';
}
