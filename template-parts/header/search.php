<?php
/**
 * Buscador de la cabecera. Sin JS lleva al listado de búsqueda de productos (RF-225.CA4);
 * con JS, search-suggest.js añade las sugerencias (inc/search.php).
 *
 * @see RF-201, RF-225
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="islabeya-search" class="islabeya-search" data-open="false">
	<form class="islabeya-search__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="islabeya-sr-only" for="islabeya-search-input"><?php esc_html_e( 'Buscar en IslaBeya', 'temaislabeya' ); ?></label>
		<input id="islabeya-search-input" class="islabeya-search__input" type="search" name="s" autocomplete="off" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Buscar productos, tiendas y más…', 'temaislabeya' ); ?>">
		<input type="hidden" name="post_type" value="product">
		<button class="islabeya-search__submit" type="submit" aria-label="<?php esc_attr_e( 'Buscar', 'temaislabeya' ); ?>">
			<?php islabeya_icon( 'magnifying-glass' ); ?>
		</button>
	</form>
</div>
