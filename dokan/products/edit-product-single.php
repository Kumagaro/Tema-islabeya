<?php
/**
 * Alta y edición de producto del vendedor (WP-H2). Sustituye a templates/products/edit-product-single.php de Dokan.
 *
 * Misma lógica de acceso y de producto nuevo, mismos nombres de campo y nonces que procesa
 * Dokan\Dashboard\Templates\Products::handle_product_update() (`post_title`, `chosen_product_cat[]`, `_regular_price`,
 * `_sale_price`, `_sale_price_dates_*`, `feat_image_id`, `product_image_gallery`, `product_tag[]`, `post_excerpt`,
 * `post_content`, `dokan_edit_product_nonce`…) y mismas acciones (do_action). Cambia el marcado: secciones en
 * tarjetas, etiquetas visibles con ayuda y errores asociados (aria-describedby), imágenes con vista previa, fechas de
 * la oferta con el selector nativo y barra de guardado fija. Los textos de Dokan que llegan en inglés se traducen en
 * inc/dokan-products.php; el comportamiento (media de WordPress, categorías, select2 de etiquetas) lo sigue
 * llevando Dokan, con los arreglos de accesibilidad de assets/js/dokan-products.js.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

use WeDevs\Dokan\ProductCategory\Helper;

// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch
global $post;

$from_shortcode = false;
$new_product    = false;

if (
	! isset( $post->ID )
	&& (
		! isset( $_GET['_dokan_edit_product_nonce'] ) ||
		! wp_verify_nonce( sanitize_key( $_GET['_dokan_edit_product_nonce'] ), 'dokan_edit_product_nonce' ) ||
		! isset( $_GET['product_id'] )
	)
) {
	wp_die( esc_html__( 'Access Denied, No product found', 'dokan-lite' ) );
}

if ( isset( $post->ID ) && $post->ID && 'product' === $post->post_type ) {
	$post_id      = $post->ID;
	$post_title   = $post->post_title;
	$post_content = $post->post_content;
	$post_excerpt = $post->post_excerpt;
	$post_status  = $post->post_status;
	$product      = wc_get_product( $post_id );
}

if ( isset( $_GET['product_id'] ) ) {
	$post_id = intval( $_GET['product_id'] );
	$post    = get_post( $post_id );

	if ( ! $post instanceof WP_Post ) {
		dokan_get_template_part(
			'global/dokan-error',
			'',
			array(
				'deleted' => false,
				'message' => __( 'This product is no longer available', 'dokan-lite' ),
			)
		);
		return;
	}

	$post_status    = $post->post_status;
	$auto_draft     = 'auto-draft' === $post_status;
	$post_title     = $auto_draft ? '' : $post->post_title;
	$post_content   = $auto_draft ? '' : $post->post_content;
	$post_excerpt   = $post->post_excerpt;
	$product        = wc_get_product( $post_id );
	$from_shortcode = true;
}

if ( isset( $_GET['product_id'] ) && 0 === absint( $_GET['product_id'] ) ) {
	$post_id      = intval( $_GET['product_id'] );
	$post_title   = '';
	$post_content = '';
	$post_excerpt = '';
	$post_status  = 'auto-draft';
	$product      = new WC_Product( $post_id );

	$product->set_name( $post_title );
	$product->set_status( $post_status );
	$post_id = $product->save();
	wp_update_post(
		array(
			'ID'          => $post_id,
			'post_author' => dokan_get_current_user_id(),
		)
	);

	$post           = get_post( $post_id );
	$from_shortcode = true;
	$new_product    = true;
}

if ( ! dokan_is_product_author( $post_id ) ) {
	wp_die( esc_html__( 'Access Denied', 'dokan-lite' ) );
}

$_regular_price         = get_post_meta( $post_id, '_regular_price', true );
$_sale_price            = get_post_meta( $post_id, '_sale_price', true );
$_sale_price_dates_from = get_post_meta( $post_id, '_sale_price_dates_from', true );
$_sale_price_dates_to   = get_post_meta( $post_id, '_sale_price_dates_to', true );
$_sale_price_dates_from = ! empty( $_sale_price_dates_from ) ? wp_date( 'Y-m-d', (int) $_sale_price_dates_from ) : '';
$_sale_price_dates_to   = ! empty( $_sale_price_dates_to ) ? wp_date( 'Y-m-d', (int) $_sale_price_dates_to ) : '';
$show_schedule          = ! empty( $_sale_price_dates_from ) && ! empty( $_sale_price_dates_to );

$terms                              = wp_get_object_terms( $post_id, 'product_type' );
$product_type                       = ( ! empty( $terms ) ) ? sanitize_title( current( $terms )->name ) : 'simple';
$_visibility                        = $product->get_catalog_visibility();
$is_new                             = $new_product || 'auto-draft' === $post->post_status;
$list_url                           = dokan_get_navigation_url( 'products' );
$currency                           = get_woocommerce_currency_symbol();
$decimals                           = sprintf( '%.0' . get_option( 'woocommerce_price_num_decimals' ) . 'f', 0 );
$feat_id                            = has_post_thumbnail( $post_id ) ? get_post_thumbnail_id( $post_id ) : 0;
$max_upload                         = size_format( wp_max_upload_size() );
list( $status_label, $status_tone ) = islabeya_prod_status_info( $is_new ? 'draft' : $post->post_status );

if ( ! $from_shortcode ) {
	get_header();
}

if ( ! empty( $_GET['errors'] ) ) {
	dokan()->dashboard->templates->products->set_errors( array_map( 'sanitize_text_field', wp_unslash( $_GET['errors'] ) ) );
}

do_action( 'dokan_dashboard_wrap_before', $post, $post_id );
do_action( 'dokan_dashboard_wrap_start' );
?>
<div class="dokan-dashboard-wrap">
	<?php
	do_action( 'dokan_dashboard_content_before' );
	do_action( 'dokan_before_product_content_area' );
	?>

	<div class="dokan-dashboard-content dokan-product-edit dokan-layout islabeya-prod-edit">
		<?php
		do_action( 'dokan_product_content_inside_area_before' );
		if ( $new_product ) {
			do_action( 'dokan_new_product_before_product_area' );
		}
		?>

		<header class="islabeya-prod-head dokan-dashboard-header dokan-ai-prompt">
			<h1 class="entry-title"><?php echo $is_new ? esc_html__( 'Add New Product', 'dokan-lite' ) : esc_html__( 'Edit Product', 'dokan-lite' ); ?></h1>
			<div class="islabeya-prod-head__meta">
				<?php do_action( 'dokan_before_product_edit_status_label', $product ); ?>
				<span class="islabeya-pill islabeya-dsh-pill--<?php echo esc_attr( $status_tone ); ?> dokan-product-status-label"><?php echo esc_html( $status_label ); ?></span>
				<?php do_action( 'dokan_after_product_edit_status_label', $product ); ?>
				<?php if ( 'hidden' === $_visibility ) : ?>
					<span class="islabeya-pill islabeya-dsh-pill--neutral dokan-product-hidden-label"><?php islabeya_icon( 'eye-slash' ); ?><?php esc_html_e( 'Oculto en la tienda', 'temaislabeya' ); ?></span>
				<?php endif; ?>
				<?php if ( 'publish' === $post->post_status ) : ?>
					<a class="islabeya-btn islabeya-btn--secondary islabeya-prod-head__view" href="<?php echo esc_url( get_permalink( $post->ID ) ); ?>" target="_blank" rel="noopener"><?php islabeya_icon( 'eye' ); ?><?php esc_html_e( 'Ver producto', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
				<?php endif; ?>
				<?php do_action( 'dokan_edit_product_after_view_product_button', $product ); ?>
			</div>
			<div id="ai-prompt-app"></div>
		</header>

		<div class="product-edit-container islabeya-prod-container">
			<?php if ( dokan()->dashboard->templates->products->has_errors() ) : ?>
				<div class="dokan-alert dokan-alert-danger islabeya-prod-notice" role="alert">
					<div>
						<strong><?php esc_html_e( 'No se ha podido guardar el producto', 'temaislabeya' ); ?></strong>
						<ul class="islabeya-prod-notice__list">
							<?php foreach ( dokan()->dashboard->templates->products->get_errors() as $error ) : ?>
								<li><?php echo esc_html( rtrim( (string) $error, '.' ) ); ?>.</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( isset( $_GET['message'] ) && 'success' === $_GET['message'] ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- solo muestra el aviso. ?>
				<div class="dokan-message islabeya-prod-notice" role="status" data-islabeya-saved>
					<div>
						<strong><?php esc_html_e( 'Producto guardado', 'temaislabeya' ); ?></strong>
						<?php if ( 'publish' === $post->post_status ) : ?>
							<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Ver producto', 'temaislabeya' ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( apply_filters( 'dokan_can_post', true ) ) : ?>
				<?php if ( dokan_is_seller_enabled( get_current_user_id() ) ) : ?>
					<form class="dokan-product-edit-form islabeya-prod-form" method="post" id="post" novalidate>
						<?php do_action( 'dokan_product_data_panel_tabs' ); ?>
						<?php do_action( 'dokan_product_edit_before_main' ); ?>

						<p class="islabeya-prod-required"><span class="islabeya-label__required" aria-hidden="true">*</span> <?php esc_html_e( 'Campo obligatorio', 'temaislabeya' ); ?></p>
						<p class="islabeya-field-error islabeya-prod-summary" id="islabeya-prod-summary" role="alert" tabindex="-1" hidden></p>

						<div class="islabeya-prod-layout dokan-form-top-area">

							<section class="islabeya-prod-card dokan-product-meta" aria-labelledby="islabeya-prod-basic-title">
								<h2 class="islabeya-prod-card__title" id="islabeya-prod-basic-title"><?php esc_html_e( 'Información básica', 'temaislabeya' ); ?></h2>

								<div id="dokan-product-title-area" class="islabeya-prod-field">
									<input type="hidden" name="dokan_product_id" id="dokan-edit-product-id" value="<?php echo esc_attr( $post_id ); ?>"/>
									<label class="islabeya-label" for="post_title"><?php esc_html_e( 'Nombre del producto', 'temaislabeya' ); ?> <span class="islabeya-label__required" aria-hidden="true">*</span></label>
									<input type="text" name="post_title" id="post_title" class="islabeya-field" value="<?php echo esc_attr( $post_title ); ?>" required aria-required="true" maxlength="200" autocomplete="off" aria-describedby="post_title-help post_title-error">
									<p class="islabeya-prod-help" id="post_title-help"><?php esc_html_e( 'Un nombre claro y concreto ayuda a que te encuentren.', 'temaislabeya' ); ?></p>
									<p class="islabeya-field-error" id="post_title-error" hidden><?php esc_html_e( 'Escribe el nombre del producto.', 'temaislabeya' ); ?></p>
									<div class="dokan-product-title-alert dokan-hide"><?php esc_html_e( 'Please enter product title!', 'dokan-lite' ); ?></div>
									<div id="edit-slug-box" class="hide-if-no-js"></div>
									<?php wp_nonce_field( 'samplepermalink', 'samplepermalinknonce', false ); ?>
									<input type="hidden" name="editable-post-name" class="dokan-hide" id="editable-post-name-full-dokan">
									<input type="hidden" value="<?php echo esc_attr( $post->post_name ); ?>" name="edited-post-name" class="dokan-hide" id="edited-post-name-dokan">
								</div>

								<?php $product_types = apply_filters( 'dokan_product_types', array( 'simple' => __( 'Simple', 'dokan-lite' ) ) ); ?>
								<?php if ( is_array( $product_types ) ) : ?>
									<?php if ( 1 === count( $product_types ) && array_key_exists( 'simple', $product_types ) ) : ?>
										<input type="hidden" id="product_type" name="product_type" value="simple">
									<?php else : ?>
										<div class="islabeya-prod-field">
											<label class="islabeya-label" for="product_type"><?php esc_html_e( 'Product Type', 'dokan-lite' ); ?></label>
											<?php
											echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
												array(
													'id'   => 'product_type',
													'name' => 'product_type',
													'options' => $product_types,
													'value' => $product_type,
												)
											);
											?>
										</div>
									<?php endif; ?>
								<?php endif; ?>

								<?php do_action( 'dokan_product_edit_after_title', $post, $post_id ); ?>
							</section>

							<section class="islabeya-prod-card islabeya-prod-card--images featured-image" aria-labelledby="islabeya-prod-images-title">
								<h2 class="islabeya-prod-card__title" id="islabeya-prod-images-title"><?php esc_html_e( 'Imágenes', 'temaislabeya' ); ?></h2>
								<p class="islabeya-prod-card__help" id="islabeya-prod-images-help">
									<?php
									/* translators: %s: tamaño máximo de subida (por ejemplo 64 MB). */
									echo esc_html( sprintf( __( 'JPG, PNG, WebP o GIF, de hasta %s cada una. La portada es la imagen principal del producto.', 'temaislabeya' ), $max_upload ) );
									?>
								</p>

								<div class="dokan-feat-image-upload dokan-new-product-featured-img islabeya-prod-cover">
									<div class="instruction-inside<?php echo $feat_id ? ' dokan-hide' : ''; ?>">
										<input type="hidden" name="feat_image_id" class="dokan-feat-image-id" value="<?php echo esc_attr( $feat_id ); ?>">
										<a href="#" class="dokan-feat-image-btn islabeya-btn islabeya-btn--secondary" role="button" aria-describedby="islabeya-prod-images-help"><?php islabeya_icon( 'upload' ); ?><?php esc_html_e( 'Subir imagen de portada', 'temaislabeya' ); ?></a>
									</div>

									<div class="image-wrap<?php echo $feat_id ? '' : ' dokan-hide'; ?>">
										<?php if ( $feat_id ) : ?>
											<?php
											echo get_the_post_thumbnail(
												$post_id,
												apply_filters( 'single_product_large_thumbnail_size', 'shop_single' ),
												array(
													'height' => '',
													'width' => '',
													'alt' => __( 'Vista previa de la imagen de portada', 'temaislabeya' ),
												)
											); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de WordPress.
											?>
										<?php else : ?>
											<img height="" width="" src="" alt="<?php esc_attr_e( 'Vista previa de la imagen de portada', 'temaislabeya' ); ?>">
										<?php endif; ?>
										<a href="#" class="close dokan-remove-feat-image islabeya-btn islabeya-btn--secondary" role="button"><?php esc_html_e( 'Quitar imagen de portada', 'temaislabeya' ); ?></a>
									</div>
								</div>

								<div class="dokan-product-gallery">
									<h3 class="islabeya-prod-card__sub" id="islabeya-prod-gallery-title"><?php esc_html_e( 'Galería', 'temaislabeya' ); ?></h3>
									<div class="dokan-side-body" id="dokan-product-images">
										<div id="product_images_container">
											<ul class="product_images dokan-clearfix" aria-labelledby="islabeya-prod-gallery-title">
												<?php
												$product_images = get_post_meta( $post_id, '_product_image_gallery', true );
												foreach ( array_filter( explode( ',', (string) $product_images ) ) as $gallery_n => $image_id ) :
													$attachment_image = wp_get_attachment_image_src( $image_id, 'thumbnail' );
													if ( ! $attachment_image ) {
														continue;
													}
													?>
													<li class="image" data-attachment_id="<?php echo esc_attr( $image_id ); ?>">
														<img src="<?php echo esc_url( $attachment_image[0] ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %d: posición. */ __( 'Imagen de la galería %d', 'temaislabeya' ), $gallery_n + 1 ) ); ?>">
														<a href="#" class="action-delete" role="button" aria-label="<?php esc_attr_e( 'Quitar esta imagen de la galería', 'temaislabeya' ); ?>"><span aria-hidden="true">&times;</span></a>
													</li>
												<?php endforeach; ?>
												<li class="add-image add-product-images">
													<a href="#" class="add-product-images" role="button"><?php islabeya_icon( 'plus' ); ?><span class="islabeya-prod-add-label"><?php esc_html_e( 'Añadir a la galería', 'temaislabeya' ); ?></span></a>
												</li>
											</ul>
											<input type="hidden" id="product_image_gallery" name="product_image_gallery" value="<?php echo esc_attr( $product_images ); ?>">
										</div>
									</div>
								</div>
								<?php do_action( 'dokan_product_gallery_image_count' ); ?>
							</section>

							<?php islabeya_prod_videos_card( $post_id ); ?>

							<section class="islabeya-prod-card" aria-labelledby="islabeya-prod-class-title">
								<h2 class="islabeya-prod-card__title" id="islabeya-prod-class-title"><?php esc_html_e( 'Categoría y etiquetas', 'temaislabeya' ); ?></h2>

								<div class="islabeya-prod-field" id="islabeya-prod-cat-field">
									<?php
									$cat_data         = Helper::get_saved_products_category( $post_id );
									$cat_data['from'] = 'edit_product';
									dokan_get_template_part( 'products/dokan-category-header-ui', '', $cat_data );
									?>
									<p class="islabeya-field-error" id="islabeya-prod-cat-error" hidden><?php esc_html_e( 'Elige una categoría.', 'temaislabeya' ); ?></p>
								</div>

								<?php do_action( 'dokan_product_edit_after_pricing_fields', $post, $post_id ); ?>

								<div class="islabeya-prod-field">
									<label class="islabeya-label" for="product_tag_edit"><?php esc_html_e( 'Etiquetas', 'temaislabeya' ); ?></label>
									<?php
									$tag_terms        = wp_get_post_terms( $post_id, 'product_tag', array( 'fields' => 'all' ) );
									$can_create_tags  = dokan_get_option( 'product_vendors_can_create_tags', 'dokan_selling' );
									$tags_placeholder = 'on' === $can_create_tags ? __( 'Select tags/Add tags', 'dokan-lite' ) : __( 'Select product tags', 'dokan-lite' );
									?>
									<select multiple="multiple" id="product_tag_edit" name="product_tag[]" class="product_tag_search dokan-form-control" data-placeholder="<?php echo esc_attr( $tags_placeholder ); ?>">
										<?php foreach ( (array) $tag_terms as $tax_term ) : ?>
											<option value="<?php echo esc_attr( $tax_term->term_id ); ?>" selected="selected"><?php echo esc_html( $tax_term->name ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<?php do_action( 'dokan_product_edit_after_product_tags', $post, $post_id ); ?>
							</section>

							<section class="islabeya-prod-card show_if_simple show_if_external" aria-labelledby="islabeya-prod-price-title">
								<h2 class="islabeya-prod-card__title" id="islabeya-prod-price-title"><?php esc_html_e( 'Precio y oferta', 'temaislabeya' ); ?></h2>

								<div class="islabeya-prod-grid2 dokan-price-container">
									<div class="islabeya-prod-field regular-price">
										<label class="islabeya-label" for="_regular_price"><?php esc_html_e( 'Precio', 'temaislabeya' ); ?></label>
										<div class="islabeya-prod-money">
											<span class="islabeya-prod-money__cur" aria-hidden="true"><?php echo esc_html( $currency ); ?></span>
											<input type="text" inputmode="decimal" name="_regular_price" id="_regular_price" class="islabeya-field wc_input_price dokan-product-regular-price" value="<?php echo esc_attr( wc_format_localized_price( $_regular_price ) ); ?>" placeholder="<?php echo esc_attr( $decimals ); ?>" autocomplete="off" aria-describedby="_regular_price-help _regular_price-error">
										</div>
										<p class="islabeya-prod-help" id="_regular_price-help">
											<?php esc_html_e( 'Tu ganancia:', 'temaislabeya' ); ?>
											<span class="vendor-earning simple-product" data-commission="<?php echo esc_attr( dokan()->commission->get_earning_by_product( $post_id ) ); ?>" data-product-id="<?php echo esc_attr( $post_id ); ?>"><span class="vendor-price"><?php echo wp_kses_post( wc_price( dokan()->commission->get_earning_by_product( $post_id ), array( 'decimals' => wc_get_price_decimals() ) ) ); ?></span></span>
										</p>
										<p class="islabeya-field-error" id="_regular_price-error" hidden></p>
									</div>

									<div class="islabeya-prod-field sale-price">
										<label class="islabeya-label" for="_sale_price"><?php esc_html_e( 'Precio en oferta', 'temaislabeya' ); ?></label>
										<div class="islabeya-prod-money">
											<span class="islabeya-prod-money__cur" aria-hidden="true"><?php echo esc_html( $currency ); ?></span>
											<input type="text" inputmode="decimal" name="_sale_price" id="_sale_price" class="islabeya-field wc_input_price dokan-product-sales-price" value="<?php echo esc_attr( wc_format_localized_price( $_sale_price ) ); ?>" placeholder="<?php echo esc_attr( $decimals ); ?>" autocomplete="off" aria-describedby="_sale_price-help _sale_price-error">
										</div>
										<p class="islabeya-prod-help" id="_sale_price-help">
											<button type="button" class="islabeya-link-button islabeya-prod-schedule" data-islabeya-schedule aria-expanded="<?php echo $show_schedule ? 'true' : 'false'; ?>" aria-controls="islabeya-prod-sale-dates"><?php esc_html_e( 'Programar las fechas de la oferta', 'temaislabeya' ); ?></button>
										</p>
										<p class="islabeya-field-error" id="_sale_price-error" hidden></p>
									</div>
								</div>

								<div class="dokan-product-less-price-alert dokan-hide" role="alert"><?php esc_html_e( 'Product price can\'t be less than the vendor fee!', 'dokan-lite' ); ?></div>

								<div id="islabeya-prod-sale-dates" class="islabeya-prod-grid2 sale_price_dates_fields"<?php echo $show_schedule ? '' : ' hidden'; ?>>
									<div class="islabeya-prod-field">
										<label class="islabeya-label" for="_sale_price_dates_from"><?php esc_html_e( 'La oferta empieza el', 'temaislabeya' ); ?></label>
										<input type="date" name="_sale_price_dates_from" id="_sale_price_dates_from" class="islabeya-field" value="<?php echo esc_attr( $_sale_price_dates_from ); ?>" aria-describedby="_sale_price_dates-error">
									</div>
									<div class="islabeya-prod-field">
										<label class="islabeya-label" for="_sale_price_dates_to"><?php esc_html_e( 'La oferta termina el', 'temaislabeya' ); ?></label>
										<input type="date" name="_sale_price_dates_to" id="_sale_price_dates_to" class="islabeya-field" value="<?php echo esc_attr( $_sale_price_dates_to ); ?>" aria-describedby="_sale_price_dates-error">
									</div>
									<p class="islabeya-field-error" id="_sale_price_dates-error" hidden></p>
								</div>

								<?php do_action( 'dokan_product_edit_after_pricing', $post, $post_id ); ?>
							</section>

							<section class="islabeya-prod-card dokan-product-short-description" aria-labelledby="islabeya-prod-desc-title">
								<h2 class="islabeya-prod-card__title" id="islabeya-prod-desc-title"><?php esc_html_e( 'Descripción', 'temaislabeya' ); ?></h2>
								<div class="islabeya-prod-field">
									<label class="islabeya-label" for="post_excerpt"><?php esc_html_e( 'Descripción corta', 'temaislabeya' ); ?></label>
									<?php
									wp_editor(
										$post_excerpt,
										'post_excerpt',
										apply_filters(
											'dokan_product_short_description',
											array(
												'editor_height' => 50,
												'quicktags' => true,
												'media_buttons' => false,
												'teeny' => false,
												'editor_class' => 'post_excerpt',
											)
										)
									);
									?>
								</div>
								<div class="islabeya-prod-field dokan-product-description">
									<label class="islabeya-label" for="post_content"><?php esc_html_e( 'Descripción completa', 'temaislabeya' ); ?></label>
									<?php
									wp_editor(
										$post_content,
										'post_content',
										apply_filters(
											'dokan_product_description',
											array(
												'editor_height' => 50,
												'quicktags' => true,
												'media_buttons' => false,
												'teeny' => false,
												'editor_class' => 'post_content',
											)
										)
									);
									?>
								</div>
							</section>

							<?php do_action( 'dokan_new_product_form', $post, $post_id ); ?>
							<?php do_action( 'dokan_product_edit_after_main', $post, $post_id ); ?>

							<?php islabeya_prod_delivery_card( $post_id ); ?>

							<?php do_action( 'dokan_product_edit_after_inventory_variants', $post, $post_id ); ?>

							<?php if ( $post_id ) : ?>
								<?php do_action( 'dokan_product_edit_after_options', $post_id ); ?>
							<?php endif; ?>
						</div>

						<?php wp_nonce_field( 'dokan_edit_product', 'dokan_edit_product_nonce' ); ?>
						<input type="hidden" name="dokan_product_id" id="dokan_product_id" value="<?php echo esc_attr( $post_id ); ?>" />
						<input type="hidden" name="dokan_update_product" value="<?php esc_attr_e( 'Save Product', 'dokan-lite' ); ?>"/>

						<div class="islabeya-prod-save">
							<a class="islabeya-btn islabeya-btn--secondary" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Volver a productos', 'temaislabeya' ); ?></a>
							<button type="submit" name="dokan_update_product" id="publish" class="islabeya-btn" value="<?php esc_attr_e( 'Save Product', 'dokan-lite' ); ?>"><?php esc_html_e( 'Save Product', 'dokan-lite' ); ?></button>
						</div>
					</form>
				<?php else : ?>
					<?php dokan_seller_not_enabled_notice(); ?>
				<?php endif; ?>
			<?php else : ?>
				<?php do_action( 'dokan_can_post_notice' ); ?>
			<?php endif; ?>
		</div>

		<?php do_action( 'dokan_product_content_inside_area_after' ); ?>
	</div>

	<?php
	do_action( 'dokan_dashboard_content_after' );
	do_action( 'dokan_after_product_content_area' );
	?>
</div>

<?php
do_action( 'dokan_dashboard_wrap_end' );
do_action( 'dokan_dashboard_wrap_after', $post, $post_id );

wp_reset_postdata();

if ( ! $from_shortcode ) {
	get_footer();
}
// phpcs:enable WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.WP.I18n.TextDomainMismatch
