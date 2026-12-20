<?php
/**
 * WP-CLI de las descripciones de producto: `wp islabeya fichas auditar|borrador|revisar|publicar|revertir`.
 *
 * @see inc/fichas-descripcion.php, docs/pasos-fichas-descripcion.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/** Mejora masiva y segura de descripciones: borrador, revisión humana, lotes de 10 y reversión. */
	class Islabeya_Fichas_CLI {
		/**
		 * Productos (sin las piezas Sako) por ids, categoría (slug) y límite.
		 *
		 * @param array $assoc Opciones: ids, cat, limit.
		 * @return WC_Product[]
		 */
		private function products( $assoc ) {
			$args = array(
				'limit'  => isset( $assoc['limit'] ) ? (int) $assoc['limit'] : -1,
				'status' => 'publish',
				'type'   => array( 'simple', 'variable', 'grouped', 'external' ),
				'order'  => 'ASC',
			);
			if ( ! empty( $assoc['ids'] ) ) {
				$args['include'] = array_map( 'absint', explode( ',', $assoc['ids'] ) );
				$args['status']  = array( 'publish', 'draft', 'private', 'pending' );
			}
			if ( ! empty( $assoc['cat'] ) ) {
				$args['category'] = array( $assoc['cat'] );
			}
			return array_filter( wc_get_products( $args ), static fn( $p ) => ! islabeya_fichas_excluded( $p ) );
		}

		/**
		 * Informe de calidad de las fichas: sin descripción, corta, título en mayúsculas, sin atributos, sin alt y sin categoría.
		 *
		 * ## OPTIONS
		 *
		 * [--format=<formato>]
		 * : table (por defecto) o csv.
		 *
		 * @param array $args  Sin uso.
		 * @param array $assoc Opciones.
		 */
		public function auditar( $args, $assoc ) {
			$rows  = array();
			$count = array();
			foreach ( $this->products( array() ) as $p ) {
				$words   = str_word_count( wp_strip_all_tags( $p->get_description() ), 0, 'áéíóúñüÁÉÍÓÚÑÜ' );
				$letters = preg_replace( '/[^\p{L}]/u', '', $p->get_name() );
				$img     = $p->get_image_id();
				$flags   = array_keys(
					array_filter(
						array(
							'sin_descripcion' => 0 === $words,
							'corta_<80'       => $words > 0 && $words < 80,
							'MAYUSCULAS'      => mb_strlen( $letters ) >= 6 && mb_strlen( preg_replace( '/[^\p{Lu}]/u', '', $letters ) ) / mb_strlen( $letters ) >= 0.7,
							'sin_atributos'   => ! islabeya_fichas_attrs( $p ),
							'sin_alt'         => ! $img || '' === trim( (string) get_post_meta( $img, '_wp_attachment_image_alt', true ) ),
							'sin_categoria'   => ! wc_get_product_terms( $p->get_id(), 'product_cat', array( 'fields' => 'ids' ) ),
						)
					)
				);
				foreach ( $flags as $f ) {
					$count[ $f ] = ( $count[ $f ] ?? 0 ) + 1;
				}
				$rows[] = array(
					'id'       => $p->get_id(),
					'titulo'   => $p->get_name(),
					'palabras' => $words,
					'avisos'   => implode( ' ', $flags ),
				);
			}
			WP_CLI::log( sprintf( 'Productos auditados: %d (Sako excluidos).', count( $rows ) ) );
			foreach ( $count as $f => $n ) {
				WP_CLI::log( sprintf( '%s: %d', $f, $n ) );
			}
			WP_CLI\Utils\format_items( $assoc['format'] ?? 'table', $rows, array( 'id', 'titulo', 'palabras', 'avisos' ) );
		}

		/**
		 * Genera borradores en meta (no toca la descripción publicada).
		 *
		 * ## OPTIONS
		 *
		 * [--ids=<ids>]
		 * : IDs separados por comas.
		 *
		 * [--cat=<slug>]
		 * : Categoría.
		 *
		 * [--limit=<n>]
		 * : Máximo de productos.
		 *
		 * [--dry-run]
		 * : Solo cuenta y muestra huecos; no escribe.
		 *
		 * @param array $args  Sin uso.
		 * @param array $assoc Opciones.
		 */
		public function borrador( $args, $assoc ) {
			$n = 0;
			foreach ( $this->products( $assoc ) as $p ) {
				$b = isset( $assoc['dry-run'] ) ? islabeya_fichas_build( $p ) : islabeya_fichas_save_draft( $p );
				++$n;
				WP_CLI::log( sprintf( '%d [%s] %s | huecos: %s', $p->get_id(), $b['tipo'], $b['titulo'], $b['huecos'] ? implode( ', ', $b['huecos'] ) : 'ninguno' ) );
			}
			WP_CLI::success( sprintf( '%d borradores %s.', $n, isset( $assoc['dry-run'] ) ? 'calculados (dry-run, sin escribir)' : 'guardados' ) );
		}

		/**
		 * Muestra el borrador junto a lo publicado, para revisarlo.
		 *
		 * ## OPTIONS
		 *
		 * --ids=<ids>
		 * : IDs separados por comas.
		 *
		 * @param array $args  Sin uso.
		 * @param array $assoc Opciones.
		 */
		public function revisar( $args, $assoc ) {
			foreach ( $this->products( $assoc ) as $p ) {
				$id = $p->get_id();
				WP_CLI::log( "==== $id\nTítulo actual:    " . $p->get_name() . "\nTítulo propuesto: " . get_post_meta( $id, '_islabeya_titulo_propuesto', true ) );
				WP_CLI::log( 'Meta propuesta:   ' . get_post_meta( $id, '_islabeya_metadesc_propuesta', true ) );
				WP_CLI::log( "-- Descripción actual:\n" . wp_strip_all_tags( $p->get_description() ) );
				$draft = (string) get_post_meta( $id, '_islabeya_desc_borrador', true );
				WP_CLI::log( "-- Borrador:\n" . ( $draft ? $draft : '(sin borrador: wp islabeya fichas borrador --ids=' . $id . ')' ) );
				WP_CLI::log( false !== strpos( $draft, '[VERIFICAR' ) ? 'HUECOS: completa los [VERIFICAR] antes de publicar.' : '' );
			}
		}

		/**
		 * Publica borradores (máximo 10 por llamada). Se niega si queda un [VERIFICAR abierto, salvo --forzar.
		 *
		 * ## OPTIONS
		 *
		 * --ids=<ids>
		 * : IDs separados por comas (máximo 10).
		 *
		 * [--titulo]
		 * : Aplica también el título propuesto.
		 *
		 * [--forzar]
		 * : Publica aunque queden huecos [VERIFICAR].
		 *
		 * [--dry-run]
		 * : No escribe nada.
		 *
		 * @param array $args  Sin uso.
		 * @param array $assoc Opciones.
		 */
		public function publicar( $args, $assoc ) {
			$ids = array_unique( array_filter( array_map( 'absint', explode( ',', $assoc['ids'] ?? '' ) ) ) );
			if ( ! $ids || count( $ids ) > 10 ) {
				WP_CLI::error( 'Indica de 1 a 10 ids con --ids= (publicación por lotes de 10).' );
			}
			$ok = 0;
			foreach ( $ids as $id ) {
				$p = wc_get_product( $id );
				if ( ! $p || islabeya_fichas_excluded( $p ) ) {
					WP_CLI::warning( "$id: no existe o está excluido (Sako/consulta)." );
					continue;
				}
				if ( false !== strpos( (string) get_post_meta( $id, '_islabeya_desc_borrador', true ), '[VERIFICAR' ) && empty( $assoc['forzar'] ) ) {
					WP_CLI::warning( "$id: tiene [VERIFICAR] abierto; complétalo o usa --forzar." );
					continue;
				}
				$why = isset( $assoc['dry-run'] ) ? ( get_post_meta( $id, '_islabeya_desc_borrador', true ) ? '' : 'sin borrador' ) : islabeya_fichas_publish( $p, isset( $assoc['titulo'] ) );
				if ( $why ) {
					WP_CLI::warning( "$id: $why." );
					continue;
				}
				++$ok;
				WP_CLI::log( "$id: " . ( isset( $assoc['dry-run'] ) ? 'se publicaría' : 'publicada' ) );
			}
			WP_CLI::success( "$ok de " . count( $ids ) . ( isset( $assoc['dry-run'] ) ? ' publicables (dry-run).' : ' publicadas.' ) );
		}

		/**
		 * Vuelve a la descripción (y título) anteriores. Repetirlo no hace nada.
		 *
		 * ## OPTIONS
		 *
		 * --ids=<ids>
		 * : IDs separados por comas.
		 *
		 * @param array $args  Sin uso.
		 * @param array $assoc Opciones.
		 */
		public function revertir( $args, $assoc ) {
			foreach ( array_unique( array_filter( array_map( 'absint', explode( ',', $assoc['ids'] ?? '' ) ) ) ) as $id ) {
				WP_CLI::log( $id . ': ' . ( islabeya_fichas_revert( $id ) ? 'revertida' : 'sin copia anterior (ya revertida o nunca publicada)' ) );
			}
		}
	}
	WP_CLI::add_command( 'islabeya fichas', 'Islabeya_Fichas_CLI' );
}
