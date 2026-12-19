# Peroks Meta Fields and Columns

[![WordPress 6.9+](https://img.shields.io/badge/WordPress-6.9%2B-21759b.svg)](https://wordpress.org/)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg)](https://www.php.net/)

Display admin fields and table columns for post, term and user meta, both new and existing. See
[CHANGELOG.md](CHANGELOG.md) for release history.

## Contents

- [Why Peroks Meta Fields and Columns](#why-peroks-meta-fields-and-columns)
- [Getting started](#getting-started)
- [Fields](#fields)
- [Columns](#columns)
- [Setting pages](#setting-pages)
- [Installation](#installation)
- [Build](#build)
- [Releases](#releases)
- [Architecture](#architecture)

## Why Peroks Meta Fields and Columns

Edit post, term and user meta in fields on admin screens, and see it in columns you can sort and search, whether the
meta key is new or already registered:

- **New meta:** Create your own meta keys in the WordPress admin, with a field, a column or both.
- **Existing meta:** Select meta keys that core, themes or plugins already register, and display them as fields, columns
  or both.
- **Built on Metadata API:** Fields and columns take their label, type and default value from the WordPress meta
  registration. Fields also take its description and permissions. You just choose how to show them.
- **Ultra lightweight:** Written for high performance. Nothing loads on the frontend, and assets load only on the admin
  pages that actually use them.
- **AI support:** AI tools can manage your fields and columns through the MCP Adapter.
- **For developers:** Add a `field` or `column` property to a `register_post_meta()`, `register_term_meta()` or
  `register_meta( 'user', ... )` call, or a `field` to `register_setting()`.

## Getting started

Go to **Settings > Peroks Meta Fields and Columns**. The table lists the fields and columns defined for post, term and
user meta. You can search it, filter it by meta type, edit a definition, and delete one or several.

![The Peroks Meta Fields and Columns admin screen: the fields and columns defined for post, term and user meta](.wordpress-org/screenshot-3.png)

Use **Add new** to define a field, a column or both. The menu next to the button chooses what to add: a meta key that is
already registered, or **Create new meta key**.

A definition either

- **uses a meta key that is already registered**: the field and/or column is added, and the registration keeps its own
  type, sanitizing and permissions, or
- **defines a new meta key**: the label, type and default are set here, and the plugin registers the key with a sanitize
  callback that matches the field type, and a check that the user may edit the post, term or user.

![Adding a definition for a new meta key: the key, the field type and the column in the list table](.wordpress-org/screenshot-4.png)

- Fields and columns apply to the chosen post types or taxonomies, or to all of them.
- A post meta key needs `show_in_rest` to show its field in the block editor. For a new meta key the form has a **Show
  in the REST API** checkbox, on by default for post meta and off for term and user meta. Anyone who can read the object
  can read a value that is in the REST API.
- Deleting a definition removes the field and column. Meta values that are already stored are kept.
- **Import / export** shows all definitions as JSON to copy or download, and adds them from pasted JSON or a file, for
  example on another site. A definition that has problems, such as a meta key that is already defined, is skipped and
  listed.
- **Settings** sets whether the definitions and settings are deleted when the plugin is deleted. Stored meta values are
  always kept.
- Everything the screen does is also available as abilities in the `peroks-meta-fields-columns` category (WordPress
  6.9). They may change in any release.
- `peroks_meta_fields_columns/capability` filters the capability needed to manage the definitions (`manage_options` by
  default).
- Each definition stores the version of the plugin that saved it, so later versions can upgrade an older one.

## Fields

### Minimal post meta example

The post meta registration below will magically generate a **text input field** for displaying and editing the post meta
value in the block editor, with just two extra lines of code! Only the `type` property is required inside the `field`
array.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => $allowed && current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true, // Required for post meta in the block editor.
    'single'            => true,
    'field'             => [
        'type' => 'text',
    ],
] );
```

Post meta keys **must** be registered with `'show_in_rest' => true` to be available in the block editor. Without it, no
field will be generated.

A post, term or user meta field is only shown to a user who can edit its meta key, so it can't be saved either, see
[Set security callbacks](#set-security-callbacks). The add term form has no term to check yet, so it shows all fields,
but saves only those the user can edit on the new term.

### Minimal term, user and setting field examples

**Term meta**, **user meta** and **settings** are also supported in the same way.

#### Term meta field

```php
register_term_meta( 'fields-test-taxonomy', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => $allowed && current_user_can( 'edit_term', $id ),
    'single'            => true,
    'field'             => [
        'type' => 'text',
    ],
] );
```

#### User meta field

```php
register_meta( 'user', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => $allowed && current_user_can( 'edit_user', $id ),
    'single'            => true,
    'field'             => [
        'type' => 'text',
    ],
] );
```

#### Setting field

```php
register_setting( 'setting-page-slug', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'field'             => [
        'type'    => 'text',
        'section' => 'test-section-one', // A section is required for setting fields
    ],
] );
```

For setting fields, the `section` property is **required** inside the `field` array. See more about sections below.

### Set security callbacks

For what you register in code, Peroks Meta Fields and Columns builds the admin UI and adds no sanitizing or permission
checks of its own, so set the callbacks that decide what a valid value is and who may change it.

- **`sanitize_callback`:** register one for every meta key and setting. The plugin adds none: without it, a submitted
  value is only converted to its type, and markup is stored as typed.
- **`auth_callback`** (post, term and user meta): register one to restrict who can edit a key. WordPress decides with
  `edit_post_meta`, `edit_term_meta` or `edit_user_meta`, which runs it with `$allowed`, the meta key and the object ID.
  The first examples only check the capability WordPress would check anyway: change it to restrict. Without a callback,
  anyone who can edit the post, term or user can edit the key, including users on their own profile. A key starting with
  an underscore is protected instead: nobody can edit it, and its field is never shown, except for a super admin on a
  multisite. A callback replaces that rule and gets the decision in `$allowed`, which is false for a protected key, so
  start with `$allowed &&` to keep a protected key protected. A key whose callback returns false can't be edited either.
- **Settings** have no `auth_callback`. Who can save them is the capability of the setting page, `manage_options` by
  default, see [Setting pages](#setting-pages). A page you register yourself needs core's
  `option_page_capability_{$option_page}` filter to let anyone below `manage_options` save.

### Recommended meta/setting args

Register `type`, `sanitize_callback` and, for post, term and user meta, `auth_callback` with every key, as the examples
above do.

**Please note**: In addition to the first `value` argument, up to 3 extra arguments are passed to the
`sanitize_callback` function. Some native PHP functions like `intval()` will **fail** if too many arguments are passed.
Instead of using `intval()` directly, use similar functions like `absint()` or wrap it in an anonymous function like
this:

```php
'sanitize_callback' => fn( $value ) => intval( $value ),
```

Wrap a function whose second argument means something else too: `sanitize_html_class()` returns it for an empty value,
so used directly it stores the meta key when a field is cleared.

Recommended `sanitize_callback` per field type, each storing the value the field reads back:

| Field type                           | Meta type | `sanitize_callback`                                      |
| :----------------------------------- | :-------- | :------------------------------------------------------- |
| text, tel, password, radio, dropdown | `string`  | `'sanitize_text_field'`                                  |
| textarea                             | `string`  | `'sanitize_textarea_field'`                              |
| email                                | `string`  | `'sanitize_email'`                                       |
| url                                  | `string`  | `'esc_url_raw'`                                          |
| color                                | `string`  | `[ Convert::class, 'to_color' ]`, keeps an alpha channel |
| color-palette, gradient-palette      | `string`  | `fn( $value ) => sanitize_html_class( $value )`          |
| number                               | `integer` | `fn( $value ) => Convert::to_type( $value, 'integer' )`  |
| number                               | `number`  | `fn( $value ) => Convert::to_type( $value, 'number' )`   |
| checkbox, toggle                     | `boolean` | `'rest_sanitize_boolean'`                                |
| checkbox, toggle                     | `integer` | `'absint'`, stores `1` or `0`                            |
| checkbox, toggle                     | `string`  | `'sanitize_text_field'`, stores `'1'` or `''`            |
| multibox                             | `array`   | `fn( $value ) => Convert::to_array( $value )`            |
| list                                 | `array`   | `fn( $value ) => Convert::to_list( $value, "\n" )`       |
| post-selector, post-picker, media    | `integer` | `'absint'`                                               |
| media                                | `string`  | `[ Convert::class, 'to_media' ]`                         |
| date, datetime, time                 | `string`  | `'sanitize_text_field'`                                  |
| focalpoint, richtext                 |           | See their own sections below.                            |

A cleared number is `null` after the conversion below, which deletes the value, so the registered default applies, and
it never reaches the `sanitize_callback`. The block editor sends `null` too. A setting stores its registered default
instead, and the `sanitize_callback` receives that.

### Conversion and sanitizing

Every save on term, user and setting screens follows the same steps, the way core saves post meta through the REST API:

1. **Conversion (the plugin):** `Convert::to_schema()` changes the submitted value to the shape of the field's schema.
   It doesn't fix invalid content.
    - An empty value is `null` (deleted, so the default applies), unless the schema is a string that accepts `''`.
    - A string becomes an array, split on the field's separator: i.e. a list's lines.
    - An array becomes a string, joined with the separator: a multibox stored as a string.
    - A `"lat,lng"` string becomes an object, paired with the schema's properties in their order.
    - A `date-time` format gets the stored date format.
    - A checkbox's or toggle's `true`/`false` becomes `1`/`0` for an integer or number and `'1'`/`''` for a string. Any
      of `true`, `1`, `'1'` and `'on'` reads as ticked, and `false`, `0`, `'0'`, `'false'` and `''` as unticked.
2. **Type (core):** `rest_sanitize_value_from_schema()` converts the value to its type, i.e. `"10"` to `10`. The value
   isn't validated on these screens yet: an invalid value, i.e. an option that doesn't exist, is stored as sanitized. In
   the block editor, REST validates it.
3. **Sanitizing (the developer):** the registered `sanitize_callback` runs last, when the value is stored. On term and
   user screens it also runs on the default, the new and the current value, to compare them, so up to four times in one
   save. It must give the same result when it runs on its own output, and have no side effects.

**The schema** is the registered `show_in_rest.schema` when there is one. Otherwise, on term, user and setting screens,
it comes from the field type's `get_schema` callback, see "Custom field types". The registered `type` always wins, and
without a callback the schema is just the type:

| Field type      | Type                 | Schema                                          |
| :-------------- | :------------------- | :---------------------------------------------- |
| radio, dropdown | `string`, `integer`… | `enum` with the option keys                     |
| multibox        | `array`              | `items`: a string, `enum` with the option keys  |
| list            | `array`              | `items`: a string                               |
| date, datetime  | `string`             | `format: date-time`                             |
| time            | `string`             | a `pattern` for `H:i` (core has no time format) |

**Convert stored values first.** If you register a stricter `show_in_rest.schema`: the block editor sends all post meta
on every save, and REST validates each value against its schema. A stored value that doesn't match it, i.e. an older
date format or an option that no longer exists, blocks every save of that post ("Updating failed"). Convert or delete
such values before you register the schema.

On setting screens, the conversion runs in `sanitize_option_{$option}` at priority 5, before the `sanitize_callback`.

Stored formats:

| Field type | Stored value                                  |
| :--------- | :-------------------------------------------- |
| date       | `Y-m-d\T00:00:00`, i.e. `2026-09-13T00:00:00` |
| datetime   | `Y-m-d\TH:i:s`, i.e. `2026-09-13T12:00:00`    |
| time       | `H:i`, i.e. `12:00`                           |

A datetime is a local time in the site's timezone, like in core: a value with a timezone is converted to it, and a time
it skips (daylight saving) moves forward. A value that can't be parsed is stored as it is, and core's validation
decides.

Give a date, datetime or time `default` in the stored format, otherwise every save stores the default as a value.

### Field types

On the **backend** (term meta, user meta and settings), the following field types are provided out of the box:

```
- text             - A single text input field
- tel              - A phone input field
- email            - An email input field
- url              - A URL input field
- password         - A password input field, with a button showing and hiding the password
- number           - A number input field
- color            - A color picker field
- color-palette    - A picker for the color presets of the theme (stores a slug)
- gradient-palette - A picker for the gradient presets of the theme (stores a slug)
- datetime         - A date and time input field
- date             - A date input field
- time             - A time input field
- checkbox         - A single checkbox field
- toggle           - A single checkbox displayed as a switch
- multibox         - A group of checkboxes
- radio            - A group of radio buttons
- dropdown         - A select dropdown field
- post-selector    - A post selector field
- post-picker      - A post picker field (live search)
- textarea         - A multi-line text area
- richtext         - A classic (TinyMCE) rich text editor
- list             - A list displayed in a text area
- media            - An image and/or video picker field, optionally bound to a focal point
- focalpoint       - A focal point picker for the media of a bound media field
```

![Selection of term, user and setting fields in the classic admin: text, number, color, color palette, date, time, multibox, radio, post picker, list, rich text, media and a focal point.](.wordpress-org/screenshot-1.png)

### Custom field types

A **field** is a wrapper around two or three separate parts: a **field label**, a **field control** and optionally a
**field description**. The field control is the actual HTML element used to display and edit the field value.

Field, section and settings page descriptions may contain inline HTML, such as links, emphasis and `<code>`, i.e. what a
paragraph can contain. Block elements like `<p>` and `<ul>` are removed. The same filter, `Utils::kses_description()`,
is used on the classic screens and in the block editor, while labels are always plain text.

You can add your own custom **field types** by providing new **field controls** with the
`peroks_meta_fields_columns/field_controls` filter:

```php
add_filter( 'peroks_meta_fields_columns/field_controls', function( $field_types ) {
    $field_types['your-custom-field-type'] = [
        'name'            => __( 'Custom field type name', 'your-text-domain' ),
        'enqueue_control' => // Optional: your callback enqueueing the control's scripts and styles.
        'render_control'  => // Your control render callback function.
        'get_schema'      => // Optional: your callback returning the REST schema of the value.
    ];
    return $field_types;
} );
```

The expected **signature** for the render callback is:

```php
/**
 * Renders a field control.
 *
 * @param string $key The meta or setting key.
 * @param mixed  $value The meta or setting value or the registered default value.
 * @param array  $args The registered meta or setting args.
 *
 * @return string The rendered control markup.
 */
function ( string $key, mixed $value, array $args ): string {
    return 'something something'; // Your custom field control rendering code here.
}
```

The optional enqueue callback is called right before the control is rendered, with the same `$key` and `$args` as the
render callback, even for a field type without one, so your scripts and styles only load on admin pages with your field
type. Enqueued in the page body, styles print as late styles and scripts in the footer. It runs once for each field of
its type, so it may run several times on a page: `wp_enqueue_*()` calls are safe to repeat, but anything else must be
too, i.e. per-field data added with `wp_add_inline_script()`.

```php
/**
 * Enqueues the scripts and styles of a field control.
 *
 * @param string $key The meta or setting key.
 * @param array  $args The registered meta or setting args.
 */
function ( string $key, array $args ): void {
    // Registers and enqueues in one call, so the script is only registered on pages with your field type.
    wp_enqueue_script( 'your-script-handle', plugins_url( 'build/index.js', __FILE__ ), [ 'jquery' ], '1.0.0' );
    wp_enqueue_media(); // Or anything else the control needs.
}
```

The optional schema callback returns the REST schema of your field type's value for the registered meta or setting args.
Term, user and setting saves convert the value with it, see "Conversion and sanitizing". Return only what the field type
adds, i.e. an `enum` or `items`: the registered `type` is added and always wins. Return `[]` for a type your field
doesn't fit. A registered `show_in_rest.schema` replaces it.

```php
/**
 * Gets the value schema of a field control.
 *
 * @param array $args The registered meta or setting args.
 */
function ( array $args ): array {
    return 'array' === $args['type'] ? [ 'items' => [ 'type' => 'string' ] ] : [];
}
```

The built-in controls are made with public helpers that you can use for yours too, so your markup gets the same IDs,
classes and attributes:

| Helper                                               | Returns                                                                                    |
| :--------------------------------------------------- | :----------------------------------------------------------------------------------------- |
| `Utils::get_field_type( $args )`                     | The field type of the args, or an empty string.                                            |
| `Utils::get_field_control_id( $key )`                | The control's ID, the key in kebab-case.                                                   |
| `Utils::get_field_control_class( $args, $fallback )` | The control's classes, with a class from the field's `attributes` instead of the fallback. |
| `Utils::get_field_description_id( $key, $args )`     | The ID for `aria-describedby`, or an empty string for a field without a description.       |
| `Utils::get_binding_attributes( $key, $args )`       | The binding attributes of a control's root element, see "Bindings in classic admin".       |
| `Convert::to_attributes( $attributes )`              | A string of escaped HTML attributes from an array.                                         |
| `Convert::to_string( $value, $separator )`           | A string from a value, arrays are joined with the separator.                               |

Your custom field types are available for use in term meta, user meta and setting fields by setting the `type` property
inside the `field` array to your custom field type.

**Post meta fields** are implemented as React components in the **block editor**, and require a different approach. See
the "Post meta field types" section below for details.

The backend **field controls** are rendered in the same way across term meta, user meta and setting fields. But the
field **wrapper** (outer HTML) must fit the different WordPress admin pages where the fields are displayed. Therefore,
the **field wrappers** are rendered differently for term meta, user meta and setting fields, and even for **adding** or
**editing** terms.

If you need to customize a field wrapper (or anything inside it), you can use one of the
`peroks_meta_fields_columns/{$object_type}/render_field` filters to parse and modify the HTML markup before it is
displayed:

```php
/**
 * Filters the HTML markup for a meta or setting field.
 *
 * @param string $markup The rendered field markup.
 * @param string $field_type The field type.
 * @param string $key The registered meta or setting key.
 * @param array  $args The registered meta or setting args.
 * @param int    $id Optional: the term or user ID.
 *
 * @return string The possibly modified field markup.
 */
apply_filters( 'peroks_meta_fields_columns/setting/render_field', $markup, $field_type, $key, $args );
apply_filters( 'peroks_meta_fields_columns/user/render_field', $markup, $field_type, $key, $args, $user_id );
apply_filters( 'peroks_meta_fields_columns/term/render_add_field', $markup, $field_type, $key, $args );
apply_filters( 'peroks_meta_fields_columns/term/render_edit_field', $markup, $field_type, $key, $args, $term_id );
```

### Post meta field types

The post meta fields are rendered in the block editor using React components and support slightly different field types.
The following field types are supported out of the box:

```
- text          - A single text input field
- tel           - A phone input field
- email         - An email input field
- url           - A URL input field
- password      - A password input field, with a button showing and hiding the password
- number        - A number input field
- color            - A color picker field
- color-palette    - A picker for the color presets of the theme (stores a slug)
- gradient-palette - A picker for the gradient presets of the theme (stores a slug)
- datetime         - A date and time picker field
- date             - A date picker field
- time             - A time-of-day picker field (HH:mm, 24-hour)
- toggle           - A toggle switch field
- checkbox         - A single checkbox field
- multibox         - A group of checkboxes
- radio            - A group of radio buttons
- dropdown         - A select dropdown field
- post-selector    - A post selector field (tree select, hierarchical)
- post-picker      - A post picker field (live search / combobox)
- textarea         - A multi-line text area
- list             - A list displayed in a text area
- media            - An image and/or video picker field, optionally bound to a focal point
- focalpoint       - A focal point picker for a bound media field, or else the post featured image
```

![Selection of post meta fields in the block editor (in the inspector panel): text, textarea, list, number, color, color palette, date, time, multibox, radio, dropdown, post picker, media and two focal points.](.wordpress-org/screenshot-2.png)

You can use your own post meta field types by hooking into both the PHP `peroks_meta_fields_columns/post/field_types`
filter **and** the JavaScript `peroksMetaFieldsColumns.editor.RenderField` filter.

```php
add_filter( 'peroks_meta_fields_columns/post/field_types', function ( array $field_types ): array {
    $field_types['your-custom-field-type'] = [
        'name'            => __( 'Custom field type name', 'your-text-domain' ),
        // Optional: enqueues the script adding your filter, for each field of this type on the screen.
        'enqueue_control' => function ( string $key, array $args ): void {
            wp_enqueue_script( 'your-script-handle', plugins_url( 'build/index.js', __FILE__ ), [ 'wp-hooks' ], '1.0.0' );
        },
        // There is no backend render_control callback for post meta fields.
    ];
    return $field_types;
} );
```

```tsx
addFilter('peroksMetaFieldsColumns.editor.RenderField', 'your-namespace/your-custom-field-type', (field, context) => {
    const { baseProps, fieldType, metaKey, postMeta, setPostMeta } = context;

    if (fieldType === 'your-custom-field-type') {
        return (
            <YourControl
                {...baseProps}
                value={postMeta[metaKey]}
                onChange={(value) => setPostMeta({ [metaKey]: value })}
            />
        );
    }
    return field; // Never null: the field of another type would disappear.
});
```

The context is `{ fieldType, value, metaArgs, metaKey, baseProps, postMeta, setPostMeta }`. The built-in field types use
the same filter at priority 5, so a filter at the default priority receives the built-in field as its first argument and
can return it, wrap it or replace it. For any field it doesn't handle, a filter must return the first argument
unchanged.

`metaArgs.description` is HTML, filtered like the classic descriptions, so `&` arrives as `&amp;`. `baseProps.help`
already renders it, so you only need to handle it yourself if you display the description another way.

The optional `enqueue_control` callback runs on `enqueue_block_editor_assets`, so it can register and enqueue your
script in one `wp_enqueue_script()` call. Like the classic one, it runs once for each field of its type. Its `$args` are
the field's args as sent to the block editor (`type`, `label`, `description`, `single`, `field`).

In the block editor, each section is displayed as a collapsible `<PluginDocumentSettingPanel>` panel (roughly the same
as the `<PanelBody>` component) with the section description (if any) at the top, followed by the fields. Fields without
a section are placed in a default "Settings" panel.

### Classic admin and block editor

The same field type looks and behaves the same in both, with these differences, each for a reason:

| Field type or property              | Difference                                                                                        | Reason                                                                                                |
| :---------------------------------- | :------------------------------------------------------------------------------------------------ | :---------------------------------------------------------------------------------------------------- |
| `richtext`                          | Classic admin only.                                                                               | The block editor has no rich text control outside blocks: use blocks or the post content.             |
| `post-selector`                     | The classic admin also takes any other `wp_dropdown_pages()` argument in its attributes.          | The block editor builds its own tree from REST records instead of calling `wp_dropdown_pages()`.      |
| `focalpoint` without a `bind`       | A focal point for the featured image in the block editor. Classic admin has nothing to show.      | Only a post has a featured image.                                                                     |
| `color-palette`, `gradient-palette` | The classic admin has a Clear button for gradients too, and native tooltips.                      | The palette is core's own markup and stylesheet without React, which isn't loaded in classic admin.   |
| `dropdown`                          | A menu of buttons in the block editor and a native `<select>` in the classic admin.               | Intended: both can become browser-supported customizable selects when browsers support them.          |
| `date`, `datetime`                  | `attributes` `startOfWeek`, `is12Hour` and `dateOrder` (WordPress 6.7+) only in the block editor. | The classic admin uses the browser's native inputs, which follow the browser's and the user's locale. |

A `color` field stores `#rrggbb`, or `#rrggbbaa` below full opacity. Its picker has an opacity slider in both, and
`'attributes' => [ 'enableAlpha' => false ]` removes it. A field with WordPress's `sanitize_hex_color()` as its
`sanitize_callback`, which drops a translucent color, has no slider unless `enableAlpha` is `true`: use
`Convert::to_color()` to keep the alpha channel.

### Sections

Sections are used to group one or more fields together on a page under a common heading and optional description. For
**setting** fields, they are **mandatory**. For post, term and user meta fields, they are **optional** but recommended.

First you register one or more **section keys** with a label and optional description using one of the
`register_section()` methods:

```php
- Setting_Fields::register_section( string $page, string $section_key, array $section_args );
- Post_Fields::register_section( string $section_key, array $section_args );
- Term_Fields::register_section( string $section_key, array $section_args );
- User_Fields::register_section( string $section_key, array $section_args );
```

These static calls cause a fatal error when Peroks Meta Fields and Columns isn't active, so guard them:

```php
use Peroks\Meta_Fields_Columns\Post_Fields;

if ( class_exists( Post_Fields::class ) ) {
    Post_Fields::register_section( 'my-section', [
        'label' => __( 'My section', 'my-plugin' ),
    ] );
}
```

Then you assign a section key to `section` inside the `field` array. Each field assigned to the same section key will be
displayed beneath that section.

The section args are:

- **label** - (string) The section heading.
- **description** - (string) An optional description, displayed below the heading, or at the top of the panel in the
  block editor.
- **priority** - (int) The display order of the section: lower numbers are displayed first. Default is 10.
- **open** - (bool) Block editor only: opens the post panel the first time a user sees it. After that, the user's own
  choice is kept, as for core's panels. Default is `false`, closed like most panels.

Note that the signature for `Setting_Fields::register_section()` differs slightly from the others, as it requires the
**setting page slug** as the first argument. `Setting_Fields::register_section()` is just a convenient wrapper for the
native `add_settings_section()` function, which you can also use directly.

#### Setting section example with two fields

```php
Setting_Fields::register_section( 'test-setting-page', 'test-section-one', [
    'label'       => __( 'Test section one', 'peroks-meta-fields-columns' ),
    'description' => __( 'This is test section one description.', 'peroks-meta-fields-columns' ),
    'priority'    => 90,
] );

register_setting( 'test-setting-page', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'show_in_rest'      => true,
    'field'             => [
        'type'    => 'text',
        'section' => 'test-section-one',
    ],
] );

register_setting( 'test-setting-page', 'peroks_meta_fields_columns_test_tel', [
    'type'              => 'string',
    'label'             => __( 'Tel field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a phone field description', 'peroks-meta-fields-columns' ),
    'default'           => '+47 45 81 02 00',
    'sanitize_callback' => 'sanitize_text_field',
    'show_in_rest'      => true,
    'field'             => [
        'type'    => 'tel',
        'section' => 'test-section-one',
    ],
] );
```

### Additional field properties

In addition to the `type` and `section` properties described above, the following properties are supported inside the
`field` array:

- **options** - (array) An array of options **required** for `dropdown`, `radio` and `multibox` field types. The options
  can be an associative or plain (numerical) array. For associative arrays, the array key will be used as the option
  value, and the array value as the option label. For plain arrays, the option value and label will both be the array
  value. See **store** below to make this explicit instead of relying on that guess.
- **store** - (string) Controls which half of each `options` entry is submitted as the option value: `'key'` (always the
  array key), `'value'` (always the array value/label), or `'auto'` (default) to guess based on the `options` array
  shape, as described above. Set this explicitly whenever your `options` array uses sequential integer keys starting at
  0 (e.g. `[ 0 => 'Disabled', 1 => 'Classic', 2 => 'Interactivity' ]`) — such an array is indistinguishable from a
  plain, unkeyed list, so the `'auto'` guess would incorrectly submit the labels instead of your intended integer keys.
  Applies to `dropdown`, `radio` and `multibox` field types, for both backend (term/user/setting) and post meta fields.
- **attributes** - (array) An associative array of key/value pairs to merge into the field controls (usually `<input>`,
  `<select>` or `<textarea>` elements) as HTML attributes. Use it to extend or override the default attributes, e.g.
  with your own classes, styles, placeholders, autocomplete or any other valid HTML attribute. The block editor gets the
  same attributes: they are converted to React props, i.e. `readonly` to `readOnly`, `maxlength` to `maxLength` and
  `class` to `className` (which is the class of the field's wrapper there). Write `style` as a string, `'color: #c00'`;
  a `;` inside a value isn't supported. Use HTML names, i.e. `class`. No field control has an `autocomplete` attribute
  by default: set `'autocomplete' => 'new-password'`, `'email'`, `'off'` or the like here.
- **priority** - (int) An integer controlling the display order of the field inside its section (if any). Lower numbers
  are displayed first. Default is 10.
- **separator** - (string) Sometimes values must be converted from string to array or vice versa. The `separator`
  property defines the character(s) used to split or join strings to and from arrays. The default is a comma (`,`)
  except for lists where it is a newline (`\n`). The block editor uses the same separator as the classic screens.

#### Dropdown example with options and custom attributes

```php
register_setting( 'test-setting-page', 'peroks_meta_fields_columns_test_dropdown', [
    'type'              => 'string',
    'label'             => __( 'Dropdown field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a dropdown field description', 'peroks-meta-fields-columns' ),
    'default'           => 'option2',
    'sanitize_callback' => 'sanitize_text_field',
    'show_in_rest'      => true,
    'field'             => [
        'type'    => 'dropdown',
        'section' => 'test-section-two',
        'options' => [ // Used to populate the <option> elements in the <select>.
            'option1' => __( 'Option 1', 'peroks-meta-fields-columns' ),
            'option2' => __( 'Option 2', 'peroks-meta-fields-columns' ),
            'option3' => __( 'Option 3', 'peroks-meta-fields-columns' ),
        ],
        'attributes' => [ // Add classes and styles to the <select> element.
            'class' => 'large-text',
            'style' => 'width: 50%;',
        ],
        'priority' => 5, // Display the dropdown before other fields in the section.
    ],
] );
```

#### Radio example with integer keys and `store`

```php
register_setting( 'test-setting-page', 'peroks_meta_fields_columns_test_radio', [
    'type'              => 'integer',
    'label'             => __( 'Radio field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a radio field description', 'peroks-meta-fields-columns' ),
    'default'           => 1,
    'sanitize_callback' => 'absint',
    'show_in_rest'      => true,
    'field'             => [
        'type'    => 'radio',
        'section' => 'test-section-two',
        'store'   => 'key', // Without this, 0, 1, 2 would be indistinguishable from an unkeyed list.
        'options' => [
            0 => __( 'Disabled', 'peroks-meta-fields-columns' ),
            1 => __( 'Classic', 'peroks-meta-fields-columns' ),
            2 => __( 'Interactivity', 'peroks-meta-fields-columns' ),
        ],
    ],
] );
```

#### Post selector example

The `post-selector` field type renders a hierarchical post selector. In the **block editor** it uses `TreeSelect` from
`@wordpress/components`. In the **admin** (term, user, settings) it uses the native `wp_dropdown_pages()` function. The
stored value is always the post ID (integer) — use `absint` as the `sanitize_callback`.

```php
register_setting( 'my-settings-page', 'my_related_post', [
    'type'              => 'integer',
    'label'             => __( 'Related post', 'my-plugin' ),
    'description'       => __( 'Select a related post.', 'my-plugin' ),
    'default'           => 0,
    'sanitize_callback' => 'absint',
    'show_in_rest'      => true,
    'field'             => [
        'type'    => 'post-selector',
        'section' => 'my-section',
    ],
] );
```

The following `attributes` are supported for `post-selector`, in both the block editor and classic admin:

- **post_type** - (string) The post type to query. Default: current screen post type, or `'page'` if unavailable. The
  classic admin needs a hierarchical post type, since `wp_dropdown_pages()` lists no others: use `post-picker` for the
  rest. The block editor lists both.
- **show_option_none** - (string) Label for the "none" option. Default `'— Select —'`.
- **depth** - (int) Maximum nesting depth to display. Default `0` (no limit).
- **child_of** - (int) Restrict the list to children of this post ID. Default `0`.
- **post_status** - (string) A comma-separated list of the post statuses to list. Default `'publish'`.
- **exclude** - (array|string) Post IDs to leave out, an array or a comma-separated list. Posts below an excluded post
  are left out too.
- **sort_column** - (string) The column to sort by: `post_title`, `post_date`, `post_modified`, `post_name`,
  `post_author`, `post_parent`, `ID` or `menu_order` (only for post types with page attributes). Default `'post_title'`.
  The block editor sorts by one column, so a list of columns uses the first.
- **sort_order** - (string) `'ASC'` or `'DESC'`. Default `'ASC'`.

Any other `wp_dropdown_pages()` argument, i.e. `option_none_value` and `show_option_no_change`, works in the attributes
in classic admin only.

The classic admin lists the posts of `post_status`. A stored post that isn't listed, i.e. a draft, shows as none, and
saving stores that: add its status to `post_status` to keep it selectable.

#### Post picker example

The `post-picker` field type is a live-search box backed by the `/wp/v2/search` REST endpoint, in the block editor and
in classic admin (term, user and setting fields). It is suited for non-hierarchical post types or large post collections
where a flat tree select is impractical. The stored value is the post ID (integer) — use `absint` as the
`sanitize_callback`.

```php
register_post_meta( 'my-post-type', 'my_related_post', [
    'type'              => 'integer',
    'label'             => __( 'Related post', 'my-plugin' ),
    'description'       => __( 'Start typing to search for a post.', 'my-plugin' ),
    'default'           => 0,
    'sanitize_callback' => 'absint',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'field'             => [
        'type' => 'post-picker',
    ],
] );
```

The following `attributes` are supported for `post-picker`:

- **post_type** - (string) The post type to search. Default: current screen post type, or `'post'` if unavailable.
- **placeholder** - (string) The placeholder of the search box. Default `'Search…'`.

#### Color palette and gradient palette example

The `color-palette` and `gradient-palette` field types let the author pick one of the color or gradient presets of the
theme, in the block editor and in classic admin (term, user and setting fields). They offer the presets the block
editor's own pickers offer: the theme's, WordPress's defaults if the theme keeps them, and the ones added in Global
Styles. They have no custom color or gradient, use `color` for a free color.

The stored value is the **slug** of the preset, i.e. `contrast` or `gradient-5`, like a block's `backgroundColor`, and
`''` when the choice is cleared. What to do with the slug (a class, a CSS variable) is up to the code that reads it. A
slug the theme no longer has shows nothing selected, and is kept until the author picks another one. Use
`sanitize_html_class()` in the `sanitize_callback`, wrapped as below.

```php
register_post_meta( 'my-post-type', 'my_page_color', [
    'type'              => 'string',
    'label'             => __( 'Page color', 'my-plugin' ),
    'default'           => '',
    'sanitize_callback' => fn( $value ) => sanitize_html_class( $value ),
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'field'             => [
        'type'    => 'color-palette',
        'options' => [ 'accent-3', 'contrast', 'base' ], // Optional.
    ],
] );
```

`options` is optional: without it the field offers every preset, with it only the presets with these slugs, in this
order. A slug the theme doesn't have is left out. The palette is as wide as a `regular-text` input in classic admin, and
the `class` attribute replaces that.

Clicking the selected preset clears the choice, like in core's palettes, and so does the Clear button of a color
palette. The classic admin has a Clear button for gradients too, which core's gradient picker lacks without custom
gradients.

#### Media example

The `media` field type lets the author pick an image and/or video from the media library, in the block editor and in
classic admin (term, user and setting fields). The `accept` attribute restricts the selectable media with a
comma-delimited list of MIME types, e.g. `image/*`, `video/*` or `image/png,video/mp4`. Default: `image/*,video/*`. The
registered meta `type` decides what is stored:

- `'type' => 'integer'` stores the **attachment ID** (use `absint` as the `sanitize_callback`).
- `'type' => 'string'` stores **either** an attachment ID **or** an external media URL, chosen per post, and adds an
  "Insert from URL" action to the field, in the block editor and in classic admin. Use `Convert::to_media()` as the
  `sanitize_callback`: a string of digits is an attachment ID, anything else is sanitized as a URL. An external video
  must be a direct link to a video file, as embedded (oEmbed) videos are not supported. Only the `integer` and `string`
  meta types are supported.

An external URL is checked against `accept` in the editor, by the MIME type of its file extension: a URL with a known
type the field doesn't accept, i.e. `photo.jpg` in a field accepting `image/png`, is rejected with a notice, and a URL
without a known extension is accepted. Nothing is checked on the server, so use the `sanitize_callback` to validate
stored URLs. Classic admin has the same "Insert from URL" button for the `string` meta type, with the same check.
Picking media from the library replaces a stored URL with an attachment ID.

The `data-size` attribute is the image size displayed in classic admin, default `large`.

The picker needs **WordPress 6.8** or later for its intended look. Older versions render the Replace button as a plain
toolbar-style button.

```php
register_post_meta( 'page', 'hero_image', [
    'type'              => 'integer',
    'label'             => __( 'Hero image', 'my-plugin' ),
    'default'           => 0,
    'sanitize_callback' => 'absint',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'field'             => [
        'type'       => 'media',
        'attributes' => [ 'accept' => 'image/*' ], // Only images.
    ],
] );
```

#### Bindings

Fields can be **bound** to each other when they belong together, i.e. a media field and its focal point. A field and the
fields bound to it form a group, with one field of each field type. All fields are still rendered as separate fields,
each with its own label, description, section and priority, and every value is stored in a meta key of its own. The
binding lets the fields work together, and a field that would display the same thing as another leaves it out. What a
binding does depends on the field types:

| Field types           | Behaviour                                                                                                                                                                                                                                                                       |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `media`, `focalpoint` | The media field hides its preview, since the focal point picker displays the media. The focal point field is only displayed when there is media, and until then classic admin displays a hint. Selecting, replacing or removing the media resets the focal point to the center. |

All bindings work in the block editor and in classic admin (term, user and setting fields, see "Bindings in classic
admin" below). In classic admin, a `focalpoint` field without a bound `media` field only displays the hint, since those
screens have no featured image.

A binding is declared with the `bind` property inside the `field` array of **either** field, naming the meta key of the
other field. It makes no difference which field declares it. Keep the two fields next to each other, with the same
`section` and adjacent `priority` values, so editors see that they belong together.

```php
register_post_meta( 'page', 'hero_image', [
    'type'              => 'integer',
    'label'             => __( 'Hero image', 'my-plugin' ),
    'default'           => 0,
    'sanitize_callback' => 'absint',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'field'             => [
        'type'       => 'media',
        'attributes' => [ 'accept' => 'image/*' ],
    ],
] );

register_post_meta( 'page', 'hero_focal', [
    'type'              => 'string',
    'label'             => __( 'Focal point', 'my-plugin' ),
    'default'           => '0.5,0.5',
    'sanitize_callback' => [ Convert::class, 'to_focalpoint' ],
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'field'             => [
        'type' => 'focalpoint',
        'bind' => 'hero_image',
    ],
] );
```

- Changing two values in one action, i.e. selecting media, is a single undo step.
- A field can be bound to at most one field of each field type, and only to field types it accepts, never to its own.
- An invalid binding is ignored. A binding is invalid if it names a meta key without a field, its own meta key or a
  field with a `bind` of its own, if the field types can't be bound, or if the field already has a binding of the same
  field type (the first field by priority wins).
- A `focalpoint` field **without** a binding is a standalone focal point for the post **featured image**. It has nothing
  to show on a post type without `thumbnail` support.
- Custom field types can be bound too, by adding a `bindings` property to their entry in the
  `peroks_meta_fields_columns/{post|term|user|setting}/field_types` filter, listing the field types they can be bound
  to, e.g. `'bindings' => [ 'focalpoint' ]`. Only the field type a binding targets is checked, so list the pair in both
  entries for either field to be able to declare it. A `bindings` property in the `field` array of a meta key is
  ignored. Every field of a group receives all the others in its `field.bindings`, keyed by field type: in the block
  editor as a prop, in classic admin in the `data-bindings` attribute of its control.

#### Bindings in classic admin

On term, user and setting screens, the control of a bound field has `data-field` (its key) and `data-bindings` (the keys
of the other fields of its group, by field type) on its root element. Unbound fields keep their markup as is. When the
value of a bound field is committed (its input's `change` event), a small script fires one
`peroks-meta-fields-columns:redraw` event on `document`, with `detail.changed` (the keys that changed) and
`detail.values` (the current value of every bound field). It redraws nothing itself: each bound field listens to the
event and redraws what is affected, without knowing the other fields' internals, much like a React component
re-rendering from props.

A custom field type can take part in a binding the same way: add `Utils::get_binding_attributes( $key, $args )` to the
attributes of its control's root element, make its script depend on `peroks-meta-fields-columns-classic` (the script
firing the event), listen to the event, and follow three rules. The script's helpers for reading and writing a bound
field, `getBoundField()`, `getValue()` and `setValue()`, are on `window.peroksMetaFieldsColumns.bindings`:

- Redraws are idempotent: compare before touching the DOM or writing a value, so a write never triggers itself again.
- Related values are written in the same task, i.e. without an `await` in between, so they are announced in one event,
  like React's batched updates. A change that follows from an announced change, i.e. the focal point reset after the
  media changed, is announced in a second event.
- The field keeps its value in an input named after its key, and dispatches `change` when the value changes.

A bound `media` control also keeps the URL of its media in `data-url` on its root element, for a bound `focalpoint`
control to display the same media. The URL is empty without media.

Fields of one group can be registered for different settings pages; only the fields on the current page work together.

#### Focal point storage

A focal point is a pair of x and y fractions of the media width and height, from `0` to `1` (`0.5` and `0.5` is the
center), the same as the core focal point picker. The registered meta `type` and `sanitize_callback` decide how it is
stored, and `Convert::to_focalpoint( $value, $type )` converts any of the formats below to the given one:

| Meta `type` | `$type` argument | Stored value        | Sanitize callback                                            |
| ----------- | ---------------- | ------------------- | ------------------------------------------------------------ |
| `string`    | `string`         | `"0.5,0.25"`        | `[ Convert::class, 'to_focalpoint' ]`                        |
| `string`    | `css`            | `"50% 25%"`         | `fn( $value ) => Convert::to_focalpoint( $value, 'css' )`    |
| `object`    | `object`         | `[ 'x' => 0.5, … ]` | `fn( $value ) => Convert::to_focalpoint( $value, 'object' )` |
| `array`     | `array`          | `[ 0.5, 0.25 ]`     | `fn( $value ) => Convert::to_focalpoint( $value, 'array' )`  |

The `css` format is ready for use in the `object-position` and `background-position` CSS properties. An `object` or
`array` meta type needs a schema in `show_in_rest`. For `object`:

```php
'show_in_rest' => [
    'schema' => [
        'type'       => 'object',
        'properties' => [
            'x' => [ 'type' => 'number' ],
            'y' => [ 'type' => 'number' ],
        ],
    ],
],
```

and for `array`, where core requires the `items` schema:

```php
'show_in_rest' => [
    'schema' => [
        'type'  => 'array',
        'items' => [ 'type' => 'number' ],
    ],
],
```

`Convert::to_focalpoint()` can also be used directly as a `sanitize_callback`, but only for the default `string` format.
A `sanitize_callback` receives the meta key as the second argument, so don't use it directly for a meta key named
`object`, `array` or `css`. Use a closure instead.

The field reads every format, and sends an object for `object` meta, an array for `array` meta and an `"x,y"` string for
any other meta type, since the REST API validates a value against the meta type before the `sanitize_callback` runs.
Without a `sanitize_callback`, that is also the stored format. Use the `sanitize_callback` to normalize values from
other sources, e.g. other REST clients, `update_post_meta()` or WP-CLI.

#### Time field note

The `time` field type stores a **24-hour `HH:mm` string** (e.g. `"15:00"`) — no date component. Use
`sanitize_text_field` as the `sanitize_callback` and `'type' => 'string'` for the meta registration.

#### Rich text example

The `richtext` field type renders a classic (TinyMCE + Quicktags) editor for term meta, user meta and setting fields. It
is **not available for post meta** — post content already has the full block editor available via its own React panel.

```php
register_setting( 'test-setting-page', 'peroks_meta_fields_columns_test_richtext', [
    'type'              => 'string',
    'label'             => __( 'Richtext field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a richtext field description', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => fn( $value ) => current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value ),
    'show_in_rest'      => true,
    'field'             => [
        'type'    => 'richtext',
        'section' => 'test-section-one',
    ],
] );
```

**A `sanitize_callback` matters more here than for other field types.** `textarea` and `list` escape the stored value on
every render, so a missing callback only stores markup for whatever else reads the meta, i.e. your theme. `richtext`
can't do that: preserving real HTML through re-renders is the point of the field, so whatever is stored is rendered live
inside the TinyMCE editor. A missing or weak callback is a genuine stored-XSS risk. The pattern above mirrors how
WordPress core treats `post_content`: users with the `unfiltered_html` capability can save raw HTML, everyone else is
filtered through `wp_kses_post()`.

The following properties are supported inside the `field` array for `richtext`:

- **toolbar** - (array) A list of TinyMCE `toolbar1` button names (e.g. `[ 'bold', 'italic', 'link' ]`). Leave unset (or
  empty) for a reduced default button set, resolved through WordPress's own `teeny_mce_buttons` filter server-side, so a
  site that already customizes core's teeny editor gets the same customization here.
- **plugins** - (array) A list of TinyMCE plugins to load (e.g. `[ 'lists', 'wplink' ]`). Leave unset (or empty) for the
  default list, resolved through the `teeny_mce_plugins` filter. Resolves independently of `toolbar` — a custom
  `toolbar` still defaults to the teeny plugin list unless you also set `plugins` explicitly, e.g. to add whatever
  plugin your custom toolbar's buttons need.

**Term "Add new term" behavior**: the term quick-add form falls back to a plain, unenhanced textarea instead of the
classic editor — that form is submitted via AJAX and its fields are reset in place for reuse (`wp-admin/js/tags.js`)
without the classic editor's visual content ever syncing back to its underlying textarea, so a real editor there would
either show stale content or silently save it. This is the same reason WordPress core itself renders the Category
"Description" field as a plain textarea on that screen. The fallback still renders through the `richtext` control (which
adjusts its own rendering based on an internal render context, rather than the field type or a separate per-consumer
setting), so it still escapes rather than strips the stored HTML, and the `peroks_meta_fields_columns/richtext/*`
filters fire correctly there too. The term **edit** screen always renders the fully enhanced richtext control.

The classic-admin JS decides whether to enhance a richtext field by reading this render context from a `data-context`
attribute — a normal, filterable entry in the control's `attributes`, like every other field type. If your own
`peroks_meta_fields_columns/richtext/attributes` filter removes it (e.g. one that broadly strips `data-*` attributes for
an unrelated reason across every field type), the term "Add new term" fallback above would be enhanced when it must not
be. This is the same category of risk already noted for `sanitize_callback` above — peroks-meta-fields-columns doesn't
guard against it, so be deliberate about what a broad attributes filter touches on richtext fields specifically.

Because each richtext field loads its own classic editor instance, avoid registering many of them on a single page or
section — prefer a handful of well-scoped richtext fields over a page full of them.

### Actions

#### Plugin action hooks

| Hook                                | Description                                                                                            |
| :---------------------------------- | :----------------------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns_loaded` | Action fired when the plugin is fully loaded and ready. Receives the `Plugin` instance as an argument. |

### Filters

#### Field type filters

| Hook                                             | Description                                                                        |
| :----------------------------------------------- | :--------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns/field_controls`      | Filter the backend field controls array (term meta, user meta and setting fields). |
| `peroks_meta_fields_columns/post/field_types`    | Filter the supported post meta field types.                                        |
| `peroks_meta_fields_columns/setting/field_types` | Filter the supported setting field types.                                          |
| `peroks_meta_fields_columns/user/field_types`    | Filter the supported user meta field types.                                        |
| `peroks_meta_fields_columns/term/field_types`    | Filter the supported term meta field types.                                        |

Add new term, user and setting field types with `peroks_meta_fields_columns/field_controls`, which also holds their
render and enqueue callbacks. The `peroks_meta_fields_columns/{term|user|setting}/field_types` filters start from those
field controls and can only remove field types or adjust them per object type, i.e. add `bindings`: a field type added
only there isn't rendered.

#### General section and field rendering filters

| Hook                                                  | Description                                   |
| :---------------------------------------------------- | :-------------------------------------------- |
| `peroks_meta_fields_columns/section_args`             | Filter section arguments before rendering.    |
| `peroks_meta_fields_columns/render_section`           | Filter the section after rendering.           |
| `peroks_meta_fields_columns/render_field_label`       | Filter the field label after rendering.       |
| `peroks_meta_fields_columns/render_field_description` | Filter the field description after rendering. |
| `peroks_meta_fields_columns/render_field_control`     | Filter the field control after rendering.     |

`peroks_meta_fields_columns/section_args` applies to term, user, post panel and setting sections, except setting
sections added with `add_settings_section()` directly. Only the label, description and `open` can be changed: the fields
and order stay as registered. `peroks_meta_fields_columns/render_section` only applies to term and user sections, the
ones with peroks-meta-fields-columns markup.

#### Field-type attribute and render filters

| Hook                                                     | Description                                                                                                                                                                                                                                         |
| :------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns/field_control_args`          | Filter the `field` args before rendering an admin control or before sending a post meta field to the block editor. Receives `$field, $field_type, $key, $value, $args`. For post meta fields `$value` is `null` as the value is loaded client-side. |
| `peroks_meta_fields_columns/{field_type}/attributes`     | Filter the attributes array before rendering the control.                                                                                                                                                                                           |
| `peroks_meta_fields_columns/{field_type}/render_control` | Filter the control after rendering.                                                                                                                                                                                                                 |

`peroks_meta_fields_columns/field_control_args` only filters a field's `field` args (attributes, options etc.) when it
is rendered, and must return them as an array. The registered args are passed as its last argument, read-only. An empty
array gives a control without its attributes and options, and controls that need options (multibox, radio and dropdown)
render nothing in the classic admin.

Everything else, i.e. the label, description, meta type, default and the field type, can only be changed at
registration. The filter can't change them, and the field type is always reset to the registered one. To change them for
a field registered elsewhere, use the core
[`register_meta_args`](https://developer.wordpress.org/reference/hooks/register_meta_args/) filter for meta fields (the
meta key is its 4th argument) or the
[`register_setting_args`](https://developer.wordpress.org/reference/hooks/register_setting_args/) filter for setting
fields (the option name is its 4th argument). Add the filter before the field is registered. Check
`isset( $args['field'] )` first, as meta without a field has none:

```php
add_filter( 'register_meta_args', function ( array $args, array $defaults, string $object_type, string $meta_key ): array {
    if ( 'your_meta_key' === $meta_key && isset( $args['field'] ) ) {
        $args['field']['type'] = 'textarea';
        $args['label']         = __( 'Your label', 'your-text-domain' );
    }
    return $args;
}, 10, 4 );
```

To replace a built-in control for all fields of its type, use `peroks_meta_fields_columns/field_controls` (term, user
and setting fields) and `peroksMetaFieldsColumns.editor.RenderField` (post meta fields), see "Custom field types" and
"Post meta field types".

#### Object-type field rendering filters

| Hook                                                | Description                                                             |
| :-------------------------------------------------- | :---------------------------------------------------------------------- |
| `peroks_meta_fields_columns/setting/render_field`   | Filter the rendered markup for a setting field.                         |
| `peroks_meta_fields_columns/user/render_field`      | Filter the rendered markup for a user meta field.                       |
| `peroks_meta_fields_columns/term/render_add_field`  | Filter the rendered markup for a term meta field on the add term form.  |
| `peroks_meta_fields_columns/term/render_edit_field` | Filter the rendered markup for a term meta field on the edit term form. |

#### Value storage filters

| Hook                                               | Description                                                                                      |
| :------------------------------------------------- | :----------------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns/term/store_meta_value` | Filter a term meta value just before it is saved. Receives `$value, $term_id, $meta_key, $args`. |
| `peroks_meta_fields_columns/user/store_meta_value` | Filter a user meta value just before it is saved. Receives `$value, $user_id, $meta_key, $args`. |

#### Misc filters

| Hook                                   | Description                                                                                                |
| :------------------------------------- | :--------------------------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns/separator` | Filter the separator used to split or join string/array values. Receives `$separator, $field_type, $args`. |

### JavaScript Filters

#### Block editor filters

| Hook                                         | Description                                                                                                                                                                                                                                                                                                                                                                                                               |
| :------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `peroksMetaFieldsColumns.editor.RenderField` | Filter the rendered React field element in the block editor post panel. Receives `(null, { fieldType, value, metaArgs, metaKey, baseProps, postMeta, setPostMeta })`. The built-in field types add theirs at priority 5, so a filter at the default priority receives the built-in field. Return a React `Element` for the field types you render, wrap or replace, and the first argument unchanged for any other field. |

## Columns

Columns are generated in a similar way as fields, by adding a `column` property when registering **post**, **term** or
**user** meta. This will automatically add a new column to the respective admin table. There are no setting tables or
columns in WordPress core, so setting columns are not supported.

You can use fields and columns together on the same meta key, or just one of them.

**Warning:** all column values are displayed transparently, to everyone who can see the list table. Don't add a column
to a meta key whose value must not be seen.

![Sortable columns in the post list table](.wordpress-org/screenshot-5.png)

### Minimal post meta column example

Adding the `column` property as `true` or an empty array `[]` when registering post meta keys is enough to generate a
new column in the post list table for displaying the meta value.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [],
] );
```

### Column positioning

By default, new columns are added at the end of the table. You can change the position of the column by setting the
`position` property inside the `column` array. The value can be either an absolute integer index number or a string
defining the position in relation to existing columns.

The example below positions the new column **before** the "Date" column.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position' => 'before date',
    ],
] );
```

### Column header name

By default, the column header name is the same as the registered meta label. You can customize the column header name by
setting the `name` property inside the `column` array.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position'   => 'before date',
        'name'       => __( 'Something', 'peroks-meta-fields-columns' ),
    ],
] );
```

### Rendering column content

By default, the column content displays the meta value or the registered default value, escaped as plain text, with the
items of an array joined with commas. You can customize the column content by providing a `render` callback function
inside the `column` array. The callback receives the meta value as the first argument and returns the cell's HTML, so it
must escape what it outputs. The value is what `get_post_meta()`, `get_term_meta()` or `get_user_meta()` returns, i.e.
an array for a meta key that isn't `single`.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position'   => 'before date',
        'name'       => __( 'Something', 'peroks-meta-fields-columns' ),
        'render'     => fn( $value ) => esc_html( strrev( (string) $value ) ),
    ],
] );
```

A total of four arguments are passed to the `render` callback function. The expected **signature** for the render
callback is:

```php
/**
 * Renders a column cell value.
 *
 * @param mixed  $value The meta value or the registered default value.
 * @param int    $id The post, term or user ID.
 * @param string $column_name The column key, usually the same as the meta key.
 * @param array  $meta_args The registered meta args.
 *
 * @return string The rendered column cell content.
 */
function( mixed $value, int $id, string $column_name, array $meta_args ): string;
```

**Please note:** Native PHP functions will **fail** if too many arguments are passed. So, this will not work:
`'render' => 'strrev',`. Instead, wrap native functions in an anonymous function as shown in the example above.

### Hidden columns

You can set a column to be **hidden** by default by setting the `hidden` property inside the `column` array to `true`.
The column will still be available in the "Screen options" tab for users to enable if they want to.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position'   => 'before date',
        'name'       => __( 'Something', 'peroks-meta-fields-columns' ),
        'hidden'     => true,
    ],
] );
```

### Sortable columns

You can make a column **sortable** by setting the `sortable` property inside the `column` array to `true`. This will
allow users to sort the table by clicking the column header. A column of an `integer` or `number` meta key sorts by its
value, i.e. 2 before 10, any other column sorts as text.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position'   => 'before date',
        'name'       => __( 'Something', 'peroks-meta-fields-columns' ),
        'sortable'   => true,
    ],
] );
```

### Searchable columns

You can make a column **searchable** by setting the `searchable` property inside the `column` array to `true`. This will
include the meta values of this column when using the search box to filter the table.

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position'   => 'before date',
        'name'       => __( 'Something', 'peroks-meta-fields-columns' ),
        'searchable' => true,
    ],
] );
```

