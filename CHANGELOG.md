# Changelog

All notable changes to this project will be documented in this file.

## [1.5.4] - 2026-12-23

### Security
- Text in a Vue field can no longer run as code. The markup of these fields is a Vue template, and Vue runs whatever stands between double braces, which HTML escaping does not prevent: a user name, post title or term name such as `{{ ... }}` ran a script in the browser of whoever opened a screen with a `multiple` `UserSelectOption`, `PostTypeSelectOption`, `TaxonomySelectOption` or `SelectOption`. The same held for the label, help or description of `AttachmentOption`, `DateTimeOption`, `DateTimeRangeOption`, `DurationOption`, `JsonRepeaterOption` and the two JSON samples. The text is shown as before; only text with double braces is printed differently (an empty comment between them).
- The names of selected items in those lists are shown as text. They were inserted as HTML, so markup in a post title or user name ran. The item id in the edit and view links is encoded.
- Data for the scripts is printed with `<` and `>` encoded, so a value holding `<!--<script>` no longer breaks the rest of the page.

### Fixed
- A saved `'0'` is a value and is no longer replaced by `default`. A `BooleanCheckboxOption` with a default of 1 could not be shown switched off, and saving the screen switched it on again. An integer 0, `false`, `null` and an empty string still use the default.
- `min` and `max` of 0 are printed. The browser now enforces a minimum of 0 that was given before and ignored.
- `DateTimeOption` (single) and `DurationOption` print their `description`, which was accepted and ignored.
- `TaxonomySelectOption` with a taxonomy that is not registered shows an empty list instead of stopping the page with a fatal error.
- `JsonRepeaterOption` columns whose key is not a JavaScript name (`first-name`) work; they broke the field.
- `OptionsRow` keeps markup printed before or between its fields, as documented. It was dropped.
- The plural name of a post type or taxonomy is escaped in "No ... have been selected".
- Text that is not valid UTF-8 no longer leaves a field's script without its data.
- A child class may set its own `default`; it raised a warning.
- A copy in a directory whose name starts like the WordPress directory (`/site-lib` next to `/site`) is no longer taken for one inside it.

### Added
- `tests/`: an automated test suite, `php tests/run.php`. Composer leaves it out of installed copies (`.gitattributes`).

## [dev]

### Added
- `README.md` (installation, usage, fields, common arguments) and `LICENSE` (MIT, as `composer.json` already declared). No code change.

