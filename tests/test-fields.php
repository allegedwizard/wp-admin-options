<?php
/**
 * What each field renders for its arguments, in both contexts.
 */

load_library();

const LIST_ERROR = 'This option expects an array value. Check the stored value for k.';

// ------------------------------------------------------- both contexts

$classes = [
    'InputOption'           => [],
    'TextareaOption'        => [],
    'CodeEditorOption'      => [],
    'EditorOption'          => [],
    'HtmlOption'            => [],
    'BooleanCheckboxOption' => [],
    'ColorOption'           => [],
    'SelectOption'          => [],
    'AttachmentOption'      => [ 'value' => [] ],
    'JsonRepeaterOption'    => [ 'value' => [] ],
    'PostTypeSelectOption'  => [],
    'TaxonomySelectOption'  => [ 'taxonomy' => 'genre' ],
    'UserSelectOption'      => [],
    'DateTimeOption'        => [],
    'DateTimeRangeOption'   => [ 'value' => [] ],
    'DurationOption'        => [],
    'ExampleJsonOption'     => [ 'value' => [] ],
    'ExampleJsonMediaOption' => [ 'value' => [] ],
];

$files = array_map( fn( $file ) => basename( $file, '.php' ), glob( dirname( __DIR__ ) . '/src/Fields/*Option.php' ) );
same( 'every field class is tested here', [], array_values( array_diff( $files, array_keys( $classes ), [ 'AbstractAdminOption' ] ) ) );

// The samples show how to build a field and ignore the description.
$samples = [ 'ExampleJsonOption', 'ExampleJsonMediaOption' ];

foreach ( $classes as $class => $args ) {
    $args += [ 'key' => 'k', 'label' => 'My label', 'description' => 'About <b>this</b>', 'help' => 'Some <i>help</i>' ];

    $GLOBALS['did'] = [];
    $field = render( $class, $args );
    check( "$class is one table row", 1 === count( $field->all( 'tr' ) ) && 1 === count( $field->all( 'tr > td' ) ) );
    same( "$class prints its label and help", 'My label ?Some help', $field->text( 'tr > th > label[for="k"]' ) );
    check( "$class prints its description", in_array( $class, $samples, true ) || $field->has( 'td p b' ), $field->html );
    same( "$class posts under its key", 1, count( $field->all( '[name="k"]' ) ) + ( 'HtmlOption' === $class ? 1 : 0 ) );
    same( "$class fires the hooks around a field", [ 1, 1 ], [ did_action( 'before_admin_option' ), did_action( 'after_admin_option' ) ] );

    if ( isset( $args['value'] ) && ! in_array( $class, [ 'AttachmentOption', 'JsonRepeaterOption' ], true ) ) {
        continue;
    }

    $field = render( $class, $args + [ 'context' => 'taxonomy' ] );
    check( "$class has no table row on a term screen", $field->has( 'body > div.form-field' ) && ! str_contains( $field->html, '<tr' ) && ! str_contains( $field->html, '<th' ), $field->html );
    check( "$class prints its label and description there", $field->has( '.form-field > label[for="k"]' ) && $field->has( '.form-field b' ), $field->html );
    same( "$class posts under its key there", 1, count( $field->all( '[name="k"]' ) ) + ( 'HtmlOption' === $class ? 1 : 0 ) );
}

same( 'an unknown context prints nothing', '', render( 'InputOption', [ 'context' => 'other' ] )->html );

// ------------------------------------------------------------- defaults

same( 'the default fills an empty value', 'd', render( 'InputOption', [ 'default' => 'd' ] )->attr( 'input', 'value' ) );
same( 'but not a saved one', 'v', render( 'InputOption', [ 'value' => 'v', 'default' => 'd' ] )->attr( 'input', 'value' ) );
same( "nor a saved '0'", '0', render( 'InputOption', [ 'value' => '0', 'default' => '5' ] )->attr( 'input', 'value' ) );
same( 'null is empty', 'd', render( 'InputOption', [ 'value' => null, 'default' => 'd' ] )->attr( 'input', 'value' ) );
same( 'an empty input has no value', false, render( 'InputOption' )->one( 'input' )->hasAttribute( 'value' ) );
same( 'a default list fills an empty list', [ 'a' ], render( 'SelectOption', [ 'multiple' => true, 'value' => [], 'default' => [ 'a' ] ] )->js( 'SelectOption' )['items'] );

