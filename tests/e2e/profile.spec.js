import { test, expect } from '@playwright/test';
import { stackEnv } from '../../playwright.config.js';
import { CONNECTED_USER, login } from './users.js';

test( 'the Transactions button on the profile opens a popup with the user\'s payments', async ( { page } ) => {
	// The whole Subscription block (and this button) only exists when pricing is switched on.
	test.skip( stackEnv( 'PRICING' ) !== 'true', 'PRICING is off in web/.env' );

	await login( page, CONNECTED_USER );
	await page.goto( '/profile' );

	const dialog = page.getByRole( 'dialog', { name: 'Your transactions' } );
	await expect( dialog ).toBeHidden();

	await page.getByRole( 'button', { name: 'Transactions' } ).click();
	await expect( dialog ).toBeVisible();
	await expect( dialog.getByRole( 'cell', { name: '54.00 EUR' } ) ).toBeVisible();

	await dialog.getByRole( 'button', { name: 'Close' } ).click();
	await expect( dialog ).toBeHidden();
} );
