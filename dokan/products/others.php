<?php
/**
 * Publicación y visibilidad del producto (WP-H2): estado, visibilidad, nota de compra y reseñas. Sustituye a
 * templates/products/others.php de Dokan; mismos nombres de campo (`post_status`, `_visibility`, `_purchase_note`,
 * `_enable_reviews`).
 *
 * @var int     $post_id
 * @var WP_Post $post
 * @var string  $post_status
 * @var string  $_visibility
 * @var array   $visibility_options
 * @var string  $class
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_statuses = dokan_get_available_post_status( $post->ID );
?>
<section class="islabeya-prod-card dokan-other-options dokan-edit-row <?php echo esc_attr( $class ); ?>" aria-labelledby="islabeya-prod-other-title">
	<h2 class="islabeya-prod-card__title" id="islabeya-prod-other-title"><?php esc_html_e( 'Publicación y visibilidad', 'temaislabeya' ); ?></h2>
	<p class="islabeya-prod-card__help"><?php esc_html_e( 'Un borrador solo lo ves tú; un producto publicado aparece en la tienda.', 'temaislabeya' ); ?></p>

	<div class="islabeya-prod-grid2">
		<div class="islabeya-prod-field">
			<label class="islabeya-label" for="post_status"><?php esc_html_e( 'Estado del producto', 'temaislabeya' ); ?></label>
			<?php
			echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
				array(
					'id'      => 'post_status',
					'name'    => 'post_status',
					'options' => $islabeya_statuses,
					'value'   => $post_status,
				)
			);
			?>
		</div>

		<div class="islabeya-prod-field">
			<label class="islabeya-label" for="_visibility"><?php esc_html_e( 'Visibilidad en la tienda', 'temaislabeya' ); ?></label>
			<?php
			echo islabeya_select_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML ya escapado por el componente.
				array(
					'id'      => '_visibility',
					'name'    => '_visibility',
					'options' => $visibility_options,
					'value'   => $_visibility,
				)
			);
			?>
		</div>
	</div>

	<div class="islabeya-prod-field">
		<label class="islabeya-label" for="_purchase_note"><?php esc_html_e( 'Nota de compra', 'temaislabeya' ); ?></label>
		<?php
		dokan_post_input_box(
			$post_id,
			'_purchase_note',
			array(
				'class'       => 'islabeya-field islabeya-prod-textarea',
				'placeholder' => __( 'Los clientes recibirán esta información en el correo de su pedido', 'temaislabeya' ),
			),
			'textarea'
		);
		?>
	</div>

	<div class="islabeya-prod-field">
		<?php
		dokan_post_input_box(
			$post_id,
			'_enable_reviews',
			array(
				'class' => 'islabeya-prod-check',
				'value' => 'open' === $post->comment_status ? 'yes' : 'no',
				'label' => __( 'Permitir reseñas del producto', 'temaislabeya' ),
			),
			'checkbox'
		);
		?>
	</div>
</section>
