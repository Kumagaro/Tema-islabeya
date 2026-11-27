/**
 * F1: aviso para visitantes (RF-203, P-019 y P-020) y componentes con sesión sin incumplimientos de axe-core (P-029).
 * Con sesión se entra como la usuaria de la REF: ISLABEYA_REF_USER e ISLABEYA_REF_PASS (sitio de referencia, T001).
 *
 * @see RF-201, RF-203, RF-222, DT-16, DT-19
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const FICHA = '/product/bici-moto-electrica-torvan-tormax-one/';
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];

async function abrir( page ) {
	await page.goto( FICHA );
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

async function sinIncumplimientos( page, selectores ) {
	const builder = new AxeBuilder( { page } ).withTags( WCAG );
	selectores.forEach( ( s ) => builder.include( s ) );
	const { violations } = await builder.analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

test.describe( 'aviso para visitantes', () => {
	test( 'se muestra, se cierra y sigue cerrado en otras páginas hasta pasado el plazo', async ( { page } ) => {
		await page.clock.install();
		await abrir( page );
		const tip = page.locator( '#islabeya-tip' );
		await expect( tip ).toHaveAttribute( 'data-open', 'true' );
		await page.locator( '.islabeya-tip__close' ).click();
		await expect( tip ).toHaveAttribute( 'data-open', 'false' );
		// El foco pasa al logo y no se pierde (RF-203.CA2).
		await expect( page.locator( '.islabeya-header__logo' ) ).toBeFocused();
		// Ya no reaparece a los 30 s ni al cambiar de página (decisión del 2026-11-27).
		await page.clock.runFor( 60000 );
		await expect( tip ).toHaveAttribute( 'data-open', 'false' );
		await page.goto( '/' );
		await expect( page.locator( '#islabeya-tip' ) ).toHaveAttribute( 'data-open', 'false' );
		// Pasado el plazo (24 h provisionales, ACLARAR-130) vuelve.
		await page.clock.fastForward( '24:00:01' );
		await page.reload();
		await expect( page.locator( '#islabeya-tip' ) ).toHaveAttribute( 'data-open', 'true' );
	} );

	test( 'P-020: no tapa el elemento que tiene el foco', async ( { page } ) => {
		await abrir( page );
		const tip = page.locator( '#islabeya-tip' );
		await expect( tip ).toHaveAttribute( 'data-open', 'true' );
		// Un botón justo debajo del aviso recibe el foco: el aviso se oculta mientras lo taparía.
		await page.evaluate( () => {
			const r = document.getElementById( 'islabeya-tip' ).getBoundingClientRect();
			const b = document.createElement( 'button' );
			b.id = 'bajo-el-aviso';
			b.textContent = 'Bajo el aviso';
			b.style.cssText = `position:fixed;top:${ r.top + 10 }px;left:${ r.left + 10 }px;z-index:1`;
			document.body.appendChild( b );
		} );
		await page.locator( '#bajo-el-aviso' ).focus();
		await expect( tip ).toHaveAttribute( 'data-open', 'false' );
		await page.locator( '.islabeya-header__logo' ).focus();
		await expect( tip ).toHaveAttribute( 'data-open', 'true' );
	} );

	test( 'se anuncia una sola vez por visita', async ( { page } ) => {
		await abrir( page );
		const region = page.locator( '[data-islabeya-tip-announce]' );
		await expect( region ).toContainText( 'Crea tu cuenta' );
		await abrir( page );
		await expect( region ).toHaveText( '' );
	} );

	test( 'P-019: con sesión no existe', async ( { page } ) => {
		await entrar( page );
		await abrir( page );
		await expect( page.locator( '#islabeya-tip' ) ).toHaveCount( 0 );
	} );
} );

test.describe( 'con sesión', () => {
	test( 'menú de cuenta y diálogo de cerrar sesión sin incumplimientos', async ( { page, isMobile } ) => {
		await entrar( page );
		await abrir( page );
		if ( isMobile ) {
			await page.locator( '.islabeya-header__menu-toggle' ).click();
			await expect( page.locator( '#islabeya-drawer' ) ).toHaveAttribute( 'data-open', 'true' );
			await page.waitForTimeout( 600 ); // fin de la animación de entrada del cajón
			await sinIncumplimientos( page, [ '#islabeya-drawer' ] );
			await page.locator( '#islabeya-drawer .islabeya-logout' ).click();
		} else {
			await page.locator( '.islabeya-account__toggle' ).click();
			await expect( page.locator( '#islabeya-account-menu' ) ).toBeVisible();
			await sinIncumplimientos( page, [ '#islabeya-header' ] );
			await page.locator( '.islabeya-account .islabeya-logout' ).click();
		}
		// La caja: el envoltorio mide 0 px porque su contenido es position: fixed.
		const dialog = page.locator( '#islabeya-logout-dialog .islabeya-dialog__box' );
		await expect( dialog ).toBeVisible();
		await expect( dialog.getByRole( 'button', { name: 'Cancelar' } ) ).toBeFocused();
		await sinIncumplimientos( page, [ '#islabeya-logout-dialog' ] );
		// Cancelar no cierra la sesión.
		await page.keyboard.press( 'Escape' );
		await expect( dialog ).toBeHidden();
		await expect( page.locator( '#islabeya-tip' ) ).toHaveCount( 0 );
	} );
} );
