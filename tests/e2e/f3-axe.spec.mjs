/**
 * F3 (T058, P-090): axe-core WCAG 2.2 AA sobre la página entera en las pantallas de F3 que los demás specs no
 * cubren sin excluir el aviso: carrito (página y cajón, vacío y con productos) y checkout en el paso 1.
 * Única excepción: EX-01 (plan §10, caduca 2027-02-27), contraste de botones, título y texto del aviso para visitantes.
 *
 * @see RNF-201, RNF-202, EX-01
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
test.setTimeout( 420000 );
// EX-01, caduca 2027-02-27 (plan §10): solo el contraste de los botones, el título y el texto del aviso, que siguen la REF.
const EX01 = [ '.islabeya-tip__join', '.islabeya-tip__login', '.islabeya-tip__title', '.islabeya-tip__text' ];

async function axeLimpio( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).analyze();
	const reales = violations
		.map( ( v ) => ( { ...v, nodes: v.nodes.filter( ( n ) => ! ( v.id === 'color-contrast' && n.target.every( ( t ) => EX01.some( ( s ) => String( t ).includes( s ) ) ) ) ) } ) )
		.filter( ( v ) => v.nodes.length );
	expect( reales.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ' | ' ) }` ) ).toEqual( [] );
}

async function añadir( page ) {
	await page.goto( '/?add-to-cart=151&quantity=2' ); // el sitio de referencia es muy lento con un carrito lleno: una sola llamada
}

async function abrirCajon( page, isMobile ) {
	await page.goto( '/' );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
	if ( isMobile ) {
		await page.getByRole( 'button', { name: 'Abrir menú' } ).click();
		await page.locator( '.islabeya-drawer__row[data-islabeya-cart-open]' ).click();
	} else {
		await page.locator( 'a.islabeya-hcart' ).click();
	}
	await expect( page.getByRole( 'dialog', { name: 'Carrito' } ) ).toBeVisible();
	await page.waitForTimeout( 1000 );
}

test( 'página del carrito vacía', async ( { page } ) => {
	await page.goto( '/carrito/' );
	await axeLimpio( page );
} );

test( 'página del carrito con productos', async ( { page } ) => {
	await añadir( page );
	await page.goto( '/carrito/' );
	await axeLimpio( page );
} );

test( 'cajón del carrito vacío (página entera)', async ( { page, isMobile } ) => {
	await abrirCajon( page, isMobile );
	await axeLimpio( page );
} );

test( 'cajón del carrito con productos (página entera)', async ( { page, isMobile } ) => {
	await añadir( page );
	await abrirCajon( page, isMobile );
	await expect( page.locator( '.islabeya-cart__item' ).first() ).toBeVisible();
	await axeLimpio( page );
} );

test( 'checkout en el paso 1 (página entera)', async ( { page } ) => {
	await añadir( page );
	await page.goto( '/checkout/' );
	await page.waitForFunction( () => ! document.querySelector( '.blockUI' ), null, { timeout: 90000 } );
	await axeLimpio( page );
} );
