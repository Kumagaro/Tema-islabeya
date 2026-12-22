<?php
/**
 * Importador de las piezas solares Sako (data/kits-sako.json) a WooCommerce: `wp islabeya kits import [--dry-run] [--force]`
 * y el paso de migración `kits_import`. Idempotente: SKU `SAKO-<id>` + meta `_islabeya_kit_id`; un producto que ya existe
 * no se toca salvo con --force. Todos son de solo consulta (`_islabeya_consulta`), con precio de referencia en EUR.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_KITS_BATCH = 5;

/**
 * Piezas de la semilla.
 *
 * @return array<int,array>
 */
function islabeya_kits_items(): array {
	$data = json_decode( (string) file_get_contents( get_template_directory() . '/data/kits-sako.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- archivo local del tema.
	return is_array( $data ) && ! empty( $data['items'] ) ? $data['items'] : array();
}

/**
 * Falla si el factor USD/EUR guardado no es un número mayor que 0 (el saneado lo cambiaría en silencio por el de defecto).
 *
 * @throws RuntimeException Factor no válido.
 */
function islabeya_kits_assert_fx() {
	$raw = str_replace( ',', '.', trim( (string) get_option( 'islabeya_kits_fx', ISLABEYA_KITS_FX_DEFAULT ) ) );
	if ( ! is_numeric( $raw ) || (float) $raw <= 0 ) {
		throw new RuntimeException( 'El factor USD/EUR (opción islabeya_kits_fx) no es válido: debe ser un número mayor que 0.' );
	}
}

/**
 * Vendedor de las piezas: el usuario «islabeya» (como las motos Torvan) o, si no existe, el primer administrador.
 *
 * @param int $forced ID indicado por el usuario (0 = automático).
 * @return int
 */
function islabeya_kits_author( int $forced = 0 ): int {
	if ( $forced && get_userdata( $forced ) ) {
		return $forced;
	}
	$user = get_user_by( 'login', 'islabeya' );
	if ( $user ) {
		return (int) $user->ID;
	}
	$admins = get_users(
		array(
			'role'    => 'administrator',
			'orderby' => 'ID',
			'number'  => 1,
			'fields'  => 'ID',
		)
	);
	return $admins ? (int) $admins[0] : 0;
}

/**
 * Término de categoría por nombre (lo crea si falta y no es simulación).
 *
 * @param string $name   Nombre.
 * @param int    $padre Término padre.
 * @param bool   $dry    Simulación.
 * @return int ID (0 si no existe y es simulación).
 */
function islabeya_kits_term( string $name, int $padre, bool $dry ): int {
	$found = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'name'       => $name,
			'parent'     => $padre,
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	if ( $found && ! is_wp_error( $found ) ) {
		return (int) $found[0];
	}
	if ( $dry ) {
		return 0;
	}
	$new = wp_insert_term( $name, 'product_cat', array( 'parent' => $padre ) );
	return is_wp_error( $new ) ? 0 : (int) $new['term_id'];
}

/**
 * Categoría raíz de energía (la solar): la que ya existe, buscada por slug «energia» o por nombre «Energía»/«Energia»,
 * sea cual sea su slug real. Si solo existe «Energía solar» (slug energia-solar, creada por el importador antiguo), esa.
 *
 * @param bool $legada Incluir la «Energía solar» antigua como último recurso.
 * @return WP_Term|null
 */
function islabeya_energia_term( bool $legada = true ) {
	$term = get_term_by( 'slug', 'energia', 'product_cat' );
	if ( $term instanceof WP_Term ) {
		return $term;
	}
	foreach ( array( 'Energía', 'Energia' ) as $name ) {
		$found = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'name'       => $name,
				'parent'     => 0,
				'hide_empty' => false,
				'number'     => 1,
			)
		);
		if ( $found && ! is_wp_error( $found ) ) {
			return $found[0];
		}
	}
	$term = $legada ? get_term_by( 'slug', 'energia-solar', 'product_cat' ) : null;
	return $term instanceof WP_Term ? $term : null;
}

/**
 * Corrige la categoría «Energía solar» duplicada que creó el importador (idempotente, sin tocar productos reales):
 * si existe «Energía», le pasa las subcategorías y piezas Sako y borra la duplicada vacía; si no, renombra «Energía solar»
 * a «Energía». Si la duplicada tiene algún producto que no sea Sako, no cambia nada.
 *
 * @return bool Siempre true (un solo lote).
 */
