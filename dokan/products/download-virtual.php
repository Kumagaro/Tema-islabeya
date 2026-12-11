<?php
/**
 * Casillas «Descargable» y «Virtual» (WP-H2). Sustituye a templates/products/download-virtual.php de Dokan; mismos
 * campos (`_downloadable`, `_virtual`) y clases de su JS.
 *
 * @var bool   $is_downloadable
 * @var bool   $is_virtual
 * @var string $class
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<fieldset class="islabeya-prod-field dokan-product-type-container <?php echo esc_attr( $class ); ?>">
	<legend class="islabeya-label"><?php esc_html_e( 'Tipo de producto', 'temaislabeya' ); ?></legend>
	<div class="islabeya-prod-checks">
		<div class="downloadable-checkbox">
			<label class="islabeya-prod-check" for="_downloadable">
				<input type="checkbox" <?php checked( $is_downloadable, true ); ?> class="_is_downloadable" name="_downloadable" id="_downloadable" aria-describedby="_downloadable-help">
				<?php esc_html_e( 'Descargable', 'temaislabeya' ); ?>
			</label>
			<p class="islabeya-prod-help" id="_downloadable-help"><?php esc_html_e( 'Da acceso a un archivo al comprar.', 'temaislabeya' ); ?></p>
		</div>
		<div class="virtual-checkbox">
			<label class="islabeya-prod-check" for="_virtual">
				<input type="checkbox" <?php checked( $is_virtual, true ); ?> class="_is_virtual" name="_virtual" id="_virtual" aria-describedby="_virtual-help">
				<?php esc_html_e( 'Virtual', 'temaislabeya' ); ?>
			</label>
			<p class="islabeya-prod-help" id="_virtual-help"><?php esc_html_e( 'Intangible: no se envía.', 'temaislabeya' ); ?></p>
		</div>
	</div>
</fieldset>
