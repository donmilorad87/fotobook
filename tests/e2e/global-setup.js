import { mkdir, writeFile } from 'node:fs/promises';
import { chromium } from '@playwright/test';

const CONSENT_STATE = 'test-results/.consent-state.json';

/**
 * Accepts the cookie banner once and saves the browser state (only the server-signed consent cookie), so the other
 * specs are not covered by the banner. tests/e2e/gdpr.spec.js starts from a clean state to test the banner itself.
 */
export default async function globalSetup( config ) {
	const { baseURL, launchOptions, ignoreHTTPSErrors } = config.projects[ 0 ].use;
	await mkdir( 'test-results', { recursive: true } );
	const browser = await chromium.launch( launchOptions );
	const page = await browser.newPage( { baseURL, ignoreHTTPSErrors } );
	await page.goto( '/login' );
	await page.locator( '[data-gdpr-banner] [data-gdpr-action="accept_all"]' ).click();
	await page.waitForFunction( 'document.cookie.includes("gdpr_consent=")' ); // runs in the browser
	// Only the consent cookie: a shared session cookie would make every test share one login.
	const state = await page.context().storageState();
	state.cookies = state.cookies.filter( ( cookie ) => cookie.name === 'gdpr_consent' );
	state.origins = [];
	await writeFile( CONSENT_STATE, JSON.stringify( state ) );
	await browser.close();
}
