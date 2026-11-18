/**
 * ESLint del tema: configuración de WordPress, sintaxis ES2020 como máximo (RA-7)
 * y API comprobadas contra el objetivo de navegadores (RA-10, .browserslistrc).
 */
import wordpress from '@wordpress/eslint-plugin';
import compat from 'eslint-plugin-compat';

export default [
	{
		ignores: [ 'vendor/**', 'node_modules/**', 'docs/**', 'assets/**/*.min.js' ],
	},
	...[].concat( wordpress.configs[ 'flat/recommended' ] ?? wordpress.configs.recommended ?? [] ),
	compat.configs[ 'flat/recommended' ],
	{
		files: [ 'assets/js/**/*.js' ],
		languageOptions: {
			ecmaVersion: 2020,
			sourceType: 'script',
			globals: {
				window: 'readonly',
				document: 'readonly',
				jQuery: 'readonly',
				sessionStorage: 'readonly',
			},
		},
	},
];
