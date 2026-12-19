<?php
/**
 * Portada: «¿A dónde lo enviamos?». Franja compacta con el selector de provincia; lleva al listado con `?entrega=`
 * (filtro «Entrega en»). Formulario GET: funciona sin JS y el HTML no varía por cookie.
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
$islabeya_guide = function_exists( 'islabeya_pe_published' ) ? islabeya_pe_published( 'entrega-por-provincias' ) : null;
?>
<section id="compra-por-provincia" class="islabeya-prov" aria-labelledby="islabeya-h-prov">
	<div class="islabeya-prov__copy">
		<h2 id="islabeya-h-prov" class="islabeya-prov__h"><?php esc_html_e( '¿A dónde lo enviamos?', 'temaislabeya' ); ?></h2>
		<p class="islabeya-prov__p"><?php esc_html_e( 'Elige la provincia de quien recibe y te mostramos solo lo que llega allí.', 'temaislabeya' ); ?></p>
	</div>
	<form class="islabeya-prov__form" method="get" action="<?php echo esc_url( islabeya_url( 'shop' ) ); ?>">
		<label class="islabeya-prov__label" for="islabeya-prov-sel"><?php esc_html_e( 'Provincia de entrega', 'temaislabeya' ); ?></label>
		<?php
		echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro.
			array(
				'id'          => 'islabeya-prov-sel',
				'name'        => 'entrega',
				'options'     => $islabeya_provs,
				'placeholder' => __( 'Elige una provincia', 'temaislabeya' ),
				'attrs'       => array( 'required' => '' ),
			)
		);
		?>
		<button type="submit" class="islabeya-btn islabeya-prov__btn"><?php esc_html_e( 'Ver productos', 'temaislabeya' ); ?><?php islabeya_icon( 'arrow-right' ); ?></button>
	</form>
	<?php if ( $islabeya_guide ) : ?>
		<a class="islabeya-home-link islabeya-prov__more" href="<?php echo esc_url( get_permalink( $islabeya_guide ) ); ?>"><?php esc_html_e( 'Cómo funciona la entrega por provincias', 'temaislabeya' ); ?></a>
	<?php endif; ?>
</section>
