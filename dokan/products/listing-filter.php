<?php
/**
 * Filtros y buscador del listado de productos (WP-H2): un único formulario GET con etiquetas visibles y los
 * desplegables del tema. Mantiene los nombres y el nonce que lee products-listing.php de Dokan
 * (`product_search_name`, `date`, `product_cat`, `product_type`, `product_brand`, `post_status`).
 *
 * @var int|string           $product_cat
 * @var int|string           $product_brand
 * @var array<string,string> $product_types
 * @var string               $product_search_name
 * @var string|int           $date
 * @var string               $product_type
 * @var string               $filter_by_other
 * @var string               $post_status
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Plantilla de Dokan: conserva sus acciones y filtros.

$islabeya_has_filters = ( '' !== (string) $product_search_name ) || $date || $product_type || ( $product_cat && -1 !== (int) $product_cat ) || ( $product_brand && -1 !== (int) $product_brand );

/**
 * Desplegable de categorías o marcas con el componente del tema (mismos argumentos y filtros que Dokan).
 *
 * @param string $taxonomy Taxonomía.
 * @param int    $selected Término elegido (-1 = ninguno).
 * @param string $none     Texto de «ninguno».
 * @param string $filter   Filtro de Dokan con los argumentos.
 * @return string
 */
$islabeya_dropdown = static function ( $taxonomy, $selected, $none, $filter ) {
	return islabeya_prod_enhance_select(
		wp_dropdown_categories(
			apply_filters(
				$filter,
				array(
					'show_option_none' => $none,
					'hierarchical'     => 1,
					'hide_empty'       => 0,
					'name'             => $taxonomy,
					'id'               => $taxonomy,
					'taxonomy'         => $taxonomy,
					'orderby'          => 'name',
					'order'            => 'ASC',
					'title_li'         => '',
					'class'            => 'islabeya-field',
					'exclude'          => '',
					'selected'         => $selected,
					'echo'             => 0,
				)
			)
		)
	);
};

do_action( 'dokan_product_listing_filter_before_form' );
?>
<form class="islabeya-prod-filter" method="get" action="<?php echo esc_url( dokan_get_navigation_url( 'products' ) ); ?>" role="search" aria-label="<?php esc_attr_e( 'Buscar y filtrar productos', 'temaislabeya' ); ?>">
	<?php do_action( 'dokan_product_listing_filter_from_start', array() ); ?>

	<div class="islabeya-prod-filter__field islabeya-prod-filter__field--search">
		<label class="islabeya-label" for="product_search_name"><?php esc_html_e( 'Buscar', 'temaislabeya' ); ?></label>
		<input type="search" class="islabeya-field" id="product_search_name" name="product_search_name" value="<?php echo esc_attr( $product_search_name ); ?>" placeholder="<?php esc_attr_e( 'Nombre, referencia o código', 'temaislabeya' ); ?>" autocomplete="off">
	</div>

	<?php
	ob_start();
	dokan_product_listing_filter_months_dropdown( dokan_get_current_user_id() );
	$islabeya_months = islabeya_prod_enhance_select( ob_get_clean() );
	?>
	<?php if ( $islabeya_months ) : ?>
		<div class="islabeya-prod-filter__field">
			<label class="islabeya-label" for="filter-by-date"><?php esc_html_e( 'Fecha', 'temaislabeya' ); ?></label>
			<?php echo $islabeya_months; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de WordPress y Dokan. ?>
		</div>
	<?php endif; ?>

	<div class="islabeya-prod-filter__field">
		<label class="islabeya-label" for="product_cat"><?php esc_html_e( 'Categoría', 'temaislabeya' ); ?></label>
		<?php echo $islabeya_dropdown( 'product_cat', $product_cat, __( '- Select a category -', 'dokan-lite' ), 'dokan_product_cat_dropdown_args' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.I18n.TextDomainMismatch -- HTML de WordPress; texto de Dokan (lo traduce inc/dokan-products.php). ?>
	</div>

	<?php if ( taxonomy_exists( 'product_brand' ) ) : ?>
		<div class="islabeya-prod-filter__field">
			<label class="islabeya-label" for="product_brand"><?php esc_html_e( 'Marca', 'temaislabeya' ); ?></label>
			<?php echo $islabeya_dropdown( 'product_brand', $product_brand, __( '- Select a brand -', 'dokan-lite' ), 'dokan_product_brand_dropdown_args' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.WP.I18n.TextDomainMismatch -- HTML de WordPress; texto de Dokan (lo traduce inc/dokan-products.php). ?>
		</div>
	<?php endif; ?>

	<?php if ( is_array( $product_types ) && count( $product_types ) > 1 ) : ?>
		<div class="islabeya-prod-filter__field">
			<label class="islabeya-label" for="filter-by-type"><?php esc_html_e( 'Tipo', 'temaislabeya' ); ?></label>
			<?php
			echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
				array(
					'id'          => 'filter-by-type',
					'name'        => 'product_type',
					'options'     => $product_types,
					'value'       => $product_type,
					'placeholder' => __( 'Todos los tipos', 'temaislabeya' ),
				)
			);
			?>
		</div>
	<?php endif; ?>

	<?php do_action( 'dokan_product_listing_filter_from_end', array() ); ?>

	<?php if ( ! empty( $post_status ) && 'all' !== $post_status ) : ?>
		<input type="hidden" name="post_status" value="<?php echo esc_attr( $post_status ); ?>">
	<?php endif; ?>
	<?php wp_nonce_field( 'product_listing_filter', '_product_listing_filter_nonce', false ); ?>

	<div class="islabeya-prod-filter__actions">
		<button type="submit" class="islabeya-btn" name="product_listing_search" value="ok"><?php islabeya_icon( 'magnifying-glass' ); ?><?php esc_html_e( 'Buscar', 'temaislabeya' ); ?></button>
		<?php if ( $islabeya_has_filters ) : ?>
			<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( dokan_get_navigation_url( 'products' ) ); ?>"><?php esc_html_e( 'Quitar filtros', 'temaislabeya' ); ?></a>
		<?php endif; ?>
	</div>
</form>
<?php
do_action( 'dokan_product_listing_filter_before_search_form' );
do_action( 'dokan_product_listing_filter_after_form' );
