import { test } from 'node:test';
import assert from 'node:assert/strict';
import { globToRegExp, selectGroups, filesFor, checkManifest, parseArgs } from '../../scripts/test-groups.mjs';

const manifest = {
	groups: {
		auth: { description: 'Login', php: [ 'web/tests/Feature/AuthTest.php' ], e2e: [ 'tests/e2e/auth.spec.js' ] },
		store: { description: 'Shop', php: [ 'web/tests/Feature/Store*Test.php', 'web/tests/Feature/AuthTest.php' ] },
	},
};
const discovered = {
	php: [ 'web/tests/Feature/AuthTest.php', 'web/tests/Feature/StoreCartTest.php', 'web/tests/Feature/StorePayTest.php' ],
	e2e: [ 'tests/e2e/auth.spec.js' ],
	desktop: [],
	unit: [],
};

test( 'a star matches inside one path segment only', () => {
	assert.ok( globToRegExp( 'web/tests/Store*Test.php' ).test( 'web/tests/StoreCartTest.php' ) );
	assert.ok( !globToRegExp( 'web/tests/*Test.php' ).test( 'web/tests/Sub/CartTest.php' ) );
	assert.ok( !globToRegExp( 'web/tests/a.php' ).test( 'web/tests/abphp' ), 'dots are literal' );
} );

test( 'groups expand from a comma list, all, and ignore blanks and repeats', () => {
	assert.deepEqual( selectGroups( manifest, 'store, auth,auth,' ), [ 'store', 'auth' ] );
	assert.deepEqual( selectGroups( manifest, 'all' ), [ 'auth', 'store' ] );
	assert.deepEqual( selectGroups( manifest, '' ), [ 'auth', 'store' ], 'nothing given = all' );
} );

test( 'an unknown group is an error that lists the valid ones', () => {
	assert.throws( () => selectGroups( manifest, 'auth,nope' ), /Unknown test group "nope".*auth, store/s );
} );

test( 'files of a kind are matched, de-duplicated and sorted', () => {
	assert.deepEqual( filesFor( manifest, [ 'store', 'auth' ], 'php', discovered ), discovered.php );
	assert.deepEqual( filesFor( manifest, [ 'store' ], 'e2e', discovered ), [], 'a group without that kind gives none' );
} );

test( 'check reports files in no group and patterns that match nothing', () => {
	const problems = checkManifest(
		{ groups: { ...manifest.groups, bad: { description: 'x', php: [ 'web/tests/Missing*Test.php' ] } } },
		{ ...discovered, unit: [ 'tests/unit/orphan.test.mjs' ] },
	);
	assert.deepEqual( problems, [
		'Group "bad": php pattern "web/tests/Missing*Test.php" matches no file',
		'tests/unit/orphan.test.mjs (unit) is in no group',
	] );
	assert.deepEqual( checkManifest( manifest, discovered ), [] );
} );

test( 'check rejects bad group names and unknown kinds', () => {
	const none = { php: [], e2e: [], desktop: [], unit: [] };
	const problems = checkManifest( { groups: { Bad_Name: { description: 'x', rust: [ 'a' ] } } }, none );
	assert.deepEqual( problems, [ 'Group "Bad_Name": name must be lower-case kebab-case', 'Group "Bad_Name": unknown kind "rust"' ] );
} );

test( 'arguments: groups, --kind, --print, --list, --check', () => {
	assert.deepEqual( parseArgs( [ 'auth,store', '--kind=php' ] ), { groups: 'auth,store', kind: 'php', print: null, list: false, check: false } );
	assert.deepEqual( parseArgs( [ 'all', '--print=e2e' ] ), { groups: 'all', kind: null, print: 'e2e', list: false, check: false } );
	assert.equal( parseArgs( [ '--list' ] ).list, true );
	assert.equal( parseArgs( [ '--check' ] ).check, true );
	assert.throws( () => parseArgs( [ '--kind=rust' ] ), /Unknown kind "rust"/ );
	assert.throws( () => parseArgs( [ '--wat' ] ), /Unknown option/ );
} );
