<?php
/**
 * Pestañas de los documentos legales (REF: role="tablist" "Documentos legales"). Son enlaces a las tres páginas
 * (RF-221.CA2), así que funcionan sin JS; la actual lleva aria-current. Solo salen en esas tres páginas.
 *
 * @see RF-221, T040
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_tabs = array(
	'terms'   => __( 'Términos', 'temaislabeya' ),
	'privacy' => __( 'Privacidad', 'temaislabeya' ),
	'returns' => __( 'Devoluciones', 'temaislabeya' ),
);
$islabeya_here = untrailingslashit( (string) get_permalink() );
$islabeya_on   = '';
foreach ( array_keys( $islabeya_tabs ) as $islabeya_key ) {
	if ( untrailingslashit( islabeya_url( $islabeya_key ) ) === $islabeya_here ) {
		$islabeya_on = $islabeya_key;
	}
}
if ( ! $islabeya_on ) {
	return;
}
?>
<nav class="islabeya-legal__tabs" aria-label="<?php esc_attr_e( 'Documentos legales', 'temaislabeya' ); ?>">
	<?php foreach ( $islabeya_tabs as $islabeya_key => $islabeya_label ) : ?>
		<a class="islabeya-legal__tab" href="<?php echo esc_url( islabeya_url( $islabeya_key ) ); ?>"<?php echo $islabeya_key === $islabeya_on ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $islabeya_label ); ?></a>
	<?php endforeach; ?>
</nav>
