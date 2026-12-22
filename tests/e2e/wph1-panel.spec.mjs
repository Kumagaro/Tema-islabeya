/**
 * WP-H1: panel del vendedor de Dokan con la estructura del tema (docs/pasos-wph1-panel.md).
 * - Sin cabecera ni pie del sitio; barra superior propia, menú lateral con los ítems reales de Dokan (activo con
 *   aria-current), cajón móvil con teclado, un solo h1, migas y saltar al contenido.
 * - Inicio con datos reales (vendedor con productos y pedidos), estado vacío (tienda nueva) y tienda sin aprobar.
 * - Una pantalla interna de Dokan (Productos) dentro de la estructura, sin desbordes a 1440/1024/768/375, axe y capturas.
 *
 * Crea 3 vendedores de prueba con WP-CLI (vacío, con datos y sin aprobar) y los borra al acabar. Como WP-CLI tarda
 * en este equipo, ISLABEYA_WPH1_SESIONES=<json> reutiliza vendedores ya creados ({vacio,datos,sin: {id, cookies}}) y
 * no borra nada. Si ISLABEYA_CAPTURAS apunta a una carpeta, guarda capturas.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = (...args) =>
	execFileSync(
		PHP,
		[
			process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar',
			`--path=${process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref'}`,
			...args,
		],
		{ encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], maxBuffer: 1 << 24 }
	).trim();

test.describe.configure({ timeout: 360000, mode: 'serial' });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CAPTURAS = process.env.ISLABEYA_CAPTURAS;
let sesiones = {};
let creadas = false;

const CREAR = `
$sal = array();
foreach ( array( 'vacio', 'datos', 'sin' ) as $modo ) {
	$tag  = 'wph1' . $modo . wp_rand( 1000, 9999 );
	$user = wp_insert_user( array( 'user_login' => $tag, 'user_pass' => wp_generate_password( 20 ), 'user_email' => $tag . '@example.test', 'role' => 'seller', 'first_name' => 'Vera', 'last_name' => 'Prueba' ) );
	update_user_meta( $user, 'dokan_enable_selling', 'sin' === $modo ? 'no' : 'yes' );
	update_user_meta( $user, 'dokan_profile_settings', array( 'store_name' => 'Tienda Prueba H1', 'address' => array( 'city' => 'Sagua' ) ) );
	if ( 'datos' === $modo ) {
		$productos = array();
		foreach ( array( 'Aceite de cocina', 'Arroz 5 lb', 'Panel solar 100 W' ) as $i => $nombre ) {
			$p = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 0 === $i ? 'draft' : 'publish', 'post_title' => $nombre . ' ' . $tag, 'post_author' => $user ) );
			update_post_meta( $p, '_regular_price', 12 + $i );
			update_post_meta( $p, '_price', 12 + $i );
			update_post_meta( $p, '_stock_status', 'instock' );
			update_post_meta( $p, 'pageview', 20 + $i );
			wp_set_object_terms( $p, 'simple', 'product_type' );
			$productos[] = $p;
		}
		foreach ( array( 'completed', 'processing', 'processing', 'on-hold', 'completed', 'cancelled' ) as $n => $estado ) {
			$order = wc_create_order( array( 'status' => 'pending' ) );
			$order->add_product( wc_get_product( $productos[ 1 + ( $n % 2 ) ] ), 1 + $n );
			$order->set_address( array( 'first_name' => 'Cliente', 'last_name' => 'Número ' . ( $n + 1 ), 'email' => 'cliente' . $n . '@example.test' ), 'billing' );
			$order->calculate_totals();
			$order->update_meta_data( '_dokan_vendor_id', $user );
			$order->save();
			wp_update_post( array( 'ID' => $order->get_id(), 'post_author' => $user ) );
			if ( function_exists( 'dokan_sync_insert_order' ) ) {
				dokan_sync_insert_order( $order->get_id() );
			}
			$order->update_status( $estado );
			$order->set_date_created( time() - ( $n * 3 * DAY_IN_SECONDS ) );
			$order->save();
		}
	}
	$ck = array();
	foreach ( array( array( LOGGED_IN_COOKIE, 'logged_in' ), array( AUTH_COOKIE, 'auth' ) ) as $c ) {
		$ck[] = array( 'name' => $c[0], 'value' => wp_generate_auth_cookie( $user, time() + 6 * HOUR_IN_SECONDS, $c[1] ) );
	}
	$sal[ $modo ] = array( 'id' => $user, 'cookies' => $ck );
}
echo 'WPH1JSON' . wp_json_encode( $sal );`;

const BORRAR = (ids) => `
foreach ( array( ${ids.join(',')} ) as $id ) {
	foreach ( get_posts( array( 'post_type' => array( 'product', 'shop_order' ), 'post_status' => 'any', 'author' => $id, 'numberposts' => -1, 'fields' => 'ids' ) ) as $post_id ) {
		wp_delete_post( $post_id, true );
	}
	wp_delete_user( $id );
}`;

test.beforeAll(() => {
	if (process.env.ISLABEYA_WPH1_SESIONES) {
		sesiones = JSON.parse(fs.readFileSync(process.env.ISLABEYA_WPH1_SESIONES, 'utf8'));
		return;
	}
	sesiones = JSON.parse(wp('eval', CREAR).split('WPH1JSON').pop());
	creadas = true;
});

test.afterAll(() => {
	if (!creadas) {
		return;
	}
	try {
		wp('eval', BORRAR(Object.values(sesiones).map((s) => s.id)));
	} catch {
		/* ya no existían */
	}
});

