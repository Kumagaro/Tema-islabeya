<?php
/**
 * Aviso de éxito de Dokan (WP-H2) con el aviso del panel: texto con rol de estado para lectores de pantalla y, si Dokan lo
 * pide (deleted), botón de cierre con nombre accesible. Sustituye a templates/global/dokan-success.php de Dokan.
 *
 * @var string $message Texto del aviso.
 * @var bool   $deleted Si se puede cerrar.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="dokan-alert dokan-alert-success islabeya-prod-notice" role="status" data-islabeya-toast>
	<div><strong><?php echo wp_kses_post( $message ); ?></strong></div>
	<?php if ( ! empty( $deleted ) ) : ?>
		<button type="button" class="dokan-close" data-dismiss="alert" aria-label="<?php esc_attr_e( 'Cerrar aviso', 'temaislabeya' ); ?>"><span aria-hidden="true">&times;</span></button>
	<?php endif; ?>
</div>
