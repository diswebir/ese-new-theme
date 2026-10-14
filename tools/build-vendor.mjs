/**
 * Copies the third-party front-end assets into `assets/vendor` and
 * `assets/fonts` so the theme is self-hosted and works without a CDN.
 *
 * Run with: npm run vendor
 */

import { mkdir, copyFile, access, readFile, writeFile } from 'node:fs/promises';
import { constants } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join( dirname( fileURLToPath( import.meta.url ) ), '..' );

/**
 * Assert that a source file exists, with a helpful message when it does not.
 *
 * @param {string} path Absolute path.
 * @return {Promise<void>} Resolves when the file is readable.
 */
const requireFile = async ( path ) => {
	try {
		await access( path, constants.R_OK );
	} catch ( error ) {
		throw new Error( `Missing source file: ${ path }. Run "npm ci" first.` );
	}
};

/**
 * Copy one file, creating the destination directory when needed.
 *
 * @param {string} source      Source path.
 * @param {string} destination Destination path.
 */
const copy = async ( source, destination ) => {
	await requireFile( source );
	await mkdir( dirname( destination ), { recursive: true } );
	await copyFile( source, destination );

	const { size } = await import( 'node:fs/promises' ).then( ( fs ) => fs.stat( destination ) );

	console.log( `  ✓ ${ destination.replace( `${ root }/`, '' ) } (${ Math.round( size / 1024 ) } KB)` );
};

/**
 * Entry point.
 */
const main = async () => {
	console.log( 'Copying vendor assets…' );

	const swiperSources = [
		[ 'node_modules/swiper/swiper-bundle.min.css', 'assets/vendor/swiper/swiper.min.css' ],
		[ 'node_modules/swiper/swiper-bundle.min.js', 'assets/vendor/swiper/swiper.min.js' ],
	];

	for ( const [ source, destination ] of swiperSources ) {
		await copy( join( root, source ), join( root, destination ) );
	}

	const fontFiles = [
		'vazirmatn-arabic-wght-normal.woff2',
		'vazirmatn-latin-wght-normal.woff2',
		'vazirmatn-latin-ext-wght-normal.woff2',
	];

	for ( const font of fontFiles ) {
		await copy(
			join( root, `node_modules/@fontsource-variable/vazirmatn/files/${ font }` ),
			join( root, `assets/fonts/vazirmatn/${ font }` )
		);
	}

	// Record the license of the bundled font, as required by the OFL.
	const licensePath = join( root, 'node_modules/@fontsource-variable/vazirmatn/LICENSE' );

	await requireFile( licensePath );

	const license = await readFile( licensePath, 'utf8' );

	await writeFile(
		join( root, 'assets/fonts/vazirmatn/LICENSE.txt' ),
		`Vazirmatn (https://github.com/rastikerdar/vazirmatn)\n\n${ license }`,
		'utf8'
	);

	console.log( '  ✓ assets/fonts/vazirmatn/LICENSE.txt' );
	console.log( 'Vendor assets are up to date.' );
};

main().catch( ( error ) => {
	console.error( error.message );
	process.exitCode = 1;
} );
