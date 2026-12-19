<?php
/**
 * Bloque «enlaces»: tarjetas hacia otras páginas, categorías o el armador. Los destinos no publicados se descartan antes
 * de llegar aquí (islabeya_pe_public_block).
 *
 * @param array $args { id, titulo, items: array{titulo,texto,pagina|categoria|url|armador}[] }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-pe__sec" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
	<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ?? '' ) ); ?></h2>
	<ul class="islabeya-pe__cards">
		<?php foreach ( $args['items'] as $islabeya_it ) : ?>
			<?php $islabeya_u = islabeya_pe_link_url( $islabeya_it ); ?>
			<li>
				<?php if ( $islabeya_u ) : ?>
					<a href="<?php echo esc_url( $islabeya_u ); ?>"><?php echo esc_html( wp_strip_all_tags( $islabeya_it['titulo'] ) ); ?></a>
				<?php else : ?>
					<strong><?php echo esc_html( wp_strip_all_tags( $islabeya_it['titulo'] ) ); ?></strong>
				<?php endif; ?>
				<?php if ( ! empty( $islabeya_it['texto'] ) ) : ?>
					<span><?php echo esc_html( wp_strip_all_tags( $islabeya_it['texto'] ) ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
