<?php
/**
 * Aviso de «guardado» (REF: .ib-saved). Sin JS se queda en la página; account.js lo cambia por el diálogo.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_saved = islabeya_account_saved();
if ( ! $islabeya_saved ) {
	return;
}
?>
<div class="islabeya-acct__saved" role="status" data-account-saved>
	<?php islabeya_icon( 'circle-check' ); ?>
	<span><strong><?php echo esc_html( $islabeya_saved['title'] ); ?></strong> <?php echo esc_html( $islabeya_saved['text'] ); ?></span>
</div>
