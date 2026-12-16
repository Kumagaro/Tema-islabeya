<?php
/**
 * Proveedor de tiendas de vendedores para wp_sitemaps (sin Yoast).
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'WP_Sitemaps_Provider' ) ) {
	/**
	 * Lista las tiendas activas con productos.
	 */
	class Islabeya_Stores_Sitemap_Provider extends WP_Sitemaps_Provider {

		/**
		 * Nombre y tipo del mapa.
		 */
		public function __construct() {
			$this->name        = 'tiendas';
			$this->object_type = 'islabeya_store';
		}

		/**
		 * URLs de la página del mapa.
		 *
		 * @param int    $page_num       Página.
		 * @param string $object_subtype Subtipo (no se usa).
		 * @return array[]
		 */
		public function get_url_list( $page_num, $object_subtype = '' ) {
			$list = array();
			foreach ( islabeya_seo_store_urls() as $url ) {
				$list[] = array_filter(
					array(
						'loc'     => $url['loc'],
						'lastmod' => $url['lastmod'],
					)
				);
			}
			return array_slice( $list, ( $page_num - 1 ) * wp_sitemaps_get_max_urls( $this->object_type ), wp_sitemaps_get_max_urls( $this->object_type ) );
		}

		/**
		 * Número de páginas del mapa.
		 *
		 * @param string $object_subtype Subtipo (no se usa).
		 * @return int
		 */
		public function get_max_num_pages( $object_subtype = '' ) {
			return (int) ceil( count( islabeya_seo_store_urls() ) / wp_sitemaps_get_max_urls( $this->object_type ) );
		}
	}
}
