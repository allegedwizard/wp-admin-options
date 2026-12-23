<?php

namespace AllegedWizard\WPAdminOptions\Bootstrap;

use AllegedWizard\WPAdminOptions\Helpers\RenderTestFields;

class WPAdminOptions
{
    const INIT_FLAG = 'ALLEGED_WIZARD_WP_ADMIN_OPTIONS_INITIALIZED';

    protected static $test_mode = false;

    protected static $spectrum_inline_hooked = false;

    /**
     * Enable test mode to inline CSS via <style> tags instead of enqueuing.
     */
    public static function enable_test_mode() {
        static::$test_mode = true;
    }

    /**
     * Enqueue Vue.js 3, Select2 JS/CSS (vendored in assets/vendor/) on admin pages.
     */
    public static function init() {

        if ( defined( self::INIT_FLAG ) ) {
            return;
        }

        define( self::INIT_FLAG, true );

        // Auto-enable test mode when the package lives outside the WP installation
        // (e.g. Composer path repository), since wp_enqueue_* URLs won't resolve.
        if ( ! static::$test_mode && ! static::is_local_package() ) {
            static::$test_mode = true;
        }

        if ( static::$test_mode ) {
            add_action( 'admin_footer', [ static::class, 'print_inline_assets' ], 1 );
        } elseif ( did_action( 'admin_enqueue_scripts' ) ) {
            static::enqueue_assets();
        } else {
            add_action( 'admin_enqueue_scripts', [ static::class, 'enqueue_assets' ] );
        }
    }

    /**
     * Whether the package assets directory lives inside the WordPress installation.
     */
    public static function is_local_package() {
        $abspath = wp_normalize_path( untrailingslashit( ABSPATH ) );
        $package_path = wp_normalize_path( dirname( __DIR__, 2 ) );
        return strpos( $package_path . '/', $abspath . '/' ) === 0;
    }

    /**
     * Get the URL to the package's assets directory.
     */
    public static function get_assets_url() {
        $package_dir = dirname( __DIR__, 2 );
        $abspath = wp_normalize_path( untrailingslashit( ABSPATH ) );
        $package_path = wp_normalize_path( $package_dir );
        $relative = str_replace( $abspath, '', $package_path );
        return site_url( $relative . '/assets/' );
    }

    /**
     * The third-party libraries shipped in assets/vendor/, keyed by
     * "{handle}:{kind}". `file` is relative to the assets directory.
     *
     * @return array
     */
    public static function vendor_assets() {
        return [
            'vue:script' => [
                'file'    => 'vendor/vue/vue.global.prod.js',
                'version' => '3.5.22',
                'deps'    => [],
            ],
            'select2:style' => [
                'file'    => 'vendor/select2/css/select2.min.css',
                'version' => '4.0.13',
                'deps'    => [],
            ],
            'select2:script' => [
                'file'    => 'vendor/select2/js/select2.min.js',
                'version' => '4.0.13',
                'deps'    => [ 'jquery' ],
            ],
            'color-picker-spectrum:style' => [
                'file'    => 'vendor/spectrum/spectrum.css',
                'version' => '1.8.1',
                'deps'    => [],
            ],
            'color-picker-spectrum:script' => [
                'file'    => 'vendor/spectrum/spectrum.js',
                'version' => '1.8.1',
                'deps'    => [ 'jquery' ],
            ],
        ];
    }

    /**
     * The URL a vendored library is loaded from: this copy's own
     * assets/vendor/ file unless a site filters it elsewhere.
     *
     * @param string $handle 'vue', 'select2' or 'color-picker-spectrum'
     * @param string $kind   'script' or 'style'
     * @return string Empty when the handle is not a vendored library.
     */
    public static function vendor_asset_url( $handle, $kind ) {
        $assets = static::vendor_assets();
        $id = $handle . ':' . $kind;

        if ( ! isset( $assets[ $id ] ) ) {
            return '';
        }

        return static::filter_vendor_asset_url( static::get_assets_url() . $assets[ $id ]['file'], $handle, $kind );
    }

