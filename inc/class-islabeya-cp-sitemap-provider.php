<?php
/**
 * Proveedor de las páginas categoría × provincia indexables para wp_sitemaps (sin Yoast).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
	/**
	 * Lista las combinaciones con producto suficiente.
	 */
	class Islabeya_CP_Sitemap_Provider extends WP_Sitemaps_Provider {

		/**
		 * Nombre y tipo del mapa.
		 */
		public function __construct() {
			$this->name        = 'comprar'; // Solo letras: el núcleo no admite guiones en el nombre del mapa.
			$this->object_type = 'islabeya_cp';
		}

		/**
		 * URLs de la página del mapa.
		 *
		 * @param int    $page_num       Página.
		 * @param string $object_subtype Subtipo (no se usa).
		 * @return array[]
		 */
		public function get_url_list( $page_num, $object_subtype = '' ) {
			$max = wp_sitemaps_get_max_urls( $this->object_type );
			return array_slice( islabeya_cp_sitemap_urls(), ( $page_num - 1 ) * $max, $max );
		}

		/**
		 * Número de páginas del mapa.
		 *
		 * @param string $object_subtype Subtipo (no se usa).
		 * @return int
		 */
		public function get_max_num_pages( $object_subtype = '' ) {
			return (int) ceil( count( islabeya_cp_sitemap_urls() ) / wp_sitemaps_get_max_urls( $this->object_type ) );
		}
	}
}
