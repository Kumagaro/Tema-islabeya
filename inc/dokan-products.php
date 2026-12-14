<?php
/**
 * Panel del vendedor, pantallas de producto (WP-H2): listado, alta y edición de producto de Dokan Lite.
 *
 * Las plantillas están en dokan/products/*. Aquí: pantalla actual, hojas y script, textos en español (gettext
 * acotado al panel), estados y existencias, fecha, tipo de entrega (meta `_shipping_type`, que guardan
 * inc/guardar-tipo-envio.php) y el diálogo de confirmación de borrado.
 *
 * @see docs/pasos-wph2-productos.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pantalla de producto del panel: `list`, `edit`, `new` o '' (otra pantalla). La estructura del tema debe estar activa.
 *
 * @return string
 */
function islabeya_prod_screen() {
	global $wp;
	if ( ! function_exists( 'islabeya_dokan_shell_enabled' ) || ! islabeya_dokan_shell_enabled() ) {
		return '';
	}
	if ( get_query_var( 'edit' ) && is_singular( 'product' ) ) {
		return 'edit';
	}
	$vars = isset( $wp->query_vars ) ? $wp->query_vars : array();
	if ( isset( $vars['new-product'] ) ) {
		return 'new';
	}
	if ( isset( $vars['products'] ) ) {
		$edit = isset( $_GET['action'], $_GET['_dokan_edit_product_nonce'] ) && 'edit' === sanitize_text_field( wp_unslash( $_GET['action'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo elige la pantalla; Dokan verifica el nonce.
			&& wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_dokan_edit_product_nonce'] ) ), 'dokan_edit_product_nonce' );
		return $edit ? 'edit' : 'list';
	}
	return '';
}

/**
 * Hoja y script de las pantallas de producto (tras los del panel).
 */
function islabeya_prod_assets() {
	if ( '' === islabeya_prod_screen() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style( 'islabeya-dokan-products', $uri . '/assets/css/dokan-products.css', array( 'islabeya-dokan-dashboard' ), islabeya_asset_version( 'assets/css/dokan-products.css' ) );
	wp_enqueue_script(
		'islabeya-dokan-products',
		$uri . '/assets/js/dokan-products.js',
		array( 'islabeya-core', 'jquery' ),
		islabeya_asset_version( 'assets/js/dokan-products.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_localize_script(
		'islabeya-dokan-products',
		'islabeyaProd',
		array(
			'saved'         => __( 'Producto guardado', 'temaislabeya' ),
			'deleted'       => __( 'Producto eliminado', 'temaislabeya' ),
			'duplicated'    => __( 'Producto duplicado', 'temaislabeya' ),
			/* translators: %s: nombre del producto. */
			'delName'       => __( '«%s» se eliminará de forma definitiva. Esta acción no se puede deshacer.', 'temaislabeya' ),
			/* translators: %d: número de productos seleccionados. */
			'delBulk'       => __( 'Se eliminarán de forma definitiva los productos seleccionados (%d). Esta acción no se puede deshacer.', 'temaislabeya' ),
			'noneSelected'  => __( 'Selecciona al menos un producto.', 'temaislabeya' ),
			'noAction'      => __( 'Elige una acción para aplicar.', 'temaislabeya' ),
			'scheduleOn'    => __( 'Programar las fechas de la oferta', 'temaislabeya' ),
			'scheduleOff'   => __( 'Quitar las fechas de la oferta', 'temaislabeya' ),
			'coverAdded'    => __( 'Imagen de portada añadida', 'temaislabeya' ),
			'fileName'      => __( 'Nombre del archivo', 'temaislabeya' ),
			'fileUrl'       => __( 'Dirección del archivo', 'temaislabeya' ),
			/* translators: %d: nivel de la lista de categorías. */
			'catLevel'      => __( 'Categorías, nivel %d', 'temaislabeya' ),
			'catResults'    => __( 'Resultados de la búsqueda', 'temaislabeya' ),
			'errTitle'      => __( 'Escribe el nombre del producto.', 'temaislabeya' ),
			'errCategory'   => __( 'Elige una categoría.', 'temaislabeya' ),
			'errPrice'      => __( 'Escribe un precio válido, por ejemplo 12,50.', 'temaislabeya' ),
			'errSale'       => __( 'El precio en oferta debe ser menor que el precio normal.', 'temaislabeya' ),
			'errDates'      => __( 'Indica las dos fechas de la oferta; la de fin no puede ser anterior a la de inicio.', 'temaislabeya' ),
			'errStock'      => __( 'Escribe un número entero de unidades, 0 o más.', 'temaislabeya' ),
			'errSummary'    => __( 'Revisa los campos marcados antes de guardar.', 'temaislabeya' ),
			'removeCover'   => __( 'Quitar la imagen de portada', 'temaislabeya' ),
			'removeGallery' => __( 'Quitar esta imagen de la galería', 'temaislabeya' ),
			'galleryImage'  => __( 'Imagen de la galería', 'temaislabeya' ),
			'coverPreview'  => __( 'Vista previa de la imagen de portada', 'temaislabeya' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'islabeya_prod_assets', 102 );

/**
 * Diálogo de confirmación de borrado (listado): un solo diálogo para el producto y para el lote.
 */
function islabeya_prod_delete_dialog() {
	if ( 'list' !== islabeya_prod_screen() ) {
		return;
	}
	get_template_part(
		'template-parts/components/dialog',
		null,
		array(
			'id'        => 'islabeya-prod-delete-dialog',
			'wide'      => true,
			'icon'      => 'trash-can-regular',
			'icon_tone' => 'danger',
			'title'     => __( '¿Eliminar producto?', 'temaislabeya' ),
			'text'      => __( 'Esta acción no se puede deshacer.', 'temaislabeya' ),
			'actions'   => array(
				array(
					'label'   => __( 'Cancelar', 'temaislabeya' ),
					'variant' => 'secondary',
				),
				array(
					'label'   => __( 'Eliminar', 'temaislabeya' ),
					'variant' => 'danger',
					'value'   => 'confirm',
				),
			),
		)
	);
}
add_action( 'wp_footer', 'islabeya_prod_delete_dialog', 6 );

/**
 * Estado de publicación de un producto: etiqueta y tono (ok, info, warn, neutral) de la insignia.
 *
 * @param string $status Estado de la entrada.
 * @return array{0:string,1:string}
 */
function islabeya_prod_status_info( $status ) {
	$map = array(
		'publish' => array( __( 'Publicado', 'temaislabeya' ), 'ok' ),
		'draft'   => array( __( 'Borrador', 'temaislabeya' ), 'neutral' ),
		'pending' => array( __( 'Pendiente de revisión', 'temaislabeya' ), 'warn' ),
		'future'  => array( __( 'Programado', 'temaislabeya' ), 'info' ),
		'private' => array( __( 'Privado', 'temaislabeya' ), 'neutral' ),
	);
	return isset( $map[ $status ] ) ? $map[ $status ] : array( $status, 'neutral' );
}

/**
 * Existencias de un producto: texto y tono de la insignia (colores con contraste AA).
 *
 * @param WC_Product $product Producto.
 * @return array{0:string,1:string}
 */
function islabeya_prod_stock_info( $product ) {
	$status = $product->get_stock_status();
	$labels = wc_get_product_stock_status_options();
	$tones  = array(
		'instock'     => 'ok',
		'outofstock'  => 'bad',
		'onbackorder' => 'warn',
	);
	return array( isset( $labels[ $status ] ) ? $labels[ $status ] : $status, isset( $tones[ $status ] ) ? $tones[ $status ] : 'neutral' );
}

/**
 * Fecha del listado en español: la de publicación (o programada) y, si no está publicado, la última modificación.
 *
 * @param WP_Post $post Producto.
 * @return array{0:string,1:string,2:string} Etiqueta, texto de la fecha y valor ISO para <time>.
 */
function islabeya_prod_date( $post ) {
	$published = in_array( $post->post_status, array( 'publish', 'future' ), true );
	// Un borrador puede traer la fecha GMT a cero: se usa la otra y, en último caso, la de ahora.
	$time = 0;
	foreach ( $published ? array( $post->post_date_gmt, $post->post_modified_gmt ) : array( $post->post_modified_gmt, $post->post_date_gmt ) as $gmt ) {
		if ( $gmt && 0 !== strpos( $gmt, '0000' ) ) {
			$time = strtotime( $gmt . ' UTC' );
			break;
		}
	}
	$time = $time ? $time : time();
	if ( 'future' === $post->post_status ) {
		$label = __( 'Programado para', 'temaislabeya' );
	} elseif ( $published ) {
		$label = __( 'Publicado', 'temaislabeya' );
	} else {
		$label = __( 'Última modificación', 'temaislabeya' );
	}
	return array( $label, wp_date( 'j M Y', $time ), wp_date( 'c', $time ) );
}

/**
 * Convierte el `select` que imprime WordPress o Dokan en el componente único de desplegable del tema.
 *
 * @param string $html HTML de un `select`.
 * @return string
 */
function islabeya_prod_enhance_select( $html ) {
	if ( '' === trim( $html ) ) {
		return '';
	}
	islabeya_enqueue_select();
	$html = preg_replace( '/class=(["\'])[^"\']*\1/', 'class="islabeya-field"', $html, 1 );
	$html = preg_replace( '/<select\s/', '<select data-isla-select ', $html, 1 );
	return '<span class="islabeya-select">' . $html . '</span>';
}

/**
 * Tipo de entrega del producto (meta `_shipping_type`, que guarda inc/guardar-tipo-envio.php al guardar en Dokan). En
 * Dokan Lite nada del panel imprimía este campo: sin él, todos los productos quedaban con «envío gratuito».
 *
 * @param int $post_id Producto.
 */
function islabeya_prod_delivery_card( $post_id ) {
	$current = (string) get_post_meta( $post_id, '_shipping_type', true );
	$current = '' === $current ? 'gratuito' : $current;
	$options = array(
		'gratuito'         => array( __( 'Envío gratuito', 'temaislabeya' ), __( 'Lo enviamos a domicilio sin coste para el cliente.', 'temaislabeya' ) ),
		'gratis-provincia' => array( __( 'Envío gratis a provincias asignadas', 'temaislabeya' ), __( 'Envío gratis solo a las provincias que asigna el equipo de IslaBeya.', 'temaislabeya' ) ),
		'recogida'         => array( __( 'Recogida en la tienda', 'temaislabeya' ), __( 'El cliente recoge el producto en tu tienda. Si quieres, también puedes entregar a domicilio.', 'temaislabeya' ) ),
	);
	?>
	<section class="islabeya-prod-card islabeya-prod-delivery" aria-labelledby="islabeya-prod-delivery-title">
		<h2 class="islabeya-prod-card__title" id="islabeya-prod-delivery-title"><?php esc_html_e( 'Entrega', 'temaislabeya' ); ?></h2>
		<p class="islabeya-prod-card__help" id="islabeya-prod-delivery-help"><?php esc_html_e( 'Se muestra a los clientes en la página del producto.', 'temaislabeya' ); ?></p>
		<div class="islabeya-prod-choice" role="radiogroup" aria-labelledby="islabeya-prod-delivery-title" aria-describedby="islabeya-prod-delivery-help">
			<?php foreach ( $options as $value => $option ) : ?>
				<label class="islabeya-prod-choice__item">
					<input type="radio" name="shipping_type" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?>>
					<span class="islabeya-prod-choice__text">
						<strong><?php echo esc_html( $option[0] ); ?></strong>
						<span><?php echo esc_html( $option[1] ); ?></span>
					</span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php islabeya_ent_product_block( $post_id, $current ); ?>
	</section>
	<?php
}

/**
 * Con Dokan Pro el campo antiguo de entrega (estilos en línea) se sustituye por la tarjeta del tema.
 */
function islabeya_prod_drop_legacy_delivery() {
	if ( '' === islabeya_prod_screen() ) {
		return;
	}
	remove_action( 'dokan_product_edit_after_shipping', 'islabeya_shipping_field_vendor', 20 );
	remove_action( 'dokan_new_product_after_shipping', 'islabeya_shipping_field_vendor', 20 );
}
add_action( 'wp', 'islabeya_prod_drop_legacy_delivery' );

/**
 * Textos de Dokan que llegan en inglés (el .mo de Dokan Lite está incompleto), solo en el panel con la estructura
 * del tema. Es una lista cerrada: cada clave es el texto original exacto.
 *
 * @return array<string,string>
 */
function islabeya_prod_texts() {
	return array(
		'Publish'                                   => 'Publicado',
		'Draft'                                     => 'Borrador',
		'Pending Review'                            => 'Pendiente de revisión',
		'Scheduled'                                 => 'Programado',
		'All (%s)'                                  => 'Todos (%s)',
		'In stock'                                  => 'Hay existencias',
		'Out of stock'                              => 'Sin existencias',
		'Bulk Actions'                              => 'Elige una acción',
		'Delete Permanently'                        => 'Eliminar definitivamente',
		'- Select a brand -'                        => 'Todas las marcas',
		'- Select a category -'                     => 'Todas las categorías',
		'Select brand'                              => 'Elige una marca',
		'Brand'                                     => 'Marca',
		'All dates'                                 => 'Todas las fechas',
		'No product found'                          => 'No se ha encontrado ningún producto',
		'No Products Found!'                        => 'Todavía no tienes productos',
		'Ready to start selling something awesome?' => 'Añade tu primer producto y empieza a vender.',
		'Add new product'                           => 'Añadir producto',
		'Add New Product'                           => 'Añadir producto',
		'Edit Product'                              => 'Editar producto',
		'Save Product'                              => 'Guardar producto',
		'Product successfully deleted'              => 'Producto eliminado',
		'Product successfully duplicated'           => 'Producto duplicado',
		'Something went wrong!'                     => 'Algo ha salido mal. Inténtalo de nuevo.',
		'Product Status'                            => 'Estado del producto',
		'Are you sure?'                             => '¿Seguro?',
		'Uncategorized'                             => 'Sin categorizar',
		'Select tags/Add tags'                      => 'Elige etiquetas o escribe una nueva',
		'Select product tags'                       => 'Elige etiquetas',
		'Search category'                           => 'Buscar categoría',
		'No category'                               => 'Sin categoría',
		'Selected: '                                => 'Elegida: ',
		'Done'                                      => 'Listo',
		'Add new category'                          => 'Elegir categoría',
		'Please choose the right category for this product' => 'Elige la categoría que mejor describe el producto',
		'Please select a category'                  => 'Elige una categoría',
		'Please enter product title'                => 'Escribe el nombre del producto',
		'Please enter product title!'               => 'Escribe el nombre del producto.',
		'Product name..'                            => 'Nombre del producto',
		'Access Denied'                             => 'Acceso denegado',
		'Access Denied, No product found'           => 'Acceso denegado: no se ha encontrado el producto',
		'This product is no longer available'       => 'Este producto ya no está disponible',
		'The product has been saved successfully.'  => 'El producto se ha guardado correctamente.',
		'Error!'                                    => 'Error:',
		'Success!'                                  => 'Hecho:',
		'View Product'                              => 'Ver producto',
		'View Product &rarr;'                       => 'Ver producto',
		'Hidden'                                    => 'Oculto',
		'Product price can\'t be less than the vendor fee!' => 'El precio del producto no puede ser menor que la comisión de la tienda.',
		'Unpublished'                               => 'Sin publicar',
		'Last Modified'                             => 'Última modificación',
		'Published'                                 => 'Publicado',
		'Missed schedule'                           => 'Publicación perdida',
		'Add File'                                  => 'Añadir archivo',
		'File URL'                                  => 'URL del archivo',
		'Download Limit'                            => 'Límite de descargas',
		'Download Expiry'                           => 'Caducidad de la descarga',
		'Unlimited'                                 => 'Sin límite',
		'Never'                                     => 'Nunca',
		'Name'                                      => 'Nombre',
		'Action'                                    => 'Acción',
		'Downloadable'                              => 'Descargable',
		'Virtual'                                   => 'Virtual',
		'Simple'                                    => 'Simple',
		'Choose Variable if your product has multiple attributes - like sizes, colors, quality etc' => 'Elige «Variable» si el producto tiene varios atributos, como tallas o colores.',
		'Product Type'                              => 'Tipo de producto',
	);
}

/**
 * Aplica la lista de textos (dominio dokan-lite) en el panel.
 *
 * @param string $translation Texto traducido.
 * @param string $text        Texto original.
 * @param string $domain      Dominio.
 * @return string
 */
function islabeya_prod_gettext( $translation, $text, $domain ) {
	static $texts = null;
	if ( 'dokan-lite' !== $domain || ! did_action( 'wp' ) ) { // Antes de `wp` no hay consulta: is_page() avisaría.
		return $translation;
	}
	if ( null === $texts ) {
		$texts = islabeya_dokan_shell_enabled() ? islabeya_prod_texts() : array();
	}
	return isset( $texts[ $text ] ) ? $texts[ $text ] : $translation;
}
add_filter( 'gettext', 'islabeya_prod_gettext', 10, 3 );
