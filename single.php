<?php
/**
 * Entrada (WP-E): formato de lectura de las páginas legales, con migas, fecha y miniatura. Sin autor ni comentarios.
 *
 * @see docs/pasos-wpe-respaldo.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();

$islabeya_blog_id = (int) get_option( 'page_for_posts' );
while ( have_posts() ) :
	the_post();
	?>
	<main class="islabeya-legal islabeya-fb-single">
		<nav class="islabeya-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
			<?php if ( $islabeya_blog_id ) : ?>
				<span aria-hidden="true">›</span>
				<a href="<?php echo esc_url( get_permalink( $islabeya_blog_id ) ); ?>"><?php echo esc_html( get_the_title( $islabeya_blog_id ) ); ?></a>
			<?php endif; ?>
			<span aria-hidden="true">›</span>
			<span class="islabeya-crumbs__current" aria-current="page"><?php the_title(); ?></span>
		</nav>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'islabeya-doc' ); ?>>
			<h1><?php the_title(); ?></h1>
			<time class="islabeya-fb__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'large', array( 'class' => 'islabeya-fb__hero' ) ); ?>
			<?php endif; ?>
			<?php
			the_content();
			wp_link_pages();
			?>
		</article>
	</main>
	<?php
endwhile;

get_footer();
