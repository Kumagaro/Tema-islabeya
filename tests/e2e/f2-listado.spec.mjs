/**
 * F2: listados (T036). axe-core con y sin sesión, un solo <h1>, filtros y orden sin JS (P-039), noindex en las
 * URLs filtradas (P-040), panel de filtros en móvil y estado vacío. Con sesión: ISLABEYA_REF_USER e ISLABEYA_REF_PASS.
 *
 * @see RF-213, DT-10, DV-11, DV-21
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const CATEGORIA = '/product-category/transporte/';

async function abrir( page, url ) {
	await page.goto( url );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
}

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '.islabeya-listing' ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

const robots = ( page ) => page.locator( 'meta[name="robots"]' ).getAttribute( 'content' );

test( 'sin sesión: sin incumplimientos y un solo h1', async ( { page } ) => {
	await abrir( page, CATEGORIA );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Transporte' );
	await sinIncumplimientos( page );
} );

test( 'con sesión: sin incumplimientos', async ( { page } ) => {
	test.skip( ! process.env.ISLABEYA_REF_PASS, 'Faltan las credenciales de la usuaria de la REF' );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.ISLABEYA_REF_USER || 'maria' );
	await page.fill( '#user_pass', process.env.ISLABEYA_REF_PASS );
	await page.click( '#wp-submit' );
	await page.waitForLoadState( 'load' );
	await abrir( page, CATEGORIA );
	await sinIncumplimientos( page );
} );

test.describe( 'sin JS', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'P-039: se ordena y se filtra con enlaces y formularios', async ( { page } ) => {
		await page.goto( CATEGORIA );
		// El panel está en la página y el botón "Filtros" no se muestra.
		await expect( page.locator( '.islabeya-filters' ) ).toBeVisible();
		await expect( page.locator( '.islabeya-fbtn' ) ).toBeHidden();
		// Orden: el <details> se abre sin JS.
		await page.locator( '.islabeya-sort__btn' ).click();
		await page.getByRole( 'link', { name: 'Mayor precio' } ).click();
		await expect( page ).toHaveURL( /orderby=price-desc/ );
		const precios = await page.locator( '.islabeya-pcard__price' ).evaluateAll( ( els ) =>
			els.map( ( el ) => parseFloat( ( el.querySelector( 'ins bdi, bdi' )?.textContent || '0' ).replace( /[^\d,]/g, '' ).replace( ',', '.' ) ) )
		);
		expect( precios.length ).toBeGreaterThan( 1 );
		expect( [ ...precios ].sort( ( a, b ) => b - a ) ).toEqual( precios );
		// Fila de precio: enlace que conserva el orden y se quita al pulsarlo otra vez.
		await page.locator( '.islabeya-frow', { hasText: 'Más de 1.000 EUR' } ).click();
		await expect( page ).toHaveURL( /precio=1000-/ );
		await expect( page ).toHaveURL( /orderby=price-desc/ );
		await expect( page.locator( '.islabeya-frow[aria-current="true"]', { hasText: 'Más de 1.000 EUR' } ) ).toHaveCount( 1 );
		await page.locator( '.islabeya-frow', { hasText: 'Más de 1.000 EUR' } ).click();
		await expect( page ).not.toHaveURL( /precio=/ );
		// Casilla + "Aplicar": conserva el orden.
		await page.getByLabel( 'Con descuento' ).check();
		await page.getByRole( 'button', { name: 'Aplicar' } ).click();
		await expect( page ).toHaveURL( /oferta=1/ );
		await expect( page ).toHaveURL( /orderby=price-desc/ );
		await expect( page.getByLabel( 'Con descuento' ) ).toBeChecked();
	} );
} );

test( 'P-040: noindex, follow solo en las URLs filtradas u ordenadas', async ( { page } ) => {
	await page.goto( CATEGORIA );
	const base = await robots( page );
	// El sitio de referencia está marcado como "no indexar" (noindex, nofollow en todo): ahí no se puede comprobar.
	if ( ! /nofollow/.test( base || '' ) ) {
		expect( base || '' ).not.toMatch( /noindex/ );
	}
	for ( const q of [ '?envio=gratis', '?oferta=1', '?orderby=discount', '?precio=0-50', '?marca=torvan', '?orderby=no-vale' ] ) {
		await page.goto( CATEGORIA + q );
		expect( await robots( page ), q ).toMatch( /noindex,\s*follow/ );
	}
} );

test( 'categoría en la búsqueda: filtra dentro de los resultados', async ( { page } ) => {
	await abrir( page, '/?s=torvan&post_type=product' );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Resultados para “torvan”' );
	const fila = page.locator( '.islabeya-frow', { hasText: 'Transporte' } );
	await expect( fila ).toHaveAttribute( 'href', /s=torvan.*categoria=transporte|categoria=transporte.*s=torvan/ );
} );

test( 'búsqueda sin resultados: estado vacío', async ( { page } ) => {
	await abrir( page, '/?s=zzzzqq&post_type=product' );
	await expect( page.locator( '.islabeya-empty__title' ) ).toHaveText( 'No encontramos resultados' );
	await expect( page.getByRole( 'link', { name: 'Volver al inicio' } ) ).toBeVisible();
	await sinIncumplimientos( page );
} );

test( 'móvil: el botón "Filtros" abre y cierra el panel', async ( { page, isMobile } ) => {
	test.skip( ! isMobile, 'Solo en móvil' );
	await abrir( page, CATEGORIA );
	const boton = page.getByRole( 'button', { name: 'Filtros' } );
	const panel = page.locator( '#islabeya-filters' );
	await expect( panel ).toBeHidden();
	await boton.click();
	await expect( boton ).toHaveAttribute( 'aria-expanded', 'true' );
	await expect( panel ).toBeVisible();
	await sinIncumplimientos( page );
	await page.keyboard.press( 'Escape' );
	await expect( boton ).toHaveAttribute( 'aria-expanded', 'false' );
	await expect( boton ).toBeFocused();
	await expect( panel ).toBeHidden();
} );

// ---------- Tienda del vendedor (T037) ----------

test( 'tienda: migas, título, sin incumplimientos y categorías dentro de la tienda', async ( { page } ) => {
	await abrir( page, '/store/nuevos-tiempos/' );
	await expect( page.locator( 'h1' ) ).toHaveText( 'Nuevos Tiempos' );
	await expect( page.locator( '.islabeya-crumbs' ) ).toContainText( 'Tiendas › Nuevos Tiempos' );
	await expect( page.locator( '.islabeya-frow' ).filter( { hasText: 'Equipos' } ) ).toHaveAttribute( 'href', /\/store\/nuevos-tiempos\/\?categoria=/ );
	await sinIncumplimientos( page );
} );

test( 'P-042: una tienda inexistente devuelve 404', async ( { page } ) => {
	const r = await page.goto( '/store/no-existe-xyz/' );
	expect( r.status() ).toBe( 404 );
} );

test( 'RF-058: las tiendas de SD Express redirigen con 301 a motos', async ( { request } ) => {
	for ( const u of [ '/store/sdexpress/', '/tienda/sdexpress/', '/store/sddosel/', '/tienda/sddosel/' ] ) {
		const r = await request.get( u, { maxRedirects: 0 } );
		expect( r.status(), u ).toBe( 301 );
		expect( r.headers().location, u ).toMatch( /product-category\/(motos|transporte)\/$/ );
	}
} );
