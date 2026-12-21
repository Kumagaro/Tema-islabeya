<?php
/**
 * Galería de la ficha (REF: "Fotos del producto"): columna de miniaturas de 64 px, imagen principal con el
 * distintivo de descuento y ampliación a pantalla completa sin librerías (DV-14, diálogo de core.js).
 * Sin JS, las miniaturas y la imagen principal son enlaces a la foto grande.
 *
 * @see RF-214.CA3, RF-214.CA4, DT-11, T039
 *
 * @package WooCommerce\Templates
 * @version 9.7.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

$islabeya_ids = array_values( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
$islabeya_off = islabeya_product_discount_pct( $product );
$islabeya_alt = $product->get_name();
?>
<div class="islabeya-gallery" data-islabeya-gallery>
	<?php if ( count( $islabeya_ids ) > 1 ) : ?>
		<div class="islabeya-gallery__thumbs" role="group" aria-label="<?php esc_attr_e( 'Fotos del producto', 'temaislabeya' ); ?>">
			<?php foreach ( $islabeya_ids as $islabeya_n => $islabeya_id ) : ?>
				<a class="islabeya-gallery__thumb" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $islabeya_id, 'full' ) ); ?>" role="button" aria-pressed="<?php echo 0 === $islabeya_n ? 'true' : 'false'; ?>"
					data-full="<?php echo esc_url( (string) wp_get_attachment_image_url( $islabeya_id, 'full' ) ); ?>"
					data-src="<?php echo esc_url( (string) wp_get_attachment_image_url( $islabeya_id, 'woocommerce_single' ) ); ?>"
					data-srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $islabeya_id, 'woocommerce_single' ) ); ?>"
					<?php /* translators: %d: número de foto. */ ?>
					aria-label="<?php echo esc_attr( sprintf( __( 'Ver foto %d', 'temaislabeya' ), $islabeya_n + 1 ) ); ?>">
					<?php echo wp_get_attachment_image( $islabeya_id, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<div class="islabeya-gallery__main">
		<?php if ( $islabeya_ids ) : ?>
			<a class="islabeya-gallery__zoom" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $islabeya_ids[0], 'full' ) ); ?>" data-islabeya-zoom
				<?php /* translators: %s: nombre del producto. */ ?>
				aria-label="<?php echo esc_attr( sprintf( __( 'Ampliar la foto de %s', 'temaislabeya' ), $islabeya_alt ) ); ?>">
				<?php
				echo wp_get_attachment_image(
					$islabeya_ids[0],
					'woocommerce_single',
					false,
					array(
						'class'         => 'islabeya-gallery__img',
						'alt'           => $islabeya_alt,
						'fetchpriority' => 'high',
						'loading'       => 'eager',
					)
				);
				?>
			</a>
		<?php endif; ?>
		<?php if ( $islabeya_off ) : ?>
			<span class="islabeya-gallery__off">-<?php echo esc_html( $islabeya_off ); ?>%</span>
		<?php endif; ?>
	</div>
</div>
<?php if ( $islabeya_ids ) : ?>
	<div class="islabeya-dialog islabeya-zoom" id="islabeya-zoom" hidden>
		<div class="islabeya-dialog__backdrop islabeya-zoom__backdrop" data-islabeya-dialog-close></div>
		<div class="islabeya-zoom__box" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr( $islabeya_alt ); ?>" tabindex="-1" data-islabeya-dialog-box>
			<button type="button" class="islabeya-zoom__close" data-islabeya-dialog-close aria-label="<?php esc_attr_e( 'Cerrar', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></button>
			<img class="islabeya-zoom__img" src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="<?php echo esc_attr( $islabeya_alt ); ?>">
			<?php if ( count( $islabeya_ids ) > 1 ) : ?>
				<button type="button" class="islabeya-zoom__nav islabeya-zoom__nav--prev" data-islabeya-zoom-step="-1" aria-label="<?php esc_attr_e( 'Foto anterior', 'temaislabeya' ); ?>"><?php islabeya_icon( 'chevron-left' ); ?></button>
				<button type="button" class="islabeya-zoom__nav islabeya-zoom__nav--next" data-islabeya-zoom-step="1" aria-label="<?php esc_attr_e( 'Foto siguiente', 'temaislabeya' ); ?>"><?php islabeya_icon( 'chevron-right' ); ?></button>
				<p class="islabeya-zoom__count" aria-live="polite"></p>
			<?php endif; ?>
		</div>
	</div>
<?php endif; ?>
