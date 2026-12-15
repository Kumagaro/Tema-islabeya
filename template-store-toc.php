<?php
/**
 * Condiciones de la tienda de un vendedor (`/store/{slug}/toc/`): formato de lectura de las páginas legales, con la
 * cabecera y el pie del sitio. Lógica en inc/dokan-store-pages.php.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;

$islabeya_seller = islabeya_store_toc_seller();
$islabeya_vendor = dokan()->vendor->get( $islabeya_seller->ID );
$islabeya_name   = $islabeya_vendor->get_shop_name() ? $islabeya_vendor->get_shop_name() : $islabeya_seller->display_name;
$islabeya_tnc    = $islabeya_vendor->get_store_tnc();

get_header();
?>
<main id="primary" class="islabeya-legal">
	<a class="islabeya-legal__back" href="<?php echo esc_url( $islabeya_vendor->get_shop_url() ); ?>"><?php islabeya_icon( 'chevron-left' ); ?><?php esc_html_e( 'Volver a la tienda', 'temaislabeya' ); ?></a>
	<article class="islabeya-doc">
		<h1><?php echo esc_html( sprintf( /* translators: %s: nombre de la tienda. */ __( 'Condiciones de %s', 'temaislabeya' ), $islabeya_name ) ); ?></h1>
		<?php if ( $islabeya_tnc ) : ?>
			<?php echo wp_kses_post( wpautop( wptexturize( $islabeya_tnc ) ) ); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Esta tienda no ha publicado condiciones propias. Se aplican las condiciones generales de IslaBeya.', 'temaislabeya' ); ?></p>
		<?php endif; ?>
	</article>
</main>
<?php
get_footer();
