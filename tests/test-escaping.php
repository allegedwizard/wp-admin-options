<?php
/**
 * Hostile text in every argument of every field, in both contexts: it must
 * never become an element, an attribute, a script or a Vue expression.
 *
 * `description`, `help` and the value of HtmlOption are HTML by design, so
 * for those only the Vue check applies.
 */

load_library();

const BREAKOUT = '"\'><xss-el></xss-el><img src=x onerror=xss()></option></select></textarea></script><!--<script>';
// The second pair of braces is written as entities, which esc_html() keeps.
const BRACES = '{{ XSS }} &#123;&#x7B; XSS }} {{{ XSS }}}';

function hostile( $name ) {
    return $name . BREAKOUT . BRACES;
}

/** Text a Vue app would run as code, inside the elements it is mounted on. */
function vue_code( Rendered $field, array $roots ) {
    $found = [];
    foreach ( $roots ? $field->all( implode( ',', $roots ) ) : [] as $root ) {
        // Adjacent text is one string to Vue; a comment or tag ends it.
        $walk = function ( $node ) use ( &$walk, &$found ) {
            $text = '';
            foreach ( $node->childNodes as $child ) {
                if ( XML_TEXT_NODE === $child->nodeType ) {
                    $text .= $child->textContent;
                    continue;
                }
                $text .= "\0";
                $walk( $child );
            }
            if ( preg_match( '/\{\{[^\0]*XSS/', $text ) ) {
                $found[] = trim( $text );
            }
        };
        $walk( $root );
    }
    return $found;
}

function problems( Rendered $field, array $roots = [] ) {
    $problems = [];
    if ( $field->has( 'xss-el' ) ) {
        $problems[] = 'an element was injected';
    }
    foreach ( $field->all( '*' ) as $element ) {
        foreach ( $element->attributes as $attribute ) {
            if ( preg_match( '/^on|xss/i', $attribute->name ) ) {
                $problems[] = "attribute {$attribute->name} on {$element->nodeName}";
            }
        }
    }
    if ( ! $field->has( 'body > #end-of-page' ) ) {
        $problems[] = 'the rest of the page was swallowed';
    }
    foreach ( vue_code( $field, $roots ) as $text ) {
        $problems[] = "Vue would run: $text";
    }
    return $problems;
}

$GLOBALS['posts']            = [ 11 => hostile( 'post' ) ];
$GLOBALS['terms']            = [ 21 => hostile( 'term' ) ];
$GLOBALS['user_names']       = [ 31 => hostile( 'user' ) ];
$GLOBALS['labels']           = (object) [ 'singular_name' => hostile( 'one' ), 'name' => hostile( 'many' ) ];
$GLOBALS['attachment_title'] = hostile( 'attachment' );

$options = [ hostile( 'option' ) => hostile( 'option label' ) ];
$columns = [];
foreach ( [ 'text', 'textarea', 'number', 'url', 'time', 'date', 'select', 'checkboxes', hostile( 'type' ) ] as $i => $type ) {
    $columns[] = [ 'key' => "c$i", 'type' => $type, 'label' => hostile( 'column' ), 'placeholder' => hostile( 'placeholder' ), 'options' => $options, 'width' => hostile( 'width' ) ];
}
$columns[] = [ 'key' => hostile( 'column key' ), 'type' => 'text' ];

