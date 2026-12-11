<?php
/**
 * Fila del listado de productos (WP-H2): producto con miniatura y acciones, estado como insignia, existencias,
 * precio, ganancias, visitas y fecha. Sustituye a templates/products/products-listing-row.php de Dokan y conserva
 * sus acciones (do_action) y filtros.
 *
 * @var WP_Post    $post        Producto.
 * @var WC_Product $product     Producto de WooCommerce.
 * @var string     $tr_class    Clase de la fila.
 * @var string     $row_actions HTML de acciones de Dokan (no se usa: se pintan desde dokan_product_get_row_action()).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Plantilla de Dokan: conserva sus acciones y filtros.

$islabeya_id       = (int) $post->ID;
$islabeya_title    = $product->get_title();
$islabeya_can_edit = current_user_can( 'dokan_edit_product' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown -- la registra Dokan.
$islabeya_edit_url = dokan_edit_product_url( $islabeya_id );
list( $islabeya_status_label, $islabeya_status_tone )       = islabeya_prod_status_info( $post->post_status );
list( $islabeya_stock_label, $islabeya_stock_tone )         = islabeya_prod_stock_info( $product );
list( $islabeya_date_label, $islabeya_date, $islabeya_iso ) = islabeya_prod_date( $post );
$islabeya_earning = dokan()->commission->get_earning_by_product( $product );
$islabeya_price   = $product->get_price_html();
$islabeya_types   = array();
if ( 'simple' === $product->get_type() ) {
	if ( $product->is_virtual() ) {
		$islabeya_types[] = __( 'Virtual', 'temaislabeya' );
	} elseif ( $product->is_downloadable() ) {
		$islabeya_types[] = __( 'Descargable', 'temaislabeya' );
	}
} elseif ( 'variable' === $product->get_type() ) {
	$islabeya_types[] = __( 'Variable', 'temaislabeya' );
} elseif ( 'simple' !== $product->get_type() ) {
	$islabeya_types[] = ucfirst( $product->get_type() );
}

// Acciones de Dokan (editar, eliminar, ver y las de otros plugins) con la ruta clásica de edición.
$islabeya_actions = (array) dokan_product_get_row_action( $post, false );
if ( isset( $islabeya_actions['edit'] ) ) {
	$islabeya_actions['edit']['url'] = $islabeya_edit_url;
}
$islabeya_names = array(
	'edit'   => __( 'Editar', 'temaislabeya' ),
	'view'   => __( 'Ver', 'temaislabeya' ),
	'delete' => __( 'Eliminar', 'temaislabeya' ),
);

$islabeya_thumb = $product->get_image_id() ? wp_get_attachment_image( $product->get_image_id(), 'thumbnail', false, array( 'alt' => $islabeya_title ) ) : '';
?>
<tr role="row" class="islabeya-prod-row<?php echo $tr_class ? ' ' . esc_attr( $tr_class ) : ''; ?>">
	<td role="cell" class="islabeya-prod-row__check dokan-product-select check-column">
		<label class="islabeya-sr-only" for="cb-select-<?php echo esc_attr( $islabeya_id ); ?>">
			<?php
			/* translators: %s: nombre del producto. */
			echo esc_html( sprintf( __( 'Seleccionar «%s»', 'temaislabeya' ), $islabeya_title ) );
			?>
		</label>
		<input class="cb-select-items dokan-checkbox" type="checkbox" id="cb-select-<?php echo esc_attr( $islabeya_id ); ?>" data-product-name="<?php echo esc_attr( $islabeya_title ); ?>" name="bulk_products[]" value="<?php echo esc_attr( $islabeya_id ); ?>">
	</td>

	<th scope="row" role="rowheader" class="islabeya-prod-row__main " data-title="<?php esc_attr_e( 'Producto', 'temaislabeya' ); ?>">
		<div class="islabeya-prod-row__thumb">
			<?php if ( $islabeya_thumb ) : ?>
				<?php echo $islabeya_thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image() escapa. ?>
			<?php else : ?>
				<span class="islabeya-prod-row__noimg"><?php islabeya_icon( 'camera' ); ?><span class="islabeya-sr-only"><?php esc_html_e( 'Sin imagen', 'temaislabeya' ); ?></span></span>
			<?php endif; ?>
			<?php do_action( 'dokan_product_list_table_after_column_content_image', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
		</div>
		<div class="islabeya-prod-row__info">
			<?php if ( $islabeya_can_edit ) : ?>
				<a class="islabeya-prod-row__name" href="<?php echo esc_url( $islabeya_edit_url ); ?>"><?php echo esc_html( $islabeya_title ); ?></a>
			<?php else : ?>
				<span class="islabeya-prod-row__name"><?php echo esc_html( $islabeya_title ); ?></span>
			<?php endif; ?>

			<?php if ( $product->get_sku() || $islabeya_types ) : ?>
				<p class="islabeya-prod-row__meta">
					<?php if ( $product->get_sku() ) : ?>
						<span><?php esc_html_e( 'Ref.', 'temaislabeya' ); ?> <?php echo esc_html( $product->get_sku() ); ?></span>
					<?php endif; ?>
					<?php foreach ( $islabeya_types as $islabeya_type ) : ?>
						<span><?php echo esc_html( $islabeya_type ); ?></span>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
			<?php
			do_action( 'dokan_product_list_table_after_column_content_sku', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
			do_action( 'dokan_product_list_table_after_column_content_type', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
			do_action( 'dokan_product_list_table_after_column_content_name', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan.
			?>

			<?php if ( $islabeya_actions ) : ?>
				<ul class="islabeya-prod-row__actions">
					<?php foreach ( $islabeya_actions as $islabeya_key => $islabeya_action ) : ?>
						<?php
						$islabeya_label = isset( $islabeya_names[ $islabeya_key ] ) ? $islabeya_names[ $islabeya_key ] : $islabeya_action['title'];
						$islabeya_new   = 'view' === $islabeya_key; // Ver el producto en la tienda: pestaña nueva, el panel sigue abierto.
						?>
						<li>
							<a class="islabeya-prod-row__action islabeya-prod-row__action--<?php echo esc_attr( $islabeya_key ); ?>" href="<?php echo esc_url( $islabeya_action['url'] ); ?>"<?php echo 'delete' === $islabeya_key ? ' data-islabeya-prod-delete="' . esc_attr( $islabeya_title ) . '"' : ''; ?><?php echo $islabeya_new ? ' target="_blank" rel="noopener"' : ''; ?>>
								<?php echo esc_html( $islabeya_label ); ?>
								<span class="islabeya-sr-only"> <?php echo esc_html( '«' . $islabeya_title . '»' ); ?><?php echo $islabeya_new ? ' ' . esc_html__( '(se abre en una pestaña nueva)', 'temaislabeya' ) : ''; ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php do_action( 'dokan_product_list_table_after_column_content_name_row_actions', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
		</div>
	</th>

	<td role="cell" class="post-status islabeya-prod-row__status" data-title="<?php esc_attr_e( 'Estado', 'temaislabeya' ); ?>">
		<span class="islabeya-pill islabeya-dsh-pill--<?php echo esc_attr( $islabeya_status_tone ); ?>"><?php echo esc_html( $islabeya_status_label ); ?></span>
		<?php do_action( 'dokan_product_list_table_after_column_content_status', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
	</td>

	<?php do_action( 'dokan_product_list_table_after_status_table_data', $post, $product, $tr_class, $row_actions ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>

	<td role="cell" class="islabeya-prod-row__stock" data-title="<?php esc_attr_e( 'Inventario', 'temaislabeya' ); ?>">
		<span class="islabeya-pill islabeya-dsh-pill--<?php echo esc_attr( $islabeya_stock_tone ); ?>"><?php echo esc_html( $islabeya_stock_label ); ?></span>
		<?php if ( $product->managing_stock() ) : ?>
			<span class="islabeya-prod-row__qty">
				<?php
				/* translators: %s: unidades en inventario. */
				echo esc_html( sprintf( _n( '%s unidad', '%s unidades', (int) $product->get_stock_quantity(), 'temaislabeya' ), number_format_i18n( (int) $product->get_stock_quantity() ) ) );
				?>
			</span>
		<?php endif; ?>
		<?php do_action( 'dokan_product_list_table_after_column_content_stock', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
	</td>

	<td role="cell" class="islabeya-prod-row__price" data-title="<?php esc_attr_e( 'Precio', 'temaislabeya' ); ?>">
		<?php echo $islabeya_price ? wp_kses_post( $islabeya_price ) : '<span aria-hidden="true">&ndash;</span><span class="islabeya-sr-only">' . esc_html__( 'Sin precio', 'temaislabeya' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado arriba. ?>
		<?php do_action( 'dokan_product_list_table_after_column_content_price', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
	</td>

	<td role="cell" class="islabeya-prod-row__earning" data-title="<?php esc_attr_e( 'Ganancias', 'temaislabeya' ); ?>">
		<?php echo $islabeya_earning ? wp_kses_post( wc_price( $islabeya_earning ) ) : '<span aria-hidden="true">&ndash;</span><span class="islabeya-sr-only">' . esc_html__( 'Sin ganancias', 'temaislabeya' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapado arriba. ?>
	</td>

	<td role="cell" class="islabeya-prod-row__views" data-title="<?php esc_attr_e( 'Visitas', 'temaislabeya' ); ?>">
		<?php echo esc_html( number_format_i18n( (int) get_post_meta( $islabeya_id, 'pageview', true ) ) ); ?>
		<?php do_action( 'dokan_product_list_table_after_column_content_views', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
	</td>

	<td role="cell" class="post-date islabeya-prod-row__date" data-title="<?php esc_attr_e( 'Fecha', 'temaislabeya' ); ?>">
		<time datetime="<?php echo esc_attr( $islabeya_iso ); ?>"><?php echo esc_html( $islabeya_date ); ?></time>
		<span class="islabeya-prod-row__datelabel"><?php echo esc_html( $islabeya_date_label ); ?></span>
		<?php do_action( 'dokan_product_list_table_after_column_content_date', $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- acción de Dokan. ?>
	</td>
</tr>
