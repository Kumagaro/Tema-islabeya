<?php
/**
 * Diálogo modal (REF: CONFIRMAR ELIMINAR, CERRAR SESIÓN, DATOS GUARDADOS y NUEVA FOTO DE PERFIL).
 *
 * Se imprime oculto, como hijo directo de <body> (en wp_footer), y lo abre islabeyaCore.openDialog().
 * Cada botón cierra el diálogo y devuelve su "value" a quien lo abrió.
 *
 * Argumentos ($args):
 * - id         (string, obligatorio) Identificador único del diálogo.
 * - role       (string) "alertdialog" (por defecto) o "dialog".
 * - wide       (bool)   Variante ancha de "Confirmar eliminar".
 * - icon       (string) Símbolo del sprite; icon_tone: "danger" o "success"; icon_size en px.
 * - title      (string) Título.
 * - text       (string) Texto; admite HTML básico (<strong>).
 * - media      (string) HTML antes del texto (vista previa de la foto).
 * - actions    (array)  Lista de [ label, variant: primary|secondary|danger, value, icon ].
 *
 * @see RF-222, DT-19
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_args = wp_parse_args(
	$args,
	array(
		'id'        => '',
		'role'      => 'alertdialog',
		'wide'      => false,
		'icon'      => '',
		'icon_tone' => '',
		'icon_size' => 36,
		'title'     => '',
		'text'      => '',
		'media'     => '',
		'actions'   => array(),
	)
);

if ( '' === $islabeya_args['id'] ) {
	return;
}

$islabeya_dialog_id = $islabeya_args['id'];
$islabeya_classes   = 'islabeya-dialog' . ( $islabeya_args['wide'] ? ' islabeya-dialog--wide' : '' );
?>
<div class="<?php echo esc_attr( $islabeya_classes ); ?>" id="<?php echo esc_attr( $islabeya_dialog_id ); ?>" hidden>
	<div class="islabeya-dialog__backdrop" data-islabeya-dialog-close="" aria-hidden="true"></div>
	<div class="islabeya-dialog__box" role="<?php echo esc_attr( 'dialog' === $islabeya_args['role'] ? 'dialog' : 'alertdialog' ); ?>" aria-modal="true" aria-labelledby="<?php echo esc_attr( $islabeya_dialog_id . '-title' ); ?>"<?php echo $islabeya_args['text'] ? ' aria-describedby="' . esc_attr( $islabeya_dialog_id . '-text' ) . '"' : ''; ?> tabindex="-1">
		<?php if ( $islabeya_args['icon'] ) : ?>
			<span class="islabeya-dialog__icon<?php echo $islabeya_args['icon_tone'] ? ' islabeya-dialog__icon--' . esc_attr( $islabeya_args['icon_tone'] ) : ''; ?>" style="--islabeya-dialog-icon-size: <?php echo (int) $islabeya_args['icon_size']; ?>px" aria-hidden="true">
				<?php islabeya_icon( $islabeya_args['icon'] ); ?>
			</span>
		<?php endif; ?>
		<h2 class="islabeya-dialog__title" id="<?php echo esc_attr( $islabeya_dialog_id . '-title' ); ?>"><?php echo esc_html( $islabeya_args['title'] ); ?></h2>
		<?php echo wp_kses_post( $islabeya_args['media'] ); ?>
		<?php if ( $islabeya_args['text'] ) : ?>
			<p class="islabeya-dialog__text" id="<?php echo esc_attr( $islabeya_dialog_id . '-text' ); ?>"><?php echo wp_kses( $islabeya_args['text'], array( 'strong' => array( 'data-islabeya-cart-remove-name' => true ) ) ); ?></p>
		<?php endif; ?>
		<div class="islabeya-dialog__actions">
			<?php foreach ( $islabeya_args['actions'] as $islabeya_action ) : ?>
				<?php
				$islabeya_action  = wp_parse_args(
					$islabeya_action,
					array(
						'label'   => '',
						'variant' => 'primary',
						'value'   => '',
						'icon'    => '',
					)
				);
				$islabeya_btn_cls = 'islabeya-btn' . ( 'primary' === $islabeya_action['variant'] ? '' : ' islabeya-btn--' . $islabeya_action['variant'] );
				?>
				<button type="button" class="<?php echo esc_attr( $islabeya_btn_cls ); ?>" data-islabeya-dialog-close="<?php echo esc_attr( $islabeya_action['value'] ); ?>">
					<?php
					if ( $islabeya_action['icon'] ) {
						islabeya_icon( $islabeya_action['icon'] );
					}
					echo esc_html( $islabeya_action['label'] );
					?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
</div>
