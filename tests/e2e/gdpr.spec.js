import { test, expect } from '@playwright/test';

// A fresh visitor: no consent cookie from global-setup.js.
test.use( { storageState: { cookies: [], origins: [] } } );

test( 'a new visitor sees the cookie banner and can reject everything', async ( { page } ) => {
	await page.goto( '/login' );
	const banner = page.locator( '[data-gdpr-banner]' );

	await expect( banner ).toBeVisible();
	await expect( banner.getByRole( 'button', { name: 'Reject all' } ) ).toBeVisible();
	await expect( banner.getByRole( 'button', { name: 'Accept all' } ) ).toBeVisible();

	await banner.getByRole( 'button', { name: 'Reject all' } ).click();
	await expect( banner ).toBeHidden();
	await page.waitForFunction( 'document.cookie.includes("gdpr_consent=")' );
	expect( await page.evaluate( () => window.gdprConsent.has( 'image_cache' ) ) ).toBe( false );
	expect( await page.evaluate( () => window.gdprConsent.has( 'google_images' ) ) ).toBe( true );

	await page.reload();
	await expect( banner ).toBeHidden();
} );

test( 'the cookie policy lists the Google image service', async ( { page } ) => {
	await page.goto( '/legal/cookies' );

	await expect( page.getByRole( 'heading', { name: 'Cookie Policy' } ) ).toBeVisible();
	await expect( page.getByText( 'lh3.googleusercontent.com' ).first() ).toBeVisible();
} );

test( 'the cookie settings link in the footer reopens the choices', async ( { page } ) => {
	await page.goto( '/login' );
	await page.locator( '[data-gdpr-banner]' ).getByRole( 'button', { name: 'Accept all' } ).click();

	await page.getByRole( 'button', { name: 'Cookie settings' } ).first().click();

	await expect( page.getByRole( 'dialog' ) ).toBeVisible();
} );
