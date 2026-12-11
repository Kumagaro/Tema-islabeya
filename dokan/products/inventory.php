<?php
/**
 * Inventario del producto (WP-H2): tarjeta con referencia (SKU), estado del stock, gestión de unidades y venta
 * individual. Sustituye a templates/products/inventory.php de Dokan; mismos nombres de campo (`_sku`, `_stock_status`,
 * `_manage_stock`, `_stock`, `_original_stock`, `_low_stock_amount`, `_backorders`, `_sold_individually`) y mismas
 * clases que usa el JS de Dokan para mostrar y ocultar (`show_if_stock`, `hide_if_*`).
 *
 * @var int     $post_id
 * @var WP_Post $post
 * @var mixed   $_stock
 * @var mixed   $_low_stock_amount
 * @var string  $class
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.WP.I18n.TextDomainMismatch
/** Select de Dokan con el componente del tema. */
$islabeya_select = static function ( $meta_key, $options ) use ( $post_id ) {
	ob_start();
	dokan_post_input_box(
		$post_id,
		$meta_key,
		array(
			'class'   => 'islabeya-field',
			'options' => $options,
		),
		'select'
	);
	return islabeya_prod_enhance_select( ob_get_clean() );
};
?>
<section class="islabeya-prod-card dokan-product-inventory dokan-edit-row <?php echo esc_attr( $class ); ?>" aria-labelledby="islabeya-prod-inv-title">
	<h2 class="islabeya-prod-card__title" id="islabeya-prod-inv-title"><?php esc_html_e( 'Inventory', 'dokan-lite' ); ?></h2>
	<p class="islabeya-prod-card__help"><?php esc_html_e( 'Manage inventory for this product.', 'dokan-lite' ); ?></p>

	<div class="islabeya-prod-grid2">
		<div class="islabeya-prod-field">
			<label class="islabeya-label" for="_sku"><?php esc_html_e( 'SKU', 'dokan-lite' ); ?> <span class="islabeya-prod-optional"><?php esc_html_e( '(referencia única)', 'temaislabeya' ); ?></span></label>
			<?php dokan_post_input_box( $post_id, '_sku', array( 'class' => 'islabeya-field' ) ); ?>
		</div>

		<div class="islabeya-prod-field hide_if_variable hide_if_external hide_if_stock_global">
			<label class="islabeya-label" for="_stock_status"><?php esc_html_e( 'Stock Status', 'dokan-lite' ); ?></label>
			<?php
			$islabeya_stock_options = array(
				'instock'     => __( 'In Stock', 'dokan-lite' ),
				'outofstock'  => __( 'Out of Stock', 'dokan-lite' ),
				'onbackorder' => __( 'On Backorder', 'dokan-lite' ),
			);
			echo $islabeya_select( '_stock_status', $islabeya_stock_options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por Dokan y el componente.
			?>
		</div>
	</div>

	<?php if ( 'yes' === get_option( 'woocommerce_manage_stock' ) ) : ?>
		<div class="islabeya-prod-field hide_if_grouped hide_if_external">
			<?php
			dokan_post_input_box(
				$post_id,
				'_manage_stock',
				array(
					'label' => __( 'Enable product stock management', 'dokan-lite' ),
					'class' => 'islabeya-prod-check',
				),
				'checkbox'
			);
			?>
		</div>

		<div class="show_if_stock dokan-stock-management-wrapper islabeya-prod-grid3">
			<div class="islabeya-prod-field">
				<label class="islabeya-label" for="_stock"><?php esc_html_e( 'Stock quantity', 'dokan-lite' ); ?></label>
				<input type="number" class="islabeya-field" id="_stock" name="_stock" placeholder="1" value="<?php echo esc_attr( wc_stock_amount( $_stock ) ); ?>" min="0" step="1" aria-describedby="_stock-error">
				<input type="hidden" name="_original_stock" value="<?php echo esc_attr( wc_stock_amount( $_stock ) ); ?>">
				<p class="islabeya-field-error" id="_stock-error" hidden></p>
			</div>

			<div class="islabeya-prod-field">
				<label class="islabeya-label" for="_low_stock_amount"><?php esc_html_e( 'Low stock threshold', 'dokan-lite' ); ?></label>
				<input type="number" class="islabeya-field" id="_low_stock_amount" name="_low_stock_amount" placeholder="1" value="<?php echo esc_attr( wc_stock_amount( $_low_stock_amount ) ); ?>" min="0" step="1">
			</div>

			<div class="islabeya-prod-field">
				<label class="islabeya-label" for="_backorders"><?php esc_html_e( 'Allow Backorders', 'dokan-lite' ); ?></label>
				<?php
				$islabeya_backorder_options = array(
					'no'     => __( 'Do not allow', 'dokan-lite' ),
					'notify' => __( 'Allow but notify customer', 'dokan-lite' ),
					'yes'    => __( 'Allow', 'dokan-lite' ),
				);
				echo $islabeya_select( '_backorders', $islabeya_backorder_options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por Dokan y el componente.
				?>
			</div>
		</div>
	<?php endif; ?>

	<div class="islabeya-prod-field hide_if_grouped hide_if_external">
		<?php
		dokan_post_input_box(
			$post_id,
			'_sold_individually',
			array(
				'label' => __( 'Allow only one quantity of this product to be bought in a single order', 'dokan-lite' ),
				'class' => 'islabeya-prod-check',
			),
			'checkbox'
		);
		?>
	</div>

	<?php if ( $post_id ) : ?>
		<?php do_action( 'dokan_product_edit_after_inventory' ); ?>
	<?php endif; ?>

	<?php do_action( 'dokan_product_edit_after_downloadable', $post, $post_id ); ?>
	<?php do_action( 'dokan_product_edit_after_sidebar', $post, $post_id ); ?>
	<?php do_action( 'dokan_single_product_edit_after_sidebar', $post, $post_id ); ?>
</section>
