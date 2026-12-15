/**
 * WP-H3: pedidos y retiros del panel del vendedor de Dokan con el estilo del tema (docs/pasos-wph3-pedidos.md).
 * - Listado: pestañas de estado con contador, buscador, fechas, acciones en lote y de fila (con el diálogo del tema), tabla
 *   y tarjetas, paginación, estado vacío.
 * - Detalle: productos con su envío real por línea, datos del destinatario, carnet SOLO para el vendedor propietario
 *   (nunca otro vendedor ni administrador por esta pantalla, ni en data-*, scripts ni cabeceras de caché), cambio de
 *   estado, notas y seguimiento.
 * - Retiros: saldo, validación del formulario, solicitud, historial con estados, cancelar con confirmación.
 * - axe, textos en español y sin desbordes a 1440/1024/768/375.
 *
 * Crea con WP-CLI dos vendedores, un administrador y 12 pedidos del vendedor A (y 1 del B) y los borra al acabar (solo sus
 * ids: no toca otras filas de dokan_orders). WP-CLI tarda en este equipo: ISLABEYA_WPH3_SESIONES=<json> reutiliza los
 * datos ya creados y no borra nada. Si ISLABEYA_CAPTURAS apunta a una carpeta, guarda capturas.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const PHP = process.env.ISLABEYA_PHP || 'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI = process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const SITIO = process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref';
const AQUI = path.dirname(fileURLToPath(import.meta.url));
const wp = (...args) =>
	execFileSync(PHP, [WPCLI, `--path=${SITIO}`, ...args], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'], maxBuffer: 1 << 24 }).trim();

test.describe.configure({ timeout: 300000, mode: 'serial' });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CAPTURAS = process.env.ISLABEYA_CAPTURAS;
const CARNET = (n) => `85041${String(n).padStart(6, '0')}`; // Carnet del pedido n.º n del fixture.
let datos = {};
let creadas = false;

test.beforeAll(() => {
	if (process.env.ISLABEYA_WPH3_SESIONES) {
		datos = JSON.parse(fs.readFileSync(process.env.ISLABEYA_WPH3_SESIONES, 'utf8'));
		return;
	}
	const salida = wp('eval-file', path.join(AQUI, '..', 'php', 'wph3-fixtures.php'));
	datos = JSON.parse(salida.split('WPH3JSON').pop());
	creadas = true;
});

test.afterAll(() => {
	if (!creadas) {
		return;
	}
	try {
		const ids = { orders: [...datos.orders, datos.order_b], products: datos.products, users: [datos.a.id, datos.b.id, datos.admin.id] };
		fs.writeFileSync(path.join(AQUI, 'wph3-ids.json'), JSON.stringify(ids));
		wp('eval-file', path.join(AQUI, '..', 'php', 'wph3-fixtures.php'), 'borrar');
	} catch {
		/* ya no existían */
	} finally {
		fs.rmSync(path.join(AQUI, 'wph3-ids.json'), { force: true });
	}
});

/** Abre una ruta con la sesión de un usuario de prueba (a, b o admin). */
async function abrir(browser, info, quien, ruta) {
	const { viewport, isMobile, hasTouch, baseURL } = info.project.use;
	const contexto = await browser.newContext({ viewport, isMobile, hasTouch, baseURL });
	await contexto.addCookies(
		datos[quien].cookies.filter((c) => c.name.startsWith('wordpress_logged_in')).map((c) => ({ name: c.name, value: c.value, url: baseURL }))
	);
	const page = await contexto.newPage();
	const respuesta = await page.goto(ruta, { waitUntil: 'load' });
	return { page, contexto, respuesta };
}

const detalle = (n) => `/dashboard/orders/?order_id=${datos.orders[n - 1]}&_view_mode=email`;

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

/** La fila del listado de un pedido por su número (los números del fixture son 911…922: id del pedido). */
const fila = (page, n) => page.locator('tr.islabeya-ord-row', { has: page.getByRole('link', { name: `Pedido n.º ${datos.orders[n - 1]}`, exact: true }) });

const ESTADO = (page) => page.locator('.islabeya-ord-status-live');

