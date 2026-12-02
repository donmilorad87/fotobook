// Accounts created by scripts/e2e-seed.sh before every run.
export const PASSWORD = 'e2e-password';
export const VERIFIED_USER = 'photographer@e2e.test'; // verified email, Google not connected
export const CONNECTED_USER = 'connected@e2e.test'; // verified email, Google connected, one 54.00 EUR payment

export async function login( page, email ) {
	await page.goto( '/login' );
	await page.getByLabel( 'Email' ).fill( email );
	await page.getByLabel( 'Password' ).fill( PASSWORD );
	await page.getByRole( 'button', { name: 'Login' } ).click();
}
