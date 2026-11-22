/**
 * F2: portada (T034). axe-core con y sin sesión, un solo <h1> (RF-204.CA2), movimiento reducido (P-035, RNF-207)
 * y control de pausa (DV-05). Con sesión: ISLABEYA_REF_USER e ISLABEYA_REF_PASS.
 *
 * @see RF-204 a RF-210, DV-05, DT-19
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

async function abrir( page ) {
	await page.goto( '/' );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
}

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).include( '.islabeya-hero' ).include( '.islabeya-home' ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

test( 'sin sesión: sin incumplimientos y un solo h1', async ( { page } ) => {
	await abrir( page );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await sinIncumplimientos( page );
} );

test( 'con sesión: sin incumplimientos', async ( { page } ) => {
	test.skip( ! process.env.ISLABEYA_REF_PASS, 'Faltan las credenciales de la usuaria de la REF' );
	await page.goto( '/wp-login.php' );
	await page.fill( '#user_login', process.env.ISLABEYA_REF_USER || 'maria' );
	await page.fill( '#user_pass', process.env.ISLABEYA_REF_PASS );
	await page.click( '#wp-submit' );
	await page.waitForLoadState( 'load' );
	await abrir( page );
	await sinIncumplimientos( page );
} );

test( 'P-035: con movimiento reducido no se mueve nada', async ( { page } ) => {
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	await abrir( page );
	const track = page.locator( '.islabeya-hero__track' );
	const antes = await track.getAttribute( 'style' );
	await page.waitForTimeout( 7500 );
	expect( await track.getAttribute( 'style' ) ).toBe( antes );
	// La marquesina no anima y los botones de pausa ofrecen reanudar.
	const anim = await page.locator( '.islabeya-mq__track' ).first().evaluate( ( el ) => getComputedStyle( el ).animationName );
	expect( anim ).toBe( 'none' );
	await expect( page.locator( '.islabeya-hero .islabeya-motion-toggle' ) ).toHaveAttribute( 'aria-label', 'Reanudar el movimiento' );
	const rail = page.locator( '.islabeya-rail__track' ).first();
	const scroll = await rail.evaluate( ( el ) => el.scrollLeft );
	await page.waitForTimeout( 4000 );
	expect( await rail.evaluate( ( el ) => el.scrollLeft ) ).toBe( scroll );
} );

test( 'DV-05: el botón de pausa detiene el carrusel principal', async ( { page } ) => {
	await abrir( page );
	const boton = page.locator( '.islabeya-hero .islabeya-motion-toggle' );
	await boton.click();
	await expect( boton ).toHaveAttribute( 'aria-label', 'Reanudar el movimiento' );
	// Se aparta el ratón para que la pausa no dependa de estar encima.
	await page.mouse.move( 0, 0 );
	const track = page.locator( '.islabeya-hero__track' );
	const antes = await track.getAttribute( 'style' );
	await page.waitForTimeout( 7500 );
	expect( await track.getAttribute( 'style' ) ).toBe( antes );
	await boton.click();
	await expect( boton ).toHaveAttribute( 'aria-label', 'Pausar el movimiento' );
} );
