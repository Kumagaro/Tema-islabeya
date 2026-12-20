<?php
/**
 * Portada: «Guías y consejos». Solo las guías publicadas; sin ninguna, no se pinta.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_guides = islabeya_home_guides();
if ( ! $islabeya_guides ) {
	return;
}
?>
<section class="islabeya-guides" aria-labelledby="islabeya-h-guides">
	<h2 id="islabeya-h-guides" class="islabeya-home-h2"><?php esc_html_e( 'Guías', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'y consejos', 'temaislabeya' ); ?></strong></h2>
	<?php $islabeya_row = count( $islabeya_guides ) < 2; // Una sola guía: fila-enlace; tarjetas desde 2. ?>
	<ul class="islabeya-guides__grid">
		<?php foreach ( $islabeya_guides as $islabeya_guide ) : ?>
			<li class="<?php echo $islabeya_row ? 'islabeya-guides__row' : 'islabeya-card islabeya-guides__card'; ?>">
				<h3 class="islabeya-guides__t"><a href="<?php echo esc_url( $islabeya_guide['url'] ); ?>"><?php echo esc_html( $islabeya_guide['titulo'] ); ?></a></h3>
				<p class="islabeya-guides__p"><?php echo esc_html( $islabeya_guide['resumen'] ); ?></p>
				<span class="islabeya-guides__more" aria-hidden="true"><?php esc_html_e( 'Leer la guía', 'temaislabeya' ); ?><?php islabeya_icon( 'arrow-right' ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
