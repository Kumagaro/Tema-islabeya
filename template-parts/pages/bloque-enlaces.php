<?php
/**
 * Bloque «enlaces»: tarjetas hacia otras páginas, categorías o el armador. Los destinos no publicados se descartan antes
 * de llegar aquí (islabeya_pe_public_block).
 *
 * @param array $args { id, titulo, tema?, items: array{titulo,texto,pagina|categoria|url|armador}[] }. Con `tema` (índice de guías)
 *                    cada tarjeta lleva una foto real de producto de ese tema.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_fotos = ! empty( $args['tema'] ) ? islabeya_pe_fotos( $args['tema'], count( $args['items'] ), islabeya_pe_offset( array( 'slug' => $args['id'] ) ) ) : array();
?>
<section class="islabeya-pe__sec" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
	<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ?? '' ) ); ?></h2>
	<ul class="islabeya-pe__cards">
		<?php foreach ( array_values( $args['items'] ) as $islabeya_n => $islabeya_it ) : ?>
			<?php
			$islabeya_u = islabeya_pe_link_url( $islabeya_it );
			$islabeya_f = $islabeya_fotos[ $islabeya_n ] ?? null;
			?>
			<li<?php echo $islabeya_f ? ' class="has-img"' : ''; ?>>
				<?php if ( $islabeya_f ) : ?>
					<div class="islabeya-pe__card-img">
						<?php
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- <img> de wp_get_attachment_image().
						echo islabeya_pe_img( $islabeya_f, '(min-width: 900px) 280px, (min-width: 600px) 45vw, 90vw' );
						?>
					</div>
				<?php endif; ?>
				<div class="islabeya-pe__card-b">
				<?php if ( $islabeya_u ) : ?>
					<a href="<?php echo esc_url( $islabeya_u ); ?>"><?php echo esc_html( wp_strip_all_tags( $islabeya_it['titulo'] ) ); ?></a>
				<?php else : ?>
					<strong><?php echo esc_html( wp_strip_all_tags( $islabeya_it['titulo'] ) ); ?></strong>
				<?php endif; ?>
				<?php if ( ! empty( $islabeya_it['texto'] ) ) : ?>
					<span><?php echo esc_html( wp_strip_all_tags( $islabeya_it['texto'] ) ); ?></span>
				<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
