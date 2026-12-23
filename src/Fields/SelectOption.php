<?php

namespace AllegedWizard\WPAdminOptions\Fields;

class SelectOption extends AbstractAdminOption
{
    protected $option_args = [];

    public function render_admin_table() {
        $multiple = $this->args['multiple'];
        if ( $multiple ) {
            if ( 'checkboxes' === $this->args['format'] ) {
                $this->render_checkboxes();
            } else {
                $this->render_multiple();
            }
        } else {
            $this->render_single();
        }
    }

    public function get_args() {

        if ( !empty( $this->option_args ) ) {
            return $this->option_args;
        }

        $value = $this->args['value'];
        $options = $this->args['options'];
        $key = esc_attr( $this->args['key'] );
        $label = esc_html( $this->args['label'] );
        $description = trim( $this->args['description'] );
        $css_classes = esc_attr( trim( implode( ' ', $this->args['css_classes'] ) ) );

        $this->option_args = [
            'value' => $value,
            'key' => $key,
            'label' => $label,
            'description' => $description,
            'css_classes' => $css_classes,
            'options' => $options,
        ];

        return $this->option_args;
    }

    public function render_single() {
        $value = $this->args['value'];
        $options = $this->args['options'];
        $key = esc_attr( $this->args['key'] );
        $description = trim( $this->args['description'] );
        $css_classes = esc_attr( trim( implode( ' ', $this->args['css_classes'] ) ) );
        $native = ! empty( $this->args['native'] );
        ?>
        <tr>
            <?php $this->render_option_label(); ?>
            <td id="<?= $key; ?>-wrap">
                <select
                    id="<?= $key; ?>"
                    name="<?= $key; ?>"
                    class="<?= $css_classes; ?><?= $native ? '' : ' select2'; ?>">
                    <?php
                    foreach ( $options as $_value => $label ) {
                        $selected = $value == $_value ? ' selected="selected"' : '';
                        $_value = esc_attr( $_value );
                        $label = esc_html( $label );
                        printf( '<option value="%s"%s>%s</option>', $_value, $selected, $label );
                    }
                    ?>
                </select>
                <?php
                if ( !empty( $description ) ) {
                    printf( '<p><code>%s</code></p>', $description );
                }
                ?>
            </td>
        </tr>
        <?php
        if ( ! $native ) {
            $this->maybe_trigger_select2();
        }
    }

    /**
     * Taxonomy context (the add and edit term screens). Single mode renders
     * a plain <select>: WordPress clears and re-reads the "add term" form
     * with its own script, which a select2-enhanced control does not
     * survive. Multiple mode renders the checkbox group, whatever `format`
     * says, because the Vue list needs the table layout.
     */
    public function render_taxonomy_field() {
        $key = esc_attr( $this->args['key'] );
        $description = trim( $this->args['description'] );

        if ( $this->args['multiple'] ) {
            if ( $this->render_array_error() ) return;
            $values = (array) $this->args['value'];
            ?>
            <div class="form-field" id="row-<?= $key; ?>">
                <?php $this->render_option_label( false ); ?>
                <div class="wao-checkbox-group" id="<?= $key; ?>-wrap">
                    <input type="hidden" name="<?= $key; ?>" value="">
                    <?php
                    foreach ( $this->args['options'] as $_value => $label ) {
                        $checked = in_array( $_value, $values ) ? ' checked="checked"' : '';
                        printf(
                            '<label class="wao-checkbox-item"><input type="checkbox" class="wao-checkbox" name="%s[]" value="%s"%s><span class="wao-checkbox-text">%s</span></label>',
                            $key,
                            esc_attr( $_value ),
                            $checked,
                            esc_html( $label )
                        );
                    }
                    ?>
                </div>
                <?php
                if ( !empty( $description ) ) {
                    printf( '<p>%s</p>', $description );
                }
                ?>
            </div>
            <?php
            return;
        }

        $value = $this->args['value'];
        $css_classes = esc_attr( trim( implode( ' ', $this->args['css_classes'] ) ) );
        ?>
        <div class="form-field" id="row-<?= $key; ?>">
            <?php $this->render_option_label( false ); ?>
            <select id="<?= $key; ?>" name="<?= $key; ?>" class="<?= $css_classes; ?>">
                <?php
                foreach ( $this->args['options'] as $_value => $label ) {
                    $selected = $value == $_value ? ' selected="selected"' : '';
                    printf( '<option value="%s"%s>%s</option>', esc_attr( $_value ), $selected, esc_html( $label ) );
                }
                ?>
            </select>
            <?php
            if ( !empty( $description ) ) {
                printf( '<p>%s</p>', $description );
            }
            ?>
        </div>
        <?php
    }