The meta values are matched as text: a row is found when its title (or name, or user fields) matches the search as
usual, **or** one of its searchable meta values contains the whole search string. That adds a lookup in the meta table
to every search, so keep searchable columns few on large sites. They only affect admin list tables, not frontend
queries. A search engine plugin that bypasses the database query searches without the meta values. For posts, a plugin
that only rewrites core's search condition still gets them added.

### Full example with all column properties

```php
register_post_meta( 'fields-test', 'peroks_meta_fields_columns_test_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'peroks-meta-fields-columns' ),
    'description'       => __( 'This is a text field description', 'peroks-meta-fields-columns' ),
    'default'           => __( 'Default text', 'peroks-meta-fields-columns' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id ): bool => current_user_can( 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position'   => 'before date',
        'name'       => __( 'Something', 'peroks-meta-fields-columns' ),
        'render'     => fn( $value ) => esc_html( strrev( (string) $value ) ),
        'hidden'     => true,
        'sortable'   => true,
        'searchable' => true,
    ],
] );
```

There are no required properties in the `column` array. All properties are optional, so you can leave the `column` array
empty or just set `column` to `true`.

- **name** - (string) The column header name. Default is the registered meta label.
- **position** - (int) If the value is an integer, it defines the index number where the column should be inserted.
- **position** - (string) If the value is a string, it defines the position in relation to existing columns:
  `before {column_key}` or `after {column_key}`.
