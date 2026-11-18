<?php
/**
 * Capa de la pantalla de carga (REF: docs/diseño/index.html y logo-src.html).
 * Logo blanco: el texto (máscara "text") y el arco que se dibuja con un barrido cónico (máscara "swoosh").
 * Oculta para lectores de pantalla salvo en la primera página de la visita (loader.js, RF-226.CA7).
 *
 * @see RF-226
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="islabeya-loader" class="islabeya-loader" aria-hidden="true">
	<div class="islabeya-loader__logo">
		<svg class="islabeya-loader__text" viewBox="0 0 882 494" aria-hidden="true" focusable="false"><use href="#islabeya-logo-path" mask="url(#islabeya-logo-mask-text)"></use></svg>
		<div class="islabeya-loader__sweep">
			<svg viewBox="0 0 882 494" aria-hidden="true" focusable="false"><use href="#islabeya-logo-path" mask="url(#islabeya-logo-mask-swoosh)"></use></svg>
		</div>
	</div>
	<p class="islabeya-sr-only" data-islabeya-loader-status data-text="<?php esc_attr_e( 'Cargando IslaBeya', 'temaislabeya' ); ?>"></p>
</div>
