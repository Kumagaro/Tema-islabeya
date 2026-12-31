<?php
/**
 * Compra de un producto variable (DV-13): el formulario nativo de WooCommerce con sus `select` y, encima,
 * un selector por atributo con el estilo de las opciones de la REF (los colores llevan muestra).
 * Sin JS se usan los `select` (P-047); con JS, product.js los oculta y los sincroniza con los botones.
 *
 * @see RF-214.CA5, DV-13, DT-11, T039
 *
 * @package WooCommerce\Templates
 * @version 6.1.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

$islabeya_variations = wp_json_encode( $available_variations );
$islabeya_variations = function_exists( 'wc_esc_json' ) ? wc_esc_json( $islabeya_variations ) : _wp_specialchars( $islabeya_variations, ENT_QUOTES, 'UTF-8', true );

$islabeya_action = apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- filtro de WooCommerce.

do_action( 'woocommerce_before_add_to_cart_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
?>
<form class="variations_form cart islabeya-buy" action="<?php echo esc_url( $islabeya_action ); ?>" method="post" enctype="multipart/form-data" data-product_id="<?php echo absint( $product->get_id() ); ?>" data-product_variations="<?php echo $islabeya_variations; // phpcs:ignore WordPress.Security.EscapeOutput -- escapado con wc_esc_json. ?>">
	<?php do_action( 'woocommerce_before_variations_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>

	<?php if ( empty( $available_variations ) && false !== $available_variations ) : ?>
		<p class="islabeya-buy__qty"><span class="islabeya-buy__stock islabeya-buy__stock--out"><?php esc_html_e( 'Agotado', 'temaislabeya' ); ?></span></p>
	<?php else : ?>
		<div class="variations islabeya-variations">
			<?php foreach ( $attributes as $islabeya_attr => $islabeya_options ) : ?>
				<?php
				$islabeya_key   = sanitize_title( $islabeya_attr );
				$islabeya_terms = taxonomy_exists( $islabeya_attr ) ? wc_get_product_terms( $product->get_id(), $islabeya_attr, array( 'fields' => 'all' ) ) : array();
				$islabeya_list  = array();
				if ( $islabeya_terms ) {
					foreach ( $islabeya_terms as $islabeya_term ) {
						if ( in_array( $islabeya_term->slug, $islabeya_options, true ) ) {
							$islabeya_list[ $islabeya_term->slug ] = $islabeya_term->name;
						}
					}
				} else {
					foreach ( $islabeya_options as $islabeya_option ) {
						$islabeya_list[ $islabeya_option ] = $islabeya_option;
					}
				}

				$islabeya_shots = array(); // Color: valor => foto propia de una de sus variaciones.
				$islabeya_color = false !== strpos( $islabeya_key, 'color' );
				if ( $islabeya_color ) {
					foreach ( $product->get_children() as $islabeya_child ) {
						$islabeya_var = wc_get_product( $islabeya_child );
						$islabeya_img = $islabeya_var ? (int) $islabeya_var->get_image_id( 'edit' ) : 0;
						if ( $islabeya_img && 'publish' === $islabeya_var->get_status() ) {
							$islabeya_shots += array( (string) ( $islabeya_var->get_attributes()[ $islabeya_key ] ?? '' ) => $islabeya_img );
						}
					}
				}
				?>
				<div class="islabeya-variation">
					<label class="islabeya-variation__label" id="islabeya-label-<?php echo esc_attr( $islabeya_key ); ?>" for="<?php echo esc_attr( $islabeya_key ); ?>"><?php echo esc_html( wc_attribute_label( $islabeya_attr ) ); ?></label>
					<div class="islabeya-variation__select">
						<?php
						wc_dropdown_variation_attribute_options(
							array(
								'options'   => $islabeya_options,
								'attribute' => $islabeya_attr,
								'product'   => $product,
							)
						);
						?>
					</div>
					<div class="islabeya-opts<?php echo $islabeya_color ? ' islabeya-opts--color' : ''; ?>" role="group" aria-labelledby="islabeya-label-<?php echo esc_attr( $islabeya_key ); ?>" data-islabeya-opts="attribute_<?php echo esc_attr( $islabeya_key ); ?>">
						<?php foreach ( $islabeya_list as $islabeya_value => $islabeya_name ) : ?>
							<?php
							$islabeya_hex  = islabeya_get_color_hex( $islabeya_name );
							$islabeya_shot = $islabeya_shots[ $islabeya_value ] ?? 0;
							?>
							<button type="button" class="islabeya-opt" data-value="<?php echo esc_attr( $islabeya_value ); ?>" aria-pressed="false"
								<?php if ( $islabeya_shot ) : ?>
									data-src="<?php echo esc_url( (string) wp_get_attachment_image_url( $islabeya_shot, 'woocommerce_single' ) ); ?>"
									data-srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $islabeya_shot, 'woocommerce_single' ) ); ?>"
									data-full="<?php echo esc_url( (string) wp_get_attachment_image_url( $islabeya_shot, 'full' ) ); ?>"
								<?php endif; ?>
								>
								<?php if ( $islabeya_shot ) : ?>
									<?php echo wp_get_attachment_image( $islabeya_shot, 'woocommerce_gallery_thumbnail', false, array( 'alt' => '' ) ); ?>
								<?php elseif ( $islabeya_hex ) : ?>
									<span class="islabeya-opt__swatch" style="background: <?php echo esc_attr( $islabeya_hex ); ?>" aria-hidden="true"></span>
								<?php endif; ?>
								<?php echo esc_html( $islabeya_name ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endforeach; ?>
			<a class="reset_variations islabeya-variations__reset" href="#" hidden><?php esc_html_e( 'Limpiar selección', 'temaislabeya' ); ?></a>
		</div>

		<?php do_action( 'woocommerce_after_variations_table' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>

		<div class="single_variation_wrap">
			<?php
			do_action( 'woocommerce_before_single_variation' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
			do_action( 'woocommerce_single_variation' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce (precio y botones de la variación).
			do_action( 'woocommerce_after_single_variation' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
			?>
		</div>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_variations_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce. ?>
</form>
<?php
do_action( 'woocommerce_after_add_to_cart_form' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho de WooCommerce.
