<?php
/**
 * Menú de categorías a todo el ancho (REF: "Menú de categorías").
 *
 * @see RF-201, RF-206.CA1
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_categories = islabeya_header_categories();
?>
<div id="islabeya-mega-menu" class="islabeya-dropdown" hidden>
	<div class="islabeya-dropdown__inner islabeya-dropdown__inner--cats">
		<div class="islabeya-dropdown__col">
			<span class="islabeya-dropdown__title"><?php esc_html_e( 'Categorías', 'temaislabeya' ); ?></span>
			<div class="islabeya-dropdown__grid islabeya-dropdown__grid--cats">
				<?php foreach ( $islabeya_categories as $islabeya_cat ) : ?>
					<a class="islabeya-dropdown__cat" href="<?php echo esc_url( $islabeya_cat['url'] ); ?>">
						<span class="islabeya-dropdown__cat-icon"><?php islabeya_icon( $islabeya_cat['icon'] ); ?></span>
						<span class="islabeya-dropdown__cat-text">
							<span class="islabeya-dropdown__cat-name"><?php echo esc_html( $islabeya_cat['name'] ); ?></span>
							<?php if ( $islabeya_cat['sub'] ) : ?>
								<span class="islabeya-dropdown__cat-sub"><?php echo esc_html( $islabeya_cat['sub'] ); ?></span>
							<?php endif; ?>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
			<a class="islabeya-link-button islabeya-dropdown__all" href="<?php echo esc_url( islabeya_url( 'shop' ) ); ?>"><?php esc_html_e( 'Ver todos los productos', 'temaislabeya' ); ?></a>
		</div>
	</div>
</div>
