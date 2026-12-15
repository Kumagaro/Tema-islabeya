<?php
/**
 * Inicio del panel del vendedor (WP-H1; sobrescribe dokan-lite/templates/dashboard/dashboard.php).
 *
 * Tarjetas de métricas, ventas del mes, pedidos por estado, últimos pedidos y productos, con las funciones de
 * Dokan Lite (dokan_author_total_sales(), dokan_count_orders(), dokan_count_posts()…). Conserva las acciones de
 * Dokan (dokan_dashboard_wrap_start, …_content_before, …_inside_before, …_before_widgets, …_left_widgets,
 * …_right_widgets, …_inside_after, …_content_after, …_wrap_end): los widgets propios de Lite se sustituyen por
 * estas tarjetas y lo que otros plugins añadan a left/right sigue saliendo en «Otros datos».
 *
 * @see docs/pasos-wph1-panel.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acciones de Dokan que esta plantilla conserva.

$islabeya_seller  = dokan_get_current_user_id();
$islabeya_user    = wp_get_current_user();
$islabeya_store   = islabeya_dsh_store();
$islabeya_enabled = dokan_is_seller_enabled( $islabeya_seller );
$islabeya_orders  = dokan_count_orders( $islabeya_seller );
$islabeya_posts   = dokan_count_posts( 'product', $islabeya_seller );

$islabeya_can_sales    = current_user_can( 'dokan_view_sales_overview' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- las registra Dokan.
$islabeya_can_orders   = current_user_can( 'dokan_view_order_report' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
$islabeya_can_products = current_user_can( 'dokan_view_product_status_report' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
$islabeya_can_order    = current_user_can( 'dokan_view_order' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
$islabeya_can_chart    = current_user_can( 'dokan_view_sales_report_chart' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown

// Pedidos: completados, en proceso y en espera (los mismos del gráfico del mes). Antes se sumaban los estados que
// cuentan para retiros (completado y reembolsado), y un pedido en proceso daba 0. La insignia de «Pedidos» del menú
// lateral (Dokan) es solo wc-processing: los pedidos por atender.
$islabeya_order_total = 0;
foreach ( array( 'wc-completed', 'wc-processing', 'wc-on-hold' ) as $islabeya_status ) {
	if ( isset( $islabeya_orders->$islabeya_status ) ) {
		$islabeya_order_total += (int) $islabeya_orders->$islabeya_status;
	}
}
$islabeya_product_total = (int) $islabeya_posts->total;
$islabeya_is_new        = ! $islabeya_product_total && ! (int) $islabeya_orders->total;

$islabeya_orders_url   = dokan_get_navigation_url( 'orders' );
$islabeya_products_url = dokan_get_navigation_url( 'products' );
$islabeya_withdraw_url = dokan_get_navigation_url( 'withdraw' );
$islabeya_settings_url = dokan_get_navigation_url( 'settings/store' );

// Tarjetas de métricas (solo las que el permiso del vendedor deja ver).
$islabeya_metrics = array();
if ( $islabeya_can_sales ) {
	$islabeya_metrics[] = array(
		'icon'  => 'chart-bar',
		'label' => __( 'Ventas netas', 'temaislabeya' ),
		'value' => wc_price( dokan_author_total_sales( $islabeya_seller ) ),
	);
	$islabeya_metrics[] = array(
		'icon'  => 'circle-check',
		'label' => __( 'Ganancias', 'temaislabeya' ),
		'value' => dokan_get_seller_earnings( $islabeya_seller ),
	);
}
if ( $islabeya_can_sales || $islabeya_can_orders ) {
	$islabeya_metrics[] = array(
		'icon'  => 'bag-shopping',
		'label' => __( 'Pedidos', 'temaislabeya' ),
		'value' => esc_html( number_format_i18n( $islabeya_order_total ) ),
		'url'   => $islabeya_orders_url,
	);
}
$islabeya_metrics[] = array(
	'icon'  => 'box',
	'label' => __( 'Productos', 'temaislabeya' ),
	/* translators: %s: número de productos publicados. */
	'hint'  => sprintf( _n( '%s publicado', '%s publicados', (int) $islabeya_posts->publish, 'temaislabeya' ), number_format_i18n( (int) $islabeya_posts->publish ) ),
	'value' => esc_html( number_format_i18n( $islabeya_product_total ) ),
	'url'   => $islabeya_products_url,
);
if ( $islabeya_can_sales ) {
	$islabeya_metrics[] = array(
		'icon'  => 'eye',
		'label' => __( 'Visitas a tus productos', 'temaislabeya' ),
		'value' => esc_html( number_format_i18n( (int) dokan_author_pageviews( $islabeya_seller ) ) ),
	);
	$islabeya_metrics[] = array(
		'icon'  => 'wallet',
		'label' => __( 'Saldo disponible', 'temaislabeya' ),
		'value' => dokan_get_seller_balance( $islabeya_seller ),
		'url'   => $islabeya_withdraw_url,
	);
}

