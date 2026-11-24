<?php
/**
 * Valoraciones de la ficha (DV-12): tarjeta "Valoraciones" bajo "Descripción", con la media en estrellas,
 * el número, la lista (inicial, nombre, fecha, estrellas y texto) y el formulario. Quién puede valorar lo
 * fijan los ajustes de WooCommerce (RF-214.CA6).
 *
 * El autor lleva su inicial (shortcut: la foto de perfil de RF-220.CA1 llega con Mi cuenta, F4).
 *
 * @see RF-214.CA6, DV-12, T039
 *
 * @package WooCommerce\Templates
 * @version 4.3.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! comments_open() && ! $product->get_review_count() ) {
	return;
}

$islabeya_count = $product->get_review_count();
?>
<section id="reviews" class="islabeya-pcard-box islabeya-reviews" aria-labelledby="islabeya-h-reviews">
	<h2 id="islabeya-h-reviews" class="islabeya-pcard-box__title"><?php esc_html_e( 'Valoraciones', 'temaislabeya' ); ?></h2>

	<?php if ( $islabeya_count ) : ?>
		<p class="islabeya-reviews__avg">
			<?php echo wc_get_rating_html( $product->get_average_rating(), $islabeya_count ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce. ?>
			<strong><?php echo esc_html( number_format_i18n( (float) $product->get_average_rating(), 1 ) ); ?></strong>
			<?php /* translators: %s: número de valoraciones. */ ?>
			<span><?php echo esc_html( sprintf( _n( '%s valoración', '%s valoraciones', $islabeya_count, 'temaislabeya' ), number_format_i18n( $islabeya_count ) ) ); ?></span>
		</p>
		<ol class="islabeya-reviews__list">
			<?php
			wp_list_comments(
				array(
					'callback' => static function ( $comment ) {
						$name   = get_comment_author( $comment );
						$rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
						?>
						<li id="comment-<?php comment_ID(); ?>" class="islabeya-review">
							<span class="islabeya-review__avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $name, 0, 1 ) ) ); ?></span>
							<div class="islabeya-review__body">
								<p class="islabeya-review__meta">
									<strong><?php echo esc_html( $name ); ?></strong>
									<time datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></time>
								</p>
								<?php if ( $rating ) : ?>
									<?php echo wc_get_rating_html( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput -- HTML de WooCommerce. ?>
								<?php endif; ?>
								<?php if ( '0' === $comment->comment_approved ) : ?>
									<p class="islabeya-review__pending"><?php esc_html_e( 'Tu valoración está pendiente de aprobación.', 'temaislabeya' ); ?></p>
								<?php endif; ?>
								<div class="islabeya-review__text"><?php comment_text( $comment ); ?></div>
							</div>
						<?php
					},
					'style'    => 'ol',
				)
			);
		?>
		</ol>
		<?php
		the_comments_pagination(
			array(
				'prev_text' => '‹',
				'next_text' => '›',
			)
		);
		?>
	<?php else : ?>
		<p class="islabeya-reviews__none"><?php esc_html_e( 'Todavía no hay valoraciones.', 'temaislabeya' ); ?></p>
	<?php endif; ?>

	<?php if ( 'no' === get_option( 'woocommerce_review_rating_verification_required' ) || wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) : ?>
		<div class="islabeya-reviews__form">
			<?php
			$islabeya_fields = array(
				'author' => '<p class="comment-form-author"><label for="author">' . esc_html__( 'Nombre', 'temaislabeya' ) . ' <span class="required">*</span></label><input id="author" name="author" type="text" autocomplete="name" value="" size="30" required></p>',
				'email'  => '<p class="comment-form-email"><label for="email">' . esc_html__( 'Correo electrónico', 'temaislabeya' ) . ' <span class="required">*</span></label><input id="email" name="email" type="email" autocomplete="email" value="" size="30" required></p>',
			);
			$islabeya_rating = '';
			if ( wc_review_ratings_enabled() ) {
				$islabeya_rating = '<p class="comment-form-rating"><label for="rating">' . esc_html__( 'Tu valoración', 'temaislabeya' ) . ( wc_review_ratings_required() ? ' <span class="required">*</span>' : '' ) . '</label><select name="rating" id="rating"' . ( wc_review_ratings_required() ? ' required' : '' ) . '>
					<option value="">' . esc_html__( 'Elige…', 'temaislabeya' ) . '</option>
					<option value="5">' . esc_html__( '5 — Excelente', 'temaislabeya' ) . '</option>
					<option value="4">' . esc_html__( '4 — Buena', 'temaislabeya' ) . '</option>
					<option value="3">' . esc_html__( '3 — Normal', 'temaislabeya' ) . '</option>
					<option value="2">' . esc_html__( '2 — Regular', 'temaislabeya' ) . '</option>
					<option value="1">' . esc_html__( '1 — Mala', 'temaislabeya' ) . '</option>
				</select></p>';
			}
			comment_form(
				array(
					/* translators: %s: nombre del producto. */
					'title_reply'         => $islabeya_count ? esc_html__( 'Escribe una valoración', 'temaislabeya' ) : sprintf( esc_html__( 'Sé el primero en valorar “%s”', 'temaislabeya' ), get_the_title() ),
					'title_reply_before'  => '<h3 id="reply-title" class="islabeya-reviews__form-title">',
					'title_reply_after'   => '</h3>',
					'comment_notes_after' => '',
					'label_submit'        => esc_html__( 'Enviar valoración', 'temaislabeya' ),
					'class_submit'        => 'islabeya-btn',
					'submit_button'       => '<button name="%1$s" type="submit" id="%2$s" class="%3$s">%4$s</button>',
					'submit_field'        => '<p class="form-submit">%1$s %2$s</p>',
					'logged_in_as'        => '',
					'fields'              => $islabeya_fields,
					'comment_field'       => $islabeya_rating . '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Tu opinión', 'temaislabeya' ) . ' <span class="required">*</span></label><textarea id="comment" name="comment" cols="45" rows="5" required></textarea></p>',
					'must_log_in'         => '<p class="must-log-in">' . sprintf(
						/* translators: %s: URL de acceso. */
						wp_kses_post( __( 'Para valorar tienes que <a href="%s">iniciar sesión</a>.', 'temaislabeya' ) ),
						esc_url( wc_get_page_permalink( 'myaccount' ) )
					) . '</p>',
				)
			);
			?>
		</div>
	<?php else : ?>
		<p class="islabeya-reviews__none"><?php esc_html_e( 'Solo pueden valorar los clientes que han comprado este producto.', 'temaislabeya' ); ?></p>
	<?php endif; ?>
</section>