- **render** - (callable) A callback function to render column content. It receives the meta value as the first argument
  and must return a string. Default is to display the meta value or the registered default value.
- **hidden** - (bool) Whether the column is hidden by default. Default is false.
- **sortable** - (bool) Whether the column is sortable by clicking the column header. Default is false.
- **searchable** - (bool) Whether the column is searchable using the search box. Default is false.

## Setting pages

In order to display setting fields, you need a setting **page**. You can use the native `add_submenu_page()` or
`add_menu_page()` functions for this, or the convenient `Setting_Pages::register_page()` method. The minimal example
below will create a new admin submenu under "Settings" for a custom settings page.

### Minimal setting page example

```php
Setting_Pages::register_page( 'your-setting-page-slug', [
    'menu_title' => __( 'Your menu title', 'peroks-meta-fields-columns' ),
    'page_title' => __( 'Your setting page title', 'peroks-meta-fields-columns' ),
] );
```

### Full sub-menu setting page example

```php
Setting_Pages::register_page( 'peroks-meta-fields-columns-settings', [
    'menu_title'         => __( 'Peroks Meta Fields and Columns', 'peroks-meta-fields-columns' ),
    'page_title'         => __( 'Peroks Meta Fields and Columns settings', 'peroks-meta-fields-columns' ),
    'page_description'   => __( 'Settings page description goes here.', 'peroks-meta-fields-columns' ),
    'parent_slug'        => 'options-general.php', // Default parent slug for sub-menus.
    'form_action'        => 'options.php',         // Default form action for settings pages.
    'capability'         => 'manage_options',      // Default capability for settings pages.
    'load_page_callback' => 'your_custom_enqueue_assets_function',
    'show_page_callback' => 'your_custom_render_page_function',
    'position'           => 20,
    'plugin_basename'    => plugin_basename( __FILE__ ),
] );
```

