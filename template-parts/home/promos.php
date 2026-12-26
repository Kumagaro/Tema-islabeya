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
			<a class="islabeya-card islabeya-promos__card islabeya-promos__card--<?php echo esc_attr( (string) islabeya_home( "banner_{$islabeya_i}_bg" ) ); ?>" href="<?php echo esc_url( $islabeya_url ); ?>">
				<span class="islabeya-promos__foto">
					<?php echo islabeya_home_image( "banner_{$islabeya_i}_img" ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress. ?>
				</span>
				<span class="islabeya-promos__body">
					<span class="islabeya-promos__chip"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_kicker" ) ); ?></span>
					<strong class="islabeya-promos__title"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_title" ) ); ?></strong>
					<span class="islabeya-promos__text"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_text" ) ); ?></span>
					<span class="islabeya-btn islabeya-promos__btn"><?php echo esc_html( (string) islabeya_home( "banner_{$islabeya_i}_button" ) ); ?><?php islabeya_icon( 'arrow-right' ); ?></span>
				</span>
			</a>
		<?php endfor; ?>
	</div>
</section>
