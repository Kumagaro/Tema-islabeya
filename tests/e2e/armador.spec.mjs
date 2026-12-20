/**
 * Armador de kits solares (T3): contenido indexable sin JS, kit sugerido con JS, avisos, enlace compartible (y un hash
 * manipulado), WhatsApp con y sin número, 375 y 1280 px sin desborde y axe. Requiere las piezas Sako importadas y la
 * página creada (islabeya_armador_ensure_page).
 *
 *   npx playwright test tests/e2e/armador.spec.mjs --workers=1 --project=escritorio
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
test.setTimeout( 240000 );

// ISLABEYA_ARMADOR_URL: ruta de una copia estática del HTML (el sitio local tarda ~90 s por página); omite las pruebas que usan WP-CLI.
const ESTATICO = !! process.env.ISLABEYA_ARMADOR_URL;
let url = process.env.ISLABEYA_ARMADOR_URL;
test.beforeAll( () => {
	if ( ESTATICO ) {
		return;
	}
	const r = wp( 'eval', 'islabeya_armador_ensure_page(); echo json_encode(islabeya_armador_url());' );
	url = new URL( JSON.parse( r.slice( r.indexOf( '"' ) ) ) ).pathname;
} );

const sinDesborde = ( page ) => page.evaluate( () => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1 );
const axe = async ( page ) => {
	const r = await new AxeBuilder( { page } ).exclude( '.islabeya-tip' ).withTags( WCAG ).analyze();
	return r.violations.map( ( v ) => v.id + ' ' + v.nodes.map( ( n ) => n.target ).join( ';' ) );
};

for ( const ancho of [ 375, 1280 ] ) {
	test.describe( `${ ancho } px con JS`, () => {
		test.use( { viewport: { width: ancho, height: 900 } } );

		test( 'kit sugerido, rótulos, avisos, WhatsApp, enlace y axe', async ( { page } ) => {
			await page.goto( url );
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
			await expect( page.locator( '.islabeya-armador__eq li' ) ).toHaveCount( 15 );
			const kit = page.locator( '[data-armador-kit]' );
			await expect( kit.locator( 'table tbody tr' ).first() ).toBeVisible();
			await expect( page.locator( '.islabeya-armador__total' ) ).toContainText( 'Precio de referencia de las piezas, sin paneles; envío aparte' );
			await expect( page.locator( 'main' ) ).not.toContainText( /kit completo/i );
			await expect( kit ).toContainText( 'Falta: Paneles: no los vendemos' );
			await expect( kit ).toContainText( 'Por confirmar' );
			const wa = page.locator( '[data-armador-wa]' );
			await expect( wa ).toBeVisible();
			const href = await wa.getAttribute( 'href' );
			expect( href ).toMatch( /^https:\/\/wa\.me\/\d+\?text=/ );
			const texto = decodeURIComponent( href.split( 'text=' )[ 1 ] );
			expect( texto ).toContain( 'orientativo' );
			expect( texto ).toContain( 'sin paneles' );
			expect( texto ).toMatch( /\d+ × .*Sako/ );
			expect( texto ).toContain( 'Enlace:' );
			expect( texto.length ).toBeLessThanOrEqual( 1000 );
			// Estado vivo: el estado anuncia con aria-live y cambia al subir la carga.
			await expect( page.locator( '[data-armador-status]' ) ).toContainText( /Necesitas un inversor/ );
			await page.getByRole( 'button', { name: 'Añadir uno: Hornilla eléctrica' } ).click();
			await page.getByRole( 'button', { name: 'Añadir uno: Hornilla eléctrica' } ).click();
			await page.getByRole( 'button', { name: 'Añadir uno: Aire acondicionado (split de 1 tonelada)' } ).click();
			await expect( page.locator( '[data-armador-stats]' ) ).toContainText( 'Potencia a la vez' );
			await expect( page ).toHaveURL( /#e=/ );
			expect( await sinDesborde( page ) ).toBe( true );
			expect( await axe( page ) ).toEqual( [] );
		} );

		test( 'sin inversor que cubra: avisa, da la opción más cercana y propone una acción', async ( { page } ) => {
			await page.goto( `${ url }#e=hornilla.5.1.1200,split.4.8.1100&h=6&p=no` );
			const kit = page.locator( '[data-armador-kit]' );
			await expect( kit ).toContainText( 'Falta: Tu consumo a la vez necesita' );
			await expect( kit.locator( 'table tbody tr' ).first() ).toBeVisible();
			const accion = kit.getByRole( 'button', { name: /para cuando haya corriente/ } );
			await expect( accion ).toBeVisible();
			await accion.click();
			await expect( kit ).not.toContainText( 'Tu consumo a la vez necesita' );
		} );

		test( 'enlace compartible: se conserva al recargar y un hash manipulado no rompe', async ( { page } ) => {
			await page.goto( url );
			await page.getByRole( 'spinbutton', { name: 'Horas de apagón' } ).fill( '10' );
			await expect( page ).toHaveURL( /#.*h=10/ );
			const hash = new URL( page.url() ).hash;
			await page.goto( url + hash );
			await page.reload();
			await expect( page.getByRole( 'spinbutton', { name: 'Horas de apagón' } ) ).toHaveValue( '10' );
			await page.goto( `${ url }#e=__proto__.9.9.9,refri.99.-1.0,x&h=zzz&p=<script>&o=\"&a=mc4.9999` );
			await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
			await expect( page.getByRole( 'spinbutton', { name: 'Horas de apagón' } ) ).toHaveValue( '6' );
			await page.goto( `${ url }#%E0%A4%A` );
			await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
			// Copiar enlace (con un kit válido; sin equipos los botones están desactivados).
			await page.goto( `${ url }#e=refri.1.24.150&h=6&p=no` );
			await page.context().grantPermissions( [ 'clipboard-read', 'clipboard-write' ] ).catch( () => {} );
			await page.getByRole( 'button', { name: 'Copiar enlace de este kit' } ).click();
			await expect( page.locator( '[data-armador-copied]' ) ).toHaveText( /copiado|No se pudo/ );
		} );

		test( 'cantidad visible, Horas y Vatios ocultos sin cantidad y barra fija solo en móvil', async ( { page } ) => {
			await page.goto( url );
			const cant = page.locator( '#ab-q-' + ( await page.locator( '.islabeya-armador__eq li' ).first().getAttribute( 'data-id' ) ) );
			expect( await cant.evaluate( ( el ) => el.scrollWidth <= el.clientWidth && el.clientWidth >= 56 && el.offsetHeight >= 44 ) ).toBe( true );
			await page.getByRole( 'button', { name: 'Empezar de cero' } ).click();
			const li = page.locator( '.islabeya-armador__eq li' ).first();
			await expect( li.locator( '[data-campo="h"]' ) ).toBeHidden();
			await li.locator( '[data-mas]' ).click();
			await expect( li.locator( '[data-campo="h"]' ) ).toBeVisible();
			expect( await cant.evaluate( ( el ) => el.scrollWidth <= el.clientWidth ) ).toBe( true );
			const barra = page.locator( '[data-armador-bar]' );
			if ( ancho < 1024 ) {
				await expect( barra ).toBeVisible();
				await expect( barra ).toContainText( /Total ≈/ );
				expect( await barra.evaluate( ( el ) => getComputedStyle( el ).position ) ).toBe( 'fixed' );
			} else {
				await expect( barra ).toBeHidden();
			}
			expect( await sinDesborde( page ) ).toBe( true );
		} );

		test( 'tabla de piezas con enlaces a las fichas y sin desborde', async ( { page } ) => {
			await page.goto( url );
			const filas = page.locator( 'section[aria-labelledby="ab-h-piezas"] tbody tr' );
			expect( await filas.count() ).toBeGreaterThanOrEqual( 20 );
			expect( await page.locator( 'section[aria-labelledby="ab-h-piezas"] tbody th a[href*="/producto/"], section[aria-labelledby="ab-h-piezas"] tbody th a[href]' ).count() ).toBeGreaterThanOrEqual( 20 );
			expect( await sinDesborde( page ) ).toBe( true );
		} );
	} );
}

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false, viewport: { width: 375, height: 900 } } );

	test( 'contenido indexable: h1, tabla de piezas, FAQ, JSON-LD sin Offer, canonical limpio', async ( { page } ) => {
		await page.goto( url );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( '.islabeya-armador__app' ) ).toBeHidden();
		await expect( page.locator( '.islabeya-armador__nojs' ) ).toBeVisible();
		await expect( page.locator( '.islabeya-armador__faq' ) ).toHaveCount( 8 );
		await expect( page.locator( '.islabeya-armador__table tbody tr' ).first() ).toBeVisible();
		expect( await page.locator( '.islabeya-armador__table tbody tr' ).count() ).toBeGreaterThanOrEqual( 20 );
		const ld = await page.locator( 'script[type="application/ld+json"]' ).allTextContents();
		const todo = ld.join( '\n' );
		expect( todo ).toContain( '"ItemList"' );
		expect( todo ).toContain( '"FAQPage"' );
		expect( todo ).not.toContain( '"Offer"' );
		expect( todo.match( /"BreadcrumbList"/g ) || [] ).toHaveLength( 1 );
		// El sitio local puede llevar «noindex, nofollow» global (Ajustes > Lectura); el tema no debe añadir su «noindex, follow» de parámetros.
		const robots = await page.locator( 'meta[name="robots"]' ).first().getAttribute( 'content' ).catch( () => '' );
		expect( robots || '' ).not.toMatch( /noindex,\s*follow/ );
		expect( await page.locator( 'link[rel="canonical"]' ).getAttribute( 'href' ) ).not.toMatch( /[?#]/ );
		expect( await page.title() ).toMatch( /Armador de kits solares/ );
		expect( await sinDesborde( page ) ).toBe( true );
	} );
} );

test( 'sin número de WhatsApp no hay botón y queda el resumen copiable', async ( { page } ) => {
	test.skip( ESTATICO );
	const antes = JSON.parse( wp( 'eval', 'echo json_encode([get_option("islabeya_kits_wa", null), get_theme_mod("islabeya_footer_whatsapp", null)]);' ).replace( /^[^[]*/, '' ) );
	try {
		wp( 'eval', 'update_option("islabeya_kits_wa", ""); set_theme_mod("islabeya_footer_whatsapp", "sin numero"); delete_transient("x");' );
		await page.goto( url );
		await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
		await expect( page.locator( '[data-armador-wa]' ) ).toHaveCount( 0 );
		await expect( page.getByRole( 'button', { name: 'Copiar resumen' } ) ).toBeEnabled();
	} finally {
		wp( 'eval', `$a = json_decode('${ JSON.stringify( antes ) }'); null === $a[0] ? delete_option("islabeya_kits_wa") : update_option("islabeya_kits_wa", $a[0]); null === $a[1] ? remove_theme_mod("islabeya_footer_whatsapp") : set_theme_mod("islabeya_footer_whatsapp", $a[1]);` );
	}
} );

test( 'enlaces al armador en la categoría Energía solar y en una ficha Sako', async ( { page } ) => {
	test.skip( ESTATICO );
	const r = wp( 'eval', 'echo json_encode([get_term_link(get_term_by("slug","energia-solar","product_cat")), get_permalink(wc_get_product_id_by_sku("SAKO-bat5"))]);' );
	const [ cat, ficha ] = JSON.parse( r.slice( r.indexOf( '[' ) ) );
	await page.goto( cat );
	await expect( page.locator( '.islabeya-armador-nudge a' ).first() ).toHaveAttribute( 'href', new RegExp( url ) );
	await page.goto( ficha );
	await expect( page.locator( '.islabeya-armador-nudge' ) ).toContainText( '¿No sabes qué elegir? Arma tu kit' );
} );
