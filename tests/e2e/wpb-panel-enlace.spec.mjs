/**
 * WP-B: entrada al panel del vendedor desde el sitio y aislamiento del panel de Dokan.
 * - «Mi tienda» (cabecera, cajón móvil, Mi cuenta y pie) solo con sesión de vendedor y lleva al panel.
 * - «Vender en IslaBeya» (pie) para visitantes y compradores y lleva al registro de vendedor (?tipo=vendedor).
 * - El panel no carga styles.css del tema antiguo y recupera el estilo de Dokan (lista, títulos, párrafos).
 * Los usuarios de prueba se crean y se borran con WP-CLI.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const wp = ( ...args ) =>
	execFileSync(
		process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe',
		[
			process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar',
			`--path=${ process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref' }`,
			...args,
		],
		{ encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] }
	).trim();
const ultimo = ( t ) => t.split( '\n' ).pop().trim();

test.describe.configure( { timeout: 360000, mode: 'serial' } );

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const CLAVE = 'Prueba123x';
const sufijo = `${ Date.now() }${ Math.floor( Math.random() * 1000 ) }`;
const CORREO_VENDEDOR = `wpb-vendedor-${ sufijo }@example.test`;
const CORREO_CLIENTE = `wpb-cliente-${ sufijo }@example.test`;
const ids = [];
const sesion = {};

async function entrar( browser, opciones, correo ) {
	const contexto = await browser.newContext( opciones );
	const page = await contexto.newPage();
	await page.goto( '/mi-cuenta/' );
	await page.fill( 'input[name="username"]', correo );
	await page.fill( 'input[name="password"]', CLAVE );
	await page.locator( 'form button[type="submit"]' ).first().click();
	// El vendedor aterriza en el panel (lento): basta con tener la cookie de sesión.
	await expect.poll( async () => ( await contexto.cookies() ).some( ( c ) => c.name.startsWith( 'wordpress_logged_in' ) ), { timeout: 280000 } ).toBe( true );
	await page.close();
	return contexto;
}

// Una sola sesión por rol (el acceso es lento en el sitio local).
test.beforeAll( async ( { browser }, info ) => {
	test.setTimeout( 900000 );
	const { viewport, isMobile, hasTouch, baseURL } = info.project.use;
	const opciones = { viewport, isMobile, hasTouch, baseURL };
	const vendedor = ultimo( wp( 'user', 'create', `wpb-v-${ sufijo }`, CORREO_VENDEDOR, '--role=seller', `--user_pass=${ CLAVE }`, '--first_name=Vera', '--last_name=Prueba', '--porcelain' ) );
	wp( 'user', 'meta', 'update', vendedor, 'dokan_enable_selling', 'yes' );
	ids.push( vendedor );
	ids.push( ultimo( wp( 'user', 'create', `wpb-c-${ sufijo }`, CORREO_CLIENTE, '--role=customer', `--user_pass=${ CLAVE }`, '--first_name=Ana', '--last_name=Prueba', '--porcelain' ) ) );
	sesion.vendedor = await entrar( browser, opciones, CORREO_VENDEDOR );
	sesion.cliente = await entrar( browser, opciones, CORREO_CLIENTE );
} );

test.afterAll( async () => {
	await Promise.all( Object.values( sesion ).map( ( c ) => c.close() ) );
	ids.forEach( ( id ) => wp( 'user', 'delete', id, '--yes' ) );
} );
/** Abre el menú de cuenta (escritorio) o el cajón (móvil) con sesión. */
async function abrirMenu( page, isMobile ) {
	if ( isMobile ) {
		await page.locator( '.islabeya-header__menu-toggle' ).click();
		await expect( page.locator( '#islabeya-drawer' ) ).toHaveAttribute( 'data-open', 'true' );
		return page.locator( '#islabeya-drawer' );
	}
	await page.locator( '.islabeya-account__toggle' ).click();
	await expect( page.locator( '#islabeya-account-menu' ) ).toBeVisible();
	return page.locator( '#islabeya-account-menu' );
}

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

test( 'visitante: «Vender en IslaBeya» en el pie lleva al registro de vendedor y no hay «Mi tienda»', async ( { page } ) => {
	await page.goto( '/' );
	const vender = page.locator( 'footer.islabeya-footer' ).getByRole( 'link', { name: 'Vender en IslaBeya' } );
	await expect( vender ).toHaveCount( 1 );
	await expect( vender ).toHaveAttribute( 'href', /\/registro\/\?tipo=vendedor$/ );
	await expect( page.getByRole( 'link', { name: /Mi tienda/ } ) ).toHaveCount( 0 );
	await vender.click();
	await page.waitForURL( /\/registro\/\?tipo=vendedor/ );
	await expect( page.locator( 'input[name="shopname"]' ) ).toBeVisible();
} );

