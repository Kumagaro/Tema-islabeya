/**
 * F2: tarjeta de producto (RF-212, T031). axe-core con y sin sesión, "Añadir al carrito" → "Carrito" por fragmentos
 * (DV-03, ACLARAR-123) y corazón de favoritos con YITH (C-4) que actualiza el contador de la cabecera.
 * Con sesión se entra como la usuaria de la REF: ISLABEYA_REF_USER e ISLABEYA_REF_PASS.
 *
 * @see RF-212, DV-03, DT-19
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const LISTADO = '/product-category/transporte/';
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

async function abrir( page ) {
	await page.goto( LISTADO );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
}

async function entrar( page ) {
	test.skip( ! process.env.ISLABEYA_REF_PASS, 'Faltan las credenciales de la usuaria de la REF' );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.ISLABEYA_REF_USER || 'maria' );
	await page.fill( '#user_pass', process.env.ISLABEYA_REF_PASS );
	await page.click( '#wp-submit' );
	await page.waitForLoadState( 'load' );
}

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '.islabeya-pcard' ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

/** Vacía el carrito con la Store API (repetible). */
async function vaciarCarrito( page ) {
	await page.evaluate( async () => {
		const r = await fetch( '/wp-json/wc/store/v1/cart', { credentials: 'include' } );
		const nonce = r.headers.get( 'Nonce' );
		const cart = await r.json();
		for ( const item of cart.items ) {
			await fetch( '/wp-json/wc/store/v1/cart/remove-item', {
				method: 'POST',
				credentials: 'include',
				headers: { Nonce: nonce, 'Content-Type': 'application/json' },
				body: JSON.stringify( { key: item.key } ),
			} );
		}
	} );
}

test( 'sin sesión: sin incumplimientos y sin corazón (DV-03)', async ( { page } ) => {
	await abrir( page );
	await expect( page.locator( '.islabeya-pcard' ).first() ).toBeVisible();
	await expect( page.locator( '.islabeya-pcard__fav' ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-pcard__cta:not(.islabeya-pcard__incart)' ).first() ).toBeVisible();
	await sinIncumplimientos( page );
} );

test( 'con sesión: sin incumplimientos', async ( { page } ) => {
	await entrar( page );
	await abrir( page );
	await expect( page.locator( '.islabeya-pcard__fav' ).first() ).toBeVisible();
	await sinIncumplimientos( page );
} );

test( 'añadir al carrito cambia la tarjeta a "Carrito" y sigue así al recargar', async ( { page } ) => {
	await abrir( page );
	await vaciarCarrito( page );
	await abrir( page );
	const card = page.locator( '.islabeya-pcard:has(.ajax_add_to_cart)' ).first();
	const id = await card.getAttribute( 'data-product-id' );
	await card.locator( '.ajax_add_to_cart' ).click();
	const enCarrito = page.locator( `.islabeya-pcard[data-product-id="${ id }"] .islabeya-pcard__incart` );
	await expect( enCarrito ).toBeVisible();
	await expect( enCarrito ).toHaveAccessibleName( 'Ir al carrito' );
	// La página es cacheable: el estado llega por fragmentos también al recargar.
	await abrir( page );
	await expect( enCarrito ).toBeVisible();
	await vaciarCarrito( page );
} );

test( 'el corazón guarda y quita de favoritos y actualiza el contador', async ( { page }, info ) => {
	test.skip( info.project.name === 'movil', 'El contador de la cabecera es de escritorio; en móvil se cubre con axe' );
	await entrar( page );
	await abrir( page );
	const fav = page.locator( '.islabeya-pcard__fav[aria-pressed="false"]' ).first();
	const id = await fav.locator( 'xpath=ancestor::article' ).getAttribute( 'data-product-id' );
	const boton = page.locator( `.islabeya-pcard[data-product-id="${ id }"] .islabeya-pcard__fav` );
	const contador = page.locator( '.islabeya-hfav' );
	const antes = Number( await contador.getAttribute( 'data-count' ) );

	await boton.click();
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'true' );
	await expect( boton ).toHaveAccessibleName( 'Quitar de favoritos' );
	await expect( contador ).toHaveAttribute( 'data-count', String( antes + 1 ) );

	// El servidor lo guardó: al recargar sigue marcado.
	await abrir( page );
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'true' );

	await boton.click();
	await expect( boton ).toHaveAttribute( 'aria-pressed', 'false' );
	await expect( contador ).toHaveAttribute( 'data-count', String( antes ) );
} );
