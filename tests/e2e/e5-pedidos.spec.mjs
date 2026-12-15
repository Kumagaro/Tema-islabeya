/**
 * E5: lo que muestra un pedido ya hecho dice lo mismo que el checkout (docs/pasos-entrega-v2-e5.md).
 * Panel del vendedor (detalle y listado), Mi cuenta → pedido, seguimiento y el HTML de un correo renderizado, con un
 * pedido mixto (recogida, domicilio de dos tiendas, cabecera, cargos «Domicilio – Tienda X» y casilla aceptada) y uno antiguo
 * sin snapshot. axe sin violaciones propias; capturas 1440/375 si ISLABEYA_CAPTURAS apunta a una carpeta.
 *
 * Datos: ISLABEYA_E5_DATOS=<json> (los crea tests/tmp-e5/fixtures.php; WP-CLI tarda, así que se crean fuera y se reutilizan).
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';

test.describe.configure({ timeout: 170000, mode: 'serial' });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CAPTURAS = process.env.ISLABEYA_CAPTURAS;
const datos = JSON.parse(fs.readFileSync(process.env.ISLABEYA_E5_DATOS, 'utf8'));

async function abrir(browser, info, quien, url) {
	const { viewport, isMobile, hasTouch, baseURL } = info.project.use;
	const contexto = await browser.newContext({ viewport, isMobile, hasTouch, baseURL });
	await contexto.addCookies([{ name: datos.cookie_name, value: datos[quien].cookie, url: baseURL }]);
	const page = await contexto.newPage();
	await page.goto(url, { waitUntil: 'load' });
	return { page, contexto };
}

async function capturar(page, nombre, info) {
	if (CAPTURAS) {
		await page.screenshot({ path: `${CAPTURAS}/e5-${nombre}-${info.project.name}.png`, fullPage: true, animations: 'disabled', timeout: 120000 });
	}
}

async function axeLimpio(page) {
	const { violations } = await new AxeBuilder({ page }).withTags(WCAG).analyze();
	// color-contrast ajeno (cabecera/pie del tema, anterior): solo se exige lo propio de la entrega.
	const propias = violations.filter((v) => v.nodes.some((n) => n.target.join(' ').includes('islabeya-entrega') || n.target.join(' ').includes('islabeya-ord-ship')));
	expect(propias.map((v) => v.id)).toEqual([]);
	expect(violations.filter((v) => v.id !== 'color-contrast').map((v) => v.id)).toEqual([]);
}

/** Lo mismo en todas partes: títulos de forma, costo, plazo y sin «gratis» en la recogida. */
async function bloquesMixtos(page, { costos = true } = {}) {
	const dom = page.locator('.islabeya-entrega-linea--domicilio');
	const rec = page.locator('.islabeya-entrega-linea--recogida');
	const cab = page.locator('.islabeya-entrega-linea--cabecera');
	await expect(dom.first()).toContainText('Te lo llevamos a casa');
	await expect(rec.first()).toContainText('Lo recoges tú');
	await expect(rec.first()).toContainText('Calle 5 nº 10');
	await expect(rec.first()).toContainText('+5355512345');
	await expect(rec.first()).not.toContainText(/gratis/i);
	await expect(cab.first()).toContainText('Entrega en la cabecera de Villa Clara');
	await expect(dom.first()).toContainText('2 a 4 días');
	await expect(dom.first()).toContainText('Caibarién, Villa Clara');
	if (costos) {
		await expect(dom.first()).toContainText('3,50');
	}
	await expect(page.getByText('Presentar identificación y comprobante de compra').first()).toBeVisible();
}

test('panel del vendedor: detalle por línea con su forma, cargo y casilla; listado con columna Entrega', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'a', `/dashboard/orders/?order_id=${datos.vendor}&_view_mode=email`);
	await bloquesMixtos(page);
	await expect(page.locator('.islabeya-entrega-linea')).toHaveCount(3);
	await expect(page.locator('body')).toContainText('Recogida aceptada');
	await expect(page.locator('body')).not.toContainText('Tienda B');
	await capturar(page, 'panel-detalle', info);
	await axeLimpio(page);
	await page.goto('/dashboard/orders/', { waitUntil: 'load' });
	const fila = page.locator('tr.islabeya-ord-row', { has: page.getByRole('link', { name: `Pedido n.º ${datos.vendor}`, exact: true }) });
	await expect(fila.locator('.islabeya-ord-delivery')).toContainText('Mixto: recogida en local, domicilio, cabecera de provincia');
	await capturar(page, 'panel-listado', info);
	await contexto.close();
});

test('Mi cuenta: pedido mixto con bloques, cargos por tienda y casilla; pedido antiguo por su tipo', async ({ browser }, info) => {
	const { page, contexto } = await abrir(browser, info, 'cliente', datos.view_url);
	await bloquesMixtos(page);
	await expect(page.locator('.islabeya-done__summary')).toContainText('Domicilio – Tienda A');
	await expect(page.locator('.islabeya-done__summary')).toContainText('Domicilio – Tienda B');
	await expect(page.locator('body')).toContainText('Recogida aceptada');
	await expect(page.locator('body')).not.toContainText('Tipo de entrega');
	await capturar(page, 'mi-cuenta', info);
	await axeLimpio(page);
	await page.goto(datos.view_url.replace(/view-order\/\d+/, `view-order/${datos.antiguo}`), { waitUntil: 'load' });
	await expect(page.locator('.islabeya-entrega-linea--recogida')).toContainText('Lo recoges tú');
	await expect(page.locator('.islabeya-entrega-linea')).not.toContainText(/Plazo|Entrega estimada|gratis/i);
	await capturar(page, 'mi-cuenta-antiguo', info);
	await contexto.close();
});

test('seguimiento: el mismo bloque por línea, sin importes ni datos del destinatario', async ({ page }, info) => {
	await page.goto(datos.track_url, { waitUntil: 'load' });
	await page.getByLabel('Número de pedido').fill(String(datos.mixto));
	await page.getByLabel('Correo electrónico').fill(datos.cliente.email);
	await page.getByRole('button', { name: 'Rastrear pedido' }).click();
	await expect(page.locator('.islabeya-track__card--result')).toBeVisible();
	await bloquesMixtos(page);
	await expect(page.locator('.islabeya-track__card--result')).not.toContainText(/Marta|Calle 3|Domicilio – Tienda/);
	await capturar(page, 'seguimiento', info);
	await axeLimpio(page);
});

test('correo: el HTML del pedido procesando renderizado en el navegador', async ({ page }, info) => {
	await page.setContent(datos.email_html, { waitUntil: 'load' });
	await bloquesMixtos(page);
	await expect(page.locator('body')).toContainText('Domicilio – Tienda A');
	await expect(page.locator('body')).toContainText('Recogida aceptada');
	// Sin hojas externas ni scripts: solo estilos en línea para los bloques.
	expect(await page.locator('.islabeya-entrega-linea[style]').count()).toBe(4);
	const color = await page.locator('.islabeya-entrega-linea--recogida').first().evaluate((el) => getComputedStyle(el).backgroundColor);
	expect(color).toBe('rgb(255, 241, 230)');
	await capturar(page, 'correo', info);
});
