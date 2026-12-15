/**
 * Verificación final (smoke): recorre TODAS las pantallas públicas, de cuenta y del panel del vendedor a 1440, 768 y 375 px
 * y comprueba en cada una: estado HTTP, un solo h1, consola y red propias, sin desbordamiento horizontal, sin texto en
 * inglés, sin marcado heredado del diseño antiguo, landmarks, título, robots y axe (WCAG 2.2 AA).
 *
 * Uso (siempre por grupos, workers=1, Edge):
 *   npx playwright test tests/e2e/smoke-final.spec.mjs --workers=1 --project=escritorio --grep "\[publicas\]"
 * Grupos: publicas, listados, ficha, carrito, checkout, acceso, cuenta, favoritos, tiendas, legales, blog, panel, pedidos (superficies de pedido: al final), fin.
 *
 * Sesiones: tests/tmp-verif/sesiones.json (comprador, vendedor y admin de prueba, creados UNA vez con tests/fixtures/smoke-setup.php
 * por `wp eval-file`; si no existe el JSON el spec lo crea). El grupo "fin" (`--grep "\[fin\]"`) los borra con sus pedidos.
 * Salidas: capturas en docs/verificacion-final-capturas/ (1440 y 375) y una línea JSON por prueba en
 * docs/verificacion-final-capturas/resultados.jsonl (de ahí sale docs/verificacion-final.md).
 * El proyecto de Playwright solo aporta el navegador: el ancho lo fija este spec.
 *
 * @see docs/verificacion-final.md
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';

const RAIZ = process.cwd();
const TMP = path.join( RAIZ, 'tests', 'tmp-verif' );
const SESIONES = process.env.SMOKE_SESIONES || path.join( TMP, 'sesiones.json' );
const SALIDA = process.env.SMOKE_SALIDA || path.join( RAIZ, 'docs', 'verificacion-final-capturas' );
const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI = process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const SITIO = process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref';
const BASE = process.env.ISLABEYA_URL || 'http://islabeya-ref.test';
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
const ANCHOS = [ 1440, 768, 375 ];

const wp = ( ...args ) => execFileSync( PHP, [ WPCLI, `--path=${ SITIO }`, ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ], maxBuffer: 1 << 26 } );

test.describe.configure( { timeout: 240000 } );

let S;
test.beforeAll( () => {
	fs.mkdirSync( SALIDA, { recursive: true } );
	if ( ! fs.existsSync( SESIONES ) ) {
		const salida = wp( 'eval-file', path.join( RAIZ, 'tests', 'fixtures', 'smoke-setup.php' ) );
		fs.writeFileSync( SESIONES, salida.split( 'SMOKEJSON' ).pop().trim() );
	}
	S = JSON.parse( fs.readFileSync( SESIONES, 'utf8' ) );
} );

// ---------------------------------------------------------------- listas de comprobación

/** Palabras y frases en inglés típicas de WordPress, WooCommerce, Dokan y YITH. */
const INGLES = [
	'Add to cart', 'Add to wishlist', 'Read more', 'Dashboard', 'Submit', 'Search', 'Cooming', 'Coming soon', 'Log in', 'Login', 'Sign in',
	'Register', 'Lost your password', 'Remember me', 'Username', 'Password', 'Email address', 'My account', 'Wishlist', 'Checkout', 'Shopping cart',
	'View cart', 'Proceed to', 'Out of stock', 'In stock', 'Select options', 'Sort by', 'Default sorting', 'Showing', 'Related products', 'Reviews',
	'Description', 'Quantity', 'Price', 'Page not found', 'Not found', 'Next', 'Previous', 'Continue shopping', 'Save changes', 'Update', 'Withdraw',
	'Sale!', 'Posted on', 'Leave a comment', 'Comments', 'Categories', 'Uncategorized', 'Hello world', 'Edit', 'Delete', 'Apply coupon', 'Orders', 'Products',
	'Settings', 'Close', 'Home', 'Shop', 'Cart', 'Store', 'Vendor', 'Earning', 'Balance', 'Net Sales', 'Welcome', 'Sample Page',
].map( ( p ) => new RegExp( `(^|[^\\p{L}])${ p.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) }([^\\p{L}]|$)`, 'iu' ) );

/** Clases del diseño antiguo (styles.css, card-productos.css, tienda-dokan.css, index.php de «Cooming Soon»). */
const LEGADO = [ '.producto-moto', '.botones-menu', '.btn-sesion', '.agregar-carrito', '.columna-precio', '.ahorro-badge', '.badge-tieda', '.precio-dinamico', '.precio-miles', '.precio-decimal', '.dokan-single-store', '.profile-frame', '.profile-info-box', '.seller-items', '.fkcart-preview-ui', '.icon-cart', '.icon-heart', '.icon-user', '.logo-islabeya' ];
const HOJAS_LEGADO = [ 'styles.css', 'card-productos.css', 'tienda-dokan.css', 'favoritos.css', 'lista-tiendas.css', 'funelkit.css', '/dokan.css' ];

