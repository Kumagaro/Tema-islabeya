<?php
/**
 * Selector de país de «Comprar para Cuba desde…»: enlaces a las páginas hermanas ya publicadas (la actual marcada).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_items = array();
foreach ( islabeya_pe_keys() as $islabeya_k ) {
	$islabeya_d = islabeya_pe_load( $islabeya_k );
	$islabeya_p = $islabeya_d && 'comprar-desde' === $islabeya_d['tipo'] ? islabeya_pe_published( $islabeya_d['slug'] ) : null;
	if ( $islabeya_p ) {
		$islabeya_items[] = array( get_permalink( $islabeya_p ), $islabeya_d['pais'] ?? $islabeya_d['titulo'], get_queried_object_id() === $islabeya_p->ID );
	}
}
if ( count( $islabeya_items ) < 2 ) {
	return;
}
?>
<nav class="islabeya-pe__paises" aria-label="<?php esc_attr_e( 'Comprar desde otro país', 'temaislabeya' ); ?>">
	<?php foreach ( $islabeya_items as $islabeya_i ) : ?>
		<a href="<?php echo esc_url( $islabeya_i[0] ); ?>"<?php echo $islabeya_i[2] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $islabeya_i[1] ); ?></a>
	<?php endforeach; ?>
</nav>