class CountOption extends AllegedWizard\WPAdminOptions\Fields\InputOption {
    public function __construct( $args = [] ) {
        $this->args['default'] = '3';
        parent::__construct( $args );
    }
}
check( 'a child class may set its own default', str_contains( output( fn() => new CountOption ), 'value="3"' ) );

// ---------------------------------------------------------------- input

$field = render( 'InputOption', [ 'key' => 'n', 'type' => 'number', 'min' => 0, 'max' => 0, 'step' => '0.5', 'value' => 0, 'placeholder' => 'p', 'css_classes' => [ 'a', 'b' ] ] );
same( 'number attributes', [ 'n', 'n', 'number', '0', '0', '0.5', '0', 'p', 'a b' ], array_map( fn( $name ) => $field->attr( 'input', $name ), [ 'id', 'name', 'type', 'min', 'max', 'step', 'value', 'placeholder', 'class' ] ) );
same( 'limits that were not given are left out', [ null, null, null ], array_map( fn( $name ) => render( 'InputOption', [ 'type' => 'number' ] )->attr( 'input', $name ), [ 'min', 'max', 'step' ] ) );
same( 'min -5', '-5', render( 'InputOption', [ 'min' => -5 ] )->attr( 'input', 'min' ) );

$field = render( 'InputOption', [ 'key' => 'k', 'readonly' => true ] );
check( 'a readonly input is readonly and can be copied', 'readonly' === $field->attr( 'input', 'readonly' ) && 'k' === $field->attr( '.wao-copy-btn', 'data-copy-target' ) && [ 'key' => 'k' ] === $field->js( 'CopyButton' ) );
check( 'unless the copy button is turned off', ! render( 'InputOption', [ 'readonly' => true, 'enable_copy' => false ] )->has( '.wao-copy-btn' ) );
check( 'an editable input has neither', ! render( 'InputOption' )->has( '[readonly], .wao-copy-btn' ) );
check( 'the copy button can be asked for', render( 'InputOption', [ 'enable_copy' => true ] )->has( '.wao-copy-btn' ) );
check( 'a password can be revealed', [ 'key' => 'k' ] === render( 'InputOption', [ 'key' => 'k', 'type' => 'password' ] )->js( 'PasswordReveal' ) );
check( 'unless that is prevented', ! render( 'InputOption', [ 'type' => 'password', 'prevent_reveal' => true ] )->has( '.wao-reveal-btn, script' ) );
same( 'a telephone format', [ 'key' => 'k', 'format' => 'US', 'digitsOnly' => true ], render( 'InputOption', [ 'key' => 'k', 'type' => 'tel', 'telephone_format' => 'US', 'digits_only' => true ] )->js( 'TelMask' ) );
check( 'only for a telephone input', null === render( 'InputOption', [ 'telephone_format' => 'US' ] )->js( 'TelMask' ) );

// ---------------------------------------------------------- inline color

foreach ( [ 'InputOption', 'TextareaOption' ] as $class ) {
    foreach ( [ 'admin-table', 'taxonomy' ] as $context ) {
        $field = render( $class, [ 'context' => $context, 'key' => 'k', 'with_color' => true, 'with_color_value' => '#123456' ] );
        check( "$class with a color, $context", '#123456' === $field->attr( '[name="k_color"]', 'value' ) && [ 'key' => 'k_color', 'type' => 'default' ] === $field->js( 'ColorOption' ), $field->html );
    }
}
$field = render( 'InputOption', [ 'key' => 'k', 'with_color' => 'swatches', 'with_color_value' => '#111', 'with_color_swatches' => [ '#111', '#222' ] ] );
same( 'inline swatches', [ 'key' => 'k_color', 'type' => 'swatches', 'swatches' => [ '#111', '#222' ], 'value' => '#111' ], $field->js( 'ColorOption' ) );
same( 'an unknown picker is the default one', 'default', render( 'InputOption', [ 'with_color' => 'nope' ] )->js( 'ColorOption' )['type'] );
check( 'no color by default', ! render( 'InputOption' )->has( '[name$="_color"]' ) );

// -------------------------------------------- textarea, editors, checkbox

$field = render( 'TextareaOption', [ 'value' => "a\nb", 'rows' => 7, 'placeholder' => 'p', 'readonly' => true ] );
same( 'textarea', [ "a\nb", '7', 'p', 'readonly' ], [ $field->one( 'textarea' )->textContent, $field->attr( 'textarea', 'rows' ), $field->attr( 'textarea', 'placeholder' ), $field->attr( 'textarea', 'readonly' ) ] );
check( 'a textarea can be edited by default', ! render( 'TextareaOption' )->has( '[readonly]' ) );

