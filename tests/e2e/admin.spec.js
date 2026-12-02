import { test, expect } from '@playwright/test';
import { stackEnv } from '../../playwright.config.js';
import { CONNECTED_USER } from './users.js';

test( 'the admin portal sends guests to its own login', async ( { page } ) => {
	await page.goto( '/adminportal' );

	await expect( page ).toHaveURL( /\/adminportal\/login$/ );
	await expect( page.getByLabel( 'Username' ) ).toBeVisible();
} );

// One login per project: the admin login is rate limited (5 per minute).
test( 'the admin signs in, browses users and transactions, and signs out', async ( { page } ) => {
	await page.goto( '/adminportal/login' );
	await page.getByLabel( 'Username' ).fill( stackEnv( 'ADMIN_USERNAME' ) );
	await page.getByLabel( 'Password' ).fill( stackEnv( 'ADMIN_PASSWORD' ) );
	await page.getByRole( 'button', { name: 'Sign in to admin' } ).click();

	await expect( page.getByRole( 'heading', { level: 1, name: 'Users' } ) ).toBeVisible();
	await expect( page.getByText( 'Registered users' ) ).toBeVisible();
	await expect( page.getByText( 'Money received (after refunds)' ) ).toBeVisible();

	const userRow = page.getByRole( 'row' ).filter( { hasText: CONNECTED_USER } );
	await userRow.getByRole( 'link', { name: 'Galleries and orders' } ).click();
	await expect( page.getByRole( 'heading', { name: /^Galleries \(\d+\)$/ } ) ).toBeVisible();
	await expect( page.getByRole( 'heading', { name: /^Orders \(\d+\)$/ } ) ).toBeVisible();
	await expect( page.getByRole( 'cell', { name: '54.00 EUR' } ) ).toBeVisible();

	await page.getByRole( 'link', { name: 'Transactions' } ).click();
	await expect( page.getByRole( 'heading', { level: 1, name: 'Transactions' } ) ).toBeVisible();
	await expect( page.getByRole( 'link', { name: CONNECTED_USER } ).first() ).toBeVisible();

	await page.getByRole( 'button', { name: 'Log out' } ).click();
	await expect( page ).toHaveURL( /\/adminportal\/login$/ );
	await page.goto( '/adminportal/transactions' );
	await expect( page ).toHaveURL( /\/adminportal\/login$/ );
} );
