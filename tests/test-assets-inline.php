<?php
/**
 * A copy outside the WordPress directory has no URL: its assets are printed
 * in the footer, once, however many fields there are.
 */

use AllegedWizard\WPAdminOptions\Bootstrap\WPAdminOptions;
use AllegedWizard\WPAdminOptions\Fields\ColorOption;
use AllegedWizard\WPAdminOptions\Fields\InputOption;
use AllegedWizard\WPAdminOptions\Fields\SelectOption;
use AllegedWizard\WPAdminOptions\Structure\OptionsContainer;

$root = str_replace( '\\', '/', dirname( __DIR__ ) );

// A site whose path only starts the same way is not the site it is in.
load_library( substr( $root, 0, -3 ) );
check( 'a directory with a similar name is not the same directory', ! WPAdminOptions::is_local_package() );

output( function () {
    new OptionsContainer( [ 'fields' => function () {
        new InputOption;
        new SelectOption;
        new ColorOption( [ 'type' => 'spectrum' ] );
        new InputOption( [ 'with_color' => 'spectrum' ] );
    } ] );
    new InputOption;
} );
$footer = output( fn() => do_action( 'admin_footer' ) );

foreach ( [
    'Vue'              => 'vendor/vue/vue.global.prod.js',
    'select2'          => 'vendor/select2/js/select2.min.js',
    'select2 styles'   => 'vendor/select2/css/select2.min.css',
    'Spectrum'         => 'vendor/spectrum/spectrum.js',
    'Spectrum styles'  => 'vendor/spectrum/spectrum.css',
    'the script'       => 'js/wp-admin-options.js',
    'the styles'       => 'css/wp-admin-options.css',
] as $name => $file ) {
    same( "$name printed once", 1, substr_count( $footer, file_get_contents( "$root/assets/$file" ) ) );
}
check( 'the assets come before the scripts that use them', strpos( $footer, 'WPAdminOptions.SelectOption(' ) > strpos( $footer, file_get_contents( "$root/assets/js/wp-admin-options.js" ) ) );
check( 'nothing is loaded from another server', ! preg_match( '/<(script|link)[^>]+(src|href)=/', $footer ) );
same( 'nothing of the package is enqueued', [], array_intersect( array_keys( wp_scripts()->enqueued ), [ 'vue', 'select2', 'wp-admin-options', 'color-picker-spectrum' ] ) );

// A site can point a library at its own copy.
add_filter( 'wp_admin_options_vendor_asset_url', fn( $url, $handle = '' ) => 'vue' === $handle ? 'https://example.test/vue.js?a=1&b=2' : $url );
$footer = output( fn() => WPAdminOptions::print_inline_assets() );
check( 'the filter replaces the printed library', str_contains( $footer, '<script src="https://example.test/vue.js?a=1&#038;b=2"></script>' ) && ! str_contains( $footer, file_get_contents( "$root/assets/vendor/vue/vue.global.prod.js" ) ) );
