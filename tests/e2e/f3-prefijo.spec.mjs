/**
 * F3: selector de prefijo telefónico (T053, DV-16). P-055: teclado, lector de pantalla (roles y nombres
 * accesibles) y axe, con la lista cerrada y abierta, en escritorio y móvil.
 *
 * El componente aún no está en ninguna página (lo usará el checkout, T045). El test carga una página real del
 * sitio (así hay tokens y fuentes) y monta encima el HTML exacto de la plantilla, tal como lo pinta WordPress
 * (`wp eval`), con su JS y CSS servidos por el sitio. Así no hay que crear páginas de prueba en el tema.
 *
 * @see DV-16, RF-002
 */
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const WCAG = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const PHP =
	process.env.ISLABEYA_PHP ||
	'C:/laragon2/bin/php/php-8.2.35-Win32-vs16-x64/php.exe';
const WP = process.env.ISLABEYA_WP || 'C:/laragon2/bin/wp-cli/wp-cli.phar';
const WP_PATH = process.env.ISLABEYA_WP_PATH || 'C:/laragon2/www/islabeya-ref';

let montaje;

test.beforeAll(() => {
	const dir = mkdtempSync(join(tmpdir(), 'prefijo-'));
	const file = join(dir, 'montaje.php');
	writeFileSync(
		file,
		`<?php
ob_start();
get_template_part( 'template-parts/components/phone-prefix', null, array( 'id' => 'prueba-prefijo', 'name' => 'prueba_pais' ) );
$html = ob_get_clean();
$uri = get_template_directory_uri();
$scripts = wp_scripts()->registered['islabeya-select'];
$cfg = $scripts->extra['data'];
echo "@@" . wp_json_encode( array( 'html' => $html, 'cfg' => $cfg, 'js' => $scripts->src . '?v=' . $scripts->ver, 'css' => $uri . '/assets/css/isla-select.css?v=' . wp_styles()->registered['islabeya-select']->ver ) );
`
	);
	const salida = execFileSync(
		PHP,
		[WP, `--path=${WP_PATH}`, 'eval-file', file],
		{ encoding: 'utf8', timeout: 120000 }
	);
	montaje = JSON.parse(salida.slice(salida.indexOf('@@') + 2));
});

async function montar(page) {
	await page.goto('/');
	await page.evaluate((m) => {
		document.body.insertAdjacentHTML(
			'afterbegin',
			'<form id="prueba" style="position:relative;z-index:200;padding:16px;background:#fff"><button type="button" id="antes" style="min-width:44px;height:44px">Antes</button><div style="display:flex;gap:8px">' +
				m.html +
				'</div></form>'
		);
		const link = document.createElement('link');
		link.rel = 'stylesheet';
		link.href = m.css;
		document.head.append(link);
	}, montaje);
	// La configuración que WordPress inyecta con wp_localize_script ("var islabeyaSelect = {...};").
	await page.addScriptTag({
		content: montaje.cfg.replace(
			'var islabeyaSelect',
			'window.islabeyaSelect'
		),
	});
	await page.addScriptTag({ url: montaje.js });
	await expect(page.locator('#prueba .islabeya-select__btn')).toBeVisible();
}

const axe = async (page) =>
	(
		await new AxeBuilder({ page })
			.withTags(WCAG)
			.include('#prueba')
			.analyze()
	).violations.map((v) => v.id + ' ' + v.nodes.map((n) => n.target).join());

test('P-055: teclado, nombres accesibles y axe del selector de prefijo', async ({
	page,
}) => {
	await montar(page);
	const boton = page.getByRole('combobox', { name: /^Prefijo del país/ });
	const busqueda = page.locator('#prueba-prefijo-pop .islabeya-select__input');
	const lista = page.getByRole('listbox', { name: 'Prefijo del país' });

	await page.locator('#antes').focus();
	await page.keyboard.press('Tab');
	await expect(boton).toBeFocused();
	await expect(boton).toHaveAccessibleName(/Prefijo del país.*\+53/);
	await expect(
		page.locator('label[for="prueba-prefijo-button"]')
	).toHaveCount(1);
	expect(await axe(page)).toEqual([]);

	await page.keyboard.press('ArrowDown');
	await expect(boton).toHaveAttribute('aria-expanded', 'true');
	await expect(busqueda).toBeFocused();
	await expect(busqueda).toHaveAttribute('placeholder', 'Buscar…');
	expect(await axe(page)).toEqual([]);

	const activo = () => busqueda.getAttribute('aria-activedescendant');
	const antes = await activo();
	await page.keyboard.press('ArrowDown');
	const despues = await activo();
	expect(despues).not.toBe(antes);
	await expect(page.locator(`#${despues}`)).toHaveClass(/is-active/);
	await page.keyboard.press('ArrowUp');
	expect(await activo()).toBe(antes);
	await expect(lista).toBeVisible();

	// Escape cierra sin cambiar el valor y devuelve el foco al botón.
	await page.keyboard.press('Escape');
	await expect(boton).toHaveAttribute('aria-expanded', 'false');
	await expect(boton).toBeFocused();
	await expect(page.locator('#prueba-prefijo')).toHaveValue('CU');

	// Escribir "peru" filtra y deja Perú activo; Intro lo elige.
	await page.keyboard.press('ArrowDown');
	await page.keyboard.type('peru');
	await expect(page.locator('#prueba-prefijo-pop .islabeya-select__opt.is-active')).toContainText(
		'Perú'
	);
	await page.keyboard.press('Enter');
	await expect(boton).toBeFocused();
	await expect(boton).toHaveAttribute('aria-expanded', 'false');
	await expect(boton).toHaveAccessibleName(/\+51/);
	await expect(page.locator('#prueba-prefijo')).toHaveValue('PE');
	expect(await axe(page)).toEqual([]);

	// Un clic fuera cierra la lista.
	await page.keyboard.press('ArrowDown');
	await expect(boton).toHaveAttribute('aria-expanded', 'true');
	await page.locator('#antes').click();
	await expect(boton).toHaveAttribute('aria-expanded', 'false');
});
test('La lista no se sale de la pantalla', async ({ page }) => {
	await montar(page);
	await page.getByRole('combobox', { name: /^Prefijo del país/ }).click();
	const caja = await page.locator('#prueba-prefijo-pop').boundingBox();
	const ancho = page.viewportSize().width;
	expect(caja.x).toBeGreaterThanOrEqual(0);
	expect(caja.x + caja.width).toBeLessThanOrEqual(ancho);
});
