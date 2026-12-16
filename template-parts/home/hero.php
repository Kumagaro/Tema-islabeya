<?php
/**
 * Portada: carrusel principal (REF: <!-- HERO -->).
 *
 * - 3 huecos del Personalizador; se omite un hueco sin título.
 * - Solo el título de la primera diapositiva es <h1> (RF-204.CA2); el resto, <h2> con el mismo aspecto.
 * - Imágenes: la composición base de la REF para 1, 2 o 3 imágenes recortadas (del Personalizador o del tema),
 *   con etiquetas de precio de los productos.
 * - Campaña activa (islabeya_home_campaign()): sus diapositivas van solas y las normales quedan ocultas
 *   (data-fallback); hero.js las muestra si la campaña vence con la página ya en caché.
 * - Sin JS se ve la primera diapositiva; los puntos y la pausa los muestra hero.js (DV-05).
 *
 * @see RF-204, DV-01, DV-05, T034
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_slides = array();
for ( $islabeya_i = 1; $islabeya_i <= ISLABEYA_HOME_SLIDES; $islabeya_i++ ) {
	$islabeya_title = (string) islabeya_home( "slide_{$islabeya_i}_title" );
	if ( '' === trim( $islabeya_title ) ) {
		continue;
	}
	$islabeya_cat      = (int) islabeya_home( "slide_{$islabeya_i}_cat" );
	$islabeya_products = islabeya_home_products( "slide_{$islabeya_i}_products" );
	// Claves de las imágenes recortadas (la REF usa recortes sin fondo): la del Personalizador o la del tema.
	$islabeya_imgs = array();
	for ( $islabeya_k = 1; $islabeya_k <= 3; $islabeya_k++ ) {
		if ( islabeya_home_image_data( "slide_{$islabeya_i}_img_{$islabeya_k}" ) ) {
			$islabeya_imgs[] = "slide_{$islabeya_i}_img_{$islabeya_k}";
		}
	}
	$islabeya_slides[] = array(
		'imgs'      => $islabeya_imgs,
		'kicker'    => (string) islabeya_home( "slide_{$islabeya_i}_kicker" ),
		'title'     => $islabeya_title,
		'button'    => (string) islabeya_home( "slide_{$islabeya_i}_button" ),
		'url'       => $islabeya_cat && ! is_wp_error( get_term_link( $islabeya_cat, 'product_cat' ) ) ? get_term_link( $islabeya_cat, 'product_cat' ) : wc_get_page_permalink( 'shop' ),
		'bg'        => (string) islabeya_home( "slide_{$islabeya_i}_bg" ),
		'off'       => islabeya_home_max_discount( $islabeya_cat, wp_list_pluck( $islabeya_products, 'id' ) ),
		'free'      => (bool) islabeya_home( "slide_{$islabeya_i}_free" ),
		'products'  => $islabeya_products,
		'label'     => (string) islabeya_home( "slide_{$islabeya_i}_label" ),
		'label_sub' => (string) islabeya_home( "slide_{$islabeya_i}_label_sub" ),
	);
}
$islabeya_camp = islabeya_home_campaign();
if ( ! $islabeya_slides && ! $islabeya_camp ) {
	return;
}
$islabeya_dots = count( $islabeya_camp ? $islabeya_camp : $islabeya_slides );
?>
<section class="islabeya-hero<?php echo $islabeya_camp ? ' islabeya-hero--camp' : ''; ?>" aria-roledescription="<?php esc_attr_e( 'carrusel', 'temaislabeya' ); ?>" aria-label="<?php esc_attr_e( 'Destacados', 'temaislabeya' ); ?>" data-islabeya-hero>
	<?php if ( $islabeya_camp ) : ?>
		<h1 class="islabeya-sr-only" data-ends="<?php echo esc_attr( $islabeya_camp[0]['ends'] ); ?>"><?php esc_html_e( 'Ofertas de Black Friday en IslaBeya', 'temaislabeya' ); ?></h1>
	<?php endif; ?>
	<div class="islabeya-hero__track">
		<?php
		if ( $islabeya_camp ) {
			get_template_part( 'template-parts/home/hero-campaign', null, array( 'slides' => $islabeya_camp ) );
		}
		foreach ( $islabeya_slides as $islabeya_n => $islabeya_s ) :
			$islabeya_tag   = ( 0 === $islabeya_n && ! $islabeya_camp ) ? 'h1' : 'h2';
			$islabeya_count = count( $islabeya_s['imgs'] );
			?>
			<div class="islabeya-hero__slide islabeya-hero__slide--<?php echo esc_attr( $islabeya_s['bg'] ); ?>"<?php echo $islabeya_camp ? ' hidden data-fallback' : ''; ?> role="group" aria-roledescription="<?php esc_attr_e( 'diapositiva', 'temaislabeya' ); ?>"
				<?php /* translators: 1: número de diapositiva, 2: total. */ ?>
				aria-label="<?php echo esc_attr( sprintf( __( '%1$d de %2$d', 'temaislabeya' ), $islabeya_n + 1, count( $islabeya_slides ) ) ); ?>">
				<a class="islabeya-hero__area" href="<?php echo esc_url( $islabeya_s['url'] ); ?>" tabindex="-1" aria-hidden="true"></a>
				<div class="islabeya-hero__inner">
					<div class="islabeya-hero__copy">
						<?php if ( $islabeya_s['kicker'] ) : ?>
							<span class="islabeya-hero__kicker"><?php echo esc_html( $islabeya_s['kicker'] ); ?></span>
						<?php endif; ?>
						<<?php echo esc_html( $islabeya_tag ); ?> class="islabeya-hero__title"><?php echo nl2br( esc_html( $islabeya_s['title'] ) ); ?></<?php echo esc_html( $islabeya_tag ); ?>>
						<?php if ( $islabeya_s['off'] || $islabeya_s['free'] ) : ?>
							<div class="islabeya-hero__chips">
								<?php if ( $islabeya_s['off'] ) : ?>
									<span class="islabeya-hero__chip"><span><?php esc_html_e( 'Hasta', 'temaislabeya' ); ?></span><strong><?php echo esc_html( $islabeya_s['off'] ); ?>% OFF</strong></span>
								<?php endif; ?>
								<?php if ( $islabeya_s['free'] ) : ?>
									<span class="islabeya-hero__chip islabeya-hero__chip--line"><span><?php esc_html_e( 'Envío', 'temaislabeya' ); ?></span><strong><?php esc_html_e( 'Gratis', 'temaislabeya' ); ?></strong></span>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<?php if ( $islabeya_s['button'] ) : ?>
							<a class="islabeya-btn islabeya-hero__cta" href="<?php echo esc_url( $islabeya_s['url'] ); ?>"><?php echo esc_html( $islabeya_s['button'] ); ?><?php islabeya_icon( 'arrow-right' ); ?></a>
						<?php endif; ?>
					</div>
					<?php if ( $islabeya_count ) : ?>
						<div class="islabeya-hero__art islabeya-hero__art--<?php echo esc_attr( $islabeya_count ); ?>" aria-hidden="true">
							<?php
							foreach ( $islabeya_s['imgs'] as $islabeya_key ) {
								// phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress.
								echo islabeya_home_image(
									$islabeya_key,
									array(
										'class'         => 'islabeya-hero__img',
										'alt'           => '',
										'loading'       => ( 0 === $islabeya_n && ! $islabeya_camp ) ? 'eager' : 'lazy',
										'fetchpriority' => ( 0 === $islabeya_n && ! $islabeya_camp ) ? 'high' : 'low',
									)
								);
							}
							if ( $islabeya_s['label'] ) :
								?>
								<?php // Con dos líneas, la REF pone la primera pequeña ("Batería · Panel · Inversor") y la segunda grande ("Kit completo"). ?>
								<span class="islabeya-hero__tag islabeya-hero__tag--end">
									<?php if ( $islabeya_s['label_sub'] ) : ?>
										<span class="islabeya-hero__tag-note"><?php echo esc_html( $islabeya_s['label'] ); ?></span><strong><?php echo esc_html( $islabeya_s['label_sub'] ); ?></strong>
									<?php else : ?>
										<strong><?php echo esc_html( $islabeya_s['label'] ); ?></strong>
									<?php endif; ?>
								</span>
								<?php
							else :
								// Etiquetas de precio: hasta 2 con 2 imágenes; 1 con 3 (como la REF).
								$islabeya_tagged = array_slice( $islabeya_s['products'], 0, 3 === $islabeya_count ? 1 : 2 );
								foreach ( $islabeya_tagged as $islabeya_k => $islabeya_p ) :
									if ( '' === $islabeya_p->get_price() ) {
										continue;
									}
									$islabeya_pos = ( 3 === $islabeya_count || 1 === $islabeya_k ) ? 'end' : 'start';
									?>
									<span class="islabeya-hero__tag islabeya-hero__tag--<?php echo esc_attr( $islabeya_pos ); ?>">
										<?php if ( $islabeya_p->is_on_sale() && ! $islabeya_p->is_type( 'variable' ) ) : ?>
											<del><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $islabeya_p, array( 'price' => $islabeya_p->get_regular_price() ) ) ) ); ?></del>
											<span class="islabeya-hero__tag-note"><?php esc_html_e( 'Con descuento', 'temaislabeya' ); ?></span>
										<?php endif; ?>
										<strong><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $islabeya_p ) ) ); ?></strong>
									</span>
									<?php
								endforeach;
							endif;
							?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endforeach; ?>
	</div>
	<?php if ( $islabeya_dots > 1 ) : ?>
		<div class="islabeya-hero__controls" hidden>
			<?php for ( $islabeya_n = 0; $islabeya_n < $islabeya_dots; $islabeya_n++ ) : ?>
				<?php /* translators: %d: número de diapositiva. */ ?>
				<button type="button" class="islabeya-hero__dot" data-slide="<?php echo esc_attr( $islabeya_n ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Ver banner %d', 'temaislabeya' ), $islabeya_n + 1 ) ); ?>"<?php echo 0 === $islabeya_n ? ' aria-current="true"' : ''; ?>><span></span></button>
			<?php endfor; ?>
			<button type="button" class="islabeya-motion-toggle" aria-label="<?php esc_attr_e( 'Pausar el movimiento', 'temaislabeya' ); ?>">
				<?php islabeya_icon( 'pause', 'islabeya-motion-toggle__pause' ); ?>
				<?php islabeya_icon( 'play', 'islabeya-motion-toggle__play' ); ?>
			</button>
		</div>
	<?php endif; ?>
</section>
