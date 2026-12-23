<?php

namespace AllegedWizard\WPAdminOptions\Fields;

use AllegedWizard\WPAdminOptions\Bootstrap\WPAdminOptions;

abstract class AbstractAdminOption
{
    protected static $initialized = false;

    /**
     * Whether the field's Vue app is mounted on the whole row, so that the
     * label and help text are part of its template too.
     */
    protected $label_in_vue = false;

    protected $args = [

        // General
        'context' => 'admin-table',
        'value' => '',
        'type' => 'text',
        'key' => '_option_key',
        'label' => 'Option Label',
        'css_classes' => ['widefat', 'wao-input'],
        'description' => '',
        'default' => '',
        'readonly' => false,
        'enable_copy' => null,
        'help' => '',
        'placeholder' => '',

        // Password
        'prevent_reveal' => false,

        // Telephone
        'telephone_format' => '',
        'digits_only' => false,

        // Number
        'step' => '',
        'min' => '',
        'max' => '',

        // Textarea
        'rows' => 4,

        // Code editor (CodeEditorOption): language name or MIME type,
        // plus extra CodeMirror options merged over WP's defaults.
        'language' => 'html',
        'editor_settings' => [],

        // Select
        'options' => [],
        // Multiple-select presentation: 'list' (Vue add/remove list) or
        // 'checkboxes' (plain checkbox group posting `key[]`).
        'format' => 'list',
        // Single select: true renders a plain <select> with no select2
        // enhancement, for places where the markup is cloned or reset by
        // WordPress (Quick Edit rows, the "add term" form).
        'native' => false,

        // Attachments
        'media_types' => ['image'],
        'multiple' => false,
        'bg_color' => '#FFFFFF',

        // PostTypeSelect
        'post_type' => ['post'],
        'query_args' => [],
        'select_post_text' => 'Select post...',

        // User select options
        'role' => [],
        'role__in' => [],
        'meta_key' => '',
        'meta_value' => '',
        'meta_compare' => '',

        // Inline color picker for text inputs / textareas.
        // - false: no color picker
        // - true: enable with type 'default' (wp-color-picker / Iris)
        // - 'default' | 'spectrum' | 'swatches': enable with that picker
        // The picker's value is saved as a sibling meta key suffixed `_color`.
        'with_color' => false,
        'with_color_value' => '',
        'with_color_swatches' => [],
    ];

    public function __construct( $args = [] ) {
        if ( ! static::$initialized ) {
            WPAdminOptions::init();
            static::$initialized = true;
        }

        $this->args = wp_parse_args( $args, $this->args );
        // A saved '0' (a checkbox that was switched off) is a value.
        if ( empty( $this->args['value'] ) && '0' !== $this->args['value'] && '' !== $this->args['default'] ) {
            $this->args['value'] = $this->args['default'];
        }
        $this->render();
    }

    public function render() {
        $key = esc_attr( $this->args['key'] );
        do_action( 'before_admin_option', $key );
        switch ( $this->args['context'] ) {
            case 'admin-table':
                $this->render_admin_table();
                break;

            case 'taxonomy':
                $this->render_taxonomy_field();
                break;
        }
        do_action( 'after_admin_option', $key );
    }

    /**
     * Make text safe to print inside an element a Vue app is mounted on. Vue
     * compiles that markup as a template and runs whatever stands between
     * double braces as code, which escaping for HTML does not prevent: a post
     * title or user name could run a script. An empty comment between the
     * braces shows the same text and stops it. Text without double braces is
     * returned as it is.
     *
     * @param string $html Escaped text, or HTML.
     * @return string
     */
    protected static function vue_text( $html ) {
        // The browser decodes a brace written as an entity before Vue reads
        // it, and esc_html() keeps entities.
        $brace = '(?:\{|&\#0*123(?!\d);?|&\#x0*7b(?![\da-f]);?|&(?:lcub|lbrace);)';

        // Braces inside a tag are attribute values, which Vue leaves alone.
        return preg_replace_callback( "/<[a-z\/!][^>]*>|{$brace}(?={$brace})/i", function( $match ) {
            return '<' === $match[0][0] ? $match[0] : $match[0] . '<!-- -->';
        }, (string) $html );
    }

