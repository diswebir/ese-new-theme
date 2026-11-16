<?php
/**
 * Demo-import runner for the Phase G pytest suite.
 *
 * Runs sanirma_import_demo_content() in a given mode and prints the report
 * as a single JSON line on stdout (prefix REPORT:) so Python can assert on
 * the Persian labels and counts.
 *
 * Usage: run-php.sh tests/php/run-demo-import.php <mode>
 *   no_images  — fast import, skips thumbnails
 *   with_images — full import incl. media sideload
 *   reset      — full import with menu/widget/options reset
 */

defined( 'ABSPATH' ) || define( 'ABSPATH', '/home/z/my-project/sandbox/wp/' );
require '/home/z/my-project/sandbox/wp/wp-load.php';

$mode = isset( $argv[1] ) ? $argv[1] : 'no_images';

if ( ! function_exists( 'sanirma_import_demo_content' ) ) {
	echo 'REPORT:' . json_encode( array( 'fatal' => 'sanirma_import_demo_content missing' ) );
	exit( 1 );
}

switch ( $mode ) {
	case 'with_images':
		$report = sanirma_import_demo_content( true, false );
		break;
	case 'reset':
		$report = sanirma_import_demo_content( true, true );
		break;
	default:
		$report = sanirma_import_demo_content( false, false );
}

echo 'REPORT:' . json_encode( $report, JSON_UNESCAPED_UNICODE );
