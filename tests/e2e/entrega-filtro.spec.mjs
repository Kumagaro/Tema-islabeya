/**
 * T2: filtro «Entrega en» del listado (`?entrega=`). Selección, URL, recarga, chip de la provincia recordada
 * (localStorage; el HTML del servidor no varía por cookie), estado vacío, sin JS, noindex + canonical limpio y axe.
 *
 * @see docs/pasos-entrega-filtro.md
 */
import { test, expect as baseExpect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const LISTADO = '/?post_type=product';
const KEY = 'islabeya.provincia';

// El equipo local es lento: cada carga en frío puede pasar de 20 s.
test.setTimeout( 420000 );
const expect = baseExpect.configure( { timeout: 90000 } );

async function abrir( page, url ) {
	await page.goto( url );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
}

// En móvil el panel está plegado tras el botón «Filtros».
async function panel( page, isMobile ) {
	if ( isMobile && ( await page.locator( '#islabeya-filters' ).isHidden() ) ) {
		await page.getByRole( 'button', { name: 'Filtros' } ).click();
	}
	await expect( page.locator( '#islabeya-filters' ) ).toBeVisible();
}

const cuenta = ( page ) => page.locator( '.islabeya-listbar__count' ).innerText();
const robots = ( page ) => page.locator( 'meta[name="robots"]' ).getAttribute( 'content' );

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '.islabeya-listing' ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

test( 'elegir provincia filtra por URL, sobrevive a la recarga y la recuerda', async ( { page, isMobile } ) => {
	await abrir( page, LISTADO );
	await panel( page, isMobile );
	await expect( page.locator( '.islabeya-filters__label' ) ).toHaveText( 'Entrega en' );
	await expect( page.locator( '.islabeya-listbar__count' ) ).toHaveAttribute( 'aria-live', 'polite' );
	await page.locator( '#islabeya-entrega' ).selectOption( 'villa-clara', { force: true } );
	await expect( page ).toHaveURL( /entrega=villa-clara/ );
	await expect( page.locator( '#islabeya-entrega' ) ).toHaveValue( 'villa-clara' );
	// El listado lo dice: un solo h1 con la provincia, línea «Mostrando…» con «Quitar» y contador en el botón de filtros.
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( 'h1' ) ).toHaveText( /^Todos los productos con entrega en Villa Clara$/ );
	await expect( page.locator( '.islabeya-listbar__ent' ) ).toContainText( 'Mostrando lo que llega a Villa Clara' );
	await expect( page.locator( '.islabeya-listbar__ent a' ) ).toHaveAttribute( 'href', /^(?!.*entrega=)/ );
	if ( isMobile ) {
		await expect( page.locator( '.islabeya-fbtn__n' ) ).toHaveText( '1' );
	}
	expect( await robots( page ) ).toMatch( /noindex,\s*follow/ );
	expect( await page.locator( 'link[rel="canonical"]' ).getAttribute( 'href' ) ).not.toMatch( /\?|entrega/ );
	expect( await page.evaluate( ( k ) => localStorage.getItem( k ), KEY ) ).toBe( 'villa-clara' );
	await page.reload();
	await expect( page.locator( '#islabeya-entrega' ) ).toHaveValue( 'villa-clara' );
	await panel( page, isMobile );
	await sinIncumplimientos( page );
	// Quitar filtro: vuelve al listado completo y olvida la elección.
	await page.locator( '#islabeya-filters' ).getByRole( 'link', { name: 'Quitar filtro de entrega' } ).click();
	await expect( page ).not.toHaveURL( /entrega=/ );
	expect( await page.evaluate( ( k ) => localStorage.getItem( k ), KEY ) ).toBeNull();
} );

test( 'la provincia recordada solo precarga el control y muestra el chip, sin cambiar el listado', async ( { page, isMobile } ) => {
	await abrir( page, LISTADO );
	const total = await cuenta( page );
	await page.evaluate( ( k ) => localStorage.setItem( k, 'camaguey' ), KEY );
	await abrir( page, LISTADO );
	await panel( page, isMobile );
	await expect( page ).not.toHaveURL( /entrega=/ );
	expect( await cuenta( page ) ).toBe( total ); // El HTML no varía por la provincia recordada.
	const chip = page.locator( '[data-islabeya-entrega-chip]' );
	await expect( chip ).toBeVisible();
	await expect( chip ).toContainText( 'Entrega en: Camagüey' );
	await expect( page.locator( '#islabeya-entrega' ) ).toHaveValue( 'camaguey' );
	await sinIncumplimientos( page );
	// Sin saltos: el panel mide lo mismo con y sin el chip.
	const alto = ( await page.locator( '#islabeya-filters' ).boundingBox() ).height;
	await chip.getByRole( 'button', { name: /Quitar/ } ).click();
	await expect( chip ).toBeHidden();
	expect( ( await page.locator( '#islabeya-filters' ).boundingBox() ).height ).toBeCloseTo( alto, 0 );
	await expect( page.locator( '#islabeya-entrega' ) ).toHaveValue( '' );
	expect( await page.evaluate( ( k ) => localStorage.getItem( k ), KEY ) ).toBeNull();
	// «Ver» lleva al filtro.
	await page.evaluate( ( k ) => localStorage.setItem( k, 'camaguey' ), KEY );
	await abrir( page, LISTADO );
	await panel( page, isMobile );
	await page.getByRole( 'link', { name: /^Ver/ } ).click();
	await expect( page ).toHaveURL( /entrega=camaguey/ );
} );

test( 'valores no válidos de entrega se ignoran', async ( { page } ) => {
	await abrir( page, LISTADO );
	const total = await cuenta( page );
	for ( const v of [ 'no-existe', 'santa-clara' ] ) {
		await abrir( page, `${ LISTADO }&entrega=${ v }` );
		expect( await cuenta( page ), v ).toBe( total );
		await expect( page.locator( '#islabeya-entrega' ) ).toHaveValue( '' );
	}
} );

test( 'sin resultados en esa provincia: estado vacío con salida', async ( { page } ) => {
	await abrir( page, '/?s=zzzzqq&post_type=product&entrega=villa-clara' );
	await expect( page.locator( '.islabeya-empty__title' ) ).toHaveText( 'No hay productos con entrega en Villa Clara' );
	await expect( page.getByRole( 'link', { name: 'Quitar filtro de entrega' } ).first() ).toBeVisible();
	await expect( page.getByRole( 'link', { name: 'Ver todos los productos' } ) ).toBeVisible();
	await sinIncumplimientos( page );
} );

test( 'el archivo nativo de la provincia va con noindex, follow', async ( { page } ) => {
	await page.goto( '/provincia/villa-clara/' );
	expect( await robots( page ) ).toMatch( /noindex,\s*follow/ );
} );

test.describe( 'sin JS', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'el formulario filtra con «Aplicar» y no hay chip', async ( { page } ) => {
		await page.goto( LISTADO );
		await expect( page.locator( '[data-islabeya-entrega-chip]' ) ).toBeHidden();
		await page.locator( '#islabeya-entrega' ).selectOption( 'camaguey' );
		await page.getByRole( 'button', { name: 'Aplicar' } ).click();
		await expect( page ).toHaveURL( /entrega=camaguey/ );
		await expect( page.locator( '#islabeya-entrega' ) ).toHaveValue( 'camaguey' );
	} );
} );
