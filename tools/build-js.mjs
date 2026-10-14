/**
 * Bundles and minifies the theme JavaScript with esbuild.
 *
 *   src/js/app.js    → assets/js/app.js    (front end, deferred)
 *   src/js/admin.js  → assets/js/admin.js  (post / term edit screens)
 *
 * The bundles are committed to the repository so the production server never
 * needs Node.js. Run with: npm run js   (or: node tools/build-js.mjs --watch)
 */

import * as esbuild from 'esbuild';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const watch = process.argv.includes( '--watch' );

const shared = {
	target: [ 'es2020' ],
	format: 'iife',
	minify: ! watch,
	sourcemap: watch ? 'inline' : false,
	bundle: true,
	logLevel: 'info',
	legalComments: 'none',
	banner: {
		js: '/* Erfan Sanat Pro — compiled bundle. Source: src/js. Do not edit directly. */',
	},
};

const entries = [
	{ in: join( root, 'src/js/app.js' ), out: join( root, 'assets/js/app.js' ) },
	{ in: join( root, 'src/js/admin.js' ), out: join( root, 'assets/js/admin.js' ) },
];

const main = async () => {
	if ( watch ) {
		const contexts = await Promise.all(
			entries.map( ( entry ) => esbuild.context( { ...shared, entryPoints: [ entry.in ], outfile: entry.out } ) )
		);

		await Promise.all( contexts.map( ( context ) => context.watch() ) );

		console.log( 'Watching src/js for changes…' );

		return;
	}

	await Promise.all(
		entries.map( ( entry ) => esbuild.build( { ...shared, entryPoints: [ entry.in ], outfile: entry.out } ) )
	);
};

main().catch( ( error ) => {
	console.error( error );
	process.exitCode = 1;
} );
