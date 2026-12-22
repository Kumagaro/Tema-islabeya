<?php
/**
 * Tarjeta «Información del vendedor» de la ficha (columna derecha, pegajosa desde 1024 px). Solo datos reales de la
 * tienda; la fila que no tiene dato no se pinta. Sin teléfono ni correo.
 *
 * Args: 'store' (islabeya_product_store()), 'delivery' (islabeya_delivery_info()), 'product'.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_store = $args['store'];
$islabeya_d     = islabeya_store_card_data( $islabeya_store, $args['delivery'] );
$islabeya_sub   = implode( ' · ', array_filter( array( $islabeya_d['type'], $islabeya_d['place'] ) ) );
?>
<aside class="islabeya-pcard-box islabeya-pvendor" aria-labelledby="islabeya-h-vend">
	<h2 id="islabeya-h-vend" class="islabeya-pvendor__title"><?php esc_html_e( 'Información del vendedor', 'temaislabeya' ); ?></h2>
	<div class="islabeya-pvendor__head">
		<span class="islabeya-pvendor__avatar" aria-hidden="true">
			<?php if ( $islabeya_store['logo'] ) : ?>
				<img src="<?php echo esc_url( $islabeya_store['logo'] ); ?>" alt="" width="38" height="38" loading="lazy" decoding="async">
			<?php else : ?>
				<span><?php echo esc_html( mb_strtoupper( mb_substr( $islabeya_store['name'], 0, 1 ) ) ); ?></span>
			<?php endif; ?>
		</span>
		<span class="islabeya-pvendor__info">
			<span class="islabeya-pvendor__name"><?php echo esc_html( $islabeya_store['name'] ); ?></span>
			<?php if ( $islabeya_sub ) : ?>
				<span class="islabeya-pvendor__city"><?php echo esc_html( $islabeya_sub ); ?></span>
			<?php endif; ?>
			<?php if ( $islabeya_d['rating'] ) : // DV-12: valoración media de la tienda. ?>
				<span class="islabeya-pvendor__rating">
					<?php echo wc_get_rating_html( $islabeya_d['rating'], $islabeya_d['reviews'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce. ?>
					<?php if ( $islabeya_d['reviews'] ) : ?>
						<span>
							<?php
							/* translators: %s: número de reseñas. */
							echo esc_html( sprintf( _n( '%s reseña', '%s reseñas', $islabeya_d['reviews'], 'temaislabeya' ), number_format_i18n( $islabeya_d['reviews'] ) ) );
							?>
						</span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</span>
	</div>
	<?php if ( $islabeya_d['bio'] ) : ?>
		<p class="islabeya-pvendor__bio"><?php echo esc_html( $islabeya_d['bio'] ); ?></p>
	<?php endif; ?>
	<?php if ( $islabeya_d['pickup'] || $islabeya_d['cabecera'] || $islabeya_d['home'] ) : ?>
		<ul class="islabeya-pvendor__ways" aria-label="<?php esc_attr_e( 'Formas de entrega', 'temaislabeya' ); ?>">
			<?php if ( $islabeya_d['pickup'] ) : ?>
				<li><?php islabeya_icon( 'box' ); ?><span><?php esc_html_e( 'Recogida en la tienda', 'temaislabeya' ); ?></span></li>
			<?php endif; ?>
			<?php if ( $islabeya_d['home'] ) : ?>
				<li><?php islabeya_icon( 'truck-fast' ); ?><span><?php echo esc_html( $islabeya_d['home'] ); ?></span></li>
			<?php endif; ?>
			<?php if ( $islabeya_d['cabecera'] ) : ?>
				<li><?php islabeya_icon( 'location-dot' ); ?><span><?php esc_html_e( 'Recoges en la cabecera de tu provincia', 'temaislabeya' ); ?></span></li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>
	<?php if ( $islabeya_d['products'] || $islabeya_d['since'] ) : ?>
		<dl class="islabeya-pvendor__facts">
			<?php if ( $islabeya_d['products'] ) : ?>
				<div><dt><?php esc_html_e( 'Productos', 'temaislabeya' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $islabeya_d['products'] ) ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $islabeya_d['since'] ) : ?>
				<div><dt><?php esc_html_e( 'Miembro desde', 'temaislabeya' ); ?></dt><dd><?php echo esc_html( $islabeya_d['since'] ); ?></dd></div>
			<?php endif; ?>
		</dl>
	<?php endif; ?>
	<a class="islabeya-btn islabeya-btn--secondary islabeya-pvendor__more" href="<?php echo esc_url( $islabeya_store['url'] ); ?>"><?php esc_html_e( 'Ver tienda', 'temaislabeya' ); ?><span class="islabeya-sr-only">: <?php echo esc_html( $islabeya_store['name'] ); ?></span></a>
</aside>
