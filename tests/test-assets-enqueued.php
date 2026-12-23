<?php
/**
 * A copy inside the WordPress directory enqueues its assets from its own URL.
 */

use AllegedWizard\WPAdminOptions\Bootstrap\WPAdminOptions;
use AllegedWizard\WPAdminOptions\Fields\ColorOption;
use AllegedWizard\WPAdminOptions\Fields\InputOption;

$root   = str_replace( '\\', '/', dirname( __DIR__ ) );
$folder = basename( $root );

load_library( dirname( $root ) . '/' );
check( 'the package is inside this site', WPAdminOptions::is_local_package() );

// Another plugin registered an older copy of the script, and its own Vue.
wp_register_script( 'wp-admin-options', 'https://example.test/old.js', [], '1000' );
wp_register_script( 'vue', 'https://example.test/other-vue.js', [], '3' );

output( function () {
    new InputOption;
    new InputOption;
} );
same( 'nothing is enqueued before WordPress asks', [], wp_scripts()->enqueued );
do_action( 'admin_enqueue_scripts' );
same( 'then each script once', [ 'vue' => 1, 'select2' => 1, 'wp-admin-options' => 1 ], wp_scripts()->enqueued );
same( 'and each style', [ 'select2' => 1, 'wp-admin-options' => 1 ], wp_styles()->enqueued );
same( 'nothing is printed in the footer', '', trim( preg_replace( '#<script>window.*?</script>#s', '', output( fn() => do_action( 'admin_footer' ) ) ) ) );

$script = wp_scripts()->registered['wp-admin-options'];
same( 'the newer script replaces the older one', "https://example.test/$folder/assets/js/wp-admin-options.js", $script->src );
same( 'after the libraries it needs', [ 'jquery', 'vue', 'select2' ], $script->deps );
same( 'its version changes with the file', (string) filemtime( "$root/assets/js/wp-admin-options.js" ), $script->ver );
same( "another plugin's Vue is left alone", 'https://example.test/other-vue.js', wp_scripts()->registered['vue']->src );

wp_scripts()->registered['wp-admin-options'] = (object) [ 'src' => 'newer.js', 'ver' => '9999999999' ];
WPAdminOptions::enqueue_assets();
same( 'a newer script is left alone', 'newer.js', wp_scripts()->registered['wp-admin-options']->src );

output( fn() => new ColorOption( [ 'type' => 'spectrum' ] ) );
check( 'Spectrum only with a field that uses it', wp_script_is( 'color-picker-spectrum' ) && wp_style_is( 'color-picker-spectrum' ) );
same( 'from this package', "https://example.test/$folder/assets/vendor/spectrum/spectrum.js", wp_scripts()->registered['color-picker-spectrum']->src );

foreach ( WPAdminOptions::vendor_assets() as $id => $asset ) {
    [ $handle, $kind ] = explode( ':', $id );
    check( "$id is shipped", is_file( "$root/assets/{$asset['file']}" ) && str_ends_with( WPAdminOptions::vendor_asset_url( $handle, $kind ), $asset['file'] ) );
}
same( 'an unknown library has no URL', '', WPAdminOptions::vendor_asset_url( 'jquery', 'script' ) );
