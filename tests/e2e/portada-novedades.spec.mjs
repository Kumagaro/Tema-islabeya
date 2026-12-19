/**
 * T6: bloques nuevos de la portada (provincia, cómo funciona, armador, piezas solares, guías). Un solo h1, orden,
 * sin desborde, axe, enlaces internos válidos, selector con y sin JS y sin errores de consola.
 *
 * @see docs/pasos-portada-novedades.md
 */
import { test, expect as baseExpect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const BLOQUES = [
	'.islabeya-prov',
	'.islabeya-how',
	'.islabeya-kit',
	'.islabeya-pieces',
	'.islabeya-guides',
];

test.setTimeout(420000);
const expect = baseExpect.configure({ timeout: 90000 });

async function abrir(page) {
	await page.goto('/');
	await expect(page.locator('html')).not.toHaveClass(/islabeya-loading/);
}

test('estructura: un h1, bloques en orden y sin desborde', async ({ page }) => {
	const errores = [];
	page.on('pageerror', (e) => errores.push(e.message));
	await abrir(page);
	await expect(page.locator('h1')).toHaveCount(1);
	const tops = [];
	for (const sel of BLOQUES) {
		const el = page.locator(sel);
		await expect(el).toHaveCount(1);
		tops.push(
			await el.evaluate(
				(n) => n.getBoundingClientRect().top + window.scrollY
			)
		);
	}
	expect(tops).toEqual([...tops].sort((a, b) => a - b));
	expect(
		await page.evaluate(
			() => document.documentElement.scrollWidth <= window.innerWidth
		)
	).toBe(true);
	// Cada bloque nuevo abre con un h2 (nunca salta de nivel).
	for (const sel of BLOQUES) {
		await expect(page.locator(`${sel} h2`).first()).toBeVisible();
	}
	expect(errores).toEqual([]);
});

test('axe en los bloques nuevos', async ({ page }) => {
	await abrir(page);
	let b = new AxeBuilder({ page }).withTags(WCAG);
	for (const sel of BLOQUES) {
		b = b.include(sel);
	}
	const { violations } = await b.analyze();
	expect(
		violations.map(
			(v) =>
				`${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`
		)
	).toEqual([]);
});

test('enlaces de los bloques nuevos: 200 y no 404', async ({
	page,
	request,
}) => {
	await abrir(page);
	const urls = new Set();
	for (const sel of BLOQUES) {
		for (const href of await page
			.locator(`${sel} a[href]`)
			.evaluateAll((as) => as.map((a) => a.href))) {
			if (href.startsWith(page.url().split('/').slice(0, 3).join('/'))) {
				urls.add(href.split('#')[0]);
			}
		}
	}
	expect(urls.size).toBeGreaterThan(3);
	for (const u of urls) {
		const res = await request.get(u, { timeout: 150000 });
		expect(res.status(), u).toBe(200);
	}
});

test('selector de provincia: lleva al listado con ?entrega=', async ({
	page,
}) => {
	await abrir(page);
	const sel = page.locator('#islabeya-prov-sel');
	await sel.selectOption({ index: 1 });
	const valor = await sel.inputValue();
	await page.locator('.islabeya-prov__btn').click();
	await expect(page).toHaveURL(new RegExp(`entrega=${valor}`));
	await expect(page.locator('#islabeya-entrega')).toHaveValue(valor);
});

test.describe('sin JS', () => {
	test.use({ javaScriptEnabled: false });
	test('el selector funciona como formulario GET', async ({ page }) => {
		await page.goto('/');
		const valor = await page
			.locator('#islabeya-prov-sel option')
			.nth(1)
			.getAttribute('value');
		await page.locator('#islabeya-prov-sel').selectOption(valor);
		await page.locator('.islabeya-prov__btn').click();
		await expect(page).toHaveURL(new RegExp(`entrega=${valor}`));
	});
});
