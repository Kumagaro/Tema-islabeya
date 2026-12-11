<?php
/**
 * Marca del producto (WP-H2). Sustituye a templates/products/product-brand.php de Dokan; mismo campo
 * (`product_brand[]`, select2 de Dokan con búsqueda por AJAX).
 *
 * @var array $product_brands Marcas del producto.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch
?>
<div class="islabeya-prod-field">
	<label class="islabeya-label" for="product_brand"><?php esc_html_e( 'Brand', 'dokan-lite' ); ?></label>
	<select multiple="multiple" id="product_brand" name="product_brand[]" class="product_brand_search dokan-form-control" data-placeholder="<?php esc_attr_e( 'Select brand', 'dokan-lite' ); ?>">
		<?php foreach ( (array) $product_brands as $islabeya_brand ) : ?>
			<option value="<?php echo esc_attr( $islabeya_brand->term_id ); ?>" selected="selected"><?php echo esc_html( $islabeya_brand->name ); ?></option>
		<?php endforeach; ?>
	</select>
</div>
