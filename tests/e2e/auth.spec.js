import { test, expect } from '@playwright/test';
import { PASSWORD, VERIFIED_USER, login } from './users.js';

test( 'login page loads without server errors', async ( { page } ) => {
	const serverErrors = [];
	page.on( 'response', ( response ) => {
		if ( response.status() >= 500 ) {
			serverErrors.push( `${ response.status() } ${ response.url() }` );
		}
	} );

	const response = await page.goto( '/' );

	expect( response.status() ).toBe( 200 );
	await expect( page ).toHaveURL( /\/login$/ );
	await expect( page ).toHaveTitle( /Fotobook/i );
	expect( serverErrors ).toEqual( [] );
} );

// Through the browser (not the `request` fixture): only Chromium uses the local.fotobook.com → stack IP mapping.
test( 'health endpoint is up', async ( { page } ) => {
	const response = await page.goto( '/up' );

	expect( response.status() ).toBe( 200 );
} );

test( 'a new photographer registers and is asked to verify the email', async ( { page }, testInfo ) => {
	await page.goto( '/register' );
	await page.getByLabel( 'Name' ).fill( 'E2E Newcomer' );
	await page.getByLabel( 'Email' ).fill( `new-${ testInfo.project.name }@e2e.test` );
	await page.getByLabel( 'Password', { exact: true } ).fill( PASSWORD );
	await page.getByLabel( 'Confirm Password' ).fill( PASSWORD );
	await page.getByLabel( 'I accept the' ).check();
	await page.getByLabel( /^I am at least \d+ years old$/ ).check();
	await page.getByRole( 'button', { name: 'Register' } ).click();

	await expect( page ).toHaveURL( /\/email\/verify$/ );
	await expect( page.getByRole( 'heading', { name: 'Check your inbox' } ) ).toBeVisible();

	// Unverified accounts cannot get past the notice.
	await page.goto( '/dashboard' );
	await expect( page ).toHaveURL( /\/email\/verify$/ );
} );

test( 'a verified photographer logs in and is asked to connect Google', async ( { page } ) => {
	await login( page, VERIFIED_USER );

	await expect( page ).toHaveURL( /\/google\/connect$/ );
	await expect( page.getByRole( 'heading', { name: 'Connect Your Google Account' } ) ).toBeVisible();
} );

test( 'a wrong password does not log in', async ( { page } ) => {
	await page.goto( '/login' );
	await page.getByLabel( 'Email' ).fill( VERIFIED_USER );
	await page.getByLabel( 'Password' ).fill( 'not-the-password' );
	await page.getByRole( 'button', { name: 'Login' } ).click();

	await expect( page ).toHaveURL( /\/login$/ );
	await page.goto( '/dashboard' );
	await expect( page ).toHaveURL( /\/login$/ );
} );

test( 'forgot password answers the same for any email', async ( { page } ) => {
	await page.goto( '/login' );
	await page.getByRole( 'link', { name: 'Forgot your password?' } ).click();
	await page.getByLabel( 'Email' ).fill( 'nobody-here@e2e.test' );
	await page.getByRole( 'button', { name: 'Send reset link' } ).click();

	await expect( page.getByRole( 'status' ) ).toContainText( 'If an account exists for that email' );
} );

test( 'an unknown public gallery is a 404, not an error page', async ( { page } ) => {
	const response = await page.goto( '/gallery/no-such-gallery-e2e' );

	expect( response.status() ).toBe( 404 );
} );
