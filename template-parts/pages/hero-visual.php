<?php
/**
 * Imagen de la cabecera de una guía: tres fotos reales de productos de la tienda (según el tema de la página) sobre una
 * ruta dibujada. La primera es la imagen principal de la página (carga prioritaria); las otras, diferidas.
 *
 * @param array $args { data: contenido de la página }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_data  = $args['data'] ?? array();
$islabeya_fotos = islabeya_pe_fotos( islabeya_pe_tema( $islabeya_data ), 3, islabeya_pe_offset( $islabeya_data ) );
if ( ! $islabeya_fotos ) {
	return;
}
?>
<div class="islabeya-pe__visual">
	<svg class="islabeya-pe__route" viewBox="0 0 400 300" width="400" height="300" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
		<path d="M-10 250 C 90 270, 130 150, 220 170 S 340 60, 420 40" fill="none" stroke-width="3" stroke-dasharray="2 9" stroke-linecap="round"/>
		<circle cx="38" cy="246" r="7"/>
		<circle cx="372" cy="46" r="7"/>
	</svg>
	<?php foreach ( $islabeya_fotos as $islabeya_i => $islabeya_f ) : ?>
		<figure class="islabeya-pe__ph islabeya-pe__ph--<?php echo esc_attr( array( 'a', 'b', 'c' )[ $islabeya_i ] ); ?>">
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- <img> de wp_get_attachment_image().
			echo islabeya_pe_img( $islabeya_f, 0 === $islabeya_i ? '(min-width: 900px) 300px, 70vw' : '(min-width: 900px) 160px, 38vw', 0 === $islabeya_i );
			?>
		</figure>
	<?php endforeach; ?>
</div>
