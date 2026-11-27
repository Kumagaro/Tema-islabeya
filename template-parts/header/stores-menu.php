<?php
/**
 * Menú de tiendas (REF: "Menú de tiendas"), con el número de productos de cada una.
 *
 * @see RF-201
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_stores = islabeya_header_stores();
?>
<div id="islabeya-stores-menu" class="islabeya-dropdown" hidden>
	<div class="islabeya-dropdown__inner islabeya-dropdown__inner--stores">
		<div class="islabeya-dropdown__head">
			<span class="islabeya-dropdown__title"><?php esc_html_e( 'Tiendas en IslaBeya', 'temaislabeya' ); ?></span>
			<a class="islabeya-link-button islabeya-dropdown__more" href="<?php echo esc_url( islabeya_url( 'stores' ) ); ?>"><?php esc_html_e( 'Ver todas las tiendas', 'temaislabeya' ); ?></a>
		</div>
		<div class="islabeya-dropdown__grid islabeya-dropdown__grid--stores">
			<?php foreach ( $islabeya_stores as $islabeya_store ) : ?>
				<a class="islabeya-dropdown__store" href="<?php echo esc_url( $islabeya_store['url'] ); ?>">
					<span class="islabeya-dropdown__store-initial" aria-hidden="true">
						<?php if ( $islabeya_store['logo'] ) : ?>
							<img src="<?php echo esc_url( $islabeya_store['logo'] ); ?>" alt="" width="48" height="48" loading="lazy" decoding="async">
						<?php else : ?>
							<?php echo esc_html( $islabeya_store['initial'] ); ?>
						<?php endif; ?>
					</span>
					<span class="islabeya-dropdown__store-text">
						<span class="islabeya-dropdown__store-name"><?php echo esc_html( $islabeya_store['name'] ); ?></span>
						<?php if ( $islabeya_store['sub'] ) : ?>
							<span class="islabeya-dropdown__store-sub"><?php echo esc_html( $islabeya_store['sub'] ); ?></span>
						<?php endif; ?>
						<span class="islabeya-dropdown__store-count"><?php echo esc_html( islabeya_store_count_text( $islabeya_store['count'] ) ); ?></span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</div>