function islabeya_kits_unify_energia(): bool {
	$dup = get_term_by( 'slug', 'energia-solar', 'product_cat' );
	if ( ! $dup instanceof WP_Term || 0 !== (int) $dup->parent ) {
		return true;
	}
	$real = islabeya_energia_term( false );
	if ( ! $real ) {
		wp_update_term(
			$dup->term_id,
			'product_cat',
			array(
				'name' => 'Energía',
				'slug' => 'energia',
			)
		);
		return true;
	}
	$kids = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $dup->term_id,
			'hide_empty' => false,
		)
	);
	$kids = is_wp_error( $kids ) ? array() : $kids;
	$ids  = array();
	foreach ( array_merge( array( $dup ), $kids ) as $t ) {
		foreach ( get_objects_in_term( $t->term_id, 'product_cat' ) as $pid ) {
			if ( '' === (string) get_post_meta( (int) $pid, '_islabeya_kit_id', true ) ) {
				return true; // Producto real: no se toca nada.
			}
			$ids[ (int) $t->term_id ][] = (int) $pid;
		}
	}
	foreach ( $kids as $kid ) {
		$twin = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'name'       => $kid->name,
				'parent'     => $real->term_id,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( $twin && ! is_wp_error( $twin ) ) {
			foreach ( $ids[ (int) $kid->term_id ] ?? array() as $pid ) {
				wp_set_object_terms( $pid, (int) $twin[0], 'product_cat', true );
			}
			wp_delete_term( $kid->term_id, 'product_cat' );
		} else {
			wp_update_term( $kid->term_id, 'product_cat', array( 'parent' => $real->term_id ) );
		}
	}
	foreach ( $ids[ (int) $dup->term_id ] ?? array() as $pid ) {
		wp_set_object_terms( $pid, (int) $real->term_id, 'product_cat', true );
	}
	wp_delete_term( $dup->term_id, 'product_cat' );
	return true;
}

/**
 * Adjunto de la imagen (una sola copia por archivo, compartida entre piezas que usan la misma foto).
 *
 * @param string $file Nombre en assets/import/sako.
 * @return int ID del adjunto (0 si falla).
 */
function islabeya_kits_image( string $file ): int {
	$have = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_islabeya_kit_img', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => $file, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'fields'      => 'ids',
			'numberposts' => 1,
		)
	);
	if ( $have ) {
		return (int) $have[0];
	}
	$src = get_template_directory() . '/assets/import/sako/' . basename( $file );
	if ( ! is_readable( $src ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = wp_tempnam( $file );
	copy( $src, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => 'sako-' . basename( $file ),
			'tmp_name' => $tmp,
		),
		0
	);
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	update_post_meta( $id, '_islabeya_kit_img', $file );
	return (int) $id;
}

/**
 * Importa piezas.
 *
 * @param array $opts dry (bool), force (bool), author (int), offset (int), limit (int; 0 = todas).
 * @return array{created:int,updated:int,skipped:int,total:int,log:string[]}
 * @throws RuntimeException Factor no válido o sin autor.
 */