### Changed
- No more requests to a public CDN: Vue.js 3.5.22, Select2 4.0.13 and Spectrum 1.8.1 are shipped inside the package (`assets/vendor/`, with each library's MIT license file and a `README.md` recording version, npm source package, registry integrity hash and file checksums) and loaded from the package's own URL. They used to load from `cdnjs.cloudflare.com` on every admin screen that rendered a field, so the pickers came up empty when that host was unreachable (offline or firewalled sites, strict content security policies) and every page view called a third party. Same versions and same handles as before (`vue`, `select2`, `color-picker-spectrum`), so fields behave and look the same; the handles are still registered only when nothing else on the site registered them first. Spectrum now loads the unminified files its npm package publishes (cdnjs minified them itself) and is registered with its version (`1.8.1`) and a `jquery` dependency. The newest vendored copy still wins: the URLs are built by the Bootstrap class of the highest-version copy on the site, so its `assets/vendor/` files are the ones served. In test mode (package outside the WordPress installation) the three libraries are printed inline like the package's own CSS and JS. Nothing new is vendored for the default color picker, the code editor, the rich text editor or the media library: those keep using the copies WordPress ships (`wp-color-picker`, `wp_enqueue_code_editor()`, `wp_editor()`, `wp_enqueue_media()`), as does jQuery. Plugins need no code change, only a `composer update`. `src/version.php` 1.5.3.

### Added
- `wp_admin_options_vendor_asset_url` filter: point one of the vendored libraries at another URL (a site-wide copy, a CDN, a different build). Arguments: `$url` (the package's own copy), `$handle` (`vue`, `select2` or `color-picker-spectrum`), `$kind` (`script` or `style`), `$version` (the vendored version, for example `3.5.22`). Example: `add_filter( 'wp_admin_options_vendor_asset_url', function ( $url, $handle, $kind, $version ) { return 'vue' === $handle ? 'https://cdnjs.cloudflare.com/ajax/libs/vue/' . $version . '/vue.global.prod.min.js' : $url; }, 10, 4 );`. In test mode `$url` arrives empty (the file would be printed inline); return a URL to load that instead. Add the filter before the first field renders (for example on `admin_init`).
- `Bootstrap\WPAdminOptions::vendor_assets()`, `vendor_asset_url( $handle, $kind )` and `enqueue_spectrum()`: the list of vendored libraries, the URL one is loaded from, and the one place Spectrum is enqueued (`ColorOption` and the inline `with_color` picker both call it).

### Added
- `SelectOption` works in the `taxonomy` context (the add and edit term screens). It used to fall through to the base class and render a text input. Single mode renders a plain `<select>` in a `<div class="form-field" id="row-{key}">` (no select2: WordPress clears the "add term" form with its own script after an AJAX add, which a select2 control does not survive); multiple mode renders the checkbox group (`key[]` after a hidden sentinel named `key`) whatever `format` says, since the Vue list needs the table layout.
- `native` parameter on `SelectOption` (default **off**) for single mode in the admin-table context: `'native' => true` renders a plain `<select>` with no select2 enhancement and no footer script. Use it where WordPress clones or resets the markup, such as a Quick Edit row (`quick_edit_custom_box`), where a select2-enhanced control is cloned with a dead container. `BooleanCheckboxOption` needs nothing: its handler is bound with jQuery, so WordPress's `clone( true )` carries it over. Declared on `AbstractAdminOption` defaults. `src/version.php` 1.5.0.
- `CodeEditorOption` (`AllegedWizard\WPAdminOptions\Fields\CodeEditorOption`): a syntax-highlighted code editor (line numbers, bracket matching, linting) for fields holding HTML, CSS, JavaScript, JSON or PHP. Built on the CodeMirror editor WordPress core ships for Additional CSS and the file editors, loaded with `wp_enqueue_code_editor()`, so nothing new is vendored and HTMLHint / CSSLint / JSHint come with it. `language` picks the mode (html, css, scss, javascript / js, json, php, xml, or any CodeMirror MIME type); `rows` sets the height (8 lines minimum); `editor_settings` merges extra CodeMirror options. Posts as a plain textarea named after `key`, kept in sync on every change. A user with "Disable syntax highlighting" set in their profile gets a monospace textarea instead. Fields inside a collapsed `OptionsContainer` refresh when they first become visible. Works in both the admin-table and taxonomy contexts. CSS: `.wao-code-editor-wrap` (gets `.wao-code-editor-ready` once the editor mounts, which hides the source textarea - `.wao-input` forces `display: block !important`, beating CodeMirror's inline hide), `.wao-code-editor`. "CodeEditorOption" demo on the test fields page. `src/version.php` 1.4.0.

### Fixed
- A table a plugin prints inside an `OptionsContainer` field (for example a data table in an `HtmlOption`) keeps its table layout. The container's stacked layout was written with descendant selectors (`.wao-container-table tr`, `th`, `td` all `display: block !important; width: 100% !important`, plus the row padding and dividers), so it also matched every row and cell of a nested table and drew each cell on its own line. Those rules, the hidden-row rules from 1.3.1 and the `OptionsRow` column rules now use child selectors (`.wao-container-table > tbody > tr > th` and so on, with and without the `<tbody>`), so they reach only the container's own field rows and their label and input cells. Field rows, `OptionsRow` columns and rows hidden by a script (inline `display: none`, the `hidden` attribute, `.wao-hidden`) render exactly as before, inside and outside a container; the hidden-row rule now also covers a field row inside an `OptionsRow` column outside a container. Plugins that restored `display: table-row` / `table-cell` on their own nested tables can drop that workaround once they vendor this version. Not changed: below 782px WordPress core itself stacks every `th` and `td` inside a `.form-table`, nested tables included. `src/version.php` 1.5.2.
- The native `<select>` behind a select2 control no longer makes a narrow admin screen scroll sideways. select2 hides it with `.select2-hidden-accessible` (1px, clipped, absolutely positioned), but `.wao-input` and the `OptionsRow` select rule gave it back `width: 100%`, padding and a border, so on a 390px screen an invisible 380px box reached 19px past the right edge of the page. It is kept at 1px (`select.wao-input.select2-hidden-accessible`). `src/version.php` 1.5.2.
- `TextareaOption` prints its `placeholder` argument. The argument was accepted and documented in the shared defaults but never written to the `<textarea>`, so example text passed to a textarea was invisible. `src/version.php` 1.5.1.
- A row hidden by a script stays hidden inside an `OptionsContainer`. The container's stacked layout sets `display: block !important` on every row (`.wao-container-table tr`), which beat the inline `display: none` that jQuery's `hide()` / `toggle()` write, so a dependent field's row could not be hidden on a settings tab (it worked in a meta box, which renders a plain table). Rows carrying an inline `display: none`, the `hidden` attribute or the `.wao-hidden` class now keep `display: none`, including the rows of fields inside an `OptionsRow`. `src/version.php` 1.3.1.
- `PostTypeSelectOption` no longer primes the post meta and term caches when building its options (only IDs and titles are used). On page-builder sites every page carries large layout/history meta, so listing all pages could exhaust PHP memory (a 500 on the edit screen). The previously documented but ignored `query_args` parameter is now merged into the query. `src/version.php` 1.2.1.

### Changed
- Newest vendored copy wins, for PHP, CSS, and JS alike. `src/bootstrap.php` is Composer `files`-autoloaded from every copy of the package: each run registers its copy (src path + `src/version.php`) in a shared registry and keeps ONE shared autoloader in front of every plugin's Composer loader (re-prepended on `plugins_loaded` at `PHP_INT_MIN`, since later plugins prepend their own loaders). That autoloader resolves `AllegedWizard\WPAdminOptions\*` classes from the registered copy with the highest version, and because the Bootstrap class enqueues assets relative to its own file, the same copy's CSS and JS are served. Bump `src/version.php` with every release; copies without it count as 0.0.0.
- Single-select (select2) boxes use the same vertical padding as text inputs, so a select and an input on one `OptionsRow` are the same height.
- Assets are registered with their file mtime as the version (cache-busting on every change) and, when another plugin's vendored copy of this package already registered the shared `wp-admin-options` handle with older assets, that registration is replaced so the newest copy on the site wins.

### Added
- `JsonRepeaterOption` (`AllegedWizard\WPAdminOptions\Fields\JsonRepeaterOption`): a generic repeatable-rows field. Declare the columns once in `fields` (`key`, `label`, `type` of text, textarea, number, url, time, date, select or checkboxes, plus `options`, `placeholder` and an optional CSS grid `width`) and the field renders a Vue list of rows with add, remove, arrow reorder and drag reorder. Rows post as a JSON array of objects in a hidden input named after `key` (decode with `json_decode( $value, true )`; a `checkboxes` column holds an array of checked values). Works in both the admin-table and taxonomy contexts. `ExampleJsonOption` stays as the hard-coded sample it always was; use this for real data. JS: `WPAdminOptions.JsonRepeaterOption`. CSS: `.wao-repeater-wrap`, `.wao-repeater-grid`, `.wao-repeater-field`, `.wao-repeater-checkboxes`, `.wao-repeater-checkbox`. `src/version.php` 1.3.0.
- `OptionsRow` structure (`AllegedWizard\WPAdminOptions\Structure\OptionsRow`): lays several fields out side by side on one row of an `OptionsContainer`. Takes `key`, `columns` (equal columns, default 2) or `widths` (CSS grid track sizes such as `['2fr', '1fr']`), and a `fields` callable that instantiates the option classes exactly as a container does. Each field keeps its normal `<tr>` markup inside a single-row table per grid column, with the label stacked above the input; columns collapse to one on narrow screens. CSS: `.wao-row`, `.wao-columns`, `.wao-column`, `.wao-column-table`.
- `format` parameter on `SelectOption` for multiple mode: `'list'` (default, the existing Vue add/remove/reorder list) or `'checkboxes'` (a plain checkbox group with no Vue involvement). Checkbox mode posts natively as `key[]` (an array of checked values) and emits a hidden sentinel input named `key` before the checkboxes, so an all-unchecked state still posts the key (as an empty string) and consumers can clear the stored value. Declared on `AbstractAdminOption` defaults.
- CSS for the checkbox group (`.wao-checkbox-group`, `.wao-checkbox-item`, `.wao-checkbox`, `.wao-checkbox-text`): custom-drawn 18px checkboxes on the shared border/radius/shadow tokens, focus ring, hover-highlighted rows, inline SVG checkmark on the focus color, and suppression of WP core's own `::before` checkmark on admin checkboxes.
- "Select (Checkboxes)" demo on the test fields page.
- `format => 'checkboxes'` on `TaxonomySelectOption` for multiple mode, the same presentation as `SelectOption`'s: one checkbox per term (the "Select ..." placeholder is skipped), posting checked term ids natively as `key[]` after a hidden sentinel input named `key`, so an all-unchecked state still posts the key (as an empty string) and the stored terms can be cleared. Uses the existing `.wao-checkbox-*` CSS. "Taxonomy Select (Checkboxes)" demo on the test fields page. `src/version.php` 1.2.0.
- `seconds` parameter on `DateTimeOption` (default **off**). With it off, the time input runs at minute granularity (`HH:MM`); pass `'seconds' => true` to allow `HH:MM:SS` (adds `step="1"` and formats the value as `H:i:s`).
- FOUC guard rule `[v-if], [v-for] { display: none }` at the top of `assets/css/wp-admin-options.css`. Vue mounts on `window.load`, before which the browser renders each field's template literally -- "No attachment is assigned" appearing alongside an empty `wao-attachment-item` placeholder, mustache text like `{{ item.title }}` flashing through, etc. Vue strips `v-if` / `v-for` attributes during template compilation, so the rule self-disarms the moment a field finishes mounting (no JS hook needed). Covers every Vue-using field: AttachmentOption, SelectOption, PostType/Taxonomy/UserSelectOption, ExampleJsonOption, ExampleJsonMediaOption, DateTime/DateTimeRange/DurationOption.
- `with_color` parameter on `InputOption` and `TextareaOption` -- renders an inline color picker visually attached to the input/textarea (shared border, height, and corner radius). Accepts `true` / `'default'` (wp-color-picker / Iris), `'spectrum'`, or `'swatches'`. Picker value is saved as a sibling meta key suffixed `_color` (no extra wiring required).
- `with_color_value` and `with_color_swatches` parameters on `AbstractAdminOption` for the inline color picker's initial value and preset swatch array.
- Color picker helpers on `AbstractAdminOption`: `resolve_color_picker_type()`, `should_render_with_color()`, `render_color_picker_inline()`, `enqueue_color_picker_assets()`, `render_color_picker_init()`.
- CSS for the inline color picker (`.wao-input-has-color`, `.wao-input-color-inline`, `.wao-textarea-color-wrap`) covering wp-color-picker, spectrum, and swatches modes -- all variants share the input's border, height, and right-edge corner radii.
- Photoshop-style transparency checkerboard on the spectrum preview swatch and on `AttachmentOption` image thumbnails, so transparent images and translucent colors are clearly visible against light card backgrounds.
- Action hooks on `OptionsContainer`: `wao_options_container_before_render`, `wao_options_container_body_start`, `wao_options_container_body_end`, `wao_options_container_after_render` -- all pass the container's `$args` for injection of header/footer markup.
- Help tooltip viewport-anchored positioning -- on hover/focus, `.wao-help-text` switches to `position: fixed` with coords derived from the icon's bounding rect. Escapes any `overflow: hidden` ancestor (e.g. `.wao-container`) that would otherwise clip the tooltip. Auto-flips to the left of the icon (with a `.wao-help-text-flipped` caret) when it would overflow the right viewport edge.
- `multiple` parameter on `DateTimeOption` for storing an array of date/time values; renders as a sortable, drag-and-drop reorderable list with add/remove controls
- `DateTimeRangeOption` field for capturing one or more `[start_date, end_date]` ranges; supports `multiple` for sortable lists of ranges, single mode is constrained to one range
- Array value validation (`render_array_error()`) on `DateTimeOption` when `multiple` is enabled and on `DateTimeRangeOption` (always)
- `DateTimeRangeOption` JS handler with shared list/drag mixins for range items
- CSS for `.wao-datetime-range` and `.wao-datetime-range-field` (stacked Start/End rows with uppercase labels)
- `OptionsContainer` class for grouping options into collapsible, styled card sections with headers
- Closure-based `fields` parameter on `OptionsContainer` for direct class instantiation inside output-buffered callbacks
- Password reveal toggle button on `InputOption` (type `password`) with `prevent_reveal` parameter to disable
- Telephone input masking via `telephone_format` parameter (`US`, `International`, or custom mask pattern)
- `digits_only` parameter for tel inputs — displays formatted value but submits raw digits via hidden input
- `PasswordReveal` JS handler for toggling password visibility
- `TelMask` JS handler for input formatting with cursor position preservation
- `OptionsContainer` JS handler for collapse/expand with localStorage persistence
- HSV color picker with alpha channel support (`swatches` type on `ColorOption`)
- `color_swatches` parameter on `ColorOption` for preset swatch arrays
- Select2 placeholder support on `SelectOption` (single and multiple modes)
- `render_test_options()` on `Bootstrap\WPAdminOptions` with comprehensive examples for all option types
- `help` tooltip attributes across all test option fields
- `Bootstrap\WPAdminOptions` class for centralized CDN asset enqueuing (Vue.js 3.5.22, Select2 4.0.13)
- Auto-initialization of assets via `AbstractAdminOption` on first use
- `assets/css/wp-admin-options.css` stylesheet with `wao-` prefixed utility classes and Tailwind UI-inspired styling
- `assets/js/wp-admin-options.js` with `window.WPAdminOptions` namespace for all option field scripts
- Shared JS helpers: `_dragMixin()`, `_itemMixin()`, `_select2Mount()`, `_merge()` for composable Vue option objects
- `_itemMixin` accepts configurable items property name for flexible list management (e.g. `'items'`, `'ids'`)
- `enable_copy` parameter on `InputOption` with clipboard copy button (auto-enabled for readonly inputs)
- Custom duration input mode on `DurationOption` with preset/custom toggle
- Drag-and-drop reordering with visual drop indicator on all sortable item lists
- Compact button groups (`.wao-action-group`) for action buttons
- Inline field labels (`.wao-field`, `.wao-field-label`) for ExampleJson option types
- `render_taxonomy_field()` implementations for BooleanCheckboxOption, ColorOption, EditorOption, HtmlOption
- `enable_test_mode()` for inline CSS and JS output via `<style>` and `<script>` tags
- Array value validation with red error banner (`render_array_error()`) for options requiring array input
- `.wao-error` CSS class for error banner styling
- CSS for Options Container (`.wao-container`, `.wao-collapsed`), password reveal (`.wao-reveal-btn`), and color picker panel (`.wao-cp-*`)
- Auto-detection of external package path for inline asset fallback when outside WP installation

### Changed
- Upgraded from Vue.js 2 to Vue.js 3 (`new Vue()` → `Vue.createApp().mount()`)
- Migrated all option classes to Vue 3 compatible syntax: SelectOption, PostTypeSelectOption, TaxonomySelectOption, UserSelectOption, AttachmentOption, DateTimeOption, DurationOption, ExampleJsonOption, ExampleJsonMediaOption
- Fixed `v-for` destructuring to use parenthesized syntax (`v-for="(item, i) in items"`)
- Moved `before_admin_option` / `after_admin_option` hooks into `AbstractAdminOption::render()` dispatcher, removed from subclasses
- Extracted shared rendering into helper methods: `TextareaOption::render_textarea_content()`, `AttachmentOption::render_attachment_content()`
- Reduced code duplication between `render_admin_table()` and `render_taxonomy_field()` contexts
- Extracted all inline `<script>` blocks into `assets/js/wp-admin-options.js` with `WPAdminOptions` namespace
- Each PHP script call wrapped in `window.addEventListener('load', ...)` with consolidated `json_encode($args)` for clean data passing
- Removed all redundant `$(document).ready` / `jQuery(document).ready` wrappers from JS (window load guarantees DOM readiness)
- ExampleJson options refactored as extension pattern examples using `WPAdminOptions._merge()` and `_dragMixin()`/`_itemMixin()`
- Disabled drag-and-drop attributes on singular AttachmentOption (non-multiple mode)
- `ColorOption` refactored to support `swatches` type alongside existing `spectrum` and default WordPress pickers

### Fixed
- `DateTimeRangeOption` time inputs were uneditable when the stored value carried seconds, the same bug fixed earlier in `DateTimeOption`: the four `<input type="time">` elements rendered with no `step` but were seeded with `H:i:s`, so the browser rejected the value ("Please select a valid value. The two nearest valid values are ..."). Ported the `seconds` parameter (default off) and the `time_step_attr()` / `time_format()` helpers, so the inputs default to minute granularity (`H:i`, no `step`) and only emit `step="1"` + `H:i:s` when `seconds` is enabled.
- `DateTimeOption` time input was uneditable when the stored value carried seconds: it rendered `<input type="time">` with no `step` but seeded the value as `H:i:s`, so the browser rejected it ("Please select a valid value. The two nearest valid values are ..."). The input now defaults to minute granularity (`H:i`, no `step`) and only emits `step="1"` + `H:i:s` when `seconds` is enabled. The saved value also normalizes a trailing `HH:MM` to `HH:MM:00`, so a no-seconds entry stores a full timestamp.
- `ColorOption` (spectrum type) -- changed `preferredFormat` from `'hex'` to `'rgb'`. Spectrum 1.8.x's tinycolor emits hex8 in `#AARRGGBB` (Java/Android) byte order, which CSS interprets as `#RRGGBBAA`, so saved values rendered as a completely different color than the user picked. `rgb` is unambiguous and supports the alpha channel via `rgba()`.
- `ExampleJsonMediaOption` -- Vue's `:value` binding updates the DOM property but doesn't fire native `input`/`change` events, so external listeners (live previews, form-state trackers) never saw the value change. The component now dispatches both events on the hidden input after the `json` watcher commits.
- Missing `</script>` closing tags in SelectOption and PostTypeSelectOption
- `.wao-vue-wrap { display: none !important }` preventing Vue multi-select components from rendering
- Missing `@click` handler on ExampleJsonMediaOption "Remove Image" button
- Uninitialized `$date` variable in DateTimeOption when value is empty
- Color picker panel clipped by `overflow: hidden` inside OptionsContainer -- body now uses `overflow: visible` when expanded

### Changed (Refactor)
- Rebranded namespace from `Zawntech\WPAdminOptions` to `AllegedWizard\WPAdminOptions`
- Reorganized classes into sub-namespaces: `Fields\`, `Structure\`, `Bootstrap\`, `Helpers\`
- Moved all option classes (`*Option.php`) into `src/Fields/`
- Moved `OptionsContainer` into `src/Structure/`
- Extracted `render_test_options()` into `Helpers\RenderTestFields` class with proxy in `Bootstrap\WPAdminOptions`
- Updated `composer.json` package name and PSR-4 autoload mapping

## [1.0.0]

### Added
- `AbstractAdminOption` base class with admin-table and taxonomy rendering contexts
- `InputOption` for text inputs
- `TextareaOption` with configurable rows
- `EditorOption` using WordPress WYSIWYG editor
- `HtmlOption` for raw HTML display
- `BooleanCheckboxOption` with 1/0 storage
- `ColorOption` with WordPress color picker and optional Spectrum.js driver
- `SelectOption` with single and multiple support via Vue.js
- `PostTypeSelectOption` for post selection by post type
- `TaxonomySelectOption` for term selection by taxonomy
- `UserSelectOption` with role filtering
- `AttachmentOption` for media library selection via Vue.js
- `DateTimeOption` for date and time inputs
- `DurationOption` for hours/minutes selection
- `ExampleJsonOption` for editable JSON arrays
- `ExampleJsonMediaOption` for JSON media arrays with reordering
- Help tooltip system with CSS injection
- `before_admin_option` and `after_admin_option` action hooks
- Taxonomy context rendering for all field types
- Select2 integration for enhanced dropdowns
- Placeholder attribute support
- Allow `'0'` string values in inputs
