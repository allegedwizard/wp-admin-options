<?php
/**
 * Runs every tests/test-*.php in its own PHP process and reports the result.
 *
 *     php tests/run.php              all files
 *     php tests/run.php escaping     only files whose name contains "escaping"
 *
 * The fields are rendered against a small stand-in for WordPress (fakewp.php),
 * so no site, database or network is needed. PHP 8.4 or newer runs the tests
 * (they read the output with its HTML parser); the library itself needs less.
 * The JavaScript checks need node and are skipped without it.
 *
 * Exit code: 0 when everything passed, 1 otherwise.
 */

// Not over the web: the package is served from inside plugins.
if ( 'cli' !== PHP_SAPI ) {
    exit;
}

if ( ! class_exists( 'Dom\HTMLDocument' ) ) {
    fwrite( STDERR, "The tests need PHP 8.4 or newer with the dom extension.\n" );
    exit( 1 );
}

// Child process: run one file, then say so. A test that ends early never
// prints the last line and so fails.
if ( '--file' === ( $argv[1] ?? '' ) ) {
    require __DIR__ . '/bootstrap.php';
    require $argv[2];
    echo "END OF FILE\n";
    exit( 0 );
}

$filter = (string) ( $argv[1] ?? '' );
$start  = microtime( true );
$passed = 0;
$failed = 0;
$files  = 0;

foreach ( glob( __DIR__ . '/test-*.php' ) as $file ) {
    if ( '' !== $filter && false === strpos( basename( $file ), $filter ) ) {
        continue;
    }
    ++$files;

    $output = [];
    $process = proc_open(
        [ PHP_BINARY, '-d', 'display_errors=1', '-d', 'log_errors=0', '-d', 'memory_limit=512M', __FILE__, '--file', $file ],
        [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'redirect', 1 ] ],
        $pipes
    );
    fclose( $pipes[0] );
    $output = explode( "\n", str_replace( "\r", '', stream_get_contents( $pipes[1] ) ) );
    fclose( $pipes[1] );
    $code = proc_close( $process );

    $passes   = count( preg_grep( '/^PASS /', $output ) );
    $failures = preg_grep( '/^FAIL /', $output );

    if ( 0 !== $code || ! in_array( 'END OF FILE', $output, true ) ) {
        $rest       = array_values( array_filter( $output, fn( $line ) => ! preg_match( '/^PASS /', $line ) && '' !== trim( $line ) ) );
        $failures[] = 'FAIL stopped before the end of the file: ' . substr( implode( "\n      ", array_slice( $rest, 0, 8 ) ), 0, 1500 );
    } elseif ( 0 === $passes + count( $failures ) ) {
        $failures[] = 'FAIL the file checked nothing';
    }

    $passed += $passes;
    $failed += count( $failures );

    printf( "%-28s %3d passed, %d failed\n", basename( $file ), $passes, count( $failures ) );
    foreach ( array_merge( $failures, preg_grep( '/^SKIP /', $output ) ) as $line ) {
        echo '    ' . $line . "\n";
    }
}

if ( 0 === $files ) {
    echo "No test files match.\n";
    exit( 1 );
}

printf( "\n%s %d passed, %d failed in %d files, %.1f seconds.\n", $failed ? 'FAILED.' : 'OK.', $passed, $failed, $files, microtime( true ) - $start );
exit( $failed ? 1 : 0 );
