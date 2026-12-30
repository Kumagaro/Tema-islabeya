/**
 * Piezas Sako de solo consulta (T1): tarjeta y ficha con botón de WhatsApp, envío aparte, sin carrito, sin botón si no hay
 * número, axe a 375 y 1280 px. Requiere los productos importados (wp islabeya kits import).
 *
 *   npx playwright test tests/e2e/kits-consulta.spec.mjs --workers=1 --project=escritorio
 * (el ancho lo fija el spec; el proyecto solo aporta el navegador).
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI = process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const SITIO = process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref';
const wp = ( ...args ) => execFileSync( PHP, [ WPCLI, `--path=${ SITIO }`, ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] } ).trim();
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

let ficha, listado, id;
test.beforeAll( () => {
	const r = wp( 'eval', 'echo json_encode([get_permalink(wc_get_product_id_by_sku("SAKO-bat5")), get_term_link(get_term_by("name","Baterías","product_cat")), wc_get_product_id_by_sku("SAKO-bat5")]);' );
	[ ficha, listado, id ] = JSON.parse( r.slice( r.indexOf( '[' ) ) );
} );

for ( const ancho of [ 375, 1280 ] ) {
	test.describe( `${ ancho } px`, () => {
		test.use( { viewport: { width: ancho, height: 900 } } );

		test( 'ficha: botón de WhatsApp, envío aparte y sin carrito', async ( { page } ) => {
			await page.goto( ficha );
			const buy = page.locator( '.islabeya-pbuy' );
			const wa = page.locator( '.islabeya-buybar' ).getByRole( 'link', { name: /Consultar disponibilidad por WhatsApp/ } ); // con JS, la barra fija sustituye al botón de la ficha
			await expect( wa ).toBeVisible();
			const href = await wa.getAttribute( 'href' );
			expect( href ).toMatch( /^https:\/\/wa\.me\/\d+\?text=/ );
			const texto = decodeURIComponent( href.split( 'text=' )[ 1 ] );
			expect( texto ).toContain( 'Batería LiFePO4 Sako 5,12 kWh' );
			expect( texto ).toMatch( /730[.,]43/ );
			await expect( buy.getByText( 'Precio de referencia' ) ).toBeVisible();
			await expect( buy.getByText( /Envío a Cuba aparte/ ) ).toContainText( '80 USD' );
			await expect( buy.getByText( /Envío a Cuba aparte/ ) ).toContainText( /69[.,]57/ );
			await expect( buy.getByText( 'Disponibilidad y envío a confirmar por WhatsApp' ) ).toBeVisible();
			await expect( page.locator( '#reviews, #review_form, .islabeya-reviews' ) ).toHaveCount( 0 );
			await expect( page.getByRole( 'heading', { name: /Valoraciones/ } ) ).toHaveCount( 0 );
			await expect( buy.getByRole( 'button', { name: /Añadir al carrito|Comprar ahora/ } ) ).toHaveCount( 0 );
			await expect( buy.getByText( 'Envío gratis' ) ).toHaveCount( 0 );
			const axe = await new AxeBuilder( { page } ).exclude( '.islabeya-tip' ).exclude( '#cookie-notice' ).withTags( WCAG ).analyze();
			expect( axe.violations.map( ( v ) => v.id + ' ' + v.nodes.map( ( n ) => n.target ).join( ';' ) ) ).toEqual( [] );
		} );

		test( 'tarjeta: etiqueta Consulta, botón y envío aparte', async ( { page } ) => {
			await page.goto( listado );
			const tarjeta = page.locator( '.islabeya-pcard', { hasText: 'Batería LiFePO4 Sako 5,12 kWh' } ).first();
			await expect( tarjeta.locator( '.islabeya-pcard__consulta' ) ).toHaveText( 'Consulta' );
			await expect( tarjeta.getByText( 'Precio de referencia' ) ).toBeVisible();
			await expect( tarjeta.getByText( /Envío a Cuba aparte/ ) ).toContainText( '80 USD' );
			await expect( tarjeta.getByText( /Disponibilidad y envío a confirmar/ ) ).toHaveCount( 0 );
			const wa = tarjeta.locator( 'a.islabeya-pcard__wa' );
			await expect( wa ).toBeVisible();
			expect( await wa.getAttribute( 'href' ) ).toMatch( /^https:\/\/wa\.me\/\d+\?text=/ );
			await expect( tarjeta.locator( '.add_to_cart_button' ) ).toHaveCount( 0 );
			await expect( tarjeta.locator( '.islabeya-pcard__free' ) ).toHaveCount( 0 );
			const axe = await new AxeBuilder( { page } ).exclude( '.islabeya-tip' ).exclude( '#cookie-notice' ).withTags( WCAG ).analyze();
			expect( axe.violations.map( ( v ) => v.id + ' ' + v.nodes.map( ( n ) => n.target ).join( ';' ) ) ).toEqual( [] );
		} );

		test( 'no se puede añadir al carrito por URL', async ( { page } ) => {
			await page.goto( `/?add-to-cart=${ id }` );
			await page.goto( '/carrito/' );
			await expect( page.locator( '.islabeya-cart__line, .cart_item' ) ).toHaveCount( 0 );
			await expect( page.getByText( /Sako/ ) ).toHaveCount( 0 );
		} );
	} );
}

test( 'sin número de WhatsApp no hay botón', async ( { page } ) => {
	const antes = JSON.parse( wp( 'eval', 'echo json_encode([get_option("islabeya_kits_wa", null), get_theme_mod("islabeya_footer_whatsapp", null)]);' ).replace( /^[^[]*/, '' ) );
	try {
		wp( 'eval', 'update_option("islabeya_kits_wa", ""); set_theme_mod("islabeya_footer_whatsapp", "sin numero");' );
		await page.goto( ficha );
		await expect( page.locator( '.islabeya-pbuy' ).getByRole( 'link', { name: /Consultar disponibilidad por WhatsApp/ } ) ).toHaveCount( 0 );
		await expect( page.locator( '.islabeya-pbuy' ).getByText( 'Disponibilidad y envío a confirmar' ) ).toBeVisible();
		await page.goto( listado );
		await expect( page.locator( 'a.islabeya-pcard__wa' ) ).toHaveCount( 0 );
	} finally {
		wp( 'eval', `$a = json_decode('${ JSON.stringify( antes ) }'); null === $a[0] ? delete_option("islabeya_kits_wa") : update_option("islabeya_kits_wa", $a[0]); null === $a[1] ? remove_theme_mod("islabeya_footer_whatsapp") : set_theme_mod("islabeya_footer_whatsapp", $a[1]);` );
	}
} );
