/**
 * E3: ficha y tarjeta de producto con la entrega v2 (docs/pasos-entrega-v2-e3.md).
 * Usa los datos que crea tests/tmp-e3/crear.php (JSON en ISLABEYA_E3_SESION) y no borra nada.
 * Con ISLABEYA_CAPTURAS=<carpeta> guarda capturas. Se ejecuta con --workers=1 y --project=escritorio o movil.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';

const S = JSON.parse(fs.readFileSync(process.env.ISLABEYA_E3_SESION, 'utf8'));
const CAP = process.env.ISLABEYA_CAPTURAS;
const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
test.describe.configure({ timeout: 170000 });
test.use({ actionTimeout: 60000 });
if (process.env.ISLABEYA_VW) test.use({ viewport: { width: Number(process.env.ISLABEYA_VW), height: 900 } }); // 1024 y 768

const sinX = async (page) => {
	const w = await page.evaluate(() => [document.documentElement.scrollWidth, document.documentElement.clientWidth]);
	expect(w[0], 'desborde horizontal').toBeLessThanOrEqual(w[1]);
};
const tag = (page) => page.locator('.islabeya-pcard__free');

test('tarjetas en el listado', async ({ page }, info) => {
	await page.goto('/?s=E3&post_type=product');
	const items = page.locator('.islabeya-pcard');
	await expect(items.first()).toBeVisible();
	const esperado = {
		'E3 Recogida sola': 'Recogida en Villa Clara',
		'E3 Recogida y domicilio local': 'Recogida en Villa Clara',
		'E3 Recogida y domicilio a otras': 'Recogida en Villa Clara · Domicilio a otras provincias',
		'E3 Envio gratis': 'Envío gratis',
		'E3 Gratis a provincia': 'Envío gratis',
	};
	for (const [nombre, texto] of Object.entries(esperado)) {
		const c = page.locator('.islabeya-pcard', { hasText: nombre }).first();
		await expect(c.locator('.islabeya-pcard__free'), nombre).toHaveText(texto);
		const pickup = texto.startsWith('Recogida');
		await expect(c.locator('.islabeya-pcard__free--pickup')).toHaveCount(pickup ? 1 : 0);
		if (pickup) {
			await expect(c).not.toContainText('Envío gratis');
			// F1: el title dice dónde se vende (solo la provincia de la tienda y las zonas de domicilio).
			const dondeSeVende = nombre.endsWith('a otras') ? 'para recoger en Villa Clara y con domicilio en Holguín' : 'para recoger en Villa Clara';
			await expect(c.locator('.islabeya-pcard__free--pickup')).toHaveAttribute('title', `Solo se vende ${dondeSeVende}: no disponible para otras provincias`);
			const b = await c.locator('.islabeya-pcard__free--pickup').boundingBox();
			const cb = await c.boundingBox();
			expect(b.x + b.width).toBeLessThanOrEqual(cb.x + cb.width + 1);
			const color = await c.locator('.islabeya-pcard__free--pickup').evaluate((e) => getComputedStyle(e).color);
			expect(color).toBe('rgb(143, 59, 0)');
		}
	}
	await sinX(page);
	if (CAP) await page.locator('.islabeya-pcard', { hasText: 'E3 Recogida y domicilio a otras' }).first().scrollIntoViewIfNeeded();
	if (CAP) await page.screenshot({ path: `${CAP}/tarjetas-${info.project.name}.png` });
});

const FICHAS = {
	sin: { pickup: true, dom: false },
	local: { pickup: true, dom: true, txt: ['Villa Clara', 'solo en la cabecera: Santa Clara', 'Gratis', '2 a 3 días'] },
	otras: { pickup: true, dom: true, txt: ['Villa Clara', 'Holguín', 'Gibara', '4 a 6 días', '2 a 3 días'] },
	gratis: { pickup: false },
	prov: { pickup: false },
};
for (const [id, e] of Object.entries(FICHAS)) {
	test(`ficha ${id}`, async ({ page }, info) => {
		await page.goto(S.urls[id]);
		const box = page.locator('.islabeya-pickup');
		const spec = page.locator('.islabeya-specs dt:text-is("Envío") + dd');
		if (!e.pickup) {
			await expect(box).toHaveCount(0);
			await expect(page.locator('.islabeya-pbuy__ship')).toContainText('Envío gratis');
			await expect(spec).toHaveText('Gratis');
		} else {
			await expect(box).toBeVisible();
			await expect(box).toContainText('Recogida en la tienda');
			for (const t of ['Tienda Prueba E3', 'Calle 1 n.º 2 entre A y B', 'Santa Clara, Villa Clara', '+5355550000']) await expect(box).toContainText(t);
			await expect(page.locator('.islabeya-pbuy')).not.toContainText(/Envío gratis|Recogida gratis|gratis en tienda/i);
			await expect(page.locator('.islabeya-pbuy__ship')).toHaveCount(0);
			await expect(spec).toHaveText(id === 'otras' ? 'Recogida en Villa Clara · Domicilio a otras provincias' : 'Recogida en Villa Clara');
			if (e.dom) {
				await expect(box.locator('h3')).toHaveText('Domicilio disponible en:');
				for (const t of e.txt) await expect(box).toContainText(t);
				if (id === 'otras') await expect(box).toContainText(/3[.,]50/);
			} else {
				await expect(box).not.toContainText('Domicilio disponible');
				await expect(box.locator('.islabeya-pickup__you')).toHaveCount(0);
			}
			expect(await box.locator('.islabeya-icon').evaluateAll((l) => l.every((s) => s.getAttribute('aria-hidden') === 'true'))).toBe(true);
			// El texto de la caja no queda cortado por su contenedor.
			expect(await box.evaluate((e) => e.scrollWidth <= e.clientWidth + 1)).toBe(true);
		}
		await sinX(page);
		if (CAP) await page.screenshot({ path: `${CAP}/ficha-${id}-${info.project.name}.png`, fullPage: false });
		if (id === 'otras') {
			const r = await new AxeBuilder({ page }).withTags(WCAG).analyze();
			expect(r.violations.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(' | ')}`).filter((s) => /pickup|pcard__free|pbuy__ship/.test(s)), 'axe propias').toEqual([]);
			console.log('axe total:', r.violations.map((v) => v.id).join(',') || 'ninguna');
		}
	});
}

test('cliente con sesión', async ({ page, context }, info) => {
	const casos = [
		['en', 'otras', /Disponible a domicilio en tu municipio \(Gibara, Holguín\): .*3[.,]50.* · 4 a 6 días/],
		['fuera', 'otras', null], // F1: fuera de la tienda y de las zonas ya no se puede comprar
		['cab', 'otras', /Disponible a domicilio en tu provincia \(Villa Clara\): Gratis · 2 a 3 días/],
	];
	for (const [u, p, re] of casos) {
		await context.clearCookies();
		await context.addCookies(S.ck[u].map((c) => ({ ...c, domain: 'islabeya-ref.test', path: '/' })));
		await page.goto(S.urls[p]);
		if (re) {
			await expect(page.locator('.islabeya-pickup__you'), u).toHaveText(re);
		} else {
			await expect(page.locator('.islabeya-pickup__only--no'), u).toHaveText('No disponible en tu provincia');
			await expect(page.locator('.islabeya-pickup__you'), u).toHaveCount(0);
		}
		if (CAP && u !== 'cab') await page.locator('.islabeya-pickup').screenshot({ path: `${CAP}/sesion-${u}-${info.project.name}.png` });
	}
	await page.goto(S.urls.sin);
	await expect(page.locator('.islabeya-pickup__you')).toHaveCount(0);
	await sinX(page);
});
