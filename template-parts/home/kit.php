<?php
/**
 * Portada: «Arma tu kit solar». Llamada al armador (3 pasos y qué incluye). Se oculta si la página del armador no está
 * publicada.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_url = islabeya_home_armador_url();
if ( ! $islabeya_url ) {
	return;
}
$islabeya_steps = array(
	__( 'Marca los equipos que quieres mantener encendidos.', 'temaislabeya' ),
	__( 'Indica cuántas horas dura el apagón.', 'temaislabeya' ),
	__( 'Te proponemos inversor y baterías y lo consultas por WhatsApp.', 'temaislabeya' ),
);
?>
<section class="islabeya-kit" aria-labelledby="islabeya-h-kit">
	<div class="islabeya-kit__copy">
		<span class="islabeya-kit__tag"><?php islabeya_icon( 'solar-panel' ); ?><?php esc_html_e( 'Nuevo', 'temaislabeya' ); ?></span>
		<h2 id="islabeya-h-kit" class="islabeya-kit__h"><?php esc_html_e( 'Arma tu kit solar', 'temaislabeya' ); ?></h2>
		<p class="islabeya-kit__p"><?php esc_html_e( 'Incluye inversor, baterías y accesorios de la marca Sako. No incluye paneles ni instalación.', 'temaislabeya' ); ?></p>
		<a class="islabeya-btn" href="<?php echo esc_url( $islabeya_url ); ?>"><?php esc_html_e( 'Arma tu kit solar', 'temaislabeya' ); ?><?php islabeya_icon( 'arrow-right' ); ?></a>
	</div>
	<ol class="islabeya-kit__steps">
		<?php foreach ( $islabeya_steps as $islabeya_k => $islabeya_step ) : ?>
			<li><span class="islabeya-how__n" aria-hidden="true"><?php echo esc_html( $islabeya_k + 1 ); ?></span><span><?php echo esc_html( $islabeya_step ); ?></span></li>
		<?php endforeach; ?>
	</ol>
</section>
