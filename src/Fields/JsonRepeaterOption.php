<?php
namespace AllegedWizard\WPAdminOptions\Fields;

/**
 * A repeatable list of rows, each row made of the columns declared in
 * `fields`, stored as a JSON array of objects. Rows can be added, removed,
 * reordered with the arrows or by drag and drop.
 *
 * Args (in addition to the AbstractAdminOption defaults):
 *
 *   'fields' => [
 *       [
 *           'key'         => 'name',                 // property on each row object
 *           'label'       => 'Name',
 *           'type'        => 'text',                 // text | textarea | number | url | time | date | select | checkboxes
 *           'placeholder' => '',
 *           'options'     => [ 'value' => 'Label' ], // select and checkboxes
 *           'width'       => '2fr',                  // optional CSS grid track for this column
 *       ],
 *   ],
 *   'add_text'   => 'Add row',
 *   'empty_text' => 'No rows have been added.',
 *
 * `value` must be an array of associative arrays (one per row). Rows post as
 * JSON in a hidden input named after `key`; decode with json_decode( $value, true ).
 * A `checkboxes` column holds an array of the checked option values.
 */
class JsonRepeaterOption extends AbstractAdminOption
{
    const TYPES = [ 'text', 'textarea', 'number', 'url', 'time', 'date', 'select', 'checkboxes' ];

    /**
     * Column definitions normalized with defaults.
     *
     * @return array
     */
    protected function get_fields() {
        $fields = [];
        $raw = isset( $this->args['fields'] ) && is_array( $this->args['fields'] ) ? $this->args['fields'] : [];
        foreach ( $raw as $field ) {
            if ( empty( $field['key'] ) ) {
                continue;
            }
            $type = isset( $field['type'] ) && in_array( $field['type'], static::TYPES, true ) ? $field['type'] : 'text';
            $fields[] = [
                'key'         => (string) $field['key'],
                'label'       => isset( $field['label'] ) ? (string) $field['label'] : (string) $field['key'],
                'type'        => $type,
                'placeholder' => isset( $field['placeholder'] ) ? (string) $field['placeholder'] : '',
                'options'     => isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : [],
                'width'       => isset( $field['width'] ) ? (string) $field['width'] : '',
            ];
        }
        return $fields;
    }