### Full top-level setting page example

```php
Setting_Pages::register_page( 'peroks-meta-fields-columns-settings', [
    'menu_type'          => 'top-menu',
    'menu_title'         => __( 'Peroks Meta Fields and Columns', 'peroks-meta-fields-columns' ),
    'page_title'         => __( 'Peroks Meta Fields and Columns settings', 'peroks-meta-fields-columns' ),
    'page_description'   => __( 'Settings page description goes here.', 'peroks-meta-fields-columns' ),
    'form_action'        => 'options.php',         // Default form action for settings pages.
    'capability'         => 'manage_options',      // Default capability for settings pages.
    'load_page_callback' => 'my_custom_enqueue_assets_function',
    'show_page_callback' => 'my_custom_render_page_function',
    'position'           => 20,
    'icon_url'           => 'dashicons-admin-generic',
    'plugin_basename'    => plugin_basename( __FILE__ ),
] );
```

#### register_page arguments

- **menu_type** - (string) Either `sub-menu` (default) or `top-menu`.
- **menu_title** - (string) The text to be displayed in the menu.
- **page_title** - (string) The text to be displayed as the setting page title.
- **page_description** - (string) An optional description displayed below the page title.
- **form_action** - (string) The form action URL for submitting the settings form. Default is `options.php`.
- **capability** - (string) The capability required to display the menu and to save the settings. Default is
  `manage_options`.
