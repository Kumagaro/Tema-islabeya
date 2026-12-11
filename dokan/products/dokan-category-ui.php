<?php
/**
 * Ventana de categorías del producto (WP-H2): diálogo con etiqueta, buscador con nombre accesible y botón de cierre.
 * Sustituye a templates/products/dokan-category-ui.php de Dokan; mismos identificadores y clases que usa
 * assets/js/product-category-ui.js. El foco, el teclado y Escape los añade assets/js/dokan-products.js.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch
?>
<div id="dokan-product-category-modal" class="dokan-product-category-modal">
	<div class="dokan-product-category-modal-content" role="dialog" aria-modal="true" aria-labelledby="islabeya-prod-catdlg-title" aria-describedby="islabeya-prod-catdlg-desc" tabindex="-1">
		<div class="dokan-product-category-modal-header">
			<div class="dokan-product-category-title">
				<h2 class="dokan-single-title" id="islabeya-prod-catdlg-title"><?php esc_html_e( 'Add new category', 'dokan-lite' ); ?></h2>
				<p class="dokan-single-des" id="islabeya-prod-catdlg-desc"><?php esc_html_e( 'Please choose the right category for this product', 'dokan-lite' ); ?></p>
			</div>
			<div class="dokan-product-category-close">
				<button type="button" class="close islabeya-prod-catdlg-close" id="dokan-category-close-modal" aria-label="<?php esc_attr_e( 'Cerrar', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></button>
			</div>
		</div>
		<div class="dokan-product-category-modal-body">
			<div class="dokan-category-search-container">
				<div class="dokan-cat-search-box">
					<label class="islabeya-sr-only" for="dokan-single-cat-search-input"><?php esc_html_e( 'Search category', 'dokan-lite' ); ?></label>
					<span class="dokan-cat-search-icon" aria-hidden="true"><?php islabeya_icon( 'magnifying-glass' ); ?></span>
					<input maxlength="100" id="dokan-single-cat-search-input" class="dokan-cat-search-input" type="text" placeholder="<?php esc_attr_e( 'Search category', 'dokan-lite' ); ?>" autocomplete="off">
					<span class="dokan-cat-search-text-limit" aria-hidden="true">
						<span id="dokan-cat-search-text-limit"><?php echo esc_html( number_format_i18n( 0 ) ); ?></span>/<?php echo esc_html( number_format_i18n( 100 ) ); ?>
					</span>
				</div>
				<div id="dokan-cat-search-res" class="dokan-cat-search-res dokan-hide">
					<ul id="dokan-cat-search-res-ul" class="dokan-cat-search-res-ul"></ul>
				</div>
			</div>
			<div class="dokan-single-categories-container">
				<span class="dokan-single-categories-left dokan-single-categories-arrow dokan-hide">
					<span class="dokan-single-categories-left-box"><span><?php islabeya_icon( 'chevron-left' ); ?></span></span>
				</span>
				<div class="dokan-single-categories" id="dokan-single-categories"></div>
				<span class="dokan-single-categories-right dokan-single-categories-arrow dokan-hide">
					<span class="dokan-single-categories-right-box"><span><?php islabeya_icon( 'chevron-right' ); ?></span></span>
				</span>
			</div>
		</div>
		<div class="dokan-product-category-modal-footer">
			<div class="dokan-selected-category-label-container">
				<span class="dokan-selected-category-label"><?php esc_html_e( 'Selected: ', 'dokan-lite' ); ?></span>
				<span class="dokan-selected-category-span" id="dokan-selected-category-span" aria-live="polite">
					<span class="dokan-selected-category-product"><?php esc_html_e( 'No category', 'dokan-lite' ); ?></span>
				</span>
			</div>
			<div class="dokan-product-category-button-container">
				<button class="dokan-single-cat-select-btn islabeya-btn" id="dokan-single-cat-select-btn" type="button"><?php esc_html_e( 'Done', 'dokan-lite' ); ?></button>
			</div>
		</div>
	</div>
</div>
