/**
 * F2: páginas legales y genéricas (T040) y 404 (T041). axe, pestañas con aria-current, un solo <h1>,
 * código 404 y estado vacío. Las páginas de WooCommerce siguen con su contenedor (F3/F4).
 *
 * @see RF-221, DV-19
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

async function sinIncumplimientos( page, zona ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( zona ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

test( 'legales: pestañas, un solo h1 y sin incumplimientos', async ( { page } ) => {
	await page.goto( '/terminos-y-condiciones-compradores/' );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	const pestañas = page.getByRole( 'navigation', { name: 'Documentos legales' } );
	await expect( pestañas.getByRole( 'link' ) ).toHaveText( [ 'Términos', 'Privacidad', 'Devoluciones' ] );
	await expect( pestañas.getByRole( 'link', { name: 'Términos' } ) ).toHaveAttribute( 'aria-current', 'page' );
	await sinIncumplimientos( page, '.islabeya-legal' );
	// En móvil, el aviso para visitantes (RF-203) flota sobre las pestañas: se cierra como lo haría el visitante.
	const aviso = page.getByRole( 'button', { name: 'Cerrar aviso' } );
	if ( await aviso.isVisible() ) {
		await aviso.click();
	}
	await pestañas.getByRole( 'link', { name: 'Devoluciones' } ).click();
	await expect( page ).toHaveURL( /politica-de-devoluciones/ );
	await expect( page.getByRole( 'navigation', { name: 'Documentos legales' } ).getByRole( 'link', { name: 'Devoluciones' } ) ).toHaveAttribute( 'aria-current', 'page' );
} );

test( 'página de WooCommerce: conserva su contenedor', async ( { page } ) => {
	await page.goto( '/carrito/' );
	await expect( page.locator( '.islabeya-legal' ) ).toHaveCount( 0 );
} );

test( '404: código, estado vacío y sin incumplimientos', async ( { page } ) => {
	const r = await page.goto( '/no-existe-esta-pagina/' );
	expect( r.status() ).toBe( 404 );
	await expect( page.locator( 'h1' ) ).toHaveText( 'No encontramos esta página' );
	await expect( page.getByRole( 'link', { name: 'Volver al inicio' } ) ).toBeVisible();
	await sinIncumplimientos( page, '.islabeya-404' );
} );
