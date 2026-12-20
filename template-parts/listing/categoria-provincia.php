<?php
/**
 * Bloques de «comprar categoría en provincia» (inc/categoria-provincia.php).
 *
 * @param array $args { pos: top|bottom|guia }
 *   top    — datos reales sobre el listado (productos, tiendas, formas de entrega).
 *   bottom — en la combinación: texto del dueño, preguntas y otras provincias; en la categoría: «Ver disponibles en tu
 *            provincia» (solo combinaciones indexables).
 *   guia   — en la guía de entrega: enlaces a las combinaciones indexables.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_pos = $args['pos'] ?? 'top';
$islabeya_cp  = islabeya_cp_ctx();

if ( 'guia' === $islabeya_pos ) {
	$islabeya_combos = array_slice( islabeya_cp_combos(), 0, 30 );
	if ( ! $islabeya_combos ) {
		return;
	}
	?>
	<section class="islabeya-pe__sec" aria-labelledby="islabeya-cp-guia-h">
		<h2 id="islabeya-cp-guia-h"><?php esc_html_e( 'Compra por categoría y provincia', 'temaislabeya' ); ?></h2>
		<ul class="islabeya-pe__cards">
			<?php foreach ( $islabeya_combos as $islabeya_c ) : ?>
				<li>
					<a href="<?php echo esc_url( $islabeya_c['url'] ); ?>">
						<?php
						/* translators: 1: categoría, 2: provincia. */
						echo esc_html( sprintf( __( '%1$s en %2$s', 'temaislabeya' ), $islabeya_c['cat']->name, $islabeya_c['prov_name'] ) );
						?>
					</a>
					<?php /* translators: %d: productos. */ ?>
					<span><?php echo esc_html( sprintf( _n( '%d producto', '%d productos', $islabeya_c['n'], 'temaislabeya' ), $islabeya_c['n'] ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
	return;
}

if ( ! $islabeya_cp ) {
	// Ficha de categoría: «Ver disponibles en tu provincia».
	$islabeya_term = 'bottom' === $islabeya_pos && is_tax( 'product_cat' ) && ! is_paged() ? get_queried_object() : null;
	if ( ! $islabeya_term instanceof WP_Term ) {
		return;
	}
	$islabeya_links = array_filter( islabeya_cp_combos(), static fn( $c ) => $c['cat']->term_id === $islabeya_term->term_id );
	if ( ! $islabeya_links ) {
		return;
	}
	?>
	<nav class="islabeya-cp islabeya-cp--links" aria-labelledby="islabeya-cp-prov-h">
		<h2 class="islabeya-cp__h" id="islabeya-cp-prov-h"><?php esc_html_e( 'Ver disponibles en tu provincia', 'temaislabeya' ); ?></h2>
		<ul class="islabeya-cp__chips">
			<?php foreach ( $islabeya_links as $islabeya_c ) : ?>
				<li><a href="<?php echo esc_url( $islabeya_c['url'] ); ?>"><?php echo esc_html( sprintf( '%s (%s)', $islabeya_c['prov_name'], number_format_i18n( $islabeya_c['n'] ) ) ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<?php
	return;
}

$islabeya_cat   = $islabeya_cp['cat'];
$islabeya_prov  = $islabeya_cp['prov'];
$islabeya_n     = $islabeya_cp['stats']['n'];
$islabeya_forms = $islabeya_n ? islabeya_cp_forms( $islabeya_cat->term_id, $islabeya_prov->slug ) : array();

if ( 'top' === $islabeya_pos ) {
	$islabeya_lines = $islabeya_forms ? islabeya_cp_form_lines( $islabeya_forms, $islabeya_prov->name ) : array();
	$islabeya_guia  = islabeya_pe_published( 'entrega-por-provincias' );
	?>
	<section class="islabeya-cp" aria-labelledby="islabeya-cp-h">
		<p class="islabeya-cp__h islabeya-cp__kicker" id="islabeya-cp-h">
			<?php
			/* translators: 1: categoría, 2: provincia. */
			echo esc_html( sprintf( __( '%1$s con entrega en %2$s', 'temaislabeya' ), $islabeya_cat->name, $islabeya_prov->name ) );
			?>
		</p>
		<p class="islabeya-cp__lead">
			<?php
			if ( $islabeya_n ) {
				/* translators: %d: productos. */
				$islabeya_prods = sprintf( _n( '%d producto', '%d productos', $islabeya_n, 'temaislabeya' ), $islabeya_n );
				/* translators: %d: tiendas. */
				$islabeya_tiendas = sprintf( _n( '%d tienda', '%d tiendas', $islabeya_cp['stats']['stores'], 'temaislabeya' ), $islabeya_cp['stats']['stores'] );
				echo wp_kses(
					sprintf(
						/* translators: 1: productos, 2: tiendas, 3: provincia. */
						__( 'Ahora mismo hay %1$s de %2$s con entrega en %3$s.', 'temaislabeya' ),
						'<strong>' . esc_html( $islabeya_prods ) . '</strong>',
						'<strong>' . esc_html( $islabeya_tiendas ) . '</strong>',
						esc_html( $islabeya_prov->name )
					),
					array( 'strong' => array() )
				);
			} else {
				/* translators: 1: categoría, 2: provincia. */
				echo esc_html( sprintf( __( 'Todavía no hay productos de %1$s con entrega en %2$s.', 'temaislabeya' ), $islabeya_cat->name, $islabeya_prov->name ) );
			}
			?>
		</p>
		<?php if ( $islabeya_lines ) : ?>
			<ul class="islabeya-cp__forms">
				<?php foreach ( $islabeya_lines as $islabeya_l ) : ?>
					<li><?php echo esc_html( $islabeya_l ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $islabeya_cp['stats']['consulta'] ) : ?>
			<p class="islabeya-cp__note">
				<?php
				/* translators: %d: piezas. */
				echo esc_html( sprintf( _n( 'Además, %d pieza de esta categoría se consulta por WhatsApp y no entra en este listado.', 'Además, %d piezas de esta categoría se consultan por WhatsApp y no entran en este listado.', $islabeya_cp['stats']['consulta'], 'temaislabeya' ), $islabeya_cp['stats']['consulta'] ) );
				?>
			</p>
		<?php endif; ?>
		<p class="islabeya-cp__more">
			<a href="<?php echo esc_url( get_term_link( $islabeya_cat ) ); ?>">
				<?php
				/* translators: %s: categoría. */
				echo esc_html( sprintf( __( 'Ver toda la categoría %s', 'temaislabeya' ), $islabeya_cat->name ) );
				?>
			</a>
			<?php if ( $islabeya_guia ) : ?>
				<a href="<?php echo esc_url( get_permalink( $islabeya_guia ) ); ?>"><?php esc_html_e( 'Cómo funciona la entrega por provincias', 'temaislabeya' ); ?></a>
			<?php endif; ?>
		</p>
	</section>
	<?php
	return;
}

// Parte inferior de la combinación.
$islabeya_text = islabeya_cp_text( $islabeya_cat, $islabeya_prov );
$islabeya_faq  = array();
if ( $islabeya_forms && $islabeya_forms['total'] ) {
	$islabeya_dom = $islabeya_forms['gratis'] + $islabeya_forms['domicilio'];
	if ( $islabeya_dom ) {
		/* translators: 1: categoría, 2: provincia. */
		$islabeya_faq[ sprintf( __( '¿Llevan %1$s a domicilio en %2$s?', 'temaislabeya' ), $islabeya_cat->name, $islabeya_prov->name ) ] = sprintf(
			/* translators: 1: productos a domicilio, 2: total, 3: provincia. */
			__( '%1$d de los %2$d productos de esta página se pueden recibir a domicilio en %3$s. En cada ficha verás cómo se entrega ese producto.', 'temaislabeya' ),
			$islabeya_dom,
			$islabeya_forms['total'],
			$islabeya_prov->name
		);
	}
	if ( $islabeya_forms['recogida'] ) {
		/* translators: 1: categoría, 2: provincia. */
		$islabeya_faq[ sprintf( __( '¿Puedo recoger %1$s en %2$s?', 'temaislabeya' ), $islabeya_cat->name, $islabeya_prov->name ) ] = sprintf(
			/* translators: 1: productos, 2: provincia. */
			__( 'Sí: %1$d productos tienen recogida en tienda en %2$s. La dirección de la tienda aparece en la ficha del producto.', 'temaislabeya' ),
			$islabeya_forms['recogida'],
			$islabeya_prov->name
		);
	}
	/* translators: 1: categoría, 2: provincia. */
	$islabeya_faq[ sprintf( __( '¿Cuántas tiendas tienen %1$s para %2$s?', 'temaislabeya' ), $islabeya_cat->name, $islabeya_prov->name ) ] = sprintf(
		/* translators: 1: tiendas, 2: productos. */
		__( 'Ahora mismo, %1$d con %2$d productos.', 'temaislabeya' ),
		$islabeya_cp['stats']['stores'],
		$islabeya_n
	);
}
if ( count( $islabeya_faq ) < 2 ) {
	$islabeya_faq = array();
}
$islabeya_otras = array();
foreach ( islabeya_cp_matrix()[ $islabeya_cat->term_id ]['prov'] ?? array() as $islabeya_slug => $islabeya_s ) {
	$islabeya_name = islabeya_disp_provincias()[ $islabeya_slug ] ?? '';
	if ( $islabeya_name && $islabeya_slug !== $islabeya_prov->slug && $islabeya_s['n'] > 0 ) {
		$islabeya_otras[ $islabeya_name ] = array( islabeya_cp_url( $islabeya_cat->slug, $islabeya_slug ), $islabeya_s['n'] );
	}
}
ksort( $islabeya_otras );
if ( ! $islabeya_text && ! $islabeya_faq && ! $islabeya_otras ) {
	return;
}
?>
<section class="islabeya-cp islabeya-cp--bottom" aria-label="<?php esc_attr_e( 'Más información', 'temaislabeya' ); ?>">
	<?php foreach ( $islabeya_text as $islabeya_t ) : ?>
		<p><?php echo esc_html( $islabeya_t ); ?></p>
	<?php endforeach; ?>
	<?php if ( $islabeya_faq ) : ?>
		<h2 class="islabeya-cp__h"><?php esc_html_e( 'Preguntas frecuentes', 'temaislabeya' ); ?></h2>
		<?php foreach ( $islabeya_faq as $islabeya_q => $islabeya_a ) : ?>
			<details class="islabeya-cp__faq">
				<summary><?php echo esc_html( $islabeya_q ); ?></summary>
				<p><?php echo esc_html( $islabeya_a ); ?></p>
			</details>
		<?php endforeach; ?>
	<?php endif; ?>
	<?php if ( $islabeya_otras ) : ?>
		<h2 class="islabeya-cp__h" id="islabeya-cp-otras-h"><?php esc_html_e( 'También en otras provincias', 'temaislabeya' ); ?></h2>
		<ul class="islabeya-cp__chips" aria-labelledby="islabeya-cp-otras-h">
			<?php foreach ( $islabeya_otras as $islabeya_name => $islabeya_o ) : ?>
				<li><a href="<?php echo esc_url( $islabeya_o[0] ); ?>"><?php echo esc_html( sprintf( '%s (%s)', $islabeya_name, number_format_i18n( $islabeya_o[1] ) ) ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