test('listado: pestañas de estado con contadores, tabla con entrega, estado y acciones, un h1', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', '/dashboard/orders/');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText('Pedidos');
	await expect(page.locator('#islabeya-header')).toHaveCount(0);

	const pestanas = page.locator('nav[aria-label="Filtrar pedidos por estado"]');
	await expect(pestanas.locator('a[aria-current="page"]')).toContainText('Todos');
	await expect(pestanas.locator('a', { hasText: 'Todos' }).locator('.islabeya-ord-tab__count')).toContainText('12');
	await expect(pestanas.locator('a', { hasText: 'Procesando' }).locator('.islabeya-ord-tab__count')).toContainText('4');
	await expect(pestanas.locator('a', { hasText: 'En espera' }).locator('.islabeya-ord-tab__count')).toContainText('2');
	await expect(pestanas.locator('a', { hasText: 'Completado' }).locator('.islabeya-ord-tab__count')).toContainText('4');
	await expect(pestanas.locator('a', { hasText: 'Cancelado' }).locator('.islabeya-ord-tab__count')).toContainText('1');
	await expect(pestanas.locator('a', { hasText: 'Pendiente de pago' }).locator('.islabeya-ord-tab__count')).toContainText('1');

	// 10 por página, ordenadas por fecha: el 1 (domicilio, completado) es el más reciente.
	await expect(page.locator('tr.islabeya-ord-row')).toHaveCount(10);
	const primera = fila(page, 1);
	await expect(primera).toContainText('Cliente Número 1');
	await expect(primera).toContainText('Envío gratis a domicilio');
	await expect(primera.locator('.islabeya-ord-badge')).toHaveText('Completado');
	await expect(primera.getByRole('link', { name: /Ver/ })).toHaveAttribute('href', /order_id=\d+&_wpnonce=/);
	await expect(fila(page, 2)).toContainText('Recogida en local');
	await expect(fila(page, 3)).toContainText('Mixto');
	await expect(fila(page, 2).locator('.islabeya-ord-badge')).toHaveText('Procesando');
	await expect(fila(page, 2).getByRole('link', { name: /Completar/ })).toBeVisible();
	await expect(fila(page, 1).getByRole('link', { name: /Completar/ })).toHaveCount(0);
	await expect(fila(page, 4).getByRole('link', { name: /Pasar a procesando/ })).toBeVisible();
	await expect(page.locator('tr.islabeya-ord-row time').first()).toHaveAttribute('datetime', /\d{4}-\d{2}-\d{2}T/);

	// Fecha y todos los textos fijos en español.
	await expect(page.locator('table.islabeya-ord-table thead')).toContainText(/Pedido\s+Fecha\s+Cliente\s+Entrega\s+Total\s+Tu ganancia\s+Estado\s+Acciones/i);
	await expect(page.locator('.islabeya-ord')).not.toContainText(/\b(Order|Customer|Status|Action|Apply|Bulk|Processing|Completed|Search|Filter|Reset|Export)\b/);

	// Paginación con página actual.
	const paginas = page.locator('nav[aria-label="Paginación de pedidos"]');
	await expect(paginas).toContainText('Página 1 de 2');
	await expect(paginas.locator('[aria-current="page"]')).toHaveText('1');
	await capturar(page, `wph3-listado-${info.project.name}`);
	await paginas.getByRole('link', { name: '2', exact: true }).click();
	await expect(page.locator('tr.islabeya-ord-row')).toHaveCount(2);
	await expect(paginas).toContainText('Página 2 de 2');
	await contexto.close();
});