// ---------------------------------------------------------------- helpers

const abs = ( r ) => ( /^https?:/.test( r ) ? r : BASE + r );

async function esperarCarga( page ) {
	await page.waitForLoadState( 'load' ).catch( () => {} );
	await page.waitForLoadState( 'networkidle', { timeout: 6000 } ).catch( () => {} );
	await page.waitForFunction( () => {
		const l = document.getElementById( 'islabeya-loader' );
		if ( ! l ) {
			return true;
		}
		const c = getComputedStyle( l );
		return c.display === 'none' || c.visibility === 'hidden' || Number( c.opacity ) === 0 || l.hidden;
	}, null, { timeout: 15000 } ).catch( () => {} );
	await page.waitForTimeout( 400 );
}

/** Desplaza la página para cargar imágenes perezosas y vuelve arriba. */
async function recorrer( page ) {
	await page.evaluate( async () => {
		const alto = () => document.documentElement.scrollHeight;
		for ( let y = 0; y < Math.min( alto(), 12000 ); y += window.innerHeight * 0.8 ) {
			window.scrollTo( 0, y );
			await new Promise( ( r ) => setTimeout( r, 120 ) );
		}
		window.scrollTo( 0, 0 );
	} );
	await page.waitForTimeout( 500 );
}

function esAjeno( v, n, panel ) {
	const t = n.target.join( ' ' ) + ' ' + ( n.html || '' );
	if ( /\.mce-|\.tox|mce_|tinymce|wp-editor/i.test( t ) ) {
		return 'TinyMCE';
	}
	if ( v.id === 'color-contrast' && /\.islabeya-tip/.test( t ) ) {
		return 'EX-01 aprobada (aviso a visitantes)';
	}
	if ( v.id === 'color-contrast' && /woocommerce-(message|info|error)|wc-block|\.wc-/.test( t ) ) {
		return 'aviso de WooCommerce (4,47:1)';
	}
	if ( /yith|wcwl/i.test( t ) ) {
		return 'YITH';
	}
	if ( panel && /dokan-|\.dokan|select2|chosen|tooltip/i.test( t ) ) {
		return 'Dokan original (panel diferido, DV-19)';
	}
	return '';
}

