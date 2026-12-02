<?php
/**
 * Mis compras (RF-220.CA2, DV-17, D14): pedidos del usuario como tarjetas con número, fecha, estado en píldora, total
 * y «Ver detalle». Solo los suyos (customer_id del usuario con sesión) y sin los subpedidos de vendedor.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

global $wp;
$islabeya_page  = max( 1, absint( $wp->query_vars['orders'] ?? 1 ) );
$islabeya_uid   = get_current_user_id();
$islabeya_found = $islabeya_uid ? wc_get_orders(
	array(
		'customer_id' => $islabeya_uid,
		'parent'      => 0,
		'limit'       => 10,
		'paginate'    => true,
		'page'        => $islabeya_page,
		'orderby'     => 'date',
		'order'       => 'DESC',
	)
) : null;
?>
<section class="islabeya-acct__card" aria-labelledby="islabeya-account-title">
	<div class="islabeya-acct__head">
		<h2 id="islabeya-account-title"><?php esc_html_e( 'Mis compras', 'temaislabeya' ); ?></h2>
		<p><?php esc_html_e( 'Tus pedidos, del más reciente al más antiguo.', 'temaislabeya' ); ?></p>
	</div>

	<?php if ( ! $islabeya_found || ! $islabeya_found->orders ) : ?>
		<div class="islabeya-acct__empty">
			<?php islabeya_icon( 'bag-shopping' ); ?>
			<h3><?php esc_html_e( 'Aún no tienes compras', 'temaislabeya' ); ?></h3>
			<p><?php esc_html_e( 'Cuando hagas un pedido, lo verás aquí.', 'temaislabeya' ); ?></p>
			<a class="islabeya-btn" href="<?php echo esc_url( islabeya_url( 'shop' ) ); ?>"><?php esc_html_e( 'Ir a la tienda', 'temaislabeya' ); ?></a>
		</div>
	<?php else : ?>
		<ul class="islabeya-acct__orders">
			<?php foreach ( $islabeya_found->orders as $islabeya_order ) : ?>
				<?php $islabeya_status = islabeya_track_status( $islabeya_order->get_status() ); ?>
				<li class="islabeya-acct__order">
					<div class="islabeya-acct__order-main">
						<?php /* translators: %s: número de pedido. */ ?>
						<h3><?php echo esc_html( sprintf( __( 'Pedido %s', 'temaislabeya' ), '#' . $islabeya_order->get_order_number() ) ); ?></h3>
						<span class="islabeya-acct__order-date"><?php echo esc_html( wc_format_datetime( $islabeya_order->get_date_created() ) ); ?></span>
					</div>
					<span class="islabeya-pill islabeya-acct__status<?php echo $islabeya_status['problem'] ? ' is-problem' : ''; ?>"><?php echo esc_html( $islabeya_status['label'] ); ?></span>
					<strong class="islabeya-acct__order-total"><?php echo wp_kses_post( $islabeya_order->get_formatted_order_total() ); ?></strong>
					<a class="islabeya-btn islabeya-btn--secondary islabeya-acct__order-link" href="<?php echo esc_url( $islabeya_order->get_view_order_url() ); ?>">
						<?php esc_html_e( 'Ver detalle', 'temaislabeya' ); ?>
						<?php /* translators: %s: número de pedido. */ ?>
						<span class="islabeya-sr-only"><?php echo esc_html( sprintf( __( ' del pedido %s', 'temaislabeya' ), '#' . $islabeya_order->get_order_number() ) ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( $islabeya_found->max_num_pages > 1 ) : ?>
			<nav class="islabeya-acct__pager" aria-label="<?php esc_attr_e( 'Páginas de compras', 'temaislabeya' ); ?>">
				<?php if ( $islabeya_page > 1 ) : ?>
					<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $islabeya_page - 1, wc_get_page_permalink( 'myaccount' ) ) ); ?>"><?php esc_html_e( 'Anteriores', 'temaislabeya' ); ?></a>
				<?php endif; ?>
				<?php if ( $islabeya_page < $islabeya_found->max_num_pages ) : ?>
					<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $islabeya_page + 1, wc_get_page_permalink( 'myaccount' ) ) ); ?>"><?php esc_html_e( 'Siguientes', 'temaislabeya' ); ?></a>
				<?php endif; ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
</section>
