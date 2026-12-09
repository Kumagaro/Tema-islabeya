<?php
/**
 * Listado de tiendas "/store-listing/" (WP-C): migas, título, buscador, orden, rejilla de tarjetas de la sección
 * "Tiendas" de la portada, paginación y estados vacíos. Sin JS se busca, ordena y pagina con un formulario GET
 * y enlaces. La lógica está en inc/store-listing.php.
 *
 * @see docs/pasos-wpc-tiendas.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

get_header();

$islabeya_data   = islabeya_store_listing_data();
$islabeya_params = $islabeya_data['params'];
$islabeya_base   = get_permalink( get_queried_object_id() );
$islabeya_sorts  = array(
	'nombre'    => __( 'Nombre', 'temaislabeya' ),
	'productos' => __( 'Más productos', 'temaislabeya' ),
);
$islabeya_pages  = $islabeya_data['pages'] > 1 ? paginate_links(
	array(
		'base'               => str_replace( '999999999', '%#%', add_query_arg( 'pagina', 999999999, islabeya_store_listing_url( array( 'pagina' => 1 ) ) ) ),
		'format'             => '',
		'current'            => $islabeya_data['page'],
		'total'              => $islabeya_data['pages'],
		'type'               => 'array',
		'prev_text'          => '<span aria-hidden="true">‹</span><span class="islabeya-sr-only">' . esc_html__( 'Página anterior', 'temaislabeya' ) . '</span>',
		'next_text'          => '<span aria-hidden="true">›</span><span class="islabeya-sr-only">' . esc_html__( 'Página siguiente', 'temaislabeya' ) . '</span>',
		'before_page_number' => '<span class="islabeya-sr-only">' . esc_html__( 'Página', 'temaislabeya' ) . ' </span>',
	)
) : array();
?>
<main id="primary" class="islabeya-stl">
	<nav class="islabeya-crumbs" aria-label="<?php esc_attr_e( 'Ruta', 'temaislabeya' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Inicio', 'temaislabeya' ); ?></a>
		<span aria-hidden="true">›</span>
		<span class="islabeya-crumbs__current" aria-current="page"><?php esc_html_e( 'Tiendas', 'temaislabeya' ); ?></span>
	</nav>

	<header class="islabeya-stl__head">
		<h1 class="islabeya-stl__title"><?php esc_html_e( 'Todas las tiendas', 'temaislabeya' ); ?> <strong><?php esc_html_e( 'a tu alcance', 'temaislabeya' ); ?></strong></h1>
		<p class="islabeya-stl__sub"><?php esc_html_e( 'Busca la de tu preferencia y compra sus productos.', 'temaislabeya' ); ?></p>
	</header>

	<?php if ( $islabeya_data['total'] ) : ?>
		<div class="islabeya-stl__tools">
			<form class="islabeya-stl__search" role="search" method="get" action="<?php echo esc_url( $islabeya_base ); ?>">
				<label class="islabeya-label" for="islabeya-stl-q"><?php esc_html_e( 'Buscar tienda', 'temaislabeya' ); ?></label>
				<div class="islabeya-stl__searchrow">
					<input id="islabeya-stl-q" class="islabeya-field" type="search" name="buscar" maxlength="60" autocomplete="off" value="<?php echo esc_attr( $islabeya_params['buscar'] ); ?>" placeholder="<?php esc_attr_e( 'Nombre, tipo o ciudad', 'temaislabeya' ); ?>">
					<?php if ( 'productos' === $islabeya_params['orden'] ) : ?>
						<input type="hidden" name="orden" value="productos">
					<?php endif; ?>
					<button class="islabeya-btn" type="submit"><?php esc_html_e( 'Buscar', 'temaislabeya' ); ?></button>
				</div>
			</form>
			<div class="islabeya-stl__sort" role="group" aria-labelledby="islabeya-stl-sort-label">
				<span id="islabeya-stl-sort-label" class="islabeya-label"><?php esc_html_e( 'Ordenar por', 'temaislabeya' ); ?></span>
				<ul class="islabeya-stl__sortlist">
					<?php foreach ( $islabeya_sorts as $islabeya_key => $islabeya_label ) : ?>
						<li>
							<a class="islabeya-stl__sortopt" href="<?php echo esc_url( islabeya_store_listing_url( array( 'orden' => $islabeya_key ) ) ); ?>"<?php echo $islabeya_key === $islabeya_params['orden'] ? ' aria-current="true"' : ''; ?>><?php echo esc_html( $islabeya_label ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	<?php endif; ?>

	<section class="islabeya-stl__results" aria-labelledby="islabeya-stl-count">
		<?php if ( $islabeya_data['items'] ) : ?>
			<h2 id="islabeya-stl-count" class="islabeya-stl__count">
				<?php
				if ( '' !== $islabeya_params['buscar'] ) {
					/* translators: 1: número de tiendas, 2: texto buscado. */
					echo esc_html( sprintf( _n( '%1$s tienda para “%2$s”', '%1$s tiendas para “%2$s”', $islabeya_data['found'], 'temaislabeya' ), number_format_i18n( $islabeya_data['found'] ), $islabeya_params['buscar'] ) );
				} else {
					/* translators: %s: número de tiendas. */
					echo esc_html( sprintf( _n( '%s tienda', '%s tiendas', $islabeya_data['found'], 'temaislabeya' ), number_format_i18n( $islabeya_data['found'] ) ) );
				}
				?>
			</h2>
			<div class="islabeya-stores__grid">
				<?php foreach ( $islabeya_data['items'] as $islabeya_store ) : ?>
					<?php
					get_template_part(
						'template-parts/components/store-card',
						null,
						array(
							'store'      => $islabeya_store,
							'heading'    => 'h3',
							'show_count' => true,
						)
					);
					?>
				<?php endforeach; ?>
			</div>
			<?php if ( $islabeya_pages ) : ?>
				<nav class="islabeya-stl__pages" aria-label="<?php esc_attr_e( 'Paginación de tiendas', 'temaislabeya' ); ?>">
					<ul>
						<?php foreach ( $islabeya_pages as $islabeya_page_link ) : ?>
							<li><?php echo wp_kses_post( $islabeya_page_link ); ?></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<h2 id="islabeya-stl-count" class="islabeya-sr-only"><?php esc_html_e( 'Resultados', 'temaislabeya' ); ?></h2>
			<div class="islabeya-stl__empty">
				<img class="islabeya-stl__empty-logo" src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/Favicon.svg' ); ?>" alt="" width="56" height="56">
				<?php if ( $islabeya_data['total'] ) : ?>
					<p class="islabeya-stl__empty-title"><?php esc_html_e( 'No encontramos tiendas', 'temaislabeya' ); ?></p>
					<p class="islabeya-stl__empty-text"><?php esc_html_e( 'Revisa la ortografía o prueba con otro nombre o ciudad.', 'temaislabeya' ); ?></p>
					<a class="islabeya-btn" href="<?php echo esc_url( $islabeya_base ); ?>"><?php esc_html_e( 'Ver todas las tiendas', 'temaislabeya' ); ?></a>
				<?php else : ?>
					<p class="islabeya-stl__empty-title"><?php esc_html_e( 'Aún no hay tiendas', 'temaislabeya' ); ?></p>
					<p class="islabeya-stl__empty-text"><?php esc_html_e( '¡Volverán pronto!', 'temaislabeya' ); ?></p>
					<a class="islabeya-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Volver al inicio', 'temaislabeya' ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
