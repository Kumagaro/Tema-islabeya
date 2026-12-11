<?php
/**
 * Archivos descargables del producto (WP-H2): tarjeta con la tabla de archivos, límite y caducidad. Sustituye a
 * templates/products/downloadable.php de Dokan; mismos campos (`_wc_file_names[]`, `_wc_file_urls[]`,
 * `_download_limit`, `_download_expiry`) y mismas clases que usa su JS (`insert-file-row`, `upload_file_button`).
 *
 * @var int     $post_id
 * @var WP_Post $post
 * @var string  $class
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.WP.I18n.TextDomainMismatch
$islabeya_file = array(
	'file' => '',
	'name' => '',
);
ob_start();
require DOKAN_INC_DIR . '/woo-views/html-product-download.php';
$islabeya_row_html  = ob_get_clean();
$islabeya_downloads = get_post_meta( $post_id, '_downloadable_files', true );
?>
<section class="islabeya-prod-card dokan-download-options dokan-edit-row <?php echo esc_attr( $class ); ?>" aria-labelledby="islabeya-prod-dl-title">
	<h2 class="islabeya-prod-card__title" id="islabeya-prod-dl-title"><?php esc_html_e( 'Archivos descargables', 'temaislabeya' ); ?></h2>
	<p class="islabeya-prod-card__help"><?php esc_html_e( 'Los clientes reciben acceso a estos archivos al comprar.', 'temaislabeya' ); ?></p>

	<?php do_action( 'dokan_product_edit_before_sidebar' ); ?>

	<div class="dokan-side-body dokan-download-wrapper">
		<div class="islabeya-prod-tablewrap">
			<table class="islabeya-prod-files">
				<caption class="islabeya-sr-only"><?php esc_html_e( 'Archivos descargables', 'temaislabeya' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Name', 'dokan-lite' ); ?></th>
						<th scope="col"><?php esc_html_e( 'File URL', 'dokan-lite' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Action', 'dokan-lite' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					if ( $islabeya_downloads ) {
						foreach ( $islabeya_downloads as $islabeya_key => $islabeya_file ) {
							include DOKAN_INC_DIR . '/woo-views/html-product-download.php';
						}
					}
					?>
				</tbody>
			</table>
		</div>
		<p>
			<a href="#" class="insert-file-row islabeya-btn islabeya-btn--secondary" role="button" data-row="<?php echo esc_attr( $islabeya_row_html ); ?>"><?php esc_html_e( 'Add File', 'dokan-lite' ); ?></a>
		</p>

		<div class="islabeya-prod-grid2">
			<div class="islabeya-prod-field">
				<label class="islabeya-label" for="_download_limit"><?php esc_html_e( 'Download Limit', 'dokan-lite' ); ?></label>
				<?php
				dokan_post_input_box(
					$post_id,
					'_download_limit',
					array(
						'class'       => 'islabeya-field',
						'placeholder' => __( 'Unlimited', 'dokan-lite' ),
					)
				);
				?>
			</div>
			<div class="islabeya-prod-field">
				<label class="islabeya-label" for="_download_expiry"><?php esc_html_e( 'Download Expiry', 'dokan-lite' ); ?></label>
				<?php
				dokan_post_input_box(
					$post_id,
					'_download_expiry',
					array(
						'class'       => 'islabeya-field',
						'placeholder' => __( 'Never', 'dokan-lite' ),
					)
				);
				?>
			</div>
		</div>
	</div>
</section>
