import js from '@eslint/js';
import globals from 'globals';

// Lints our browser code (web/resources/js and web/public/js, plain scripts and ES modules bundled by Vite) and the
// CI/E2E scripts. Modelled on Medical's config; the rules are the family's standard (blazing-sun-ecosystem skill).
export default [
	{ ignores: [ 'node_modules/', 'playwright-report/', 'test-results/', 'web/vendor/', 'web/node_modules/', 'web/public/build/', 'desktop/', '.graphify/' ] },
	js.configs.recommended,
	{
		files: [ 'web/resources/js/**/*.js', 'web/public/js/**/*.js' ],
		// ImageCacheService comes from web/public/js/image-cache-service.js, loaded as a plain script before the bundle.
		languageOptions: { ecmaVersion: 'latest', sourceType: 'module', globals: { ...globals.browser, ImageCacheService: 'readonly' } },
		rules: { eqeqeq: 'error', 'prefer-const': 'error', 'no-var': 'error' },
	},
	{
		files: [ 'tests/**', 'scripts/**', '*.config.js', 'web/vite.config.js' ],
		languageOptions: { sourceType: 'module', globals: { ...globals.node } },
	},
	{
		// Playwright specs also run callbacks inside the page (page.evaluate).
		files: [ 'tests/e2e/**' ],
		languageOptions: { globals: { ...globals.browser } },
	},
];
