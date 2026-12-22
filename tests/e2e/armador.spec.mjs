/**
 * Armador de kits solares (T3): contenido indexable sin JS, kit recomendado con JS, resumen fijo y hoja móvil, copiar con aviso, avisos, enlace compartible (y un hash
 * manipulado), WhatsApp con y sin número, 375, 768 y 1280 px sin desborde y axe. Requiere las piezas Sako importadas y la
 * página creada (islabeya_armador_ensure_page).
 *
 *   npx playwright test tests/e2e/armador.spec.mjs --workers=1 --project=escritorio
 * (el ancho lo fija el spec; el proyecto solo aporta el navegador).
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI = process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const SITIO = process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref';
const wp = ( ...args ) => execFileSync( PHP, [ WPCLI, `--path=${ SITIO }`, ...args ], { encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'ignore' ] } ).trim();
const WCAG = [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ];
test.setTimeout( 240000 );

// ISLABEYA_ARMADOR_URL: ruta de una copia estática del HTML (el sitio local tarda ~90 s por página); omite las pruebas que usan WP-CLI.
const ESTATICO = !! process.env.ISLABEYA_ARMADOR_URL;
let url = process.env.ISLABEYA_ARMADOR_URL;
test.beforeAll( () => {
	if ( ESTATICO ) {
		return;
	}
	const r = wp( 'eval', 'islabeya_armador_ensure_page(); echo json_encode(islabeya_armador_url());' );
	url = new URL( JSON.parse( r.slice( r.indexOf( '"' ) ) ) ).pathname;
} );

const sinDesborde = ( page ) => page.evaluate( () => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1 );
const axe = async ( page ) => {
	const r = await new AxeBuilder( { page } ).exclude( '.islabeya-tip' ).exclude( '#cookie-notice' ).withTags( WCAG ).analyze();
	return r.violations.map( ( v ) => v.id + ' ' + v.nodes.map( ( n ) => n.target ).join( ';' ) );
};

// Resumen visible: columna lateral (≥1024) u hoja inferior abierta desde la barra (móvil).
const resumen = async ( page, ancho ) => {
	if ( ancho < 1024 ) {
		await page.locator( '[data-armador-abrir]' ).click();
		return page.locator( '[data-armador-sheet]' );
	}
	return page.locator( '.islabeya-armador__side' );
};

for ( const ancho of [ 375, 768, 1280 ] ) {
	test.describe( `${ ancho } px con JS`, () => {
		test.use( { viewport: { width: ancho, height: 900 } } );

		test( 'flujo: equipos, kit recomendado con fotos y sin tablas, WhatsApp y axe', async ( { page } ) => {
			await page.goto( url );
			await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
			await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
			await expect( page.locator( '.islabeya-armador__eq li' ) ).toHaveCount( 15 );
			const kit = page.locator( '[data-armador-kit]' );
			await expect( kit.locator( '.islabeya-armador__pieza' ).first() ).toBeVisible();
			await expect( kit.locator( '.islabeya-armador__why' ).first() ).toContainText( /Aguanta|Guarda/ );
			expect( await page.locator( 'main table' ).count() ).toBe( 0 );
			await expect( page.locator( 'main' ) ).not.toContainText( /kit completo/i );
			await expect( page.locator( 'main' ) ).toContainText( 'Falta: Paneles: no los vendemos' );
			await expect( page.locator( 'main' ) ).toContainText( 'Por confirmar' );
			// Fotos: dimensiones, lazy, contain y alt propio.
			const imgs = await page.locator( '.islabeya-armador img' ).evaluateAll( ( l ) => l.map( ( i ) => ( { w: i.getAttribute( 'width' ), h: i.getAttribute( 'height' ), lazy: i.loading, fit: getComputedStyle( i ).objectFit, alt: i.alt } ) ) );
			expect( imgs.length ).toBeGreaterThan( 20 );
			expect( imgs.every( ( i ) => +i.w > 0 && +i.h > 0 && 'lazy' === i.lazy && 'contain' === i.fit && i.alt.length > 10 ) ).toBe( true );
			// Cantidad con −/+ grandes (≥ 44 px) y número visible.
			const mas = page.getByRole( 'button', { name: 'Añadir uno: Hornilla eléctrica' } );
			const caja = await mas.boundingBox();
			expect( caja.width >= 44 && caja.height >= 44 ).toBe( true );
			await mas.click();
			await mas.click();
			await expect( page.locator( '[data-id="hornilla"] output' ) ).toHaveText( '2' );
			await page.getByRole( 'button', { name: 'Añadir uno: Aire acondicionado (split de 1 tonelada)' } ).click();
			await expect( page ).toHaveURL( /#e=/ );
			const res = await resumen( page, ancho );
			await expect( res ).toContainText( 'Envío aparte' );
			await expect( res ).toContainText( 'Potencia a la vez' );
			const wa = res.locator( '[data-armador-wa]' );
			await expect( wa ).toBeVisible();
			const href = await wa.getAttribute( 'href' );
			expect( href ).toMatch( /^https:\/\/wa\.me\/\d+\?text=/ );
			const texto = decodeURIComponent( href.split( 'text=' )[ 1 ] );
			expect( texto ).toContain( 'orientativo' );
			expect( texto ).toMatch( /\d+ × .*Sako/ );
			expect( texto.length ).toBeLessThanOrEqual( 1000 );
			expect( await sinDesborde( page ) ).toBe( true );
			expect( await axe( page ) ).toEqual( [] );
		} );

		test( 'resumen siempre a la vista (lateral fijo en escritorio, barra y hoja en móvil)', async ( { page } ) => {
			await page.goto( url );
			await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
			await page.evaluate( () => window.scrollTo( 0, 1600 ) );
			if ( ancho >= 1024 ) {
				const side = page.locator( '.islabeya-armador__side' );
				const top = ( await side.boundingBox() ).y;
				const cab = ( await page.locator( '.islabeya-header' ).boundingBox() ).height;
				expect( top ).toBeGreaterThanOrEqual( cab - 1 );
				expect( top ).toBeLessThan( cab + 40 );
				await expect( side ).toContainText( /Total ≈/ );
				await expect( side.locator( '.islabeya-armador__envio' ) ).toBeInViewport();
				await expect( page.locator( '[data-armador-bar]' ) ).toBeHidden();
				return;
			}
			const barra = page.locator( '[data-armador-bar]' );
			await expect( barra ).toBeVisible();
			await expect( barra ).toContainText( /Total ≈/ );
			expect( await barra.evaluate( ( el ) => getComputedStyle( el ).position ) ).toBe( 'fixed' );
			// En el armador no hay botón flotante de WhatsApp (decisión del dueño): «Consultar» de la barra queda libre.
			await expect( page.locator( '.islabeya-whatsapp' ) ).toHaveCount( 0 );
			const consultar = await barra.locator( '.islabeya-btn' ).boundingBox();
			expect( consultar.x + consultar.width ).toBeGreaterThan( ancho - 24 - 1 );
			const abrir = page.locator( '[data-armador-abrir]' );
			// Con el aviso de cookies real (solo en la copia de producción) la barra queda por encima y nada la tapa.
			const aviso = page.locator( '#cookie-notice:visible' );
			if ( await aviso.count() ) {
				const [ b, a ] = [ await barra.boundingBox(), await aviso.boundingBox() ];
				expect( b.y + b.height ).toBeLessThanOrEqual( a.y + 1 );
				expect( await abrir.evaluate( ( el ) => { const r = el.getBoundingClientRect(); return el.contains( document.elementFromPoint( r.x + r.width / 2, r.y + r.height / 2 ) ); } ) ).toBe( true );
			}
			await abrir.click();
			const hoja = page.locator( '[data-armador-sheet]' );
			await expect( hoja ).toBeVisible();
			await expect( hoja ).toContainText( 'Envío aparte' );
			await page.keyboard.press( 'Escape' );
			await expect( hoja ).toBeHidden();
			await expect( abrir ).toBeFocused();
		} );

		test( 'copiar enlace avisa con un toast de una línea; el botón no cambia de texto', async ( { page } ) => {
			await page.goto( `${ url }#e=refri.1.24.150&h=6&p=no` );
			await page.context().grantPermissions( [ 'clipboard-read', 'clipboard-write' ] ).catch( () => {} );
			const res = await resumen( page, ancho );
			const boton = res.getByRole( 'button', { name: 'Copiar enlace', exact: true } );
			await boton.click();
			await expect( res.locator( '[data-armador-copied]' ) ).toHaveAttribute( 'aria-live', 'polite' );
			const toast = page.locator( '#islabeya-toast-region[role="status"] .islabeya-toast' );
			await expect( toast ).toHaveText( '¡Enlace copiado!' );
			expect( await toast.evaluate( ( el ) => el.getBoundingClientRect().height < 56 ) ).toBe( true );
			await expect( boton ).toHaveText( 'Copiar enlace' );
			await res.getByRole( 'button', { name: 'Copiar resumen' } ).click();
			await expect( toast ).toHaveText( '¡Resumen copiado!' );
		} );

		test( 'sin inversor que cubra: avisa, da la opción más cercana y propone una acción', async ( { page } ) => {
			await page.goto( `${ url }#e=hornilla.5.1.1200,split.4.8.1100&h=6&p=no` );
			await expect( page.locator( '[data-armador-kit] .islabeya-armador__pieza' ).first() ).toBeVisible();
			const accion = page.getByRole( 'button', { name: /para cuando haya corriente/ } ).first();
			await expect( page.locator( 'main' ) ).toContainText( 'Falta: Tu consumo a la vez necesita' );
			await accion.click();
			await expect( page.locator( 'main' ) ).not.toContainText( 'Tu consumo a la vez necesita' );
		} );

		test( 'enlace compartible: se conserva al recargar y un hash manipulado no rompe', async ( { page } ) => {
			await page.goto( url );
			await page.getByRole( 'spinbutton', { name: 'Otro número de horas' } ).fill( '10' );
			await expect( page ).toHaveURL( /#.*h=10/ );
			const hash = new URL( page.url() ).hash;
			await page.goto( url + hash );
			await page.reload();
			await expect( page.getByRole( 'spinbutton', { name: 'Otro número de horas' } ) ).toHaveValue( '10' );
			await page.goto( `${ url }#e=__proto__.9.9.9,refri.99.-1.0,x&h=zzz&p=<script>&o=\"&a=mc4.9999` );
			await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
			await expect( page.getByRole( 'spinbutton', { name: 'Otro número de horas' } ) ).toHaveValue( '6' );
			await page.goto( `${ url }#%E0%A4%A` );
			await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
		} );

		test( 'horas con valores típicos y paneles como opciones; sin desborde', async ( { page } ) => {
			await page.goto( url );
			await page.getByRole( 'radio', { name: '12 h' } ).check( { force: true } );
			await expect( page ).toHaveURL( /h=12/ );
			await expect( page.getByRole( 'spinbutton', { name: 'Otro número de horas' } ) ).toHaveValue( '12' );
			await page.getByRole( 'radio', { name: 'Ya los tengo o los consigo aparte' } ).check( { force: true } );
			await expect( page ).toHaveURL( /p=ya/ );
			expect( await sinDesborde( page ) ).toBe( true );
		} );

		test( 'lista de piezas con fotos y enlaces a las fichas, sin tablas', async ( { page } ) => {
			await page.goto( url );
			const filas = page.locator( 'section[aria-labelledby="ab-h-piezas"] li.islabeya-armador__pieza' );
			expect( await filas.count() ).toBeGreaterThanOrEqual( 20 );
			expect( await page.locator( 'section[aria-labelledby="ab-h-piezas"] li a[href]' ).count() ).toBeGreaterThanOrEqual( 20 );
			expect( await page.locator( 'table' ).count() ).toBe( 0 );
			expect( await sinDesborde( page ) ).toBe( true );
		} );
	} );
}

test.describe( 'copiar sin portapapeles', () => {
	test.use( { viewport: { width: 1280, height: 900 } } );

	test( 'si todo falla, deja el texto seleccionado y lo dice', async ( { page } ) => {
		await page.addInitScript( () => {
			Object.defineProperty( navigator, 'clipboard', { value: undefined, configurable: true } );
			document.execCommand = () => false;
		} );
		await page.goto( `${ url }#e=refri.1.24.150&h=6&p=no` );
		const side = page.locator( '.islabeya-armador__side' );
		await side.getByRole( 'button', { name: 'Copiar enlace', exact: true } ).click();
		await expect( side.locator( '[data-armador-copied]' ) ).toContainText( 'No se pudo copiar solo' );
		await expect( side.locator( 'textarea.islabeya-armador__manual' ) ).toHaveValue( /#e=refri/ );
	} );
} );

test.describe( 'sin JavaScript', () => {
	test.use( { javaScriptEnabled: false, viewport: { width: 375, height: 900 } } );

	test( 'contenido indexable: h1, lista de piezas con fotos, FAQ, JSON-LD sin Offer, canonical limpio', async ( { page } ) => {
		await page.goto( url );
		await expect( page.locator( 'h1' ) ).toHaveCount( 1 );
		await expect( page.locator( '.islabeya-armador__app' ) ).toBeHidden();
		await expect( page.locator( '.islabeya-armador__nojs' ) ).toBeVisible();
		await expect( page.locator( '.islabeya-armador__faq' ) ).toHaveCount( 8 );
		expect( await page.locator( 'table' ).count() ).toBe( 0 );
		await expect( page.locator( 'li.islabeya-armador__pieza' ).first() ).toBeVisible();
		expect( await page.locator( 'li.islabeya-armador__pieza' ).count() ).toBeGreaterThanOrEqual( 20 );
		expect( await page.locator( '.islabeya-armador__section img[width][height][loading="lazy"]' ).count() ).toBeGreaterThanOrEqual( 20 );
		const ld = await page.locator( 'script[type="application/ld+json"]' ).allTextContents();
		const todo = ld.join( '\n' );
		expect( todo ).toContain( '"ItemList"' );
		expect( todo ).toContain( '"FAQPage"' );
		expect( todo ).not.toContain( '"Offer"' );
		expect( todo.match( /"BreadcrumbList"/g ) || [] ).toHaveLength( 1 );
		// El sitio local puede llevar «noindex, nofollow» global (Ajustes > Lectura); el tema no debe añadir su «noindex, follow» de parámetros.
		const robots = await page.locator( 'meta[name="robots"]' ).first().getAttribute( 'content' ).catch( () => '' );
		expect( robots || '' ).not.toMatch( /noindex,\s*follow/ );
		expect( await page.locator( 'link[rel="canonical"]' ).getAttribute( 'href' ) ).not.toMatch( /[?#]/ );
		expect( await page.title() ).toMatch( /Armador de kits solares/ );
		expect( await sinDesborde( page ) ).toBe( true );
	} );
} );

test( 'sin número de WhatsApp no hay botón y queda el resumen copiable', async ( { page } ) => {
	test.skip( ESTATICO );
	const antes = JSON.parse( wp( 'eval', 'echo json_encode([get_option("islabeya_kits_wa", null), get_theme_mod("islabeya_footer_whatsapp", null)]);' ).replace( /^[^[]*/, '' ) );
	try {
		wp( 'eval', 'update_option("islabeya_kits_wa", ""); set_theme_mod("islabeya_footer_whatsapp", "sin numero"); delete_transient("x");' );
		await page.goto( url );
		await expect( page.locator( '.islabeya-armador__app' ) ).toBeVisible();
		await expect( page.locator( '[data-armador-wa]' ) ).toHaveCount( 0 );
		await expect( page.getByRole( 'button', { name: 'Copiar resumen' } ) ).toBeEnabled();
	} finally {
		wp( 'eval', `$a = json_decode('${ JSON.stringify( antes ) }'); null === $a[0] ? delete_option("islabeya_kits_wa") : update_option("islabeya_kits_wa", $a[0]); null === $a[1] ? remove_theme_mod("islabeya_footer_whatsapp") : set_theme_mod("islabeya_footer_whatsapp", $a[1]);` );
	}
} );

