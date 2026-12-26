<?php
/**
 * Portada y ficha del saco: banner de venta mayorista de la Harina Bonoli. Solo con la página publicada.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_page = islabeya_pe_published( 'harina-bonoli' );
if ( ! $islabeya_page || 'harina-bonoli' !== get_post_meta( $islabeya_page->ID, ISLABEYA_PE_META, true ) ) {
	return;
}
?>
<section class="islabeya-harina-home" aria-labelledby="islabeya-harina-home-h">
	<div class="islabeya-harina-home__fotos">
		<?php
		// phpcs:disable WordPress.Security.EscapeOutput -- escapado en la función.
		echo islabeya_harina_img( 'harina-camion-big-bags', 'Big bags de harina Bonoli en un remolque', '(min-width: 901px) 360px, 46vw' );
		echo islabeya_harina_img( 'harina-camion-puerto', 'Camión cargado de harina Bonoli en el puerto', '(min-width: 901px) 360px, 46vw' );
		// phpcs:enable
		?>
	</div>
	<div class="islabeya-harina-home__txt">
		<p class="islabeya-harina-home__chip"><?php esc_html_e( 'Lo más vendido', 'temaislabeya' ); ?></p>
		<h2 id="islabeya-harina-home-h"><?php esc_html_e( 'Harina Bonoli por contenedor', 'temaislabeya' ); ?></h2>
		<p><?php echo esc_html( sprintf( '%d USD por tonelada · sacos de 25 kg · desde %d toneladas.', ISLABEYA_HARINA_USD_T, ISLABEYA_HARINA_MIN_T ) ); ?></p>
		<a class="islabeya-btn" href="<?php echo esc_url( get_permalink( $islabeya_page ) . '#config' ); ?>"><?php esc_html_e( 'Calcular mi pedido', 'temaislabeya' ); ?></a>
	</div>
</section>
<?php
