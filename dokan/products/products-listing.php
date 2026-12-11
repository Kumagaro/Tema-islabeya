<?php
/**
 * Listado de productos del vendedor (WP-H2). Sustituye a templates/products/products-listing.php de Dokan: misma
 * consulta, mismos nombres de campo y nonces (`status`, `security`, `bulk_products[]`, `bulk_product_status_change`) y
 * mismas acciones; cambia el marcado (pestañas de estado, filtros con etiquetas, tabla accesible que pasa a
 * tarjetas en pantallas estrechas, estado vacío con «Añadir producto», paginación) y se quitan select2 y las
 * ventanas de SweetAlert (el borrado lo confirma el diálogo del tema, assets/js/dokan-products.js).
 *
 * @var string[] $bulk_statuses Acciones en lote que fija Dokan.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Plantilla de Dokan: conserva sus acciones y filtros.

global $post;

$islabeya_one_step = 'on' === dokan_get_option( 'one_step_product_create', 'dokan_selling', 'on' );
$islabeya_no_popup = $islabeya_one_step || 'on' === dokan_get_option( 'disable_product_popup', 'dokan_selling', 'off' );
$islabeya_new_url  = $islabeya_one_step ? dokan_edit_product_url( 0, true ) : add_query_arg(
	array( '_dokan_add_product_nonce' => wp_create_nonce( 'dokan_add_product_nonce' ) ),
	dokan_get_navigation_url( 'new-product' )
);
$islabeya_can_add  = dokan_is_seller_enabled( dokan_get_current_user_id() ) && current_user_can( 'dokan_add_product' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- la registra Dokan.
$islabeya_any      = dokan()->product->all(
	array(
		'author'         => dokan_get_current_user_id(),
		'posts_per_page' => 1,
		'post_status'    => apply_filters( 'dokan_product_listing_post_statuses', array( 'publish', 'draft', 'pending', 'future' ) ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
	)
);

/** Botón «Añadir producto» (con la ventana emergente de Dokan si el administrador la mantiene). */
$islabeya_add_button = static function () use ( $islabeya_new_url, $islabeya_no_popup, $islabeya_can_add ) {
	if ( dokan_is_seller_enabled( dokan_get_current_user_id() ) ) {
		?>
		<span class="dokan-add-product-link islabeya-prod-add">
			<?php if ( $islabeya_can_add ) : ?>
				<a href="<?php echo esc_url( $islabeya_new_url ); ?>" class="islabeya-btn <?php echo $islabeya_no_popup ? '' : 'dokan-add-new-product'; ?>"><?php esc_html_e( 'Añadir producto', 'temaislabeya' ); ?></a>
			<?php endif; ?>
			<?php do_action( 'dokan_after_add_product_btn' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
		</span>
		<?php
	}
};

do_action( 'dokan_dashboard_wrap_start' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
?>
<div class="dokan-dashboard-wrap">
	<?php do_action( 'dokan_dashboard_content_before' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>

	<div class="dokan-dashboard-content dokan-product-listing islabeya-prod">
		<?php
		do_action( 'dokan_dashboard_content_inside_before' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
		do_action( 'dokan_before_listing_product' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
		?>

		<article class="dokan-product-listing-area">
			<?php if ( $islabeya_any->have_posts() ) : ?>
				<div class="islabeya-prod__top">
					<?php dokan_product_listing_status_filter(); ?>
					<?php $islabeya_add_button(); ?>
				</div>

				<?php dokan_product_dashboard_errors(); ?>

				<?php dokan_product_listing_filter(); ?>

				<?php
				$islabeya_statuses = apply_filters( 'dokan_product_listing_post_statuses', array( 'publish', 'draft', 'pending', 'future' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
				$islabeya_stock    = apply_filters( 'dokan_product_stock_statuses', array( 'instock', 'outofstock' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
				$islabeya_types    = apply_filters( 'dokan_product_types', array( 'simple' => esc_html__( 'Simple', 'dokan-lite' ) ) ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch -- texto de Dokan.
				$islabeya_args     = array(
					'posts_per_page' => 15,
					'paged'          => 1,
					'author'         => dokan_get_current_user_id(),
					'post_status'    => $islabeya_statuses,
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						array(
							'taxonomy' => 'product_type',
							'field'    => 'slug',
							'terms'    => ! dokan()->is_pro_exists() ? array( 'simple' ) : apply_filters( 'dokan_product_listing_exclude_type', array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
							'operator' => ! dokan()->is_pro_exists() ? 'IN' : 'NOT IN',
						),
					),
				);

				// Mismos filtros y mismo nonce que el listado de Dokan.
				if ( isset( $_GET['_product_listing_filter_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_product_listing_filter_nonce'] ) ), 'product_listing_filter' ) ) {
					if ( isset( $_GET['pagenum'] ) ) {
						$islabeya_args['paged'] = absint( $_GET['pagenum'] );
					}
					if ( isset( $_GET['post_status'] ) && in_array( $_GET['post_status'], $islabeya_statuses, true ) ) {
						$islabeya_args['post_status'] = sanitize_text_field( wp_unslash( $_GET['post_status'] ) );
					}
					if ( ! empty( $_GET['date'] ) ) {
						$islabeya_args['m'] = sanitize_text_field( wp_unslash( $_GET['date'] ) );
					}
					if ( isset( $_GET['product_cat'] ) && -1 !== intval( $_GET['product_cat'] ) ) {
						$islabeya_args['tax_query'][] = array(
							'taxonomy'         => 'product_cat',
							'field'            => 'id',
							'terms'            => intval( $_GET['product_cat'] ),
							'include_children' => false,
						);
					}
					if ( isset( $_GET['product_brand'] ) && -1 !== intval( $_GET['product_brand'] ) ) {
						$islabeya_args['tax_query'][] = array(
							'taxonomy'         => 'product_brand',
							'field'            => 'id',
							'terms'            => intval( $_GET['product_brand'] ),
							'include_children' => false,
						);
					}
					if ( ! empty( $_GET['product_type'] ) ) {
						$islabeya_type = sanitize_text_field( wp_unslash( $_GET['product_type'] ) );
						if ( array_key_exists( $islabeya_type, $islabeya_types ) ) {
							$islabeya_args['tax_query'][] = array(
								'taxonomy' => 'product_type',
								'field'    => 'slug',
								'terms'    => $islabeya_type,
							);
						}
					}
					if ( ! empty( $_GET['product_search_name'] ) ) {
						$islabeya_args['s'] = sanitize_text_field( wp_unslash( $_GET['product_search_name'] ) );
					}
					if ( isset( $_GET['post_status'] ) && in_array( $_GET['post_status'], $islabeya_stock, true ) ) {
						$islabeya_args['meta_query'][] = array(
							'key'     => '_stock_status',
							'value'   => sanitize_text_field( wp_unslash( $_GET['post_status'] ) ),
							'compare' => '=',
						);
					}
				}

				$islabeya_original = $post;
				$islabeya_args     = apply_filters( 'dokan_pre_product_listing_args', $islabeya_args, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
				$islabeya_query    = dokan()->product->all( apply_filters( 'dokan_product_listing_arg', $islabeya_args ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de Dokan.
				?>

				<?php if ( $islabeya_query->have_posts() ) : ?>
					<p class="islabeya-prod__count">
						<?php
						/* translators: %s: número de productos. */
						echo esc_html( sprintf( _n( '%s producto', '%s productos', (int) $islabeya_query->found_posts, 'temaislabeya' ), number_format_i18n( (int) $islabeya_query->found_posts ) ) );
						?>
					</p>

					<form id="product-filter" method="post" class="islabeya-prod-list">
						<div id="dokan-bulk-action-selector" class="islabeya-prod-bulk">
							<label class="islabeya-label" for="bulk-product-action-selector"><?php esc_html_e( 'Acciones en lote', 'temaislabeya' ); ?></label>
							<?php
							echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
								array(
									'id'      => 'bulk-product-action-selector',
									'name'    => 'status',
									'options' => $bulk_statuses,
									'value'   => '-1',
								)
							);
							?>
							<span id="dokan-bulk-action-submit">
								<?php wp_nonce_field( 'bulk_product_status_change', 'security' ); ?>
								<button type="submit" name="bulk_product_status_change" id="bulk-product-action" class="islabeya-btn islabeya-btn--secondary" value="1"><?php esc_html_e( 'Aplicar', 'temaislabeya' ); ?></button>
							</span>
							<p class="islabeya-prod-bulk__msg islabeya-field-error" id="islabeya-prod-bulk-msg" role="alert" hidden></p>
						</div>

						<div class="islabeya-prod-tablewrap">
							<table class="islabeya-prod-table product-listing-table" id="dokan-product-list-table" role="table">
								<caption class="islabeya-sr-only"><?php esc_html_e( 'Tus productos', 'temaislabeya' ); ?></caption>
								<thead role="rowgroup">
									<tr role="row">
										<th scope="col" role="columnheader" id="cb" class="manage-column column-cb check-column islabeya-prod-table__check">
											<label class="islabeya-sr-only" for="cb-select-all"><?php esc_html_e( 'Seleccionar todos los productos', 'temaislabeya' ); ?></label>
											<input id="cb-select-all" class="dokan-checkbox" type="checkbox">
										</th>
										<th scope="col" role="columnheader"><?php esc_html_e( 'Producto', 'temaislabeya' ); ?></th>
										<th scope="col" role="columnheader"><?php esc_html_e( 'Estado', 'temaislabeya' ); ?></th>
										<?php do_action( 'dokan_product_list_table_after_status_table_header' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
										<th scope="col" role="columnheader"><?php esc_html_e( 'Inventario', 'temaislabeya' ); ?></th>
										<th scope="col" role="columnheader"><?php esc_html_e( 'Precio', 'temaislabeya' ); ?></th>
										<th scope="col" role="columnheader"><?php esc_html_e( 'Ganancias', 'temaislabeya' ); ?></th>
										<th scope="col" role="columnheader"><?php esc_html_e( 'Visitas', 'temaislabeya' ); ?></th>
										<th scope="col" role="columnheader"><?php esc_html_e( 'Fecha', 'temaislabeya' ); ?></th>
									</tr>
								</thead>
								<tbody role="rowgroup">
									<?php do_action( 'dokan_product_list_before_table_body_start' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
									<?php
									while ( $islabeya_query->have_posts() ) {
										$islabeya_query->the_post();
										$islabeya_product = wc_get_product( $post->ID );
										dokan_get_template_part(
											'products/products-listing-row',
											'',
											array(
												'post'     => $post,
												'product'  => $islabeya_product,
												'tr_class' => 'pending' === $post->post_status ? 'danger' : '',
												'row_actions' => dokan_product_get_row_action( $post ),
											)
										);
										do_action( 'dokan_product_list_table_after_row', $islabeya_product, $post ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
									}
									?>
								</tbody>
							</table>
						</div>
					</form>
				<?php else : ?>
					<div class="islabeya-prod-empty islabeya-prod-empty--filtered">
						<p class="islabeya-prod-empty__title"><?php esc_html_e( 'Ningún producto coincide con la búsqueda', 'temaislabeya' ); ?></p>
						<p><?php esc_html_e( 'Prueba con otras palabras o quita los filtros.', 'temaislabeya' ); ?></p>
						<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( dokan_get_navigation_url( 'products' ) ); ?>"><?php esc_html_e( 'Quitar filtros', 'temaislabeya' ); ?></a>
					</div>
				<?php endif; ?>

				<?php
				$post = $islabeya_original; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- se restaura el global que usa Dokan.
				wp_reset_postdata();

				$islabeya_pagenum = isset( $_GET['pagenum'] ) ? absint( $_GET['pagenum'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo número de página.
				if ( $islabeya_query->max_num_pages > 1 ) {
					$islabeya_links = paginate_links(
						array(
							'current'   => max( 1, $islabeya_pagenum ),
							'total'     => $islabeya_query->max_num_pages,
							'base'      => dokan_get_navigation_url( 'products' ) . '%_%',
							'format'    => '?pagenum=%#%',
							'add_args'  => array( '_product_listing_filter_nonce' => wp_create_nonce( 'product_listing_filter' ) ),
							'type'      => 'array',
							'prev_text' => esc_html__( 'Anterior', 'temaislabeya' ),
							'next_text' => esc_html__( 'Siguiente', 'temaislabeya' ),
						)
					);
					?>
					<nav class="islabeya-prod-pager pagination-wrap" aria-label="<?php esc_attr_e( 'Paginación de productos', 'temaislabeya' ); ?>">
						<ul class="islabeya-prod-pager__list pagination">
							<?php foreach ( (array) $islabeya_links as $islabeya_link ) : ?>
								<li><?php echo wp_kses_post( $islabeya_link ); ?></li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php } ?>
			<?php else : ?>
				<?php dokan_product_dashboard_errors(); ?>
				<div class="islabeya-dsh-card islabeya-prod-empty dokan-dashboard-product-listing-wrapper dokan-dashboard-not-product-found">
					<span class="islabeya-dsh-empty__icon" aria-hidden="true"><?php islabeya_icon( 'box' ); ?></span>
					<h2 class="islabeya-prod-empty__title"><?php esc_html_e( 'Todavía no tienes productos', 'temaislabeya' ); ?></h2>
					<p><?php esc_html_e( 'Añade tu primer producto y empieza a vender.', 'temaislabeya' ); ?></p>
					<?php $islabeya_add_button(); ?>
				</div>
			<?php endif; ?>
		</article>

		<?php
		do_action( 'dokan_dashboard_content_inside_after' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
		do_action( 'dokan_after_listing_product' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
		?>
	</div>

	<?php do_action( 'dokan_dashboard_content_after' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
</div>
<?php do_action( 'dokan_dashboard_wrap_end' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