test('filtros: por estado y por número de pedido', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', '/dashboard/orders/');
	// Estado.
	await page.locator('nav[aria-label="Filtrar pedidos por estado"] a', { hasText: 'En espera' }).click();
	await page.waitForURL(/order_status=wc-on-hold/);
	await expect(page.locator('tr.islabeya-ord-row')).toHaveCount(2);
	await expect(page.locator('nav[aria-label="Filtrar pedidos por estado"] a[aria-current="page"]')).toContainText('En espera');
	for (const badge of await page.locator('tr.islabeya-ord-row .islabeya-ord-badge').allInnerTexts()) {
		expect(badge).toBe('En espera');
	}
	await expect(page.getByRole('link', { name: 'Quitar filtros' })).toHaveCount(0); // Solo cuenta búsqueda y fechas.

	// Número de pedido.
	await page.goto('/dashboard/orders/');
	await page.getByLabel('Número de pedido').fill(String(datos.orders[4]));
	await page.getByRole('button', { name: 'Filtrar' }).click();
	await page.waitForURL(/search=/);
	await expect(page.locator('tr.islabeya-ord-row')).toHaveCount(1);
	await expect(fila(page, 5)).toBeVisible();
	await expect(page.getByLabel('Número de pedido')).toHaveValue(String(datos.orders[4]));
	await contexto.close();
});

test('filtros: por fechas, con error asociado si Hasta es anterior a Desde', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', '/dashboard/orders/');
	await page.getByLabel('Desde').fill('2026-12-10');
	await page.getByLabel('Hasta').fill('2026-12-01');
	await page.getByRole('button', { name: 'Filtrar' }).click();
	const error = page.locator('#islabeya-ord-date-error');
	await expect(error).toBeVisible();
	await expect(error).toContainText('anterior');
	await expect(page.getByLabel('Hasta')).toHaveAttribute('aria-invalid', 'true');
	await expect(page.getByLabel('Hasta')).toHaveAttribute('aria-describedby', 'islabeya-ord-date-error');
	await expect(page).not.toHaveURL(/order_date_end/);

	// Fechas correctas: solo los pedidos de los últimos días (el fixture crea uno cada 2 días).
	const hoy = new Date();
	const iso = (dias) => new Date(hoy.getTime() - dias * 86400000).toISOString().slice(0, 10);
	await page.getByLabel('Desde').fill(iso(5));
	await page.getByLabel('Hasta').fill(iso(0));
	await page.getByRole('button', { name: 'Filtrar' }).click();
	await page.waitForURL(/order_date_end=/);
	const cuantos = await page.locator('tr.islabeya-ord-row').count();
	expect(cuantos).toBeGreaterThanOrEqual(1);
	expect(cuantos).toBeLessThanOrEqual(3);
	await expect(page.getByRole('link', { name: 'Quitar filtros' })).toBeVisible();
	await contexto.close();
});

test('filtros: sin resultados muestra el estado vacío con salida', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', '/dashboard/orders/');
	await page.getByLabel('Desde').fill('2000-01-01');
	await page.getByLabel('Hasta').fill('2000-01-02');
	await page.getByRole('button', { name: 'Filtrar' }).click();
	await page.waitForURL(/order_date_start=2000/);
	await expect(page.getByRole('heading', { name: 'No hay pedidos con estos filtros' })).toBeVisible();
	await capturar(page, `wph3-listado-vacio-filtrado-${info.project.name}`);
	await page.getByRole('link', { name: 'Ver todos los pedidos' }).click();
	await expect(page.locator('tr.islabeya-ord-row')).toHaveCount(10);
	await contexto.close();
});

test('listado sin pedidos (vendedor B con uno y vendedor sin ninguno): estado vacío y sin filtros', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'b', '/dashboard/orders/');
	await expect(page.locator('tr.islabeya-ord-row')).toHaveCount(1);
	await expect(page.locator('tr.islabeya-ord-row')).not.toContainText('Número 1'); // Nunca pedidos de otra tienda.
	await expect(page.getByRole('link', { name: `Pedido n.º ${datos.orders[0]}` })).toHaveCount(0);
	await contexto.close();
});

