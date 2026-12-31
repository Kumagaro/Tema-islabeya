<?php
/**
 * Panel de filtros del listado (REF: #ib-filters): "Filtrar" (Envío gratis y Con descuento), "Categorías"
 * con subcategorías (DV-11), "Marcas" y "Precio" (DV-21). Los números son del listado actual (ACLARAR-126).
 *
 * Sin JS: el panel está abierto en la página, las casillas se aplican con el botón "Aplicar" y las filas son
 * enlaces. Con JS, en móvil y tablet es un panel flotante que abre el botón "Filtros" (listing.js).
 *
 * @see RF-213, DT-10, DV-11, DV-21, T036
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_f      = islabeya_listing_filters();
$islabeya_ctx    = islabeya_listing_context();
$islabeya_counts = islabeya_listing_counts();

// Formulario de las casillas: la URL del listado sin sus dos parámetros; el resto viaja en campos ocultos.
$islabeya_action = islabeya_listing_url(
	array(
		'envio'    => false,
		'recogida' => false,
		'consulta' => false,
		'oferta'   => false,
		'entrega'  => false,
	)
);
$islabeya_hidden = array();

// Entrega en: provincias con su número (la provincia más lo que llega a todas).
$islabeya_ent_opts = array();
foreach ( islabeya_disp_provincias() as $islabeya_slug => $islabeya_name ) {
	$islabeya_ent_opts[ $islabeya_slug ] = sprintf( '%s (%s)', $islabeya_name, number_format_i18n( $islabeya_counts['entrega'][ $islabeya_slug ] ?? 0 ) );
}
$islabeya_query = wp_parse_url( $islabeya_action, PHP_URL_QUERY );
if ( $islabeya_query ) {
	wp_parse_str( $islabeya_query, $islabeya_hidden );
}

// Categoría elegida: la del archivo o la del parámetro.
$islabeya_cat_on = 'product_cat' === $islabeya_ctx['taxonomy'] ? $islabeya_ctx['term'] : 0;
if ( ! $islabeya_cat_on && $islabeya_f['categoria'] ) {
	$islabeya_cat_term = get_term_by( 'slug', $islabeya_f['categoria'], 'product_cat' );
	$islabeya_cat_on   = $islabeya_cat_term ? (int) $islabeya_cat_term->term_id : 0;
}

// Categorías padre: la lista de la portada (la de los menús) o, sin ella, las padre con productos.
$islabeya_parents = islabeya_home_category_ids();
if ( ! $islabeya_parents ) {
	$islabeya_parents = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'fields'     => 'ids',
			'orderby'    => 'menu_order',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	$islabeya_parents = is_wp_error( $islabeya_parents ) ? array() : $islabeya_parents;
}

/**
 * Fila del panel: enlace con nombre y número; la elegida lleva aria-current.
 *
 * @param string $url   Destino.
 * @param string $name  Texto.
 * @param int    $count Número.
 * @param bool   $on    ¿Elegida?
 * @param string $extra Clase adicional.
 */
$islabeya_row = static function ( $url, $name, $count, $on, $extra = '' ) {
	printf(
		'<a class="%1$s" href="%2$s"%3$s><span>%4$s</span><span class="islabeya-frow__n">%5$s</span></a>',
		esc_attr( trim( 'islabeya-frow ' . $extra ) ),
		esc_url( $url ),
		$on ? ' aria-current="true"' : '',
		esc_html( $name ),
		esc_html( number_format_i18n( $count ) )
	);
};