$field = render( 'CodeEditorOption', [ 'language' => 'CSS', 'rows' => 3, 'readonly' => true, 'editor_settings' => [ 'lineWrapping' => false ] ] );
same( 'code editor settings', [ 'type' => 'text/css', 'codemirror' => [ 'lineWrapping' => false, 'readOnly' => 'nocursor' ] ], $GLOBALS['code_editor'] );
check( 'a code editor is at least 8 lines and may be readonly', '8' === $field->attr( 'textarea', 'rows' ) && $field->has( 'textarea[readonly]' ) );
foreach ( [ 'js' => 'text/javascript', 'text/x-sql' => 'text/x-sql', 'nonsense' => 'text/html' ] as $language => $mime ) {
    render( 'CodeEditorOption', [ 'language' => $language ] );
    same( "language $language", $mime, $GLOBALS['code_editor']['type'] );
}
$GLOBALS['no_code_editor'] = true;
$field = render( 'CodeEditorOption', [ 'value' => 'x' ] );
check( 'without syntax highlighting it is a plain textarea', 'x' === $field->text( 'textarea' ) && ! $field->has( 'script' ) );

same( 'the visual editor gets the value', '<p>x</p>', render( 'EditorOption', [ 'key' => 'k', 'value' => '<p>x</p>' ] )->one( 'textarea#k' )->textContent );
check( 'html is printed as it is, without a label when there is none', render( 'HtmlOption', [ 'value' => '<em>x</em>', 'label' => '' ] )->has( 'td.wao-pl-0 > em' ) );

foreach ( [ 'admin-table', 'taxonomy' ] as $context ) {
    foreach ( [ [ [ 'value' => '1' ], '1' ], [ [ 'value' => '0' ], '0' ], [ [], '0' ], [ [ 'default' => '1' ], '1' ], [ [ 'value' => '0', 'default' => '1' ], '0' ] ] as [ $args, $expected ] ) {
        $field = render( 'BooleanCheckboxOption', $args + [ 'key' => 'k', 'context' => $context ] );
        check( "checkbox $context " . json_encode( $args ), $expected === $field->attr( 'input[type=hidden][name=k]', 'value' ) && ( '1' === $expected ) === $field->has( 'input#k[checked]' ) && [ 'key' => 'k' ] === $field->js( 'BooleanCheckboxOption' ) );
    }

    $field = render( 'ColorOption', [ 'context' => $context, 'key' => 'k', 'value' => '#abc' ] );
    check( "color $context", '#abc' === $field->attr( 'input[type=text]', 'value' ) && [ 'key' => 'k', 'type' => 'default' ] === $field->js( 'ColorOption' ) );
    $field = render( 'ColorOption', [ 'context' => $context, 'key' => 'k', 'value' => '#abc', 'type' => 'swatches', 'color_swatches' => [ '#abc' ] ] );
    check( "swatches $context", $field->has( '#wao-swatches-k' ) && [ 'key' => 'k', 'type' => 'swatches', 'swatches' => [ '#abc' ], 'value' => '#abc' ] === $field->js( 'ColorOption' ) );
    $field = render( 'ColorOption', [ 'context' => $context, 'type' => 'swatches', 'color_swatches' => 'red' ] );
    check( "swatches without a list say so, $context", $field->has( '.wao-error' ) && ! $field->has( '[name], script' ) );
}

// -------------------------------------------------------------- selects

$options = [ 'a' => 'A', 'b' => 'B', '0' => 'None' ];

