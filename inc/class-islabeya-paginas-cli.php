<?php
/**
 * WP-CLI de las páginas especiales: `wp islabeya paginas sync|estado|publicar <clave> [--forzar]`.
 *
 * @see inc/pages-especiales.php
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/** Páginas especiales: sincronizar, ver el estado y publicar. */
	class Islabeya_Paginas_CLI {
		/** Crea las páginas que faltan y refresca el volcado (idempotente). */
		public function sync() {
			foreach ( islabeya_pe_sync() as $k => $r ) {
				WP_CLI::log( $k . ': ' . $r );
			}
			update_option( 'islabeya_pe_hash', islabeya_pe_files_hash(), false );
		}

		/** Estado y huecos de cada página. */
		public function estado() {
			foreach ( islabeya_pe_keys() as $k ) {
				$d    = islabeya_pe_load( $k );
				$f    = islabeya_pe_find( $d );
				$gaps = islabeya_pe_gaps( $d );
				WP_CLI::log( sprintf( '%s [%s] huecos: %d%s', $k, $f['post'] ? $f['post']->post_status : 'sin crear', count( $gaps ), $d['siempre_borrador'] ? ' (sensible)' : '' ) );
			}
		}

		/**
		 * Publica una página si no tiene huecos ni es sensible (--forzar la publica igualmente).
		 *
		 * ## OPTIONS
		 *
		 * <clave>
		 * : Clave de la página.
		 *
		 * [--forzar]
		 * : Publica aunque tenga huecos o sea sensible.
		 *
		 * @param array $args  Argumentos.
		 * @param array $assoc Opciones.
		 */
		public function publicar( $args, $assoc ) {
			$d = islabeya_pe_load( $args[0] );
			if ( ! $d ) {
				WP_CLI::error( 'No existe esa clave.' );
			}
			if ( ( islabeya_pe_gaps( $d ) || $d['siempre_borrador'] ) && empty( $assoc['forzar'] ) ) {
				WP_CLI::error( 'Tiene huecos [VERIFICAR] o es sensible: complétala o usa --forzar.' );
			}
			$f = islabeya_pe_find( $d );
			if ( ! $f['post'] || ! $f['propia'] ) {
				WP_CLI::error( 'La página no está creada (wp islabeya paginas sync).' );
			}
			wp_update_post(
				array(
					'ID'          => $f['post']->ID,
					'post_status' => 'publish',
				)
			);
			WP_CLI::success( 'Publicada.' );
		}
	}
	WP_CLI::add_command( 'islabeya paginas', 'Islabeya_Paginas_CLI' );
}
