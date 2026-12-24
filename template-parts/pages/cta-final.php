<?php
/**
 * Cierre de una guía: llamada a la tienda, el armador o la categoría relacionada, con una foto real de producto.
 * Si el destino no está disponible, no se pinta.
 *
 * @param array $args { tema, data }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_tema = $args['tema'] ?? 'ayuda';
$islabeya_cta  = array(
	'entrega' => array( __( 'Mira qué llega a tu provincia', 'temaislabeya' ), __( 'Filtra la tienda por provincia y ve solo los productos que se entregan allí.', 'temaislabeya' ), __( 'Ir a la tienda', 'temaislabeya' ), array( 'url' => 'shop' ) ),
	'comprar' => array( __( 'Empieza tu compra', 'temaislabeya' ), __( 'Productos de tiendas independientes; cada ficha indica cómo se entrega.', 'temaislabeya' ), __( 'Ver productos', 'temaislabeya' ), array( 'url' => 'shop' ) ),
	'solar'   => array( __( 'Arma tu kit solar', 'temaislabeya' ), __( 'Elige las piezas y consulta su disponibilidad por WhatsApp.', 'temaislabeya' ), __( 'Arma tu kit', 'temaislabeya' ), array( 'armador' => true ) ),
	'motos'   => array( __( 'Mira las motos', 'temaislabeya' ), __( 'Cada ficha indica cómo se entrega.', 'temaislabeya' ), __( 'Ver motos', 'temaislabeya' ), array( 'categoria' => 'motos' ) ),
	'aduana'  => array( __( 'Explora la tienda', 'temaislabeya' ), __( 'Productos de tiendas independientes; cada ficha indica cómo se entrega.', 'temaislabeya' ), __( 'Ver productos', 'temaislabeya' ), array( 'url' => 'shop' ) ),
	'ayuda'   => array( __( 'Explora la tienda', 'temaislabeya' ), __( 'Productos de tiendas independientes; cada ficha indica cómo se entrega.', 'temaislabeya' ), __( 'Ver productos', 'temaislabeya' ), array( 'url' => 'shop' ) ),
);
$islabeya_c    = $islabeya_cta[ $islabeya_tema ] ?? $islabeya_cta['ayuda'];
$islabeya_url  = islabeya_pe_link_url( $islabeya_c[3] );
if ( ! $islabeya_url && 'solar' === $islabeya_tema ) {
	$islabeya_url  = islabeya_pe_link_url( array( 'categoria' => 'energia' ) );
	$islabeya_c[2] = __( 'Ver energía solar', 'temaislabeya' );
}
if ( ! $islabeya_url ) {
	return;
}
$islabeya_foto = islabeya_pe_fotos( $islabeya_tema, 1, 1 + islabeya_pe_offset( $args['data'] ?? array() ) );
?>
<aside class="islabeya-pe__cta" aria-labelledby="cta-h">
	<div class="islabeya-pe__cta-txt">
		<h2 id="cta-h"><?php echo esc_html( $islabeya_c[0] ); ?></h2>
		<p><?php echo esc_html( $islabeya_c[1] ); ?></p>
		<a class="islabeya-btn islabeya-pe__cta-btn" href="<?php echo esc_url( $islabeya_url ); ?>"><?php echo esc_html( $islabeya_c[2] ); ?></a>
	</div>
	<?php if ( $islabeya_foto ) : ?>
		<figure class="islabeya-pe__cta-ph">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- <img> de wp_get_attachment_image().
			echo islabeya_pe_img( $islabeya_foto[0], '(min-width: 700px) 220px, 40vw' );
			?>
		</figure>
	<?php endif; ?>
</aside>