foreach ( [ 'admin-table', 'taxonomy' ] as $context ) {
    $field = render( 'SelectOption', [ 'context' => $context, 'key' => 'k', 'options' => $options, 'value' => 'b' ] );
    same( "select $context", [ [ 'b' ], 'B', 3 ], [ $field->selected(), $field->text( 'option[selected]' ), count( $field->all( 'option' ) ) ] );

    $field = render( 'SelectOption', [ 'context' => $context, 'key' => 'k', 'options' => $options, 'value' => [ 'a', 'b' ], 'multiple' => true, 'format' => 'checkboxes' ] );
    same( "select checkboxes $context", [ 'a', 'b' ], array_map( fn( $box ) => $box->getAttribute( 'value' ), $field->all( 'input[name="k[]"][checked]' ) ) );
    check( "an empty value is posted when none is checked, $context", '' === $field->attr( 'input[type=hidden][name=k]', 'value' ) && ! $field->has( 'select, script' ) );

    $field = render( 'SelectOption', [ 'context' => $context, 'key' => 'k', 'options' => $options, 'value' => 'a', 'multiple' => true ] );
    same( "a multiple select needs a list, $context", LIST_ERROR, $field->text( '.wao-error' ) );
}
same( "a select keeps a saved '0'", [ '0' ], render( 'SelectOption', [ 'options' => $options, 'value' => '0', 'default' => 'a' ] )->selected() );
same( 'a select uses its default', [ 'a' ], render( 'SelectOption', [ 'options' => $options, 'default' => 'a' ] )->selected() );
same( 'a single select is enhanced', [ 'key' => 'k', 'mode' => 'single' ], render( 'SelectOption', [ 'key' => 'k', 'options' => $options ] )->js( 'SelectOption' ) );
check( 'a native one is not', ! render( 'SelectOption', [ 'options' => $options, 'native' => true ] )->has( '.select2, script' ) );
check( 'nor one on a term screen', ! render( 'SelectOption', [ 'options' => $options, 'context' => 'taxonomy' ] )->has( '.select2, script' ) );

$field = render( 'SelectOption', [ 'key' => 'k', 'options' => [ 'a' => 'A' ], 'value' => [ 'a' ], 'multiple' => true, 'placeholder' => 'Pick' ] );
same( 'a list select', [ 'key' => 'k', 'mode' => 'multiple', 'items' => [ 'a' ], 'options' => [ 'a' => 'A' ], 'placeholder' => 'Pick' ], $field->js( 'SelectOption' ) );
same( 'its placeholder is the first option', 'Pick', $field->text( '#k-wrap.wao-vue-wrap option[value=""][disabled]' ) );
check( 'and it posts JSON', $field->has( 'input[type=hidden][name=k]' ) && str_contains( $field->html, ':value="json"' ) );

$field = render( 'PostTypeSelectOption', [ 'key' => 'k', 'post_type' => 'book', 'value' => '12', 'query_args' => [ 'post_status' => 'draft', 'order' => 'DESC' ] ] );
same( 'posts', [ [ '12' ], 'Select book...', 'First post' ], [ $field->selected(), $field->text( 'option[value=""]' ), $field->text( 'option[value="11"]' ) ] );
$query = end( $GLOBALS['queries'] );
same( 'the post query', [ 'book', 'draft', 'DESC', -1, false, false ], [ $query['post_type'], $query['post_status'], $query['order'], $query['posts_per_page'], $query['update_post_meta_cache'], $query['update_post_term_cache'] ] );
same( 'an unknown post type is called a post', 'Select post...', render( 'PostTypeSelectOption', [ 'post_type' => 'missing' ] )->text( 'option' ) );

$field = render( 'TaxonomySelectOption', [ 'key' => 'k', 'taxonomy' => 'genre', 'value' => 22 ] );
same( 'terms', [ [ '22' ], 'Select Book...', 'Red' ], [ $field->selected(), $field->text( 'option[value=""]' ), $field->text( 'option[value="21"]' ) ] );
$field = render( 'TaxonomySelectOption', [ 'key' => 'k', 'taxonomy' => 'genre', 'value' => [ '22' ], 'multiple' => true, 'format' => 'checkboxes' ] );
same( 'term checkboxes have no placeholder', [ [ '21', false ], [ '22', true ] ], array_map( fn( $box ) => [ $box->getAttribute( 'value' ), $box->hasAttribute( 'checked' ) ], $field->all( 'input[type=checkbox]' ) ) );
foreach ( [ [ 'taxonomy' => 'gone' ], [] ] as $args ) {
    foreach ( [ false, true ] as $multiple ) {
        $field = render( 'TaxonomySelectOption', $args + [ 'multiple' => $multiple, 'value' => $multiple ? [] : '' ] );
        check( 'a taxonomy that is not registered has no terms ' . json_encode( [ $args, $multiple ] ), 'Select term...' === $field->text( 'option' ) && 1 === count( $field->all( 'option' ) ) );
    }
}

