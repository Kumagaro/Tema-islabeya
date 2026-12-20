<?php
/**
 * Bloque «selector-provincia»: elige una provincia (formulario GET, funciona sin JS) y explica cómo se entrega cada
 * tipo de producto allí. Usa las provincias, las cabeceras y el filtro «Entrega en» del tema, sin reglas propias; debajo,
 * la tabla de todas las provincias con su cabecera.
 *
 * @param array $args { id, titulo, texto }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'islabeya_disp_provincias' ) ) {
	return;
}
$islabeya_provs = islabeya_disp_provincias();
if ( ! $islabeya_provs ) {
	return;
}
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- parámetro de lectura pública, validado contra las provincias.
$islabeya_sel = isset( $_GET['provincia'] ) ? islabeya_disp_provincia_slug_valida( sanitize_text_field( wp_unslash( $_GET['provincia'] ) ) ) : null;
$islabeya_url = static function ( $slug ) {
	return add_query_arg( 'entrega', $slug, islabeya_url( 'shop' ) );
};
$islabeya_cab = static function ( $term_id ) {
	$id   = function_exists( 'islabeya_provincia_cabecera' ) ? islabeya_provincia_cabecera( $term_id ) : 0;
	$term = $id ? get_term( $id, 'provincia' ) : null;
	return $term instanceof WP_Term ? $term->name : '';
};
// Filas de la tabla: la cabecera solo se indica cuando difiere del nombre de la provincia.
$islabeya_filas = array();
$islabeya_dif   = false;
foreach ( $islabeya_provs as $islabeya_slug => $islabeya_name ) {
	$islabeya_t  = get_term_by( 'slug', $islabeya_slug, 'provincia' );
	$islabeya_cn = $islabeya_t ? $islabeya_cab( $islabeya_t->term_id ) : '';
	$islabeya_cn = $islabeya_cn === $islabeya_name ? '' : $islabeya_cn;
	$islabeya_dif = $islabeya_dif || '' !== $islabeya_cn;
	$islabeya_filas[ $islabeya_slug ] = array( $islabeya_name, $islabeya_cn );
}
?>
<section class="islabeya-pe__sec" id="<?php echo esc_attr( $args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $args['id'] ); ?>-h">
	<h2 id="<?php echo esc_attr( $args['id'] ); ?>-h"><?php echo esc_html( wp_strip_all_tags( $args['titulo'] ?? '' ) ); ?></h2>
	<?php if ( ! empty( $args['texto'] ) ) : ?>
		<p><?php echo wp_kses_post( islabeya_pe_text( $args['texto'] ) ); ?></p>
	<?php endif; ?>
	<form class="islabeya-pe__picker" method="get" action="<?php echo esc_url( get_permalink() . '#' . $args['id'] ); ?>">
		<label for="islabeya-pe-provincia"><?php esc_html_e( 'Tu provincia', 'temaislabeya' ); ?></label>
		<select id="islabeya-pe-provincia" name="provincia">
			<option value=""><?php esc_html_e( 'Elige una provincia', 'temaislabeya' ); ?></option>
			<?php foreach ( $islabeya_provs as $islabeya_slug => $islabeya_name ) : ?>
				<option value="<?php echo esc_attr( $islabeya_slug ); ?>"<?php selected( $islabeya_sel && $islabeya_sel->slug === $islabeya_slug ); ?>><?php echo esc_html( $islabeya_name ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="islabeya-btn"><?php esc_html_e( 'Ver cómo se entrega', 'temaislabeya' ); ?></button>
	</form>

	<?php if ( $islabeya_sel ) : ?>
		<?php $islabeya_c = $islabeya_cab( $islabeya_sel->term_id ); ?>
		<div class="islabeya-pe__result" role="region" aria-live="polite" aria-label="<?php echo esc_attr( $islabeya_sel->name ); ?>">
			<h3><?php echo esc_html( sprintf( /* translators: %s: provincia. */ __( 'Entrega en %s', 'temaislabeya' ), $islabeya_sel->name ) ); ?></h3>
			<ul class="islabeya-pe__forms">
				<li class="islabeya-pe__form islabeya-pe__form--domicilio">
					<?php islabeya_icon( 'truck-fast' ); ?>
					<h4><?php esc_html_e( 'Te lo llevamos a casa', 'temaislabeya' ); ?></h4>
					<p><?php echo esc_html( sprintf( /* translators: %s: provincia. */ __( 'Depende de las zonas que cubra cada tienda en %s. En la tienda filtras por esta provincia y ves solo lo que llega.', 'temaislabeya' ), $islabeya_sel->name ) ); ?></p>
					<a href="<?php echo esc_url( $islabeya_url( $islabeya_sel->slug ) ); ?>"><?php esc_html_e( 'Ver productos con entrega aquí', 'temaislabeya' ); ?></a>
				</li>
				<li class="islabeya-pe__form islabeya-pe__form--recogida">
					<?php islabeya_icon( 'box' ); ?>
					<h4><?php esc_html_e( 'Lo recoges tú', 'temaislabeya' ); ?></h4>
					<p><?php echo esc_html( sprintf( /* translators: %s: provincia. */ __( 'Solo si la tienda está en %s: los productos de recogida se compran para la provincia de la tienda.', 'temaislabeya' ), $islabeya_sel->name ) ); ?></p>
				</li>
				<li class="islabeya-pe__form islabeya-pe__form--cabecera">
					<?php islabeya_icon( 'location-dot' ); ?>
					<h4><?php esc_html_e( 'Motos: entrega en la cabecera', 'temaislabeya' ); ?></h4>
					<p>
						<?php
						echo esc_html(
							$islabeya_c
								/* translators: 1: cabecera, 2: provincia. */
								? sprintf( __( 'Las motos se entregan en la cabecera de %2$s (%1$s) y en el pago solo te pedimos la provincia.', 'temaislabeya' ), $islabeya_c, $islabeya_sel->name )
								/* translators: %s: provincia. */
								: sprintf( __( 'Las motos se entregan en la cabecera de %s y en el pago solo te pedimos la provincia.', 'temaislabeya' ), $islabeya_sel->name )
						);
						?>
					</p>
				</li>
			</ul>
		</div>
	<?php endif; ?>

	<div class="islabeya-pe__table" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Provincias y su cabecera', 'temaislabeya' ); ?>">
		<table>
			<caption><?php esc_html_e( 'Todas las provincias: el nombre lleva a los productos con entrega allí; la cabecera de las motos solo se indica cuando no es la misma provincia', 'temaislabeya' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Provincia', 'temaislabeya' ); ?></th>
					<?php if ( $islabeya_dif ) : ?>
						<th scope="col"><?php esc_html_e( 'Cabecera (motos)', 'temaislabeya' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $islabeya_filas as $islabeya_slug => $islabeya_f ) : ?>
					<tr>
						<th scope="row"><a href="<?php echo esc_url( $islabeya_url( $islabeya_slug ) ); ?>"><?php echo esc_html( $islabeya_f[0] ); ?></a></th>
						<?php if ( $islabeya_dif ) : ?>
							<td><?php echo esc_html( $islabeya_f[1] ); ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
