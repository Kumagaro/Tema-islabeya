<?php
/**
 * Bloque «intro»: párrafos de apertura sin título.
 *
 * @param array $args { parrafos: string[] }
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="islabeya-pe__sec islabeya-pe__intro">
	<?php foreach ( (array) ( $args['parrafos'] ?? array() ) as $islabeya_p ) : ?>
		<p><?php echo wp_kses_post( islabeya_pe_text( $islabeya_p ) ); ?></p>
	<?php endforeach; ?>
</section>