$field = render( 'UserSelectOption', [ 'key' => 'k', 'value' => 32, 'role' => 'editor', 'meta_key' => 'm' ] );
same( 'users', [ [ '32' ], 'Select user...', 'Ann | user@example.com | Ann Ann' ], [ $field->selected(), $field->text( 'option[value=""]' ), $field->text( 'option[value="31"]' ) ] );
same( 'the user query', [ 'editor', 'm' ], [ end( $GLOBALS['queries'] )['role'], end( $GLOBALS['queries'] )['meta_key'] ] );

foreach ( [ 'PostTypeSelectOption' => [ 'post_type' => 'book' ], 'TaxonomySelectOption' => [ 'taxonomy' => 'genre' ], 'UserSelectOption' => [] ] as $class => $args ) {
    $args += [ 'key' => 'k', 'multiple' => true ];
    $field = render( $class, $args + [ 'value' => [ 1, 2 ] ] );
    $js = $field->js( $class );
    check( "$class as a list", 'multiple' === $js['mode'] && [ 1, 2 ] === $js['items'] && 3 === count( $js['options'] ) && 1 === count( $field->all( 'script' ) ), $js );
    same( "$class says when nothing is selected", 'UserSelectOption' === $class ? 'No users have been selected.' : 'No books have been selected.', $field->text( '.wao-items > p' ) );
    same( "$class needs a list", LIST_ERROR, render( $class, $args + [ 'value' => '1' ] )->text( '.wao-error' ) );
    same( "$class single is enhanced", [ 'key' => 'k', 'mode' => 'single' ], render( $class, [ 'multiple' => false ] + $args )->js( $class ) );
}

// ---------------------------------------------------------- attachments

foreach ( [ 'admin-table', 'taxonomy' ] as $context ) {
    $field = render( 'AttachmentOption', [ 'context' => $context, 'key' => 'k', 'value' => [ '5', '6' ], 'multiple' => true, 'media_types' => [ 'video' ], 'label' => 'L' ] );
    $js = $field->js( 'AttachmentOption' );
    check( "attachments $context", [ 5, 6 ] === $js['ids'] && 5 === $js['data'][0]['id'] && true === $js['multiple'] && [ 'video' ] === $js['mediaTypes'] && $field->has( '#k .wao-drag-handle' ), $js );
    check( "one attachment cannot be reordered, $context", ! render( 'AttachmentOption', [ 'context' => $context, 'value' => [ 5 ] ] )->has( '.wao-drag-handle' ) );
    same( "attachments need a list, $context", LIST_ERROR, render( 'AttachmentOption', [ 'context' => $context, 'key' => 'k', 'value' => '5' ] )->text( '.wao-error' ) );
}
check( 'the background color is printed when it is not white', str_contains( render( 'AttachmentOption', [ 'key' => 'k', 'value' => [], 'bg_color' => '#000' ] )->text( 'style' ), 'background-color: #000;' ) );
check( 'and white is not', ! render( 'AttachmentOption', [ 'value' => [] ] )->has( 'style' ) );

// ------------------------------------------------------ dates, duration

same( 'date and time', [ 'key' => 'k', 'mode' => 'single', 'date' => '2026-03-04', 'time' => '05:06' ], render( 'DateTimeOption', [ 'key' => 'k', 'value' => '2026-03-04 05:06:07' ] )->js( 'DateTimeOption' ) );
$field = render( 'DateTimeOption', [ 'value' => '2026-03-04 05:06:07', 'seconds' => true ] );
check( 'with seconds', '05:06:07' === $field->js( 'DateTimeOption' )['time'] && '1' === $field->attr( 'input[type=time]', 'step' ) );
foreach ( [ '', 'not a date' ] as $value ) {
    $js = render( 'DateTimeOption', [ 'value' => $value ] )->js( 'DateTimeOption' );
    same( "no date in '$value'", [ '', '' ], [ $js['date'], $js['time'] ] );
}
$items = render( 'DateTimeOption', [ 'multiple' => true, 'value' => [ '2026-03-04 05:06', '', 'bad' ] ] )->js( 'DateTimeOption' )['items'];
same( 'several dates', [ [ '2026-03-04', '05:06' ], [ '', '' ], [ '', '' ] ], array_map( fn( $item ) => [ $item['date'], $item['time'] ], $items ) );
same( 'each with its own id', 3, count( array_unique( array_column( $items, '_uid' ) ) ) );
same( 'several dates need a list', LIST_ERROR, render( 'DateTimeOption', [ 'key' => 'k', 'multiple' => true, 'value' => 'x' ] )->text( '.wao-error' ) );

