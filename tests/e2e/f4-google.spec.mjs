/**
 * F4: acceso con Google (T056; RF-217.CA3, DV-10, P-005, P-062). El flujo OAuth real no se prueba (no hay claves):
 * se comprueba el botón del tema, su estado según el plugin, que no hay «Apple» y el aviso de rol.
 * El plugin (Nextend Social Login) se desactiva un momento y se vuelve a activar.
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';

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

test.describe.configure({ mode: 'serial', timeout: 240000 });

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const BOTON = 'a.islabeya-auth__social';
const SHOTS = process.env.ISLABEYA_SHOTS;

// Decisión del aprobador (2026-12-01): Google queda fuera del lanzamiento. El sitio de referencia lo deja con el
// plugin inactivo; el botón solo existe con `define( 'ISLABEYA_GOOGLE_LOGIN', true )` en wp-config.php. Para probar el
// flujo completo: ISLABEYA_GOOGLE_LOGIN=1 con esa constante definida en el sitio.
const GOOGLE_ON = !!process.env.ISLABEYA_GOOGLE_LOGIN;

test.afterAll(() => {
	wp('plugin', 'deactivate', 'nextend-facebook-connect');
});

test('sin la constante de activación no hay botón de Google aunque el plugin esté activo', async ({
	page,
}) => {
	test.skip(GOOGLE_ON, 'Con ISLABEYA_GOOGLE_LOGIN el botón sí existe.');
	wp('plugin', 'activate', 'nextend-facebook-connect');
	await page.goto('/mi-cuenta/');
	await expect(page.locator(BOTON)).toHaveCount(0);
	await expect(page.getByText('Continuar con Google')).toHaveCount(0);
});

{
	const nombre = 'login';
	const ruta = '/mi-cuenta/';
	test(`con el plugin: botón de Google en el acceso, sin Apple`, async ({
		page,
	}, info) => {
		test.skip(!GOOGLE_ON, 'Google fuera del lanzamiento (ISLABEYA_GOOGLE_LOGIN).');
		wp('plugin', 'activate', 'nextend-facebook-connect');
		await page.goto(ruta);
		const boton = page.locator(BOTON);
		await expect(boton).toHaveText('Continuar con Google');
		// Sin JS es un enlace normal al flujo del plugin.
		await expect(boton).toHaveAttribute('href', /loginSocial=google/);
		await expect(page.getByText('Apple')).toHaveCount(0);
		// El plugin no suma su CSS ni su JS a la página (RA-9).
		await expect(
			page.locator('style#nsl-style, script#nsl-js')
		).toHaveCount(0);
		if (SHOTS) {
			await page.screenshot({
				path: `${SHOTS}/cg-${nombre}-${info.project.name}.png`,
			});
		}
		const axe = await new AxeBuilder({ page }).withTags(WCAG).analyze();
		expect(axe.violations).toEqual([]);
	});
}

// La REF solo pone «Continuar con Google» en el acceso (app.html), no en el registro.
test('el registro no lleva botón de Google ni Apple', async ({ page }) => {
	wp('plugin', 'activate', 'nextend-facebook-connect');
	await page.goto('/registro/');
	await expect(page.locator('#reg_email')).toBeVisible();
	await expect(page.locator(BOTON)).toHaveCount(0);
	await expect(page.getByText('Apple')).toHaveCount(0);
});

test('un administrador que llega por Google ve el aviso y sigue sin sesión (P-005)', async ({
	page,
}) => {
	await page.goto('/mi-cuenta/?google=rol');
	await expect(page.locator('.islabeya-auth__alert-title')).toHaveText(
		'Esta cuenta debe entrar con su correo y contraseña.'
	);
	await expect(page.locator('#login_email')).toBeVisible();
	const axe = await new AxeBuilder({ page }).withTags(WCAG).analyze();
	expect(axe.violations).toEqual([]);
});

test('sin el plugin no hay botón', async ({ page }) => {
	wp('plugin', 'deactivate', 'nextend-facebook-connect');
	for (const ruta of ['/mi-cuenta/', '/registro/']) {
		await page.goto(ruta);
		await expect(
			page.locator('.islabeya-auth__guest, #reg_email').first()
		).toBeVisible();
		await expect(page.locator(BOTON)).toHaveCount(0);
	}
});
