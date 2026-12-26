<?php
/**
 * Cuerpo de una página especial: migas, cabecera (h1, resumen, revisión y firma), aviso a administradores, tabla de
 * contenidos, bloques, fuentes y páginas relacionadas. Sin archivo de contenido (página simple) pinta the_content().
 *
 * @param array $args { variante: guia|guia-entrega|comprar-desde|sobre-nosotros|faq|simple, toc: bool }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_variante = $args['variante'] ?? 'guia';
$islabeya_data     = islabeya_pe_current();
$islabeya_admin    = $islabeya_data && current_user_can( 'edit_pages' );
$islabeya_blocks   = $islabeya_data ? islabeya_pe_blocks( $islabeya_data, $islabeya_admin ) : array();
$islabeya_h1       = $islabeya_data ? $islabeya_data['h1'] : get_the_title();
$islabeya_resumen  = $islabeya_data ? islabeya_pe_field( $islabeya_data, 'resumen' ) : '';
$islabeya_fecha    = $islabeya_data ? islabeya_pe_date( $islabeya_data['revisado'] ) : '';
$islabeya_autor    = $islabeya_data ? islabeya_pe_field( $islabeya_data, 'autor' ) : '';
$islabeya_fuentes  = array();
if ( $islabeya_data ) {
	foreach ( $islabeya_data['fuentes'] as $islabeya_f ) {
		if ( $islabeya_admin || ! islabeya_pe_scan( $islabeya_f ) ) {
			$islabeya_fuentes[] = $islabeya_f;
		}
	}
}
$islabeya_tema  = $islabeya_data ? islabeya_pe_tema( $islabeya_data ) : '';
$islabeya_stats = array();
if ( 'guia-entrega' === $islabeya_variante && function_exists( 'islabeya_disp_provincias' ) ) {
	$islabeya_np = count( islabeya_disp_provincias() );
	foreach ( $islabeya_blocks as $islabeya_b ) {
		if ( 'formas' === ( $islabeya_b['tipo'] ?? '' ) ) {
			$islabeya_nf = count( $islabeya_b['items'] );
		}
	}
	if ( $islabeya_np ) {
		$islabeya_stats[] = array( $islabeya_np, _n( 'provincia', 'provincias', $islabeya_np, 'temaislabeya' ) );
	}
	if ( ! empty( $islabeya_nf ) ) {
		$islabeya_stats[] = array( $islabeya_nf, _n( 'forma de entrega', 'formas de entrega', $islabeya_nf, 'temaislabeya' ) );
	}
}
$islabeya_toc = array();
if ( ! empty( $args['toc'] ) ) {
	foreach ( $islabeya_blocks as $islabeya_b ) {
		if ( ! empty( $islabeya_b['titulo'] ) && 'callout' !== ( $islabeya_b['tipo'] ?? '' ) && false !== ( $islabeya_b['toc'] ?? true ) ) {
			$islabeya_toc[ $islabeya_b['id'] ] = $islabeya_b['titulo'];
		}
	}
	if ( $islabeya_fuentes ) {
		$islabeya_toc['fuentes'] = __( 'Fuentes', 'temaislabeya' );
	}
	if ( count( $islabeya_toc ) < 3 ) {
		$islabeya_toc = array();
	}
}
?>
<main id="primary" class="site-main islabeya-pe islabeya-pe--<?php echo esc_attr( $islabeya_variante ); ?>">
	<div class="islabeya-pe__wrap">
		<nav class="islabeya-pe__crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
			<span aria-hidden="true">›</span>
			<?php $islabeya_gcrumb = islabeya_pe_guides_crumb(); ?>
			<?php if ( $islabeya_gcrumb ) : ?>
				<a href="<?php echo esc_url( $islabeya_gcrumb[1] ); ?>"><?php echo esc_html( $islabeya_gcrumb[0] ); ?></a>
				<span aria-hidden="true">›</span>
			<?php endif; ?>
			<span aria-current="page"><?php echo esc_html( get_the_title() ); ?></span>
		</nav>

		<header class="islabeya-pe__hero<?php echo $islabeya_data && 'guia-entrega' !== $islabeya_variante ? ' has-visual' : ''; ?>">
			<div class="islabeya-pe__hero-txt">
			<h1><?php echo esc_html( $islabeya_h1 ); ?></h1>
			<?php if ( $islabeya_resumen ) : ?>
				<p class="islabeya-pe__lede"><?php echo wp_kses_post( islabeya_pe_text( $islabeya_resumen ) ); ?></p>
			<?php endif; ?>
			<?php if ( $islabeya_fecha || $islabeya_autor ) : ?>
				<p class="islabeya-pe__meta">
					<?php
					if ( $islabeya_fecha ) {
						/* translators: %s: fecha. */
						echo esc_html( sprintf( __( 'Actualizada el %s', 'temaislabeya' ), $islabeya_fecha ) );
					}
					if ( $islabeya_fecha && $islabeya_autor ) {
						echo ' · ';
					}
					if ( $islabeya_autor ) {
						/* translators: %s: autor o firma. */
						echo esc_html( sprintf( __( 'Por %s', 'temaislabeya' ), $islabeya_autor ) );
					}
					?>
				</p>
			<?php endif; ?>
			<?php if ( $islabeya_stats ) : ?>
				<ul class="islabeya-pe__stats">
					<?php foreach ( $islabeya_stats as $islabeya_s ) : ?>
						<li><strong><?php echo esc_html( $islabeya_s[0] ); ?></strong> <?php echo esc_html( $islabeya_s[1] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			</div>
			<?php
			if ( $islabeya_data && 'guia-entrega' !== $islabeya_variante ) {
				get_template_part( 'template-parts/pages/hero-visual', null, array( 'data' => $islabeya_data ) );
			}
			?>
		</header>
		<?php
		if ( 'guia-entrega' === $islabeya_variante ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lectura pública, solo resalta una provincia.
			$islabeya_msel = isset( $_GET['provincia'] ) ? sanitize_title( wp_unslash( $_GET['provincia'] ) ) : '';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG construido y escapado en islabeya_pe_mapa().
			echo '<figure class="islabeya-pe__map">' . islabeya_pe_mapa( $islabeya_msel ) . '<figcaption>' . esc_html__( 'Esquema de las provincias de Cuba. No está a escala.', 'temaislabeya' ) . '</figcaption></figure>';
		}
		?>

		<?php if ( 'indice' === $islabeya_variante ) : ?>
			<?php // Buscador del índice: lo muestra el JS (sin JS no sirve de nada y se queda oculto). ?>
			<div class="islabeya-pe__search" hidden>
				<label for="islabeya-pe-q"><?php esc_html_e( 'Buscar una guía', 'temaislabeya' ); ?></label>
				<input type="search" id="islabeya-pe-q" autocomplete="off" placeholder="<?php esc_attr_e( 'Por ejemplo: provincia, solar, motos', 'temaislabeya' ); ?>">
				<p class="islabeya-pe__search-n" role="status" aria-live="polite"></p>
			</div>
		<?php endif; ?>

		<?php
		if ( $islabeya_admin ) {
			get_template_part( 'template-parts/pages/aviso-admin', null, array( 'data' => $islabeya_data ) );
		}
		if ( 'comprar-desde' === $islabeya_variante ) {
			get_template_part( 'template-parts/pages/paises' );
		}
		?>

		<div class="islabeya-pe__layout<?php echo $islabeya_toc ? ' has-toc' : ''; ?>">
			<?php if ( $islabeya_toc ) : ?>
				<nav class="islabeya-pe__toc" aria-labelledby="islabeya-pe-toc-h">
					<details open>
					<summary class="islabeya-pe__toc-h" id="islabeya-pe-toc-h"><?php esc_html_e( 'En esta página', 'temaislabeya' ); ?></summary>
					<ol>
						<?php foreach ( $islabeya_toc as $islabeya_id => $islabeya_t ) : ?>
							<li><a href="#<?php echo esc_attr( $islabeya_id ); ?>"><?php echo esc_html( wp_strip_all_tags( $islabeya_t ) ); ?></a></li>
						<?php endforeach; ?>
					</ol>
					</details>
				</nav>
			<?php endif; ?>

			<article id="post-<?php the_ID(); ?>" class="islabeya-pe__body">
				<?php
				if ( ! $islabeya_data ) {
					echo '<div class="islabeya-pe__prose">';
					the_content();
					echo '</div>';
				}
				// Sobre nosotros: composición escalonada, una foto cada dos bloques de texto.
				$islabeya_figs = 'sobre-nosotros' === $islabeya_variante && $islabeya_data ? islabeya_pe_fotos( 'sobre-nosotros', 3, 4 ) : array();
				foreach ( $islabeya_blocks as $islabeya_n => $islabeya_b ) {
					$islabeya_gaps = $islabeya_b['_huecos'] ?? array();
					$islabeya_fig  = 'texto' === ( $islabeya_b['tipo'] ?? '' ) && 0 === $islabeya_n % 2 ? array_shift( $islabeya_figs ) : null;
					echo '<div class="islabeya-pe__blk' . ( $islabeya_gaps ? ' is-hueco' : '' ) . ( $islabeya_fig ? ' has-fig' : '' ) . '">';
					if ( $islabeya_gaps ) {
						echo '<p class="islabeya-pe__hueco" role="note"><strong>' . esc_html__( 'Solo administradores: bloque oculto a los visitantes.', 'temaislabeya' ) . '</strong> ' . esc_html( implode( ' · ', $islabeya_gaps ) ) . '</p>';
					}
					get_template_part( 'template-parts/pages/bloque', $islabeya_b['tipo'] ?? 'texto', $islabeya_b );
					if ( $islabeya_fig ) {
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- <img> de islabeya_pe_img().
						echo '<figure class="islabeya-pe__fig">' . islabeya_pe_img( $islabeya_fig, '(min-width: 800px) 320px, 90vw' ) . '<figcaption>' . esc_html( $islabeya_fig['alt'] ) . '</figcaption></figure>';
					}
					echo '</div>';
				}
				if ( $islabeya_fuentes ) :
					?>
					<section class="islabeya-pe__sec islabeya-pe__sources" id="fuentes" aria-labelledby="fuentes-h">
						<h2 id="fuentes-h"><?php esc_html_e( 'Fuentes', 'temaislabeya' ); ?></h2>
						<ul>
							<?php foreach ( $islabeya_fuentes as $islabeya_f ) : ?>
								<li>
									<?php if ( ! empty( $islabeya_f['url'] ) ) : ?>
										<a href="<?php echo esc_url( $islabeya_f['url'] ); ?>" rel="noopener" target="_blank"><?php echo esc_html( wp_strip_all_tags( $islabeya_f['texto'] ) ); ?></a>
									<?php else : ?>
										<?php echo esc_html( wp_strip_all_tags( $islabeya_f['texto'] ) ); ?>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</section>
					<?php
				endif;
				if ( 'guia-entrega' === $islabeya_variante ) {
					get_template_part( 'template-parts/listing/categoria-provincia', null, array( 'pos' => 'guia' ) );
				}
				if ( $islabeya_data && 'indice' !== $islabeya_variante ) {
					get_template_part(
						'template-parts/pages/cta-final',
						null,
						array(
							'tema' => $islabeya_tema,
							'data' => $islabeya_data,
						)
					);
				}
				get_template_part( 'template-parts/pages/relacionadas', null, array( 'data' => $islabeya_data ) );
				if ( $islabeya_gcrumb ) {
					echo '<p class="islabeya-pe__all"><a href="' . esc_url( $islabeya_gcrumb[1] ) . '">' . esc_html__( 'Todas las guías', 'temaislabeya' ) . '</a></p>';
				}
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML escapado en islabeya_pe_creditos().
				echo islabeya_pe_creditos();
				?>
			</article>
		</div>
	</div>
</main>
