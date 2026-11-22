<?php
/**
 * Portada: "Disfruta de IslaBeya", 2 banners (REF: ib-promos). Va tras el primer carrusel.
 *
 * @see RF-207, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-promos" aria-labelledby="islabeya-h-promos">
	<h2 id="islabeya-h-promos" class="islabeya-home-h2"><?php esc_html_e( 'Disfruta', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'de IslaBeya', 'temaislabeya' ); ?></strong></h2>
	<div class="islabeya-promos__grid">
		<?php
		for ( $islabeya_i = 1; $islabeya_i <= ISLABEYA_HOME_BANNERS; $islabeya_i++ ) :
			$islabeya_cat = (int) islabeya_home( "banner_{$islabeya_i}_cat" );
			$islabeya_url = $islabeya_cat && ! is_wp_error( get_term_link( $islabeya_cat, 'product_cat' ) ) ? get_term_link( $islabeya_cat, 'product_cat' ) : wc_get_page_permalink( 'shop' );
			?>
			<a class="islabeya-card islabeya-promos__card" href="<?php echo esc_url( $islabeya_url ); ?>">
				<span class="islabeya-pban islabeya-pban--<?php echo esc_attr( (string) islabeya_home( "banner_{$islabeya_i}_bg" ) ); ?>" aria-hidden="true">
					<span class="islabeya-pban__copy">
						<span class="islabeya-pban__k"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_kicker" ) ); ?></span>
						<span class="islabeya-pban__h"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_head" ) ); ?></span>
					</span>
					<?php
					foreach ( array(
						'img'  => 'islabeya-pban__img',
						'img2' => 'islabeya-pban__img2',
					) as $islabeya_key => $islabeya_class ) {
						$islabeya_img = (int) islabeya_home( "banner_{$islabeya_i}_{$islabeya_key}" );
						if ( $islabeya_img ) {
							echo wp_get_attachment_image(
								$islabeya_img,
								'medium_large',
								false,
								array(
									'class'   => $islabeya_class,
									'alt'     => '',
									'loading' => 'lazy',
								)
							);
						}
					}
					?>
				</span>
				<span class="islabeya-promos__body">
					<strong class="islabeya-promos__title"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_title" ) ); ?></strong>
					<span class="islabeya-promos__text"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_text" ) ); ?></span>
				</span>
			</a>
		<?php endfor; ?>
	</div>
</section>