    /**
     * Filter: point a vendored library at another URL (a site-wide copy, a
     * CDN, a newer build).
     *
     * @param string $url     The library's own copy of the file.
     * @param string $handle  'vue', 'select2' or 'color-picker-spectrum'.
     * @param string $kind    'script' or 'style'.
     * @param string $version The vendored version, for example '3.5.22'.
     */
    protected static function filter_vendor_asset_url( $url, $handle, $kind ) {
        $assets = static::vendor_assets();
        $version = $assets[ $handle . ':' . $kind ]['version'] ?? '';

        return (string) apply_filters( 'wp_admin_options_vendor_asset_url', $url, $handle, $kind, $version );
    }

    /**
     * Register a vendored library under its shared handle, unless something
     * on the site (another plugin, or a theme) already registered it.
     *
     * @param string $handle
     * @param string $kind 'script' or 'style'
     */
    protected static function register_vendor_asset( $handle, $kind ) {
        $assets = static::vendor_assets();
        $id = $handle . ':' . $kind;

        if ( ! isset( $assets[ $id ] ) ) {
            return;
        }

        $url = static::vendor_asset_url( $handle, $kind );

        if ( 'style' === $kind ) {
            if ( ! wp_style_is( $handle, 'registered' ) ) {
                wp_register_style( $handle, $url, $assets[ $id ]['deps'], $assets[ $id ]['version'] );
            }
            return;
        }

        if ( ! wp_script_is( $handle, 'registered' ) ) {
            wp_register_script( $handle, $url, $assets[ $id ]['deps'], $assets[ $id ]['version'], true );
        }
    }

    /**
     * Load the Spectrum color picker (ColorOption and `with_color` in
     * 'spectrum' mode) from this package's own copy.
     */
    public static function enqueue_spectrum() {
        static::init();

        if ( static::$test_mode ) {
            if ( ! static::$spectrum_inline_hooked ) {
                static::$spectrum_inline_hooked = true;
                add_action( 'admin_footer', [ static::class, 'print_inline_spectrum' ], 1 );
            }
            return;
        }

        static::register_vendor_asset( 'color-picker-spectrum', 'style' );
        static::register_vendor_asset( 'color-picker-spectrum', 'script' );
        wp_enqueue_style( 'color-picker-spectrum' );
        wp_enqueue_script( 'color-picker-spectrum' );
    }

    /**
     * Print Spectrum inline (test mode).
     */
    public static function print_inline_spectrum() {
        static::print_inline_vendor_asset( 'color-picker-spectrum', 'style' );
        static::print_inline_vendor_asset( 'color-picker-spectrum', 'script' );
    }

    /**
     * Print one vendored library in test mode, where the package lives
     * outside the WordPress installation and has no URL of its own: the
     * file's contents inline, or a tag pointing at the URL a site set
     * through the `wp_admin_options_vendor_asset_url` filter.
     *
     * @param string $handle
     * @param string $kind 'script' or 'style'
     */
    protected static function print_inline_vendor_asset( $handle, $kind ) {
        $assets = static::vendor_assets();
        $id = $handle . ':' . $kind;

        if ( ! isset( $assets[ $id ] ) ) {
            return;
        }

        $url = static::filter_vendor_asset_url( '', $handle, $kind );

        if ( '' !== $url ) {
            if ( 'style' === $kind ) {
                echo '<link rel="stylesheet" href="' . esc_url( $url ) . '">';
            } else {
                echo '<script src="' . esc_url( $url ) . '"></script>';
            }
            return;
        }

        $file = dirname( __DIR__, 2 ) . '/assets/' . $assets[ $id ]['file'];

        if ( ! file_exists( $file ) ) {
            return;
        }

        if ( 'style' === $kind ) {
            echo '<style>' . file_get_contents( $file ) . '</style>';
        } else {
            echo '<script>' . file_get_contents( $file ) . '</script>';
        }
    }

