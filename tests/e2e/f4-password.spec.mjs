/**
 * F4: la política de contraseñas del espejo JS da el mismo veredicto que PHP (P-051, D12).
 * Usa tests/fixtures/password-cases.json, el mismo que tests/php/password-policy.php.
 * Además comprueba la lista viva de requisitos en el registro.
 *
 * @see RF-218.CA2
 */
import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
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
let paginaId = '';

const CASOS = JSON.parse(
	readFileSync(
		new URL('../fixtures/password-cases.json', import.meta.url),
		'utf8'
	)
);

test.describe('f4 password', () => {
	// El sitio de referencia no tiene la página de registro: se crea una temporal con la plantilla del tema.
	test.beforeAll(() => {
		paginaId = wp(
			'post',
			'create',
			'--post_type=page',
			'--post_status=publish',
			'--post_title=Registro',
			'--post_name=registro',
			'--page_template=page-registro.php',
			'--porcelain'
		);
	});
	test.afterAll(() => {
		if (paginaId) {
			wp('post', 'delete', paginaId, '--force');
		}
	});

	test('JS y PHP dan el mismo veredicto en toda la batería', async ({
		page,
	}) => {
		await page.goto('/registro/');
		await page.waitForFunction(() => window.islabeyaPasswordPolicyFailed);
		const obtenidos = await page.evaluate(
			(casos) =>
				casos.map((c) =>
					window.islabeyaPasswordPolicyFailed(c.password)
				),
			CASOS
		);
		CASOS.forEach((c, i) => expect(obtenidos[i], c.nota).toEqual(c.failed));
	});

	test('la lista de requisitos del registro se actualiza al escribir', async ({
		page,
	}) => {
		await page.goto('/registro/');
		const campo = page.locator('#reg_password');
		await campo.fill('abc');
		await expect(page.locator('[data-password-rule="letter"]')).toHaveClass(
			/is-met/
		);
		await expect(
			page.locator('[data-password-rule="length"]')
		).not.toHaveClass(/is-met/);
		await expect(
			page.locator('[data-password-rule="number"]')
		).not.toHaveClass(/is-met/);
		await expect(page.locator('#password-feedback')).toContainText(
			'Aún falta'
		);
		await campo.fill('abcdefg1');
		await expect(page.locator('#password-feedback')).toHaveText(
			'La contraseña cumple los requisitos.'
		);
	});
});