$islabeya_cat_rows = array();
foreach ( $islabeya_parents as $islabeya_parent_id ) {
	$islabeya_parent = get_term( (int) $islabeya_parent_id, 'product_cat' );
	if ( ! $islabeya_parent instanceof WP_Term ) {
		continue;
	}
	$islabeya_children = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $islabeya_parent->term_id,
			'hide_empty' => true,
			'orderby'    => 'menu_order',
		)
	);
	$islabeya_kids     = array();
	foreach ( is_wp_error( $islabeya_children ) ? array() : $islabeya_children as $islabeya_child ) {
		$islabeya_n = $islabeya_counts['cats'][ $islabeya_child->term_id ] ?? 0;
		if ( $islabeya_n || $islabeya_cat_on === $islabeya_child->term_id ) {
			$islabeya_kids[] = array( $islabeya_child, $islabeya_n );
		}
	}
	// Las padre salen siempre, aunque cuenten 0, como en la REF; las subcategorías vacías no (DV-11).
	$islabeya_cat_rows[] = array( $islabeya_parent, $islabeya_counts['cats'][ $islabeya_parent->term_id ] ?? 0, $islabeya_kids );
}

$islabeya_brand_on   = 'product_brand' === $islabeya_ctx['taxonomy'] ? $islabeya_ctx['term'] : 0;
$islabeya_brand_rows = array();
if ( taxonomy_exists( 'product_brand' ) ) {
	$islabeya_brands = get_terms(
		array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => true,
		)
	);
	foreach ( is_wp_error( $islabeya_brands ) ? array() : $islabeya_brands as $islabeya_brand ) {
		$islabeya_on = $islabeya_brand_on === $islabeya_brand->term_id || $islabeya_f['marca'] === $islabeya_brand->slug;
		$islabeya_n  = $islabeya_counts['brands'][ $islabeya_brand->term_id ] ?? 0;
		if ( $islabeya_n || $islabeya_on ) {
			$islabeya_brand_rows[] = array( $islabeya_brand, $islabeya_n, $islabeya_on );
		}
	}
}

$islabeya_price_labels = array(
	'0-50'     => __( 'Hasta 50 EUR', 'temaislabeya' ),
	'50-100'   => __( '50 – 100 EUR', 'temaislabeya' ),
	'100-500'  => __( '100 – 500 EUR', 'temaislabeya' ),
	'500-1000' => __( '500 – 1.000 EUR', 'temaislabeya' ),
	'1000-'    => __( 'Más de 1.000 EUR', 'temaislabeya' ),
);

