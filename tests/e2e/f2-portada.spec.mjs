/**
 * F2: portada (T034). axe-core con y sin sesión, un solo <h1> (RF-204.CA2), movimiento reducido (P-035, RNF-207)
 * y giro automático (DV-05). Con sesión: ISLABEYA_REF_USER e ISLABEYA_REF_PASS.
 *
 * @see RF-204 a RF-210, DV-05, DT-19
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

async function abrir( page ) {
	await page.goto( '/' );
	await expect( page.locator( 'html' ) ).not.toHaveClass( /islabeya-loading/ );
	// El aviso de «Crea tu cuenta» tapa los botones del banner en móvil.
	await page.addStyleTag( { content: '#islabeya-tip,#cookie-notice{display:none!important}' } );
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
	await page.waitForTimeout( 7500 );
	expect( await track.evaluate( ( el ) => el.scrollLeft ) ).toBe( 0 );
	// La marquesina no anima.
	const anim = await page.locator( '.islabeya-mq__track' ).first().evaluate( ( el ) => getComputedStyle( el ).animationName );
	expect( anim ).toBe( 'none' );
	const rail = page.locator( '.islabeya-rail__track' ).first();
	const scroll = await rail.evaluate( ( el ) => el.scrollLeft );
	await page.waitForTimeout( 4000 );
	expect( await rail.evaluate( ( el ) => el.scrollLeft ) ).toBe( scroll );
} );

test( 'banners: giran solos sin botón de pausa, los puntos pasan y el modelo cambia precio y enlace', async ( { page } ) => {
	await abrir( page );
	const track = page.locator( '.islabeya-hero__track' );
	await expect( page.locator( '.islabeya-motion-toggle' ) ).toHaveCount( 0 );
	await expect.poll( () => track.evaluate( ( el ) => el.scrollLeft ), { timeout: 20000 } ).toBeGreaterThan( 0 );
	await page.emulateMedia( { reducedMotion: 'reduce' } ); // Para el giro mientras se comprueba lo demás.
	await page.locator( '.islabeya-hero__dot' ).first().click();
	await expect.poll( () => track.evaluate( ( el ) => el.scrollLeft ) ).toBe( 0 );
	const chips = page.locator( '.islabeya-bn--motos [data-moto]' );
	if ( await chips.count() > 1 ) {
		const cta = page.locator( '.islabeya-bn--motos .islabeya-bn__cta' );
		const antes = await cta.getAttribute( 'href' );
		await chips.nth( 1 ).click();
		await expect( chips.nth( 1 ) ).toHaveAttribute( 'aria-pressed', 'true' );
		await expect( cta ).not.toHaveAttribute( 'href', antes );
	}
	await page.locator( '.islabeya-hero__dot' ).nth( 1 ).click();
	await expect.poll( () => track.evaluate( ( el ) => el.scrollLeft ) ).toBeGreaterThan( 0 );
	await expect( page.locator( '.islabeya-hero__dot' ).nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );
} );

test( '«Ver eléctricas» enciende el faro y después navega', async ( { page } ) => {
	await abrir( page );
	await page.locator( '.islabeya-hero__dot' ).last().click();
	const banner = page.locator( '.islabeya-bn--electric' );
	const href = await banner.locator( '.islabeya-bn__cta' ).getAttribute( 'href' );
	await banner.locator( '.islabeya-bn__cta' ).click();
	await expect( banner ).toHaveClass( /is-on/ );
	await page.waitForURL( href );
	await page.goBack();
	await expect( banner ).not.toHaveClass( /is-on/ );
} );
