<?php
/**
 * Filtro por estado del listado de productos (WP-H2): pestañas con contador. Sustituye a
 * templates/products/listing-status-filter.php de Dokan.
 *
 * @var string   $permalink
 * @var string   $status_class
 * @var object   $post_counts
 * @var int      $instock_counts
 * @var int      $outofstock_counts
 * @var string[] $statuses
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_nonce = wp_create_nonce( 'product_listing_filter' );
$islabeya_tabs  = array(
	'all' => array( __( 'Todos', 'temaislabeya' ), (int) $post_counts->total, $permalink ),
);
foreach ( $statuses as $islabeya_status => $islabeya_label ) {
	if ( ! empty( $post_counts->{$islabeya_status} ) ) {
		$islabeya_tabs[ $islabeya_status ] = array( $islabeya_label, (int) $post_counts->{$islabeya_status}, '' );
	}
}
if ( $instock_counts ) {
	$islabeya_tabs['instock'] = array( __( 'Hay existencias', 'temaislabeya' ), (int) $instock_counts, '' );
}
if ( $outofstock_counts ) {
	$islabeya_tabs['outofstock'] = array( __( 'Sin existencias', 'temaislabeya' ), (int) $outofstock_counts, '' );
}
?>
<nav class="islabeya-prod-tabs" aria-label="<?php esc_attr_e( 'Filtrar productos por estado', 'temaislabeya' ); ?>">
	<ul class="islabeya-prod-tabs__list">
		<?php foreach ( $islabeya_tabs as $islabeya_key => $islabeya_tab ) : ?>
			<?php
			$islabeya_url = $islabeya_tab[2] ? $islabeya_tab[2] : add_query_arg(
				array(
					'post_status'                   => $islabeya_key,
					'_product_listing_filter_nonce' => $islabeya_nonce,
				),
				$permalink
			);
			?>
			<li>
				<a class="islabeya-prod-tabs__link<?php echo $status_class === $islabeya_key ? ' is-active' : ''; ?>" href="<?php echo esc_url( $islabeya_url ); ?>"<?php echo $status_class === $islabeya_key ? ' aria-current="page"' : ''; ?>>
					<?php echo esc_html( $islabeya_tab[0] ); ?>
					<span class="islabeya-prod-tabs__count"><?php echo esc_html( number_format_i18n( $islabeya_tab[1] ) ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
