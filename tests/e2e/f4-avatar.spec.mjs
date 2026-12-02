/**
 * F4: foto de perfil (T055; RF-220.CA1, P-059 y P-060): subida válida con cambio del avatar en la cabecera, los 4 errores
 * del contrato con sus textos, quitar la foto, formulario sin JS y axe. Usuarios temporales (WP-CLI).
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';

const PHP =
	process.env.ISLABEYA_PHP ||
	'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const wp = (...args) =>
	execFileSync(
		PHP,
		[
			process.env.ISLABEYA_WPCLI || 'C:/laragon2/bin/wp-cli/wp-cli.phar',
			`--path=${process.env.ISLABEYA_PATH || 'C:/laragon2/www/islabeya-ref'}`,
			...args,
		],
		{ encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }
	).trim();
const ultimo = (texto) => texto.split('\n').pop().trim();

test.describe.configure({ mode: 'serial', timeout: 360000 });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const CLAVE = 'Prueba123x';
const sufijo = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
const CORREO = `avatar-${sufijo}@example.test`;
const CAPTURAS = process.env.ISLABEYA_CAPTURAS || '';
const FOTO = 'tests/fixtures/foto-con-exif.jpg';
const CORRUPTA = 'tests/fixtures/foto-corrupta.png';
const TEXTOS = {
	tipo: 'Elige una imagen JPG, PNG o WebP.',
	grande: 'La imagen supera 5 MB.',
	proceso: 'No pudimos guardar la imagen. Inténtalo con otra.',
};
let usuario = '';

test.beforeAll(() => {
	usuario = ultimo(
		wp('user', 'create', `avatar-${sufijo}`, CORREO, '--role=customer', `--user_pass=${CLAVE}`, '--first_name=Ana', '--last_name=Prueba', '--porcelain')
	);
});

test.afterAll(() => {
	try {
		wp('user', 'delete', usuario, '--yes'); // Borra también el adjunto (delete_user). WP-CLI sale con error si Mailpit está apagado.
	} catch {
		/* ya borrado */
	}
});

async function entrar(page) {
	await page.goto('/mi-cuenta/');
	await page.fill('input[name="username"]', CORREO);
	await page.fill('input[name="password"]', CLAVE);
	await page.locator('form button[type="submit"]').first().click();
	await page.waitForURL((u) => !u.pathname.startsWith('/mi-cuenta'), { timeout: 150000 }).catch(() => {});
	await page.goto('/mi-cuenta/');
}

async function captura(page, nombre) {
	if (CAPTURAS) {
		mkdirSync(CAPTURAS, { recursive: true });
		await page.screenshot({ path: `${CAPTURAS}/ca-${nombre}.png`, fullPage: true });
	}
}

test('subir una foto válida cambia el avatar de la cabecera, y los 4 errores del contrato', async ({ page }) => {
	await entrar(page);
	const foto = page.locator('[data-photo]');
	await expect(foto.locator('[data-photo-submit]')).toBeHidden(); // Con JS se sube al elegir el archivo.

	// Error: tipo (el contenido no es una imagen aunque se llame .jpg).
	await foto.locator('[data-photo-file]').setInputFiles({ name: 'falsa.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('<?php echo 1;') });
	await expect(foto.locator('[data-photo-error]')).toHaveText(TEXTOS.tipo);
	await expect(foto.locator('[data-photo-error]')).toHaveAttribute('role', 'alert');
	// Error: demasiado grande.
	await foto.locator('[data-photo-file]').setInputFiles({ name: 'grande.jpg', mimeType: 'image/jpeg', buffer: Buffer.alloc(5 * 1024 * 1024 + 1) });
	await expect(foto.locator('[data-photo-error]')).toHaveText(TEXTOS.grande);
	// Error: imagen dañada.
	await foto.locator('[data-photo-file]').setInputFiles(CORRUPTA);
	await expect(foto.locator('[data-photo-error]')).toHaveText(TEXTOS.proceso);
	await captura(page, 'error');
	// Error: sin permiso (nonce o destino que no son de esta persona), directo al contrato.
	const prohibido = await page.evaluate(async () => {
		const data = new FormData();
		data.append('action', 'islabeya_upload_image');
		data.append('nonce', 'xxxxxxxxxx');
		data.append('target', 'avatar');
		const r = await fetch('/wp-admin/admin-ajax.php', { method: 'POST', body: data });
		return [r.status, (await r.json()).data.message];
	});
	expect(prohibido).toEqual([403, 'No tienes permiso para cambiar esta imagen.']);

	// Foto válida: el avatar nuevo sale en la cabecera y se queda al recargar.
	await foto.locator('[data-photo-file]').setInputFiles(FOTO);
	await expect(foto.locator('[data-photo-error]')).toBeHidden();
	await expect(page.locator('header .islabeya-avatar img').first()).toHaveAttribute('src', /islabeya-foto-.*\.webp/);
	await expect(page.locator('#islabeya-toast-region')).toContainText('Tu nueva foto de perfil');
	await expect(foto.locator('[data-photo-remove]')).toBeVisible();
	await captura(page, 'foto');
	await page.reload();
	await expect(page.locator('header .islabeya-avatar img').first()).toHaveAttribute('src', /islabeya-foto-.*\.webp/);
	const img = page.locator('[data-photo-preview] img');
	await expect(img).toHaveAttribute('width', '192');
	expect(await img.evaluate((el) => el.naturalWidth)).toBe(192);
	expect(ultimo(wp('user', 'meta', 'get', usuario, 'islabeya_avatar_id'))).toMatch(/^\d+$/);
});

test('axe en Datos personales con foto', async ({ page }) => {
	await entrar(page);
	await expect(page.locator('[data-photo-preview] img')).toBeVisible();
	const r = await new AxeBuilder({ page }).withTags(WCAG).analyze();
	expect(r.violations.map((v) => v.id)).toEqual([]);
});

test('quitar la foto vuelve a la inicial y borra la meta', async ({ page }) => {
	await entrar(page);
	await page.locator('[data-photo-remove] button').click();
	await expect(page.locator('[data-photo-preview] .islabeya-avatar__initial')).toHaveText('A');
	await expect(page.locator('[data-photo-remove]')).toBeHidden();
	expect(() => wp('user', 'meta', 'get', usuario, 'islabeya_avatar_id')).toThrow();
});

test('sin JS el formulario normal sube, avisa y también muestra los errores', async ({ browser }) => {
	const ctx = await browser.newContext({ javaScriptEnabled: false });
	const page = await ctx.newPage();
	await entrar(page);
	await page.locator('[data-photo-file]').setInputFiles({ name: 'falsa.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('<html></html>') });
	await page.locator('[data-photo-submit]').click();
	await expect(page.locator('[data-photo-error]')).toHaveText(TEXTOS.tipo);
	await page.locator('[data-photo-file]').setInputFiles(FOTO);
	await page.locator('[data-photo-submit]').click();
	await expect(page.locator('[data-account-saved]')).toContainText('Tu nueva foto de perfil');
	await expect(page.locator('[data-photo-preview] img')).toHaveAttribute('src', /islabeya-foto-.*\.webp/);
	await page.locator('[data-photo-remove] button').click();
	await expect(page.locator('[data-photo-preview] .islabeya-avatar__initial')).toHaveText('A');
	await ctx.close();
});
