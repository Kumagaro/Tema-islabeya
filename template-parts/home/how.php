<?php
/**
 * Portada: «Cómo funciona» en 3 pasos, con los textos de la entrega de la plataforma (sin plazos), y enlaces reales
 * de ayuda (seguimiento, devoluciones, WhatsApp si hay número).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_steps    = array(
	array( 'bag-shopping', __( 'Elige tus productos', 'temaislabeya' ), __( 'Cada producto indica cómo se entrega, para que lo sepas antes de pagar.', 'temaislabeya' ) ),
	array( 'location-dot', __( 'Indica quién recibe', 'temaislabeya' ), __( 'En el pago pones los datos de la persona que recibe el pedido y su provincia.', 'temaislabeya' ) ),
	array( 'truck-fast', __( 'Recíbelo como prefieras', 'temaislabeya' ), __( 'A domicilio, recogiéndolo en la tienda o, en las motos, en la cabecera de la provincia.', 'temaislabeya' ) ),
);
$islabeya_whatsapp = islabeya_contact( 'whatsapp' );
?>
<section class="islabeya-how" aria-labelledby="islabeya-h-how">
	<h2 id="islabeya-h-how" class="islabeya-home-h2"><?php esc_html_e( 'Así de fácil', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'es comprar', 'temaislabeya' ); ?></strong></h2>
	<ol class="islabeya-how__steps">
		<?php foreach ( $islabeya_steps as $islabeya_k => $islabeya_step ) : ?>
			<li class="islabeya-card islabeya-how__step">
				<span class="islabeya-how__n" aria-hidden="true"><?php islabeya_icon( $islabeya_step[0] ); ?></span>
				<h3 class="islabeya-how__t"><span class="islabeya-sr-only"><?php echo esc_html( sprintf( /* translators: %d: número de paso. */ __( 'Paso %d: ', 'temaislabeya' ), $islabeya_k + 1 ) ); ?></span><?php echo esc_html( $islabeya_step[1] ); ?></h3>
				<p class="islabeya-how__p"><?php echo esc_html( $islabeya_step[2] ); ?></p>
			</li>
		<?php endforeach; ?>
	</ol>
	<ul class="islabeya-how__help">
		<li><a href="<?php echo esc_url( islabeya_url( 'tracking' ) ); ?>"><?php esc_html_e( 'Rastrea tu pedido', 'temaislabeya' ); ?></a></li>
		<li><a href="<?php echo esc_url( islabeya_url( 'returns' ) ); ?>"><?php esc_html_e( 'Política de devoluciones', 'temaislabeya' ); ?></a></li>
		<?php if ( $islabeya_whatsapp ) : ?>
			<li><a href="<?php echo esc_url( 'https://wa.me/' . $islabeya_whatsapp . '?text=' . rawurlencode( islabeya_contact( 'whatsapp_text' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Escríbenos por WhatsApp', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en otra pestaña)', 'temaislabeya' ); ?></span></a></li>
		<?php endif; ?>
	</ul>
</section>