    /**
     * Multiple selection rendered as a plain checkbox group.
     *
     * Posts natively as `{key}[]` (an array of checked values). A hidden
     * sentinel input named `{key}` precedes the checkboxes so an
     * all-unchecked state still posts the key (as an empty string), letting
     * consumers clear the stored value.
     */
    public function render_checkboxes() {
        if ( $this->render_array_error() ) return;
        $args = $this->get_args();
        $key = esc_attr( $args['key'] );
        $values = (array) $args['value'];

        ?>
        <tr id="row-<?= $key; ?>">
            <?php $this->render_option_label(); ?>
            <td id="<?= $key; ?>-wrap">
                <div class="wao-checkbox-group">
                    <input type="hidden" name="<?= $key; ?>" value="">
                    <?php
                    foreach ( $args['options'] as $_value => $label ) {
                        $checked = in_array( $_value, $values ) ? ' checked="checked"' : '';
                        printf(
                            '<label class="wao-checkbox-item"><input type="checkbox" class="wao-checkbox" name="%s[]" value="%s"%s><span class="wao-checkbox-text">%s</span></label>',
                            $key,
                            esc_attr( $_value ),
                            $checked,
                            esc_html( $label )
                        );
                    }
                    ?>
                </div>
                <?php
                if ( !empty( $args['description'] ) ) {
                    printf( '<p><code>%s</code></p>', $args['description'] );
                }
                ?>
            </td>
        </tr>
        <?php
    }

    public function render_multiple() {
        if ( $this->render_array_error() ) return;
        $args = $this->get_args();
        $key = esc_attr( $args['key'] );

        ?>
        <tr id="row-<?= $key; ?>">
            <?php $this->render_option_label(); ?>
            <td id="<?= $args['key']; ?>-wrap" class="wao-vue-wrap">
                <div class="wao-post-control">
                    <select
                        id="<?= $args['key']; ?>"
                        name="<?= $args['key']; ?>"
                        class="<?= $args['css_classes']; ?> select2"
                        v-model="selectedPost">
                        <?php $placeholder = ! empty( $this->args['placeholder'] ) ? esc_html( $this->args['placeholder'] ) : 'Choose option...'; ?>
                        <option value="" disabled><?= static::vue_text( $placeholder ); ?></option>
                        <?php
                        foreach ( $args['options'] as $_value => $label ) {
                            $selected = $args['value'] == $_value ? ' selected="selected"' : '';
                            $_value = esc_attr( $_value );
                            $label = static::vue_text( esc_html( $label ) );
                            printf( '<option value="%s"%s>%s</option>', $_value, $selected, $label );
                        }
                        ?>
                    </select>
                    <button type="button" class="button" @click="addItem()">Add</button>
                </div>
                <hr>
                <div class="wao-items">
                    <p v-if="!items.length">
                        No items have been selected.
                    </p>
                    <div v-for="(item, i) in items" class="wao-item" :key="item"
                         :class="{'wao-dragging': dragIndex === i, 'wao-dragover': dragOverIndex === i}"
                         draggable="true"
                         @dragstart="dragStart(i, $event)"
                         @dragover.prevent="dragOver(i)"
                         @drop="drop(i)"
                         @dragend="dragEnd">
                        <div class="wao-item-row">
                            <span class="wao-drag-handle" title="Drag to reorder">&#x2630;</span>
                            <span class="wao-item-content" v-html="formatPostTitle(item)"></span>
                            <div class="wao-controls">
                                <button type="button" class="button" :disabled="!canMoveUp(item)" @click="moveUp(item)">&#x25B2;</button>
                                <button type="button" class="button" :disabled="!canMoveDown(item)" @click="moveDown(item)">&#x25BC;</button>
                                <button type="button" class="button" @click="removeItem(item)">×</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                if ( !empty( $args['description'] ) ) {
                    printf( '<p><code>%s</code></p>', static::vue_text( $args['description'] ) );
                }
                ?>
                <input type="hidden" name="<?= $args['key']; ?>" :value="json">
            </td>
        </tr>
        <?php
        add_action( 'admin_footer', [$this, 'render_scripts'] );
    }

    public function render_scripts() {
        $key = esc_attr( $this->args['key'] );
        ?>
        <script>window.addEventListener('load', function() {
            <?php $args = [ 'key' => $key, 'mode' => 'multiple', 'items' => $this->get_args()['value'], 'options' => $this->get_args()['options'], 'placeholder' => ! empty( $this->args['placeholder'] ) ? $this->args['placeholder'] : 'Choose option...' ]; ?>
            WPAdminOptions.SelectOption(<?= wp_json_encode( $args, JSON_HEX_TAG ); ?>);
        });</script>
        <?php
    }


    ////////
    protected function maybe_trigger_select2() {
        add_action( 'admin_footer', [$this, 'trigger_select2'] );
    }

    public function trigger_select2() {
        $key = $this->args['key'];
        ?>
        <script>window.addEventListener('load', function() {
            <?php $args = [ 'key' => $key, 'mode' => 'single' ]; ?>
            WPAdminOptions.SelectOption(<?= wp_json_encode( $args, JSON_HEX_TAG ); ?>);
        });</script>
        <?php
    }
}