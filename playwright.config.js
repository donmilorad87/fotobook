import { readFileSync } from 'node:fs';
import { defineConfig, devices } from '@playwright/test';

const isCI = Boolean( process.env.CI );
const HOST = 'local.fotobook.com';
// The Docker stack's nginx listens on BIND_IP (127.0.0.10 locally, see the root .env; 127.0.0.1 in GitHub Actions).
// Chromium resolves the site name there directly, so no hosts-file entry is needed.
const STACK_IP = process.env.E2E_STACK_IP || '127.0.0.10';

export default defineConfig( {
	testDir: 'tests/e2e',
	// Accepts the cookie banner once; every test starts with that consent cookie (tests/e2e/global-setup.js).
	globalSetup: './tests/e2e/global-setup.js',
	fullyParallel: true,
	forbidOnly: isCI,
	retries: isCI ? 1 : 0,
	reporter: isCI
		? [ [ 'github' ], [ 'list' ], [ 'html', { open: 'never', outputFolder: 'playwright-report' } ] ]
		: [ [ 'list' ] ],
	use: {
		baseURL: `https://${ HOST }`,
		ignoreHTTPSErrors: true, // local self-signed certificate
		launchOptions: { args: [ `--host-resolver-rules=MAP ${ HOST } ${ STACK_IP }` ] },
		storageState: 'test-results/.consent-state.json',
		trace: 'retain-on-failure',
		screenshot: 'only-on-failure',
	},
	projects: [
		{ name: 'desktop', use: { ...devices[ 'Desktop Chrome' ] } },
		{ name: 'mobile', use: { ...devices[ 'Pixel 7' ] } },
	],
} );

/**
 * A value from web/.env (the stack under test reads the same file), e.g. the admin portal credentials.
 */
export function stackEnv( name ) {
	const line = readFileSync( new URL( './web/.env', import.meta.url ), 'utf8' )
		.split( '\n' )
		.find( ( candidate ) => candidate.startsWith( `${ name }=` ) );
	if ( line === undefined ) {
		throw new Error( `${ name } is not set in web/.env` );
	}
	return line.slice( name.length + 1 ).trim().replace( /^"(.*)"$/, '$1' );
}
