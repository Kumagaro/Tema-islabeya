/**
 * T2: filtro «Entrega en» del listado (`?entrega=`). Selección, URL, recarga, chip de la provincia recordada
 * (localStorage; el HTML del servidor no varía por cookie), estado vacío, sin JS, noindex + canonical limpio y axe.
 *
 * @see docs/producto/entrega.md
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
	// Sin chip no queda hueco bajo el selector: el panel encoge al quitarlo.
	const alto = ( await page.locator( '#islabeya-filters' ).boundingBox() ).height;
	await chip.getByRole( 'button', { name: /Quitar/ } ).click();
	await expect( chip ).toBeHidden();
	expect( ( await page.locator( '#islabeya-filters' ).boundingBox() ).height ).toBeLessThan( alto );
	const sel = await page.locator( '.islabeya-filters__entrega' ).boundingBox();
	const ult = await page.locator( '.islabeya-filters__entrega .islabeya-select, .islabeya-filters__entrega select' ).first().boundingBox();
	expect( sel.y + sel.height - ( ult.y + ult.height ) ).toBeLessThan( 12 );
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

test.describe( 'filtros de tipo de entrega', () => {
	test.setTimeout( 900000 );
	const num = ( t ) => parseInt( t.replace( /\D/g, '' ), 10 );

	test( 'tres casillas reales: Envío gratis, Recogida en tienda y A consultar', async ( { page, isMobile } ) => {
		await abrir( page, LISTADO );
		await panel( page, isMobile );
		for ( const n of [ /Envío gratis \(\d/, /Recogida en tienda \(\d/, /A consultar \(\d/ ] ) {
			await expect( page.getByLabel( n ) ).toBeVisible();
		}
		await page.getByLabel( /A consultar \(/ ).click();
		await expect( page ).toHaveURL( /consulta=1/ );
		await expect( page.getByLabel( /A consultar \(/ ) ).toBeChecked();
		// Chip del filtro activo, con × accesible, arriba del panel.
		await panel( page, isMobile );
		const chip = page.locator( '.islabeya-fchips .islabeya-fchip', { hasText: 'A consultar' } );
		await expect( chip ).toBeVisible();
		await expect( chip ).toContainText( 'quitar filtro' );
		await expect( chip ).toHaveAttribute( 'href', /^(?!.*consulta=)/ );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.getByLabel( /A consultar \(/ ) ).toBeChecked();
		expect( await robots( page ) ).toMatch( /noindex,\s*follow/ );
		expect( await page.locator( 'link[rel="canonical"]' ).getAttribute( 'href' ) ).not.toMatch( /\?|consulta/ );
		if ( isMobile ) {
			await expect( page.locator( '.islabeya-fbtn__n' ) ).toHaveText( '1' );
		}
		const solo = num( await cuenta( page ) );
		expect( solo ).toBeGreaterThan( 0 ); // Las piezas Sako de la referencia son de consulta.
		// El contador de la casilla dice lo que muestra marcada sola.
		await panel( page, isMobile );
		expect( num( await page.locator( 'label', { hasText: /A consultar/ } ).innerText() ) ).toBe( solo );
		await sinIncumplimientos( page );
	} );

	test( 'A consultar ignora la provincia; sin él, la provincia las deja fuera', async ( { page, isMobile } ) => {
		await abrir( page, `${ LISTADO }&consulta=1` );
		const solo = num( await cuenta( page ) );
		await abrir( page, `${ LISTADO }&consulta=1&entrega=villa-clara` );
		expect( num( await cuenta( page ) ) ).toBe( solo );
		if ( isMobile ) {
			await expect( page.locator( '.islabeya-fbtn__n' ) ).toHaveText( '2' );
		}
		await abrir( page, `${ LISTADO }&entrega=villa-clara` );
		const prov = num( await cuenta( page ) );
		await abrir( page, LISTADO );
		expect( prov ).toBeLessThanOrEqual( num( await cuenta( page ) ) - solo );
	} );

	test( 'sin resultados con esos filtros: estado vacío con el texto de Cuba y salida', async ( { page } ) => {
		await abrir( page, '/?s=zzzzqq&post_type=product&recogida=1' );
		await expect( page.locator( '.islabeya-empty__title' ) ).toHaveText( 'No hay productos con esos filtros' );
		await expect( page.locator( '.islabeya-empty__text' ) ).toContainText( 'Todos los productos llegan a Cuba; cada vendedor indica si ya están en Cuba o se envían a Cuba' );
		await expect( page.getByRole( 'link', { name: 'Quitar filtros de entrega' } ) ).toBeVisible();
		await abrir( page, '/?s=zzzzqq&post_type=product&entrega=villa-clara' );
		await expect( page.locator( '.islabeya-empty__text' ) ).toContainText( 'Todos los productos llegan a Cuba' );
		await expect( page.locator( '.islabeya-empty__text' ) ).not.toContainText( 'muchos productos' );
	} );

	test( 'Envío gratis y Recogida en tienda no se solapan', async ( { page } ) => {
		await abrir( page, LISTADO );
		const todos = num( await cuenta( page ) );
		const n = {};
		for ( const [ k, q ] of [ [ 'gratis', 'envio=gratis' ], [ 'recogida', 'recogida=1' ], [ 'consulta', 'consulta=1' ] ] ) {
			await abrir( page, `${ LISTADO }&${ q }` );
			n[ k ] = num( await cuenta( page ) );
		}
		expect( n.gratis + n.recogida + n.consulta ).toBe( todos );
	} );
} );
