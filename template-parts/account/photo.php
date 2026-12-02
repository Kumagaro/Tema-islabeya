<?php
/**
 * Foto de perfil o logo de la tienda (RF-220.CA1, T055). Sin JS es un formulario normal (POST multipart y vuelta a la
 * pestaña); account.js lo envía por AJAX (`islabeya_upload_image`) con vista previa y estado de carga.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_user   = wp_get_current_user();
$islabeya_logo   = islabeya_is_seller( $islabeya_user->ID );
$islabeya_target = $islabeya_logo ? 'store_logo' : 'avatar';
$islabeya_label  = $islabeya_logo ? __( 'Logo de la tienda', 'temaislabeya' ) : __( 'Foto de perfil', 'temaislabeya' );
$islabeya_img    = islabeya_image_current( $islabeya_user->ID, $islabeya_target );
$islabeya_info   = $islabeya_logo ? dokan_get_store_info( $islabeya_user->ID ) : array();
$islabeya_who    = $islabeya_logo ? (string) ( $islabeya_info['store_name'] ?? '' ) : islabeya_user_first_name( $islabeya_user );
$islabeya_error  = islabeya_image_form_error();
$islabeya_url    = islabeya_account_url( 'edit-account' );
$islabeya_nonce  = wp_create_nonce( 'islabeya_upload_image' );
?>
<div class="islabeya-photo" id="foto-perfil" data-photo data-target="<?php echo esc_attr( $islabeya_target ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-initial="<?php echo esc_attr( mb_strtoupper( mb_substr( $islabeya_who, 0, 1 ) ) ); ?>">
	<span class="islabeya-avatar islabeya-photo__preview" data-photo-preview>
		<?php
		if ( ! $islabeya_logo ) {
			islabeya_user_avatar( $islabeya_user );
		} elseif ( $islabeya_img ) {
			echo wp_get_attachment_image( $islabeya_img, 'full', false, array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- etiqueta img de WordPress.
		} else {
			echo '<span class="islabeya-avatar__initial">' . esc_html( mb_strtoupper( mb_substr( $islabeya_who, 0, 1 ) ) ) . '</span>';
		}
		?>
	</span>
	<div class="islabeya-photo__body">
		<h3 class="islabeya-photo__title"><?php echo esc_html( $islabeya_label ); ?></h3>
		<form class="islabeya-photo__form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( $islabeya_url ); ?>" data-photo-form>
			<label class="islabeya-upl" for="islabeya-photo-file">
				<span class="islabeya-upl__thumb"><?php islabeya_icon( 'camera' ); ?></span>
				<span class="islabeya-upl__text"><span class="islabeya-upl__title" data-upl-name><?php esc_html_e( 'Elige una imagen', 'temaislabeya' ); ?></span><span class="islabeya-upl__sub">JPG, PNG o WebP</span></span>
				<input class="islabeya-upl__input" id="islabeya-photo-file" type="file" name="file" accept="image/jpeg,image/png,image/webp" aria-describedby="islabeya-photo-hint islabeya-photo-error"<?php echo $islabeya_error ? ' aria-invalid="true"' : ''; ?> data-photo-file>
			</label>
			<span class="islabeya-photo__hint" id="islabeya-photo-hint"><?php esc_html_e( 'JPG, PNG o WebP, de hasta 5 MB. La recortamos en cuadrado.', 'temaislabeya' ); ?></span>
			<span class="islabeya-field-error islabeya-photo__error" id="islabeya-photo-error" role="alert" data-photo-error<?php echo $islabeya_error ? '' : ' hidden'; ?>><?php echo esc_html( $islabeya_error ); ?></span>
			<input type="hidden" name="nonce" value="<?php echo esc_attr( $islabeya_nonce ); ?>">
			<input type="hidden" name="target" value="<?php echo esc_attr( $islabeya_target ); ?>">
			<input type="hidden" name="islabeya_photo" value="upload">
			<button type="submit" class="islabeya-btn" data-photo-submit><?php esc_html_e( 'Subir foto', 'temaislabeya' ); ?></button>
		</form>
		<form class="islabeya-photo__remove" method="post" action="<?php echo esc_url( $islabeya_url ); ?>" data-photo-remove<?php echo $islabeya_img ? '' : ' hidden'; ?>>
			<input type="hidden" name="nonce" value="<?php echo esc_attr( $islabeya_nonce ); ?>">
			<input type="hidden" name="target" value="<?php echo esc_attr( $islabeya_target ); ?>">
			<input type="hidden" name="islabeya_photo" value="remove">
			<button type="submit" class="islabeya-photo__quit"><?php echo esc_html( $islabeya_logo ? __( 'Quitar logo', 'temaislabeya' ) : __( 'Quitar foto', 'temaislabeya' ) ); ?></button>
		</form>
	</div>
</div>