    /**
     * Returns an array of key => value pairs as an HTML string.
     * @param array $array
     * @return string
     */
    protected function array_to_attributes( $array = [] ) {
        $attributes_strings = [];
        foreach ( $array as $key => $value ) {
            if ( !empty( $value ) || '0' === $value ) {
                $attributes_strings[] = sprintf( '%s="%s"', $key, esc_attr( $value ) );
            }
        }
        $attributes = implode( ' ', $attributes_strings );
        return $attributes;
    }

    public function prepare_input_attributes() {
        $key = esc_attr( $this->args['key'] );
        $min = esc_attr( $this->args['min'] );
        $max = esc_attr( $this->args['max'] );
        $step = esc_attr( $this->args['step'] );
        $type = esc_attr( $this->args['type'] );
        $value = esc_attr( $this->args['value'] );
        $placeholder = esc_attr( $this->args['placeholder'] );
        $readonly = esc_html( $this->args['readonly'] );
        $css_classes = esc_attr( trim( implode( ' ', $this->args['css_classes'] ) ) );

        // Prepare <input> tag attributes.
        $input_attributes = [];
        if ( !empty( $key ) ) {
            $input_attributes['id'] = $key;
            $input_attributes['name'] = $key;
        }
        if ( !empty( $type ) ) {
            $input_attributes['type'] = $type;
        }
        if ( !empty( $value ) || '0' === $value ) {
            $input_attributes['value'] = $value;
        }
        if ( !empty( $readonly ) ) {
            $input_attributes['readonly'] = 'readonly';
        }
        if ( !empty( $css_classes ) ) {
            $input_attributes['class'] = $css_classes;
        }
        if ( '' !== $min ) {
            $input_attributes['min'] = $min;
        }
        if ( '' !== $max ) {
            $input_attributes['max'] = $max;
        }
        if ( !empty( $step ) ) {
            $input_attributes['step'] = $step;
        }
        if ( !empty( $placeholder ) ) {
            $input_attributes['placeholder'] = $placeholder;
        }

        return $this->array_to_attributes( $input_attributes );
    }

    /**
     * Whether the copy button should be shown for this input.
     */
    protected function should_enable_copy() {
        $enable_copy = $this->args['enable_copy'];
        if ( null !== $enable_copy ) {
            return (bool) $enable_copy;
        }
        return ! empty( $this->args['readonly'] );
    }

    /**
     * Whether the password reveal button should be shown.
     */
    protected function should_show_password_reveal() {
        return 'password' === $this->args['type'] && empty( $this->args['prevent_reveal'] );
    }

    /**
     * Render the password reveal toggle button and its script.
     */
    protected function render_password_reveal( $key ) {
        ?>
        <button type="button" class="wao-reveal-btn" data-reveal-target="<?= $key; ?>" title="Show/hide password">
            <span class="wao-reveal-icon">&#x1F441;</span>
        </button>
        <script>window.addEventListener('load', function() {
            WPAdminOptions.PasswordReveal(<?= wp_json_encode( [ 'key' => $key ], JSON_HEX_TAG ); ?>);
        });</script>
        <?php
    }

    /**
     * Render the telephone format script if applicable.
     */
    protected function maybe_render_tel_script( $key ) {
        if ( 'tel' !== $this->args['type'] ) {
            return;
        }
        $format = $this->args['telephone_format'];
        if ( empty( $format ) ) {
            return;
        }
        ?>
        <?php $tel_args = [ 'key' => $key, 'format' => $format, 'digitsOnly' => ! empty( $this->args['digits_only'] ) ]; ?>
        <script>window.addEventListener('load', function() {
            WPAdminOptions.TelMask(<?= wp_json_encode( $tel_args, JSON_HEX_TAG ); ?>);
        });</script>
        <?php
    }

