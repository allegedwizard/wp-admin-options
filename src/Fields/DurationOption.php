<?php

namespace AllegedWizard\WPAdminOptions\Fields;

class DurationOption extends AbstractAdminOption
{
    protected $label_in_vue = true;

    public function render_admin_table() {
        $key = esc_attr( $this->args['key'] );
        $description = trim( $this->args['description'] );
        ?>
        <tr id="<?= $key; ?>">
            <?php $this->render_option_label(); ?>
            <td>
                <?php $this->render_html(); ?>
                <input type="hidden" name="<?= $key; ?>" :value="json">
                <?php
                if ( !empty( $description ) ) {
                    printf( '<p><code>%s</code></p>', static::vue_text( $description ) );
                }
                ?>
            </td>
        </tr>
        <?php
        add_action( 'admin_footer', [$this, 'render_script'] );
    }

    public function render_html() {
        ?>
        <div class="wao-duration">

            <template v-if="!custom">
                <label class="wao-duration-field">
                    <span class="wao-field-label">Hours</span>
                    <select v-model="hours">
                        <option v-for="v in options.hours" :value="v">{{ v }}</option>
                    </select>
                </label>

                <label class="wao-duration-field">
                    <span class="wao-field-label">Minutes</span>
                    <select v-model="minutes">
                        <option v-for="v in options.minutes" :value="v">{{ v }}</option>
                    </select>
                </label>
            </template>

            <template v-else>
                <label class="wao-duration-field">
                    <span class="wao-field-label">Hours</span>
                    <input type="number" v-model.number="hours" min="0" class="wao-input wao-duration-input">
                </label>

                <label class="wao-duration-field">
                    <span class="wao-field-label">Minutes</span>
                    <input type="number" v-model.number="minutes" min="0" max="59" class="wao-input wao-duration-input">
                </label>
            </template>

            <button type="button" class="button" @click="custom = !custom">{{ custom ? 'Presets' : 'Custom' }}</button>

        </div>
        <?php
    }

    public function render_script() {
        $key = esc_attr( $this->args['key'] );
        ?>
        <script>window.addEventListener('load', function() {
            <?php $args = [ 'key' => $key, 'value' => $this->args['value'] ]; ?>
            WPAdminOptions.DurationOption(<?= wp_json_encode( $args, JSON_HEX_TAG ); ?>);
        });</script>
        <?php
    }

}