<?php
/**
 * Portada: pasos del armador de kits, como línea de ruta bajo el banner solar (cuyo botón ya lleva al armador). Sin
 * título propio ni botón: el banner y las piezas son el mismo bloque solar. Se oculta si la página del armador no
 * está publicada.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( ! islabeya_home_armador_url() ) {
	return;
}
$islabeya_steps = array(
	__( 'Marca los equipos que quieres mantener encendidos.', 'temaislabeya' ),
	__( 'Indica cuántas horas dura el apagón.', 'temaislabeya' ),
	__( 'Te proponemos inversor y baterías y lo consultas por WhatsApp.', 'temaislabeya' ),
);
?>
<section class="islabeya-kit" aria-label="<?php esc_attr_e( 'Cómo armar tu kit solar', 'temaislabeya' ); ?>">
	<p class="islabeya-kit__p"><?php esc_html_e( 'Incluye inversor, baterías y accesorios de la marca Sako. No incluye paneles ni instalación.', 'temaislabeya' ); ?></p>
	<ol class="islabeya-how__steps islabeya-kit__steps">
		<?php foreach ( $islabeya_steps as $islabeya_k => $islabeya_step ) : ?>
			<li class="islabeya-how__step"><span class="islabeya-how__n" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $islabeya_k + 1 ) ); ?></span><p class="islabeya-how__p"><?php echo esc_html( $islabeya_step ); ?></p></li>
		<?php endforeach; ?>
	</ol>
</section>
