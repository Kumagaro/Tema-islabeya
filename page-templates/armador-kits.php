<?php
/**
 * Template Name: Armador de kits solares
 * Template Post Type: page
 *
 * Contenido indexable sin JS (intro, tabla de piezas con enlaces a sus fichas, qué falta, preguntas frecuentes) y, con JS,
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
		<section class="islabeya-armador__card islabeya-armador__nojs">
			<h2><?php esc_html_e( 'El cálculo necesita JavaScript', 'temaislabeya' ); ?></h2>
			<p><?php esc_html_e( 'Sin JavaScript no podemos calcular tu kit aquí. Mira la tabla de piezas más abajo o cuéntanos qué equipos quieres mantener encendidos y te ayudamos por WhatsApp.', 'temaislabeya' ); ?></p>
			<?php if ( $islabeya_wa_gen ) : ?>
				<p><a class="islabeya-btn" href="<?php echo esc_url( $islabeya_wa_gen ); ?>" target="_blank" rel="noopener nofollow"><?php islabeya_icon( 'whatsapp' ); ?><?php esc_html_e( 'Consultar por WhatsApp', 'temaislabeya' ); ?></a></p>
			<?php endif; ?>
		</section>
	</noscript>

	<div class="islabeya-armador__app" data-armador-app hidden>
		<div class="islabeya-armador__main">
			<section class="islabeya-armador__card" aria-labelledby="ab-h-eq">
				<h2 id="ab-h-eq"><span class="islabeya-armador__n" aria-hidden="true">1</span> <?php esc_html_e( '¿Qué quieres mantener encendido?', 'temaislabeya' ); ?></h2>
				<p class="islabeya-armador__help"><?php esc_html_e( 'Los vatios (W) y las horas son valores típicos, solo una estimación: cámbialos con los datos de la etiqueta de tu equipo.', 'temaislabeya' ); ?></p>
				<div class="islabeya-armador__tools">
					<button type="button" class="islabeya-btn islabeya-btn--light" data-armador-tipica><?php esc_html_e( 'Probar con una casa típica', 'temaislabeya' ); ?></button>
					<button type="button" class="islabeya-btn islabeya-btn--light" data-armador-vaciar><?php esc_html_e( 'Empezar de cero', 'temaislabeya' ); ?></button>
				</div>
				<ul class="islabeya-armador__eq" data-armador-eq></ul>
			</section>

			<section class="islabeya-armador__card" aria-labelledby="ab-h-h">
				<h2 id="ab-h-h"><span class="islabeya-armador__n" aria-hidden="true">2</span> <?php esc_html_e( '¿Cuántas horas sin corriente y qué paneles?', 'temaislabeya' ); ?></h2>
				<div class="islabeya-armador__pair">
					<div class="islabeya-armador__field">
						<label for="ab-horas"><?php esc_html_e( 'Horas de apagón', 'temaislabeya' ); ?></label>
						<input id="ab-horas" type="number" inputmode="decimal" min="0.5" max="24" step="0.5" value="6" data-armador-horas>
					</div>
					<div class="islabeya-armador__field">
						<label for="ab-panel"><?php esc_html_e( 'Paneles solares', 'temaislabeya' ); ?></label>
						<select id="ab-panel" data-armador-panel>
							<option value="no"><?php esc_html_e( 'Por ahora no', 'temaislabeya' ); ?></option>
							<option value="ya"><?php esc_html_e( 'Ya los tengo o los conseguiré aparte', 'temaislabeya' ); ?></option>
						</select>
					</div>
				</div>
				<p class="islabeya-armador__help"><?php esc_html_e( 'Las horas son lo que quieres cubrir, no una garantía de duración. No vendemos paneles: lo de los paneles solo cambia el aviso y el mensaje que enviamos.', 'temaislabeya' ); ?></p>
			</section>

			<section class="islabeya-armador__card" aria-labelledby="ab-h-kit">
				<h2 id="ab-h-kit"><span class="islabeya-armador__n" aria-hidden="true">3</span> <?php esc_html_e( 'Tu kit sugerido', 'temaislabeya' ); ?></h2>
				<div data-armador-kit></div>
			</section>
		</div>

		<aside class="islabeya-armador__side" aria-labelledby="ab-h-res">
			<div class="islabeya-armador__card islabeya-armador__sticky">
				<h2 id="ab-h-res"><?php esc_html_e( 'Tu resumen', 'temaislabeya' ); ?></h2>
				<p class="islabeya-armador__status" role="status" data-armador-status></p>
				<dl class="islabeya-armador__stats" data-armador-stats></dl>
				<div data-armador-resumen></div>
				<div class="islabeya-armador__actions">
					<?php if ( $islabeya_data['wa'] ) : ?>
						<a class="islabeya-btn islabeya-btn--block" data-armador-wa href="<?php echo esc_url( $islabeya_wa_gen ); ?>" target="_blank" rel="noopener nofollow" hidden><?php islabeya_icon( 'whatsapp' ); ?><?php esc_html_e( 'Consultar disponibilidad por WhatsApp', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
					<?php else : ?>
						<p class="islabeya-armador__help"><?php esc_html_e( 'Copia el resumen y envíalo por WhatsApp para consultar la disponibilidad.', 'temaislabeya' ); ?></p>
					<?php endif; ?>
					<button type="button" class="islabeya-btn islabeya-btn--light islabeya-btn--block" data-armador-copiar="resumen"><?php esc_html_e( 'Copiar resumen', 'temaislabeya' ); ?></button>
					<button type="button" class="islabeya-btn islabeya-btn--light islabeya-btn--block" data-armador-copiar="enlace"><?php esc_html_e( 'Copiar enlace de este kit', 'temaislabeya' ); ?></button>
					<p class="islabeya-armador__copied" role="status" data-armador-copied></p>
				</div>
			</div>
		</aside>

		<?php if ( $islabeya_data['wa'] ) : ?>
			<div class="islabeya-armador__bar" data-armador-bar hidden>
				<p class="islabeya-armador__bar-total"><span data-armador-bar-total></span> <small><?php esc_html_e( '+ envío aparte', 'temaislabeya' ); ?></small></p>
				<a class="islabeya-btn" data-armador-wa-bar href="<?php echo esc_url( $islabeya_wa_gen ); ?>" target="_blank" rel="noopener nofollow"><?php islabeya_icon( 'whatsapp' ); ?><?php esc_html_e( 'Consultar por WhatsApp', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
			</div>
		<?php endif; ?>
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
			<table class="islabeya-armador__table">
				<caption><?php echo esc_html( $islabeya_title ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Pieza', 'temaislabeya' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Potencia o capacidad', 'temaislabeya' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Voltaje de batería', 'temaislabeya' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Precio de referencia', 'temaislabeya' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Envío aparte', 'temaislabeya' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $islabeya_rows as $islabeya_part ) : ?>
						<tr>
							<th scope="row" data-label="<?php esc_attr_e( 'Pieza', 'temaislabeya' ); ?>"><a href="<?php echo esc_url( $islabeya_part['u'] ); ?>"><?php echo esc_html( $islabeya_part['n'] ); ?></a></th>
							<td data-label="<?php esc_attr_e( 'Potencia o capacidad', 'temaislabeya' ); ?>">
								<?php
								$islabeya_spec = array();
								if ( $islabeya_part['w'] ) {
									$islabeya_spec[] = $islabeya_num( $islabeya_part['w'] / 1000, 1 ) . ' kW';
								}
								if ( $islabeya_part['wh'] ) {
									$islabeya_spec[] = $islabeya_num( $islabeya_part['wh'] / 1000, 2 ) . ' kWh';
								}
								echo esc_html( $islabeya_spec ? implode( ' · ', $islabeya_spec ) : '—' );
								?>
							</td>
							<td data-label="<?php esc_attr_e( 'Voltaje de batería', 'temaislabeya' ); ?>"><?php echo esc_html( $islabeya_part['v'] ? $islabeya_num( $islabeya_part['v'], 1 ) . ' V' : ( in_array( $islabeya_role, array( 'inv', 'bat' ), true ) ? __( 'Por confirmar', 'temaislabeya' ) : '—' ) ); ?></td>
							<td data-label="<?php esc_attr_e( 'Precio de referencia', 'temaislabeya' ); ?>"><?php echo $islabeya_money( $islabeya_part['e'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses_post. ?></td>
							<td data-label="<?php esc_attr_e( 'Envío aparte', 'temaislabeya' ); ?>"><?php echo $islabeya_part['s'] ? $islabeya_money( $islabeya_part['s'] ) : esc_html__( 'Por confirmar', 'temaislabeya' ); // phpcs:ignore WordPress.Security.EscapeOutput -- wp_kses_post. ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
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