/** Abre una página del panel con la sesión de un vendedor de prueba. */
async function abrir(browser, info, modo, ruta) {
	const { viewport, isMobile, hasTouch, baseURL } = info.project.use;
	const contexto = await browser.newContext({ viewport, isMobile, hasTouch, baseURL });
	await contexto.addCookies(
		sesiones[modo].cookies
			.filter((c) => c.name.startsWith('wordpress_logged_in'))
			.map((c) => ({ name: c.name, value: c.value, url: baseURL }))
	);
	const page = await contexto.newPage();
	await page.goto(ruta, { waitUntil: 'load' });
	return { page, contexto };
}

async function capturar(page, nombre) {
	if (CAPTURAS) {
		await page.screenshot({ path: `${CAPTURAS}/${nombre}.png`, fullPage: true, animations: 'disabled', timeout: 120000 });
	}
}

async function sinIncumplimientos(page, excluir) {
	let axe = new AxeBuilder({ page }).withTags(WCAG);
	if (excluir) {
		axe = axe.exclude(excluir);
	}
	const { violations } = await axe.analyze();
	expect(violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`)).toEqual([]);
}

/** Tarjeta de métrica por su etiqueta exacta (`Productos` no es `Visitas a tus productos`). */
const metrica = (page, nombre) => page.locator('.islabeya-dsh-metric').filter({ has: page.locator('.islabeya-dsh-metric__label', { hasText: new RegExp(`^${nombre}$`) }) });

/** El menú del panel que está a la vista: la barra lateral en escritorio, el cajón (abierto) en móvil. */
async function menuVisible(page, isMobile) {
	if (isMobile) {
		await page.locator('.islabeya-dsh-top__menu').click();
		await expect(page.locator('#islabeya-dsh-drawer')).toHaveAttribute('data-open', 'true');
		return page.locator('#islabeya-dsh-drawer nav.islabeya-dsh-nav');
	}
	return page.locator('.islabeya-dsh-side nav.islabeya-dsh-nav');
}

test('sin cabecera ni pie del sitio; un solo h1, landmarks y saltar al contenido', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	await expect(page.locator('body.dokan-dashboard')).toHaveCount(1);
	for (const selector of ['#islabeya-header', 'footer.islabeya-footer', '.islabeya-whatsapp', '.islabeya-loader', '#islabeya-cart-drawer', '.islabeya-search']) {
		await expect(page.locator(selector), selector).toHaveCount(0);
	}
	await expect(page.locator('header')).toHaveCount(1);
	await expect(page.locator('main')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText(/Hola, Vera/);
	await expect(page.locator('nav[aria-label="Ruta"]')).toBeVisible();
	await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', /noindex/);

	// Saltar al contenido: primer Tab, Intro y el foco queda en <main>.
	await page.keyboard.press('Tab');
	await expect(page.locator('.islabeya-dsh-skip')).toBeFocused();
	await page.keyboard.press('Enter');
	await expect(page.locator('#islabeya-dsh-main')).toBeFocused();

	// El logo vuelve al sitio.
	const logo = page.locator('.islabeya-dsh-top__logo');
	await expect(logo).toHaveAttribute('href', /\/$/);
	await contexto.close();
});

test('barra superior: Ver mi tienda, Volver al sitio y menú de usuario con Mi cuenta y Cerrar sesión', async ({ browser }, info) => {
	const { isMobile } = info.project.use;
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	await expect(page.locator('.islabeya-dsh-top__name')).toHaveText('Tienda Prueba H1');
	if (isMobile) {
		await expect(page.locator('.islabeya-dsh-top__view')).toBeHidden();
		const cajon = await menuVisible(page, true);
		const enlaces = page.locator('#islabeya-dsh-drawer .islabeya-dsh-drawer__links');
		await expect(enlaces.getByRole('link', { name: /Ver mi tienda/ })).toHaveAttribute('href', /\/(store|tienda)\//);
		await expect(enlaces.getByRole('link', { name: 'Volver al sitio' })).toHaveAttribute('href', /\/$/);
		await expect(enlaces.getByRole('link', { name: 'Mi cuenta' })).toHaveAttribute('href', /mi-cuenta/);
		await expect(enlaces.getByRole('link', { name: 'Cerrar sesión' })).toBeVisible();
		await expect(cajon).toBeVisible();
	} else {
		const ver = page.locator('.islabeya-dsh-top__view');
		await expect(ver).toBeVisible();
		await expect(ver).toHaveAttribute('href', /\/(store|tienda)\//);
		await expect(ver).toHaveAttribute('target', '_blank');
		await expect(ver).toHaveAttribute('rel', /noopener/);
		await expect(page.locator('.islabeya-dsh-top__back')).toHaveAttribute('href', /\/$/);

		const boton = page.locator('.islabeya-dsh-user__toggle');
		await expect(boton).toHaveAttribute('aria-expanded', 'false');
		await boton.click();
		await expect(boton).toHaveAttribute('aria-expanded', 'true');
		const menu = page.locator('#islabeya-dsh-usermenu');
		await expect(menu.getByRole('link', { name: 'Mi cuenta' })).toHaveAttribute('href', /mi-cuenta/);
		await expect(menu.getByRole('link', { name: 'Cerrar sesión' })).toBeVisible();
		await page.keyboard.press('Escape');
		await expect(menu).toBeHidden();
		await expect(boton).toBeFocused();
	}
	await contexto.close();
});

test('menú del panel con los ítems reales de Dokan, activo con aria-current y enlaces que responden', async ({ browser }, info) => {
	const { isMobile } = info.project.use;
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	const menu = await menuVisible(page, isMobile);
	const esperados = [
		['Inicio', /\/dashboard\/$/],
		['Productos', /\/dashboard\/products\/$/],
		['Pedidos', /\/dashboard\/orders\/$/],
		['Retiros', /\/dashboard\/withdraw\/$/],
		['Ajustes', /\/dashboard\/settings\/store\/$/],
	];
	for (const [nombre, href] of esperados) {
		await expect(menu.locator('.islabeya-dsh-nav__link', { hasText: nombre }).first()).toHaveAttribute('href', href);
	}
	await expect(menu.locator('[aria-current]')).toHaveCount(1);
	await expect(menu.locator('.islabeya-dsh-nav__link[aria-current="page"]')).toContainText('Inicio');
	// Contador de Dokan (pedidos pendientes de gestionar) como insignia con texto accesible.
	await expect(menu.locator('.islabeya-dsh-nav__link', { hasText: 'Pedidos' }).locator('.islabeya-dsh-nav__count')).toContainText(/\d/);

	for (const [, href] of esperados) {
		const enlace = (await menu.locator('.islabeya-dsh-nav__link').evaluateAll((els) => els.map((e) => e.href))).find((h) => href.test(h));
		const respuesta = await contexto.request.get(enlace, { maxRedirects: 0 });
		expect(respuesta.status(), enlace).toBe(200);
	}

	// Pedidos: activo, un solo h1 y migas con la ruta.
	await page.goto('/dashboard/orders/');
	const menu2 = await menuVisible(page, isMobile);
	await expect(menu2.locator('.islabeya-dsh-nav__link[aria-current="page"]')).toContainText('Pedidos');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('nav[aria-label="Ruta"] [aria-current="page"]')).toHaveText(/\S/);

	// Ajustes > Tienda: el padre solo contiene al hijo activo.
	await page.goto('/dashboard/settings/store/');
	const menu3 = await menuVisible(page, isMobile);
	await expect(menu3.locator('.islabeya-dsh-nav__link', { hasText: 'Ajustes' })).toHaveAttribute('aria-current', 'true');
	await expect(menu3.locator('.islabeya-dsh-nav__sublink[aria-current="page"]')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveCount(1);
	await contexto.close();
});

test('cajón móvil: foco atrapado, resto inactivo, Escape, retorno del foco y aria-expanded', async ({ browser }, info) => {
	const { isMobile } = info.project.use;
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	if (!isMobile) {
		await expect(page.locator('.islabeya-dsh-top__menu')).toBeHidden();
		await expect(page.locator('#islabeya-dsh-drawer')).toBeHidden();
		await expect(page.locator('.islabeya-dsh-side')).toBeVisible();
		await contexto.close();
		return;
	}
	const boton = page.locator('.islabeya-dsh-top__menu');
	await expect(page.locator('.islabeya-dsh-side')).toBeHidden();
	await expect(boton).toHaveAttribute('aria-expanded', 'false');
	await boton.click();
	const cajon = page.locator('#islabeya-dsh-drawer');
	await expect(cajon).toHaveAttribute('data-open', 'true');
	await expect(boton).toHaveAttribute('aria-expanded', 'true');
	await expect(page.locator('.islabeya-dsh-layout')).toHaveJSProperty('inert', true);
	await expect(page.locator('.islabeya-dsh-top')).toHaveJSProperty('inert', true);
	await expect(page.locator('html')).toHaveClass(/islabeya-scroll-lock/);
	await expect(page.locator('.islabeya-dsh-drawer__close')).toBeFocused();

	// El foco no sale del cajón con Tab ni con Mayús+Tab.
	for (let i = 0; i < 14; i++) {
		await page.keyboard.press('Tab');
		expect(await page.evaluate(() => !!document.activeElement.closest('#islabeya-dsh-drawer'))).toBe(true);
	}
	await page.keyboard.press('Shift+Tab');
	expect(await page.evaluate(() => !!document.activeElement.closest('#islabeya-dsh-drawer'))).toBe(true);

	await page.keyboard.press('Escape');
	await expect(cajon).toHaveAttribute('data-open', 'false');
	await expect(boton).toHaveAttribute('aria-expanded', 'false');
	await expect(boton).toBeFocused();
	await expect(page.locator('.islabeya-dsh-layout')).toHaveJSProperty('inert', false);

	// Se cierra también con la X y con el fondo, y al elegir una opción navega.
	await boton.click();
	await page.locator('.islabeya-dsh-drawer__close').click();
	await expect(cajon).toHaveAttribute('data-open', 'false');
	await boton.click();
	await page.mouse.click(360, 400); // Fuera del panel (86 % del ancho como máximo).
	await expect(cajon).toHaveAttribute('data-open', 'false');
	await boton.click();
	await cajon.getByRole('link', { name: 'Pedidos' }).click();
	await page.waitForURL(/\/dashboard\/orders\//);
	await expect(page.locator('h1')).toHaveCount(1);
	await contexto.close();
});

test('cerrar sesión pide confirmación con el diálogo del tema', async ({ browser }, info) => {
	const { isMobile } = info.project.use;
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	if (isMobile) {
		await menuVisible(page, true);
		await page.locator('#islabeya-dsh-drawer').getByRole('link', { name: 'Cerrar sesión' }).click();
	} else {
		await page.locator('.islabeya-dsh-user__toggle').click();
		await page.locator('#islabeya-dsh-usermenu').getByRole('link', { name: 'Cerrar sesión' }).click();
	}
	const dialogo = page.locator('#islabeya-logout-dialog .islabeya-dialog__box');
	await expect(dialogo).toBeVisible();
	await dialogo.getByRole('button', { name: 'Cancelar' }).click();
	await expect(dialogo).toBeHidden();
	await expect(page).toHaveURL(/\/dashboard\/$/);
	await contexto.close();
});

test('inicio con datos reales: métricas, ventas del mes, pedidos, productos y accesos', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	const main = page.locator('main');
	await expect(main.getByRole('heading', { level: 2, name: 'Estado de la tienda' })).toBeVisible();
	await expect(main.locator('.islabeya-dsh-store')).toContainText('Tienda Prueba H1');
	await expect(main.locator('.islabeya-dsh-store')).toContainText('Activa');
	await expect(main.locator('.islabeya-dsh-pill--ok').first()).toBeVisible();

	// Métricas con las cifras de Dokan Lite (6 tarjetas con permisos completos).
	const metricas = main.locator('.islabeya-dsh-metric');
	await expect(metricas).toHaveCount(6);
	await expect(metrica(page, 'Productos').locator('.islabeya-dsh-metric__value')).toHaveText('3');
	await expect(metrica(page, 'Productos')).toContainText('2 publicados');
	await expect(metrica(page, 'Visitas a tus productos').locator('.islabeya-dsh-metric__value')).toHaveText('63');
	await expect(metrica(page, 'Ventas netas').locator('.islabeya-dsh-metric__value')).toContainText(/\d/);

	// Pedidos por estado (conteos del fixture) y productos por estado.
	const estados = main.locator('section', { has: page.getByRole('heading', { name: 'Pedidos por estado' }) });
	await expect(estados.locator('li', { hasText: 'Procesando' })).toContainText('2');
	await expect(estados.locator('li', { hasText: 'En espera' })).toContainText('1');
	await expect(estados.locator('li', { hasText: 'Completado' })).toContainText('2');
	await expect(estados.locator('li', { hasText: 'Cancelado' })).toContainText('1');
	const productos = main.locator('section', { has: page.getByRole('heading', { name: 'Productos', exact: true }) });
	await expect(productos.locator('li', { hasText: 'Publicados' })).toContainText('2');
	await expect(productos.locator('li', { hasText: 'Sin publicar' })).toContainText('1');

	// Últimos pedidos (cinco), enlazados al detalle de Dokan.
	const pedidos = main.locator('.islabeya-dsh-orders__row');
	await expect(pedidos).toHaveCount(5);
	await expect(pedidos.first()).toContainText(/Pedido n\.º \d+/);
	await expect(pedidos.first().locator('.islabeya-pill')).toHaveText(/Completado|Procesando|En espera|Cancelado/);
	await expect(pedidos.first().locator('a.islabeya-dsh-orders__id')).toHaveAttribute('href', /order_id=\d+/);

	// Gráfico de ventas del mes: barras con texto para lectores de pantalla.
	await expect(main.locator('.islabeya-dsh-bars__day').first()).toBeAttached();
	await expect(main.locator('.islabeya-dsh-bars__day .islabeya-sr-only').first()).toContainText(/Día \d+/);

	// Accesos rápidos.
	const rapidos = main.locator('section', { has: page.getByRole('heading', { name: 'Accesos rápidos' }) });
	await expect(rapidos.getByRole('link', { name: 'Añadir producto' })).toHaveAttribute('href', /product_id=0&action=edit/);
	await expect(rapidos.getByRole('link', { name: 'Ver pedidos' })).toHaveAttribute('href', /\/dashboard\/orders\//);
	await expect(rapidos.getByRole('link', { name: 'Retiros' })).toHaveAttribute('href', /\/dashboard\/withdraw\//);
	// Estado vacío solo para tiendas nuevas.
	await expect(main.getByText('Tu tienda está lista para empezar')).toHaveCount(0);
	await capturar(page, `wph1-inicio-datos-${info.project.name}`);

	// Un pedido abre su detalle dentro del panel.
	await pedidos.first().locator('a.islabeya-dsh-orders__id').click();
	await page.waitForURL(/order_id=/);
	await expect(page.locator('.islabeya-dsh-main')).toBeVisible();
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('#islabeya-header')).toHaveCount(0);
	await contexto.close();
});

test('inicio de una tienda nueva: estado vacío con pasos y botón para el primer producto', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'vacio', '/dashboard/');
	const main = page.locator('main');
	await expect(main.getByRole('heading', { level: 2, name: 'Tu tienda está lista para empezar' })).toBeVisible();
	await expect(main.locator('.islabeya-dsh-steps li')).toHaveCount(3);
	await expect(main.getByRole('link', { name: 'Añadir mi primer producto' })).toHaveAttribute('href', /product_id=0&action=edit/);
	await expect(main.getByRole('heading', { name: 'Últimos pedidos' })).toHaveCount(0);
	await expect(metrica(page, 'Productos').locator('.islabeya-dsh-metric__value')).toHaveText('0');
	await expect(page.locator('h1')).toHaveCount(1);
	await capturar(page, `wph1-inicio-vacio-${info.project.name}`);
	await sinIncumplimientos(page);
	await contexto.close();
});

test('tienda sin aprobar: avisos de estado y píldora de pendiente', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'sin', '/dashboard/');
	const main = page.locator('main');
	await expect(main.locator('.islabeya-dsh-pill--warn')).toContainText('Pendiente de aprobación');
	await expect(main.locator('.islabeya-seller-note, .islabeya-dsh-notice').first()).toBeVisible();
	await capturar(page, `wph1-inicio-sinaprobar-${info.project.name}`);
	await sinIncumplimientos(page);
	await contexto.close();
});

test('inicio con datos: axe sin incumplimientos', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	await sinIncumplimientos(page);
	if (info.project.use.isMobile) {
		await menuVisible(page, true);
		await sinIncumplimientos(page);
	}
	await contexto.close();
});

test('pantalla interna de Dokan (Productos) dentro de la estructura: un h1, menú activo, axe propio y capturas', async ({ browser }, info) => {
	const { isMobile } = info.project.use;
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/products/');
	await expect(page.locator('#islabeya-header')).toHaveCount(0);
	await expect(page.locator('footer.islabeya-footer')).toHaveCount(0);
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText('Productos');
	await expect(page.locator('.dokan-dash-sidebar')).toBeHidden();
	await expect(page.locator('.dokan-dashboard-content')).toBeVisible();
	await expect(page.locator('.dokan-dashboard-content')).toContainText(/Panel solar 100 W/);
	if (!isMobile) {
		await expect(page.locator('.islabeya-dsh-side .islabeya-dsh-nav__link[aria-current="page"]')).toContainText('Productos');
	}
	await capturar(page, `wph1-interna-productos-${info.project.name}`);
	// El contenido propio de Dokan (tabla, filtros) queda fuera de axe: se rediseña en H2.
	await sinIncumplimientos(page, '.dokan-dashboard-content');
	await contexto.close();
});

test('sin desbordes horizontales a 1440, 1024, 768 y 375', async ({ browser }, info) => {
	test.skip(info.project.name !== 'escritorio', 'Cambia el ancho a mano: basta con el proyecto de escritorio.');
	const { page, contexto } = await abrir(browser, info, 'datos', '/dashboard/');
	for (const ruta of ['/dashboard/', '/dashboard/products/', '/dashboard/orders/']) {
		for (const ancho of [1440, 1024, 768, 375]) {
			// Se carga ya con ese ancho: Dokan calcula algunos anchos en JS al cargar.
			await page.setViewportSize({ width: ancho, height: 900 });
			await page.goto(ruta, { waitUntil: 'load' });
			const desborde = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
			expect(desborde, `${ruta} a ${ancho}px`).toBeLessThanOrEqual(0);
			// A partir de 1024 está la barra lateral; por debajo, el botón del cajón.
			await expect(page.locator('.islabeya-dsh-side')).toBeVisible({ visible: ancho >= 1024 });
			await expect(page.locator('.islabeya-dsh-top__menu')).toBeVisible({ visible: ancho < 1024 });
			if (ruta === '/dashboard/') {
				await capturar(page, `wph1-inicio-datos-${ancho}`);
			}
		}
	}	await contexto.close();
});