test( 'comprador: «Vender en IslaBeya» en el pie y «Mi tienda» en ningún sitio', async ( { isMobile } ) => {
	const page = await sesion.cliente.newPage();
	await page.goto( '/' );
	await expect( page.locator( 'footer.islabeya-footer' ).getByRole( 'link', { name: 'Vender en IslaBeya' } ) ).toHaveCount( 1 );
	const menu = await abrirMenu( page, isMobile );
	await expect( menu.getByRole( 'link', { name: /Mi cuenta/ } ).first() ).toBeVisible();
	await expect( page.getByRole( 'link', { name: /Mi tienda/ } ) ).toHaveCount( 0 );
	await page.goto( '/mi-cuenta/' );
	await expect( page.locator( 'aside.islabeya-acct__side' ) ).toBeVisible();
	await expect( page.getByRole( 'link', { name: /Mi tienda/ } ) ).toHaveCount( 0 );
} );

test( 'vendedor: «Mi tienda» en cabecera o cajón, Mi cuenta y pie, hacia el panel', async ( { isMobile } ) => {
	const page = await sesion.vendedor.newPage();
	await page.goto( '/' );
	const menu = await abrirMenu( page, isMobile );
	const entrada = menu.getByRole( 'link', { name: 'Mi tienda: panel de vendedor' } );
	await expect( entrada ).toBeVisible();
	await expect( entrada ).toHaveAttribute( 'href', /\/dashboard\/$/ );
	await sinIncumplimientos( page );

	const pie = page.locator( 'footer.islabeya-footer' ).getByRole( 'link', { name: 'Mi tienda' } );
	await expect( pie ).toHaveAttribute( 'href', /\/dashboard\/$/ );
	await expect( page.getByRole( 'link', { name: 'Vender en IslaBeya' } ) ).toHaveCount( 0 );

	await page.goto( '/mi-cuenta/' );
	const lateral = page.locator( 'aside.islabeya-acct__side' ).getByRole( 'link', { name: 'Mi tienda: panel de vendedor' } );
	await expect( lateral ).toBeVisible();
	await sinIncumplimientos( page );
	await lateral.click();
	await page.waitForURL( /\/dashboard\/$/ );
	await expect( page.locator( '.dokan-dashboard-wrap' ) ).toBeVisible();
} );

test( 'foco visible en «Mi tienda» (cabecera o cajón)', async ( { isMobile } ) => {
	const page = await sesion.vendedor.newPage();
	await page.goto( '/' );
	const menu = await abrirMenu( page, isMobile );
	const entrada = menu.getByRole( 'link', { name: /Mi tienda/ } );
	await menu.getByRole( 'link', { name: /Mis compras/ } ).focus();
	await page.keyboard.press( 'Tab' ); // Por teclado: :focus-visible.
	await expect( entrada ).toBeFocused();
	const contorno = await entrada.evaluate( ( el ) => getComputedStyle( el ).outlineStyle );
	expect( contorno ).not.toBe( 'none' );
} );

test( 'panel: sin styles.css del tema antiguo y con el estilo de Dokan', async () => {
	const page = await sesion.vendedor.newPage();
	await page.goto( '/' );
	await expect( page.locator( 'link#temaislabeya_style_main-css' ) ).toHaveCount( 1 ); // El resto del sitio la conserva.

	await page.goto( '/dashboard/' );
	await expect( page.locator( 'body.dokan-dashboard' ) ).toHaveCount( 1 );
	await expect( page.locator( 'link#temaislabeya_style_main-css, link#temaislabeya_tienda-dokan-css, link#temaislabeya_card-productos-css' ) ).toHaveCount( 0 );
	const estilos = await page.evaluate( () => {
		const ul = document.createElement( 'ul' );
		ul.innerHTML = '<li>x</li>';
		const p = document.createElement( 'p' );
		p.textContent = 'x';
		const h3 = document.createElement( 'h3' );
		h3.textContent = 'x';
		const radio = document.createElement( 'input' );
		radio.type = 'radio';
		document.querySelector( '.dokan-dashboard-content' ).append( ul, p, h3, radio );
		const s = ( el ) => getComputedStyle( el );
		return {
			lista: s( ul ).listStyleType,
			margen: s( ul ).marginTop,
			parrafo: s( p ).color,
			titulo: s( h3 ).fontSize,
			radio: s( radio ).appearance,
		};
	} );
	expect( estilos.lista ).toBe( 'disc' );
	expect( estilos.parrafo ).not.toBe( 'rgb(107, 114, 128)' ); // El gris de styles.css.
	expect( estilos.titulo ).not.toBe( '16px' ); // h2, h3 { font-size: 1rem } de styles.css.
	expect( estilos.radio ).not.toBe( 'none' ); // La casilla de base.css no llega al panel.
} );
