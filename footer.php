<?php
/**
 * Pie del sitio y botón flotante de WhatsApp (REF: <!-- FOOTER --> y <!-- WHATSAPP -->).
 *
 * @see RF-211, RF-223, DV-01 (C8)
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

// Panel del vendedor (WP-H1): sin el pie del sitio; el panel cierra su propio documento.
if ( islabeya_dokan_shell_enabled() ) {
	return;
}

$islabeya_phone    = islabeya_contact( 'phone' );
$islabeya_email    = islabeya_contact( 'email' );
$islabeya_whatsapp = islabeya_contact( 'whatsapp' );
?>
<footer class="islabeya-footer">
	<div class="islabeya-footer__inner">
		<div class="islabeya-footer__cols">
			<div class="islabeya-footer__brand">
				<?php islabeya_logo( 'islabeya-footer__logo' ); ?>
				<span class="islabeya-sr-only">IslaBeya</span>
				<p class="islabeya-footer__slogan">
					<?php
					/* translators: %s: palabra destacada ("necesites"). */
					printf( esc_html__( 'Lo que %s, estés donde estés.', 'temaislabeya' ), '<span class="islabeya-footer__slogan-strong">' . esc_html__( 'necesites', 'temaislabeya' ) . '</span>' );
					?>
				</p>
				<div class="islabeya-footer__social" role="group" aria-label="<?php esc_attr_e( 'Redes sociales', 'temaislabeya' ); ?>">
					<?php if ( islabeya_contact( 'facebook' ) ) : ?>
						<a class="islabeya-footer__social-link" href="<?php echo esc_url( islabeya_contact( 'facebook' ) ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'IslaBeya en Facebook', 'temaislabeya' ); ?>"><?php islabeya_icon( 'facebook-f' ); ?></a>
					<?php endif; ?>
					<?php if ( islabeya_contact( 'instagram' ) ) : ?>
						<a class="islabeya-footer__social-link" href="<?php echo esc_url( islabeya_contact( 'instagram' ) ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'IslaBeya en Instagram', 'temaislabeya' ); ?>"><?php islabeya_icon( 'instagram' ); ?></a>
					<?php endif; ?>
				</div>
			</div>

			<nav class="islabeya-footer__col islabeya-footer__col--shop" aria-label="<?php esc_attr_e( 'Comprar', 'temaislabeya' ); ?>">
				<span class="islabeya-footer__title"><?php esc_html_e( 'Comprar', 'temaislabeya' ); ?></span>
				<a href="<?php echo esc_url( islabeya_url( 'shop' ) ); ?>"><?php esc_html_e( 'Todos los productos', 'temaislabeya' ); ?></a>
				<a href="<?php echo esc_url( islabeya_url( 'offers' ) ); ?>"><?php esc_html_e( 'Ofertas', 'temaislabeya' ); ?></a>
				<a href="<?php echo esc_url( islabeya_url( 'stores' ) ); ?>"><?php esc_html_e( 'Tiendas', 'temaislabeya' ); ?></a>
				<a href="<?php echo esc_url( islabeya_url( 'tracking' ) ); ?>"><?php esc_html_e( 'Rastrea tu envío', 'temaislabeya' ); ?></a>
			</nav>

			<nav class="islabeya-footer__col islabeya-footer__col--links" aria-label="<?php esc_attr_e( 'Enlaces', 'temaislabeya' ); ?>">
				<span class="islabeya-footer__title"><?php esc_html_e( 'Enlaces', 'temaislabeya' ); ?></span>
				<?php $islabeya_about = islabeya_pe_published( 'sobre-nosotros' ); // Solo con la página publicada: al publicarla aparece sola. ?>
				<?php if ( $islabeya_about ) : ?>
					<a href="<?php echo esc_url( get_permalink( $islabeya_about ) ); ?>"><?php esc_html_e( 'Sobre nosotros', 'temaislabeya' ); ?></a>
				<?php endif; ?>
				<?php $islabeya_guides = islabeya_pe_guides_index(); ?>
				<?php if ( $islabeya_guides ) : ?>
					<a href="<?php echo esc_url( get_permalink( $islabeya_guides ) ); ?>"><?php echo esc_html( get_the_title( $islabeya_guides ) ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( islabeya_url( 'returns' ) ); ?>"><?php esc_html_e( 'Política de devoluciones', 'temaislabeya' ); ?></a>
				<a href="<?php echo esc_url( islabeya_url( 'privacy' ) ); ?>"><?php esc_html_e( 'Política de privacidad', 'temaislabeya' ); ?></a>
				<a href="<?php echo esc_url( islabeya_url( 'terms' ) ); ?>"><?php esc_html_e( 'Términos y condiciones', 'temaislabeya' ); ?></a>
				<?php $islabeya_panel = islabeya_seller_link(); ?>
				<a class="islabeya-footer__sell" href="<?php echo esc_url( $islabeya_panel ? $islabeya_panel['url'] : islabeya_seller_sell_url() ); ?>"><?php echo $islabeya_panel ? esc_html( $islabeya_panel['label'] ) : esc_html__( 'Vender en IslaBeya', 'temaislabeya' ); ?></a>
			</nav>

			<div class="islabeya-footer__col islabeya-footer__col--contact">
				<span class="islabeya-footer__title"><?php esc_html_e( 'Contacto', 'temaislabeya' ); ?></span>
				<?php if ( $islabeya_phone ) : ?>
					<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $islabeya_phone ) ); ?>"><?php echo esc_html( $islabeya_phone ); ?></a>
				<?php endif; ?>
				<?php if ( $islabeya_email ) : ?>
					<a href="<?php echo esc_url( 'mailto:' . $islabeya_email ); ?>"><?php echo esc_html( $islabeya_email ); ?></a>
				<?php endif; ?>
				<span class="islabeya-footer__address"><?php echo esc_html( islabeya_contact( 'address' ) ); ?></span>
			</div>
		</div>
		<?php /* translators: %s: año actual. */ ?>
		<div class="islabeya-footer__copy"><?php echo esc_html( sprintf( __( '© %s IslaBeya. Todos los derechos reservados.', 'temaislabeya' ), wp_date( 'Y' ) ) ); ?></div>
	</div>
</footer>

<?php // Solo en el armador se quita el botón flotante (decisión del dueño): deja libre el botón «Consultar» de la barra. ?>
<?php if ( $islabeya_whatsapp && ! is_page_template( 'page-templates/armador-kits.php' ) ) : ?>
	<?php /* translators: %s: teléfono de contacto. */ ?>
	<a class="islabeya-whatsapp" href="<?php echo esc_url( 'https://wa.me/' . $islabeya_whatsapp . '?text=' . rawurlencode( islabeya_contact( 'whatsapp_text' ) ) ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( __( 'Escríbenos por WhatsApp al %s', 'temaislabeya' ), $islabeya_phone ) ); ?>">
		<?php islabeya_icon( 'whatsapp' ); ?>
	</a>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