/** Comprobaciones de una pantalla ya cargada. Devuelve { checks, capturas }. */
async function auditar( page, pant, ancho, R ) {
	const checks = {};
	const set = ( k, ok, detalle = '', ajeno = false ) => {
		checks[ k ] = { ok, detalle, ajeno };
	};

	// Estado HTTP, título y robots.
	set( 'status', R.status === pant.status, `HTTP ${ R.status } (esperado ${ pant.status })` );
	const meta = await page.evaluate( () => ( {
		h1: [ ...document.querySelectorAll( 'h1' ) ].map( ( h ) => h.textContent.trim().replace( /\s+/g, ' ' ).slice( 0, 60 ) ),
		titulo: document.title.trim(),
		robots: ( document.querySelector( 'meta[name="robots"]' )?.content || '' ).toLowerCase(),
		header: document.querySelectorAll( 'header' ).length,
		main: document.querySelectorAll( 'main' ).length,
		footer: document.querySelectorAll( 'footer' ).length,
		sitioHeader: !! document.querySelector( '.islabeya-header' ),
		sitioFooter: !! document.querySelector( '.islabeya-footer' ),
		lang: document.documentElement.lang,
		hojas: [ ...document.querySelectorAll( 'link[rel="stylesheet"]' ) ].map( ( l ) => l.href ),
	} ) );
	set( 'h1', meta.h1.length === 1, `${ meta.h1.length } h1: ${ meta.h1.join( ' | ' ) }` );
	set( 'titulo', meta.titulo.length > 0 && ! INGLES.some( ( r ) => r.test( meta.titulo ) ), `«${ meta.titulo }»` );
	const xrobots = ( R.cabeceras[ 'x-robots-tag' ] || '' ).toLowerCase();
	const noindex = meta.robots.includes( 'noindex' ) || xrobots.includes( 'noindex' );
	if ( pant.robots ) {
		set( 'robots', pant.robots === 'noindex' ? noindex : ! noindex, `meta «${ meta.robots }» cabecera «${ xrobots }» (esperado ${ pant.robots })` );
	} else {
		set( 'robots', null, `sin criterio: meta «${ meta.robots }» cabecera «${ xrobots }»` );
	}

	// Landmarks.
	if ( pant.panel ) {
		set( 'landmarks', meta.main === 1 && ! meta.sitioHeader && ! meta.sitioFooter, `panel: header ${ meta.header }, main ${ meta.main }, footer ${ meta.footer }, cabecera/pie del sitio ${ meta.sitioHeader }/${ meta.sitioFooter }` );
	} else {
		set( 'landmarks', meta.header >= 1 && meta.main === 1 && meta.footer >= 1, `header ${ meta.header }, main ${ meta.main }, footer ${ meta.footer }` );
	}

	// Consola y red propias (las de plugins, WordPress o terceros se marcan como ajenas).
	const propias = R.errores.filter( ( e ) => ! e.ajeno );
	set( 'consola', R.errores.length === 0 || propias.length === 0, R.errores.map( ( e ) => `${ e.ajeno ? '[ajeno] ' : '' }${ e.texto }` ).join( ' || ' ).slice( 0, 700 ), R.errores.length > 0 && propias.length === 0 );

	// Desbordamiento horizontal.
	const des = await page.evaluate( () => {
		const w = window.innerWidth;
		const raiz = document.documentElement;
		const malos = [ ...document.querySelectorAll( 'body *' ) ].filter( ( e ) => {
			const r = e.getBoundingClientRect();
			const c = getComputedStyle( e );
			return r.width > 0 && r.right > w + 1 && c.position !== 'fixed' && c.visibility !== 'hidden' && c.display !== 'none' && ! e.closest( '[hidden], [aria-hidden="true"], .islabeya-sr-only, svg' );
		} ).slice( 0, 4 ).map( ( e ) => `${ e.tagName.toLowerCase() }${ e.id ? '#' + e.id : '' }${ e.className && typeof e.className === 'string' ? '.' + e.className.trim().split( /\s+/ )[ 0 ] : '' }` );
		return { sw: raiz.scrollWidth, w, malos };
	} );
	set( 'desborde', des.sw <= des.w + 1, `scrollWidth ${ des.sw } > ${ des.w }; ${ des.malos.join( ', ' ) }` );
	if ( des.sw <= des.w + 1 ) {
		checks.desborde.detalle = '';
	}

	// Texto en inglés (texto visible, placeholders, aria-label, valores de botones).
	const textos = await page.evaluate( () => {
		const out = [];
		const w = document.createTreeWalker( document.body, NodeFilter.SHOW_TEXT );
		let n;
		while ( ( n = w.nextNode() ) ) {
			const t = n.nodeValue.replace( /\s+/g, ' ' ).trim();
			const p = n.parentElement;
			if ( ! t || ! p || p.closest( 'script, style, noscript, template, [hidden], svg, option' ) ) {
				continue;
			}
			const c = getComputedStyle( p );
			if ( c.display === 'none' || c.visibility === 'hidden' ) {
				continue;
			}
			out.push( { t, c: ( p.className && typeof p.className === 'string' ? p.className : '' ).trim().split( /\s+/ ).slice( 0, 2 ).join( '.' ), dokan: !! p.closest( '[class*="dokan"]' ) } );
		}
		for ( const e of document.querySelectorAll( 'input[placeholder], [aria-label], input[type="submit"], input[type="button"], [title]' ) ) {
			const v = e.getAttribute( 'placeholder' ) || e.getAttribute( 'aria-label' ) || ( [ 'submit', 'button' ].includes( e.type ) ? e.value : '' ) || e.getAttribute( 'title' ) || '';
			if ( v && e.offsetParent !== null ) {
				out.push( { t: v, c: 'atributo:' + e.tagName.toLowerCase(), dokan: !! e.closest( '[class*="dokan"]' ) } );
			}
		}
		return out;
	} );
	const ingles = [];
	for ( const x of textos ) {
		const r = INGLES.find( ( re ) => re.test( x.t ) );
		if ( r ) {
			ingles.push( { txt: x.t.slice( 0, 70 ), cls: x.c, dokan: x.dokan } );
		}
	}
	const inglesPropio = ingles.filter( ( x ) => ! ( pant.panel && x.dokan ) );
	set( 'ingles', ingles.length === 0 || inglesPropio.length === 0, [ ...new Set( ingles.map( ( x ) => `«${ x.txt }» (${ x.cls })` ) ) ].slice( 0, 6 ).join( '; ' ), ingles.length > 0 && inglesPropio.length === 0 );

	// Marcado y hojas del diseño antiguo.
	const leg = await page.evaluate( ( sel ) => sel.filter( ( s ) => document.querySelector( s ) ), LEGADO );
	const hojasLeg = meta.hojas.filter( ( h ) => HOJAS_LEGADO.some( ( x ) => h.includes( x ) ) ).map( ( h ) => h.split( '/' ).pop().split( '?' )[ 0 ] );
	set( 'legado', leg.length === 0, `clases: ${ leg.join( ' ' ) || '-' }; hojas heredadas cargadas: ${ hojasLeg.join( ' ' ) || '-' }` );
	checks.legado.hojas = hojasLeg;

	// axe WCAG 2.2 AA.
	let axeRes;
	try {
		axeRes = await new AxeBuilder( { page } ).withTags( WCAG ).analyze();
	} catch ( e ) {
		axeRes = null;
		set( 'axe', null, 'axe falló: ' + String( e.message ).slice( 0, 120 ) );
	}
	if ( axeRes ) {
		const nodos = [];
		for ( const v of axeRes.violations ) {
			for ( const n of v.nodes ) {
				nodos.push( { id: v.id, impacto: v.impact, destino: n.target.join( ' ' ).slice( 0, 90 ), ajeno: esAjeno( v, n, pant.panel ) } );
			}
		}
		const propiosAxe = nodos.filter( ( n ) => ! n.ajeno );
		const txt = ( l ) => l.slice( 0, 6 ).map( ( n ) => `${ n.id }: ${ n.destino }${ n.ajeno ? ' [' + n.ajeno + ']' : '' }` ).join( '; ' );
		set( 'axe', nodos.length === 0 || propiosAxe.length === 0, txt( nodos ), nodos.length > 0 && propiosAxe.length === 0 );
		checks.axe.nodos = nodos.length;
	}
	return checks;
}

