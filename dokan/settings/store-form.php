<?php
/**
 * Ajustes de la tienda (WP-H4; sobrescribe dokan-lite/templates/settings/store-form.php).
 *
 * El formulario conserva el id `store-form`, el nonce `dokan_store_settings_nonce`, todos los nombres de campo de Dokan
 * (`dokan_banner`, `dokan_gravatar`, `dokan_store_name`, `dokan_address[...]`, `setting_phone`, `setting_show_email`,
 * `find_address`, `location`, `dokan_store_tnc_enable`, `dokan_store_tnc`, `dokan_store_time_enabled`, horario, avisos) y
 * todas sus acciones (`dokan_settings_before_form`… `dokan_settings_after_form`). Dokan guarda por AJAX
 * (`action=dokan_settings`): no cambia nada del guardado. Lo nuevo es la forma (tarjetas por sección, etiquetas, ayudas y
 * errores asociados), el teléfono con prefijo (el servidor lo compone en `setting_phone`), la subida de imágenes del
 * tema (inc/avatar.php) y la «Zona de riesgo» (inc/dokan-panel-settings.php).
 *
 * Variables de la plantilla: $current_user, $profile_info, $default_banner_url, $default_avatar_url.
 *
 * @see docs/pasos-wph4-ajustes.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- acciones, filtros y variables de Dokan que esta plantilla conserva.

$islabeya_logo_id    = ! empty( $profile_info['gravatar'] ) ? (int) $profile_info['gravatar'] : 0;
$islabeya_logo_url   = $islabeya_logo_id ? (string) wp_get_attachment_url( $islabeya_logo_id ) : '';
$islabeya_banner_id  = ! empty( $profile_info['banner'] ) ? (int) $profile_info['banner'] : 0;
$islabeya_banner     = $islabeya_banner_id ? (string) wp_get_attachment_url( $islabeya_banner_id ) : '';
$islabeya_name       = isset( $profile_info['store_name'] ) ? (string) $profile_info['store_name'] : '';
$islabeya_phone      = islabeya_account_phone_parts( isset( $profile_info['phone'] ) ? (string) $profile_info['phone'] : '' );
$islabeya_show_mail  = isset( $profile_info['show_email'] ) ? $profile_info['show_email'] : 'no';
$islabeya_enable_tnc = isset( $profile_info['enable_tnc'] ) ? $profile_info['enable_tnc'] : '';
$islabeya_tnc        = isset( $profile_info['store_tnc'] ) ? $profile_info['store_tnc'] : '';
$islabeya_map_loc    = isset( $profile_info['location'] ) ? $profile_info['location'] : '';
$islabeya_map_addr   = isset( $profile_info['find_address'] ) ? $profile_info['find_address'] : '';
$islabeya_show_time  = 'on' === dokan_get_option( 'store_open_close', 'dokan_appearance', 'on' );
$islabeya_times_on   = isset( $profile_info['dokan_store_time_enabled'] ) && 'yes' === $profile_info['dokan_store_time_enabled'];
$islabeya_all_times  = isset( $profile_info['dokan_store_time'] ) ? $profile_info['dokan_store_time'] : '';
$islabeya_tnc_on     = 'on' === dokan_get_option( 'seller_enable_terms_and_conditions', 'dokan_general', 'off' );
$islabeya_banner_w   = dokan_get_vendor_store_banner_width();
$islabeya_banner_h   = dokan_get_vendor_store_banner_height();
$islabeya_images     = array(
	array(
		'key'     => 'logo',
		'target'  => 'store_logo',
		'field'   => 'dokan_gravatar',
		'id'      => $islabeya_logo_id,
		'url'     => $islabeya_logo_url,
		'title'   => __( 'Logo de la tienda', 'temaislabeya' ),
		'help'    => __( 'JPG, PNG o WebP, de hasta 5 MB y mínimo 192 px de lado. Lo recortamos en cuadrado. Se guarda al subirlo.', 'temaislabeya' ),
		'pick'    => __( 'Elegir logo', 'temaislabeya' ),
		'remove'  => __( 'Quitar logo', 'temaislabeya' ),
		'preview' => __( 'Logo actual de la tienda', 'temaislabeya' ),
	),
	array(
		'key'     => 'banner',
		'target'  => 'store_banner',
		'field'   => 'dokan_banner',
		'id'      => $islabeya_banner_id,
		'url'     => $islabeya_banner,
		'title'   => __( 'Banner de la tienda', 'temaislabeya' ),
		/* translators: 1: ancho, 2: alto. */
		'help'    => sprintf( __( 'JPG, PNG o WebP, de hasta 5 MB. Medidas recomendadas: %1$d × %2$d px. Se guarda al subirlo.', 'temaislabeya' ), $islabeya_banner_w, $islabeya_banner_h ),
		'pick'    => __( 'Elegir banner', 'temaislabeya' ),
		'remove'  => __( 'Quitar banner', 'temaislabeya' ),
		'preview' => __( 'Banner actual de la tienda', 'temaislabeya' ),
	),
);