// Resumen completo, sin scroll (ni de la columna ni interno), con la casa típica a 1280×720, 1366×768 y 375×667.
for ( const [ w, h ] of [ [ 1280, 720 ], [ 1366, 768 ], [ 375, 667 ] ] ) {
	test( `resumen sin scroll a ${ w }×${ h }`, async ( { page } ) => {
		await page.setViewportSize( { width: w, height: h } );
		await page.goto( url );
		await page.getByRole( 'button', { name: 'Usar una casa típica' } ).click();
		if ( w >= 1024 ) {
			await page.evaluate( () => window.scrollTo( 0, 900 ) ); // con la columna ya fija bajo la cabecera
		}
		const res = await resumen( page, w );
		await expect( res ).toContainText( /Total ≈/ );
		const m = await res.evaluate( ( el ) => {
			const r = el.getBoundingClientRect();
			return { oy: getComputedStyle( el ).overflowY, sh: el.scrollHeight, ch: el.clientHeight, top: r.top, bottom: r.bottom, vh: innerHeight };
		} );
		expect( m.sh ).toBeLessThanOrEqual( m.ch + 1 );
		if ( w >= 1024 ) {
			expect( m.oy ).toBe( 'visible' );
			expect( m.bottom ).toBeLessThanOrEqual( m.vh + 1 );
		} else {
			expect( m.top ).toBeGreaterThanOrEqual( 0 );
		}
		await page.screenshot( { path: `tests/tmp-ui/armador-resumen-${ w }x${ h }.png` } );
	} );
}

test( 'enlaces al armador en la categoría Energía solar y en una ficha Sako', async ( { page } ) => {
	test.skip( ESTATICO );
	const r = wp( 'eval', 'echo json_encode([get_term_link(islabeya_energia_term()), get_permalink(wc_get_product_id_by_sku("SAKO-bat5"))]);' );
	const [ cat, ficha ] = JSON.parse( r.slice( r.indexOf( '[' ) ) );
	await page.goto( cat );
	await expect( page.locator( '.islabeya-armador-nudge a' ).first() ).toHaveAttribute( 'href', new RegExp( url ) );
	await page.goto( ficha );
	await expect( page.locator( '.islabeya-armador-nudge' ) ).toContainText( '¿No sabes qué elegir? Arma tu kit' );
} );
