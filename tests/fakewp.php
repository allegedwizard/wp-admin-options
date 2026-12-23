<?php
/**
 * A small stand-in for WordPress: the functions the library calls, behaving
 * the way WordPress does where it matters for the output.
 */

// ---------------------------------------------------------------- hooks

$GLOBALS['hooks'] = [];
$GLOBALS['did']   = [];

function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
    $GLOBALS['hooks'][ $hook ][ $priority ][] = $callback;
    return true;
}

function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
    return add_filter( $hook, $callback, $priority, $args );
}

function apply_filters( $hook, $value, ...$args ) {
    $callbacks = $GLOBALS['hooks'][ $hook ] ?? [];
    ksort( $callbacks );
    foreach ( array_merge( ...array_values( $callbacks ) ) as $callback ) {
        $value = $callback( $value, ...$args );
    }
    return $value;
}

function do_action( $hook, ...$args ) {
    $GLOBALS['did'][ $hook ] = ( $GLOBALS['did'][ $hook ] ?? 0 ) + 1;
    $callbacks = $GLOBALS['hooks'][ $hook ] ?? [];
    ksort( $callbacks );
    foreach ( array_merge( ...array_values( $callbacks ) ) as $callback ) {
        $callback( ...$args );
    }
}

function did_action( $hook ) {
    return $GLOBALS['did'][ $hook ] ?? 0;
}

// ----------------------------------------------------- escaping, helpers

/** esc_html() and esc_attr() return nothing for invalid UTF-8, and keep entities. */
function esc_html( $text ) {
    $text = (string) $text;
    return mb_check_encoding( $text, 'UTF-8' ) ? htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false ) : '';
}

function esc_attr( $text ) {
    return esc_html( $text );
}

function esc_textarea( $text ) {
    return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
    return str_replace( [ '&', "'" ], [ '&#038;', '&#039;' ], preg_replace( '/[^a-z0-9-~+_.?#=!&;,\/:%@$|*\'()\[\]]/i', '', (string) $url ) );
}

function wp_parse_args( $args, $defaults = [] ) {
    return array_merge( $defaults, (array) $args );
}

/** Repairs invalid UTF-8 where json_encode() returns false. */
function wp_json_encode( $data, $flags = 0, $depth = 512 ) {
    $json = json_encode( $data, $flags, $depth );
    return false === $json ? json_encode( $data, $flags | JSON_INVALID_UTF8_SUBSTITUTE, $depth ) : $json;
}

function untrailingslashit( $text ) {
    return rtrim( $text, '/\\' );
}

function wp_normalize_path( $path ) {
    return preg_replace( '|(?<=.)/+|', '/', str_replace( '\\', '/', $path ) );
}

function site_url( $path = '' ) {
    return 'https://example.test' . ( $path ? '/' . ltrim( $path, '/' ) : '' );
}

function home_url( $path = '' ) {
    return site_url( $path );
}

