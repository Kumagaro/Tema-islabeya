<?php
/**
 * Bloque «tabla»: tabla con título, cabeceras de columna (th con scope) y nota.
 *
 * @param array $args { id, titulo, caption, cabeceras: string[], filas: string[][], nota }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-pe__sec" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
	<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ?? '' ) ); ?></h2>
	<div class="islabeya-pe__table" tabindex="0" role="region" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
		<table>
			<?php if ( ! empty( $args['caption'] ) ) : ?>
				<caption><?php echo esc_html( wp_strip_all_tags( $args['caption'] ) ); ?></caption>
			<?php endif; ?>
			<thead>
				<tr>
					<?php foreach ( (array) $args['cabeceras'] as $islabeya_h ) : ?>
						<th scope="col"><?php echo esc_html( wp_strip_all_tags( $islabeya_h ) ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $args['filas'] as $islabeya_row ) : ?>
					<tr>
						<?php foreach ( (array) $islabeya_row as $islabeya_i => $islabeya_c ) : ?>
							<?php echo 0 === $islabeya_i ? '<th scope="row">' : '<td data-label="' . esc_attr( wp_strip_all_tags( (string) ( $args['cabeceras'][ $islabeya_i ] ?? '' ) ) ) . '">'; ?><?php echo wp_kses_post( islabeya_pe_text( $islabeya_c ) ); ?><?php echo 0 === $islabeya_i ? '</th>' : '</td>'; ?>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php if ( ! empty( $args['nota'] ) ) : ?>
		<p class="islabeya-pe__note"><?php echo wp_kses_post( islabeya_pe_text( $args['nota'] ) ); ?></p>
	<?php endif; ?>
</section>
