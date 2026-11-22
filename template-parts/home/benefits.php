<?php
/**
 * Portada: beneficios (REF: <!-- BENEFICIOS -->). 5 huecos del Personalizador; ocultos en móvil.
 *
 * @see RF-205, DV-06, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-benefits" aria-label="<?php esc_attr_e( 'Beneficios', 'temaislabeya' ); ?>">
	<?php
	for ( $islabeya_i = 1; $islabeya_i <= ISLABEYA_HOME_BENEFITS; $islabeya_i++ ) :
		$islabeya_title = (string) islabeya_home( "benefit_{$islabeya_i}_title" );
		if ( '' === $islabeya_title ) {
			continue;
		}
		?>
		<div class="islabeya-benefits__item">
			<span class="islabeya-benefits__icon"><?php islabeya_icon( (string) islabeya_home( "benefit_{$islabeya_i}_icon" ) ); ?></span>
			<span class="islabeya-benefits__text">
				<strong><?php echo esc_html( $islabeya_title ); ?></strong>
				<span><?php echo esc_html( (string) islabeya_home( "benefit_{$islabeya_i}_text" ) ); ?></span>
			</span>
		</div>
	<?php endfor; ?>
</section>