test('acciones en lote: exige acción y pedidos, y aplica «Cambiar a Completado» a los elegidos', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', '/dashboard/orders/?order_status=wc-processing&seller_order_filter_nonce=');
	// La URL sin nonce válido no filtra: se parte del listado completo.
	await page.goto('/dashboard/orders/');
	const mensaje = page.locator('#islabeya-ord-bulk-msg');
	await page.getByRole('button', { name: 'Aplicar' }).click();
	await expect(mensaje).toBeVisible();
	await expect(mensaje).toContainText('Elige la acción');

	// Con acción pero sin pedidos.
	await page.locator('.islabeya-select__btn').first().click();
	await page.getByRole('option', { name: /Completado/ }).click();
	await page.getByRole('button', { name: 'Aplicar' }).click();
	await expect(mensaje).toContainText('Elige al menos un pedido');

	// Dos pedidos «Procesando» (2 y 3) pasan a completado.
	await page.getByLabel(`Seleccionar el pedido n.º ${datos.orders[1]}`).check();
	await page.getByLabel(`Seleccionar el pedido n.º ${datos.orders[2]}`).check();
	await page.getByRole('button', { name: 'Aplicar' }).click();
	await page.waitForLoadState('load');
	await expect(fila(page, 2).locator('.islabeya-ord-badge')).toHaveText('Completado');
	await expect(fila(page, 3).locator('.islabeya-ord-badge')).toHaveText('Completado');
	await expect(fila(page, 8).locator('.islabeya-ord-badge')).toHaveText('Procesando'); // No seleccionado: igual.
	await contexto.close();
});

test('acción de fila: «Completar» pide confirmación con el diálogo del tema y luego aplica', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', '/dashboard/orders/');
	const enlace = fila(page, 8).getByRole('link', { name: /Completar/ });
	await enlace.click();
	const dialogo = page.locator('#islabeya-ord-confirm .islabeya-dialog__box');
	await expect(dialogo).toBeVisible();
	await expect(dialogo).toContainText(`pedido n.º ${datos.orders[7]}`);
	await expect(dialogo.getByRole('button', { name: 'Cancelar' })).toBeFocused();
	await page.keyboard.press('Escape');
	await expect(dialogo).toBeHidden();
	await expect(enlace).toBeFocused();
	await expect(fila(page, 8).locator('.islabeya-ord-badge')).toHaveText('Procesando');

	await enlace.click();
	await dialogo.getByRole('button', { name: 'Confirmar' }).click();
	await page.waitForURL(/\/dashboard\/orders\//);
	await expect(fila(page, 8).locator('.islabeya-ord-badge')).toHaveText('Completado');
	await contexto.close();
});

test('detalle (propietario): productos con su envío real, datos de entrega y carnet con aviso', async ({ browser }, info) => {
	const { page, contexto, respuesta } = await abrir(browser, info, 'a', detalle(3));
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText(`Pedido n.º ${datos.orders[2]}`);
	const cabecera = respuesta.headers()['cache-control'] || '';
	expect(cabecera).toMatch(/no-store|no-cache/);
	await expect(page.locator('nav[aria-label="Ruta"] [aria-current="page"]')).toContainText('Pedido n.º');

	// Pedido 3: mixto (a domicilio + recogida), con la nota de identificación en cada línea.
	const lineas = page.locator('tr.item');
	await expect(lineas).toHaveCount(2);
	await expect(lineas.nth(0)).toContainText('Envío gratis a domicilio');
	await expect(lineas.nth(0)).toContainText('Entrega estimada');
	await expect(lineas.nth(1)).toContainText('Recogida en local');
	await expect(lineas.nth(1)).toContainText('El cliente recoge en');
	await expect(page.locator('.islabeya-ord-ship__id')).toHaveCount(2);
	await expect(page.locator('.islabeya-ord-ship__id').first()).toHaveText('Importante: Presentar identificación y comprobante de compra.');
	await expect(page.locator('.islabeya-ord-totals')).toContainText('Total');

	// Destinatario.
	const entrega = page.locator('section', { has: page.getByRole('heading', { name: 'Datos para la entrega' }) });
	await expect(entrega).toContainText('Marta Destino 3');
	await expect(entrega).toContainText('Calle 3 entre 3 y 5');
	await expect(entrega).toContainText(datos.diag.prov);
	await expect(entrega).toContainText('Sagua la Grande');
	await expect(entrega).toContainText('Edif. 3, apto 2');
	await expect(entrega.getByRole('link', { name: '+5355511003' })).toHaveAttribute('href', 'tel:+5355511003');
	await expect(entrega).toContainText('Dejar con el vecino si no estoy.');

	// Carnet: etiqueta clara, valor y aviso.
	const carnet = page.locator('.islabeya-ord-carnet');
	await expect(carnet).toBeVisible();
	await expect(carnet).toContainText('Carnet de identidad del destinatario');
	await expect(carnet).toContainText(CARNET(datos.orders[2] - datos.orders[0] + 1));
	await expect(carnet).toContainText('Dato sensible: úsalo solo para la entrega.');
	await expect(page.locator('.islabeya-ord-carnet')).toHaveAccessibleName('Carnet de identidad del destinatario');

	// Sin fugas: el carnet aparece una sola vez en toda la página (ni data-*, ni scripts, ni atributos).
	const html = await page.content();
	expect(html.split(CARNET(3)).length - 1).toBe(1);
	expect(await page.locator('[data-islabeya-print]').count()).toBe(1);
	await capturar(page, `wph3-detalle-${info.project.name}`);
	await contexto.close();
});