function islabeya_kits_import( array $opts = array() ): array {
	$dry   = ! empty( $opts['dry'] );
	$force = ! empty( $opts['force'] );
	islabeya_kits_assert_fx();
	$author = islabeya_kits_author( (int) ( $opts['author'] ?? 0 ) );
	if ( ! $author ) {
		throw new RuntimeException( 'No hay usuario vendedor (ni «islabeya» ni administrador).' );
	}
	$all  = islabeya_kits_items();
	$out  = array(
		'created' => 0,
		'updated' => 0,
		'skipped' => 0,
		'total'   => count( $all ),
		'log'     => array(),
	);
	$set  = $opts['limit'] ?? 0 ? array_slice( $all, (int) ( $opts['offset'] ?? 0 ), (int) $opts['limit'] ) : $all;
	$root = islabeya_energia_term( false );
	$cat  = $root ? (int) $root->term_id : islabeya_kits_term( 'Energía', 0, $dry ); // Nunca una segunda categoría de energía.
	$sub  = array();
	foreach ( array( 'Inversores', 'Baterías', 'Accesorios' ) as $name ) {
		$sub[ $name ] = islabeya_kits_term( $name, $cat, $dry );
	}
	$brand = taxonomy_exists( 'product_brand' ) && ! $dry ? term_exists( 'Sako', 'product_brand' ) : null;
	if ( taxonomy_exists( 'product_brand' ) && ! $dry && ! $brand ) {
		$brand = wp_insert_term( 'Sako', 'product_brand' );
	}

	foreach ( $set as $item ) {
		$sku = 'SAKO-' . $item['id'];
		$pid = wc_get_product_id_by_sku( $sku );
		if ( ! $pid ) {
			$q   = get_posts(
				array(
					'post_type'   => 'product',
					'post_status' => 'any',
					'meta_key'    => '_islabeya_kit_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'  => $item['id'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					'fields'      => 'ids',
					'numberposts' => 1,
				)
			);
			$pid = $q ? (int) $q[0] : 0;
		}
		if ( $pid && ! $force ) {
			++$out['skipped'];
			continue;
		}
		$eur          = islabeya_kits_usd_to_eur( (float) $item['price_usd'] );
		$out['log'][] = sprintf( '%s %s: %s USD -> %s EUR', $pid ? 'actualiza' : 'crea', $sku, $item['price_usd'], number_format( $eur, 2, '.', '' ) );
		++$out[ $pid ? 'updated' : 'created' ];
		if ( $dry ) {
			continue;
		}
		$product    = $pid ? wc_get_product( $pid ) : new WC_Product_Simple();
		$attributes = array();
		foreach ( $item['attrs'] as $i => $row ) {
			$attr = new WC_Product_Attribute();
			$attr->set_name( $row[0] );
			$attr->set_options( array( $row[1] ) );
			$attr->set_position( $i );
			$attr->set_visible( true );
			$attr->set_variation( false );
			$attributes[] = $attr;
		}
		$product->set_name( $item['title'] );
		$product->set_status( 'publish' );
		$product->set_sku( $sku );
		$product->set_regular_price( (string) $eur );
		$product->set_manage_stock( false );
		$product->set_stock_status( 'instock' );
		$product->set_short_description( $item['short'] );
		$product->set_description( implode( "\n\n", $item['long'] ) );
		$product->set_attributes( $attributes );
		$product->set_category_ids( array_filter( array( $cat, $sub[ $item['group'] ] ?? 0 ) ) );
		if ( ! $pid ) {
			$product->set_catalog_visibility( 'visible' );
		}
		$imagen = islabeya_kits_image( $item['img'] );
		if ( $imagen ) {
			$product->set_image_id( $imagen );
		}
		$product->update_meta_data( '_islabeya_consulta', 'yes' );
		$product->update_meta_data( '_islabeya_kit_id', $item['id'] );
		$product->update_meta_data( '_islabeya_kit', wp_json_encode( $item['kit'] ) );
		$product->update_meta_data( '_islabeya_usd', (string) $item['price_usd'] );
		$product->update_meta_data( '_islabeya_envio_usd', null === $item['envio_usd'] ? '' : (string) $item['envio_usd'] );
		$id = $product->save();
		wp_update_post(
			array(
				'ID'          => $id,
				'post_author' => $author,
			)
		);
		if ( $brand && ! is_wp_error( $brand ) ) {
			wp_set_object_terms( $id, (int) ( is_array( $brand ) ? $brand['term_id'] : $brand ), 'product_brand' );
		}
	}
	return $out;
}

/**
 * Paso de migración: importa por lotes pequeños (cursor en una opción); true al terminar. Un error (factor no válido) se
 * registra y el paso termina: se resuelve corrigiendo el ajuste y ejecutando `wp islabeya kits import`.
 *
 * @return bool
 */
function islabeya_kits_import_step(): bool {
	$offset = (int) get_option( 'islabeya_kits_import_cursor', 0 );
	try {
		$res = islabeya_kits_import(
			array(
				'offset' => $offset,
				'limit'  => ISLABEYA_KITS_BATCH,
			)
		);
	} catch ( RuntimeException $e ) {
		error_log( 'IslaBeya kits_import: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		delete_option( 'islabeya_kits_import_cursor' );
		return true;
	}
	if ( $offset + ISLABEYA_KITS_BATCH >= $res['total'] ) {
		delete_option( 'islabeya_kits_import_cursor' );
		return true;
	}
	update_option( 'islabeya_kits_import_cursor', $offset + ISLABEYA_KITS_BATCH, false );
	return false;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Piezas solares Sako.
	 */
	class Islabeya_Kits_CLI {

		/**
		 * Importa las 20 piezas Sako como productos de solo consulta. Idempotente.
		 *
		 * ## OPTIONS
		 *
		 * [--dry-run]
		 * : Solo cuenta lo que haría; no escribe nada.
		 *
		 * [--force]
		 * : Actualiza (y recalcula el precio de) los productos que ya existen.
		 *
		 * [--author=<id>]
		 * : Usuario vendedor. Por defecto «islabeya» o el primer administrador.
		 *
		 * @param array $args  Posicionales.
		 * @param array $assoc Opciones.
		 */
		public function import( $args, $assoc ) {
			try {
				$res = islabeya_kits_import(
					array(
						'dry'    => ! empty( $assoc['dry-run'] ),
						'force'  => ! empty( $assoc['force'] ),
						'author' => (int) ( $assoc['author'] ?? 0 ),
					)
				);
			} catch ( RuntimeException $e ) {
				WP_CLI::error( $e->getMessage() );
			}
			foreach ( $res['log'] as $line ) {
				WP_CLI::log( $line );
			}
			WP_CLI::success( sprintf( '%s: creados %d, actualizados %d, sin cambios %d (de %d).', empty( $assoc['dry-run'] ) ? 'Terminado' : 'Simulación', $res['created'], $res['updated'], $res['skipped'], $res['total'] ) );
		}
	}
	WP_CLI::add_command( 'islabeya kits', 'Islabeya_Kits_CLI' );
}
