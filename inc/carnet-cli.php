<?php
/**
 * Migración y rotación de la clave del cifrado del carnet (WP-CLI). Nunca imprime carnets ni claves, solo recuentos.
 * Trabaja por SQL directo sobre las tablas de metadatos de pedidos (HPOS y posts), por lotes y de forma idempotente.
 * Ver docs/cifrado-carnet.md.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Recorre los metas del carnet y cifra los que están en claro ('encrypt') o los re-cifra con la clave actual los que
 * solo abre ISLABEYA_DATA_KEY_OLD ('rotate').
 *
 * @param string $mode  encrypt|rotate.
 * @param bool   $dry   Solo contar.
 * @param int    $batch Filas por lote.
 * @return array{scanned: int, changed: int, failed: int} changed = los que se cambian (o se cambiarían en dry-run).
 */
function islabeya_carnet_sweep( $mode = 'encrypt', $dry = false, $batch = 200 ) {
	global $wpdb;
	$out = array(
		'scanned' => 0,
		'changed' => 0,
		'failed'  => 0,
	);
	$in  = "'" . implode( "','", islabeya_carnet_meta_keys() ) . "'";
	foreach ( array( array( $wpdb->prefix . 'wc_orders_meta', 'id' ), array( $wpdb->postmeta, 'meta_id' ) ) as $t ) {
		list( $table, $pk ) = $t;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			continue;
		}
		$last = 0;
		do {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$pk} AS pk, meta_value FROM {$table} WHERE {$pk} > %d AND meta_key IN ({$in}) AND meta_value <> '' ORDER BY {$pk} LIMIT %d", $last, $batch ) );
			foreach ( $rows as $row ) {
				$last = (int) $row->pk;
				++$out['scanned'];
				$new = null;
				if ( 'encrypt' === $mode && preg_match( '/^[0-9]{1,20}$/', $row->meta_value ) ) {
					$new = $dry ? 'x' : islabeya_encrypt_carnet( $row->meta_value );
				} elseif ( 'rotate' === $mode && islabeya_is_encrypted( $row->meta_value ) && false === islabeya_decrypt_carnet( $row->meta_value, islabeya_data_key() ) ) {
					$plain = islabeya_decrypt_carnet( $row->meta_value, islabeya_data_key( 'old' ) );
					$new   = false === $plain ? new WP_Error( 'unreadable' ) : ( $dry ? 'x' : islabeya_encrypt_carnet( $plain ) );
				}
				if ( null === $new ) {
					continue;
				}
				if ( is_wp_error( $new ) ) {
					++$out['failed'];
					continue;
				}
				++$out['changed'];
				if ( ! $dry ) {
					$wpdb->update( $table, array( 'meta_value' => $new ), array( $pk => $row->pk ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				}
			}
		} while ( count( $rows ) === $batch );
	}
	if ( ! $dry && $out['changed'] ) {
		wp_cache_flush();
	}
	delete_transient( 'islabeya_carnet_plain_count' );
	return $out;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Cifrado del carnet de identidad de los pedidos.
	 */
	class Islabeya_Data_CLI {

		/**
		 * Cifra los carnets que siguen en claro (pedidos anteriores al cifrado). Idempotente y por lotes.
		 *
		 * ## OPTIONS
		 *
		 * [--dry-run]
		 * : Solo cuenta, no cambia nada.
		 *
		 * [--batch-size=<n>]
		 * : Filas por lote. Por defecto 200.
		 *
		 * [--purge-profile]
		 * : Borra también las copias del carnet que WooCommerce guardó en las fichas de clientes (meta shipping_identity_card / billing_identity_card).
		 *
		 * @subcommand encrypt-carnets
		 *
		 * @param array $args  Posicionales.
		 * @param array $assoc Opciones.
		 */
		public function encrypt_carnets( $args, $assoc ) {
			$dry = ! empty( $assoc['dry-run'] );
			if ( ! $dry && 'ok' !== islabeya_data_key_status() ) {
				WP_CLI::error( 'ISLABEYA_DATA_KEY ' . ( 'invalid' === islabeya_data_key_status() ? 'no es válida (32 bytes en base64).' : 'no está definida en wp-config.php.' ) );
			}
			$res = islabeya_carnet_sweep( 'encrypt', $dry, max( 1, (int) ( $assoc['batch-size'] ?? 200 ) ) );
			WP_CLI::log( sprintf( 'Filas de carnet revisadas: %d. %s: %d.', $res['scanned'], $dry ? 'Por cifrar' : 'Cifradas', $res['changed'] ) );
			if ( ! empty( $assoc['purge-profile'] ) ) {
				global $wpdb;
				$where = "meta_key IN ('shipping_identity_card','billing_identity_card')";
				$n     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE {$where}" ); // phpcs:ignore WordPress.DB
				if ( ! $dry ) {
					$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE {$where}" ); // phpcs:ignore WordPress.DB
				}
				WP_CLI::log( sprintf( 'Copias en fichas de clientes: %d %s.', $n, $dry ? 'por borrar' : 'borradas' ) );
			}
			WP_CLI::success( $dry ? 'Simulación terminada (sin cambios).' : 'Terminado.' );
		}

		/**
		 * Re-cifra con ISLABEYA_DATA_KEY los carnets cifrados con la clave anterior (ISLABEYA_DATA_KEY_OLD). Idempotente.
		 *
		 * ## OPTIONS
		 *
		 * [--dry-run]
		 * : Solo cuenta.
		 *
		 * [--batch-size=<n>]
		 * : Filas por lote. Por defecto 200.
		 *
		 * @subcommand rotate-data-key
		 *
		 * @param array $args  Posicionales.
		 * @param array $assoc Opciones.
		 */
		public function rotate_data_key( $args, $assoc ) {
			if ( 'ok' !== islabeya_data_key_status() || '' === islabeya_data_key( 'old' ) ) {
				WP_CLI::error( 'Hacen falta ISLABEYA_DATA_KEY (nueva) e ISLABEYA_DATA_KEY_OLD (anterior), ambas válidas, en wp-config.php.' );
			}
			$dry = ! empty( $assoc['dry-run'] );
			$res = islabeya_carnet_sweep( 'rotate', $dry, max( 1, (int) ( $assoc['batch-size'] ?? 200 ) ) );
			WP_CLI::log( sprintf( 'Filas revisadas: %1$d. %2$s: %3$d. No se pudieron abrir con ninguna clave: %4$d.', $res['scanned'], $dry ? 'Por rotar' : 'Rotadas', $res['changed'], $res['failed'] ) );
			if ( $res['failed'] ) {
				WP_CLI::error( 'Hay valores que no abre ni la clave actual ni la anterior: no quites ISLABEYA_DATA_KEY_OLD.' );
			}
			WP_CLI::success( $dry ? 'Simulación terminada (sin cambios).' : 'Terminado: ya puedes quitar ISLABEYA_DATA_KEY_OLD.' );
		}

		/**
		 * Siembra la cabecera de las 15 provincias de Cuba. Idempotente: no toca las que ya tienen. La Habana = La Habana Vieja.
		 * Lo que no coincide por nombre se deja sin marcar y se lista.
		 *
		 * ## OPTIONS
		 *
		 * [--dry-run]
		 * : Solo muestra lo que haría.
		 *
		 * @subcommand seed-cabeceras
		 *
		 * @param array $args  Posicionales.
		 * @param array $assoc Opciones.
		 */
		public function seed_cabeceras( $args, $assoc ) {
			$dry = ! empty( $assoc['dry-run'] );
			$res = islabeya_cabeceras_seed( $dry );
			foreach ( array(
				'marcadas'   => $dry ? 'Se marcarían' : 'Marcadas',
				'ya'         => 'Ya tenían',
				'pendientes' => 'SIN MARCAR',
			) as $key => $label ) {
				foreach ( $res[ $key ] as $prov => $detail ) {
					WP_CLI::log( sprintf( '%s: %s -> %s', $label, $prov, $detail ) );
				}
			}
			WP_CLI::success( $dry ? 'Simulación terminada (sin cambios).' : 'Terminado.' );
		}
	}
	WP_CLI::add_command( 'islabeya', 'Islabeya_Data_CLI' );
}
