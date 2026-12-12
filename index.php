<?php
/**
 * Respaldo de WordPress (WP-E): blog, archivos de entradas (categoría, etiqueta, fecha) y búsqueda sin tipo.
 * Cabecera como la de los listados, tarjetas sencillas de entrada, paginación y estado vacío. Sin autores.
 * La búsqueda de productos, el autor y los adjuntos no llegan aquí (WooCommerce, inc/fallbacks.php).
 *
 * @see docs/pasos-wpe-respaldo.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();

$islabeya_blog_id = (int) get_option( 'page_for_posts' );
if ( is_search() ) {
	/* translators: %s: texto buscado. */
	$islabeya_title = sprintf( __( 'Resultados para “%s”', 'temaislabeya' ), get_search_query( false ) );
	$islabeya_crumb = __( 'Búsqueda', 'temaislabeya' );
} elseif ( is_home() ) {
	$islabeya_title = $islabeya_blog_id ? get_the_title( $islabeya_blog_id ) : __( 'Novedades', 'temaislabeya' );
	$islabeya_crumb = $islabeya_title;
} else {
	$islabeya_title = wp_strip_all_tags( get_the_archive_title() );
	$islabeya_crumb = $islabeya_title;
}
$islabeya_products = add_query_arg(
	array(
		's'         => get_search_query( false ),
		'post_type' => 'product',
	),
	home_url( '/' )
);
?>
<main class="islabeya-listing islabeya-fb">
	<header class="islabeya-fb__head">
		<nav class="islabeya-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
			<span aria-hidden="true">›</span>
			<span class="islabeya-crumbs__current" aria-current="page"><?php echo esc_html( $islabeya_crumb ); ?></span>
		</nav>
		<h1 class="islabeya-fb__title"><?php echo esc_html( $islabeya_title ); ?></h1>
	</header>

	<?php if ( have_posts() ) : ?>
		<?php if ( is_search() ) : ?>
			<p class="islabeya-fb__tip">
				<?php esc_html_e( '¿Buscas un producto?', 'temaislabeya' ); ?>
				<a href="<?php echo esc_url( $islabeya_products ); ?>"><?php esc_html_e( 'Búscalo en el catálogo', 'temaislabeya' ); ?></a>
			</p>
		<?php endif; ?>
		<div class="islabeya-fb__grid">
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'islabeya-fb__card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="islabeya-fb__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php the_post_thumbnail( 'medium_large', array( 'alt' => '' ) ); ?>
						</a>
					<?php endif; ?>
					<div class="islabeya-fb__body">
						<h2 class="islabeya-fb__card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<?php if ( 'post' === get_post_type() ) : ?>
							<time class="islabeya-fb__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<?php endif; ?>
						<p class="islabeya-fb__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 28 ) ); ?></p>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php
		$islabeya_pages = paginate_links( array( 'type' => 'list' ) );
		if ( $islabeya_pages ) :
			// La clase woocommerce-pagination reutiliza la paginación de listing.css.
			?>
			<nav class="woocommerce-pagination" aria-label="<?php esc_attr_e( 'Paginación', 'temaislabeya' ); ?>"><?php echo $islabeya_pages; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WordPress. ?></nav>
		<?php endif; ?>
	<?php elseif ( is_search() ) : ?>
		<?php
		get_template_part(
			'template-parts/listing/empty',
			null,
			array(
				'title' => __( 'No encontramos resultados', 'temaislabeya' ),
				'text'  => __( 'Revisa la ortografía o prueba con palabras más generales. Si buscas un producto, mira en el catálogo.', 'temaislabeya' ),
				'cta'   => __( 'Buscar en el catálogo', 'temaislabeya' ),
				'url'   => $islabeya_products,
			)
		);
		?>
	<?php else : ?>
		<?php
		get_template_part(
			'template-parts/listing/empty',
			null,
			array(
				'title' => __( 'Aún no hay entradas', 'temaislabeya' ),
				'text'  => __( 'Cuando publiquemos novedades las verás aquí.', 'temaislabeya' ),
			)
		);
		?>
	<?php endif; ?>
</main>
<?php
get_footer();
