<?php
/**
 * What every test file uses: check(), render() and ways to read the output.
 */

// A warning or notice is a failure, not noise.
set_error_handler( function ( $level, $message, $file, $line ) {
    if ( ! ( error_reporting() & $level ) ) {
        return true;
    }
    throw new ErrorException( $message, 0, $level, $file, $line );
} );

require __DIR__ . '/fakewp.php';

/**
 * Load the library as a plugin's Composer autoloader does. The package is
 * outside the default "site", so its assets are printed inline; a parent
 * directory of the package makes it enqueue them.
 */
function load_library( $abspath = '/no/such/site/' ) {
    defined( 'ABSPATH' ) || define( 'ABSPATH', $abspath );
    require_once dirname( __DIR__ ) . '/src/bootstrap.php';
}

function check( $what, $ok, $detail = null ) {
    echo ( $ok ? 'PASS ' : 'FAIL ' ) . $what;
    if ( ! $ok && null !== $detail ) {
        echo ' | got: ' . substr( preg_replace( '/\s+/', ' ', is_string( $detail ) ? $detail : (string) json_encode( $detail, JSON_INVALID_UTF8_SUBSTITUTE ) ), 0, 600 );
    }
    echo "\n";
}

function same( $what, $expected, $actual ) {
    check( $what, $expected === $actual, $actual );
}

/** What a callback prints. */
function output( callable $callback ) {
    ob_start();
    try {
        $callback();
    } finally {
        $output = ob_get_clean();
    }
    return $output;
}

/** What a hook prints; its callbacks are removed. */
function footer() {
    $output = output( fn() => do_action( 'admin_footer' ) );
    unset( $GLOBALS['hooks']['admin_footer'] );
    return $output;
}

/**
 * Render one field.
 *
 * @param string $class Class name without the namespace.
 * @param array  $args
 * @return Rendered
 */
function render( $class, array $args = [] ) {
    unset( $GLOBALS['hooks']['admin_footer'] );
    $class = 'AllegedWizard\\WPAdminOptions\\' . ( str_starts_with( $class, 'Options' ) ? 'Structure\\' : 'Fields\\' ) . $class;
    $html  = output( fn() => new $class( $args ) );
    return new Rendered( $html, footer() );
}

/** The output of a field, read the way a browser reads it. */
class Rendered {
    public $html;
    public $footer;
    public $page;

    public function __construct( $html, $footer ) {
        $this->html   = $html;
        $this->footer = $footer;
        // Rows only exist inside a table.
        $body = preg_match( '/^\s*<tr/', $html ) ? "<table>$html</table>" : $html;
        $this->page = Dom\HTMLDocument::createFromString( "<!DOCTYPE html><body>$body$footer<p id=\"end-of-page\"></p></body>", LIBXML_NOERROR );
    }

    /** Elements matching a CSS selector. */
    public function all( $selector ) {
        return iterator_to_array( $this->page->querySelectorAll( $selector ) );
    }

    public function one( $selector ) {
        return $this->page->querySelector( $selector );
    }

    public function has( $selector ) {
        return null !== $this->one( $selector );
    }

    /** An attribute of the first match, or null. */
    public function attr( $selector, $name ) {
        return $this->one( $selector )?->getAttribute( $name );
    }

    /** Text of the first match, spaces collapsed. */
    public function text( $selector ) {
        $element = $this->one( $selector );
        return $element ? trim( preg_replace( '/\s+/', ' ', $element->textContent ) ) : null;
    }

    /** The object passed to WPAdminOptions.{$name}(), decoded. */
    public function js( $name ) {
        foreach ( $this->all( 'script' ) as $script ) {
            if ( preg_match( '/WPAdminOptions\.' . $name . '\((.*)\);/', $script->textContent, $match ) ) {
                return json_decode( $match[1], true );
            }
        }
        return null;
    }

    /** Values of the selected options of a select. */
    public function selected( $selector = 'select' ) {
        return array_map( fn( $option ) => $option->getAttribute( 'value' ), $this->all( "$selector option[selected]" ) );
    }
}
