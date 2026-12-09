<?php
/**
 * "Ordenar por" de los listados y de la lista de favoritos (REF: sortOpts). Es un <details> con enlaces:
 * funciona sin JS (RF-213.CA1).
 *
 * Args: 'options' (clave => array( etiqueta, URL )) y 'current' (clave elegida).
 *
 * @see RF-213, T036
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_options = $args['options'] ?? array();
$islabeya_current = $args['current'] ?? '';
if ( ! isset( $islabeya_options[ $islabeya_current ] ) ) {
	return;
}
?>
<span class="islabeya-sort__label" aria-hidden="true"><?php esc_html_e( 'Ordenar por', 'temaislabeya' ); ?></span>
<details class="islabeya-sort" data-islabeya-sort>
	<summary class="islabeya-sort__btn">
		<span class="islabeya-sr-only"><?php esc_html_e( 'Ordenar por:', 'temaislabeya' ); ?> </span>
		<span class="islabeya-sort__value"><?php echo esc_html( $islabeya_options[ $islabeya_current ][0] ); ?></span>
		<?php islabeya_icon( 'chevron-down', 'islabeya-sort__chev' ); ?>
	</summary>
	<ul class="islabeya-sort__menu">
		<?php foreach ( $islabeya_options as $islabeya_key => $islabeya_option ) : ?>
			<li>
				<a class="islabeya-sort__opt" href="<?php echo esc_url( $islabeya_option[1] ); ?>"<?php echo $islabeya_key === $islabeya_current ? ' aria-current="true"' : ''; ?>>
					<span><?php echo esc_html( $islabeya_option[0] ); ?></span>
					<?php islabeya_icon( 'check', 'islabeya-sort__check' ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</details>
