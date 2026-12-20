<?php
/**
 * WP-CLI: `wp islabeya cat-prov listar [--min=3]` (combinaciones categoría × provincia indexables, solo conteos).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/** Páginas «comprar categoría en provincia». */
	class Islabeya_Cat_Prov_CLI {
		/**
		 * Lista las combinaciones indexables con su número de productos comprables.
		 *
		 * ## OPTIONS
		 *
		 * [--min=<n>]
		 * : Mínimo de productos (por defecto el ajuste, 3).
		 *
		 * @param array $args  Argumentos.
		 * @param array $assoc Opciones.
		 */
		public function listar( $args, $assoc ) {
			$rows = array();
			foreach ( islabeya_cp_combos( isset( $assoc['min'] ) ? (int) $assoc['min'] : null ) as $c ) {
				$rows[] = array(
					'categoria' => $c['cat']->slug,
					'provincia' => $c['prov'],
					'productos' => $c['n'],
					'url'       => $c['url'],
				);
			}
			WP_CLI\Utils\format_items( 'table', $rows, array( 'categoria', 'provincia', 'productos', 'url' ) );
			WP_CLI::log( count( $rows ) . ' combinaciones indexables.' );
		}
	}
	WP_CLI::add_command( 'islabeya cat-prov', 'Islabeya_Cat_Prov_CLI' );
}
