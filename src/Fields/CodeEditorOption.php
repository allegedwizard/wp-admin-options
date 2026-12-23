<?php
namespace AllegedWizard\WPAdminOptions\Fields;

/**
 * Code editor with syntax highlighting, line numbers, bracket matching
 * and linting, for fields that hold HTML, CSS, JavaScript, JSON or PHP.
 *
 * Built on the CodeMirror editor WordPress core ships for its own code
 * screens (Customizer > Additional CSS, the theme and plugin file
 * editors), loaded through `wp_enqueue_code_editor()`. Nothing extra is
 * vendored, the linters (HTMLHint, CSSLint, JSHint) come with it, and
 * the field respects the user's "Disable syntax highlighting" profile
 * preference: with it on (or if the editor cannot load) the field
 * stays a plain monospace textarea that posts the same value.
 *
 * The value posts as a normal textarea named after `key`; CodeMirror
 * writes back to it on every change, so any submit path sees the
 * current code. Fields inside a collapsed `OptionsContainer` refresh
 * themselves the first time they become visible (CodeMirror cannot
 * measure a hidden element).
 *
 * Args (on top of the common ones):
 *   - `language`: html (default), css, scss, javascript / js, json,
 *     php, xml, or any MIME type CodeMirror knows (e.g. `text/x-sql`).
 *   - `rows`: visible height in lines (default 4, from the base class;
 *     the editor is never shorter than 8 lines).
 *   - `editor_settings`: extra `codemirror` options merged over the
 *     WordPress defaults (e.g. `['lineWrapping' => false]`).
 */
class CodeEditorOption extends AbstractAdminOption
{
    const LANGUAGES = [
        'html'       => 'text/html',
        'css'        => 'text/css',
        'scss'       => 'text/x-scss',
        'javascript' => 'text/javascript',
        'js'         => 'text/javascript',
        'json'       => 'application/json',
        'php'        => 'application/x-httpd-php',
        'xml'        => 'application/xml',
    ];

    /**
     * MIME type for the configured language.
     *
     * @return string
     */
    protected function mime_type() {
        $language = strtolower( trim( (string) $this->args['language'] ) );
        return self::LANGUAGES[ $language ] ?? ( false !== strpos( $language, '/' ) ? $language : 'text/html' );
    }

    /**
     * Enqueue WordPress's code editor for this field's language.
     *
     * @return array|false Editor settings, or false when syntax
     *                     highlighting is unavailable or switched off.
     */
    protected function editor_settings() {
        if ( ! function_exists( 'wp_enqueue_code_editor' ) ) {
            return false;
        }
        $codemirror = [
            'lineWrapping' => true,
            'readOnly'     => $this->args['readonly'] ? 'nocursor' : false,
        ];
        $extra = is_array( $this->args['editor_settings'] ) ? $this->args['editor_settings'] : [];
        return wp_enqueue_code_editor( [
            'type'       => $this->mime_type(),
            'codemirror' => array_merge( $codemirror, $extra ),
        ] );
    }

    protected function render_editor_content() {
        $key       = esc_attr( $this->args['key'] );
        $readonly  = $this->args['readonly'];
        $rows      = max( 8, (int) $this->args['rows'] );
        $css       = trim( implode( ' ', array_merge( (array) $this->args['css_classes'], [ 'wao-code-editor' ] ) ) );
        $settings  = $this->editor_settings();
        $language  = esc_attr( strtolower( (string) $this->args['language'] ) );
        ?>
        <div class="wao-code-editor-wrap" data-language="<?= $language; ?>" style="--wao-code-editor-height: <?= esc_attr( $rows * 20 + 16 ); ?>px;">
            <textarea
                id="<?= $key; ?>"
                name="<?= $key; ?>"
                rows="<?= esc_attr( $rows ); ?>"
                class="<?= esc_attr( $css ); ?>"
                spellcheck="false"
                <?php if ( $readonly ) : ?>readonly="readonly"<?php endif; ?>
                ><?= esc_textarea( (string) $this->args['value'] ); ?></textarea>
        </div>
        <?php if ( $settings ) : ?>
        <script>
        jQuery( function() {
            if ( ! window.wp || ! wp.codeEditor ) {
                return;
            }
            const instance = wp.codeEditor.initialize( <?= wp_json_encode( $this->args['key'], JSON_HEX_TAG ); ?>, <?= wp_json_encode( $settings, JSON_HEX_TAG ); ?> );
            const cm = instance.codemirror;
            // CodeMirror hides the textarea inline, but `.wao-input`
            // forces display with !important; the ready class lets the
            // stylesheet hide it with matching force.
            cm.getTextArea().parentNode.classList.add( 'wao-code-editor-ready' );
            // Keep the textarea current for every submit path (including
            // scripts that serialize the form without a submit event).
            cm.on( 'change', function() {
                cm.save();
            } );
            // A field inside a collapsed container was laid out while
            // hidden; refresh once it is actually visible.
            if ( 'IntersectionObserver' in window ) {
                const observer = new IntersectionObserver( function( entries ) {
                    entries.forEach( function( entry ) {
                        if ( entry.isIntersecting ) {
                            cm.refresh();
                        }
                    } );
                } );
                observer.observe( cm.getWrapperElement() );
            }
        } );
        </script>
        <?php endif;
    }

    public function render_taxonomy_field() {
        $key         = esc_attr( $this->args['key'] );
        $description = trim( (string) $this->args['description'] );
        ?>
        <div class="form-field" id="row-<?= $key; ?>">
            <?php $this->render_option_label( false ); ?>
            <?php $this->render_editor_content(); ?>
            <?php
            if ( ! empty( $description ) ) {
                printf( '<p>%s</p>', $description );
            }
            ?>
        </div>
        <?php
    }

    public function render_admin_table() {
        $key         = esc_attr( $this->args['key'] );
        $description = trim( (string) $this->args['description'] );
        ?>
        <tr id="row-<?= $key; ?>">
            <?php $this->render_option_label(); ?>
            <td>
                <?php $this->render_editor_content(); ?>
                <?php
                if ( ! empty( $description ) ) {
                    printf( '<p class="description">%s</p>', $description );
                }
                ?>
            </td>
        </tr>
        <?php
    }
}
