<?php
/**
 * Portada: los tres banners fijos del carrusel principal (diseño aprobado: docs/maquetas/banners-interactivos.html).
 * Se cambian aquí, en el código; nombre, precio y enlace de cada moto salen de su producto de WooCommerce.
 *
 * Args: 'camp' (bool): hay campaña y van ocultos de reserva (hero.js los muestra si vence con la página en caché).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// ID del producto y, si no está, sus slugs ("a|b"). Una moto sin publicar no se ofrece.
$islabeya_models = array(
	array( 'R180', 11129, 'moto-torvan-raptor-180cc-fibra-de-carbono|moto-torvan-raptor-180cc', 'torvan-raptor-180-fc', 516, 643 ),
	array( 'Tunder', 11128, 'moto-torvan-tunder-180cc-fibra-de-carbono|moto-torvan-tunder-180cc', 'torvan-tunder-180-fc', 480, 648 ),
	array( 'Zielo', 11836, 'moto-electrica-torvan-zielo|moto-torvan-zielo', 'torvan-zielo', 480, 543 ),
);
$islabeya_motos  = array();
$islabeya_free   = true;
foreach ( $islabeya_models as list( $islabeya_short, $islabeya_id, $islabeya_slugs, $islabeya_file, $islabeya_w, $islabeya_h ) ) {
	$islabeya_found = islabeya_home_slug_products( $islabeya_id, $islabeya_slugs );
	if ( ! $islabeya_found || '' === $islabeya_found[0]->get_price() ) {
		continue;
	}
	$islabeya_p     = $islabeya_found[0];
	$islabeya_from  = $islabeya_p->is_type( 'variable' ) && $islabeya_p->get_variation_price( 'min' ) !== $islabeya_p->get_variation_price( 'max' );
	$islabeya_value = $islabeya_p->is_type( 'variable' ) ? $islabeya_p->get_variation_price( 'min', true ) : wc_get_price_to_display( $islabeya_p );
	// «Envío gratis» solo si lo es en todas.
	$islabeya_free    = $islabeya_free && islabeya_delivery_info( $islabeya_p )['free_pill'];
	$islabeya_motos[] = array(
		'short' => $islabeya_short,
		'ghost' => 'Tunder' === $islabeya_short ? 'T180' : mb_strtoupper( $islabeya_short ),
		'name'  => $islabeya_p->get_name(),
		'url'   => $islabeya_p->get_permalink(),
		'label' => $islabeya_from ? __( 'Desde', 'temaislabeya' ) : __( 'Precio', 'temaislabeya' ),
		// Corto, como la maqueta: sin «.00» ni el código de la moneda detrás del símbolo.
		'price' => preg_replace( '/[.,]00(?!\d)|\s*EUR$/u', '', html_entity_decode( wp_strip_all_tags( wc_price( $islabeya_value ) ), ENT_QUOTES, 'UTF-8' ) ),
		'img'   => get_template_directory_uri() . "/assets/img/home/{$islabeya_file}.webp",
		'w'     => $islabeya_w,
		'h'     => $islabeya_h,
	);
}

$islabeya_img       = get_template_directory_uri() . '/assets/img/home/';
$islabeya_electric  = get_term_by( 'slug', 'electricas', 'product_cat' );
$islabeya_electric  = $islabeya_electric ? get_term_link( $islabeya_electric ) : wc_get_page_permalink( 'shop' );
$islabeya_kit       = islabeya_home_armador_url();
$islabeya_solar_cat = get_term_by( 'slug', 'kits-solares', 'product_cat' );
if ( ! $islabeya_kit ) {
	$islabeya_kit = $islabeya_solar_cat ? get_term_link( $islabeya_solar_cat ) : wc_get_page_permalink( 'shop' );
}
$islabeya_total = $islabeya_motos ? 3 : 2;
$islabeya_n     = 0;
$islabeya_open  = static function () use ( &$islabeya_n, $islabeya_total, $args ) {
	++$islabeya_n;
	printf(
		'<div class="islabeya-hero__slide"%s role="group" aria-roledescription="%s" aria-label="%s">',
		empty( $args['camp'] ) ? '' : ' hidden data-fallback',
		esc_attr__( 'diapositiva', 'temaislabeya' ),
		/* translators: 1: número de diapositiva, 2: total. */
		esc_attr( sprintf( __( '%1$d de %2$d', 'temaislabeya' ), $islabeya_n, $islabeya_total ) )
	);
};
// Un solo h1: el primer título, salvo con campaña (lo lleva la campaña).
$islabeya_tag = static function () use ( &$islabeya_n, $args ) {
	return 1 === $islabeya_n && empty( $args['camp'] ) ? 'h1' : 'h2';
};
// El primer banner es la imagen principal de la página; los demás esperan.
$islabeya_load = static function () use ( &$islabeya_n, $args ) {
	echo 1 === $islabeya_n && empty( $args['camp'] ) ? 'fetchpriority="high"' : 'loading="lazy"';
};
?>
<?php if ( $islabeya_motos ) : ?>
	<?php
	$islabeya_open();
	$islabeya_first = $islabeya_motos[0];
	?>
		<div class="islabeya-bn islabeya-bn--motos" data-bn-motos>
			<img class="islabeya-bn__logo" src="<?php echo esc_url( $islabeya_img . 'marca-torvan.svg' ); ?>" alt="Torvan" width="1909" height="359">
			<<?php echo esc_html( $islabeya_tag() ); ?> class="islabeya-bn__t"><?php echo $islabeya_free ? esc_html__( 'Envío', 'temaislabeya' ) . '<br>' . esc_html__( 'gratis', 'temaislabeya' ) : esc_html__( 'Motos', 'temaislabeya' ) . '<br>Torvan'; ?></<?php echo esc_html( $islabeya_tag() ); ?>>
			<span class="islabeya-bn__ghost" aria-hidden="true"><?php echo esc_html( $islabeya_first['ghost'] ); ?></span>
			<span class="islabeya-bn__floor" aria-hidden="true"></span>
			<img class="islabeya-bn__moto" src="<?php echo esc_url( $islabeya_first['img'] ); ?>" alt="<?php echo esc_attr( $islabeya_first['name'] ); ?>" width="<?php echo (int) $islabeya_first['w']; ?>" height="<?php echo (int) $islabeya_first['h']; ?>" <?php $islabeya_load(); ?>>
			<div class="islabeya-bn__chips" role="group" aria-label="<?php esc_attr_e( 'Modelo', 'temaislabeya' ); ?>">
				<?php foreach ( $islabeya_motos as $islabeya_k => $islabeya_m ) : ?>
					<button type="button" aria-pressed="<?php echo 0 === $islabeya_k ? 'true' : 'false'; ?>" data-moto="<?php echo esc_attr( wp_json_encode( $islabeya_m ) ); ?>"><?php echo esc_html( $islabeya_m['short'] ); ?></button>
				<?php endforeach; ?>
			</div>
			<p class="islabeya-bn__price" aria-live="polite"><span><?php echo esc_html( $islabeya_first['label'] ); ?></span><b><?php echo esc_html( $islabeya_first['price'] ); ?></b></p>
			<a class="islabeya-bn__cta" href="<?php echo esc_url( $islabeya_first['url'] ); ?>"><?php esc_html_e( 'Ver esta moto', 'temaislabeya' ); ?><i aria-hidden="true">→</i></a>
		</div>
	</div>