/** Pro puede sustituir la plantilla del horario (módulo de horarios de entrega). */
$islabeya_time_template = apply_filters( 'dokan_store_time_template', 'settings/store-time' );
$islabeya_time_args     = apply_filters(
	'dokan_store_time_arguments',
	array(
		'dokan_days'   => dokan_get_translated_days(),
		'store_info'   => $islabeya_all_times,
		'dokan_status' => array(
			'close' => __( 'Cerrada', 'temaislabeya' ),
			'open'  => __( 'Abierta', 'temaislabeya' ),
		),
	),
	$islabeya_all_times
);

do_action( 'dokan_settings_before_form', $current_user, $profile_info );
?>

<noscript>
	<p class="islabeya-set-flash islabeya-set-flash--error"><?php islabeya_icon( 'triangle-exclamation' ); ?><span><?php esc_html_e( 'Para guardar tus ajustes hace falta JavaScript. Actívalo en tu navegador y recarga la página.', 'temaislabeya' ); ?></span></p>
</noscript>

<form method="post" id="store-form" action="" class="dokan-form-horizontal islabeya-set-form" novalidate>

	<?php wp_nonce_field( 'dokan_store_settings_nonce' ); ?>

	<section class="islabeya-set-card" aria-labelledby="islabeya-set-images-title">
		<div class="islabeya-set-card__head">
			<h2 class="islabeya-set-card__title" id="islabeya-set-images-title"><?php esc_html_e( 'Imagen de la tienda', 'temaislabeya' ); ?></h2>
			<p class="islabeya-set-card__lead"><?php esc_html_e( 'Tu logo y tu banner aparecen en tu tienda para que te reconozcan.', 'temaislabeya' ); ?></p>
		</div>
		<div class="islabeya-set-images">
			<?php foreach ( $islabeya_images as $islabeya_img ) : ?>
				<?php $islabeya_pid = 'islabeya-set-' . $islabeya_img['key']; ?>
				<div class="islabeya-set-img islabeya-set-img--<?php echo esc_attr( $islabeya_img['key'] ); ?>" data-set-image data-target="<?php echo esc_attr( $islabeya_img['target'] ); ?>" data-kind="<?php echo esc_attr( $islabeya_img['key'] ); ?>" data-preview-label="<?php echo esc_attr( $islabeya_img['preview'] ); ?>"<?php echo 'banner' === $islabeya_img['key'] ? ' style="--islabeya-banner-ratio:' . esc_attr( $islabeya_banner_w . ' / ' . $islabeya_banner_h ) . '"' : ''; ?>>
					<input type="hidden" class="dokan-file-field" name="<?php echo esc_attr( $islabeya_img['field'] ); ?>" value="<?php echo esc_attr( $islabeya_img['id'] ); ?>" data-set-image-id>
					<div class="islabeya-set-img__preview" data-set-image-preview>
						<img src="<?php echo esc_url( $islabeya_img['url'] ); ?>" alt="<?php echo esc_attr( $islabeya_img['preview'] ); ?>"<?php echo $islabeya_img['url'] ? '' : ' hidden'; ?> data-set-image-img>
						<span class="islabeya-set-img__empty"<?php echo $islabeya_img['url'] ? ' hidden' : ''; ?> data-set-image-empty><?php islabeya_icon( 'camera' ); ?><span><?php esc_html_e( 'Sin imagen', 'temaislabeya' ); ?></span></span>
					</div>
					<div class="islabeya-set-img__body">
						<h3 class="islabeya-set-img__title"><?php echo esc_html( $islabeya_img['title'] ); ?></h3>
						<p class="islabeya-set-hint" id="<?php echo esc_attr( $islabeya_pid ); ?>-hint"><?php echo esc_html( $islabeya_img['help'] ); ?></p>
						<div class="islabeya-set-img__actions">
							<input class="islabeya-set-img__file" type="file" id="<?php echo esc_attr( $islabeya_pid ); ?>-file" accept="image/jpeg,image/png,image/webp" aria-describedby="<?php echo esc_attr( $islabeya_pid ); ?>-hint <?php echo esc_attr( $islabeya_pid ); ?>-err" data-set-image-file>
							<label class="islabeya-btn islabeya-btn--secondary islabeya-set-img__pick" for="<?php echo esc_attr( $islabeya_pid ); ?>-file"><?php islabeya_icon( 'upload' ); ?><span data-set-image-pick><?php echo esc_html( $islabeya_img['pick'] ); ?></span></label>
							<button type="button" class="islabeya-set-img__remove" data-set-image-remove<?php echo $islabeya_img['id'] ? '' : ' hidden'; ?>><?php echo esc_html( $islabeya_img['remove'] ); ?></button>
						</div>
						<p class="islabeya-field-error" id="<?php echo esc_attr( $islabeya_pid ); ?>-err" role="alert" hidden></p>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<?php do_action( 'dokan_settings_after_banner', $current_user, $profile_info ); ?>

	<section class="islabeya-set-card" aria-labelledby="islabeya-set-data-title">
		<div class="islabeya-set-card__head">
			<h2 class="islabeya-set-card__title" id="islabeya-set-data-title"><?php esc_html_e( 'Datos de la tienda', 'temaislabeya' ); ?></h2>
			<p class="islabeya-set-card__lead"><?php esc_html_e( 'Lo que ven tus compradores y cómo contactarte.', 'temaislabeya' ); ?></p>
		</div>
		<div class="islabeya-set-grid">
			<?php
			islabeya_set_field(
				array(
					'id'           => 'dokan_store_name',
					'name'         => 'dokan_store_name',
					'label'        => __( 'Nombre de la tienda', 'temaislabeya' ),
					'value'        => $islabeya_name,
					'required'     => true,
					'autocomplete' => 'organization',
					'maxlength'    => ISLABEYA_STORE_NAME_MAX,
					'hint'         => __( 'Es el nombre que verán tus compradores.', 'temaislabeya' ),
					'class'        => 'islabeya-set-field--wide',
				)
			);
			if ( function_exists( 'islabeya_store_type' ) ) {
				islabeya_set_field(
					array(
						'id'        => 'islabeya_store_type',
						'name'      => 'islabeya_store_type',
						'label'     => __( 'Tipo de tienda', 'temaislabeya' ),
						'value'     => islabeya_store_type( (int) $current_user ),
						'maxlength' => ISLABEYA_STORE_TYPE_MAX,
						'hint'      => __( 'Aparece bajo el nombre en el menú «Tiendas», junto al municipio. Por ejemplo: Combos y despensa.', 'temaislabeya' ),
						'class'     => 'islabeya-set-field--wide',
					)
				);
			}
			do_action( 'dokan_settings_after_store_name', $current_user, $profile_info );
			?>
			<div class="islabeya-set-field islabeya-set-field--wide">
				<span class="islabeya-label" id="islabeya-set-url-label"><?php esc_html_e( 'Dirección web de tu tienda', 'temaislabeya' ); ?></span>
				<p class="islabeya-set-url" aria-labelledby="islabeya-set-url-label"><a href="<?php echo esc_url( dokan_get_store_url( (int) $current_user ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( dokan_get_store_url( (int) $current_user ) ); ?><span class="islabeya-sr-only"> <?php esc_html_e( '(se abre en una pestaña nueva)', 'temaislabeya' ); ?></span></a></p>
				<p class="islabeya-set-hint"><?php esc_html_e( 'Se crea sola a partir del nombre cuando abres la tienda y no se cambia desde aquí.', 'temaislabeya' ); ?></p>
			</div>
			<div class="islabeya-set-field islabeya-set-field--wide">
				<label class="islabeya-label" for="islabeya-set-phone"><?php esc_html_e( 'Teléfono de la tienda', 'temaislabeya' ); ?> <span class="islabeya-set-optional"><?php esc_html_e( '(opcional)', 'temaislabeya' ); ?></span></label>
				<div class="islabeya-set-phone">
					<?php
					get_template_part(
						'template-parts/components/phone-prefix',
						null,
						array(
							'id'    => 'islabeya-set-phone-country',
							'name'  => 'islabeya_phone_country',
							'value' => $islabeya_phone['country'],
						)
					);
					?>
					<div class="islabeya-field-icon">
						<span class="islabeya-field-icon__icon"><?php islabeya_icon( 'phone' ); ?></span>
						<input class="islabeya-field" id="islabeya-set-phone" name="islabeya_phone_national" type="tel" autocomplete="tel-national" value="<?php echo esc_attr( $islabeya_phone['national'] ); ?>" placeholder="5 123 4567" aria-describedby="islabeya-set-phone-hint islabeya-set-phone-err">
					</div>
				</div>
				<input type="hidden" name="setting_phone" id="setting_phone" value="<?php echo esc_attr( isset( $profile_info['phone'] ) ? $profile_info['phone'] : '' ); ?>">
				<p class="islabeya-set-hint" id="islabeya-set-phone-hint"><?php esc_html_e( 'Elige el prefijo del país y escribe el número. Tus compradores lo ven en tu tienda.', 'temaislabeya' ); ?></p>
				<p class="islabeya-field-error" id="islabeya-set-phone-err" role="alert" hidden></p>
			</div>
			<?php do_action( 'dokan_settings_after_store_phone', $current_user, $profile_info ); ?>
			<?php do_action( 'dokan_settings_before_store_email', $current_user, $profile_info ); ?>
			<?php if ( ! dokan_is_vendor_info_hidden( 'email' ) ) : ?>
				<div class="islabeya-set-field islabeya-set-field--wide">
					<label class="islabeya-set-check">
						<input type="hidden" name="setting_show_email" value="no">
						<input type="checkbox" name="setting_show_email" value="yes"<?php checked( $islabeya_show_mail, 'yes' ); ?>>
						<span><?php esc_html_e( 'Mostrar mi correo en la tienda', 'temaislabeya' ); ?></span>
					</label>
					<p class="islabeya-set-hint"><?php esc_html_e( 'Si lo marcas, tus compradores podrán escribirte a tu correo.', 'temaislabeya' ); ?></p>
				</div>
			<?php endif; ?>
			<?php do_action( 'dokan_settings_after_store_email', $current_user, $profile_info ); ?>
			<?php do_action( 'dokan_settings_after_store_more_products', $current_user, $profile_info ); ?>
		</div>
	</section>

	<?php if ( ! function_exists( 'dokan_pro' ) || ! dokan_pro()->module->is_active( 'delivery_time' ) ) : ?>
		<?php
		$islabeya_verified = function_exists( 'dokan_pro' ) && dokan_pro()->module->is_active( 'vendor_verification' ) && isset( $profile_info['dokan_verification']['info']['store_address']['v_status'] ) && 'approved' === $profile_info['dokan_verification']['info']['store_address']['v_status'];
		?>
		<section class="islabeya-set-card" aria-labelledby="islabeya-set-address-title">
			<div class="islabeya-set-card__head">
				<h2 class="islabeya-set-card__title" id="islabeya-set-address-title"><?php esc_html_e( 'Dirección', 'temaislabeya' ); ?></h2>
				<p class="islabeya-set-card__lead"><?php esc_html_e( 'Es la dirección de tu tienda; la ven los compradores que recogen su pedido en el local.', 'temaislabeya' ); ?></p>
			</div>
			<?php dokan_seller_address_fields( $islabeya_verified ); ?>
		</section>
	<?php endif; ?>

	<?php do_action( 'dokan_settings_before_store_map', $current_user, $profile_info ); ?>

	<?php do_action( 'islabeya_set_after_address', $current_user ); ?>

	<?php if ( dokan_has_map_api_key() ) : ?>
		<section class="islabeya-set-card" aria-labelledby="islabeya-set-map-title">
			<div class="islabeya-set-card__head">
				<h2 class="islabeya-set-card__title" id="islabeya-set-map-title"><?php esc_html_e( 'Ubicación en el mapa', 'temaislabeya' ); ?></h2>
			</div>
			<div class="islabeya-set-map" id="setting_map">
				<?php
				dokan_get_template(
					'maps/dokan-maps-with-search.php',
					array(
						'map_location' => $islabeya_map_loc,
						'map_address'  => $islabeya_map_addr,
					)
				);
				?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $islabeya_tnc_on ) : ?>
		<section class="islabeya-set-card" aria-labelledby="islabeya-set-tnc-title">
			<div class="islabeya-set-card__head">
				<h2 class="islabeya-set-card__title" id="islabeya-set-tnc-title"><?php esc_html_e( 'Términos y condiciones de la tienda', 'temaislabeya' ); ?></h2>
				<p class="islabeya-set-card__lead"><?php esc_html_e( 'Tus reglas de compra, devoluciones y entrega. Se muestran en la página de tu tienda.', 'temaislabeya' ); ?></p>
			</div>
			<div class="islabeya-set-field">
				<label class="islabeya-set-check">
					<input type="checkbox" id="dokan_store_tnc_enable" name="dokan_store_tnc_enable" value="on"<?php checked( 'on', $islabeya_enable_tnc ); ?>>
					<span><?php esc_html_e( 'Mostrar mis términos y condiciones en la tienda', 'temaislabeya' ); ?></span>
				</label>
			</div>
			<div class="islabeya-set-field" id="dokan_tnc_text">
				<label class="islabeya-label" for="dokan_store_tnc"><?php esc_html_e( 'Texto de los términos', 'temaislabeya' ); ?> <span class="islabeya-label__required" aria-hidden="true">*</span></label>
				<?php
				wp_editor(
					$islabeya_tnc,
					'dokan_store_tnc',
					array(
						'editor_height' => 200,
						'media_buttons' => false,
						'teeny'         => true,
						'quicktags'     => false,
					)
				);
				?>
				<p class="islabeya-field-error" id="dokan_store_tnc-err" role="alert" hidden></p>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $islabeya_show_time ) : ?>
		<section class="islabeya-set-card" aria-labelledby="islabeya-set-time-title">
			<div class="islabeya-set-card__head">
				<h2 class="islabeya-set-card__title" id="islabeya-set-time-title"><?php esc_html_e( 'Horario de la tienda', 'temaislabeya' ); ?></h2>
				<p class="islabeya-set-card__lead"><?php esc_html_e( 'Indica cuándo atiendes para que tus compradores lo sepan.', 'temaislabeya' ); ?></p>
			</div>
			<div class="islabeya-set-field">
				<label class="islabeya-set-check" for="dokan-store-time-enable">
					<input type="checkbox" name="dokan_store_time_enabled" id="dokan-store-time-enable" value="yes"<?php checked( $islabeya_times_on ); ?> aria-controls="islabeya-set-schedule">
					<span><?php esc_html_e( 'Mi tienda tiene horario de apertura y cierre', 'temaislabeya' ); ?></span>
				</label>
			</div>
			<div class="islabeya-set-schedule" id="islabeya-set-schedule" data-set-schedule<?php echo $islabeya_times_on ? '' : ' hidden'; ?>>
				<?php dokan_get_template_part( $islabeya_time_template, '', $islabeya_time_args ); ?>
				<div class="islabeya-set-grid">
					<?php
					islabeya_set_field(
						array(
							'id'          => 'dokan_store_open_notice',
							'name'        => 'dokan_store_open_notice',
							'label'       => __( 'Aviso cuando la tienda está abierta', 'temaislabeya' ),
							'value'       => isset( $profile_info['dokan_store_open_notice'] ) ? $profile_info['dokan_store_open_notice'] : '',
							'placeholder' => __( 'La tienda está abierta', 'temaislabeya' ),
							'maxlength'   => 120,
						)
					);
					islabeya_set_field(
						array(
							'id'          => 'dokan_store_close_notice',
							'name'        => 'dokan_store_close_notice',
							'label'       => __( 'Aviso cuando la tienda está cerrada', 'temaislabeya' ),
							'value'       => isset( $profile_info['dokan_store_close_notice'] ) ? $profile_info['dokan_store_close_notice'] : '',
							'placeholder' => __( 'La tienda está cerrada', 'temaislabeya' ),
							'maxlength'   => 120,
						)
					);
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php do_action( 'dokan_settings_form_bottom', $current_user, $profile_info ); ?>

	<div class="islabeya-set-actions ajax_prev save">
		<input type="submit" name="dokan_update_store_settings" class="islabeya-btn" value="<?php esc_attr_e( 'Guardar cambios', 'temaislabeya' ); ?>">
	</div>
</form>

<?php do_action( 'dokan_settings_after_form', $current_user, $profile_info ); ?>

<?php islabeya_set_risk_zone(); ?>
