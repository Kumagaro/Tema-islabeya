/**
 * F2: ficha de producto (T039). axe con y sin sesión, un solo <h1>, sin "Compra protegida" (DV-20),
 * variaciones sin JS (P-047), opciones desactivadas y precio de la variación con JS (CA5), teclado en la
 * galería y la ampliación (P-048) y "Comprar ahora" al pago.
 * El producto variable lo crea docs/herramientas/datos-ref/variable.php.
 *
 * @see RF-214, DV-12 a DV-14, DV-20
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const SIMPLE = '/product/moto-torvan-raptor-180cc-fibra-de-carbono/';
const VARIABLE = '/product/casco-torvan-de-prueba/';

async function abrir( page, url ) {
	await page.goto( url );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
}

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '.islabeya-product' ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

test( 'sin sesión: sin incumplimientos, un solo h1 y sin "Compra protegida"', async ( { page } ) => {
	await abrir( page, SIMPLE );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.locator( '.islabeya-crumbs' ) ).toContainText( 'Transporte' );
	await expect( page.getByText( 'Compra protegida' ) ).toHaveCount( 0 );
	await expect( page.getByText( 'Pagos seguros' ) ).toBeVisible();
	await expect( page.locator( '.islabeya-specs dt' ).first() ).toHaveText( 'Marca' );
	await sinIncumplimientos( page );
	await abrir( page, VARIABLE );
	await sinIncumplimientos( page );
} );

test( 'con sesión: sin incumplimientos', async ( { page } ) => {
	test.skip( ! process.env.ISLABEYA_REF_PASS, 'Faltan las credenciales de la usuaria de la REF' );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.ISLABEYA_REF_USER || 'maria' );
	await page.fill( '#user_pass', process.env.ISLABEYA_REF_PASS );
	await page.click( '#wp-submit' );
	await page.waitForLoadState( 'load' );
	await abrir( page, SIMPLE );
	await expect( page.locator( '.islabeya-pbuy__fav' ) ).toBeVisible();
	await sinIncumplimientos( page );
} );

test( '«añadido» sale como aviso del tema, sin caja de WooCommerce, y un segundo clic no reenvía', async ( { page } ) => {
	await abrir( page, SIMPLE );
	const envios = [];
	page.on( 'request', ( r ) => r.method() === 'POST' && ! r.url().includes( 'wc-ajax' ) && envios.push( r.url() ) );
	const boton = page.getByRole( 'button', { name: 'Añadir al carrito' } );
	// Dos clics seguidos en la misma página: el segundo no envía y el botón queda ocupado.
	const ocupado = await boton.evaluate( async ( b ) => {
		b.click();
		await new Promise( ( r ) => setTimeout( r, 0 ) );
		const estado = b.getAttribute( 'aria-busy' );
		b.click();
		return estado;
	} );
	expect( ocupado ).toBe( 'true' );
	// El toast dura 2,4 s y aparece al cargar la página nueva: se espera a que exista, no a que termine la carga.
	await page.locator( '#islabeya-toast-region .islabeya-toast' ).waitFor();
	await expect( page.locator( '#islabeya-toast-region' ) ).toContainText( 'Añadido al carrito' );
	await expect( page.locator( '.woocommerce-message' ) ).toHaveCount( 0 );
	expect( envios ).toHaveLength( 1 );
} );

test( 'CA5: opciones sin stock desactivadas y precio de la variación', async ( { page } ) => {
	await abrir( page, VARIABLE );
	const opcion = ( grupo, valor ) => page.getByRole( 'group', { name: grupo } ).getByRole( 'button', { name: valor } );
	await expect( page.locator( '.islabeya-variation__select' ).first() ).toBeHidden();
	await expect( page.locator( '.islabeya-buy__now' ) ).toHaveClass( /disabled/ );
	await opcion( 'Color', 'Rojo' ).click();
	await expect( opcion( 'Color', 'Rojo' ) ).toHaveAttribute( 'aria-pressed', 'true' );
	await expect( opcion( 'Talla', 'L' ) ).toBeDisabled();
	await opcion( 'Talla', 'M' ).click();
	await expect( page.locator( '.islabeya-pbuy__price' ) ).toContainText( '50,00' );
	await expect( page.locator( '.islabeya-buy__now' ) ).not.toHaveClass( /disabled/ );
	await opcion( 'Color', 'Negro' ).click();
	await expect( opcion( 'Talla', 'L' ) ).toBeEnabled();
} );

test( 'P-048: galería y ampliación con teclado', async ( { page } ) => {
	await abrir( page, VARIABLE );
	const principal = page.locator( '.islabeya-gallery__img' );
	const antes = await principal.getAttribute( 'src' );
	const segunda = page.getByRole( 'button', { name: 'Ver foto 2' } );
	await segunda.focus();
	await page.keyboard.press( 'Enter' );
	await expect( segunda ).toHaveAttribute( 'aria-pressed', 'true' );
	expect( await principal.getAttribute( 'src' ) ).not.toBe( antes );
	const ampliar = page.locator( '[data-islabeya-zoom]' );
	await ampliar.focus();
	await page.keyboard.press( 'Enter' );
	const visor = page.getByRole( 'dialog' );
	await expect( visor ).toBeVisible();
	await expect( visor.locator( '.islabeya-zoom__count' ) ).toContainText( 'Foto 2 de 3' );
	await page.keyboard.press( 'ArrowRight' );
	await expect( visor.locator( '.islabeya-zoom__count' ) ).toContainText( 'Foto 3 de 3' );
	await page.keyboard.press( 'Escape' );
	await expect( visor ).toBeHidden();
	await expect( ampliar ).toBeFocused();
} );

test( '"Comprar ahora" añade y lleva al pago', async ( { page } ) => {
	await abrir( page, SIMPLE );
	await page.getByRole( 'button', { name: 'Comprar ahora' } ).click();
	await expect( page ).toHaveURL( /finalizar-compra|checkout/ );
} );

test.describe( 'sin JS', () => {
	test.use( { javaScriptEnabled: false } );

	test( 'P-047: la variación se elige con los select y se añade al carrito', async ( { page, isMobile } ) => {
		test.skip( isMobile, 'Basta con escritorio' );
		await page.goto( VARIABLE );
		await page.locator( 'select[name="attribute_color"]' ).selectOption( 'Negro' );
		await page.locator( 'select[name="attribute_talla"]' ).selectOption( 'M' );
		await page.getByRole( 'button', { name: 'Añadir al carrito' } ).click();
		await expect( page.locator( '.woocommerce-message' ) ).toHaveCount( 0 );
		await page.goto( '/carrito/' );
		await expect( page.locator( '.islabeya-cart__del' ).first() ).toBeVisible();
	} );
} );