$fields = [
    'text input'         => [ 'InputOption', [ 'type' => hostile( 'type' ), 'min' => hostile( 'min' ), 'max' => hostile( 'max' ), 'step' => hostile( 'step' ), 'enable_copy' => true ] ],
    'password'           => [ 'InputOption', [ 'type' => 'password' ] ],
    'telephone'          => [ 'InputOption', [ 'type' => 'tel', 'telephone_format' => hostile( 'format' ) ] ],
    'input with color'   => [ 'InputOption', [ 'with_color' => true, 'with_color_value' => hostile( 'color' ) ] ],
    'input, swatches'    => [ 'InputOption', [ 'with_color' => 'swatches', 'with_color_value' => hostile( 'color' ), 'with_color_swatches' => [ hostile( 'swatch' ) ] ] ],
    'textarea'           => [ 'TextareaOption', [ 'rows' => hostile( 'rows' ) ] ],
    'textarea, color'    => [ 'TextareaOption', [ 'with_color' => 'spectrum', 'with_color_value' => hostile( 'color' ) ] ],
    'code editor'        => [ 'CodeEditorOption', [ 'language' => hostile( 'a/b' ), 'editor_settings' => [ 'x' => hostile( 'setting' ) ] ] ],
    'visual editor'      => [ 'EditorOption', [] ],
    'html'               => [ 'HtmlOption', [ 'value' => 'plain' ] ],
    'checkbox'           => [ 'BooleanCheckboxOption', [] ],
    'color'              => [ 'ColorOption', [ 'type' => hostile( 'type' ) ] ],
    'color swatches'     => [ 'ColorOption', [ 'type' => 'swatches', 'color_swatches' => [ hostile( 'swatch' ) ] ] ],
    'color, no swatches' => [ 'ColorOption', [ 'type' => 'swatches' ] ],
    'select'             => [ 'SelectOption', [ 'options' => $options ] ],
    'select list'        => [ 'SelectOption', [ 'options' => $options, 'multiple' => true, 'value' => [ hostile( 'item' ) ] ], [ '#k-wrap' ] ],
    'select checkboxes'  => [ 'SelectOption', [ 'options' => $options, 'multiple' => true, 'format' => 'checkboxes', 'value' => [ hostile( 'item' ) ] ] ],
    'post'               => [ 'PostTypeSelectOption', [ 'post_type' => 'book' ] ],
    'posts'              => [ 'PostTypeSelectOption', [ 'post_type' => 'book', 'multiple' => true, 'value' => [ hostile( 'item' ) ] ], [ '#k-wrap' ] ],
    'term'               => [ 'TaxonomySelectOption', [ 'taxonomy' => 'genre' ] ],
    'terms'              => [ 'TaxonomySelectOption', [ 'taxonomy' => 'genre', 'multiple' => true, 'value' => [ hostile( 'item' ) ] ], [ '#k-wrap' ] ],
    'term checkboxes'    => [ 'TaxonomySelectOption', [ 'taxonomy' => 'genre', 'multiple' => true, 'format' => 'checkboxes', 'value' => [ hostile( 'item' ) ] ] ],
    'terms, no taxonomy' => [ 'TaxonomySelectOption', [ 'taxonomy' => hostile( 'taxonomy' ), 'multiple' => true, 'value' => [] ], [ '#k-wrap' ] ],
    'user'               => [ 'UserSelectOption', [] ],
    'users'              => [ 'UserSelectOption', [ 'multiple' => true, 'value' => [ hostile( 'item' ) ] ], [ '#k-wrap' ] ],
    'attachment'         => [ 'AttachmentOption', [ 'value' => [ hostile( 'id' ) ], 'media_types' => [ hostile( 'type' ) ], 'bg_color' => hostile( 'color' ) ], [ '#k' ] ],
    'attachments'        => [ 'AttachmentOption', [ 'value' => [ 1, 2 ], 'multiple' => true ], [ '#k' ] ],
    'date and time'      => [ 'DateTimeOption', [], [ '#k' ] ],
    'dates and times'    => [ 'DateTimeOption', [ 'multiple' => true, 'value' => [ hostile( 'date' ) ] ], [ '#k-wrap' ] ],
    'date range'         => [ 'DateTimeRangeOption', [ 'value' => [ [ hostile( 'from' ), hostile( 'to' ) ] ] ], [ '#k-wrap' ] ],
    'date ranges'        => [ 'DateTimeRangeOption', [ 'multiple' => true, 'value' => [ [ hostile( 'from' ), hostile( 'to' ) ] ] ], [ '#k-wrap' ] ],
    'duration'           => [ 'DurationOption', [], [ '#k' ] ],
    'repeater'           => [ 'JsonRepeaterOption', [ 'fields' => $columns, 'value' => [ [ 'c0' => hostile( 'cell' ) ] ], 'add_text' => hostile( 'add' ), 'empty_text' => hostile( 'empty' ) ], [ '#k' ] ],
    'json sample'        => [ 'ExampleJsonOption', [ 'value' => [ [ 'day' => hostile( 'day' ) ] ] ], [ '#k' ] ],
    'json media sample'  => [ 'ExampleJsonMediaOption', [ 'value' => [ [ 'text' => hostile( 'text' ) ] ] ], [ '#k' ] ],
    'array expected'     => [ 'JsonRepeaterOption', [ 'value' => hostile( 'value' ) ] ],
];

