<?php
/**
 * Migraciones de datos versionadas (RA-5, DT-21).
 *
 * La opción islabeya_db_version se compara con ISLABEYA_DB_VERSION en admin_init, solo para usuarios
 * con manage_options y nunca en AJAX. Si difieren, se programa una acción asíncrona de Action Scheduler
 * que recorre los pasos por lotes. Cada paso es idempotente y devuelve true cuando ya no le queda trabajo;
 * si devuelve false, la acción se vuelve a programar para el siguiente lote.
 *
 * @see DT-21, RA-5
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

const ISLABEYA_DB_VERSION = '2.0.11'; // 2.0.11: unifica «Energía solar» duplicada con «Energía»; 2.0.10: cabecera de La Habana = La Habana Vieja; 2.0.9: repara la página del carrito si falta; 2.0.8: páginas categoría × provincia (T5, reglas de reescritura); 2.0.7: página del armador de kits solares (T3); 2.0.6: pasos vacíos de piezas solares (T1, T2, T5); 2.0.5: cabeceras de provincia (entrega v2); 2.0.1: _islabeya_discount_pct (T035); 2.0.2: destacados del vendedor (T037); 2.0.3: endpoint `seguridad` (T054); 2.0.4: endpoint `vender` (WP-V).

/**
 * Pasos de la versión 2.0.0, en orden. Las tareas de F2 y F4 añaden aquí los suyos
 * (descuento, destacados del vendedor y reglas de reescritura) antes del despliegue (DT-01).
 *
 * @return array<string,callable>
 */
function islabeya_migration_steps() {
	return array(
		'loader_settings' => 'islabeya_migrate_loader_settings',
		'discount_pct'    => 'islabeya_migrate_discount_pct',
		'vendor_featured' => 'islabeya_migrate_vendor_featured',
		'rewrite_rules'   => 'islabeya_migrate_rewrite_rules',
		'cabeceras'       => 'islabeya_migrate_cabeceras',
		'cabecera_habana' => 'islabeya_migrate_cabecera_habana',
		'kits_energia'    => 'islabeya_kits_unify_energia',
		'kits_import'     => 'islabeya_migrate_kits_import',
		'kits_index'      => 'islabeya_migrate_kits_index',
		'kits_t5'         => 'islabeya_migrate_kits_t5',
		'armador_page'    => 'islabeya_migrate_armador_page',
		'cart_page'       => 'islabeya_migrate_cart_page',
	);
}

/**
 * Pasos de las piezas solares: T1 (importación), T2 (índice de disponibilidad) y T5 definen en sus archivos
 * islabeya_kits_import_step(), islabeya_kits_index_step() y islabeya_kits_t5_step() (lote idempotente; true al acabar).
 * Mientras no existan, no hacen nada.
 *
 * @return bool
 */
function islabeya_migrate_kits_import() {
	return ! function_exists( 'islabeya_kits_import_step' ) || islabeya_kits_import_step();
}

/** Paso de índice de piezas solares (T2). */
function islabeya_migrate_kits_index() {
	return ! function_exists( 'islabeya_kits_index_step' ) || islabeya_kits_index_step();
}

/** Crea la página del armador de kits solares (T3; idempotente). */
function islabeya_migrate_armador_page() {
	return ! function_exists( 'islabeya_armador_page_step' ) || islabeya_armador_page_step();
}

/** Repara la página del carrito: si la opción apunta a una página que no existe, usa la de slug `carrito` o crea una con el shortcode. Idempotente. */
function islabeya_migrate_cart_page() {
	if ( ! function_exists( 'WC' ) || 'publish' === get_post_status( (int) get_option( 'woocommerce_cart_page_id' ) ) ) {
		return true;
	}
	$page = get_page_by_path( 'carrito' );
	$id   = $page ? $page->ID : wp_insert_post(
		array(
			'post_title'   => __( 'Carrito', 'temaislabeya' ),
			'post_name'    => 'carrito',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_option( 'woocommerce_cart_page_id', (int) $id );
	}
	return true;
}

/** Paso de índice de piezas solares (T5). */
function islabeya_migrate_kits_t5() {
	return ! function_exists( 'islabeya_kits_t5_step' ) || islabeya_kits_t5_step();
}

/**
 * Reglas de reescritura del *endpoint* `seguridad` de Mi cuenta (T054, DT-13): una sola vez en el despliegue, no en
 * cada carga ni en after_switch_theme. Idempotente.
 *
 * @return bool true: no queda nada por migrar.
 */
function islabeya_migrate_rewrite_rules() {
	flush_rewrite_rules( false );
	return true;
}

/**
 * Programa la migración si la versión de datos es antigua.
 */
function islabeya_maybe_schedule_migrations() {
	if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( version_compare( (string) get_option( 'islabeya_db_version', '0' ), ISLABEYA_DB_VERSION, '>=' ) ) {
		return;
	}
	if ( ! function_exists( 'as_enqueue_async_action' ) || as_has_scheduled_action( 'islabeya_run_migrations', array(), 'islabeya' ) ) {
		return;
	}
	as_enqueue_async_action( 'islabeya_run_migrations', array(), 'islabeya' );
}
add_action( 'admin_init', 'islabeya_maybe_schedule_migrations' );

/**
 * Ejecuta un lote de cada paso pendiente. Cuando todos terminan, guarda la versión.
 */
function islabeya_run_migrations() {
	foreach ( islabeya_migration_steps() as $step ) {
		if ( ! call_user_func( $step ) ) {
			as_enqueue_async_action( 'islabeya_run_migrations', array(), 'islabeya' );
			return;
		}
	}
	update_option( 'islabeya_db_version', ISLABEYA_DB_VERSION, true );
}
add_action( 'islabeya_run_migrations', 'islabeya_run_migrations' );

/**
 * Paso 3 de DT-21: preloader → pantalla de carga. Conserva si estaba activado y borra los ajustes antiguos
 * (color de fondo e imagen ya no existen: RF-226.CA4).
 *
 * @return bool true: no queda nada por migrar.
 */
function islabeya_migrate_loader_settings() {
	$old = get_theme_mod( 'islabeya_preloader_enable', null );
	if ( null !== $old && null === get_theme_mod( 'islabeya_loader_enable', null ) ) {
		set_theme_mod( 'islabeya_loader_enable', wp_validate_boolean( $old ) );
	}
	foreach ( array( 'islabeya_preloader_enable', 'islabeya_preloader_bg', 'islabeya_preloader_image_id' ) as $mod ) {
		remove_theme_mod( $mod );
	}
	return true;
}

/**
 * Decisión del dueño (2026-12-22): la cabecera de La Habana es La Habana Vieja. Solo marca provincias sin
 * cabecera (no pisa una elegida) y si hay exactamente un municipio con ese nombre; el hook de cabecera reindexa solo.
 *
 * @return bool true: nada más por migrar.
 */
function islabeya_migrate_cabecera_habana() {
	islabeya_cabeceras_seed(); // Idempotente: solo marca las provincias que siguen sin cabecera (hoy, La Habana).
	return true;
}

/**
 * Entrega v2: siembra la cabecera de cada provincia solo si todavía no hay ninguna marcada (no pisa decisiones).
 *
 * @return bool true: no queda nada por migrar.
 */
function islabeya_migrate_cabeceras() {
	$any = get_terms(
		array(
			'taxonomy'   => 'provincia',
			'hide_empty' => false,
			'fields'     => 'ids',
			'number'     => 1,
			'meta_key'   => '_cabecera', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		)
	);
	if ( ! $any ) {
		islabeya_cabeceras_seed();
	}
	return true;
}
