<?php
/**
 * Several plugins each ship a copy: the newest one is used, whatever the
 * order they load in.
 */

use function AllegedWizard\WPAdminOptions\newest_copy;

$dir = str_replace( '\\', '/', sys_get_temp_dir() ) . '/wao-tests-' . getmypid();

register_shutdown_function( function () use ( $dir ) {
    foreach ( [ 'new', 'old', 'none' ] as $name ) {
        array_map( 'unlink', array_merge( glob( "$dir/$name/Fields/*" ), glob( "$dir/$name/*.php" ) ) );
        @rmdir( "$dir/$name/Fields" );
        @rmdir( "$dir/$name" );
    }
    @rmdir( $dir );
} );

foreach ( [ 'old' => '1.5.9', 'new' => '1.5.10', 'none' => null ] as $name => $version ) {
    mkdir( "$dir/$name/Fields", 0777, true );
    copy( dirname( __DIR__ ) . '/src/bootstrap.php', "$dir/$name/bootstrap.php" );
    if ( $version ) {
        file_put_contents( "$dir/$name/version.php", "<?php return '$version';" );
    }
    file_put_contents( "$dir/$name/Fields/InputOption.php", "<?php namespace AllegedWizard\\WPAdminOptions\\Fields; class InputOption { const COPY = '$name'; }" );
}

require "$dir/new/bootstrap.php";
require "$dir/old/bootstrap.php";
require "$dir/none/bootstrap.php";
same( '1.5.10 is newer than 1.5.9', "$dir/new", str_replace( '\\', '/', newest_copy() ) );

// A plugin that loads later puts its own Composer loader in front.
spl_autoload_register( function ( $class ) use ( $dir ) {
    if ( str_ends_with( $class, 'InputOption' ) ) {
        require "$dir/old/Fields/InputOption.php";
    }
}, true, true );
do_action( 'plugins_loaded' );
same( 'the newest copy wins over a later loader', 'new', AllegedWizard\WPAdminOptions\Fields\InputOption::COPY );
same( 'the hooks are added once', 1, count( $GLOBALS['hooks']['plugins_loaded'][ PHP_INT_MIN ] ) );
check( 'a class that does not exist is left to other loaders', ! class_exists( 'AllegedWizard\WPAdminOptions\Fields\NoSuchOption' ) && ! class_exists( 'Other\InputField' ) );

$version = require dirname( __DIR__ ) . '/src/version.php';
check( 'the version is in the changelog', str_contains( file_get_contents( dirname( __DIR__ ) . '/CHANGELOG.md' ), "## [$version] - " ), $version );
