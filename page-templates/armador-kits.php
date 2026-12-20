<?php
/**
 * Template Name: Armador de kits solares
 * Template Post Type: page
 *
 * Contenido indexable sin JS (intro, lista de piezas con foto y enlace a su ficha, qué falta, preguntas frecuentes) y, con JS,
 * el armador interactivo (assets/js/armador.js). Todo el cálculo es orientativo.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();

$islabeya_parts  = islabeya_armador_parts();
$islabeya_data   = islabeya_armador_data();
$islabeya_guia   = islabeya_armador_guia_url();
$islabeya_wa_gen = islabeya_kits_wa_url( __( 'Hola, quiero armar un kit solar con las piezas de IslaBeya. ¿Me pueden ayudar? Esto es lo que quiero mantener encendido:', 'temaislabeya' ) );
$islabeya_groups = array(
	'inv' => __( 'Inversores', 'temaislabeya' ),
	'bat' => __( 'Baterías', 'temaislabeya' ),
	'ess' => __( 'Baterías todo en uno (inversor y batería juntos)', 'temaislabeya' ),
	'acc' => __( 'Accesorios', 'temaislabeya' ),
);
$islabeya_money  = static function ( $eur ) {
	return wp_kses_post( wc_price( $eur ) );
};
$islabeya_num    = static function ( $n, $dec ) {
	return rtrim( rtrim( number_format( $n, $dec, ',', '' ), '0' ), ',' );
};
$islabeya_acts   = static function () use ( $islabeya_data ) {
	?>
	<div class="islabeya-armador__actions" data-armador-acts>
		<?php if ( $islabeya_data['wa'] ) : ?>
			<a class="islabeya-btn islabeya-btn--block" data-armador-wa href="#" target="_blank" rel="noopener nofollow" hidden><?php islabeya_icon( 'whatsapp' ); ?><?php esc_html_e( 'Consultar por WhatsApp', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
		<?php else : ?>
			<p class="islabeya-armador__help"><?php esc_html_e( 'Copia el resumen y envíalo por WhatsApp para consultar la disponibilidad.', 'temaislabeya' ); ?></p>
		<?php endif; ?>
		<div class="islabeya-armador__copy">
			<button type="button" class="islabeya-btn islabeya-btn--light" data-armador-copiar="resumen"><?php esc_html_e( 'Copiar resumen', 'temaislabeya' ); ?></button>
			<button type="button" class="islabeya-btn islabeya-btn--light" data-armador-copiar="enlace"><?php esc_html_e( 'Copiar enlace de este kit', 'temaislabeya' ); ?></button>
		</div>
		<p class="islabeya-armador__copied" aria-live="polite" data-armador-copied></p>
	</div>
	<?php
};
?>
<main class="site-main islabeya-armador" data-islabeya-armador>
	<nav class="islabeya-armador__crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
		<span aria-hidden="true">›</span>
		<span aria-current="page"><?php esc_html_e( 'Armador de kits solares', 'temaislabeya' ); ?></span>
	</nav>

	<header class="islabeya-armador__head">
		<h1><?php esc_html_e( 'Arma tu kit solar', 'temaislabeya' ); ?></h1>
		<p class="islabeya-armador__lead"><?php esc_html_e( 'Dinos qué quieres mantener encendido cuando no hay corriente y te sugerimos el inversor, la batería y los accesorios de nuestro catálogo que encajan. Es una estimación para orientarte: la disponibilidad se confirma por WhatsApp.', 'temaislabeya' ); ?></p>
		<p class="islabeya-armador__hint"><strong><?php esc_html_e( 'kW', 'temaislabeya' ); ?></strong> <?php esc_html_e( 'es la potencia que piden tus equipos a la vez; el inversor tiene que aguantarla.', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'kWh', 'temaislabeya' ); ?></strong> <?php esc_html_e( 'es la energía que gastan durante un tiempo; la batería tiene que guardarla.', 'temaislabeya' ); ?></p>
		<p class="islabeya-armador__note" role="note"><?php islabeya_icon( 'circle-exclamation' ); ?><span><?php esc_html_e( 'Solo vendemos piezas: no incluimos paneles solares ni instalación. El armador te dice siempre qué falta.', 'temaislabeya' ); ?></span></p>
	</header>

	<noscript>
		<section class="islabeya-armador__nojs">
			<h2><?php esc_html_e( 'El cálculo necesita JavaScript', 'temaislabeya' ); ?></h2>
			<p><?php esc_html_e( 'Sin JavaScript no podemos calcular tu kit aquí. Mira la lista de piezas más abajo o cuéntanos qué equipos quieres mantener encendidos y te ayudamos por WhatsApp.', 'temaislabeya' ); ?></p>
			<?php if ( $islabeya_wa_gen ) : ?>
				<p><a class="islabeya-btn" href="<?php echo esc_url( $islabeya_wa_gen ); ?>" target="_blank" rel="noopener nofollow"><?php islabeya_icon( 'whatsapp' ); ?><?php esc_html_e( 'Consultar por WhatsApp', 'temaislabeya' ); ?></a></p>
			<?php endif; ?>
		</section>
	</noscript>

	<div class="islabeya-armador__app" data-armador-app hidden>
		<p class="islabeya-sr-only" role="status" data-armador-status></p>

		<ol class="islabeya-armador__ruta">
			<li class="islabeya-armador__paso" aria-labelledby="ab-h-eq">
				<p class="islabeya-armador__k"><?php esc_html_e( 'Paso 1 de 3', 'temaislabeya' ); ?></p>
				<h2 id="ab-h-eq"><?php esc_html_e( '¿Qué quieres alimentar?', 'temaislabeya' ); ?></h2>
				<p class="islabeya-armador__help"><?php esc_html_e( 'Toca + en cada equipo que quieras mantener encendido. Los vatios y las horas son valores típicos: puedes ajustarlos con la etiqueta de tu equipo.', 'temaislabeya' ); ?></p>
				<div class="islabeya-armador__tools">
					<button type="button" class="islabeya-btn islabeya-btn--light" data-armador-tipica><?php esc_html_e( 'Usar una casa típica', 'temaislabeya' ); ?></button>
					<button type="button" class="islabeya-btn islabeya-btn--light" data-armador-vaciar><?php esc_html_e( 'Empezar de cero', 'temaislabeya' ); ?></button>
				</div>
				<ul class="islabeya-armador__eq" data-armador-eq></ul>
			</li>

			<li class="islabeya-armador__paso" aria-labelledby="ab-h-h">
				<p class="islabeya-armador__k"><?php esc_html_e( 'Paso 2 de 3', 'temaislabeya' ); ?></p>
				<h2 id="ab-h-h"><?php esc_html_e( '¿Cuántas horas sin corriente?', 'temaislabeya' ); ?></h2>
				<fieldset class="islabeya-armador__chips" data-armador-chips>
					<legend><?php esc_html_e( 'Horas que quieres cubrir en un apagón', 'temaislabeya' ); ?></legend>
					<?php foreach ( array( 2, 4, 6, 8, 12, 24 ) as $islabeya_h ) : ?>
						<label class="islabeya-armador__chip"><input type="radio" name="ab-hr" value="<?php echo (int) $islabeya_h; ?>"><span><?php echo (int) $islabeya_h; ?> h</span></label>
					<?php endforeach; ?>
				</fieldset>
				<div class="islabeya-armador__field">
					<label for="ab-horas"><?php esc_html_e( 'Otro número de horas', 'temaislabeya' ); ?></label>
					<input id="ab-horas" type="number" inputmode="decimal" min="0.5" max="24" step="0.5" value="6" data-armador-horas>
				</div>
				<fieldset class="islabeya-armador__chips islabeya-armador__chips--wide">
					<legend><?php esc_html_e( '¿Tendrás paneles solares?', 'temaislabeya' ); ?></legend>
					<label class="islabeya-armador__chip"><input type="radio" name="ab-panel" value="no" checked data-armador-panel><span><?php esc_html_e( 'Aún no', 'temaislabeya' ); ?></span></label>
					<label class="islabeya-armador__chip"><input type="radio" name="ab-panel" value="ya" data-armador-panel><span><?php esc_html_e( 'Ya los tengo o los consigo aparte', 'temaislabeya' ); ?></span></label>
				</fieldset>
				<p class="islabeya-armador__help"><?php esc_html_e( 'Las horas son lo que quieres cubrir, no una garantía de duración. No vendemos paneles: esto solo cambia el aviso y el mensaje que enviamos.', 'temaislabeya' ); ?></p>
			</li>

			<li class="islabeya-armador__paso" aria-labelledby="ab-h-kit">
				<p class="islabeya-armador__k"><?php esc_html_e( 'Paso 3 de 3', 'temaislabeya' ); ?></p>
				<h2 id="ab-h-kit"><?php esc_html_e( 'Tu kit recomendado', 'temaislabeya' ); ?></h2>
				<div data-armador-kit></div>
			</li>
		</ol>

		<aside class="islabeya-armador__side" aria-labelledby="ab-h-res">
			<h2 id="ab-h-res"><?php esc_html_e( 'Tu resumen', 'temaislabeya' ); ?></h2>
			<div data-armador-res></div>
			<?php $islabeya_acts(); ?>
		</aside>

		<?php if ( $islabeya_data['wa'] ) : ?>
			<div class="islabeya-armador__bar" data-armador-bar hidden>
				<button type="button" class="islabeya-armador__bar-sum" data-armador-abrir aria-haspopup="dialog"><span data-armador-bar-total></span><small><?php esc_html_e( '+ envío aparte', 'temaislabeya' ); ?></small><span class="islabeya-sr-only"><?php esc_html_e( 'Ver resumen', 'temaislabeya' ); ?></span></button>
				<a class="islabeya-btn" data-armador-wa href="<?php echo esc_url( $islabeya_wa_gen ); ?>" target="_blank" rel="noopener nofollow"><?php islabeya_icon( 'whatsapp' ); ?><span aria-hidden="true"><?php esc_html_e( 'Consultar', 'temaislabeya' ); ?></span><span class="islabeya-sr-only"><?php esc_html_e( 'Consultar por WhatsApp (se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
			</div>
		<?php endif; ?>

		<dialog class="islabeya-armador__sheet" data-armador-sheet aria-labelledby="ab-h-sheet">
			<div class="islabeya-armador__sheet-head">
				<h2 id="ab-h-sheet"><?php esc_html_e( 'Tu resumen', 'temaislabeya' ); ?></h2>
				<button type="button" class="islabeya-btn islabeya-btn--light" data-armador-cerrar><?php esc_html_e( 'Cerrar', 'temaislabeya' ); ?></button>
			</div>
			<div data-armador-res></div>
			<?php $islabeya_acts(); ?>
		</dialog>
	</div>

	<section class="islabeya-armador__section" aria-labelledby="ab-h-piezas">
		<h2 id="ab-h-piezas"><?php esc_html_e( 'Piezas que usa el armador', 'temaislabeya' ); ?></h2>
		<p class="islabeya-armador__help"><?php esc_html_e( 'Precio de referencia de cada pieza, sin paneles; el envío a Cuba va aparte. Pulsa el nombre para ver la ficha.', 'temaislabeya' ); ?></p>
		<?php if ( ! $islabeya_parts ) : ?>
			<p><?php esc_html_e( 'Ahora mismo no hay piezas disponibles en el catálogo. Consúltanos por WhatsApp.', 'temaislabeya' ); ?></p>
		<?php endif; ?>
		<?php
		foreach ( $islabeya_groups as $islabeya_role => $islabeya_title ) :
			$islabeya_rows = array_filter(
				$islabeya_parts,
				static function ( $part ) use ( $islabeya_role ) {
					return $part['r'] === $islabeya_role;
				}
			);
			if ( ! $islabeya_rows ) {
				continue;
			}
			?>
			<h3><?php echo esc_html( $islabeya_title ); ?></h3>
			<ul class="islabeya-armador__piezas">
				<?php foreach ( $islabeya_rows as $islabeya_part ) : ?>
					<li class="islabeya-armador__pieza">
						<span class="islabeya-armador__foto"><?php echo islabeya_armador_img( $islabeya_part ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado dentro. ?></span>
						<div class="islabeya-armador__txt">
							<a href="<?php echo esc_url( $islabeya_part['u'] ); ?>"><?php echo esc_html( $islabeya_part['n'] ); ?></a>
							<dl class="islabeya-armador__datos">
								<?php
								$islabeya_spec = array();
								if ( $islabeya_part['w'] ) {
									$islabeya_spec[] = $islabeya_num( $islabeya_part['w'] / 1000, 1 ) . ' kW';
								}
								if ( $islabeya_part['wh'] ) {
									$islabeya_spec[] = $islabeya_num( $islabeya_part['wh'] / 1000, 2 ) . ' kWh';
								}
								if ( $islabeya_spec ) :
									?>
									<div><dt><?php esc_html_e( 'Potencia o capacidad', 'temaislabeya' ); ?></dt><dd><?php echo esc_html( implode( ' · ', $islabeya_spec ) ); ?></dd></div>
								<?php endif; ?>
								<?php if ( $islabeya_part['v'] || in_array( $islabeya_role, array( 'inv', 'bat' ), true ) ) : ?>
									<div><dt><?php esc_html_e( 'Voltaje de batería', 'temaislabeya' ); ?></dt><dd><?php echo esc_html( $islabeya_part['v'] ? $islabeya_num( $islabeya_part['v'], 1 ) . ' V' : __( 'Por confirmar', 'temaislabeya' ) ); ?></dd></div>
								<?php endif; ?>
								<div><dt><?php esc_html_e( 'Precio de referencia', 'temaislabeya' ); ?></dt><dd><?php echo $islabeya_money( $islabeya_part['e'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses_post. ?></dd></div>
								<div><dt><?php esc_html_e( 'Envío aparte', 'temaislabeya' ); ?></dt><dd><?php echo $islabeya_part['s'] ? $islabeya_money( $islabeya_part['s'] ) : esc_html__( 'Por confirmar', 'temaislabeya' ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses_post. ?></dd></div>
							</dl>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>
	</section>

	<section class="islabeya-armador__section" aria-labelledby="ab-h-falta">
		<h2 id="ab-h-falta"><?php esc_html_e( 'Qué falta para tener un sistema solar completo', 'temaislabeya' ); ?></h2>
		<p><?php esc_html_e( 'Estas piezas no incluyen paneles solares ni instalación. Para producir energía con el sol necesitas paneles, que debes conseguir aparte; si ya los tienes, indícanoslo al consultar y revisamos el conjunto.', 'temaislabeya' ); ?>
			<?php if ( $islabeya_guia ) : ?>
				<a href="<?php echo esc_url( $islabeya_guia ); ?>"><?php esc_html_e( 'Lee la guía de energía solar.', 'temaislabeya' ); ?></a>
			<?php endif; ?>
		</p>
	</section>

	<section class="islabeya-armador__section" aria-labelledby="ab-h-faq">
		<h2 id="ab-h-faq"><?php esc_html_e( 'Preguntas frecuentes', 'temaislabeya' ); ?></h2>
		<?php foreach ( islabeya_armador_faq() as $islabeya_qa ) : ?>
			<details class="islabeya-armador__faq">
				<summary><?php echo esc_html( $islabeya_qa[0] ); ?></summary>
				<p><?php echo esc_html( $islabeya_qa[1] ); ?></p>
			</details>
		<?php endforeach; ?>
	</section>

	<script type="application/json" id="islabeya-armador-data"><?php echo wp_json_encode( $islabeya_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON con JSON_HEX_TAG. ?></script>
</main>
<?php
get_footer();