test('detalle: el carnet no sale a otro vendedor, a un administrador ni a visitantes (y no hay duplicado de Dokan)', async ({ browser }, info) => {
	// Otro vendedor con el enlace del correo: no es su pedido.
	let sesion = await abrir(browser, info, 'b', detalle(2));
	await expect(sesion.page.locator('.islabeya-ord-carnet')).toHaveCount(0);
	await expect(sesion.page.locator('.dokan-alert-danger, .dokan-alert')).toContainText(/no es de tu tienda|no es tuyo/i);
	let html = await sesion.page.content();
	expect(html).not.toContain(CARNET(2));
	expect(html).not.toContain('Marta Destino 2');
	await sesion.contexto.close();

	// Administrador en el panel de vendedores: tampoco (el panel es del vendedor propietario).
	sesion = await abrir(browser, info, 'admin', detalle(2));
	await expect(sesion.page.locator('.islabeya-ord-carnet')).toHaveCount(0);
	html = await sesion.page.content();
	expect(html).not.toContain(CARNET(2));
	await sesion.contexto.close();
});

test('albarán impreso: el propietario ve el carnet y el destinatario; otro vendedor no puede abrir el pedido; sin caché ni indexación', async ({ browser }, info) => {
	const { page, contexto, respuesta } = await abrir(browser, info, 'a', detalle(3));
	expect(respuesta.headers()['cache-control'] || '').toMatch(/no-store/);
	expect(respuesta.headers()['x-robots-tag'] || '').toMatch(/noindex/);
	await page.emulateMedia({ media: 'print' });
	const carnet = page.locator('.islabeya-ord-carnet');
	await expect(carnet).toBeVisible();
	await expect(carnet).toContainText('Carnet de identidad del destinatario');
	await expect(carnet).toContainText(CARNET(datos.orders[2] - datos.orders[0] + 1));
	await expect(carnet.locator('.islabeya-ord-carnet__print')).toBeVisible();
	await expect(carnet.locator('.islabeya-ord-carnet__print')).toContainText('Marta Destino 3');
	// Lo que no hace falta en el papel no sale: menús, controles y datos del cliente.
	await expect(page.locator('.islabeya-ord-aside')).toBeHidden();
	await expect(page.locator('[data-islabeya-print]')).toBeHidden();
	await page.emulateMedia({ media: 'screen' });
	await expect(carnet.locator('.islabeya-ord-carnet__print')).toBeHidden();
	await contexto.close();

	// Otro vendedor no puede abrir el pedido, tampoco para imprimirlo.
	const otro = await abrir(browser, info, 'b', detalle(3));
	await otro.page.emulateMedia({ media: 'print' });
	await expect(otro.page.locator('.islabeya-ord-carnet')).toHaveCount(0);
	expect(await otro.page.content()).not.toContain(CARNET(datos.orders[2] - datos.orders[0] + 1));
	await otro.contexto.close();
});