    /**
     * Rows normalized so every declared column exists on every row.
     *
     * @return array
     */
    protected function get_rows() {
        $rows = [];
        $value = is_array( $this->args['value'] ) ? $this->args['value'] : [];
        $fields = $this->get_fields();
        foreach ( $value as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }
            $normalized = [];
            foreach ( $fields as $field ) {
                $key = $field['key'];
                if ( 'checkboxes' === $field['type'] ) {
                    $normalized[ $key ] = isset( $row[ $key ] ) && is_array( $row[ $key ] ) ? array_values( $row[ $key ] ) : [];
                } else {
                    $normalized[ $key ] = isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? (string) $row[ $key ] : '';
                }
            }
            $rows[] = $normalized;
        }
        return $rows;
    }

    protected function grid_style() {
        $tracks = [];
        foreach ( $this->get_fields() as $field ) {
            $tracks[] = '' !== $field['width'] ? $field['width'] : '1fr';
        }
        return 'grid-template-columns: ' . esc_attr( implode( ' ', $tracks ) ) . ';';
    }

    /**
     * The Vue expression for one column of a row: `item.name`, or
     * `item["first-name"]` for a key that is not a JavaScript name.
     *
     * @param string $key
     * @return string Escaped for an attribute.
     */
    protected function column_model( $key ) {
        if ( preg_match( '/^[\p{L}_$][\p{L}\p{N}_$]*$/Du', $key ) ) {
            return 'item.' . esc_attr( $key );
        }
        return esc_attr( 'item[' . wp_json_encode( $key ) . ']' );
    }

    protected function render_column( $field ) {
        $label = static::vue_text( esc_html( $field['label'] ) );
        $model = $this->column_model( $field['key'] );
        $placeholder = esc_attr( $field['placeholder'] );
        $type = esc_attr( $field['type'] );
        ?>
        <label class="wao-field wao-repeater-field wao-repeater-field-<?= $type; ?>">
            <span class="wao-field-label"><?= $label; ?></span>
            <?php if ( 'textarea' === $field['type'] ) : ?>
                <textarea placeholder="<?= $placeholder; ?>" v-model="<?= $model; ?>" class="widefat"></textarea>
            <?php elseif ( 'select' === $field['type'] ) : ?>
                <select v-model="<?= $model; ?>" class="widefat">
                    <option value=""><?= '' !== $placeholder ? static::vue_text( $placeholder ) : 'Select...'; ?></option>
                    <?php foreach ( $field['options'] as $_value => $_label ) : ?>
                        <option value="<?= esc_attr( $_value ); ?>"><?= static::vue_text( esc_html( $_label ) ); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ( 'checkboxes' === $field['type'] ) : ?>
                <span class="wao-repeater-checkboxes">
                    <?php foreach ( $field['options'] as $_value => $_label ) : ?>
                        <label class="wao-repeater-checkbox">
                            <input type="checkbox" value="<?= esc_attr( $_value ); ?>" v-model="<?= $model; ?>">
                            <span><?= static::vue_text( esc_html( $_label ) ); ?></span>
                        </label>
                    <?php endforeach; ?>
                </span>
            <?php else : ?>
                <input type="<?= $type; ?>" placeholder="<?= $placeholder; ?>" v-model="<?= $model; ?>" class="widefat"<?= 'number' === $field['type'] ? ' step="any"' : ''; ?>>
            <?php endif; ?>
        </label>
        <?php
    }

    public function render_html() {
        $add_text = ! empty( $this->args['add_text'] ) ? esc_html( $this->args['add_text'] ) : 'Add row';
        $empty_text = ! empty( $this->args['empty_text'] ) ? esc_html( $this->args['empty_text'] ) : 'No rows have been added.';
        $fields = $this->get_fields();
        ?>
        <div class="wao-repeater-wrap">

            <button type="button" class="button" @click="addItem()"><?= static::vue_text( $add_text ); ?></button>

            <hr>

            <div class="wao-items">

                <p v-if="!items.length"><?= static::vue_text( $empty_text ); ?></p>

                <div v-for="(item, i) in items" class="wao-item"
                     :class="{'wao-dragging': dragIndex === i, 'wao-dragover': dragOverIndex === i}"
                     draggable="true"
                     @dragstart="dragStart(i, $event)"
                     @dragover.prevent="dragOver(i)"
                     @drop="drop(i)"
                     @dragend="dragEnd">

                    <div class="wao-item-row">
                        <span class="wao-drag-handle" title="Drag to reorder">&#x2630;</span>
                        <div class="wao-controls">
                            <button type="button" class="button" :disabled="!canMoveUp(item)" @click="moveUp(item)">&#x25B2;</button>
                            <button type="button" class="button" :disabled="!canMoveDown(item)" @click="moveDown(item)">&#x25BC;</button>
                            <button type="button" class="button" @click="removeItem(item)">&times;</button>
                        </div>
                    </div>

                    <div class="wao-json-fields wao-repeater-grid" style="<?= $this->grid_style(); ?>">
                        <?php foreach ( $fields as $field ) {
                            $this->render_column( $field );
                        } ?>
                    </div>

                </div>
            </div>
        </div>
        <?php
    }

    public function render_taxonomy_field() {
        if ( $this->render_array_error() ) return;
        $key = esc_attr( $this->args['key'] );
        $description = trim( $this->args['description'] );
        ?>
        <div class="form-field" id="row-<?= $key; ?>">
            <?php $this->render_option_label( false ); ?>
            <div id="<?= $key; ?>">
                <?php $this->render_html(); ?>
                <input type="hidden" name="<?= $key; ?>" :value="json">
            </div>
            <?php
            if ( ! empty( $description ) ) {
                printf( '<p>%s</p>', $description );
            }
            ?>
        </div>
        <?php
        add_action( 'admin_footer', [ $this, 'render_script' ] );
    }

    public function render_admin_table() {
        if ( $this->render_array_error() ) return;
        $key = esc_attr( $this->args['key'] );
        $description = trim( $this->args['description'] );
        ?>
        <tr id="row-<?= $key; ?>">
            <?php $this->render_option_label(); ?>
            <td id="<?= $key; ?>">
                <?php $this->render_html(); ?>
                <input type="hidden" name="<?= $key; ?>" :value="json">
                <?php
                if ( ! empty( $description ) ) {
                    printf( '<p><code>%s</code></p>', static::vue_text( $description ) );
                }
                ?>
            </td>
        </tr>
        <?php
        add_action( 'admin_footer', [ $this, 'render_script' ] );
    }

    public function render_script() {
        $key = esc_attr( $this->args['key'] );
        $args = [
            'key'    => $key,
            'items'  => $this->get_rows(),
            'fields' => $this->get_fields(),
        ];
        ?>
        <script>window.addEventListener('load', function() {
            WPAdminOptions.JsonRepeaterOption(<?= wp_json_encode( $args, JSON_HEX_TAG ); ?>);
        });</script>
        <?php
    }
}
