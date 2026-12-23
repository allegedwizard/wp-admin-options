<?php
/**
 * OptionsContainer, OptionsRow and the page that shows every field.
 */

use AllegedWizard\WPAdminOptions\Bootstrap\WPAdminOptions;
use AllegedWizard\WPAdminOptions\Fields\InputOption;
use AllegedWizard\WPAdminOptions\Fields\PostTypeSelectOption;
use AllegedWizard\WPAdminOptions\Structure\OptionsRow;

load_library();

$two = function () {
    new InputOption( [ 'key' => 'one' ] );
    new InputOption( [ 'key' => 'two' ] );
};

// ------------------------------------------------------------ container

add_action( 'wao_options_container_body_start', function ( $args ) { echo '<i class="start">' . $args['key'] . '</i>'; } );
$field = render( 'OptionsContainer', [ 'key' => 'main', 'title' => 'Main', 'description' => 'About', 'fields' => $two ] );
unset( $GLOBALS['hooks']['wao_options_container_body_start'] );

same( 'the container holds its fields', 2, count( $field->all( '#wao-container-main .wao-container-body > table.wao-container-table tr' ) ) );
same( 'title and description', [ 'Main', 'About' ], [ $field->text( 'h3' ), $field->text( '.wao-container-desc' ) ] );
same( 'its script', [ 'key' => 'main' ], $field->js( 'OptionsContainer' ) );
same( 'a hook can add to the body', 'main', $field->text( '.wao-container-body > .start' ) );
same( 'and all four run', [ 1, 1, 1, 1 ], array_map( fn( $hook ) => did_action( "wao_options_container_$hook" ), [ 'before_render', 'body_start', 'body_end', 'after_render' ] ) );
check( 'open by default', ! $field->has( '.wao-collapsed' ) );
check( 'collapsed on request', render( 'OptionsContainer', [ 'collapsed' => true ] )->has( '.wao-container.wao-collapsed' ) );
check( 'no description, no fields', ! render( 'OptionsContainer', [ 'fields' => 'not callable' ] )->has( '.wao-container-desc, tr' ) );

// ------------------------------------------------------------------ row

$field = render( 'OptionsRow', [ 'key' => 'r', 'fields' => $two ] );
same( 'each field gets a column', [ 'one', 'two' ], array_map( fn( $input ) => $input->getAttribute( 'name' ), $field->all( '#wao-row-r .wao-column > table input' ) ) );
same( 'of equal width', 'grid-template-columns: repeat(2, minmax(0, 1fr));', $field->attr( '.wao-columns', 'style' ) );
same( 'or the widths asked for', 'grid-template-columns: 2fr 1fr;', render( 'OptionsRow', [ 'widths' => [ '2fr', '1fr' ], 'fields' => $two ] )->attr( '.wao-columns', 'style' ) );
same( 'more columns than asked for when there are more fields', 'grid-template-columns: repeat(2, minmax(0, 1fr));', render( 'OptionsRow', [ 'columns' => 1, 'fields' => $two ] )->attr( '.wao-columns', 'style' ) );
check( 'an empty row', ! render( 'OptionsRow', [ 'fields' => null ] )->has( '.wao-column' ) );

$field = render( 'OptionsRow', [ 'fields' => function () {
    echo '<script>/*first*/</script>';
    new InputOption( [ 'key' => 'one' ] );
    echo '<script>/*between*/</script>';
    echo '<tr id="outer"><td><table><tr><td></td></tr><tr id="inner"><td></td></tr></table></td></tr>';
    new PostTypeSelectOption( [ 'key' => 'three' ] );
    echo '<script>/*last*/</script>';
} ] );
same( 'a table inside a field does not split it', 3, count( $field->all( '.wao-column' ) ) );
check( 'and stays inside', $field->has( '#outer #inner' ) );
same( 'markup between the fields is kept in place', [ '/*first*/', '/*between*/' ], array_map( fn( $script ) => $script->textContent, $field->all( '.wao-column:first-child script' ) ) );
check( 'also after the last', str_contains( $field->html, '/*last*/' ) );

$field = render( 'OptionsContainer', [ 'key' => 'c', 'fields' => fn() => new OptionsRow( [ 'key' => 'r', 'fields' => $two ] ) ] );
check( 'a row inside a container', 2 === count( $field->all( '#wao-container-c #wao-row-r .wao-column input' ) ) );

// ---------------------------------------------------- the page of samples

$GLOBALS['hooks'] = [];
$page = new Rendered( output( fn() => WPAdminOptions::render_test_options() ), footer() );
check( 'the page of samples renders every group', count( $page->all( '.wao-container' ) ) > 10 && $page->has( 'body > #end-of-page' ) );
