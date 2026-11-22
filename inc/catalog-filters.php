<?php
/**
 * Catálogo: porcentaje de descuento vigente guardado en el producto (_islabeya_discount_pct, int 0–100).
 * Lo usan el "Hasta X%" de la portada y el orden "Mayor descuento" de los listados (T036).
 *
 * - Se recalcula al guardar el producto o una de sus variaciones (en ese caso, el del producto padre).
 * - Ofertas programadas: una acción de Action Scheduler en la fecha exacta de inicio y de fin de la oferta
 *   (el cron de WooCommerce solo pasa una vez al día).
 * - Relleno inicial por lotes: paso "discount_pct" de inc/migrations.php.
 *
 * @see DT-10, DT-21, RF-213.CA2, T035
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_DISCOUNT_META = '_islabeya_discount_pct';

/**
 * Recalcula y guarda el porcentaje de un producto (padre, si se pasa una variación) y programa sus cambios.
 *
 * @param int $product_id Producto o variación.
 * @return int Porcentaje guardado.
 */
function islabeya_update_discount_pct( $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return 0;
	}
	if ( $product->get_parent_id() ) {
		$product = wc_get_product( $product->get_parent_id() );
	}
	$pct = islabeya_product_discount_pct( $product );
	update_post_meta( $product->get_id(), ISLABEYA_DISCOUNT_META, $pct );
	islabeya_schedule_discount_refresh( $product );
	return $pct;
}

/**
 * Programa el recálculo en las fechas futuras de inicio y fin de oferta del producto y de sus variaciones.
 *
 * @param WC_Product $product Producto padre.
 */
function islabeya_schedule_discount_refresh( $product ) {
	if ( ! function_exists( 'as_schedule_single_action' ) ) {
		return;
	}
	$args = array( $product->get_id() );
	as_unschedule_all_actions( 'islabeya_refresh_discount', $args, 'islabeya' );
	$items = $product->is_type( 'variable' ) ? array_filter( array_map( 'wc_get_product', $product->get_children() ) ) : array( $product );
	$times = array();
	foreach ( $items as $item ) {
		foreach ( array( $item->get_date_on_sale_from( 'edit' ), $item->get_date_on_sale_to( 'edit' ) ) as $date ) {
			if ( $date && $date->getTimestamp() > time() ) {
				$times[] = $date->getTimestamp() + 1; // Un segundo después, cuando is_on_sale() ya cambió.
			}
		}
	}
	foreach ( array_unique( $times ) as $time ) {
		as_schedule_single_action( $time, 'islabeya_refresh_discount', $args, 'islabeya' );
	}
}

/**
 * Acción programada: recalcula el porcentaje cuando empieza o termina una oferta.
 *
 * @param int $product_id Producto padre.
 */
function islabeya_refresh_discount( $product_id ) {
	islabeya_update_discount_pct( (int) $product_id );
}
add_action( 'islabeya_refresh_discount', 'islabeya_refresh_discount' );

/**
 * Al guardar un producto o una variación por cualquier vía (admin, Dokan, API, importación).
 *
 * @param WC_Product $product Producto guardado.
 */
function islabeya_discount_on_save( $product ) {
	islabeya_update_discount_pct( $product->get_id() );
}
add_action( 'woocommerce_after_product_object_save', 'islabeya_discount_on_save' );

/**
 * Paso de migración: rellena por lotes los productos que aún no tienen el porcentaje (DT-21). Idempotente.
 *
 * @return bool true: no quedan productos por rellenar.
 */
function islabeya_migrate_discount_pct() {
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage -- lote de migración (DT-21).
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- migración por lotes, una sola vez.
				array(
					'key'     => ISLABEYA_DISCOUNT_META,
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		islabeya_update_discount_pct( $id );
	}
	return count( $ids ) < 200;
}
