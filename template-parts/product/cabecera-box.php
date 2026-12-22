<?php
/**
 * Estado de entrega de los productos con transportista (R2, p. ej. las motos): se recogen en la cabecera de la provincia
 * del cliente. Mismo azul que el bloque «Entrega en la cabecera» del carrito y el checkout. La provincia se elige al
 * pagar (el HTML no depende del cliente por la caché), por eso el texto es general.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-pickup islabeya-pickup--cabecera" aria-labelledby="islabeya-h-cabecera">
	<h2 id="islabeya-h-cabecera" class="islabeya-pickup__title"><?php islabeya_icon( 'location-dot' ); ?><?php esc_html_e( 'Recoger en cabecera', 'temaislabeya' ); ?></h2>
	<p class="islabeya-pickup__nota"><?php esc_html_e( 'Lo llevamos hasta la cabecera de tu provincia y lo recoges allí (en La Habana, Habana Vieja). Eliges tu provincia al finalizar la compra.', 'temaislabeya' ); ?></p>
</section>
