<?php
/**
 * Menú del panel del vendedor (WP-H1): los ítems reales de Dokan (islabeya_dsh_nav()). Se pinta dos veces:
 * barra lateral (escritorio) y cajón (móvil); en cada ancho solo una está a la vista.
 *
 * Args: items (array de islabeya_dsh_nav()), label (nombre accesible de la navegación).
 *
 * @see docs/pasos-wph1-panel.md
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_items = isset( $args['items'] ) ? (array) $args['items'] : array();
$islabeya_label = isset( $args['label'] ) ? $args['label'] : __( 'Panel del vendedor', 'temaislabeya' );
if ( ! $islabeya_items ) {
	return;
}
?>
<nav class="islabeya-dsh-nav" aria-label="<?php echo esc_attr( $islabeya_label ); ?>">
	<ul class="islabeya-dsh-nav__list">
		<?php foreach ( $islabeya_items as $islabeya_item ) : ?>
			<li class="islabeya-dsh-nav__item<?php echo $islabeya_item['current'] ? ' is-active' : ''; ?>">
				<a class="islabeya-dsh-nav__link" href="<?php echo esc_url( $islabeya_item['url'] ); ?>"<?php echo $islabeya_item['current'] ? ' aria-current="' . esc_attr( $islabeya_item['current'] ) . '"' : ''; ?><?php echo '_blank' === $islabeya_item['target'] ? ' target="_blank" rel="noopener"' : ''; ?>>
					<?php islabeya_icon( $islabeya_item['icon'] ); ?>
					<span class="islabeya-dsh-nav__label"><?php echo esc_html( $islabeya_item['title'] ); ?></span>
					<?php if ( $islabeya_item['count'] ) : ?>
						<span class="islabeya-dsh-nav__count"><span class="islabeya-sr-only"><?php esc_html_e( 'Pendientes:', 'temaislabeya' ); ?> </span><?php echo esc_html( number_format_i18n( $islabeya_item['count'] ) ); ?></span>
					<?php endif; ?>
				</a>
				<?php if ( $islabeya_item['sub'] ) : ?>
					<ul class="islabeya-dsh-nav__sub">
						<?php foreach ( $islabeya_item['sub'] as $islabeya_sub ) : ?>
							<li><a class="islabeya-dsh-nav__sublink" href="<?php echo esc_url( $islabeya_sub['url'] ); ?>"<?php echo $islabeya_sub['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $islabeya_sub['title'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