- **load_page_callback** - (callable|null) Supports a custom callback function to load assets for the settings page.
  Default is `null`.
- **show_page_callback** - (callable) Supports a custom callback function to render the settings page.
- **position** - (int|null) The position in the menu order this item should appear. Default is `null`.
- **plugin_basename** - (string|null) Provide a plugin basename to display a "Settings" link on the plugins page.
  Default is `null`.
- **parent_slug** - (string|null) The parent menu slug. Only used for submenu pages. Default is `options-general.php`.
- **icon_url** - (string|null) The icon (URL or dashicon name) to be displayed for **top-level** menus. Default is
  `null`.

## Installation

Install **Peroks Meta Fields and Columns** from the plugin screen in the WordPress admin and activate it.

Then open **Settings > Peroks Meta Fields and Columns**.

### Multisite

Network activation works, and everything is per site, except user fields: user meta is shared by the whole network.
There are no network settings.

## Build

Requirements:

- PHP 8.2 or later and [Composer](https://getcomposer.org/) 2
- Node 24.15 or later (see `.nvmrc`) and npm 11 or later

```bash
composer install
npm install
```

Development watch, production build, and format and lint:

```bash
npm run start
npm run build
npm run lint    # TypeScript, JS and CSS
composer lint   # PHP
```

For demo fields and columns, symlink `dev/demo-fields.php` into the site's `mu-plugins` folder.

## Releases

Pushing a version tag, i.e. `2.0.0`, builds the plugin and commits it to the WordPress.org Subversion repository
(`.github/workflows/release.yml`). `.distignore` lists what stays out of a release.

## Architecture

```
peroks-meta-fields-columns.php  Entry point: autoloader, class runner
inc/                            PHP classes: setup, fields and columns per object type, rendering, schemas, conversion
inc/admin/                      PHP classes of the admin screen: definitions, validation, registration and abilities
src/admin/                      The admin screen (React), calls the abilities through the REST API
src/editor/                     Block editor post meta panel (React), a script per field type
src/classic/                    Classic admin scripts (vanilla JS) enhancing the PHP rendered controls
src/shared/                     Modules shared by both
dev/                            Demo fields, not released
build/                          wp-scripts output, never edit directly
```

Each field type is a script and style of its own, enqueued by the type's `enqueue_control` callback only on screens with
a field of that type. Classic control scripts that take part in bindings depend on `peroks-meta-fields-columns-classic`,
which exposes `window.peroksMetaFieldsColumns.bindings`. If you replace a built-in field type's entry in
`peroks_meta_fields_columns/field_controls` or `peroks_meta_fields_columns/post/field_types`, keep its `enqueue_control`
callback, or its assets no longer load. If your own code adds field markup to a page after it has loaded, call that
callback on the page yourself.
