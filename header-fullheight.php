<?php
/**
 * Cabecera de las pantallas de acceso y registro (sin cabecera ni pie del sitio).
 *
 * Solo llama a wp_head(), como header.php: el título lo pone WordPress (title-tag), el noindex es de inc/auth.php,
 * la descripción de inc/auth.php (islabeya_auth_meta_description) y, si está Yoast, sus metas.
 *
 * @package IslaBeya
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
	<?php wp_body_open(); /* SVG del logo y pantalla de carga (RF-226) */ ?>
