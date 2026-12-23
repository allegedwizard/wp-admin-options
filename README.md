# WP Admin Options

Ready-made fields for WordPress admin screens: settings pages, meta boxes,
user profiles and taxonomy screens. Create a field in a few lines and it prints
its label, input, help text and behavior. The library only draws fields; saving,
permission checks and sanitizing belong to your plugin.

## Installation

```bash
composer require allegedwizard/wp-admin-options:dev-dev
```

Load Composer's autoloader in your plugin. Several plugins on one site can each
include the library: the newest copy serves them all.

## Usage

A field renders as soon as it is created. There is no `render()` call to make.

```php
use AllegedWizard\WPAdminOptions\Fields\InputOption;
use AllegedWizard\WPAdminOptions\Fields\SelectOption;
use AllegedWizard\WPAdminOptions\Structure\OptionsContainer;

new OptionsContainer([
    'key'    => 'main',
    'title'  => 'Main Settings',
    'fields' => function() {
        new InputOption([
            'key'         => 'my_plugin_name',
            'label'       => 'Name',
            'value'       => get_option( 'my_plugin_name' ),
            'description' => 'Shown in the page header.',
        ]);

        new SelectOption([
            'key'     => 'my_plugin_layout',
            'label'   => 'Layout',
            'value'   => get_option( 'my_plugin_layout' ),
            'options' => ['grid' => 'Grid', 'list' => 'List'],
        ]);
    },
]);
```

In a meta box, put the fields in a `<table class="form-table"><tbody>`. On a
category or tag screen, pass `'context' => 'taxonomy'`.

## Fields

In `AllegedWizard\WPAdminOptions\Fields`:

| Class | Use it for |
|---|---|
| `InputOption` | Text, password, phone, number, URL, email |
| `TextareaOption` | Long text |
| `EditorOption` | Rich text (the WordPress editor) |
| `CodeEditorOption` | HTML, CSS, JavaScript, JSON or PHP with syntax highlighting |
| `BooleanCheckboxOption` | A checkbox storing 1 or 0 |
| `SelectOption` | A choice from a list, or several |
| `ColorOption` | A color |
| `DateTimeOption` | A date and time, or a list of them |
| `DateTimeRangeOption` | A start and end, or a list of ranges |
| `DurationOption` | Hours and minutes |
| `PostTypeSelectOption` | Posts of one or more post types |
| `TaxonomySelectOption` | Terms of a taxonomy |
| `UserSelectOption` | Users, optionally by role |
| `AttachmentOption` | Media library files |
| `JsonRepeaterOption` | Repeating rows with columns you declare |
| `HtmlOption` | Your own HTML, with no input |
| `ExampleJsonOption`, `ExampleJsonMediaOption` | Samples to copy from |

## Layout

In `AllegedWizard\WPAdminOptions\Structure`: `OptionsContainer` groups fields in a
collapsible section, and `OptionsRow` places fields side by side.

## Common arguments

| Argument | Meaning |
|---|---|
| `key` | The input's name and id |
| `label`, `description`, `help`, `placeholder` | Texts; `help` is a tooltip |
| `value`, `default` | Current value, and the one used when it is empty |
| `readonly`, `enable_copy` | Read-only input, copy button |
| `multiple` | Several values, on fields that support it |
| `context` | `admin-table` (default) or `taxonomy` |

Every argument and its default is listed in `src/Fields/AbstractAdminOption.php`.

## Assets

Vue, Select2 and Spectrum ship with the package, so nothing is loaded from a
third-party host. Versions, sources and licenses are in
[assets/vendor/README.md](assets/vendor/README.md).

## Tests

```
php tests/run.php            all tests, about a second
php tests/run.php escaping   only the files whose name contains "escaping"
```

The tests render every field against a small stand-in for WordPress and read
the output as a browser does. They need PHP 8.4 or newer, no site and no
network. The JavaScript checks need node and are skipped without it.

## License

MIT. See [LICENSE](LICENSE).
