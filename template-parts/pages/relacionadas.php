<?php
/**
 * Páginas relacionadas: solo las que están publicadas.
 *
 * @param array $args { data: contenido de la página (o null) }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_items = array();
foreach ( (array) ( $args['data']['relacionadas'] ?? array() ) as $islabeya_slug ) {
	$islabeya_p = islabeya_pe_published( $islabeya_slug );
	if ( $islabeya_p && get_queried_object_id() !== $islabeya_p->ID ) {
		$islabeya_items[] = $islabeya_p;
	}
}
if ( ! $islabeya_items ) {
	return;
}
?>
<section class="islabeya-pe__sec islabeya-pe__related" aria-labelledby="relacionadas-h">
	<h2 id="relacionadas-h"><?php esc_html_e( 'Sigue leyendo', 'temaislabeya' ); ?></h2>
	<ul class="islabeya-pe__cards">
		<?php foreach ( $islabeya_items as $islabeya_p ) : ?>
			<li>
				<a href="<?php echo esc_url( get_permalink( $islabeya_p ) ); ?>"><?php echo esc_html( get_the_title( $islabeya_p ) ); ?></a>
				<?php
				$islabeya_k = (string) get_post_meta( $islabeya_p->ID, ISLABEYA_PE_META, true );
				$islabeya_d = $islabeya_k ? islabeya_pe_load( $islabeya_k ) : null;
				if ( $islabeya_d && islabeya_pe_field( $islabeya_d, 'resumen' ) ) {
					echo '<span>' . esc_html( wp_strip_all_tags( $islabeya_d['resumen'] ) ) . '</span>';
				}
				?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