function admin_url( $path = '' ) {
    return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

// ------------------------------------------------------ scripts and styles

class FakeAssets {
    public $registered = [];
    public $enqueued   = [];
}

$GLOBALS['wp_scripts'] = new FakeAssets;
$GLOBALS['wp_styles']  = new FakeAssets;

function wp_scripts() {
    return $GLOBALS['wp_scripts'];
}

function wp_styles() {
    return $GLOBALS['wp_styles'];
}

function fake_register( $assets, $handle, $src, $deps, $ver ) {
    if ( ! isset( $assets->registered[ $handle ] ) ) {
        $assets->registered[ $handle ] = (object) compact( 'handle', 'src', 'deps', 'ver' );
    }
}

function wp_register_script( $handle, $src, $deps = [], $ver = false, $footer = false ) {
    fake_register( wp_scripts(), $handle, $src, $deps, $ver );
}

function wp_register_style( $handle, $src, $deps = [], $ver = false ) {
    fake_register( wp_styles(), $handle, $src, $deps, $ver );
}

function wp_deregister_script( $handle ) {
    unset( wp_scripts()->registered[ $handle ] );
}

function wp_deregister_style( $handle ) {
    unset( wp_styles()->registered[ $handle ] );
}

function wp_enqueue_script( $handle ) {
    wp_scripts()->enqueued[ $handle ] = ( wp_scripts()->enqueued[ $handle ] ?? 0 ) + 1;
}

function wp_enqueue_style( $handle ) {
    wp_styles()->enqueued[ $handle ] = ( wp_styles()->enqueued[ $handle ] ?? 0 ) + 1;
}

function wp_script_is( $handle, $list = 'enqueued' ) {
    return isset( wp_scripts()->$list[ $handle ] );
}

function wp_style_is( $handle, $list = 'enqueued' ) {
    return isset( wp_styles()->$list[ $handle ] );
}

function wp_enqueue_media() {
    wp_enqueue_script( 'media' );
}

/** False when the user switched syntax highlighting off. */
function wp_enqueue_code_editor( $args ) {
    $GLOBALS['code_editor'] = $args;
    return empty( $GLOBALS['no_code_editor'] ) ? [ 'codemirror' => $args['codemirror'] + [ 'mode' => $args['type'] ] ] : false;
}

function wp_editor( $content, $id ) {
    printf( '<textarea class="wp-editor-area" name="%s" id="%s">%s</textarea>', esc_attr( $id ), esc_attr( $id ), esc_textarea( $content ) );
}

// ---------------------------------------------------------------- content

class WP_Error {}

function is_wp_error( $thing ) {
    return $thing instanceof WP_Error;
}

class WP_Post_Type {
    public $labels;
}

$GLOBALS['posts']      = [ 11 => 'First post', 12 => 'Second post' ];
$GLOBALS['terms']      = [ 21 => 'Red', 22 => 'Blue' ];
$GLOBALS['user_names'] = [ 31 => 'Ann', 32 => 'Bob' ];
$GLOBALS['labels']     = (object) [ 'singular_name' => 'Book', 'name' => 'Books' ];
$GLOBALS['queries']    = [];

function get_post_type_object( $post_type ) {
    if ( ! is_scalar( $post_type ) || 'missing' === $post_type ) {
        return null;
    }
    $object = new WP_Post_Type;
    $object->labels = $GLOBALS['labels'];
    return $object;
}

class WP_Query {
    public $posts = [];

    public function __construct( $args ) {
        $GLOBALS['queries'][] = $args;
        foreach ( $GLOBALS['posts'] as $id => $title ) {
            $this->posts[] = (object) [ 'ID' => $id, 'post_title' => $title ];
        }
    }
}

function get_taxonomy( $name ) {
    return in_array( $name, [ 'genre', 'category' ], true ) ? (object) [ 'name' => $name ] : false;
}

/** Like WordPress, this needs a taxonomy object. */
function get_taxonomy_labels( $taxonomy ) {
    if ( ! is_object( $taxonomy ) ) {
        throw new Error( 'get_taxonomy_labels() needs a taxonomy object' );
    }
    return $GLOBALS['labels'];
}

function get_terms( $args ) {
    if ( ! is_string( $args['taxonomy'] ) || ! get_taxonomy( $args['taxonomy'] ) ) {
        return new WP_Error;
    }
    $terms = [];
    foreach ( $GLOBALS['terms'] as $id => $name ) {
        $terms[] = (object) [ 'term_id' => $id, 'name' => $name ];
    }
    return $terms;
}

function get_users( $args ) {
    $GLOBALS['queries'][] = $args;
    $users = [];
    foreach ( $GLOBALS['user_names'] as $id => $name ) {
        $users[] = (object) [ 'ID' => $id, 'user_login' => $name, 'user_email' => 'user@example.com', 'first_name' => $name, 'last_name' => $name ];
    }
    return $users;
}

function wp_prepare_attachment_for_js( $id ) {
    return [ 'id' => $id, 'url' => "https://example.test/$id.png", 'title' => $GLOBALS['attachment_title'] ?? "Image $id", 'type' => 'image' ];
}