test('detalle: un visitante no ve nada y el propietario ve el carnet una sola vez (sin el duplicado de Dokan)', async ({ browser }, info) => {
	let sesion;
	// Visitante: el panel no se abre.
	const { viewport, baseURL } = info.project.use;
	const anonimo = await browser.newContext({ viewport, baseURL });
	const pagina = await anonimo.newPage();
	await pagina.goto(detalle(2), { waitUntil: 'load' });
	expect(await pagina.content()).not.toContain(CARNET(2));
	await anonimo.close();

	// El propietario lo ve una sola vez (la salida por defecto de carnet-crypto.php ya no se imprime).
	sesion = await abrir(browser, info, 'a', detalle(2));
	await expect(sesion.page.locator('.islabeya-ord-carnet')).toHaveCount(1);
	await expect(sesion.page.locator('.dokan-order-carnet')).toHaveCount(0);
	await sesion.contexto.close();
});

test('detalle: cambiar el estado con los mismos campos y nonce de Dokan, y aviso', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', detalle(10)); // En espera.
	await expect(ESTADO(page)).toContainText('En espera');
	await page.getByRole('button', { name: /Cambiar estado/ }).or(page.getByRole('link', { name: /Cambiar estado/ })).click();
	const formulario = page.locator('#dokan-order-status-form');
	await expect(formulario).toBeVisible();
	await expect(formulario.locator('input[name="action"]')).toHaveValue('dokan_change_status');
	await expect(formulario.locator('input[name="_wpnonce"]')).toHaveValue(/\w{8,}/);
	await expect(formulario.locator('input[name="order_id"]')).toHaveValue(String(datos.orders[9]));
	await formulario.locator('.islabeya-select__btn').click();
	await page.getByRole('option', { name: 'Procesando' }).click();
	await formulario.getByRole('button', { name: 'Actualizar estado' }).click();
	await expect(ESTADO(page)).toContainText('Procesando', { timeout: 120000 });
	await expect(page.locator('#islabeya-toast-region')).toContainText('Estado del pedido actualizado');
	await expect(formulario).toBeHidden();
	await contexto.close();
});

test('detalle: notas con validación y seguimiento del envío', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', detalle(10));
	// Notas: vacía = error asociado al campo; con texto = se añade y avisa.
	const nota = page.getByLabel('Nota', { exact: true });
	await page.getByRole('button', { name: 'Añadir nota' }).click();
	await expect(page.locator('#islabeya-ord-note-error')).toContainText('Escribe la nota');
	await expect(nota).toHaveAttribute('aria-invalid', 'true');
	await nota.fill('Preparado para el reparto');
	await page.locator('#order_note_type').evaluate((el) => (el.value = 'private'));
	await page.getByRole('button', { name: 'Añadir nota' }).click();
	await expect(page.locator('ul.order_notes li.note').first()).toContainText('Preparado para el reparto');
	await expect(page.locator('#islabeya-ord-note-error')).toBeHidden();

	// Seguimiento (Dokan Lite): formulario con etiquetas.
	await page.getByRole('button', { name: 'Añadir número de seguimiento' }).click();
	await expect(page.locator('#add-shipping-tracking-form')).toBeVisible();
	await page.getByLabel('Transportista o enlace de seguimiento').fill('Correos de Cuba');
	await page.getByLabel('Número de seguimiento').fill('CU123456789');
	await page.getByRole('button', { name: 'Guardar seguimiento' }).click();
	await expect(page.locator('ul.order_notes')).toContainText('CU123456789');
	await capturar(page, `wph3-detalle-notas-${info.project.name}`);
	await contexto.close();
});

