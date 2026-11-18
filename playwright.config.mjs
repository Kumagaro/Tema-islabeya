/**
 * Playwright: pruebas de extremo a extremo y de accesibilidad contra el sitio de referencia local (DT-22).
 * Usa Edge instalado en el equipo (channel msedge); Firefox y WebKit se añaden con `npx playwright install` cuando haga falta.
 */
import { defineConfig } from '@playwright/test';

export default defineConfig( {
	testDir: 'tests/e2e',
	timeout: 180000,
	expect: { timeout: 30000 },
	reporter: 'list',
	use: {
		baseURL: process.env.ISLABEYA_URL || 'http://islabeya-ref.test',
		channel: 'msedge',
		navigationTimeout: 150000,
	},
	projects: [
		{ name: 'escritorio', use: { viewport: { width: 1440, height: 900 } } },
		{ name: 'movil', use: { viewport: { width: 375, height: 812 }, isMobile: true, hasTouch: true } },
	],
} );
