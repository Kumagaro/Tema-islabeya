<?php
/**
 * Tienda del vendedor: la variante "tienda" del listado (RF-213.CA5). Migas "Inicio › Tiendas › {tienda}",
 * el nombre como título, solo sus productos y sus destacados primero en "Más relevantes" (ACLARAR-54).
 * Dokan ya monta la consulta (autor y visibilidad) y devuelve 404 si el vendedor no existe (RF-056.CA2).
 *
 * @see RF-213, RF-055 y RF-056 (spec 001), T037
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

require locate_template( 'woocommerce/archive-product.php' );