// Filtros activos como chips con × (arriba del panel).
$islabeya_chips = array();
if ( $islabeya_f['entrega'] && isset( islabeya_disp_provincias()[ $islabeya_f['entrega'] ] ) ) {
	/* translators: %s: provincia. */
	$islabeya_chips[] = array( sprintf( __( 'Entrega en %s', 'temaislabeya' ), islabeya_disp_provincias()[ $islabeya_f['entrega'] ] ), islabeya_listing_url( array( 'entrega' => '' ) ) );
}
foreach ( array(
	'envio'    => __( 'Envío gratis', 'temaislabeya' ),
	'recogida' => __( 'Recogida en tienda', 'temaislabeya' ),
	'consulta' => __( 'A consultar', 'temaislabeya' ),
	'oferta'   => __( 'Con descuento', 'temaislabeya' ),
) as $islabeya_key => $islabeya_label ) {
	if ( $islabeya_f[ $islabeya_key ] ) {
		$islabeya_chips[] = array( $islabeya_label, islabeya_listing_url( array( $islabeya_key => false ) ) );
	}
}
if ( $islabeya_f['precio'] && isset( $islabeya_price_labels[ $islabeya_f['precio'] ] ) ) {
	$islabeya_chips[] = array( $islabeya_price_labels[ $islabeya_f['precio'] ], islabeya_listing_url( array( 'precio' => '' ) ) );
}
?>
<div class="islabeya-fback" data-islabeya-filters-back hidden></div>
<aside id="islabeya-filters" class="islabeya-filters" aria-label="<?php esc_attr_e( 'Filtros', 'temaislabeya' ); ?>" data-islabeya-filters>
	<?php if ( $islabeya_chips ) : ?>
		<ul class="islabeya-fchips" aria-label="<?php esc_attr_e( 'Filtros activos', 'temaislabeya' ); ?>">
			<?php foreach ( $islabeya_chips as $islabeya_chip ) : ?>
				<li><a class="islabeya-fchip" href="<?php echo esc_url( $islabeya_chip[1] ); ?>"><span><?php echo esc_html( $islabeya_chip[0] ); ?></span><span class="islabeya-fchip__x" aria-hidden="true">×</span><span class="islabeya-sr-only"> <?php esc_html_e( '(quitar filtro)', 'temaislabeya' ); ?></span></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<form class="islabeya-filters__group" method="get" action="<?php echo esc_url( strtok( $islabeya_action, '?' ) ); ?>" data-islabeya-filters-form>
		<fieldset class="islabeya-filters__set">
			<legend class="islabeya-filters__title"><?php esc_html_e( 'Filtrar', 'temaislabeya' ); ?></legend>
			<?php foreach ( $islabeya_hidden as $islabeya_name => $islabeya_value ) : ?>
				<?php if ( is_string( $islabeya_value ) ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $islabeya_name ); ?>" value="<?php echo esc_attr( $islabeya_value ); ?>">
				<?php endif; ?>
			<?php endforeach; ?>
				<?php
				$islabeya_tipos = array(
					'envio'    => array( 'gratis', __( 'Envío gratis', 'temaislabeya' ) ),
					'recogida' => array( '1', __( 'Recogida en tienda', 'temaislabeya' ) ),
					'consulta' => array( '1', __( 'A consultar', 'temaislabeya' ) ),
				);
				foreach ( $islabeya_tipos as $islabeya_tipo => $islabeya_def ) :
					?>
					<label class="islabeya-filters__check"><input type="checkbox" name="<?php echo esc_attr( $islabeya_tipo ); ?>" value="<?php echo esc_attr( $islabeya_def[0] ); ?>"<?php checked( $islabeya_f[ $islabeya_tipo ] ); ?>> <?php echo esc_html( sprintf( '%s (%s)', $islabeya_def[1], number_format_i18n( $islabeya_counts['tipos'][ $islabeya_tipo ] ?? 0 ) ) ); ?></label>
				<?php endforeach; ?>
			<label class="islabeya-filters__check"><input type="checkbox" name="oferta" value="1"<?php checked( $islabeya_f['oferta'] ); ?>> <?php esc_html_e( 'Con descuento', 'temaislabeya' ); ?></label>
			<div class="islabeya-filters__entrega">
				<label class="islabeya-filters__label" for="islabeya-entrega"><?php esc_html_e( 'Entrega en', 'temaislabeya' ); ?></label>
				<?php
				echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput -- HTML escapado por el componente.
					array(
						'id'          => 'islabeya-entrega',
						'name'        => 'entrega',
						'options'     => $islabeya_ent_opts,
						'value'       => $islabeya_f['entrega'],
						'placeholder' => __( 'Toda Cuba', 'temaislabeya' ),
						'attrs'       => array(
							'data-islabeya-entrega' => '',
						),
					)
				);
				?>
				<?php if ( $islabeya_f['entrega'] ) : ?>
					<a class="islabeya-filters__clear" href="<?php echo esc_url( islabeya_listing_url( array( 'entrega' => '' ) ) ); ?>" data-islabeya-entrega-clear><?php esc_html_e( 'Quitar filtro de entrega', 'temaislabeya' ); ?></a>
				<?php endif; ?>
				<p class="islabeya-entrega-chip" data-islabeya-entrega-chip data-url="<?php echo esc_url( islabeya_listing_url( array( 'entrega' => '__' ) ) ); ?>" aria-hidden="true">
					<span class="islabeya-entrega-chip__text"><?php esc_html_e( 'Entrega en:', 'temaislabeya' ); ?> <strong data-islabeya-entrega-name></strong></span>
					<a class="islabeya-entrega-chip__btn" href="#" data-islabeya-entrega-ver><?php esc_html_e( 'Ver', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( 'productos con entrega en esa provincia', 'temaislabeya' ); ?></span></a>
					<button type="button" class="islabeya-entrega-chip__btn" data-islabeya-entrega-quitar><?php esc_html_e( 'Quitar', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( 'provincia recordada', 'temaislabeya' ); ?></span></button>
				</p>
				<span class="islabeya-sr-only" role="status" aria-live="polite" data-islabeya-entrega-live></span>
			</div>
			<button type="submit" class="islabeya-btn islabeya-btn--secondary islabeya-filters__apply" data-islabeya-filters-apply><?php esc_html_e( 'Aplicar', 'temaislabeya' ); ?></button>
		</fieldset>
	</form>

	<div class="islabeya-filters__group islabeya-filters__group--rows">
		<h2 class="islabeya-filters__title"><?php esc_html_e( 'Categorías', 'temaislabeya' ); ?></h2>
		<?php $islabeya_row( islabeya_listing_term_url( 'product_cat', null ), __( 'Todos los productos', 'temaislabeya' ), $islabeya_counts['all'], ! $islabeya_cat_on ); ?>
		<div class="islabeya-filters__sep" aria-hidden="true"></div>
		<?php foreach ( $islabeya_cat_rows as $islabeya_cat_row ) : ?>
			<?php $islabeya_row( islabeya_listing_term_url( 'product_cat', $islabeya_cat_row[0] ), $islabeya_cat_row[0]->name, $islabeya_cat_row[1], $islabeya_cat_on === $islabeya_cat_row[0]->term_id ); ?>
			<?php foreach ( $islabeya_cat_row[2] as $islabeya_kid ) : ?>
				<?php $islabeya_row( islabeya_listing_term_url( 'product_cat', $islabeya_kid[0] ), $islabeya_kid[0]->name, $islabeya_kid[1], $islabeya_cat_on === $islabeya_kid[0]->term_id, 'islabeya-frow--sub' ); ?>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</div>

	<?php if ( $islabeya_brand_rows ) : ?>
		<div class="islabeya-filters__group islabeya-filters__group--rows">
			<h2 class="islabeya-filters__title"><?php esc_html_e( 'Marcas', 'temaislabeya' ); ?></h2>
			<?php foreach ( $islabeya_brand_rows as $islabeya_brand_row ) : ?>
				<?php
				// En el archivo de una marca, las demás van a su archivo; si no, la elegida se quita al pulsarla.
				$islabeya_url = $islabeya_brand_row[2] && ! $islabeya_brand_on ? islabeya_listing_term_url( 'product_brand', null ) : islabeya_listing_term_url( 'product_brand', $islabeya_brand_row[0] );
				$islabeya_row( $islabeya_url, $islabeya_brand_row[0]->name, $islabeya_brand_row[1], $islabeya_brand_row[2] );
				?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php
	$islabeya_prices = array_filter(
		$islabeya_price_labels,
		static function ( $key ) use ( $islabeya_counts, $islabeya_f ) {
			return ! empty( $islabeya_counts['prices'][ $key ] ) || $islabeya_f['precio'] === $key;
		},
		ARRAY_FILTER_USE_KEY
	);
	?>
	<?php if ( $islabeya_prices ) : ?>
		<div class="islabeya-filters__group islabeya-filters__group--rows">
			<h2 class="islabeya-filters__title"><?php esc_html_e( 'Precio', 'temaislabeya' ); ?></h2>
			<?php foreach ( $islabeya_prices as $islabeya_key => $islabeya_label ) : ?>
				<?php
				$islabeya_on = $islabeya_f['precio'] === $islabeya_key;
				$islabeya_row( islabeya_listing_url( array( 'precio' => $islabeya_on ? '' : $islabeya_key ) ), $islabeya_label, $islabeya_counts['prices'][ $islabeya_key ] ?? 0, $islabeya_on );
				?>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</aside>
