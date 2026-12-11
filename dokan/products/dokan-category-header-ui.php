<?php
/**
 * Selector de categoría del producto (WP-H2): el disparador abre la ventana de categorías de Dokan
 * (assets/js/product-category-ui.js) y es un botón con teclado. Sustituye a
 * templates/products/dokan-category-header-ui.php de Dokan; mismos campos (`chosen_product_cat[]`) y clases.
 *
 * @var array  $chosen_cat
 * @var object $default_product_cat
 * @var bool   $is_single
 * @var string $from
 * @var string $hide_cat_title
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

use WeDevs\Dokan\ProductCategory\Helper;

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$from           = ! empty( $from ) ? $from : '-';
$hide_cat_title = ! empty( $hide_cat_title ) && 'yes' === $hide_cat_title;

$initial_category_for_modal = 0;
if ( count( $chosen_cat ) < 1 && ! empty( $default_product_cat->term_id ) ) {
	$initial_category_for_modal = $default_product_cat->term_id;
}
if ( count( $chosen_cat ) < 1 ) {
	$chosen_cat[] = $initial_category_for_modal;
}
?>
<?php if ( ! $hide_cat_title ) : ?>
	<span class="islabeya-label dokan-new-cat-ui-title" id="islabeya-prod-cat-label"><?php esc_html_e( 'Category', 'dokan-lite' ); ?> <span class="islabeya-label__required" aria-hidden="true">*</span></span>
<?php endif; ?>
<span class="dokan-add-new-cat-box cat_box_for_<?php echo esc_attr( $from ); ?>">
	<?php foreach ( $chosen_cat as $key => $term_id ) : ?>
		<div data-activate="no" class="dokan-select-product-category-container dokan_select_cat_for_<?php echo esc_attr( $from ); ?>_<?php echo esc_attr( $key ); ?>">
			<div data-selectfor="<?php echo esc_attr( $from ); ?>" class="dokan-select-product-category dokan-category-open-modal islabeya-prod-catbtn" data-dokansclevel="<?php echo esc_attr( $key ); ?>" id="dokan-category-open-modal" role="button" tabindex="0" aria-haspopup="dialog" aria-labelledby="islabeya-prod-cat-label dokan_product_cat_res" aria-describedby="islabeya-prod-cat-error">
				<span id="dokan_product_cat_res" class="dokan-select-product-category-title dokan-ssct-level-<?php echo esc_attr( $key ); ?>">
					<?php echo empty( $term_id ) ? esc_html__( '- Select a category -', 'dokan-lite' ) : wp_kses_post( Helper::get_ancestors_html( $term_id ) ); ?>
				</span>
				<span class="dokan-select-product-category-icon" aria-hidden="true"><?php islabeya_icon( 'pen' ); ?></span>
			</div>
			<?php if ( ! $is_single ) : ?>
				<div class="dokan-select-product-category-remove-container">
					<span class="dokan-select-product-category-remove" role="button" tabindex="0" aria-label="<?php esc_attr_e( 'Quitar esta categoría', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></span>
				</div>
			<?php endif; ?>
			<span class="dokan-cat-inputs-holder dokan-cih-level-<?php echo esc_attr( $key ); ?>">
				<?php if ( ! empty( $term_id ) ) : ?>
					<input data-field-name="chosen_product_cat" type="hidden" class="dokan_chosen_product_cat dokan_chosen_product_cat_<?php echo esc_attr( $term_id ); ?>" name="chosen_product_cat[]" value="<?php echo esc_attr( $term_id ); ?>"/>
				<?php endif; ?>
			</span>
		</div>
	<?php endforeach; ?>
</span>
<?php if ( dokan()->is_pro_exists() && ! $is_single ) : ?>
	<div class="dokan-form-group dokan-add-more-single-cat-container">
		<div class="dokan-single-cat-add-btn" data-selectfor="<?php echo esc_attr( $from ); ?>" role="button" tabindex="0">
			<span><?php esc_html_e( '+ Add new category', 'dokan-lite' ); ?></span>
		</div>
	</div>
<?php endif; ?>
