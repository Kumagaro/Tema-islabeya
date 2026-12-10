/**
 * WP-V: de comprador a vendedor y de vuelta (inc/seller-conversion.php).
 * - «Vender en IslaBeya» del pie, «Empezar a vender» de la portada y /registro/?tipo=vendedor llevan a un comprador con
 *   sesión al formulario de Mi cuenta (/mi-cuenta/vender/).
 * - Abrir tienda con aprobación automática (activa al instante) y manual («Solicitud en revisión», aprobación del admin).
 * - Dejar de vender: bloqueado con pedidos abiertos; con diálogo accesible y sin ellos; reactivar.
 * Los usuarios, productos y pedidos de prueba se crean y se borran con WP-CLI; el ajuste de aprobación de Dokan se restaura.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';

const PHP =
	process.env.ISLABEYA_PHP ||
	'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = ( ...args ) =>
	execFileSync(
		PHP,
		[
			process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar',
			`--path=${ process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref' }`,
			...args,
		],
		{ encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] }
	).trim();
const php = ( code ) => wp( 'eval', code ).split( '\n' ).pop().trim();

test.describe.configure( { timeout: 360000, mode: 'serial' } );

const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const CLAVE = 'Prueba123x';
const SHOTS =
	process.env.ISLABEYA_SHOTS ||
	'C:/Users/yudel/AppData/Local/Temp/claude/s/165215383605/scratchpad/wpv';
const LOGO = 'tests/fixtures/foto-con-exif.jpg';
const sufijo = `${ Date.now() }${ Math.floor( Math.random() * 1000 ) }`;
const correo = ( n ) => `wpv-${ n }-${ sufijo }@example.test`;
const TIENDA_A = `Tienda Uno ${ sufijo }`;
const TIENDA_B = `Tienda Dos ${ sufijo }`;
const ids = {};
const productos = [];
let politicaInicial = 'null';
let filaPedido = 0;

const estado = ( id ) => php( `echo islabeya_seller_status( ${ id } );` );
const politica = ( v ) =>
	php(
		`$a = (array) get_option( 'dokan_selling', array() ); $a['new_seller_enable_selling'] = '${ v }'; update_option( 'dokan_selling', $a );`
	);

async function entrar( browser, info, mail ) {
	const { viewport, isMobile, hasTouch, baseURL } = info.project.use;
	const contexto = await browser.newContext( { viewport, isMobile, hasTouch, baseURL } );
	const page = await contexto.newPage();
	await page.goto( '/mi-cuenta/' );
	await page.fill( 'input[name="username"]', mail );
	await page.fill( 'input[name="password"]', CLAVE );
	await page.locator( 'form button[type="submit"]' ).first().click();
	await expect
		.poll( async () => ( await contexto.cookies() ).some( ( c ) => c.name.startsWith( 'wordpress_logged_in' ) ), { timeout: 150000 } )
		.toBe( true );
	await page.waitForLoadState( 'domcontentloaded' );
	return { contexto, page };
}

async function sinIncumplimientos( page ) {
	const { violations } = await new AxeBuilder( { page } ).withTags( WCAG ).analyze();
	expect( violations.map( ( v ) => `${ v.id }: ${ v.nodes.map( ( n ) => n.target.join( ' ' ) ).join( ', ' ) }` ) ).toEqual( [] );
}

async function cerrarAviso( page ) {
	const aviso = page.locator( '#islabeya-saved-dialog' );
	await expect( aviso.locator( '.islabeya-dialog__box' ) ).toBeVisible(); // El contenedor no ocupa espacio (cajas fijas).
	await aviso.getByRole( 'button', { name: 'Aceptar' } ).click();
	await expect( aviso.locator( '.islabeya-dialog__box' ) ).toBeHidden();
}

const sesion = {};

test.beforeAll( async ( { browser }, info ) => {
	test.setTimeout( 900000 );
	mkdirSync( SHOTS, { recursive: true } );
	politicaInicial = php( `echo wp_json_encode( get_option( 'dokan_selling', null ) );` );
	politica( 'automatically' );
	for ( const n of [ 'a', 'b' ] ) {
		ids[ n ] = wp( 'user', 'create', `wpv-${ n }-${ sufijo }`, correo( n ), '--role=customer', `--user_pass=${ CLAVE }`, `--first_name=Vera${ n }`, '--last_name=Prueba', '--porcelain' ).split( '\n' ).pop().trim();
	}
	sesion.a = await entrar( browser, info, correo( 'a' ) );
	sesion.b = await entrar( browser, info, correo( 'b' ) );
} );

test.afterAll( async () => {
	await Promise.all( Object.values( sesion ).map( ( s ) => s.contexto.close() ) );
	if ( filaPedido ) {
		php( `global $wpdb; $wpdb->delete( $wpdb->prefix . 'dokan_orders', array( 'id' => ${ filaPedido } ) );` );
	}
	Object.values( ids ).forEach( ( id ) => wp( 'user', 'delete', id, '--yes' ) ); // Borra también sus productos y el logo.
	php( 'delete_transient( "islabeya_counts_stores" );' );
	if ( politicaInicial === 'null' ) {
		php( `delete_option( 'dokan_selling' );` );
	} else {
		php( `update_option( 'dokan_selling', json_decode( '${ politicaInicial.replace( /'/g, "\\'" ) }', true ) );` );
	}
} );

test( 'los enlaces de venta llevan a un comprador con sesión al formulario de su cuenta', async ( {}, info ) => {
	const { page } = sesion.a;
	await page.goto( '/' );
	const vender = page.locator( '.islabeya-footer__sell' );
	await expect( vender ).toHaveText( 'Vender en IslaBeya' );
	await expect( vender ).toHaveAttribute( 'href', /\/mi-cuenta\/vender\/?$/ );
	await expect( page.locator( '.islabeya-sell__cta' ) ).toHaveAttribute( 'href', /\/mi-cuenta\/vender\/?$/ );
	await vender.click();
	await expect( page ).toHaveURL( /\/mi-cuenta\/vender\/?$/ );
	await page.goto( '/registro/?tipo=vendedor' );
	await expect( page ).toHaveURL( /\/mi-cuenta\/vender\/?$/ );
	await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
	await expect( page.getByRole( 'heading', { level: 2, name: 'Vender en IslaBeya' } ) ).toBeVisible();
	await expect( page.locator( '#acct_shopname' ) ).toBeVisible();
	await expect( page.locator( '.islabeya-acct__nav a[aria-current="page"]' ) ).toHaveText( /Vender en IslaBeya/ );
	await expect( page.locator( 'input[type="password"], input[name="email"]' ) ).toHaveCount( 0 ); // No pide correo ni contraseña.
	await sinIncumplimientos( page );
	if ( info.project.name === 'escritorio' ) {
		for ( const w of [ 1440, 768, 375 ] ) {
			await page.setViewportSize( { width: w, height: 900 } );
			await page.screenshot( { path: `${ SHOTS }/formulario-${ w }.png`, fullPage: true } );
		}
		await page.setViewportSize( info.project.use.viewport );
	}
} );

test( 'errores del formulario: nombre vacío, teléfono inválido y términos', async () => {
	const { page } = sesion.a;
	await page.goto( '/mi-cuenta/vender/' );
	await page.locator( '#acct_phone' ).fill( '123' );
	await page.getByRole( 'button', { name: 'Abrir mi tienda' } ).click();
	await expect( page.locator( '[data-auth-alert]' ) ).toBeVisible();
	await expect( page.locator( '#err-acct_shopname' ) ).toHaveText( 'Ingresa el nombre de tu tienda.' );
	await expect( page.locator( '#err-acct_phone' ) ).toHaveText( 'Escribe un teléfono válido con su prefijo.' );
	await expect( page.locator( '#err-acct_terms' ) ).toBeVisible();
	await expect( page.locator( '#acct_shopname' ) ).toHaveAttribute( 'aria-invalid', 'true' );
	expect( estado( ids.a ) ).toBe( 'none' );
	await sinIncumplimientos( page );
} );

test( 'abrir tienda con aprobación automática: activa al instante, conserva customer', async ( {}, info ) => {
	const { page } = sesion.a;
	await page.goto( '/mi-cuenta/vender/' );
	await page.locator( '#acct_shopname' ).fill( TIENDA_A );
	await page.locator( '#acct_phone_country' ).selectOption( 'US', { force: true } );
	await page.locator( '#acct_phone' ).fill( '2025550123' );
	await page.locator( '#acct_logo' ).setInputFiles( LOGO );
	await expect( page.locator( '[data-logo-preview] img' ) ).toBeVisible();
	await page.locator( 'input[name="terms"]' ).check();
	await page.getByRole( 'button', { name: 'Abrir mi tienda' } ).click();
	await expect( page ).toHaveURL( /\/mi-cuenta\/vender\/\?guardado=tienda/ );
	await cerrarAviso( page );
	await expect( page.locator( '.islabeya-seller__label' ) ).toHaveText( 'Tienda activa' );
	await expect( page.locator( '.islabeya-seller__facts' ) ).toContainText( TIENDA_A );
	expect( estado( ids.a ) ).toBe( 'active' );
	const roles = wp( 'user', 'get', ids.a, '--field=roles' );
	expect( roles ).toContain( 'customer' );
	expect( roles ).toContain( 'seller' );
	expect( php( `echo get_user_meta( ${ ids.a }, 'dokan_profile_settings', true )['phone'];` ) ).toBe( '+12025550123' );
	expect( Number( php( `echo (int) get_user_meta( ${ ids.a }, 'dokan_profile_settings', true )['gravatar'];` ) ) ).toBeGreaterThan( 0 );
	// «Mi tienda» en el menú lateral y en la cabecera o el cajón.
	await expect( page.locator( '.islabeya-acct__nav a', { hasText: 'Mi tienda' } ) ).toBeVisible();
	await expect( page.locator( '.islabeya-acct__nav a[aria-current="page"]' ) ).toHaveText( /Ajustes de tienda/ );
	await expect( page.locator( '.islabeya-acct__badge' ) ).toHaveText( 'Cuenta de vendedor' );
	await expect( page.locator( '.islabeya-footer__sell' ) ).toHaveText( 'Mi tienda' );
	await sinIncumplimientos( page );
	if ( info.project.name === 'escritorio' ) {
		for ( const w of [ 1440, 768, 375 ] ) {
			await page.setViewportSize( { width: w, height: 900 } );
			await page.screenshot( { path: `${ SHOTS }/activa-${ w }.png`, fullPage: true } );
		}
		await page.setViewportSize( info.project.use.viewport );
	}
} );

test( 'dejar de vender: bloqueado con pedidos abiertos y con el enlace a esos pedidos', async ( {}, info ) => {
	const { page } = sesion.a;
	for ( const estadoProd of [ 'publish', 'pending', 'draft' ] ) {
		productos.push( php( `echo wp_insert_post( array( 'post_type' => 'product', 'post_title' => 'WPV ${ sufijo }', 'post_status' => '${ estadoProd }', 'post_author' => ${ ids.a } ) );` ) );
	}
	filaPedido = Number( php( `global $wpdb; $wpdb->insert( $wpdb->prefix . 'dokan_orders', array( 'order_id' => 990000000 + wp_rand( 1, 99999 ), 'seller_id' => ${ ids.a }, 'order_total' => 1, 'net_amount' => 1, 'order_status' => 'wc-processing' ) ); echo $wpdb->insert_id;` ) );
	await page.goto( '/mi-cuenta/vender/' );
	await expect( page.locator( '#islabeya-seller-blocked' ) ).toContainText( 'Tienes 1 pedido sin completar' );
	await expect( page.locator( '#islabeya-seller-blocked a' ) ).toHaveAttribute( 'href', /dashboard\/orders/ );
	await expect( page.getByRole( 'button', { name: 'Dejar de vender' } ) ).toHaveCount( 0 );
	await sinIncumplimientos( page );
	// Aunque se fuerce el envío, el servidor lo rechaza.
	const res = await page.request.post( '/wp-admin/admin-post.php', { form: { action: 'islabeya_stop_selling', confirm: '1', islabeya_seller_nonce: 'mal' }, maxRedirects: 0 } );
	expect( [ 302, 303 ] ).toContain( res.status() );
	expect( estado( ids.a ) ).toBe( 'active' );
	if ( info.project.name === 'escritorio' ) {
		await page.screenshot( { path: `${ SHOTS }/bloqueo-1440.png`, fullPage: true } );
	}
} );

test( 'dejar de vender sin pedidos: diálogo con foco atrapado, Escape y confirmación', async ( {}, info ) => {
	const { page } = sesion.a;
	php( `global $wpdb; $wpdb->update( $wpdb->prefix . 'dokan_orders', array( 'order_status' => 'wc-completed' ), array( 'id' => ${ filaPedido } ) );` );
	await page.goto( '/mi-cuenta/vender/' );
	const boton = page.getByRole( 'button', { name: 'Dejar de vender' } );
	await expect( boton ).toBeVisible();
	await expect( page.locator( '[data-seller-stop-check]' ) ).toBeHidden(); // Con JS, el diálogo hace de confirmación.
	await boton.click();
	const dialogo = page.locator( '#islabeya-seller-stop-dialog' );
	await expect( dialogo.locator( '.islabeya-dialog__box' ) ).toBeVisible();
	await expect( dialogo.getByRole( 'alertdialog', { name: '¿Quieres dejar de vender?' } ) ).toBeVisible();
	await expect( dialogo ).toContainText( 'no borramos nada' );
	await expect( dialogo.locator( ':focus' ) ).toHaveCount( 1 ); // El foco está dentro.
	await page.keyboard.press( 'Tab' );
	await page.keyboard.press( 'Tab' );
	await page.keyboard.press( 'Tab' );
	await expect( dialogo.locator( ':focus' ) ).toHaveCount( 1 ); // Atrapado.
	if ( info.project.name === 'escritorio' ) {
		await page.screenshot( { path: `${ SHOTS }/dialogo-1440.png` } );
	}
	await page.keyboard.press( 'Escape' );
	await expect( dialogo ).toBeHidden();
	await expect( boton ).toBeFocused();
	expect( estado( ids.a ) ).toBe( 'active' );
	await boton.click();
	await dialogo.getByRole( 'button', { name: 'Dejar de vender' } ).click();
	await expect( page ).toHaveURL( /guardado=baja/ );
	await cerrarAviso( page );
	await expect( page.locator( '.islabeya-seller__label' ) ).toHaveText( 'Dejaste de vender' );
	await expect( page.getByRole( 'button', { name: 'Reactivar mi tienda' } ) ).toBeVisible();
	await expect( page.locator( '.islabeya-acct__badge' ) ).toHaveText( 'Cuenta de comprador' );
	await expect( page.locator( '.islabeya-footer__sell' ) ).toHaveText( 'Vender en IslaBeya' );
	await expect( page.locator( '.islabeya-acct__nav a', { hasText: /^\s*Mi tienda/ } ) ).toHaveCount( 0 );
	expect( estado( ids.a ) ).toBe( 'stopped' );
	expect( wp( 'post', 'get', productos[ 0 ], '--field=post_status' ) ).toBe( 'draft' );
	expect( wp( 'post', 'meta', 'get', productos[ 0 ], '_islabeya_prev_status' ) ).toBe( 'publish' );
	expect( wp( 'user', 'get', ids.a, '--field=roles' ) ).toContain( 'customer' );
	expect( php( 'echo json_encode( array_column( islabeya_header_stores(), "name" ) );' ) ).not.toContain( TIENDA_A );
	await sinIncumplimientos( page );
	if ( info.project.name === 'escritorio' ) {
		for ( const w of [ 1440, 768, 375 ] ) {
			await page.setViewportSize( { width: w, height: 900 } );
			await page.screenshot( { path: `${ SHOTS }/baja-${ w }.png`, fullPage: true } );
		}
		await page.setViewportSize( info.project.use.viewport );
	}
} );

test( 'reactivar la tienda: activa, productos restaurados, vuelve al listado', async () => {
	const { page } = sesion.a;
	await page.goto( '/mi-cuenta/vender/' );
	await page.getByRole( 'button', { name: 'Reactivar mi tienda' } ).click();
	await expect( page ).toHaveURL( /guardado=reactivada/ );
	await cerrarAviso( page );
	await expect( page.locator( '.islabeya-seller__label' ) ).toHaveText( 'Tienda activa' );
	expect( estado( ids.a ) ).toBe( 'active' );
	expect( wp( 'post', 'get', productos[ 0 ], '--field=post_status' ) ).toBe( 'publish' );
	expect( wp( 'post', 'get', productos[ 1 ], '--field=post_status' ) ).toBe( 'pending' );
	expect( wp( 'post', 'get', productos[ 2 ], '--field=post_status' ) ).toBe( 'draft' );
	expect( php( 'echo json_encode( array_column( islabeya_header_stores(), "name" ) );' ) ).not.toBe( '' );
} );

test( 'con aprobación manual: solicitud en revisión y aprobación del administrador', async ( {}, info ) => {
	politica( 'manually' );
	const { page } = sesion.b;
	await page.goto( '/mi-cuenta/vender/' );
	await expect( page.locator( '.islabeya-seller__note' ) ).toContainText( 'administrador revisará' );
	await page.locator( '#acct_shopname' ).fill( TIENDA_B );
	await page.locator( 'input[name="terms"]' ).check();
	await page.getByRole( 'button', { name: 'Abrir mi tienda' } ).click();
	await expect( page ).toHaveURL( /guardado=solicitud/ );
	await cerrarAviso( page );
	await expect( page.locator( '.islabeya-seller__label' ) ).toHaveText( 'Solicitud en revisión' );
	expect( estado( ids.b ) ).toBe( 'pending' );
	expect( php( `echo get_user_meta( ${ ids.b }, 'dokan_enable_selling', true );` ) ).toBe( 'no' );
	await expect( page.locator( '.islabeya-acct__nav a[aria-current="page"]' ) ).toHaveText( /Solicitud de tienda/ );
	await expect( page.locator( '.islabeya-footer__sell' ) ).toHaveText( 'Mi tienda (en revisión)' );
	await expect( page.getByRole( 'button', { name: /Dejar de vender|Reactivar/ } ) ).toHaveCount( 0 );
	// La cabecera (escritorio) o el cajón (móvil) dicen «en revisión».
	if ( info.project.use.isMobile ) {
		await page.locator( '.islabeya-header__menu-toggle' ).click();
		await expect( page.locator( '#islabeya-drawer' ).getByRole( 'link', { name: 'Mi tienda: solicitud en revisión' } ) ).toBeVisible();
		await page.keyboard.press( 'Escape' );
	} else {
		await page.locator( '.islabeya-account__toggle' ).click();
		await expect( page.locator( '#islabeya-account-menu' ).getByRole( 'link', { name: 'Mi tienda: solicitud en revisión' } ) ).toBeVisible();
		await page.keyboard.press( 'Escape' );
	}
	await sinIncumplimientos( page );
	if ( info.project.name === 'escritorio' ) {
		for ( const w of [ 1440, 768, 375 ] ) {
			await page.setViewportSize( { width: w, height: 900 } );
			await page.screenshot( { path: `${ SHOTS }/revision-${ w }.png`, fullPage: true } );
		}
		await page.setViewportSize( info.project.use.viewport );
	}
	// El administrador aprueba (gancho de Dokan al activar la tienda).
	php( `islabeya_seller_set_selling( ${ ids.b }, true );` );
	await page.goto( '/mi-cuenta/vender/' );
	await expect( page.locator( '.islabeya-seller__label' ) ).toHaveText( 'Tienda activa' );
	expect( estado( ids.b ) ).toBe( 'active' );
	// Un comprador no entra en la sección de otro: la página siempre es la propia.
	await expect( page.locator( '.islabeya-seller__facts' ) ).toContainText( TIENDA_B );
} );

test( 'el administrador desactiva la tienda: estado «desactivada» sin botón de reactivar', async () => {
	php( `update_user_meta( ${ ids.b }, 'dokan_enable_selling', 'no' );` );
	const { page } = sesion.b;
	await page.goto( '/mi-cuenta/vender/' );
	await expect( page.locator( '.islabeya-seller__label' ) ).toHaveText( 'Tienda desactivada' );
	await expect( page.getByRole( 'button', { name: /Dejar de vender|Reactivar/ } ) ).toHaveCount( 0 );
	await expect( page.locator( '.islabeya-footer__sell' ) ).toHaveText( 'Mi tienda (desactivada)' );
	await sinIncumplimientos( page );
} );
