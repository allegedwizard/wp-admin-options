<?php
/**
 * The JavaScript side: how a selected item is shown, and what the shipped
 * copy of Vue makes of markup that holds somebody's text. Needs node.
 */

load_library();

if ( ! preg_match( '/^v\d+/', (string) shell_exec( 'node --version' ) ) ) {
    check( 'the script exists', is_file( dirname( __DIR__ ) . '/assets/js/wp-admin-options.js' ) );
    echo "SKIP node was not found, so the JavaScript was not run\n";
    return;
}

$GLOBALS['user_names'] = [ 31 => 'Eve {{ XSS }} &#123;&#123; XSS }}' ];
$args      = [ 'key' => 'k', 'label' => 'L {{ XSS }}', 'help' => 'H {{ XSS }}', 'description' => 'D {{ XSS }}' ];
$templates = [
    'users'    => render( 'UserSelectOption', $args + [ 'multiple' => true, 'value' => [] ] )->one( '#k-wrap' )->innerHTML,
    'duration' => render( 'DurationOption', $args )->one( '#k' )->innerHTML,
    'repeater' => render( 'JsonRepeaterOption', $args + [ 'value' => [], 'fields' => [ [ 'key' => 'first-name', 'label' => '{{ XSS }}' ] ] ] )->one( '#k' )->innerHTML,
    'control'  => '<p>{{ XSS }}</p>',
];

$process = proc_open( [ 'node', __DIR__ . '/script.cjs' ], [ [ 'pipe', 'r' ], [ 'pipe', 'w' ], [ 'redirect', 1 ] ], $pipes );
fwrite( $pipes[0], json_encode( [ 'templates' => $templates ] ) );
fclose( $pipes[0] );
$output = stream_get_contents( $pipes[1] );
fclose( $pipes[1] );
proc_close( $process );
$result = json_decode( $output, true );
check( 'the scripts run', is_array( $result ), $output );

foreach ( $result['apps'] ?? [] as $name => $app ) {
    same( "$name is mounted on its cell", '#k-wrap', $app['root'] );
    check( "$name shows markup in a title as text", str_contains( $app['titles'][0], '&lt;img src=x onerror=&quot;xss()&quot;&gt;' ) && ! str_contains( $app['titles'][0], '<img' ), $app['titles'][0] );
    check( "$name shows & once, stored as an entity or not", str_contains( $app['titles'][1], 'Tom &amp; Jerry' ) && str_contains( $app['titles'][2], 'Tom &amp; Jerry &#8211; it\'s' ), $app['titles'] );
    check( "$name shows nothing for an item that is gone", ! preg_match( '/null|undefined/', $app['titles'][3] . $app['titles'][4] ), $app['titles'] );
    check( "$name keeps a hostile id inside the link", ! str_contains( $app['hostileId'], '" onmouseover' ), $app['hostileId'] );
}
same( 'the edit link of a post', '#1 - Tom &amp; Jerry <a href="/wp-admin/post.php?post=2&action=edit" target="_blank" class="wao-link">[Edit]</a> <a href="/?p=2" target="_blank" class="wao-link">[View]</a>', $result['apps']['PostTypeSelectOption']['titles'][1] ?? null );
same( 'of a term', '#1 - Tom &amp; Jerry <a href="/wp-admin/term.php?taxonomy=genre&tag_ID=2" target="_blank" class="wao-link">[Edit]</a>', $result['apps']['TaxonomySelectOption']['titles'][1] ?? null );
same( 'of a user', '#1 - Tom &amp; Jerry <a href="/wp-admin/user-edit.php?user_id=2&action=edit" target="_blank" class="wao-link">[Edit]</a>', $result['apps']['UserSelectOption']['titles'][1] ?? null );

// Text is a string in the compiled template; code is a bare name.
$runs = fn( $code ) => 1 === preg_match( '/toDisplayString\(XSS\)|_ctx\.XSS|[(,+] ?\w*\(XSS\)/', $code );
check( 'Vue runs braces as code', $runs( $result['compiled']['control'] ?? '' ), $result['compiled']['control'] ?? null );
foreach ( [ 'users', 'duration', 'repeater' ] as $name ) {
    $code = $result['compiled'][ $name ] ?? '';
    check( "but not the ones in the text of $name", str_contains( $code, 'XSS' ) && ! $runs( $code ), $code );
}
check( 'a column key that is not a JavaScript name works', 1 === preg_match( '/item\["first-name"\]\)? = /', $result['compiled']['repeater'] ?? '' ), $result['compiled']['repeater'] ?? null );