$common = [
    'key'         => 'k',
    'label'       => hostile( 'label' ),
    'value'       => hostile( 'value' ),
    'placeholder' => hostile( 'placeholder' ),
    'css_classes' => [ hostile( 'class' ) ],
    'help'        => 'Help ' . BRACES . ' <a title="{{ XSS }}" href="#">more</a>',
    'description' => 'About ' . BRACES . ' <b>{{ XSS }}</b> &lcub;&lbrace; XSS }}',
];

// These have no markup of their own for the term screens: the base class
// prints a text input there, which cannot hold a list.
$table_only = [ 'PostTypeSelectOption', 'TaxonomySelectOption', 'UserSelectOption', 'DateTimeOption', 'DateTimeRangeOption', 'DurationOption', 'ExampleJsonOption', 'ExampleJsonMediaOption' ];

foreach ( $fields as $name => $field ) {
    [ $class, $args, $roots ] = $field + [ 2 => [] ];

    foreach ( [ 'admin-table', 'taxonomy' ] as $context ) {
        if ( 'taxonomy' === $context && in_array( $class, $table_only, true ) && is_array( $args['value'] ?? '' ) ) {
            continue;
        }

        // On the term screens the select is not a Vue list.
        $vue = 'taxonomy' === $context && [ '#k-wrap' ] === $roots ? [] : $roots;

        $rendered = render( $class, $args + [ 'context' => $context ] + $common );
        same( "$name, $context: hostile arguments stay text", [], problems( $rendered, $vue ) );

        $rendered = render( $class, [ 'key' => hostile( 'k' ) ] + $args + [ 'context' => $context, 'label' => 'L' ] + $common );
        same( "$name, $context: so does a hostile key", [], problems( $rendered ) );
    }

    if ( $roots ) {
        $rendered = render( $class, $args + $common );
        check( "$name: the Vue root this looks at exists", $rendered->has( $roots[0] ) );
    }
}

// The text people read is unchanged.

$field = render( 'UserSelectOption', [ 'key' => 'k', 'multiple' => true, 'value' => [] ] );
check( 'a name with braces is shown as it is', str_contains( $field->text( '#k option[value="31"]' ), '{{ XSS }} {{ XSS }} {{{ XSS }}}' ), $field->text( '#k option[value="31"]' ) );

$field = render( 'DurationOption', [ 'key' => 'k', 'label' => 'A {b} c', 'description' => '<a href="#">x</a> {y}' ] );
check( 'text without double braces is not touched', str_contains( $field->html, '>A {b} c</label>' ) && str_contains( $field->html, '<code><a href="#">x</a> {y}</code>' ), $field->html );

$field = render( 'OptionsContainer', [ 'key' => hostile( 'k' ), 'title' => hostile( 'title' ), 'description' => hostile( 'description' ), 'fields' => fn() => null ] );
same( 'container: hostile arguments stay text', [], problems( $field ) );

$field = render( 'OptionsRow', [ 'key' => hostile( 'k' ), 'widths' => [ hostile( 'width' ) ], 'fields' => fn() => null ] );
same( 'row: hostile arguments stay text', [], problems( $field ) );

// Data for the scripts arrives as it was given.

$text = 'x' . BREAKOUT;
same( 'a list item reaches the script unchanged', [ $text ], render( 'SelectOption', [ 'multiple' => true, 'value' => [ $text ], 'options' => [] ] )->js( 'SelectOption' )['items'] );
same( 'so does a repeater cell', [ [ 'a' => $text ] ], render( 'JsonRepeaterOption', [ 'fields' => [ [ 'key' => 'a' ] ], 'value' => [ [ 'a' => $text ] ] ] )->js( 'JsonRepeaterOption' )['items'] );
same( 'and an input value', $text, render( 'InputOption', [ 'value' => $text ] )->attr( 'input', 'value' ) );
same( 'and a textarea', $text . '&amp;', render( 'TextareaOption', [ 'value' => $text . '&amp;' ] )->one( 'textarea' )->textContent );
same( 'and code', $text . '&amp;', render( 'CodeEditorOption', [ 'value' => $text . '&amp;' ] )->one( 'textarea' )->textContent );

$field = render( 'SelectOption', [ 'multiple' => true, 'value' => [ "caf\xE9" ], 'options' => [ 'a' => 'A' ] ] );
same( 'text that is not UTF-8 does not empty the script arguments', [ 'a' => 'A' ], $field->js( 'SelectOption' )['options'] ?? null );