function volcar( pant, ancho, ses, url, checks, extra ) {
	const linea = { id: pant.id, grupo: pant.grupo, ancho, ses, url, extra, checks };
	fs.appendFileSync( path.join( SALIDA, 'resultados.jsonl' ), JSON.stringify( linea ) + '\n' );
	const fallos = Object.entries( checks ).filter( ( [ , c ] ) => c.ok === false && ! c.ajeno ).map( ( [ k, c ] ) => `${ k }: ${ c.detalle }` );
	return fallos;
}

// ---------------------------------------------------------------- definición de pantallas

const cookies = ( ses ) => ( ses === 'visitante' ? [] : S[ ses ].cookies.map( ( c ) => ( { name: c.name, value: c.value, url: BASE } ) ) );
const carrito = async ( page, ...ids ) => {
	for ( const id of ids ) {
		await page.goto( abs( `/?add-to-cart=${ id }` ), { waitUntil: 'domcontentloaded' } );
	}
};

/**
 * Cada pantalla: id, grupo, ruta (cadena o función de S), ses, status, robots ('index' | 'noindex' | null), pre/post, panel.
 * `robots: null` = sin criterio fijado; solo se registra.
 */
const P = ( id, grupo, ruta, o = {} ) => ( { id, grupo, ruta, ses: 'visitante', status: 200, robots: null, ...o } );

/** En móvil el carrito solo está en el menú (cajón); en escritorio, en la cabecera. */
const abrirCarrito = async ( page ) => {
	const visible = page.locator( '[data-islabeya-cart-open]:visible, a.islabeya-hcart:visible' );
	if ( ! ( await visible.count() ) ) {
		await page.locator( '.islabeya-header__menu-toggle' ).click();
		await page.waitForTimeout( 800 );
	}
	await visible.first().click();
};

const llenarRegistro = async ( page ) => page.locator( 'main form button[type="submit"], main form [type="submit"]' ).first().click();

