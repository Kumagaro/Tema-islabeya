/**
 * F2: campaña de Black Friday en el carrusel de la portada y entorno nuevo (imágenes incluidas en el tema).
 * Cambia ajustes del sitio de referencia con WP-CLI (ISLABEYA_PHP, ISLABEYA_WPCLI, ISLABEYA_WP_PATH) y los restaura.
 * Ejecutar con --workers=1.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const PHP =
	process.env.ISLABEYA_PHP ||
	'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WPCLI =
	process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const WP_PATH = process.env.ISLABEYA_WP_PATH || 'C:/laragon2/www/islabeya-ref';
const LIMPIO = path.join(
	path.dirname(fileURLToPath(import.meta.url)),
	'../../docs/herramientas/datos-ref/entorno-limpio.php'
);
const wp = (...args) =>
	execFileSync(PHP, [WPCLI, `--path=${WP_PATH}`, ...args], {
		encoding: 'utf8',
	}).trim();
const vencer = () =>
	wp(
		'theme',
		'mod',
		'set',
		'islabeya_home_campaign_end',
		'2020-01-01 00:00:00'
	);
// El fin por defecto ya pasó: la campaña «activa» se prueba con una fecha futura.
const restaurar = () =>
	wp(
		'theme',
		'mod',
		'set',
		'islabeya_home_campaign_end',
		'2036-12-31 23:59:59'
	);

const SLIDES = '.islabeya-hero__slide--camp';
const ALT = [/combustión.*15 %/, /eléctricas.*10 %/, /solares.*5 %/];
const SLUGS = ['combustion', 'electricas', 'kits-solares'];

async function abrir(page) {
	await page.goto('/');
	await expect(page.locator('html')).not.toHaveClass(/islabeya-loading/);
}

// Fuerza la carga de las imágenes perezosas y devuelve las que no cargaron.
async function imagenesRotas(page, selector) {
	return page.evaluate(async (sel) => {
		const imgs = [...document.querySelectorAll(sel)];
		imgs.forEach((i) => {
			i.loading = 'eager';
		});
		await Promise.all(imgs.map((i) => i.decode().catch(() => {})));
		return imgs
			.filter((i) => !i.naturalWidth)
			.map((i) => i.currentSrc || i.src);
	}, selector);
}

test.describe.configure({ mode: 'serial' });
test.beforeAll(restaurar);
test.afterAll(() =>
	wp('theme', 'mod', 'remove', 'islabeya_home_campaign_end')
);

test.describe('campaña activa', () => {
	const terms = [];
	test.beforeAll(() => {
		// Destinos por slug: se crean las categorías (el sitio de referencia no las tiene).
		for (const slug of SLUGS) {
			terms.push(
				wp(
					'term',
					'create',
					'product_cat',
					slug,
					`--slug=${slug}`,
					'--porcelain'
				)
			);
		}
	});
	test.afterAll(() => {
		terms.forEach((id) => wp('term', 'delete', 'product_cat', id));
	});

	test('tres diapositivas con picture, destino, alternativo y carga', async ({
		page,
	}, info) => {
		await abrir(page);
		const slides = page.locator(SLIDES);
		await expect(slides).toHaveCount(3);
		await expect(
			page.locator('.islabeya-hero__slide[data-fallback]')
		).toHaveCount(3);
		await expect(
			page.locator('.islabeya-hero__slide:not([hidden])')
		).toHaveCount(3);
		for (let i = 0; i < 3; i++) {
			const s = slides.nth(i);
			await expect(
				s.locator('picture source[media="(max-width: 699px)"]')
			).toHaveCount(1);
			await expect(s.locator('picture img')).toHaveAttribute(
				'alt',
				ALT[i]
			);
			await expect(s.locator('picture img')).toHaveAttribute(
				'width',
				'1920'
			);
			await expect(s.locator('picture img')).toHaveAttribute(
				'height',
				'600'
			);
			await expect(s.locator('a').first()).toHaveAttribute(
				'href',
				new RegExp(`/${SLUGS[i]}/$`)
			);
			await expect(s.locator('picture img')).toHaveAttribute(
				'loading',
				i ? 'lazy' : 'eager'
			);
		}
		await expect(slides.first().locator('img')).toHaveAttribute(
			'fetchpriority',
			'high'
		);
		await expect(page.locator('h1')).toHaveCount(1);
		expect(await imagenesRotas(page, `${SLIDES} img`)).toEqual([]);
		// Móvil: se carga la cuadrada; escritorio: la apaisada.
		const src = await slides
			.first()
			.locator('img')
			.evaluate((i) => i.currentSrc);
		expect(src).toContain(
			info.project.name === 'movil' ? 'movil.webp' : 'escritorio.webp'
		);
		const box = await slides.first().boundingBox();
		expect(box.width / box.height).toBeCloseTo(
			info.project.name === 'movil' ? 1 : 3.2,
			1
		);
	});

	test('axe y sin desbordamiento', async ({ page }, info) => {
		await abrir(page);
		const { violations } = await new AxeBuilder({ page })
			.withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'])
			.include('.islabeya-hero')
			.analyze();
		expect(violations.map((v) => v.id)).toEqual([]);
		if ('movil' === info.project.name) {
			for (const width of [375, 320]) {
				await page.setViewportSize({ width, height: 800 });
				expect(
					await page.evaluate(
						() => document.documentElement.scrollWidth - innerWidth
					)
				).toBeLessThanOrEqual(0);
			}
		}
	});

	test('avanza solo y los puntos cambian de diapositiva', async ({
		page,
	}) => {
		await abrir(page);
		await expect(page.locator('.islabeya-hero__dot')).toHaveCount(3);
		await page.locator('.islabeya-hero__dot').nth(2).click();
		await expect(
			page.locator('.islabeya-hero__dot').nth(2)
		).toHaveAttribute('aria-current', 'true');
		await expect
			.poll(() =>
				page
					.locator('.islabeya-hero__track')
					.evaluate((t) => Math.round(t.scrollLeft / t.clientWidth))
			)
			.toBe(2);
	});

	test('data-ends vencido en el navegador retira la campaña y deja el carrusel normal', async ({
		page,
	}) => {
		await page.clock.install({
			time: new Date('2036-12-31T12:00:00-05:00'),
		});
		await abrir(page);
		await expect(page.locator(SLIDES)).toHaveCount(3);
		await page.clock.fastForward('24:00:00');
		await expect(page.locator(SLIDES)).toHaveCount(0);
		await expect(
			page.locator('.islabeya-hero__slide:not([hidden])')
		).toHaveCount(3);
		await expect(page.locator('.islabeya-hero__dot')).toHaveCount(3);
		await expect(
			page.locator('.islabeya-hero__dot').first()
		).toHaveAttribute('aria-label', 'Ver banner 1');
		await expect(page.locator('h1')).toHaveCount(1);
	});
});

test.describe('sin JavaScript', () => {
	test.use({ javaScriptEnabled: false });
	test('se ve la primera diapositiva de la campaña', async ({ page }) => {
		await page.goto('/');
		const img = page.locator(`${SLIDES} img`).first();
		await expect(img).toBeVisible();
		expect(
			await img.evaluate((i) => i.complete && i.naturalWidth > 0)
		).toBe(true);
		await expect(
			page.locator('.islabeya-hero__slide[data-fallback]').first()
		).toBeHidden();
	});
});

test.describe('campaña vencida', () => {
	test.beforeAll(vencer);
	test.afterAll(restaurar);
	test('el servidor pinta el carrusel normal', async ({ page }) => {
		await abrir(page);
		await expect(page.locator('.islabeya-hero--camp')).toHaveCount(0);
		await expect(page.locator(SLIDES)).toHaveCount(0);
		await expect(page.locator('.islabeya-hero__slide')).toHaveCount(3);
		await expect(page.locator('h1')).toHaveCount(1);
	});
});

test.describe('entorno nuevo (cero imágenes en el Personalizador)', () => {
	test.beforeAll(() => wp('eval-file', LIMPIO, 'instalar'));
	test.afterAll(() => {
		wp('eval-file', LIMPIO, 'quitar');
		restaurar();
	});

	for (const caso of ['con campaña', 'con campaña vencida']) {
		test(`portada ${caso}: imágenes del tema cargadas y sin 404`, async ({
			page,
		}) => {
			if (caso.endsWith('vencida')) {
				vencer();
			}
			const fallos = [];
			page.on('response', (r) => {
				if (
					'image' === r.request().resourceType() &&
					r.status() >= 400
				) {
					fallos.push(`${r.status()} ${r.url()}`);
				}
			});
			await abrir(page);
			await expect(page.locator(SLIDES)).toHaveCount(
				caso.endsWith('vencida') ? 0 : 3
			);
			expect(
				await imagenesRotas(
					page,
					'.islabeya-hero img, .islabeya-promos img, .islabeya-sol img, .islabeya-mq img'
				)
			).toEqual([]);
			// Los elementos de la portada con imagen existen (no desaparecen por falta de adjuntos).
			await expect(
				page.locator('.islabeya-promos__card img')
			).toHaveCount(2);
			await expect(page.locator('.islabeya-sol img')).toHaveCount(1);
			await expect(
				page.locator('.islabeya-mq__set').first().locator('img')
			).toHaveCount(5);
			if (caso.endsWith('vencida')) {
				await expect(
					page
						.locator(
							'.islabeya-hero__slide:not([hidden]) .islabeya-bn img'
						)
						.first()
				).toBeVisible();
			}
			await page.waitForLoadState('load');
			expect(fallos).toEqual([]);
		});
	}
});