<?php endif; ?>
<?php $islabeya_open(); ?>
	<div class="islabeya-bn islabeya-bn--solar" data-bn-solar data-on="<?php esc_attr_e( 'Apagón: tu batería sigue dando corriente.', 'temaislabeya' ); ?>" data-off="<?php esc_attr_e( 'De día, el panel carga tu batería.', 'temaislabeya' ); ?>">
		<img class="islabeya-bn__logo" src="<?php echo esc_url( $islabeya_img . 'marca-sako.svg' ); ?>" alt="Sako" width="1883" height="805" loading="lazy">
		<<?php echo esc_html( $islabeya_tag() ); ?> class="islabeya-bn__t"><?php esc_html_e( 'Se va la luz.', 'temaislabeya' ); ?> <em><?php esc_html_e( 'La tuya no.', 'temaislabeya' ); ?></em></<?php echo esc_html( $islabeya_tag() ); ?>>
		<span class="islabeya-bn__sun" aria-hidden="true"></span>
		<span class="islabeya-bn__dark" aria-hidden="true"></span>
		<div class="islabeya-bn__kit">
			<img class="islabeya-bn__panel" src="<?php echo esc_url( $islabeya_img . 'panel-solar.webp' ); ?>" alt="<?php esc_attr_e( 'Panel solar', 'temaislabeya' ); ?>" width="264" height="372" <?php $islabeya_load(); ?>>
			<img class="islabeya-bn__inv" src="<?php echo esc_url( $islabeya_img . 'inversor-hibrido.webp' ); ?>" alt="<?php esc_attr_e( 'Inversor', 'temaislabeya' ); ?>" width="480" height="657" <?php $islabeya_load(); ?>>
			<img class="islabeya-bn__bat" src="<?php echo esc_url( $islabeya_img . 'bateria-lifepo4.webp' ); ?>" alt="<?php esc_attr_e( 'Batería', 'temaislabeya' ); ?>" width="455" height="732" <?php $islabeya_load(); ?>>
		</div>
		<p class="islabeya-bn__status" aria-live="polite"><?php esc_html_e( 'De día, el panel carga tu batería.', 'temaislabeya' ); ?></p>
		<a class="islabeya-bn__cta" href="<?php echo esc_url( $islabeya_kit ); ?>"><?php esc_html_e( 'Armar mi kit', 'temaislabeya' ); ?><i aria-hidden="true">→</i></a>
	</div>
</div>
<?php $islabeya_open(); ?>
	<div class="islabeya-bn islabeya-bn--electric">
		<img class="islabeya-bn__logo" src="<?php echo esc_url( $islabeya_img . 'marca-torvan.svg' ); ?>" alt="Torvan" width="1909" height="359" loading="lazy">
		<<?php echo esc_html( $islabeya_tag() ); ?> class="islabeya-bn__t"><?php esc_html_e( 'Olvida la', 'temaislabeya' ); ?><br><?php esc_html_e( 'gasolina', 'temaislabeya' ); ?></<?php echo esc_html( $islabeya_tag() ); ?>>
		<span class="islabeya-bn__disc" aria-hidden="true"></span>
		<div class="islabeya-bn__luz">
			<img src="<?php echo esc_url( $islabeya_img . 'torvan-volt.webp' ); ?>" alt="<?php esc_attr_e( 'Torvan Volt eléctrica', 'temaislabeya' ); ?>" width="480" height="475" <?php $islabeya_load(); ?>>
			<span class="islabeya-bn__halo" aria-hidden="true"></span>
		</div>
		<p class="islabeya-bn__status"><?php esc_html_e( 'Sin ruido y sin colas.', 'temaislabeya' ); ?></p>
		<a class="islabeya-bn__cta" href="<?php echo esc_url( $islabeya_electric ); ?>" data-bn-electric><?php esc_html_e( 'Ver eléctricas', 'temaislabeya' ); ?><i aria-hidden="true">→</i></a>
	</div>
</div>