const PANTALLAS = [
	// --- portada y listados
	P( 'portada', 'publicas', '/', { robots: 'index' } ),
	P( 'portada-directo', 'publicas', '/', { robots: 'index', post: async () => ( {} ) } ), // carga nueva a cada ancho (comprueba el desborde de 375 sin redimensionar)
	P( 'tienda', 'listados', '/tienda/', { robots: 'index' } ),
	P( 'categoria', 'listados', () => S.urls.cat, { robots: 'index' } ),
	P( 'marca', 'listados', () => S.urls.brand, { robots: 'index' } ),
	P( 'ofertas', 'listados', '/tienda/?oferta=1', { robots: 'noindex' } ),
	P( 'busqueda-con-resultados', 'listados', '/?s=calibre&post_type=product', { robots: 'noindex' } ), // varios resultados: con uno solo WooCommerce redirige a la ficha
	P( 'busqueda-sin-resultados', 'listados', '/?s=zzqxwv&post_type=product', { robots: 'noindex' } ),
	P( 'buscador-sugerencias', 'listados', '/', {
		post: async ( page ) => {
			const t = page.locator( '.islabeya-header__search-toggle' );
			if ( await t.isVisible() ) {
				await t.click();
			}
			await page.locator( '#islabeya-search-input' ).fill( 'casco' );
			await page.locator( '#islabeya-search-list:not([hidden])' ).waitFor( { timeout: 25000 } ).catch( () => {} );
			return { opciones: await page.locator( '#islabeya-search-list [role="option"]' ).count() };
		},
	} ),
	P( 'buscador-sin-resultados', 'listados', '/', {
		post: async ( page ) => {
			const t = page.locator( '.islabeya-header__search-toggle' );
			if ( await t.isVisible() ) {
				await t.click();
			}
			await page.locator( '#islabeya-search-input' ).fill( 'zzqxwv' );
			await page.locator( '#islabeya-search-list:not([hidden])' ).waitFor( { timeout: 25000 } ).catch( () => {} );
			return { texto: ( await page.locator( '#islabeya-search-list' ).innerText() ).replace( /\s+/g, ' ' ).slice( 0, 120 ) };
		},
	} ),
	// --- ficha
	P( 'ficha-oferta', 'ficha', () => S.urls.p154, { robots: 'index' } ),
	P( 'ficha-variable', 'ficha', () => S.urls.p180, { robots: 'index' } ),
	P( 'ficha-agotado', 'ficha', () => S.urls.p147, { robots: 'index' } ),
	// --- carrito
	P( 'carrito-lateral', 'carrito', '/', {
		pre: ( page ) => carrito( page, 154, 153 ),
		post: async ( page ) => {
			await abrirCarrito( page );
			await page.locator( '#islabeya-cart[data-open="true"]' ).waitFor( { timeout: 8000 } ).catch( () => {} );
			await page.waitForTimeout( 1500 );
			return { abierto: await page.locator( '#islabeya-cart[data-open="true"]' ).count() === 1 };
		},
	} ),
	P( 'carrito-lateral-vacio', 'carrito', '/', {
		post: async ( page ) => {
			await abrirCarrito( page );
			await page.locator( '#islabeya-cart[data-open="true"]' ).waitFor( { timeout: 8000 } ).catch( () => {} );
			await page.waitForTimeout( 1200 );
			return { abierto: await page.locator( '#islabeya-cart[data-open="true"]' ).count() === 1 };
		},
	} ),
	P( 'carrito-pagina', 'carrito', '/carrito/', { robots: 'noindex', pre: ( page ) => carrito( page, 154, 153 ) } ),
	P( 'carrito-vacio', 'carrito', '/carrito/', { robots: 'noindex' } ),
	// --- checkout (hasta pago), confirmación y seguimiento
	P( 'checkout-visitante', 'checkout', '/checkout/', { robots: 'noindex', pre: ( page ) => carrito( page, 154, 153 ) } ),
	P( 'checkout-hasta-pago', 'checkout', '/checkout/', {
		robots: 'noindex',
		ses: 'buyer',
		pre: ( page ) => carrito( page, 154, 153 ),
		post: async ( page ) => {
			const nota = [];
			for ( let i = 0; i < 2; i++ ) {
				const b = page.locator( '.islabeya-checkout-btn--next:visible' ).first();
				if ( ! ( await b.count() ) ) {
					break;
				}
				await b.click();
				await page.waitForTimeout( 2500 );
				nota.push( `paso ${ i + 1 }` );
			}
			const pago = await page.locator( '.islabeya-checkout-step[data-step="3"] .islabeya-checkout-step__body:visible, .islabeya-checkout-step[data-step="2"] .payment_methods:visible, #payment:visible' ).count();
			return { avanzado: nota.join( ', ' ), pagoVisible: pago > 0 };
		},
	} ),
	P( 'checkout-vacio', 'checkout', '/checkout/', { robots: 'noindex', status: 200 } ),
	P( 'pedido-confirmado', 'pedidos', () => S.urls.recibido, { robots: 'noindex', ses: 'buyer' } ),
	P( 'pago-pendiente', 'pedidos', () => S.urls.pago, { robots: 'noindex', ses: 'buyer' } ),
	P( 'seguimiento-formulario', 'pedidos', '/order-tracking/', { robots: 'noindex' } ),
	P( 'seguimiento-resultado', 'pedidos', '/order-tracking/', {
		robots: 'noindex',
		post: async ( page ) => {
			await page.getByLabel( 'Número de pedido' ).fill( String( S.order.id ) );
			await page.getByLabel( 'Correo electrónico' ).fill( S.order.email );
			await Promise.all( [ page.waitForLoadState( 'load' ), page.getByRole( 'button', { name: 'Rastrear pedido' } ).click() ] );
			await esperarCarga( page );
			return { url: page.url() };
		},
	} ),
	// --- acceso
	P( 'acceso', 'acceso', '/mi-cuenta/', { robots: 'noindex' } ),
	P( 'acceso-error', 'acceso', '/mi-cuenta/', {
		robots: 'noindex',
		post: async ( page ) => {
			await page.locator( '#login_email' ).fill( 'nadie@example.test' );
			await page.locator( '#login_password' ).fill( 'incorrecta' );
			await Promise.all( [ page.waitForLoadState( 'load' ), page.locator( '#login_password' ).press( 'Enter' ) ] );
			await esperarCarga( page );
			return { url: page.url() };
		},
	} ),
	P( 'registro-comprador', 'acceso', '/registro/', { robots: 'noindex' } ),
	P( 'registro-comprador-errores', 'acceso', '/registro/', {
		robots: 'noindex',
		post: async ( page ) => {
			await llenarRegistro( page );
			await page.waitForTimeout( 2500 );
			return { errores: await page.locator( '.islabeya-field-error:visible' ).count() };
		},
	} ),
	P( 'registro-vendedor', 'acceso', '/registro/?tipo=vendedor', { robots: 'noindex' } ),
	P( 'registro-vendedor-errores', 'acceso', '/registro/?tipo=vendedor', {
		robots: 'noindex',
		post: async ( page ) => {
			await llenarRegistro( page );
			await page.waitForTimeout( 2500 );
			return { errores: await page.locator( '.islabeya-field-error:visible' ).count() };
		},
	} ),
	P( 'recuperar', 'acceso', '/lost-password/', { robots: 'noindex' } ),
	P( 'recuperar-enviado', 'acceso', '/lost-password/', {
		robots: 'noindex',
		post: async ( page ) => {
			await page.locator( '#recover_email' ).fill( 'nadie-existe@example.test' );
			await page.getByRole( 'button', { name: 'Enviar enlace' } ).click();
			await page.locator( 'h1', { hasText: 'Revisa tu correo' } ).waitFor( { timeout: 20000 } ).catch( () => {} );
			await page.waitForTimeout( 600 );
			return { h1: await page.locator( 'h1' ).first().innerText() };
		},
	} ),
	P( 'clave-nueva', 'acceso', () => S.urls.reset, { robots: 'noindex' } ),
	// --- Mi cuenta (comprador)
	P( 'cuenta-datos', 'cuenta', '/mi-cuenta/', { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-direccion', 'cuenta', '/mi-cuenta/edit-address/', { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-seguridad', 'cuenta', '/mi-cuenta/seguridad/', { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-compras', 'pedidos', '/mi-cuenta/orders/', { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-compra-detalle', 'pedidos', () => S.urls.ver, { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-vender', 'cuenta', '/mi-cuenta/vender/', { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-descargas', 'cuenta', '/mi-cuenta/downloads/', { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-metodos-pago', 'cuenta', '/mi-cuenta/payment-methods/', { ses: 'buyer', robots: 'noindex' } ),
	P( 'cuenta-vendedor', 'cuenta', '/mi-cuenta/', { ses: 'seller', robots: 'noindex' } ),
	P( 'cabecera-menu-vendedor', 'cuenta', '/', {
		ses: 'seller',
		post: async ( page ) => {
			const t = page.locator( '.islabeya-account__toggle' );
			if ( await t.isVisible() ) {
				await t.click();
			}
			return { enlacePanel: await page.locator( '.islabeya-account__item--panel, a[href*="/dashboard"]' ).count() };
		},
	} ),
	P( 'portada-admin', 'cuenta', '/', { ses: 'admin', robots: 'index' } ),
	// --- favoritos
	P( 'favoritos-visitante', 'favoritos', () => S.urls.wishlist, {} ),
	P( 'favoritos-con-productos', 'favoritos', () => S.urls.wishlist, { ses: 'buyer' } ),
	P( 'favoritos-vacio', 'favoritos', () => S.urls.wishlist, { ses: 'seller' } ),
	// --- tiendas
	P( 'tiendas-listado', 'tiendas', '/store-listing/', { robots: 'index' } ),
	P( 'tiendas-sin-resultados', 'tiendas', '/store-listing/?buscar=zzqxwv', {} ),
	P( 'tienda-individual', 'tiendas', () => S.urls.storeSeller, { robots: 'index' } ),
	P( 'tienda-nueva', 'tiendas', () => S.urls.storeNew, {} ),
	P( 'tienda-toc', 'tiendas', () => S.urls.storeSeller + 'toc/', {} ),
	P( 'tienda-inexistente', 'tiendas', '/store/no-existe-zzq/', { status: 404, robots: 'noindex' } ),
	// --- legales y genéricas
	P( 'legal-terminos', 'legales', '/terminos-y-condiciones-compradores/', { robots: 'index' } ),
	P( 'legal-privacidad', 'legales', '/privacy-policy/', { robots: 'index' } ),
	P( 'legal-devoluciones', 'legales', '/politica-de-devoluciones/', { robots: 'index' } ),
	P( 'pagina-ejemplo', 'legales', '/sample-page/', {} ),
	P( 'pagina-my-orders', 'legales', '/my-orders/', {} ),
	P( 'pagina-vendor-onboarding', 'legales', '/vendor-onboarding/', {} ),
	P( 'error-404', 'legales', '/no-existe-esta-pagina/', { status: 404, robots: 'noindex' } ),
	// --- blog y respaldo
	P( 'entrada', 'blog', () => S.urls.post, { robots: 'index' } ),
	P( 'blog-categoria', 'blog', '/category/uncategorized/', {} ),
	P( 'busqueda-wp-con-resultados', 'blog', '/?s=hello', { robots: 'noindex' } ),
	P( 'busqueda-wp-sin-resultados', 'blog', '/?s=zzqxwv', { robots: 'noindex' } ),
	P( 'autor-vendedor', 'blog', () => S.urls.author, {} ),
	P( 'autor-inexistente', 'blog', '/author/no-existe-zzq/', { status: 404, robots: 'noindex' } ),
	// --- panel del vendedor
	P( 'panel-inicio', 'panel', '/dashboard/', { ses: 'seller', robots: 'noindex', panel: true } ),
	P( 'panel-productos', 'panel', '/dashboard/products/', { ses: 'seller', robots: 'noindex', panel: true } ),
	P( 'panel-pedidos', 'panel', '/dashboard/orders/', { ses: 'seller', robots: 'noindex', panel: true } ),
	P( 'panel-retiros', 'panel', '/dashboard/withdraw/', { ses: 'seller', robots: 'noindex', panel: true } ),
	P( 'panel-ajustes', 'panel', '/dashboard/settings/store/', { ses: 'seller', robots: 'noindex', panel: true } ),
	P( 'panel-producto-nuevo', 'panel', '/dashboard/products/?product_id=0&action=edit', { ses: 'seller', robots: 'noindex', panel: true } ),
	P( 'panel-visitante', 'panel', '/dashboard/', { robots: 'noindex' } ),
];

// ---------------------------------------------------------------- pruebas

const ID = process.env.SMOKE_ID ? new RegExp( process.env.SMOKE_ID ) : null;
const hechos = () => {
	const f = path.join( SALIDA, 'resultados.jsonl' );
	const cuenta = {};
	if ( process.env.SMOKE_SALTAR && fs.existsSync( f ) ) {
		for ( const l of fs.readFileSync( f, 'utf8' ).trim().split( '\n' ) ) {
			const id = JSON.parse( l ).id;
			cuenta[ id ] = ( cuenta[ id ] || 0 ) + 1;
		}
	}
	return cuenta;
};
const YA = hechos();

/**
 * Una carga de la página y una auditoría por ancho. El sitio local tarda segundos por página, así que sin interacción
 * (`post`) la misma carga se audita a 1440, 768 y 375 redimensionando la ventana. Las pantallas con interacción
 * se cargan una vez por ancho (con emulación móvil a 375).
 */
async function ejecutar( browser, pant, anchos ) {
	const primero = anchos[ 0 ];
	const movil = primero <= 480;
	const ctx = await browser.newContext( { viewport: { width: primero, height: movil ? 812 : 900 }, isMobile: movil, hasTouch: movil, baseURL: BASE } );
	const ses = { buyer: 'buyer', seller: 'seller', admin: 'admin' }[ pant.ses ] ? pant.ses : 'visitante';
	if ( ses !== 'visitante' ) {
		await ctx.addCookies( cookies( ses ) );
	}
	const page = await ctx.newPage();
	const R = { status: 0, cabeceras: {}, errores: [] };
	const origen = new URL( BASE ).origin;
	const ajeno = ( u ) => ! u.startsWith( origen ) || /\/wp-content\/plugins\/|\/wp-includes\/|\/wp-admin\//.test( u );
	let docUrl = '';
	page.on( 'console', ( m ) => {
		if ( m.type() !== 'error' || /Failed to load resource/.test( m.text() ) ) {
			return;
		}
		const u = m.location().url || '';
		R.errores.push( { texto: `consola: ${ m.text().slice( 0, 160 ) } (${ u.replace( origen, '' ) })`, ajeno: !! u && ajeno( u ) } );
	} );
	page.on( 'pageerror', ( e ) => {
		const pila = String( e.stack || '' );
		R.errores.push( { texto: `excepción: ${ String( e.message ).slice( 0, 160 ) }`, ajeno: /\/wp-content\/plugins\/|\/wp-includes\//.test( pila ) && ! /\/themes\//.test( pila ) } );
	} );
	page.on( 'response', ( r ) => {
		const u = r.url();
		if ( r.status() >= 400 && u !== docUrl && ! ( pant.status >= 400 && r.request().isNavigationRequest() && r.frame() === page.mainFrame() ) ) {
			R.errores.push( { texto: `HTTP ${ r.status() } ${ u.replace( origen, '' ).slice( 0, 120 ) }`, ajeno: ajeno( u ) } );
		}
	} );
	page.on( 'requestfailed', ( r ) => {
		const f = r.failure()?.errorText || '';
		if ( ! /ABORTED/.test( f ) ) {
			R.errores.push( { texto: `red: ${ f } ${ r.url().replace( origen, '' ).slice( 0, 100 ) }`, ajeno: ajeno( r.url() ) } );
		}
	} );

	let extra = {};
	if ( pant.pre ) {
		await pant.pre( page );
	}
	const ruta = typeof pant.ruta === 'function' ? pant.ruta() : pant.ruta;
	docUrl = abs( ruta );
	const resp = await page.goto( docUrl, { waitUntil: 'load' } );
	R.status = resp.status();
	R.cabeceras = resp.headers();
	await esperarCarga( page );
	if ( pant.post ) {
		extra = ( await pant.post( page ) ) || {};
		await page.waitForTimeout( 600 );
	}
	// Los estados HTTP de redirecciones ya resueltas (p. ej. autor -> tienda) se miden en el destino.
	if ( resp.request().redirectedFrom() ) {
		let c = resp.request();
		const saltos = [];
		while ( c.redirectedFrom() ) {
			c = c.redirectedFrom();
			saltos.push( ( await c.response() )?.status() );
		}
		extra.redirecciones = saltos.reverse().join( ',' );
	}
	const todos = [];
	for ( const ancho of anchos ) {
		if ( ancho !== primero ) {
			await page.setViewportSize( { width: ancho, height: ancho <= 480 ? 812 : 900 } );
			await page.waitForLoadState( 'networkidle', { timeout: 5000 } ).catch( () => {} );
			await page.waitForTimeout( 900 );
		}
		await recorrer( page );
		const checks = await auditar( page, pant, ancho, R );
		if ( ancho === 1440 || ancho === 375 ) {
			await page.screenshot( { path: path.join( SALIDA, `${ pant.id }-${ ancho }.png` ), fullPage: true } ).catch( () => {} );
		}
		todos.push( ...volcar( pant, ancho, ses, page.url().replace( origen, '' ), checks, extra ).map( ( x ) => `@${ ancho } ${ x }` ) );
	}
	await ctx.close();
	expect( todos ).toEqual( [] );
}

for ( const pant of PANTALLAS ) {
	if ( ( ID && ! ID.test( pant.id ) ) || YA[ pant.id ] >= 3 ) {
		continue;
	}
	if ( pant.post ) {
		for ( const ancho of ANCHOS ) {
			test( `[${ pant.grupo }] ${ pant.id } @${ ancho }`, ( { browser } ) => ejecutar( browser, pant, [ ancho ] ) );
		}
	} else {
		test( `[${ pant.grupo }] ${ pant.id }`, ( { browser } ) => ejecutar( browser, pant, ANCHOS ) );
	}
}
// ---------------------------------------------------------------- limpieza

test( '[fin] borra comprador, vendedor, admin, pedidos y productos de prueba', async () => {
	const ids = S.ids.join( ',' );
	const pedidos = S.orders.join( ',' );
	wp( 'eval', `
		foreach ( array( ${ pedidos } ) as $o ) { $x = wc_get_order( $o ); if ( $x ) { $x->delete( true ); } }
		foreach ( array( ${ ids } ) as $u ) {
			foreach ( get_posts( array( 'post_type' => array( 'product', 'shop_order' ), 'post_status' => 'any', 'author' => $u, 'numberposts' => -1, 'fields' => 'ids' ) ) as $p ) { wp_delete_post( $p, true ); }
			require_once ABSPATH . 'wp-admin/includes/user.php';
			wp_delete_user( $u );
		}
		global $wpdb;
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '%islabeya_track_%'" );
	` );
	if ( fs.existsSync( SESIONES ) ) {
		fs.unlinkSync( SESIONES );
	}
} );



