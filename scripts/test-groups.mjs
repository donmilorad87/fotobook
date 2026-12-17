#!/usr/bin/env node
// Test groups: run one group, several, or all, locally and in CI. Groups live in tests/groups.json.
//   node scripts/test-groups.mjs --list | --check | auth,orders | all [--kind=php] [--print=php]
// --print lists the files of one kind relative to that kind's directory (web/ for php, desktop/ for desktop), for CI.
import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { join, relative } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const ROOT = fileURLToPath( new URL( '..', import.meta.url ) );

// Where each kind's test files live (discovery for --check), the directory its runner works in, and the local command.
export const KINDS = {
	php: { dir: 'web/tests', suffix: 'Test.php', cwd: 'web', command: [ 'docker', 'exec', 'fotobook_app', 'php', 'artisan', 'test' ] },
	e2e: { dir: 'tests/e2e', suffix: '.spec.js', cwd: '.', command: [ 'npm', 'run', 'test:e2e', '--' ] },
	desktop: { dir: 'desktop/test', suffix: '_test.dart', cwd: 'desktop', command: [ 'flutter', 'test' ] },
	unit: { dir: 'tests/unit', suffix: '.test.mjs', cwd: '.', command: [ 'node', '--test' ] },
};

/** A simple glob: `*` matches any characters inside one path segment; everything else is literal. */
export function globToRegExp( pattern ) {
	const escaped = pattern.split( '*' ).map( ( part ) => part.replace( /[.+?^${}()|[\]\\]/g, '\\$&' ) );
	return new RegExp( `^${ escaped.join( '[^/]*' ) }$` );
}

/** "a,b" → ['a','b']; "all" or nothing → every group. Throws on an unknown group, naming the valid ones. */
export function selectGroups( manifest, spec ) {
	const valid = Object.keys( manifest.groups );
	const wanted = [ ...new Set( String( spec ?? '' ).split( ',' ).map( ( name ) => name.trim() ).filter( Boolean ) ) ];
	if ( wanted.length === 0 || wanted.includes( 'all' ) ) {
		return valid;
	}
	const unknown = wanted.find( ( name ) => !valid.includes( name ) );
	if ( unknown ) {
		throw new Error( `Unknown test group "${ unknown }". Valid groups: all, ${ valid.join( ', ' ) }` );
	}
	return wanted;
}

/** Repo-relative files of one kind in the given groups, matched against the discovered files, sorted. */
export function filesFor( manifest, groups, kind, discovered ) {
	const patterns = groups.flatMap( ( name ) => manifest.groups[ name ][ kind ] ?? [] ).map( globToRegExp );
	return discovered[ kind ].filter( ( file ) => patterns.some( ( regexp ) => regexp.test( file ) ) ).sort();
}

/** Problems with the manifest: bad names, unknown kinds, patterns matching nothing, test files in no group. */
export function checkManifest( manifest, discovered ) {
	const problems = [];
	const covered = new Set();
	for ( const [ name, group ] of Object.entries( manifest.groups ) ) {
		if ( !/^[a-z0-9]+(-[a-z0-9]+)*$/.test( name ) ) {
			problems.push( `Group "${ name }": name must be lower-case kebab-case` );
		}
		for ( const kind of Object.keys( group ).filter( ( key ) => key !== 'description' ) ) {
			if ( !KINDS[ kind ] ) {
				problems.push( `Group "${ name }": unknown kind "${ kind }"` );
				continue;
			}
			for ( const pattern of group[ kind ] ) {
				const matches = discovered[ kind ].filter( ( file ) => globToRegExp( pattern ).test( file ) );
				if ( matches.length === 0 ) {
					problems.push( `Group "${ name }": ${ kind } pattern "${ pattern }" matches no file` );
				}
				matches.forEach( ( file ) => covered.add( `${ kind }:${ file }` ) );
			}
		}
	}
	for ( const kind of Object.keys( KINDS ) ) {
		discovered[ kind ].filter( ( file ) => !covered.has( `${ kind }:${ file }` ) )
			.forEach( ( file ) => problems.push( `${ file } (${ kind }) is in no group` ) );
	}
	return problems;
}