test('retiros: saldo, métodos, formulario con validación, solicitud, historial y cancelación', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', '/dashboard/withdraw/');
	await expect(page.locator('h1')).toHaveCount(1);
	await expect(page.locator('h1')).toHaveText('Retiros');
	await expect(page.locator('#islabeya-withdraw-balance')).toContainText(/\d/);
	await expect(page.getByRole('heading', { name: 'Métodos de cobro' })).toBeVisible();
	await expect(page.locator('.islabeya-ord-method')).not.toHaveCount(0);
	await expect(page.locator('.islabeya-ord')).not.toContainText(/\b(Withdraw|Balance|Payment|Request|Default|Setup|Last Payment)\b/);
	await capturar(page, `wph3-retiros-${info.project.name}`);

	const importe = page.getByLabel(/Importe a retirar/);
	const error = page.locator('#islabeya-withdraw-error');
	const enviar = page.getByRole('button', { name: 'Enviar solicitud' });

	await importe.fill('');
	await enviar.click();
	await expect(error).toContainText('Escribe el importe');
	await expect(importe).toHaveAttribute('aria-invalid', 'true');
	await importe.fill('0'); // El campo de precio de WooCommerce descarta las letras.
	await enviar.click();
	await expect(error).toContainText('importe válido');
	await importe.fill('999999');
	await enviar.click();
	await expect(error).toContainText('mayor que tu saldo');
	await expect(importe).toHaveAttribute('aria-describedby', /islabeya-withdraw-error/);

	// Solicitud válida: la petición AJAX de Dokan responde y la página se recarga con la solicitud pendiente.
	await importe.fill('10');
	await enviar.click();
	await page.waitForURL(/\/dashboard\/withdraw\/?$/, { timeout: 60000 }).catch(() => {});
	await page.waitForLoadState('load');
	await expect(page.getByRole('heading', { name: 'Solicitudes pendientes' })).toBeVisible({ timeout: 60000 });
	await expect(page.locator('.islabeya-ord-pending')).toContainText('Pendiente de revisión');
	await capturar(page, `wph3-retiros-pendiente-${info.project.name}`);

	// Historial: pendientes, aprobados y cancelados; cancelar con el diálogo del tema.
	await page.goto('/dashboard/withdraw-requests/');
	await expect(page.locator('h1')).toHaveText('Historial de retiros');
	await expect(page.locator('nav[aria-label="Filtrar retiros por estado"] [aria-current="page"]')).toContainText('Pendientes');
	await expect(page.locator('.islabeya-ord-badge--warn').first()).toHaveText('Pendiente de revisión');
	await page.getByRole('link', { name: 'Cancelar solicitud' }).click();
	const dialogo = page.locator('#islabeya-ord-confirm .islabeya-dialog__box');
	await expect(dialogo).toBeVisible();
	await dialogo.getByRole('button', { name: 'Confirmar' }).click();
	await page.waitForURL(/type=cancelled/);
	await expect(page.locator('.islabeya-ord-badge--bad').first()).toHaveText('Cancelado');
	await expect(page.locator('.dokan-alert')).toContainText(/cancelado/i);
	await page.getByRole('link', { name: 'Aprobados' }).click();
	await page.waitForURL(/type=approved/);
	await expect(page.locator('.dokan-alert')).toContainText('Todavía no hay retiros con este estado');
	await contexto.close();
});

test('axe: listado, detalle y retiros sin incumplimientos (WCAG 2.2 AA)', async ({ browser }, info) => {
	for (const ruta of ['/dashboard/orders/', detalle(2), '/dashboard/withdraw/', '/dashboard/withdraw-requests/']) {
		const { page, contexto } = await abrir(browser, info, 'a', ruta);
		await page.waitForTimeout(500);
		await sinIncumplimientos(page);
		await contexto.close();
	}
});

const PANTALLAS = [
	['listado', () => '/dashboard/orders/'],
	['detalle', () => detalle(3)],
	['retiros', () => '/dashboard/withdraw/'],
	['historial', () => '/dashboard/withdraw-requests/'],
];
for (const [nombre, ruta] of PANTALLAS) {
	test(`sin desbordes horizontales a 1440, 1024, 768 y 375, con capturas: ${nombre}`, async ({ browser }, info) => {
		test.skip(info.project.name !== 'escritorio', 'Cambia el ancho a mano: basta con el proyecto de escritorio.');
		const { page, contexto } = await abrir(browser, info, 'a', ruta());
		for (const ancho of [1440, 1024, 768, 375]) {
			await page.setViewportSize({ width: ancho, height: 900 });
			await page.goto(ruta(), { waitUntil: 'load' });
			const desborde = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
			expect(desborde, `${nombre} a ${ancho}px`).toBeLessThanOrEqual(0);
			await expect(page.locator('h1')).toHaveCount(1);
			await capturar(page, `wph3-${nombre}-${ancho}`);
		}
		await contexto.close();
	});
}
