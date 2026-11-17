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
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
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

if ( '' === $args['id'] ) {
	return;
}

$dialog_id = $args['id'];
$classes   = 'islabeya-dialog' . ( $args['wide'] ? ' islabeya-dialog--wide' : '' );
?>
<div class="<?php echo esc_attr( $classes ); ?>" id="<?php echo esc_attr( $dialog_id ); ?>" hidden>
	<div class="islabeya-dialog__backdrop" data-islabeya-dialog-close="" aria-hidden="true"></div>
	<div class="islabeya-dialog__box" role="<?php echo esc_attr( 'dialog' === $args['role'] ? 'dialog' : 'alertdialog' ); ?>" aria-modal="true" aria-labelledby="<?php echo esc_attr( $dialog_id . '-title' ); ?>"<?php echo $args['text'] ? ' aria-describedby="' . esc_attr( $dialog_id . '-text' ) . '"' : ''; ?> tabindex="-1">
		<?php if ( $args['icon'] ) : ?>
			<span class="islabeya-dialog__icon<?php echo $args['icon_tone'] ? ' islabeya-dialog__icon--' . esc_attr( $args['icon_tone'] ) : ''; ?>" style="--islabeya-dialog-icon-size: <?php echo (int) $args['icon_size']; ?>px" aria-hidden="true">
				<?php islabeya_icon( $args['icon'] ); ?>
			</span>
		<?php endif; ?>
		<h2 class="islabeya-dialog__title" id="<?php echo esc_attr( $dialog_id . '-title' ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
		<?php echo wp_kses_post( $args['media'] ); ?>
		<?php if ( $args['text'] ) : ?>
			<p class="islabeya-dialog__text" id="<?php echo esc_attr( $dialog_id . '-text' ); ?>"><?php echo wp_kses( $args['text'], array( 'strong' => array() ) ); ?></p>
		<?php endif; ?>
		<div class="islabeya-dialog__actions">
			<?php foreach ( $args['actions'] as $action ) : ?>
				<?php
				$action  = wp_parse_args( $action, array( 'label' => '', 'variant' => 'primary', 'value' => '', 'icon' => '' ) );
				$btn_cls = 'islabeya-btn' . ( 'primary' === $action['variant'] ? '' : ' islabeya-btn--' . $action['variant'] );
				?>
				<button type="button" class="<?php echo esc_attr( $btn_cls ); ?>" data-islabeya-dialog-close="<?php echo esc_attr( $action['value'] ); ?>">
					<?php
					if ( $action['icon'] ) {
						islabeya_icon( $action['icon'] );
					}
					echo esc_html( $action['label'] );
					?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
</div>