$range = [ '2026-01-02 03:04', '2026-05-06 07:08' ];
$read  = fn( $field ) => array_map( fn( $item ) => [ $item['start_date'], $item['start_time'], $item['end_date'], $item['end_time'] ], $field->js( 'DateTimeRangeOption' )['items'] );
$dates = [ '2026-01-02', '03:04', '2026-05-06', '07:08' ];
same( 'a range is always one row', [ $dates ], $read( render( 'DateTimeRangeOption', [ 'value' => [ $range, $range ] ] ) ) );
same( 'even when empty', [ [ '', '', '', '' ] ], $read( render( 'DateTimeRangeOption', [ 'value' => [] ] ) ) );
same( 'several ranges', [ $dates, [ '', '', '', '' ] ], $read( render( 'DateTimeRangeOption', [ 'multiple' => true, 'value' => [ $range, 'bad', [] ] ] ) ) );
same( 'a range needs a list', LIST_ERROR, render( 'DateTimeRangeOption', [ 'key' => 'k', 'value' => 'x' ] )->text( '.wao-error' ) );
same( 'duration', [ 'key' => 'k', 'value' => '90' ], render( 'DurationOption', [ 'key' => 'k', 'value' => '90' ] )->js( 'DurationOption' ) );

// --------------------------------------------------------- JSON options

$columns = [
    [ 'key' => 'name', 'label' => 'Name', 'width' => '2fr' ],
    [ 'key' => 'first-name', 'type' => 'textarea' ],
    [ 'key' => 'size', 'type' => 'select', 'options' => [ 's' => 'Small' ] ],
    [ 'key' => 'tags', 'type' => 'checkboxes', 'options' => [ 't' => 'Tag' ] ],
    [ 'key' => 'count', 'type' => 'number' ],
    [ 'key' => 'odd', 'type' => 'file' ],
    [ 'label' => 'No key' ],
];
foreach ( [ 'admin-table', 'taxonomy' ] as $context ) {
    $field = render( 'JsonRepeaterOption', [ 'context' => $context, 'key' => 'k', 'fields' => $columns, 'value' => [ [ 'name' => 5, 'tags' => 'x', 'gone' => 1 ], 'bad', [ 'tags' => [ 3 => 't' ], 'name' => [] ] ], 'add_text' => 'More', 'empty_text' => 'Nothing' ] );
    same( "repeater rows get every column and nothing else, $context", [
        [ 'name' => '5', 'first-name' => '', 'size' => '', 'tags' => [], 'count' => '', 'odd' => '' ],
        [ 'name' => '', 'first-name' => '', 'size' => '', 'tags' => [ 't' ], 'count' => '', 'odd' => '' ],
    ], $field->js( 'JsonRepeaterOption' )['items'] );
    same( "repeater columns are bound to the row, $context", [ 'item.name', 'item["first-name"]', 'item.size', 'item.tags', 'item.count', 'item.odd' ], array_map( fn( $input ) => $input->getAttribute( 'v-model' ), array_values( array_filter( $field->all( '#k input, #k textarea, #k select' ), fn( $input ) => $input->hasAttribute( 'v-model' ) ) ) ) );
    check( "repeater input types and texts, $context", $field->has( 'input[type=number][step=any]' ) && 2 === count( $field->all( '#k input[type=text]' ) ) && 'More' === $field->text( '#k > .wao-repeater-wrap > button' ) && 'Nothing' === $field->text( '.wao-items > p' ) && 'grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr;' === $field->attr( '.wao-repeater-grid', 'style' ), $field->html );
    same( "a repeater needs a list, $context", LIST_ERROR, render( 'JsonRepeaterOption', [ 'context' => $context, 'key' => 'k', 'value' => '[]' ] )->text( '.wao-error' ) );
}
foreach ( $samples as $class ) {
    same( "$class gets its rows", [ 'key' => 'k', 'items' => [ [ 'id' => 1 ] ] ], render( $class, [ 'key' => 'k', 'value' => [ [ 'id' => 1 ] ] ] )->js( $class ) );
    $field = render( $class, [ 'key' => 'k', 'value' => '{}' ] );
    check( "$class needs a list", LIST_ERROR === $field->text( '.wao-error' ) && ! $field->has( 'script' ) );
}