    protected function render_copy_button( $key ) {
        ?>
        <button type="button" class="wao-copy-btn" data-copy-target="<?= $key; ?>" title="Copy to clipboard">
            <span class="wao-copy-icon">&#x2398;</span>
            <span class="wao-copy-done" style="display:none;">&#x2713;</span>
        </button>
        <script>window.addEventListener('load', function() {
            <?php $args = [ 'key' => $key ]; ?>
            WPAdminOptions.CopyButton(<?= wp_json_encode( $args, JSON_HEX_TAG ); ?>);
        });</script>
        <?php
    }

    /**
     * Resolve the color picker type from the `with_color` arg.
     * Returns null if no picker should render, or one of 'default'|'spectrum'|'swatches'.
     */
    protected function resolve_color_picker_type() {
        $with = $this->args['with_color'];
        if ( false === $with || null === $with || '' === $with ) {
            return null;
        }
        if ( true === $with ) {
            return 'default';
        }
        if ( is_string( $with ) && in_array( $with, [ 'default', 'spectrum', 'swatches' ], true ) ) {
            return $with;
        }
        return 'default';
    }

    /**
     * Whether to render an inline color picker alongside the input/textarea.
     */
    protected function should_render_with_color() {
        return null !== $this->resolve_color_picker_type();
    }

    /**
     * Render the inline color picker. Its value is saved under the sibling key `{key}_color`.
     * Reuses ColorOption's JS / picker libraries.
     */
    protected function render_color_picker_inline() {
        $type = $this->resolve_color_picker_type();
        if ( null === $type ) {
            return;
        }

        $key = esc_attr( $this->args['key'] );
        $color_key = $key . '_color';
        $color_value = $this->args['with_color_value'];
        $swatches = $this->args['with_color_swatches'];

        if ( 'swatches' === $type ) {
            ?>
            <span class="wao-input-color-inline" data-color-type="swatches">
                <div id="wao-swatches-<?= $color_key; ?>" class="wao-swatches-wrap"></div>
                <input type="hidden" name="<?= $color_key; ?>" value="<?= esc_attr( $color_value ); ?>">
            </span>
            <?php
        } else {
            ?>
            <span class="wao-input-color-inline" data-color-type="<?= esc_attr( $type ); ?>">
                <input type="text" name="<?= $color_key; ?>" value="<?= esc_attr( $color_value ); ?>" class="wao-input-color-picker">
            </span>
            <?php
        }

        $this->enqueue_color_picker_assets( $type );
        $this->render_color_picker_init( $color_key, $type, $color_value, $swatches );
    }

    protected function enqueue_color_picker_assets( $type ) {
        if ( 'spectrum' === $type ) {
            WPAdminOptions::enqueue_spectrum();
        } elseif ( 'default' === $type ) {
            wp_enqueue_style( 'wp-color-picker' );
            wp_enqueue_script( 'wp-color-picker' );
        }
        // swatches: no extra assets — Vue picker bundled in WPAdminOptions.ColorOption.
    }

    protected function render_color_picker_init( $color_key, $type, $value, $swatches ) {
        add_action( 'admin_footer', function () use ( $color_key, $type, $value, $swatches ) {
            $args = [ 'key' => $color_key, 'type' => $type ];
            if ( 'swatches' === $type ) {
                $args['swatches'] = $swatches;
                $args['value'] = $value;
            }
            ?>
            <script>window.addEventListener('load', function() {
                WPAdminOptions.ColorOption(<?= wp_json_encode( $args, JSON_HEX_TAG ); ?>);
            });</script>
            <?php
        } );
    }