    /**
     * Enqueue Vue.js, Select2 and the package's own CSS and JS, all served
     * from this copy's assets directory.
     */
    public static function enqueue_assets() {
        // Vue.js 3.5.22
        static::register_vendor_asset( 'vue', 'script' );
        wp_enqueue_script( 'vue' );

        // Select2 4.0.13
        static::register_vendor_asset( 'select2', 'style' );
        wp_enqueue_style( 'select2' );

        static::register_vendor_asset( 'select2', 'script' );
        wp_enqueue_script( 'select2' );

        // WP Admin Options assets
        if ( ! static::$test_mode ) {
            $assets_url = static::get_assets_url();
            // Several plugins may each vendor this package; the handle is
            // shared, so the copy with the newest assets wins and the file
            // mtime doubles as a cache-buster.
            $css_file = dirname( __DIR__, 2 ) . '/assets/css/wp-admin-options.css';
            $js_file = dirname( __DIR__, 2 ) . '/assets/js/wp-admin-options.js';
            $css_version = (string) ( file_exists( $css_file ) ? filemtime( $css_file ) : '1.0.0' );
            $js_version = (string) ( file_exists( $js_file ) ? filemtime( $js_file ) : '1.0.0' );

            if ( static::registered_is_older( 'wp-admin-options', $css_version, 'style' ) ) {
                wp_deregister_style( 'wp-admin-options' );
            }
            if ( ! wp_style_is( 'wp-admin-options', 'registered' ) ) {
                wp_register_style(
                    'wp-admin-options',
                    $assets_url . 'css/wp-admin-options.css',
                    [],
                    $css_version
                );
            }
            wp_enqueue_style( 'wp-admin-options' );

            if ( static::registered_is_older( 'wp-admin-options', $js_version, 'script' ) ) {
                wp_deregister_script( 'wp-admin-options' );
            }
            if ( ! wp_script_is( 'wp-admin-options', 'registered' ) ) {
                wp_register_script(
                    'wp-admin-options',
                    $assets_url . 'js/wp-admin-options.js',
                    [ 'jquery', 'vue', 'select2' ],
                    $js_version,
                    true
                );
            }
            wp_enqueue_script( 'wp-admin-options' );
        }
    }

    /**
     * Render a test page with all available admin option types.
     */
    public static function render_test_options() {
        RenderTestFields::render();
    }

    /**
     * Print all assets inline (test mode): CSS via <style>, JS via <script>.
     */
    public static function print_inline_assets() {
        // Vue.js 3.5.22
        static::print_inline_vendor_asset( 'vue', 'script' );

        // Select2 4.0.13
        static::print_inline_vendor_asset( 'select2', 'style' );
        static::print_inline_vendor_asset( 'select2', 'script' );

        // WP Admin Options stylesheet (inline from file)
        $css_file = dirname( __DIR__, 2 ) . '/assets/css/wp-admin-options.css';
        if ( file_exists( $css_file ) ) {
            echo '<style>' . file_get_contents( $css_file ) . '</style>';
        }

        // WP Admin Options JS (inline from file)
        $js_file = dirname( __DIR__, 2 ) . '/assets/js/wp-admin-options.js';
        if ( file_exists( $js_file ) ) {
            echo '<script>' . file_get_contents( $js_file ) . '</script>';
        }
    }

    /**
     * Whether a handle is already registered (by another plugin's copy of
     * this package) with assets older than ours, judged by the mtime-based
     * version string.
     *
     * @param string $handle
     * @param string $version
     * @param string $kind 'style' or 'script'
     * @return bool
     */
    protected static function registered_is_older( $handle, $version, $kind ) {
        $registry = 'style' === $kind ? wp_styles() : wp_scripts();
        if ( ! isset( $registry->registered[ $handle ] ) ) {
            return false;
        }
        $current = (string) $registry->registered[ $handle ]->ver;
        return is_numeric( $current ) && is_numeric( $version ) && (int) $current < (int) $version;
    }
}
