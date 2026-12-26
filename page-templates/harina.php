<?php
/**
 * Template Name: Harina Bonoli
 * Template Post Type: page
 *
 * Página de la harina (maqueta aprobada). Los textos salen de content/paginas/harina-bonoli.php; los datos de venta, de
 * inc/harina.php. Todo va en el HTML servido: el JS solo recalcula al cambiar las toneladas.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) {
	the_post();

	$islabeya_data = islabeya_pe_current();
	if ( ! $islabeya_data || 'harina' !== $islabeya_data['tipo'] ) {
		the_content();
		continue;
	}
	$islabeya_b      = array_column( islabeya_pe_blocks( $islabeya_data ), null, 'id' );
	$islabeya_t      = ISLABEYA_HARINA_MIN_T;
	$islabeya_sacos  = $islabeya_t * ISLABEYA_HARINA_SACOS;
	$islabeya_precio = ISLABEYA_HARINA_USD_T;
	$islabeya_usd    = islabeya_harina_num( $islabeya_t * $islabeya_precio ) . ' USD';
	$islabeya_eur    = islabeya_harina_eur( $islabeya_t * $islabeya_precio );
	$islabeya_wa     = islabeya_harina_wa( $islabeya_t );
	$islabeya_p      = static function ( $block, $i = 0 ) use ( $islabeya_b ) {
		echo wp_kses_post( islabeya_pe_text( $islabeya_b[ $block ]['parrafos'][ $i ] ?? '' ) );
	};
	$islabeya_h2     = static function ( $block ) use ( $islabeya_b ) {
		echo '<h2 id="' . esc_attr( $block ) . '-h">' . esc_html( $islabeya_b[ $block ]['titulo'] ) . '</h2>';
	};
	$islabeya_items  = static function ( $block ) use ( $islabeya_b ) {
		return array_column( $islabeya_b[ $block ]['items'], null, 'id' );
	};
	$islabeya_wa_btn = static function ( $label, $extra = '' ) use ( $islabeya_wa ) {
		if ( $islabeya_wa ) {
			echo '<a class="islabeya-btn hb-btn' . esc_attr( $extra ) . '" data-wa href="' . esc_url( $islabeya_wa ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $label ) . '</a>';
		}
	};
	$islabeya_bento  = $islabeya_items( 'pedido' );
	?>
	<main id="primary" class="site-main hb" data-precio="<?php echo esc_attr( $islabeya_precio ); ?>" data-sacos="<?php echo esc_attr( ISLABEYA_HARINA_SACOS ); ?>" data-fx="<?php echo esc_attr( islabeya_kits_fx() ); ?>" data-miles="<?php echo esc_attr( wc_get_price_thousand_separator() ); ?>">

		<header class="hb-hero">
			<div class="hb-wrap">
				<nav class="islabeya-pe__crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
					<span aria-hidden="true">›</span>
					<span aria-current="page"><?php echo esc_html( get_the_title() ); ?></span>
				</nav>
				<?php
				if ( current_user_can( 'edit_pages' ) ) {
					get_template_part( 'template-parts/pages/aviso-admin', null, array( 'data' => $islabeya_data ) );
				}
				?>
				<div class="hb-hero__grid">
					<div>
						<span class="hb-chip"><?php esc_html_e( 'Venta por contenedor · desde 10 toneladas', 'temaislabeya' ); ?></span>
						<h1>Harina <span class="hb-h1__marca">Bonoli</span> <span class="hb-h1__sub">al por mayor</span></h1>
						<p class="hb-sub"><?php echo esc_html( islabeya_pe_field( $islabeya_data, 'resumen' ) ); ?></p>

						<div class="hb-config" id="config">
							<div class="hb-config__head">
								<label for="hb-t"><?php esc_html_e( '¿Cuántas toneladas necesitas?', 'temaislabeya' ); ?></label>
								<b><input class="hb-num" type="number" inputmode="numeric" min="<?php echo esc_attr( $islabeya_t ); ?>" step="1" value="<?php echo esc_attr( $islabeya_t ); ?>" aria-label="<?php esc_attr_e( 'Toneladas (escribe cualquier cantidad)', 'temaislabeya' ); ?>"> t</b>
							</div>
							<input id="hb-t" type="range" min="<?php echo esc_attr( $islabeya_t ); ?>" max="100" step="1" value="<?php echo esc_attr( $islabeya_t ); ?>">
							<div class="hb-atajos" role="group" aria-label="<?php esc_attr_e( 'Cantidades habituales', 'temaislabeya' ); ?>">
								<?php foreach ( array( 10, 20, 50, 100 ) as $islabeya_v ) : ?>
									<button type="button" data-v="<?php echo esc_attr( $islabeya_v ); ?>" aria-pressed="<?php echo $islabeya_v === $islabeya_t ? 'true' : 'false'; ?>"><?php echo esc_html( $islabeya_v ); ?> t</button>
								<?php endforeach; ?>
							</div>
							<div class="hb-res" aria-live="polite">
								<div>
									<small><span data-t><?php echo esc_html( $islabeya_t ); ?></span> big bags · <span data-s><?php echo esc_html( islabeya_harina_num( $islabeya_sacos ) ); ?></span> sacos · <?php echo esc_html( $islabeya_precio ); ?> USD/t</small>
									<span class="hb-res__usd" data-usd><?php echo esc_html( $islabeya_usd ); ?></span>
									<span class="hb-res__eur">≈ <span data-eur><?php echo esc_html( $islabeya_eur ); ?></span></span>
								</div>
								<?php $islabeya_wa_btn( __( 'Consultar por WhatsApp', 'temaislabeya' ) ); ?>
							</div>
						</div>
					</div>

					<div class="hb-compo">
						<p class="hb-etiqueta"><span><?php esc_html_e( 'Por tonelada', 'temaislabeya' ); ?></span><strong><?php echo esc_html( $islabeya_precio ); ?> USD</strong><small>≈ <?php echo esc_html( islabeya_harina_eur( $islabeya_precio ) ); ?></small></p>
						<figure class="hb-compo__a"><?php echo islabeya_harina_img( 'harina-camion-puerto', 'Camión cargado de big bags de harina Bonoli junto al barco', '(min-width: 901px) 420px, 70vw', true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escapado en la función. ?></figure>
						<figure class="hb-compo__b"><?php echo islabeya_harina_img( 'harina-camion-big-bags', 'Remolque con big bags de harina Bonoli', '(min-width: 901px) 250px, 45vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figure>
					</div>
				</div>
			</div>
			<div class="hb-franja">
				<div class="hb-franja__run" aria-hidden="true">
					<?php for ( $islabeya_n = 0; $islabeya_n < 2; $islabeya_n++ ) : ?>
						<span><em>Harina</em> Bonoli</span><span><em>Hecha</em> en Turquía</span><span><em>Saco</em> 25 kg</span><span><em>Desde</em> 10 toneladas</span>
					<?php endfor; ?>
				</div>
				<button type="button" class="hb-pausa" aria-pressed="false" aria-label="<?php esc_attr_e( 'Pausar el movimiento', 'temaislabeya' ); ?>" hidden><span aria-hidden="true">II</span></button>
			</div>
		</header>

		<section class="hb-s" aria-labelledby="bigbag-h">
			<div class="hb-wrap hb-bb hb-ap">
				<?php echo islabeya_harina_img( 'harina-almacen-montacargas', 'Montacargas apilando big bags cuadradas en el almacén', '(min-width: 901px) 560px, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<div>
					<?php $islabeya_h2( 'bigbag' ); ?>
					<p class="hb-lead"><?php $islabeya_p( 'bigbag' ); ?></p>
					<div class="hb-igual"><span><b>1</b>big bag</span><i>=</i><span><b><?php echo esc_html( ISLABEYA_HARINA_SACOS ); ?></b>sacos de 25 kg</span><i>=</i><span><b>1</b>tonelada</span></div>
					<p>Tu pedido de <b><span data-t><?php echo esc_html( $islabeya_t ); ?></span> toneladas</b> son <b><span data-t><?php echo esc_html( $islabeya_t ); ?></span> big bags</b>.</p>
				</div>
			</div>
		</section>

		<section class="hb-s" aria-labelledby="pedido-h">
			<div class="hb-wrap">
				<div class="hb-ap"><?php $islabeya_h2( 'pedido' ); ?><p class="hb-lead"><?php $islabeya_p( 'pedido' ); ?></p></div>
				<div class="hb-bento">
					<div class="hb-cel hb-c-sacos hb-ap">
						<p class="hb-grande" data-s><?php echo esc_html( islabeya_harina_num( $islabeya_sacos ) ); ?></p>
						<p>sacos en <b><span data-t><?php echo esc_html( $islabeya_t ); ?></span> toneladas</b></p>
						<canvas width="800" height="400" role="img" aria-label="<?php esc_attr_e( 'Representación de los sacos del pedido', 'temaislabeya' ); ?>" hidden></canvas>
					</div>
					<div class="hb-cel hb-c-precio hb-ap"><?php echo islabeya_harina_img( 'trigo', '', '(min-width: 901px) 400px, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p><?php echo esc_html( $islabeya_bento['precio']['titulo'] ); ?></p><p class="hb-grande"><?php echo esc_html( $islabeya_precio ); ?></p><p><b>USD por tonelada</b> · ≈ <?php echo esc_html( islabeya_harina_eur( $islabeya_precio ) ); ?><br><?php echo esc_html( $islabeya_bento['precio']['texto'] ); ?></p></div>
					<div class="hb-cel hb-c-origen hb-ap"><p><?php echo esc_html( $islabeya_bento['origen']['titulo'] ); ?></p><h3>Turquía</h3><p><?php echo esc_html( $islabeya_bento['origen']['texto'] ); ?></p></div>
					<div class="hb-cel hb-c-pan hb-ap">
						<?php echo islabeya_harina_img( 'panes', 'Panes recién horneados', '(min-width: 901px) 680px, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<div><h3><?php echo esc_html( $islabeya_bento['panaderias']['titulo'] ); ?></h3><p><?php echo esc_html( $islabeya_bento['panaderias']['texto'] ); ?></p></div>
					</div>
					<div class="hb-cel hb-c-peso hb-ap"><?php echo islabeya_harina_img( 'harina-yute', '', '(min-width: 901px) 480px, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p><?php echo esc_html( $islabeya_bento['saco']['titulo'] ); ?></p><p class="hb-grande">25<small>kg</small></p><p><?php echo esc_html( $islabeya_bento['saco']['texto'] ); ?></p></div>
				</div>
			</div>
		</section>

		<section class="hb-s" aria-labelledby="volumen-h">
			<div class="hb-wrap">
				<div class="hb-ap"><?php $islabeya_h2( 'volumen' ); ?><p class="hb-lead"><?php $islabeya_p( 'volumen' ); ?></p></div>
				<div class="hb-volumen hb-ap">
					<?php foreach ( array( 10, 20, 50, 100 ) as $islabeya_v ) : ?>
						<button type="button" data-v="<?php echo esc_attr( $islabeya_v ); ?>" aria-pressed="<?php echo $islabeya_v === $islabeya_t ? 'true' : 'false'; ?>">
							<b><?php echo esc_html( $islabeya_v ); ?> t</b> <span><?php echo esc_html( $islabeya_v . ' big bags' ); ?></span><span><?php echo esc_html( islabeya_harina_num( $islabeya_v * ISLABEYA_HARINA_SACOS ) . ' sacos' ); ?></span>
							<strong><?php echo esc_html( islabeya_harina_num( $islabeya_v * $islabeya_precio ) ); ?> USD</strong>
								<span>≈ <?php echo esc_html( islabeya_harina_eur( $islabeya_v * $islabeya_precio ) ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
				<p class="hb-mas">¿Necesitas más? No hay máximo: <a href="#config">escribe tu cantidad</a>.</p>
			</div>
		</section>

		<section class="hb-s" aria-labelledby="panes-h">
			<div class="hb-wrap">
				<div class="hb-panes hb-ap">
					<div class="hb-panes__txt">
						<?php $islabeya_h2( 'panes' ); ?>
						<p><?php $islabeya_p( 'panes' ); ?></p>
						<div class="hb-atajos" role="group" aria-label="<?php esc_attr_e( 'Peso de cada pieza', 'temaislabeya' ); ?>">
							<?php foreach ( array( 60, 80, 250, 500 ) as $islabeya_g ) : ?>
								<button type="button" data-g="<?php echo esc_attr( $islabeya_g ); ?>" aria-pressed="<?php echo 80 === $islabeya_g ? 'true' : 'false'; ?>"><?php echo esc_html( $islabeya_g ); ?> g</button>
							<?php endforeach; ?>
						</div>
						<p class="hb-grande" data-piezas aria-live="polite"><?php echo esc_html( islabeya_harina_num( $islabeya_t * 1600000 / 80 ) ); ?></p>
						<p>piezas con <b><span data-t><?php echo esc_html( $islabeya_t ); ?></span> toneladas</b> de harina. <?php $islabeya_p( 'panes', 1 ); ?></p>
					</div>
					<?php echo islabeya_harina_img( 'pan-cesta', 'Cesta con panes y bollos variados', '(min-width: 901px) 630px, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</div>
		</section>

		<section class="hb-s" aria-labelledby="dulces-h">
			<div class="hb-wrap">
				<div class="hb-ap"><?php $islabeya_h2( 'dulces' ); ?><p class="hb-lead"><?php $islabeya_p( 'dulces' ); ?></p></div>
				<div class="hb-dulces hb-ap">
					<?php foreach ( $islabeya_b['dulces']['items'] as $islabeya_it ) : ?>
						<figure><?php echo islabeya_harina_img( $islabeya_it['id'], $islabeya_it['alt'], '(min-width: 901px) 280px, 46vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><figcaption><?php echo esc_html( $islabeya_it['titulo'] ); ?></figcaption></figure>
					<?php endforeach; ?>
				</div>
			</div>
		</section>

		<section class="hb-s" aria-labelledby="recorrido-h">
			<div class="hb-wrap">
				<div class="hb-ap"><?php $islabeya_h2( 'recorrido' ); ?><p class="hb-lead"><?php $islabeya_p( 'recorrido' ); ?></p></div>
				<ol class="hb-pasos hb-ap">
					<?php foreach ( $islabeya_b['recorrido']['items'] as $islabeya_n => $islabeya_it ) : ?>
						<li>
							<?php echo islabeya_harina_img( $islabeya_it['id'], $islabeya_it['alt'], '(min-width: 901px) 280px, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<div><span class="hb-n">Paso <?php echo esc_html( $islabeya_n + 1 ); ?></span><h3><?php echo esc_html( $islabeya_it['titulo'] ); ?></h3><p><?php echo esc_html( $islabeya_it['texto'] ); ?></p></div>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>

		<section class="hb-s" aria-labelledby="cargamentos-h">
			<div class="hb-wrap">
				<div class="hb-ap"><?php $islabeya_h2( 'cargamentos' ); ?><p class="hb-lead"><?php $islabeya_p( 'cargamentos' ); ?></p></div>
				<div class="hb-tira hb-ap">
					<?php
					// Un elemento con 'video' (archivo en assets/img/harina/) usa su foto de portada y abre el vídeo.
					foreach ( $islabeya_b['cargamentos']['items'] as $islabeya_it ) :
						$islabeya_video = $islabeya_it['video'] ?? '';
						?>
						<a href="<?php echo esc_url( islabeya_harina_url( $islabeya_video ? $islabeya_video : $islabeya_it['id'] . '-1080.webp' ) ); ?>"<?php echo $islabeya_video ? ' data-video' : ''; ?>><?php echo islabeya_harina_img( $islabeya_it['id'], $islabeya_it['alt'], '(min-width: 901px) 780px, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $islabeya_it['titulo'] ); ?></span></a>
					<?php endforeach; ?>
				</div>
				<dialog class="hb-dialog" aria-label="<?php esc_attr_e( 'Cargamento ampliado', 'temaislabeya' ); ?>">
					<img class="hb-dialog__medio" alt="" width="1080" height="1350" hidden>
					<video class="hb-dialog__medio" controls playsinline hidden></video>
					<button type="button" class="islabeya-zoom__close" autofocus aria-label="<?php esc_attr_e( 'Cerrar', 'temaislabeya' ); ?>"><?php islabeya_icon( 'xmark' ); ?></button>
					<button type="button" class="islabeya-zoom__nav islabeya-zoom__nav--prev" data-paso="-1" aria-label="<?php esc_attr_e( 'Anterior', 'temaislabeya' ); ?>"><?php islabeya_icon( 'chevron-left' ); ?></button>
					<button type="button" class="islabeya-zoom__nav islabeya-zoom__nav--next" data-paso="1" aria-label="<?php esc_attr_e( 'Siguiente', 'temaislabeya' ); ?>"><?php islabeya_icon( 'chevron-right' ); ?></button>
					<p class="islabeya-zoom__count" aria-live="polite"></p>
				</dialog>
			</div>
		</section>

		<div class="hb-s">
			<div class="hb-wrap hb-faq">
				<?php get_template_part( 'template-parts/pages/bloque', 'faq', $islabeya_b['faq'] ); ?>
				<div class="hb-cel hb-duda">
					<h3><?php esc_html_e( '¿Otra duda?', 'temaislabeya' ); ?></h3>
					<p><?php esc_html_e( 'Escríbenos y te respondemos sobre tu pedido.', 'temaislabeya' ); ?></p>
					<?php $islabeya_wa_btn( __( 'Consultar por WhatsApp', 'temaislabeya' ) ); ?>
				</div>
			</div>
		</div>

		<section class="hb-cierre" aria-labelledby="cierre-h">
			<?php $islabeya_h2( 'cierre' ); ?>
			<p><?php $islabeya_p( 'cierre' ); ?></p>
			<?php $islabeya_wa_btn( __( 'Consultar por WhatsApp', 'temaislabeya' ) ); ?>
			<p class="hb-cierre__mas"><?php $islabeya_p( 'cierre', 1 ); ?></p>
		</section>

		<div class="hb-fija">
			<span><span class="hb-junto"><b><span data-t><?php echo esc_html( $islabeya_t ); ?></span> t</b> · <span data-usd><?php echo esc_html( $islabeya_usd ); ?></span></span> <span class="hb-junto">≈ <span data-eur><?php echo esc_html( $islabeya_eur ); ?></span></span></span>
			<?php $islabeya_wa_btn( __( 'Consultar', 'temaislabeya' ) ); ?>
		</div>
	</main>
	<?php
}
get_footer();