    public function render_taxonomy_field() {
        $key = esc_attr( $this->args['key'] );
        $description = trim( $this->args['description'] );
        $input_attributes = $this->prepare_input_attributes();
        $show_copy = $this->should_enable_copy();
        $show_reveal = $this->should_show_password_reveal();
        $show_color = $this->should_render_with_color();
        $needs_wrap = $show_copy || $show_reveal || $show_color;
        ?>
        <div class="form-field" id="row-<?= $key; ?>">
            <?php $this->render_option_label( false ); ?>
            <?php if ( $needs_wrap ) : ?>
            <div class="wao-copy-wrap<?= $show_color ? ' wao-input-has-color' : ''; ?>">
                <?php printf( '<input %s>', $input_attributes ); ?>
                <?php if ( $show_reveal ) $this->render_password_reveal( $key ); ?>
                <?php if ( $show_copy ) $this->render_copy_button( $key ); ?>
                <?php if ( $show_color ) $this->render_color_picker_inline(); ?>
            </div>
            <?php else : ?>
            <?php printf( '<input %s>', $input_attributes ); ?>
            <?php endif; ?>
            <?php
            if ( !empty( $description ) ) {
                printf( '%s', $description );
            }
            $this->maybe_render_tel_script( $key );
            ?>
        </div>
        <?php
    }

    public function render_admin_table() {
        $key = esc_attr( $this->args['key'] );
        $description = trim( $this->args['description'] );
        $input_attributes = $this->prepare_input_attributes();
        $show_copy = $this->should_enable_copy();
        $show_reveal = $this->should_show_password_reveal();
        $show_color = $this->should_render_with_color();
        $needs_wrap = $show_copy || $show_reveal || $show_color;
        ?>
        <tr id="row-<?= $key; ?>">
            <?php $this->render_option_label(); ?>
            <td>
                <?php if ( $needs_wrap ) : ?>
                <div class="wao-copy-wrap<?= $show_color ? ' wao-input-has-color' : ''; ?>">
                    <?php printf( '<input %s>', $input_attributes ); ?>
                    <?php if ( $show_reveal ) $this->render_password_reveal( $key ); ?>
                    <?php if ( $show_copy ) $this->render_copy_button( $key ); ?>
                    <?php if ( $show_color ) $this->render_color_picker_inline(); ?>
                </div>
                <?php else : ?>
                <?php printf( '<input %s>', $input_attributes ); ?>
                <?php endif; ?>
                <?php
                if ( !empty( $description ) ) {
                    printf( '<p><code>%s</code></p>', $description );
                }
                $this->maybe_render_tel_script( $key );
                ?>
            </td>
        </tr>
        <?php
    }

    /**
     * Render an error banner when the option value is not an array.
     * Returns true if an error was rendered (caller should return early).
     */
    protected function render_array_error() {
        if ( is_array( $this->args['value'] ) ) {
            return false;
        }

        $key = esc_attr( $this->args['key'] );
        $context = $this->args['context'];

        if ( 'taxonomy' === $context ) {
            ?>
            <div class="form-field" id="row-<?= $key; ?>">
                <?php $this->render_option_label( false ); ?>
                <div class="wao-error">This option expects an array value. Check the stored value for <code><?= $key; ?></code>.</div>
            </div>
            <?php
        } else {
            ?>
            <tr id="row-<?= $key; ?>">
                <?php $this->render_option_label(); ?>
                <td>
                    <div class="wao-error">This option expects an array value. Check the stored value for <code><?= $key; ?></code>.</div>
                </td>
            </tr>
            <?php
        }

        return true;
    }

    /**
     * Render the <th>...</th> option label HTML.
     */
    public function render_option_label( $table = true ) {
        $key = esc_attr( $this->args['key'] );
        $label = esc_attr( $this->args['label'] );
        $help = $this->args['help'];
        $help_text = sprintf( '<span class="wao-help-text">%s</span>', $help );
        $help_icon = empty( $help ) ? '' : sprintf( ' <a href="#" class="wao-help">?%s</a>', $help_text );
        if ( $this->label_in_vue ) {
            $label = static::vue_text( $label );
            $help_icon = static::vue_text( $help_icon );
        }
        echo $table ? '<th>' : '';
        ?>
        <label for="<?= $key; ?>"><?= $label; ?><?= $help_icon; ?></label>
        <?php
        echo $table ? '</th>' : '';
    }
}