export function parseArgs( argv ) {
	const options = { groups: null, kind: null, print: null, list: false, check: false };
	for ( const arg of argv ) {
		const [ flag, value ] = arg.split( '=', 2 );
		if ( flag === '--list' || flag === '--check' ) {
			options[ flag.slice( 2 ) ] = true;
		} else if ( flag === '--kind' || flag === '--print' ) {
			if ( !KINDS[ value ] ) {
				throw new Error( `Unknown kind "${ value }". Kinds: ${ Object.keys( KINDS ).join( ', ' ) }` );
			}
			options[ flag.slice( 2 ) ] = value;
		} else if ( arg.startsWith( '--' ) ) {
			throw new Error( `Unknown option ${ arg }` );
		} else {
			options.groups = arg;
		}
	}
	return options;
}

function discover() {
	const found = {};
	for ( const [ kind, { dir, suffix } ] of Object.entries( KINDS ) ) {
		const absolute = join( ROOT, dir );
		found[ kind ] = existsSync( absolute )
			? readdirSync( absolute, { recursive: true } ).filter( ( file ) => file.endsWith( suffix ) )
				.map( ( file ) => join( dir, file ) ).sort()
			: [];
	}
	return found;
}

function main( argv ) {
	const options = parseArgs( argv );
	const manifest = JSON.parse( readFileSync( join( ROOT, 'tests/groups.json' ), 'utf8' ) );
	const discovered = discover();
	if ( options.check ) {
		const problems = checkManifest( manifest, discovered );
		problems.forEach( ( problem ) => console.error( `✗ ${ problem }` ) );
		console.log( problems.length ? `${ problems.length } problem(s) in tests/groups.json` : 'tests/groups.json: every test file is in a group' );
		return problems.length ? 1 : 0;
	}
	if ( options.list ) {
		for ( const [ name, group ] of Object.entries( manifest.groups ) ) {
			const counts = Object.keys( KINDS ).map( ( kind ) => [ kind, filesFor( manifest, [ name ], kind, discovered ).length ] )
				.filter( ( [ , count ] ) => count ).map( ( [ kind, count ] ) => `${ kind } ${ count }` ).join( ', ' );
			console.log( `${ name.padEnd( 12 ) } ${ group.description } (${ counts })` );
		}
		return 0;
	}
	const groups = selectGroups( manifest, options.groups );
	const toCwd = ( kind, files ) => files.map( ( file ) => relative( KINDS[ kind ].cwd, file ) );
	if ( options.print ) {
		toCwd( options.print, filesFor( manifest, groups, options.print, discovered ) ).forEach( ( file ) => console.log( file ) );
		return 0;
	}
	let exitCode = 0;
	for ( const kind of options.kind ? [ options.kind ] : Object.keys( KINDS ) ) {
		const files = filesFor( manifest, groups, kind, discovered );
		if ( files.length === 0 ) {
			continue;
		}
		const [ command, ...args ] = KINDS[ kind ].command;
		console.log( `\n▶ ${ kind }: ${ files.length } file(s) — ${ groups.join( ', ' ) }` );
		const result = spawnSync( command, [ ...args, ...toCwd( kind, files ) ], { cwd: join( ROOT, KINDS[ kind ].cwd ), stdio: 'inherit' } );
		const code = result.error ? 127 : ( result.status ?? 1 );
		if ( result.error ) {
			console.error( `${ command }: ${ result.error.message }` );
		}
		exitCode ||= code;
	}
	return exitCode;
}

if ( process.argv[ 1 ] && import.meta.url === pathToFileURL( process.argv[ 1 ] ).href ) {
	try {
		process.exitCode = main( process.argv.slice( 2 ) );
	} catch ( error ) {
		console.error( error.message );
		process.exitCode = 2;
	}
}
