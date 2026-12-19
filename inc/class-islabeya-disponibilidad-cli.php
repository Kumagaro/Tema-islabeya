<?php
/**
 * WP-CLI: `wp islabeya disponibilidad reindex [--dry-run]` recalcula el índice `entrega_en` de todos los productos.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Índice de disponibilidad por provincia (filtro «Entrega en»).
	 */
	class Islabeya_Disponibilidad_CLI {
		/**
		 * Recalcula el índice de todos los productos y muestra los contadores por provincia.
		 *
		 * ## OPTIONS
		 *
		 * [--dry-run]
		 * : Solo cuenta; no escribe nada.
		 *
		 * @param array $args       Sin uso.
		 * @param array $assoc_args Opciones.
		 */
		public function reindex( $args, $assoc_args ) {
			$dry   = isset( $assoc_args['dry-run'] );
			$count = array();
			$after = 0;
			$total = 0;
			do {
				$ids = islabeya_disp_ids( $after, ISLABEYA_DISP_BATCH );
				foreach ( $ids as $id ) {
					foreach ( islabeya_disp_slugs( $id ) as $slug ) {
						$count[ $slug ] = ( $count[ $slug ] ?? 0 ) + 1;
					}
					if ( ! $dry ) {
						islabeya_disp_reindex( $id );
					}
					++$total;
					$after = $id;
				}
			} while ( $ids );
			ksort( $count );
			foreach ( $count as $slug => $n ) {
				WP_CLI::log( sprintf( '%s: %d', $slug, $n ) );
			}
			WP_CLI::success( sprintf( $dry ? 'Simulación: %d productos (sin cambios).' : '%d productos reindexados.', $total ) );
		}
	}
	WP_CLI::add_command( 'islabeya disponibilidad', 'Islabeya_Disponibilidad_CLI' );
}