// Los widgets de Lite se sustituyen por las tarjetas; lo que añadan otros plugins se conserva abajo.
foreach ( array(
	array( 'dokan_dashboard_left_widgets', 'get_big_counter_widgets', 10 ),
	array( 'dokan_dashboard_left_widgets', 'get_orders_widgets', 15 ),
	array( 'dokan_dashboard_left_widgets', 'get_products_widgets', 20 ),
	array( 'dokan_dashboard_right_widgets', 'get_sales_report_chart_widget', 10 ),
) as $islabeya_widget ) {
	dokan_remove_hook_for_anonymous_class( $islabeya_widget[0], 'WeDevs\Dokan\Dashboard\Templates\Dashboard', $islabeya_widget[1], $islabeya_widget[2] );
}
dokan_remove_hook_for_anonymous_class( 'dokan_dashboard_before_widgets', 'WeDevs\Dokan\Analytics\VendorDashboardManager', 'add_dashboard_content', 20 ); // Contenedor vacío de la analítica React.

do_action( 'dokan_dashboard_wrap_start' );
?>

<div class="dokan-dashboard-wrap islabeya-dsh-home">
	<?php
	/** Dokan: aquí iba el menú lateral (get_dashboard_side_navigation); el panel del tema lo pinta fuera. */
	do_action( 'dokan_dashboard_content_before' );
	?>

	<div class="dokan-dashboard-content">
		<?php
		/** Dokan: avisos del panel (cuenta no habilitada, cambio de usuario…). */
		do_action( 'dokan_dashboard_content_inside_before' );
		?>

		<article class="dashboard-content-area">
			<?php do_action( 'dokan_dashboard_before_widgets' ); ?>

			<h1 class="islabeya-dsh-home__title">
				<?php
				/* translators: %s: nombre del vendedor. */
				echo esc_html( sprintf( __( 'Hola, %s', 'temaislabeya' ), islabeya_user_first_name( $islabeya_user ) ) );
				?>
			</h1>
			<p class="islabeya-dsh-lede"><?php esc_html_e( 'Así va tu tienda.', 'temaislabeya' ); ?></p>

			<div class="islabeya-dsh-grid islabeya-dsh-grid--top">
				<section class="islabeya-dsh-card" aria-labelledby="islabeya-dsh-status">
					<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-status"><?php esc_html_e( 'Estado de la tienda', 'temaislabeya' ); ?></h2>
					<p class="islabeya-dsh-store">
						<span class="islabeya-dsh-store__name"><?php echo esc_html( $islabeya_store['name'] ); ?></span>
						<?php if ( $islabeya_enabled ) : ?>
							<span class="islabeya-pill islabeya-dsh-pill--ok"><?php islabeya_icon( 'circle-check' ); ?><?php esc_html_e( 'Activa', 'temaislabeya' ); ?></span>
						<?php else : ?>
							<span class="islabeya-pill islabeya-dsh-pill--warn"><?php islabeya_icon( 'triangle-exclamation' ); ?><?php esc_html_e( 'Pendiente de aprobación', 'temaislabeya' ); ?></span>
						<?php endif; ?>
					</p>
					<p class="islabeya-dsh-card__text">
						<?php echo $islabeya_enabled ? esc_html__( 'Tu tienda está abierta y puede vender.', 'temaislabeya' ) : esc_html__( 'Aún no puedes vender hasta que el equipo de IslaBeya la apruebe.', 'temaislabeya' ); ?>
					</p>
					<a class="islabeya-dsh-link" href="<?php echo esc_url( $islabeya_settings_url ); ?>"><?php esc_html_e( 'Ajustes de la tienda', 'temaislabeya' ); ?><?php islabeya_icon( 'chevron-right' ); ?></a>
				</section>

				<section class="islabeya-dsh-card" aria-labelledby="islabeya-dsh-quick">
					<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-quick"><?php esc_html_e( 'Accesos rápidos', 'temaislabeya' ); ?></h2>
					<div class="islabeya-dsh-quick">
						<?php if ( current_user_can( 'dokan_add_product' ) ) : // phpcs:ignore WordPress.WP.Capabilities.Unknown ?>
							<a class="islabeya-btn" href="<?php echo esc_url( dokan_get_new_product_url() ); ?>"><?php esc_html_e( 'Añadir producto', 'temaislabeya' ); ?></a>
						<?php endif; ?>
						<?php if ( current_user_can( 'dokan_view_order_menu' ) ) : // phpcs:ignore WordPress.WP.Capabilities.Unknown ?>
							<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( $islabeya_orders_url ); ?>"><?php esc_html_e( 'Ver pedidos', 'temaislabeya' ); ?></a>
						<?php endif; ?>
						<?php if ( current_user_can( 'dokan_view_withdraw_menu' ) ) : // phpcs:ignore WordPress.WP.Capabilities.Unknown ?>
							<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( $islabeya_withdraw_url ); ?>"><?php esc_html_e( 'Retiros', 'temaislabeya' ); ?></a>
						<?php endif; ?>
					</div>
				</section>
			</div>

			<ul class="islabeya-dsh-metrics" style="--islabeya-cols: <?php echo esc_attr( 6 === count( $islabeya_metrics ) ? 3 : min( count( $islabeya_metrics ), 5 ) ); ?>" aria-label="<?php esc_attr_e( 'Resumen de la tienda', 'temaislabeya' ); ?>">
				<?php foreach ( $islabeya_metrics as $islabeya_metric ) : ?>
					<li class="islabeya-dsh-metric">
						<span class="islabeya-dsh-metric__icon"><?php islabeya_icon( $islabeya_metric['icon'] ); ?></span>
						<span class="islabeya-dsh-metric__label"><?php echo esc_html( $islabeya_metric['label'] ); ?></span>
						<span class="islabeya-dsh-metric__value">
							<?php if ( ! empty( $islabeya_metric['url'] ) ) : ?>
								<a href="<?php echo esc_url( $islabeya_metric['url'] ); ?>"><?php echo wp_kses_post( $islabeya_metric['value'] ); ?></a>
							<?php else : ?>
								<?php echo wp_kses_post( $islabeya_metric['value'] ); ?>
							<?php endif; ?>
						</span>
						<?php if ( ! empty( $islabeya_metric['hint'] ) ) : ?>
							<span class="islabeya-dsh-metric__hint"><?php echo esc_html( $islabeya_metric['hint'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $islabeya_is_new ) : ?>
				<section class="islabeya-dsh-card islabeya-dsh-empty" aria-labelledby="islabeya-dsh-start">
					<span class="islabeya-dsh-empty__icon"><?php islabeya_icon( 'store' ); ?></span>
					<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-start"><?php esc_html_e( 'Tu tienda está lista para empezar', 'temaislabeya' ); ?></h2>
					<p class="islabeya-dsh-card__text"><?php esc_html_e( 'Cuando publiques tu primer producto y recibas pedidos, aquí verás tus ventas y tu actividad.', 'temaislabeya' ); ?></p>
					<ol class="islabeya-dsh-steps">
						<li><?php esc_html_e( 'Añade tu primer producto con fotos y precio.', 'temaislabeya' ); ?></li>
						<li>
							<?php esc_html_e( 'Revisa los ajustes de tu tienda.', 'temaislabeya' ); ?>
							<a href="<?php echo esc_url( $islabeya_settings_url ); ?>"><?php esc_html_e( 'Abrir ajustes', 'temaislabeya' ); ?></a>
						</li>
						<li><?php esc_html_e( 'Completa tus datos de cobro para poder retirar tus ganancias.', 'temaislabeya' ); ?></li>
					</ol>
					<?php if ( current_user_can( 'dokan_add_product' ) ) : // phpcs:ignore WordPress.WP.Capabilities.Unknown ?>
						<a class="islabeya-btn" href="<?php echo esc_url( dokan_get_new_product_url() ); ?>"><?php esc_html_e( 'Añadir mi primer producto', 'temaislabeya' ); ?></a>
					<?php endif; ?>
				</section>
			<?php else : ?>
				<div class="islabeya-dsh-grid islabeya-dsh-grid--wide">
					<?php if ( $islabeya_can_chart ) : ?>
						<?php $islabeya_month = islabeya_dsh_month_sales( $islabeya_seller ); ?>
						<section class="islabeya-dsh-card" aria-labelledby="islabeya-dsh-chart">
							<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-chart"><?php esc_html_e( 'Ventas de este mes', 'temaislabeya' ); ?></h2>
							<?php if ( $islabeya_month['sales'] > 0 ) : ?>
								<p class="islabeya-dsh-card__text">
									<?php
									/* translators: 1: importe vendido, 2: número de pedidos. */
									echo wp_kses_post( sprintf( _n( '%1$s en %2$s pedido', '%1$s en %2$s pedidos', $islabeya_month['orders'], 'temaislabeya' ), wc_price( $islabeya_month['sales'] ), number_format_i18n( $islabeya_month['orders'] ) ) );
									?>
								</p>
								<ol class="islabeya-dsh-bars">
									<?php foreach ( $islabeya_month['days'] as $islabeya_day => $islabeya_figures ) : ?>
										<li class="islabeya-dsh-bars__day" style="--islabeya-bar: <?php echo esc_attr( $islabeya_figures['sales'] > 0 ? max( 3, round( $islabeya_figures['sales'] / $islabeya_month['max'] * 100 ) ) : 0 ); ?>%">
											<span class="islabeya-dsh-bars__bar" aria-hidden="true"></span>
											<span class="islabeya-sr-only">
												<?php
												/* translators: 1: día del mes, 2: importe vendido, 3: número de pedidos. */
												echo wp_kses_post( sprintf( __( 'Día %1$s: %2$s, %3$s pedidos', 'temaislabeya' ), number_format_i18n( $islabeya_day ), wp_strip_all_tags( wc_price( $islabeya_figures['sales'] ) ), number_format_i18n( $islabeya_figures['orders'] ) ) );
												?>
											</span>
										</li>
									<?php endforeach; ?>
								</ol>
								<p class="islabeya-dsh-bars__axis" aria-hidden="true">
									<span><?php echo esc_html( number_format_i18n( 1 ) ); ?></span>
									<span><?php echo esc_html( number_format_i18n( count( $islabeya_month['days'] ) ) ); ?></span>
								</p>
							<?php else : ?>
								<p class="islabeya-dsh-card__text"><?php esc_html_e( 'Todavía no hay ventas este mes.', 'temaislabeya' ); ?></p>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<?php if ( $islabeya_can_orders ) : ?>
						<?php
						$islabeya_filter_nonce = wp_create_nonce( 'seller-order-filter-nonce' );
						$islabeya_by_status    = array( 'pending', 'processing', 'on-hold', 'completed', 'cancelled', 'refunded' );
						?>
						<section class="islabeya-dsh-card" aria-labelledby="islabeya-dsh-bystatus">
							<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-bystatus"><?php esc_html_e( 'Pedidos por estado', 'temaislabeya' ); ?></h2>
							<ul class="islabeya-dsh-status">
								<?php foreach ( $islabeya_by_status as $islabeya_slug ) : ?>
									<?php
									$islabeya_key   = 'wc-' . $islabeya_slug;
									$islabeya_count = isset( $islabeya_orders->$islabeya_key ) ? (int) $islabeya_orders->$islabeya_key : 0;
									?>
									<li>
										<a href="
										<?php
										echo esc_url(
											add_query_arg(
												array(
													'order_status' => $islabeya_key,
													'seller_order_filter_nonce' => $islabeya_filter_nonce,
												),
												$islabeya_orders_url
											)
										);
										?>
													">
											<span class="islabeya-dsh-dot islabeya-dsh-dot--<?php echo esc_attr( islabeya_dsh_status_tone( $islabeya_slug ) ); ?>" aria-hidden="true"></span>
											<span class="islabeya-dsh-status__name"><?php echo esc_html( wc_get_order_status_name( $islabeya_slug ) ); ?></span>
											<span class="islabeya-dsh-status__count"><?php echo esc_html( number_format_i18n( $islabeya_count ) ); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>
				</div>

				<div class="islabeya-dsh-grid islabeya-dsh-grid--wide">
					<?php if ( $islabeya_can_orders || $islabeya_can_sales ) : ?>
						<?php $islabeya_recent = islabeya_dsh_recent_orders( $islabeya_seller ); ?>
						<section class="islabeya-dsh-card" aria-labelledby="islabeya-dsh-recent">
							<div class="islabeya-dsh-card__head">
								<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-recent"><?php esc_html_e( 'Últimos pedidos', 'temaislabeya' ); ?></h2>
								<a class="islabeya-dsh-link" href="<?php echo esc_url( $islabeya_orders_url ); ?>"><?php esc_html_e( 'Ver todos', 'temaislabeya' ); ?></a>
							</div>
							<?php if ( $islabeya_recent ) : ?>
								<ul class="islabeya-dsh-orders">
									<?php foreach ( $islabeya_recent as $islabeya_order ) : ?>
										<?php
										$islabeya_name = trim( $islabeya_order->get_formatted_billing_full_name() );
										$islabeya_link = wp_nonce_url( add_query_arg( array( 'order_id' => $islabeya_order->get_id() ), $islabeya_orders_url ), 'dokan_view_order' );
										?>
										<li class="islabeya-dsh-orders__row">
											<span class="islabeya-dsh-orders__main">
												<?php if ( $islabeya_can_order ) : ?>
													<a class="islabeya-dsh-orders__id" href="<?php echo esc_url( $islabeya_link ); ?>">
												<?php else : ?>
													<span class="islabeya-dsh-orders__id">
												<?php endif; ?>
												<?php
												/* translators: %s: número de pedido. */
												echo esc_html( sprintf( __( 'Pedido n.º %s', 'temaislabeya' ), $islabeya_order->get_order_number() ) );
												?>
												<?php echo $islabeya_can_order ? '</a>' : '</span>'; ?>
												<span class="islabeya-dsh-orders__meta"><?php echo esc_html( $islabeya_name ? $islabeya_name : __( 'Cliente', 'temaislabeya' ) ); ?> · <?php echo esc_html( wc_format_datetime( $islabeya_order->get_date_created() ) ); ?></span>
											</span>
											<span class="islabeya-dsh-orders__total"><?php echo wp_kses_post( wc_price( $islabeya_order->get_total(), array( 'currency' => $islabeya_order->get_currency() ) ) ); ?></span>
											<span class="islabeya-pill islabeya-dsh-pill--<?php echo esc_attr( islabeya_dsh_status_tone( $islabeya_order->get_status() ) ); ?>"><?php echo esc_html( wc_get_order_status_name( $islabeya_order->get_status() ) ); ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							<?php else : ?>
								<p class="islabeya-dsh-card__text"><?php esc_html_e( 'Todavía no tienes pedidos.', 'temaislabeya' ); ?></p>
							<?php endif; ?>
						</section>
					<?php endif; ?>

					<?php if ( $islabeya_can_products ) : ?>
						<?php $islabeya_product_nonce = wp_create_nonce( 'product_listing_filter' ); ?>
						<section class="islabeya-dsh-card" aria-labelledby="islabeya-dsh-products">
							<div class="islabeya-dsh-card__head">
								<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-products"><?php esc_html_e( 'Productos', 'temaislabeya' ); ?></h2>
								<?php if ( current_user_can( 'dokan_add_product' ) ) : // phpcs:ignore WordPress.WP.Capabilities.Unknown ?>
									<a class="islabeya-dsh-link" href="<?php echo esc_url( dokan_get_new_product_url() ); ?>"><?php esc_html_e( 'Añadir producto', 'temaislabeya' ); ?></a>
								<?php endif; ?>
							</div>
							<ul class="islabeya-dsh-status">
								<?php
								$islabeya_product_rows = array(
									array( __( 'Publicados', 'temaislabeya' ), 'publish', (int) $islabeya_posts->publish, 'ok' ),
									array( __( 'Sin publicar', 'temaislabeya' ), 'draft', (int) $islabeya_posts->draft, 'neutral' ),
									array( __( 'Pendientes de revisión', 'temaislabeya' ), 'pending', (int) $islabeya_posts->pending, 'warn' ),
								);
								foreach ( $islabeya_product_rows as $islabeya_row ) :
									?>
									<li>
										<a href="
										<?php
										echo esc_url(
											add_query_arg(
												array(
													'post_status' => $islabeya_row[1],
													'_product_listing_filter_nonce' => $islabeya_product_nonce,
												),
												$islabeya_products_url
											)
										);
										?>
													">
											<span class="islabeya-dsh-dot islabeya-dsh-dot--<?php echo esc_attr( $islabeya_row[3] ); ?>" aria-hidden="true"></span>
											<span class="islabeya-dsh-status__name"><?php echo esc_html( $islabeya_row[0] ); ?></span>
											<span class="islabeya-dsh-status__count"><?php echo esc_html( number_format_i18n( $islabeya_row[2] ) ); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</section>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php
			// Widgets que otros plugins añadan a Dokan (los de Lite ya se han quitado).
			ob_start();
			do_action( 'dokan_dashboard_left_widgets' );
			do_action( 'dokan_dashboard_right_widgets' );
			$islabeya_extra = trim( ob_get_clean() );
			if ( '' !== $islabeya_extra ) :
				?>
				<section class="islabeya-dsh-card islabeya-dsh-extra" aria-labelledby="islabeya-dsh-extra">
					<h2 class="islabeya-dsh-card__title" id="islabeya-dsh-extra"><?php esc_html_e( 'Otros datos', 'temaislabeya' ); ?></h2>
					<?php echo $islabeya_extra; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de otros plugins de Dokan. ?>
				</section>
			<?php endif; ?>
		</article><!-- .dashboard-content-area -->

		<?php do_action( 'dokan_dashboard_content_inside_after' ); ?>
	</div><!-- .dokan-dashboard-content -->

	<?php do_action( 'dokan_dashboard_content_after' ); ?>
</div><!-- .dokan-dashboard-wrap -->

<?php do_action( 'dokan_dashboard_wrap_end' ); ?>
