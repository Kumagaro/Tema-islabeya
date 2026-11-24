/**
 * F2: buscador (T038). Contrato islabeya_search_suggest con sus 2 errores (P-043), sugerencias = primeros
 * resultados del listado (P-044), sin tildes ni mayúsculas (P-045), teclado y axe con la lista abierta, y
 * búsqueda sin JS (CA4).
 *
 * @see RF-225, DT-09
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const sugerir = ( request, q ) => request.get( '/wp-admin/admin-ajax.php', { params: { action: 'islabeya_search_suggest', q } } );

async function nombresDelListado( page, q ) {
	await page.goto( '/?s=' + encodeURIComponent( q ) + '&post_type=product' );
	return page.locator( '.islabeya-pcard__name' ).allInnerTexts();
}

test( 'P-043: contrato y sus dos errores', async ( { request } ) => {
	const ok = await sugerir( request, 'torvan' );
	expect( ok.status() ).toBe( 200 );
	const { data } = await ok.json();
	expect( data.items.length ).toBeGreaterThan( 0 );
	expect( data.items.length ).toBeLessThanOrEqual( 6 );
	for ( const it of data.items ) {
		expect( Object.keys( it ).sort() ).toEqual( [ 'id', 'name', 'price_html', 'url' ] );
	}
	for ( const q of [ 'a', 'x'.repeat( 101 ) ] ) {
		const r = await sugerir( request, q );
		expect( r.status() ).toBe( 400 );
		expect( ( await r.json() ).data.message ).toBe( 'Escribe al menos 2 caracteres.' );
	}
} );

for ( const q of [ 'torvan', 'Nuevos Tiempos' ] ) {
	test( `P-044: "${ q }" da lo mismo en sugerencias y en el listado`, async ( { page, request } ) => {
		const { data } = await ( await sugerir( request, q ) ).json();
		const listado = await nombresDelListado( page, q );
		expect( data.items.length ).toBeGreaterThan( 0 );
		expect( data.items.map( ( i ) => i.name ) ).toEqual( listado.slice( 0, 6 ).map( ( n ) => n.trim() ) );
	} );
}

test( 'P-045: sin tildes ni mayúsculas', async ( { request } ) => {
	const nombres = async ( q ) => ( await ( await sugerir( request, q ) ).json() ).data.items.map( ( i ) => i.id );
	expect( await nombres( 'ELECTRICA' ) ).toEqual( await nombres( 'eléctrica' ) );
	expect( ( await nombres( 'electrica' ) ).length ).toBeGreaterThan( 0 );
} );

test( 'sugerencias: teclado, anuncio y sin incumplimientos', async ( { page, isMobile } ) => {
	await page.goto( '/' );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
	if ( isMobile ) {
		await page.locator( '.islabeya-header__search-toggle' ).click();
	}
	const campo = page.getByRole( 'combobox', { name: 'Buscar en IslaBeya' } );
	await campo.fill( 'torvan' );
	const lista = page.getByRole( 'listbox', { name: 'Sugerencias' } );
	await expect( lista ).toBeVisible();
	await expect( campo ).toHaveAttribute( 'aria-expanded', 'true' );
	const opciones = lista.getByRole( 'option' );
	await expect( opciones.last() ).toHaveText( 'Ver todos los resultados' );
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '#islabeya-search' ).analyze();
	expect( violations.map( ( v ) => v.id ) ).toEqual( [] );
	await campo.press( 'ArrowDown' );
	await expect( opciones.first() ).toHaveAttribute( 'aria-selected', 'true' );
	await expect( campo ).toHaveAttribute( 'aria-activedescendant', await opciones.first().getAttribute( 'id' ) );
	await campo.press( 'Escape' );
	await expect( lista ).toBeHidden();
	await campo.fill( 'zzzzqq' );
	await expect( lista ).toContainText( 'Sin coincidencias para “zzzzqq”' );
	await campo.fill( 'torvan' );
	await expect( opciones.first() ).not.toHaveText( 'Ver todos los resultados' );
	await campo.press( 'ArrowDown' );
	await campo.press( 'Enter' );
	await expect( page ).toHaveURL( /\/product\// );
} );

test.describe( 'sin JS', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'CA4: el formulario lleva al listado de búsqueda', async ( { page, isMobile } ) => {
		test.skip( isMobile, 'Sin JS, el campo móvil está siempre a la vista; basta con escritorio' );
		await page.goto( '/' );
		await page.getByRole( 'searchbox', { name: 'Buscar en IslaBeya' } ).fill( 'torvan' );
		await page.getByRole( 'button', { name: 'Buscar', exact: true } ).click();
		await expect( page ).toHaveURL( /s=torvan.*post_type=product/ );
		await expect( page.locator( 'h1' ) ).toHaveText( 'Resultados para “torvan”' );
	} );
} );
