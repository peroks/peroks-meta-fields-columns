# Developing with Peroks Meta Fields and Columns

Developer documentation for [Peroks Meta Fields and Columns](README.md). The README describes what the plugin does and
how to use it in the WordPress admin, without any code.

## Contents

- [Meta definitions](#meta-definitions): abilities, capability and stored version
- [Registering fields](#registering-fields): post meta, term meta, user meta, settings and setting pages
- [Security and sanitizing](#security-and-sanitizing): security callbacks, locked keys, sanitizing and validation
- [Configuring fields](#configuring-fields): properties, sections, field types, bindings, classic admin and block editor
- [Custom field types](#custom-field-types): classic admin (PHP) and block editor (React)
- [Hooks](#hooks): actions, PHP filters, JavaScript filters
- [Columns](#columns): properties and a full example
- [Development](#development): build, releases, architecture

## Meta definitions

Manage the meta definitions on **Settings > Peroks Meta Fields and Columns**, the meta definition screen that the
[README](README.md#getting-started) describes.

- Everything the meta definition screen does is also available as abilities in the `peroks-meta-fields-columns` category
  (WordPress 6.9). They may change in any release.
- `peroks_meta_fields_columns/capability` filters the capability needed to manage the definitions (`manage_options` by
  default).
- Each definition stores the version of the plugin that saved it, so later versions can upgrade an older one.

## Registering fields

Add a `field` property to a meta key or setting when you register it with the native WordPress functions, and a `column`
property to post, term and user meta, see [Columns](#columns).

Calls to the plugin's classes, such as `Setting_Pages::register_page()` or `Post_Fields::register_section()`, cause a
fatal error when the plugin isn't active: guard them with `class_exists()`, see [Sections](#sections).

Field, section and settings page descriptions may contain inline HTML, such as links, emphasis and `<code>`, i.e. what a
paragraph can contain. Block elements like `<p>` and `<ul>` are removed. The same filter, `Utils::kses_description()`,
is used on the classic screens and in the block editor, while labels are always plain text.

### Post meta

The post meta registration below generates a **text input field** for editing the post meta value in the block editor.
The `field` property is the only addition to a normal registration, and only its `type` is required.

```php
register_post_meta( 'my-post-type', 'my_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'my-text-domain' ),
    'description'       => __( 'This is a text field description', 'my-text-domain' ),
    'default'           => __( 'Default text', 'my-text-domain' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_post', $id ),
    'show_in_rest'      => true, // Required for post meta in the block editor.
    'single'            => true,
    'field'             => [
        'type' => 'text',
    ],
] );
```

Post meta keys **must** be registered with `'show_in_rest' => true` to be available in the block editor. Without it, no
field will be generated.

### Term meta

Register term meta with `register_term_meta()`. Its fields appear on the add and edit term screens, and need no
`show_in_rest`.

```php
register_term_meta( 'my-taxonomy', 'my_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'my-text-domain' ),
    'description'       => __( 'This is a text field description', 'my-text-domain' ),
    'default'           => __( 'Default text', 'my-text-domain' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_term', $id ),
    'single'            => true,
    'field'             => [
        'type' => 'text',
    ],
] );
```

### User meta

Register user meta with `register_meta( 'user', … )`. Its fields appear on the profile screens, and need no
`show_in_rest`.

```php
register_meta( 'user', 'my_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'my-text-domain' ),
    'description'       => __( 'This is a text field description', 'my-text-domain' ),
    'default'           => __( 'Default text', 'my-text-domain' ),
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_user', $id ),
    'single'            => true,
    'field'             => [
        'type' => 'text',
    ],
] );
```

### Settings and setting pages

Register a setting with `register_setting()`. Its field is shown in a section of a setting page.

```php
register_setting( 'my-settings-page', 'my_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'my-text-domain' ),
    'description'       => __( 'This is a text field description', 'my-text-domain' ),
    'default'           => __( 'Default text', 'my-text-domain' ),
    'sanitize_callback' => 'sanitize_text_field',
    'field'             => [
        'type'    => 'text',
        'section' => 'my-section', // A section is required for setting fields
    ],
] );
```

For setting fields, the `section` property is **required** inside the `field` array. See [Sections](#sections).

In order to display setting fields, you need a setting **page**. You can create your own with the native
`add_submenu_page()` or `add_menu_page()` functions, or with the convenient `Setting_Pages::register_page()` method. The
minimal example below will create a new admin submenu under "Settings" for a custom settings page.

#### Minimal setting page example

```php
Setting_Pages::register_page( 'my-settings-page', [
    'menu_title' => __( 'My menu title', 'my-text-domain' ),
    'page_title' => __( 'My setting page title', 'my-text-domain' ),
] );
```

#### Full setting page example

```php
Setting_Pages::register_page( 'my-settings-page', [
    'menu_title'         => __( 'My menu title', 'my-text-domain' ),
    'page_title'         => __( 'My setting page title', 'my-text-domain' ),
    'page_description'   => __( 'Settings page description goes here.', 'my-text-domain' ),
    'parent_slug'        => 'options-general.php', // Default parent slug for sub-menus.
    'form_action'        => 'options.php',         // Default form action for settings pages.
    'capability'         => 'manage_options',      // Default capability for settings pages.
    'load_page_callback' => 'my_custom_enqueue_assets_function',
    'show_page_callback' => 'my_custom_render_page_function',
    'position'           => 20,
    'plugin_basename'    => plugin_basename( __FILE__ ),
] );
```

#### Top-level setting page

Set `menu_type` to `top-menu`, or give an `icon_url`, to add a top-level menu item instead of a `sub-menu` under an
existing menu, by default "Settings". `parent_slug` then has no use, and `icon_url` sets the icon.

```php
'menu_type' => 'top-menu',
'icon_url'  => 'dashicons-admin-generic',
```

#### register_page arguments

- **menu_type** - (string) Either `sub-menu` or `top-menu`. Default is `top-menu` when `icon_url` is given or
  `parent_slug` is the page's own slug, otherwise `sub-menu`.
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
  Default is an empty string.
- **parent_slug** - (string|null) The parent menu slug. Only used for submenu pages. Default is `options-general.php`.
- **icon_url** - (string|null) The icon (URL or dashicon name) to be displayed for **top-level** menus. Default is an
  empty string.

## Security and sanitizing

For what you register in code, Peroks Meta Fields and Columns builds the admin UI and adds no permission checks of its
own, so set the callbacks that decide what a valid value is and who may change it.

### Security callbacks

- **`sanitize_callback`:** every meta key and setting with a field and no callback of its own gets the plugin's, which
  sanitizes by the field type, see [Sanitizing](#sanitizing). Register your own to decide what a value may be: it is
  then the only one.
    - Pass it as an arg of the registration. A filter added with `add_filter()` after the registration runs after the
      plugin's callback, on an already sanitized value.
    - When a registration for one post type or taxonomy has a callback, WordPress runs only that one, also when it is
      the plugin's. So your callback for all of them doesn't run where the key is registered again for one of them with
      a field, also a field added on the meta definition screen. Pass your callback in that registration too.
    - Registering a key again doesn't remove the callback of the earlier registration, as in WordPress. To change the
      field of a key, change its args with the `register_meta_args` or `register_setting_args` filter instead.
    - Register meta and settings on `init` or later, so the plugin is loaded and knows the custom field types.
- **`auth_callback`** (post, term and user meta): register one to restrict who can edit a key. WordPress decides with
  `edit_post_meta`, `edit_term_meta` or `edit_user_meta`, which runs it with `$allowed`, the meta key, the object ID and
  the ID of the user it asks about.
    - Without a callback, anyone who can edit the post, term or user can edit the key, including users on their own
      profile. The first examples only check the capability WordPress would check anyway: change it to restrict.
    - A key starting with an underscore is protected instead: nobody can edit it, and its field is never shown, except
      for a super admin on a multisite.
    - A callback replaces that rule and gets the decision in `$allowed`, which is false for a protected key, so start
      with `$allowed &&` to keep a protected key protected. A key whose callback returns false can't be edited either.
    - The Add New Term form is the exception: it shows every field, but saves only those the user can edit.
    - **Known WordPress issue:** restricting a post meta key can make the block editor show "Updating failed" to users
      who can't edit it, see [Locked keys in the block editor](#locked-keys-in-the-block-editor).
- **Settings** have no `auth_callback`. Who can save them is the capability of the setting page, `manage_options` by
  default, see [Settings and setting pages](#settings-and-setting-pages). A page you register yourself needs core's
  `option_page_capability_{$option_page}` filter to let anyone below `manage_options` save.

### Locked keys in the block editor

Once one post meta key is edited, the block editor sends all of them. WordPress refuses a key the user can't edit,
unless it has a single value that is already stored and comes back unchanged. The save then shows "Updating failed". The
post and the other meta keys are saved by then, but what WordPress does after the meta, such as the
`wp_after_insert_post` action, is skipped. This is WordPress core behaviour
([Trac #48426](https://core.trac.wordpress.org/ticket/48426)), which the plugin doesn't change. It hits:

- a locked key without a stored value, also when it has a registered default,
- every locked key with `'single' => false`,
- a stored value that comes back different, for example a boolean stored as `'0'`.

Until WordPress fixes it, restrict only single-value keys, and give each a stored value: its registered default, or else
an empty value of its type (`''`, `0` or `false`).

```php
// Gives the locked key a stored value, which the block editor sends back unchanged.
add_action( 'save_post_my-post-type', function ( int $post_id ): void {
	add_post_meta( $post_id, 'my_text', '', true ); // The registered default, if the key has one.
} );
```

WordPress runs this before it checks the meta, so existing posts are covered on their next save. A boolean already
stored as `'0'` has to be changed to `false`.

### Sanitizing

Every write to a meta key or setting with a field goes through its `sanitize_callback`: the field's screen, the block
editor, the REST API and your own code, i.e. `update_post_meta()` or `update_option()`. The plugin's callback does this,
when the registration has none:

1. **Conversion:** the value gets the shape and type of the field's schema, i.e. a list's lines become an array, `'10'`
   becomes `10` and a date gets the stored format. An empty string stays as it is.
2. **Sanitizing:** each string is sanitized by the `format` of its schema, also inside arrays, objects and the `anyOf`
   or `oneOf` schema it matches.

The callback never refuses a value, as WordPress stores what it returns. An array or object the schema has no place for
is kept, with its strings sanitized. But when the schema describes some properties of an object, the others are removed,
unless it allows them with `additionalProperties`: the REST API would return `null` for the whole object if they were
kept. A value is **validated** before the write, where it can be refused:

| Saved from                     | Before the write                                                   | `sanitize_callback` |
| :----------------------------- | :----------------------------------------------------------------- | :------------------ |
| Term, user and setting screens | the plugin converts, validates and sanitizes with core's functions | converts, sanitizes |
| Block editor                   | the editor converts, then the REST API validates and sanitizes     | converts, sanitizes |
| REST API                       | core validates and sanitizes                                       | converts, sanitizes |
| Code, WP-CLI, imports          |                                                                    | converts, sanitizes |

The screens validate against the schema of the field. What happens to an invalid value:

| Saved from             | An invalid value                                                                                   |
| :--------------------- | :------------------------------------------------------------------------------------------------- |
| Term and user screens  | is skipped, the current value stays                                                                |
| Setting screens        | keeps the current value and shows a settings error                                                 |
| Block editor, REST API | is refused when it breaks the registered type, or the schema of an array or object, else sanitized |
| Code                   | is converted and sanitized, never refused                                                          |

So the block editor and the REST API store an empty string for an invalid email address, but a number above `max` as it
is. To refuse such values there too, register your own `show_in_rest.schema`.

| Field type                      | Meta type                      | Validated by the screens    | Sanitized with                                          |
| :------------------------------ | :----------------------------- | :-------------------------- | :------------------------------------------------------ |
| text, tel, radio, dropdown      | `string`                       |                             | `sanitize_text_field()`                                 |
| textarea                        | `string`                       |                             | `sanitize_textarea_field()`                             |
| richtext                        | `string`                       |                             | `wp_kses_post()`, unless the user has `unfiltered_html` |
| password                        | `string`                       |                             | trimmed, and checked for valid UTF-8                    |
| email                           | `string`                       | an email address            | `sanitize_email()`                                      |
| url                             | `string`                       |                             | `sanitize_url()`                                        |
| color                           | `string`                       | a hex color, or empty       | `Convert::to_color()`, keeps an alpha channel           |
| color-palette, gradient-palette | `string`                       |                             | `sanitize_html_class()`                                 |
| date                            | `string`                       | `Y-m-d`                     | `sanitize_text_field()`                                 |
| datetime                        | `string`                       | a date and time             | `sanitize_text_field()`                                 |
| time                            | `string`                       | `H:i` or `H:i:s`            | `sanitize_text_field()`                                 |
| number                          | `integer`, `number`            | the `min`, `max` attributes | the type conversion                                     |
| checkbox, toggle                | `boolean`, `integer`, `string` |                             | the type conversion, `sanitize_text_field()`            |
| multibox                        | `array`, `string`              |                             | `sanitize_text_field()`, each item                      |
| list                            | `array`                        |                             | `sanitize_text_field()`, empty items are dropped        |
| list                            | `string`                       |                             | `sanitize_textarea_field()`                             |
| media                           | `string`                       |                             | `Convert::to_media()`                                   |
| media                           | `integer`                      | `0` or more                 | the type conversion                                     |
| focalpoint                      | `object`, `array`              | `x` and `y` from 0 to 1     | the type conversion                                     |
| focalpoint                      | `string`                       |                             | `sanitize_text_field()`                                 |
| post-selector, post-picker      | `integer`                      | `0` or more                 | the type conversion                                     |

A string without a `format`, i.e. of a custom field type without one, is sanitized with `sanitize_textarea_field()`,
which strips tags. The options of a radio, dropdown or multibox field aren't validated: register your own callback or
schema if only they may be stored.

**Empty values.** A screen and the block editor delete an empty value, unless the schema is a string that accepts `''`,
so the registered default applies. A setting stores its registered default instead. A checkbox's or toggle's
`true`/`false` becomes `1`/`0` for an integer or number and `'1'`/`''` for a string: any of `true`, `1`, `'1'` and
`'on'` reads as ticked, and `false`, `0`, `'0'`, `'false'` and `''` as unticked.

**Your own `sanitize_callback`** must give the same result when it runs on its own output, and have no side effects. The
screens still convert and validate a value before it. In addition to the value, up to 3 extra arguments are passed to
it, so some native PHP functions like `intval()` **fail**. Use `absint()` or wrap the function in an anonymous function:

```php
'sanitize_callback' => fn( $value ) => intval( $value ),
```

Wrap a function whose second argument means something else too: `sanitize_html_class()` returns it for an empty value,
so used directly it stores the meta key when a field is cleared.

### Schemas

**The schema** of a field is the registered `show_in_rest.schema` when there is one. Otherwise it comes from the field
type's `get_schema` callback, see [Classic admin (PHP)](#classic-admin-php). The registered `type` always wins, and
without a callback the schema is just the type.

The `format` of a string says how it is sanitized. `email` and `date-time` are core's formats. `color`, `date`,
`html-class`, `media`, `password`, `richtext`, `text`, `textarea`, `time` and `url` are the plugin's own, which core
ignores. A registered schema of a string without a `format` keeps the field type's. Its `items` and `properties` don't:
set their `format` yourself.

For an `array` or `object` key in the REST API without a schema of its own, the plugin adds the field type's at
registration, as core needs the items of an array. Other keys keep what core does with their registered type.

**Convert stored values first.** If you register a stricter `show_in_rest.schema`: once one post meta key is edited, the
block editor sends all of them, and REST validates each value against its schema. A stored value that doesn't match it,
i.e. an older date format or an option that no longer exists, then fails the save ("Updating failed"). Convert or delete
such values before you register the schema. A schema that refuses an empty string, i.e. an `enum` or a date format, also
fails the save on posts where the key was never saved ([Trac #66377](https://core.trac.wordpress.org/ticket/66377)):
give such a key a `default`.

When a settings form is saved, the submitted value is prepared in `sanitize_option_{$option}` at priority 5, before the
`sanitize_callback`. A setting written by your code isn't validated, like meta.

### Dates and times

| Field type | Stored value                               |
| :--------- | :----------------------------------------- |
| date       | `Y-m-d`, i.e. `2026-09-13`                 |
| datetime   | `Y-m-d\TH:i:s`, i.e. `2026-09-13T12:00:00` |
| time       | `H:i` (24-hour), i.e. `12:00`              |

Give a `default` in the stored format: until a value is saved, reading the meta or setting returns the default as you
wrote it.

**Time zone.** No offset is stored: a value is a local time in the site's timezone, as core reads a post's date. A date
or datetime with an offset is converted to it, so in Oslo `2026-12-31T23:30:00Z` is stored as `2027-01-01` by a date
field. Changing the site's timezone leaves stored values as they are.

**Controls.** The classic screens use the browser's own inputs, in the browser's format, and so does the block editor's
time field. The block editor's date and datetime pickers follow the site like core's: a 12 or 24-hour clock from the
time format, the order of day, month and year from the translation, and the first day of the week. The `is12Hour`,
`dateOrder` and `startOfWeek` attributes override them. The classic screens and the block editor store the same formats.

**Seconds.** Picking a day in an empty datetime field in the block editor takes the seconds from the clock, as core does
for a post date. The classic screens show no seconds, so saving a datetime there sets them to `00`.

**Your own layout.** A date or datetime is converted to the layout above, also with your own `show_in_rest.schema`. To
keep another layout that code or the REST API writes, set `'format' => 'text'` in the schema, see [Schemas](#schemas).
The controls still send the layout above.

**Core behaviour to know about:**

- Core's Date block, bound to a date or datetime, reads it as UTC: with the site in New York, `2026-12-31` shows as 30
  December.
- On WordPress 6.9, an empty datetime field in the block editor starts from the user's clock, not the site's.
- A date that doesn't exist, i.e. `2026-02-30`, isn't refused: the layout is checked, as core does with a date and time.
  The controls can't produce one, but code and a `default` can.

## Configuring fields

Everything inside the `field` array: its properties, sections, field types and bindings.

### Field properties

In addition to the `type` and `section` properties (see [Sections](#sections)), the following properties are supported
inside the `field` array:

- **options** - (array) An array of options **required** for `dropdown`, `radio` and `multibox` field types. The options
  can be an associative or plain (numerical) array. For associative arrays, the array key will be used as the option
  value, and the array value as the option label. For plain arrays, the option value and label will both be the array
  value. See **store** below to make this explicit instead of relying on that guess.
- **store** - (string) Which half of each `options` entry is submitted: `'key'`, `'value'` or `'auto'` (default), which
  guesses from the array shape, as described above. Set it explicitly when the keys are sequential integers from 0, i.e.
  `[ 0 => 'Disabled', 1 => 'Classic' ]`: such an array looks like a plain list, so `'auto'` would submit the labels.
- **attributes** - (array) HTML attributes to merge into the field controls (usually `<input>`, `<select>` or
  `<textarea>` elements). Use them to extend or override the defaults, e.g. with your own classes, styles, placeholders
  or `autocomplete`, which no control has by default. The block editor gets the same attributes, converted to React
  props: use HTML names, i.e. `class`, which becomes the `className` of the field's wrapper there. Write `style` as a
  string, `'color: #c00'`; a `;` inside a value isn't supported.
- **priority** - (int) An integer controlling the display order of the field inside its section (if any). Lower numbers
  are displayed first. Default is 10.
- **separator** - (string) Sometimes values must be converted from string to array or vice versa. The `separator`
  property defines the character(s) used to split or join strings to and from arrays. The default is a comma (`,`)
  except for lists where it is a newline (`\n`). The block editor uses the same separator as the classic screens.

#### Dropdown example with options and custom attributes

```php
'field' => [
    'type'       => 'dropdown',
    'section'    => 'my-section-two',
    'options'    => [ // Used to populate the <option> elements in the <select>.
        'option1' => __( 'Option 1', 'my-text-domain' ),
        'option2' => __( 'Option 2', 'my-text-domain' ),
        'option3' => __( 'Option 3', 'my-text-domain' ),
    ],
    'attributes' => [ // Add classes and styles to the <select> element.
        'class' => 'large-text',
        'style' => 'width: 50%;',
    ],
    'priority'   => 5, // Display the dropdown before other fields in the section.
],
```

#### Radio example with integer keys and `store`

```php
'type'              => 'integer',
'sanitize_callback' => 'absint',
'field'             => [
    'type'    => 'radio',
    'section' => 'my-section-two',
    'store'   => 'key', // Without this, 0, 1, 2 would be indistinguishable from an unkeyed list.
    'options' => [
        0 => __( 'Disabled', 'my-text-domain' ),
        1 => __( 'Classic', 'my-text-domain' ),
        2 => __( 'Interactivity', 'my-text-domain' ),
    ],
],
```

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
        'label' => __( 'My section', 'my-text-domain' ),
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
  choice is kept, as for core's panels. On a user's very first visit to the block editor, the panel can stay closed
  until the next visit. Default is `false`, closed like most panels.

In the block editor, each section is displayed as a collapsible `<PluginDocumentSettingPanel>` panel (roughly the same
as the `<PanelBody>` component) with the section description (if any) at the top, followed by the fields. Fields without
a section are placed in a default "Settings" panel.

Note that the signature for `Setting_Fields::register_section()` differs slightly from the others, as it requires the
**setting page slug** as the first argument. `Setting_Fields::register_section()` is just a convenient wrapper for the
native `add_settings_section()` function, which you can also use directly.

#### Setting section example

```php
Setting_Fields::register_section( 'my-settings-page', 'my-section', [
    'label'       => __( 'My section', 'my-text-domain' ),
    'description' => __( 'This is the description of my section.', 'my-text-domain' ),
    'priority'    => 90,
] );

register_setting( 'my-settings-page', 'my_text', [
    'type'              => 'string',
    'label'             => __( 'Text field', 'my-text-domain' ),
    'description'       => __( 'This is a text field description', 'my-text-domain' ),
    'default'           => __( 'Default text', 'my-text-domain' ),
    'sanitize_callback' => 'sanitize_text_field',
    'show_in_rest'      => true,
    'field'             => [
        'type'    => 'text',
        'section' => 'my-section',
    ],
] );
```

### Field types

Notes for the field types that need them: what they store and their attributes. The list of field types is in the
[README](README.md#fields).

#### Post selector and post picker

Both store the post ID (integer).

- `post-selector` is a hierarchical post selector: `TreeSelect` from `@wordpress/components` in the block editor, and
  core's `wp_dropdown_pages()` in classic admin (term, user and setting fields).
- `post-picker` is a live-search box backed by the `/wp/v2/search` REST endpoint, in the block editor and in classic
  admin. It is suited for non-hierarchical post types or large post collections where a flat tree select is impractical.

```php
'field' => [
    'type'       => 'post-picker',
    'attributes' => [ 'post_type' => 'page' ],
],
```

In both the block editor and classic admin, the `attributes` of `post-selector` take the arguments of core's
[`wp_dropdown_pages()`](https://developer.wordpress.org/reference/functions/wp_dropdown_pages/): `show_option_none`,
`depth`, `child_of`, `post_status` (default `'publish'`), `exclude`, `sort_column` and `sort_order`. These differ or are
added:

- **post_type** - (string) The post type to query. Default: current screen post type, or `'page'` if unavailable. The
  classic admin needs a hierarchical post type, since `wp_dropdown_pages()` lists no others: use `post-picker` for the
  rest. The block editor lists both.
- **show_option_none** - (string) Label for the "none" option. Default `'— Select —'`.
- **exclude** - Posts below an excluded post are left out too.
- **sort_column** - The block editor sorts by one column, so a list of columns uses the first.
- **post_status** - A stored post that isn't listed, i.e. a draft, shows as none, and saving stores that: add its status
  to `post_status` to keep it selectable.
- Any other `wp_dropdown_pages()` argument, i.e. `option_none_value` and `show_option_no_change`, works in classic admin
  only.

The following `attributes` are supported for `post-picker`:

- **post_type** - (string) The post type to search. Default: current screen post type, or `'post'` if unavailable.
- **placeholder** - (string) The placeholder of the search box. Default `'Search…'`.

#### Multibox and list

Stored as an array (`'type' => 'array'`), both hold **strings**, also for numbers: `[ 5, 7 ]` saved from code is stored
as `[ '5', '7' ]`, and the REST API refuses numbers. To store integers, register your own schema, which puts the key in
the REST API:

```php
'type'         => 'array',
'show_in_rest' => [
    'schema' => [
        'items' => [ 'type' => 'integer' ],
    ],
],
```

#### Color palette and gradient palette

The `color-palette` and `gradient-palette` field types let the author pick one of the color or gradient presets of the
theme, in the block editor and in classic admin (term, user and setting fields). They offer the presets the block
editor's own pickers offer: the theme's, WordPress's defaults if the theme keeps them, and the ones added in Global
Styles. They have no custom color or gradient, use `color` for a free color.

The stored value is the **slug** of the preset, i.e. `contrast` or `gradient-5`, like a block's `backgroundColor`, and
`''` when the choice is cleared. What to do with the slug (a class, a CSS variable) is up to the code that reads it. A
slug the theme no longer has shows nothing selected, and is kept until the author picks another one.

```php
'field' => [
    'type'    => 'color-palette',
    'options' => [ 'accent-3', 'contrast', 'base' ], // Optional.
],
```

`options` is optional: without it the field offers every preset, with it only the presets with these slugs, in this
order. A slug the theme doesn't have is left out. The palette is as wide as a `regular-text` input in classic admin, and
the `class` attribute replaces that.

Clicking the selected preset clears the choice, like in core's palettes, and so does the Clear button of a color
palette. The classic admin has a Clear button for gradients too, which core's gradient picker lacks without custom
gradients.

#### Media

The `media` field type lets the author pick an image and/or video from the media library, in the block editor and in
classic admin (term, user and setting fields). The registered meta `type` decides what is stored:

- `'type' => 'integer'` stores the **attachment ID**.
- `'type' => 'string'` stores **either** an attachment ID **or** an external media URL, chosen per post, and adds an
  "Insert from URL" action to the field, in the block editor and in classic admin. A string of digits is an attachment
  ID, anything else is sanitized as a URL. An external video must be a direct link to a video file, as embedded (oEmbed)
  videos are not supported. Only the `integer` and `string` meta types are supported.

An external URL is checked against `accept` in the editor by the MIME type of its file extension: a known type the field
doesn't accept is rejected with a notice, and a URL without a known extension is accepted. Nothing is checked on the
server, so validate stored URLs in the `sanitize_callback`. Picking media from the library replaces a stored URL with an
attachment ID.

The following `attributes` are supported for `media`:

- **accept** - (string) A comma-delimited list of MIME types that restricts the selectable media, e.g. `image/*`,
  `video/*` or `image/png,video/mp4`. Default: `image/*,video/*`.
- **data-size** - (string) The image size displayed in classic admin. Default `large`.

```php
'field' => [
    'type'       => 'media',
    'attributes' => [ 'accept' => 'image/*' ], // Only images.
],
```

#### Rich text

The `richtext` field type renders a classic (TinyMCE + Quicktags) editor for term meta, user meta and setting fields. It
is **not available for post meta** — post content already has the full block editor available via its own React panel.

```php
'field' => [
    'type'    => 'richtext',
    'section' => 'my-section',
],
```

The plugin's `sanitize_callback` treats rich text like core treats `post_content`: users with the `unfiltered_html`
capability can save any HTML, everyone else is filtered through `wp_kses_post()`.

**Take care with a callback of your own.** `textarea` and `list` escape the stored value on every render, but `richtext`
can't: preserving real HTML through re-renders is the point of the field, so whatever is stored is rendered live inside
the TinyMCE editor. A weak callback is a genuine stored-XSS risk.

The following properties are supported inside the `field` array for `richtext`:

- **toolbar** - (array) A list of TinyMCE `toolbar1` button names (e.g. `[ 'bold', 'italic', 'link' ]`). Leave unset (or
  empty) for a reduced default button set, resolved through WordPress's own `teeny_mce_buttons` filter server-side, so a
  site that already customizes core's teeny editor gets the same customization here.
- **plugins** - (array) A list of TinyMCE plugins to load (e.g. `[ 'lists', 'wplink' ]`). Leave unset (or empty) for the
  default list, resolved through the `teeny_mce_plugins` filter. Resolves independently of `toolbar` — a custom
  `toolbar` still defaults to the teeny plugin list unless you also set `plugins` explicitly, e.g. to add whatever
  plugin your custom toolbar's buttons need.

Good to know:

- **Add new term form:** it shows a plain textarea instead of the classic editor, as core does for the Category
  description. The form is submitted with AJAX and its fields are reset in place, so the editor's visual content would
  never sync back to its textarea. The textarea still renders through the `richtext` control, so the stored HTML is
  escaped, not stripped, and the `peroks_meta_fields_columns/richtext/*` filters fire. The term **edit** screen always
  shows the full editor.
- **`data-context` attribute:** the classic admin script reads it from the control's `attributes` to tell the Add new
  term form from the edit screen. A `peroks_meta_fields_columns/richtext/attributes` filter that removes it, i.e. one
  that strips all `data-*` attributes, gives the Add new term form the full editor, which it must not have. The plugin
  doesn't guard against that.
- **Many editors:** each richtext field loads its own editor instance, so register a few well-scoped richtext fields
  rather than a page full of them.

### Bindings

Fields can be **bound** to each other when they belong together, i.e. a media field and its focal point. A field and the
fields bound to it form a group, with one field of each field type. All fields are still rendered as separate fields,
each with its own label, description, section and priority, and every value is stored in a meta key of its own. The
binding lets the fields work together, and a field that would display the same thing as another leaves it out. What a
binding does depends on the field types. For `media` and `focalpoint`: the media field hides its preview, since the
focal point picker displays the media. The focal point field is only displayed when there is media, and until then
classic admin displays a hint. Selecting, replacing or removing the media resets the focal point to the center.

All bindings work in the block editor and in classic admin (term, user and setting fields, see
[Bindings in classic admin](#bindings-in-classic-admin) below). In classic admin, a `focalpoint` field without a bound
`media` field only displays the hint, since those screens have no featured image.

A binding is declared with the `bind` property inside the `field` array of **either** field, naming the meta key of the
other field. It makes no difference which field declares it. Keep the two fields next to each other, with the same
`section` and adjacent `priority` values, so editors see that they belong together.

```php
register_post_meta( 'page', 'hero_image', [
    'type'              => 'integer',
    'label'             => __( 'Hero image', 'my-text-domain' ),
    'default'           => 0,
    'sanitize_callback' => 'absint',
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'field'             => [
        'type'       => 'media',
        'attributes' => [ 'accept' => 'image/*' ],
    ],
] );

register_post_meta( 'page', 'hero_focal', [
    'type'              => 'string',
    'label'             => __( 'Focal point', 'my-text-domain' ),
    'default'           => '0.5,0.5',
    'sanitize_callback' => [ Convert::class, 'to_focalpoint' ],
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_post', $id ),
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
event and redraws what is affected, without knowing the other fields' internals.

A custom field type can take part in a binding the same way: add `Utils::get_binding_attributes( $key, $args )` to the
attributes of its control's root element, make its script depend on `peroks-meta-fields-columns-classic` (the script
firing the event), listen to the event, and follow three rules. The script's helpers for reading and writing a bound
field, `getBoundField()`, `getValue()` and `setValue()`, are on `window.peroksMetaFieldsColumns.bindings`:

- Redraws are idempotent: compare before touching the DOM or writing a value, so a write never triggers itself again.
- Related values are written in the same task, i.e. without an `await` in between, so they are announced in one event. A
  change that follows from an announced change, i.e. the focal point reset after the media changed, is announced in a
  second event.
- The field keeps its value in an input named after its key, and dispatches `change` when the value changes.

A bound `media` control also keeps the URL of its media in `data-url` on its root element, for a bound `focalpoint`
control to display the same media. The URL is empty without media.

Fields of one group can be registered for different settings pages; only the fields on the current page work together.

#### Focal point storage

A focal point is a pair of x and y fractions of the media width and height, from `0` to `1` (`0.5` and `0.5` is the
center), the same as the core focal point picker. The registered meta `type` decides how it is stored. For another
format, i.e. CSS, or to round and clamp values from code, register a `sanitize_callback` that uses
`Convert::to_focalpoint( $value, $type )`, which converts any of the formats below to the given one:

| Meta `type` | `$type` argument | Stored value        | Sanitize callback                                            |
| ----------- | ---------------- | ------------------- | ------------------------------------------------------------ |
| `string`    | `string`         | `"0.5,0.25"`        | `[ Convert::class, 'to_focalpoint' ]`                        |
| `string`    | `css`            | `"50% 25%"`         | `fn( $value ) => Convert::to_focalpoint( $value, 'css' )`    |
| `object`    | `object`         | `[ 'x' => 0.5, … ]` | `fn( $value ) => Convert::to_focalpoint( $value, 'object' )` |
| `array`     | `array`          | `[ 0.5, 0.25 ]`     | `fn( $value ) => Convert::to_focalpoint( $value, 'array' )`  |

The `css` format is ready for use in the `object-position` and `background-position` CSS properties. The plugin adds the
schema of an `object` or `array` key in the REST API.

`Convert::to_focalpoint()` can also be used directly as a `sanitize_callback`, but only for the default `string` format.
A `sanitize_callback` receives the meta key as the second argument, so don't use it directly for a meta key named
`object`, `array` or `css`. Use a closure instead.

The field reads every format and sends the shape of the meta type to REST (an object, an array or an `"x,y"` string), so
use the `sanitize_callback` to normalize values from other sources, i.e. other REST clients, `update_post_meta()` or
WP-CLI.

### Classic admin and block editor

The same field type looks and behaves the same in both, with these differences, each for a reason:

| Field type or property              | Difference                                                                                   | Reason                                                                     |
| :---------------------------------- | :------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------- |
| `richtext`                          | Classic admin only.                                                                          | No rich text control outside blocks.                                       |
| `post-selector`                     | The classic admin also takes any other `wp_dropdown_pages()` argument in its attributes.     | The block editor builds its own tree from REST records.                    |
| `focalpoint` without a `bind`       | A focal point for the featured image in the block editor. Classic admin has nothing to show. | Only a post has a featured image.                                          |
| `color-palette`, `gradient-palette` | The classic admin has a Clear button for gradients too, and native tooltips.                 | Core's own palette markup, without React.                                  |
| `dropdown`                          | A menu of buttons in the block editor and a native `<select>` in the classic admin.          | Intended: both can become customizable selects when browsers support them. |
| `date`, `datetime`                  | `attributes` `startOfWeek`, `is12Hour` and `dateOrder` only in the block editor.             | Classic admin uses native browser inputs, which follow the user's locale.  |

A `color` field stores `#rrggbb`, or `#rrggbbaa` below full opacity. Its picker has an opacity slider in both, and
`'attributes' => [ 'enableAlpha' => false ]` removes it. A field with WordPress's `sanitize_hex_color()` as its
`sanitize_callback`, which drops a translucent color, has no slider unless `enableAlpha` is `true`: use
`Convert::to_color()` to keep the alpha channel.

## Custom field types

Term, user and setting fields are rendered by PHP callbacks on the classic admin screens. **Post meta fields** are
implemented as React components in the **block editor**, and require a different approach. Add your own field types to
either or both.

If you replace a built-in field type's entry in `peroks_meta_fields_columns/field_controls` or
`peroks_meta_fields_columns/post/field_types`, keep its `enqueue_control` callback, or its assets no longer load. If
your own code adds field markup to a page after it has loaded, call that callback on the page yourself.

### Classic admin (PHP)

A **field** is a wrapper around two or three separate parts: a **field label**, a **field control** and optionally a
**field description**. The field control is the actual HTML element used to display and edit the field value.

You can add your own custom **field types** by providing new **field controls** with the
`peroks_meta_fields_columns/field_controls` filter:

```php
add_filter( 'peroks_meta_fields_columns/field_controls', function( $field_types ) {
    $field_types['my-custom-field-type'] = [
        'name'            => __( 'Custom field type name', 'my-text-domain' ),
        'enqueue_control' => // Optional: your callback enqueueing the control's scripts and styles.
        'render_control'  => // Your control render callback function.
        'get_schema'      => // Optional: your callback returning the REST schema of the value.
    ];
    return $field_types;
} );
```

The expected **signature** for the render callback is, here for a range slider with the `Convert` and `Utils` helpers
listed below:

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
    $attributes = $args['field']['attributes'] ?? [];
    unset( $attributes['class'] );

    // A range slider. Any attribute in the field's `attributes`, i.e. `min` or `max`, replaces its default here.
    $attributes = wp_parse_args( $attributes, [
        'id'               => Utils::get_field_control_id( $key ),
        'class'            => Utils::get_field_control_class( $args ),
        'type'             => 'range',
        'name'             => $key,
        'value'            => Convert::to_string( $value ),
        'min'              => 0,
        'max'              => 10,
        'aria-describedby' => Utils::get_field_description_id( $key, $args ),
    ] );

    return sprintf( '<input %s>', Convert::to_attributes( $attributes ) );
}
```

The optional enqueue callback is called right before the control is rendered, with the same `$key` and `$args` as the
render callback, even for a field type without one, so your scripts and styles only load on admin pages with your field
type. It runs once for each field of its type, so it may run several times on a page: `wp_enqueue_*()` calls are safe to
repeat, but anything else must be too, i.e. per-field data added with `wp_add_inline_script()`.

```php
/**
 * Enqueues the scripts and styles of a field control.
 *
 * @param string $key The meta or setting key.
 * @param array  $args The registered meta or setting args.
 */
function ( string $key, array $args ): void {
    // Registers and enqueues in one call, so the script is only registered on pages with your field type.
    wp_enqueue_script( 'my-script-handle', plugins_url( 'build/index.js', __FILE__ ), [ 'jquery' ], '1.0.0' );
    wp_enqueue_media(); // Or anything else the control needs.
}
```

The optional schema callback returns a fragment of core's REST schema for your field type's value, given the registered
meta or setting args. Every save converts and sanitizes the value with it, and the screens validate it, see
[Sanitizing](#sanitizing). Return only what the field type adds, i.e. `items` or a `format`: the registered `type` is
added and always wins. Return `[]` for a type your field doesn't fit. A registered `show_in_rest.schema` replaces it,
but a string schema without a `format` keeps yours. A string without a `format` is stripped of tags: a field that
submits markup needs the `richtext` format or its own `sanitize_callback`.

Add your field type on every request, not only in the admin: the REST API, cron and WP-CLI save values too.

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

The built-in controls are made with public helpers in the `Peroks\Meta_Fields_Columns` namespace that you can use for
yours too, so your markup gets the same IDs, classes and attributes:

| Helper                                               | Returns                                                                                                          |
| :--------------------------------------------------- | :--------------------------------------------------------------------------------------------------------------- |
| `Utils::get_field_type( $args )`                     | The field type of the args, or an empty string.                                                                  |
| `Utils::get_field_control_id( $key )`                | The control's ID, the key in kebab-case.                                                                         |
| `Utils::get_field_control_class( $args, $fallback )` | The control's classes, with a class from the field's `attributes` instead of the fallback.                       |
| `Utils::get_field_description_id( $key, $args )`     | The ID for `aria-describedby`, or an empty string for a field without a description.                             |
| `Utils::get_binding_attributes( $key, $args )`       | The binding attributes of a control's root element, see [Bindings in classic admin](#bindings-in-classic-admin). |
| `Convert::to_attributes( $attributes )`              | A string of escaped HTML attributes from an array.                                                               |
| `Convert::to_string( $value, $separator )`           | A string from a value, arrays are joined with the separator.                                                     |

Your custom field types are available for use in term meta, user meta and setting fields by setting the `type` property
inside the `field` array to your custom field type.

The **field controls** are rendered in the same way across term meta, user meta and setting fields. But the field
**wrapper** (outer HTML) must fit the different WordPress admin pages where the fields are displayed. Therefore, the
**field wrappers** are rendered differently for term meta, user meta and setting fields, and even for **adding** or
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
apply_filters( 'peroks_meta_fields_columns/term/render_add_field', $markup, $field_type, $key, $args );
apply_filters( 'peroks_meta_fields_columns/term/render_edit_field', $markup, $field_type, $key, $args, $term_id );
apply_filters( 'peroks_meta_fields_columns/user/render_field', $markup, $field_type, $key, $args, $user_id );
apply_filters( 'peroks_meta_fields_columns/setting/render_field', $markup, $field_type, $key, $args );
```

### Block editor (React)

You can use your own post meta field types by hooking into both the PHP `peroks_meta_fields_columns/post/field_types`
filter **and** the JavaScript `peroksMetaFieldsColumns.editor.RenderField` filter.

```php
add_filter( 'peroks_meta_fields_columns/post/field_types', function ( array $field_types ): array {
    $field_types['my-custom-field-type'] = [
        'name'            => __( 'Custom field type name', 'my-text-domain' ),
        // Optional: enqueues the script adding your filter, for each field of this type on the screen.
        'enqueue_control' => function ( string $key, array $args ): void {
            wp_enqueue_script( 'my-script-handle', plugins_url( 'build/index.js', __FILE__ ), [ 'wp-hooks' ], '1.0.0' );
        },
        // There is no classic admin render_control callback for post meta fields.
    ];
    return $field_types;
} );
```

```tsx
addFilter('peroksMetaFieldsColumns.editor.RenderField', 'my-namespace/my-custom-field-type', (field, context) => {
    const { baseProps, fieldType, metaKey, postMeta, setPostMeta } = context;

    if (fieldType === 'my-custom-field-type') {
        return (
            <MyControl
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
the field's args as sent to the block editor (`type`, `label`, `description`, `single`, `field`, `schema`).

## Hooks

Actions and filters in PHP, and filters for the block editor in JavaScript.

### Actions

| Hook                                | Description                                                                                            |
| :---------------------------------- | :----------------------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns_loaded` | Action fired when the plugin is fully loaded and ready. Receives the `Plugin` instance as an argument. |

### PHP filters

Hook names use `/` as the separator, and `{field_type}` is a field type key such as `text`.

#### Field type filters

| Hook                                             | Description                                                                              |
| :----------------------------------------------- | :--------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns/post/field_types`    | Filter the supported post meta field types.                                              |
| `peroks_meta_fields_columns/term/field_types`    | Filter the supported term meta field types.                                              |
| `peroks_meta_fields_columns/user/field_types`    | Filter the supported user meta field types.                                              |
| `peroks_meta_fields_columns/setting/field_types` | Filter the supported setting field types.                                                |
| `peroks_meta_fields_columns/field_controls`      | Filter the classic admin field controls array (term meta, user meta and setting fields). |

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

`peroks_meta_fields_columns/render_field_label` doesn't apply to setting fields, as core prints their labels.

#### Field-type attribute and render filters

| Hook                                                     | Description                                                                                                                                                        |
| :------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns/field_control_args`          | Filter the `field` args before an admin control is rendered or a post meta field is sent to the block editor. Receives `$field, $field_type, $key, $value, $args`. |
| `peroks_meta_fields_columns/{field_type}/attributes`     | Filter the attributes array before rendering the control.                                                                                                          |
| `peroks_meta_fields_columns/{field_type}/render_control` | Filter the control after rendering.                                                                                                                                |

The two `{field_type}` filters are applied by the built-in controls. A custom field type has them only if its control
applies them itself.

`peroks_meta_fields_columns/field_control_args` only filters a field's `field` args (attributes, options etc.) when it
is rendered, and must return them as an array. The registered args are passed as its last argument, read-only. For post
meta fields `$value` is `null`, as the value is loaded client-side. An empty array gives a control without its
attributes and options, and controls that need options (multibox, radio and dropdown) render nothing in the classic
admin.

To replace a built-in control for all fields of its type, use `peroks_meta_fields_columns/field_controls` (term, user
and setting fields) and `peroksMetaFieldsColumns.editor.RenderField` (post meta fields), see
[Classic admin (PHP)](#classic-admin-php) and [Block editor (React)](#block-editor-react).

#### Change the args of a field registered elsewhere

The `field_control_args` filter can't change the label, description, meta type, default or field type: they are set at
registration, and the field type is always reset to the registered one. To change them for a field registered elsewhere,
use the core [`register_meta_args`](https://developer.wordpress.org/reference/hooks/register_meta_args/) filter for meta
fields (the meta key is its 4th argument) or the
[`register_setting_args`](https://developer.wordpress.org/reference/hooks/register_setting_args/) filter for setting
fields (the option name is its 4th argument). Add the filter before the field is registered. Check
`isset( $args['field'] )` first, as meta without a field has none:

```php
add_filter( 'register_meta_args', function ( array $args, array $defaults, string $object_type, string $meta_key ): array {
    if ( 'my_meta_key' === $meta_key && isset( $args['field'] ) ) {
        $args['field']['type'] = 'textarea';
        $args['label']         = __( 'My label', 'my-text-domain' );
    }
    return $args;
}, 10, 4 );
```

#### Object-type field rendering filters

| Hook                                                | Description                                                             |
| :-------------------------------------------------- | :---------------------------------------------------------------------- |
| `peroks_meta_fields_columns/term/render_add_field`  | Filter the rendered markup for a term meta field on the add term form.  |
| `peroks_meta_fields_columns/term/render_edit_field` | Filter the rendered markup for a term meta field on the edit term form. |
| `peroks_meta_fields_columns/user/render_field`      | Filter the rendered markup for a user meta field.                       |
| `peroks_meta_fields_columns/setting/render_field`   | Filter the rendered markup for a setting field.                         |

#### Other filters

| Hook                                               | Description                                                                                                                                                                                                                                                       |
| :------------------------------------------------- | :---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `peroks_meta_fields_columns/term/store_meta_value` | Filter a term meta value from the term screens before it is saved, or return null to delete it. It only runs for a submitted, valid value, already converted to its type. The `sanitize_callback` runs after this. Receives `$value, $term_id, $meta_key, $args`. |
| `peroks_meta_fields_columns/user/store_meta_value` | Filter a user meta value from the user screens before it is saved, or return null to delete it. It only runs for a submitted, valid value, already converted to its type. The `sanitize_callback` runs after this. Receives `$value, $user_id, $meta_key, $args`. |
| `peroks_meta_fields_columns/separator`             | Filter the separator used to split or join string/array values. Receives `$separator, $field_type, $args`.                                                                                                                                                        |

### JavaScript filters

Filters for the block editor, added with `addFilter()` from `@wordpress/hooks`.

#### Block editor filters

| Hook                                         | Description                                                                                                     |
| :------------------------------------------- | :-------------------------------------------------------------------------------------------------------------- |
| `peroksMetaFieldsColumns.editor.RenderField` | Filter the React field element in the block editor post panel, see [Block editor (React)](#block-editor-react). |

## Columns

Add a `column` property when registering **post**, **term** or **user** meta to add a column to its admin table, see the
[README](README.md#columns). There are no setting tables in WordPress core, so setting columns are not supported.

### Column properties

Adding the `column` property as `true` or an empty array `[]` when registering post meta keys is enough to generate a
new column in the post list table for displaying the meta value.

```php
register_post_meta( 'my-post-type', 'my_distance', [
    'type'              => 'integer',
    'label'             => __( 'Distance', 'my-text-domain' ),
    'description'       => __( 'The distance in kilometers', 'my-text-domain' ),
    'default'           => 0,
    'sanitize_callback' => 'absint',
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [],
] );
```

There are no required properties in the `column` array. These are all optional:

- **name** - (string) The column header name. Default is the registered meta label.
- **position** - (int|string) An integer is the index number where the column is inserted. A string is the position in
  relation to existing columns: `before {column_key}` or `after {column_key}`.
- **render** - (callable) A callback function to render column content. It receives the meta value as the first argument
  and must return a string. Default is to display the meta value or the registered default value.
- **hidden** - (bool) Whether the column is hidden by default. Default is false.
- **sortable** - (bool) Whether the column is sortable by clicking the column header. Default is false.
- **searchable** - (bool) Whether the column is searchable using the search box. Default is false.

The examples below show only the `column` argument of the registration.

#### Position

By default, new columns are added at the end of the table. You can change the position of the column by setting the
`position` property inside the `column` array. The value can be either an absolute integer index number or a string
defining the position in relation to existing columns.

The example below positions the new column **before** the "Date" column.

```php
'column' => [ 'position' => 'before date' ],
```

#### Name

By default, the column header name is the same as the registered meta label. You can customize the column header name by
setting the `name` property inside the `column` array.

```php
'column' => [ 'name' => __( 'Distance (km)', 'my-text-domain' ) ],
```

#### Render

By default, the column content displays the meta value or the registered default value, escaped as plain text, with the
items of an array joined with commas. You can customize the column content by providing a `render` callback function
inside the `column` array. The callback receives the meta value as the first argument and returns the cell's HTML, so it
must escape what it outputs. The value is what `get_post_meta()`, `get_term_meta()` or `get_user_meta()` returns, i.e.
an array for a meta key that isn't `single`.

```php
'column' => [ 'render' => fn( $value ) => $value ? esc_html( number_format_i18n( (float) $value ) ) : '—' ],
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
`'render' => 'number_format_i18n',`. Instead, wrap native functions in an anonymous function as shown in the example
above.

#### Hidden

You can set a column to be **hidden** by default by setting the `hidden` property inside the `column` array to `true`.
The column will still be available in the "Screen options" tab for users to enable if they want to.

```php
'column' => [ 'hidden' => true ],
```

#### Sortable

You can make a column **sortable** by setting the `sortable` property inside the `column` array to `true`. This will
allow users to sort the table by clicking the column header. A column of an `integer` or `number` meta key sorts by its
value, i.e. 2 before 10, any other column sorts as text.

```php
'column' => [ 'sortable' => true ],
```

#### Searchable

You can make a column **searchable** by setting the `searchable` property inside the `column` array to `true`. This will
include the meta values of this column when using the search box to filter the table.

```php
'column' => [ 'searchable' => true ],
```

The meta values are matched as text: a row is found when its title (or name, or user fields) matches the search as
usual, **or** one of its searchable meta values contains the whole search string. That adds a lookup in the meta table
to every search, so keep searchable columns few on large sites. They only affect admin list tables, not frontend
queries. A search engine plugin that bypasses the database query searches without the meta values. For posts, a plugin
that only rewrites core's search condition still gets them added.

### Full column example

```php
register_post_meta( 'my-post-type', 'my_distance', [
    'type'              => 'integer',
    'label'             => __( 'Distance', 'my-text-domain' ),
    'description'       => __( 'The distance in kilometers', 'my-text-domain' ),
    'default'           => 0,
    'sanitize_callback' => 'absint',
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'column'            => [
        'position'   => 'before date',
        'name'       => __( 'Distance (km)', 'my-text-domain' ),
        'render'     => fn( $value ) => $value ? esc_html( number_format_i18n( (float) $value ) ) : '—',
        'hidden'     => true,
        'sortable'   => true,
        'searchable' => true,
    ],
] );
```

## Development

For working on the plugin itself. The source code is at
[github.com/peroks/peroks-meta-fields-columns](https://github.com/peroks/peroks-meta-fields-columns).

### Build

Requirements:

- PHP 8.2 or later and [Composer](https://getcomposer.org/) 2
- Node 24.15 or 26 (see `.nvmrc`) and npm 11 or 12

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

### Releases

Pushing a version tag, i.e. `2.0.0`, builds the plugin and commits it to the WordPress.org Subversion repository
(`.github/workflows/release.yml`). It runs the CI checks first, and stops if one fails or if the tag differs from the
version in the plugin header. `.distignore` lists what stays out of a release.

### Architecture

Where things live:

```
peroks-meta-fields-columns.php  Entry point: autoloader, class runner
inc/                            PHP classes: setup, fields and columns per object type, rendering, schemas, sanitizing
inc/admin/                      PHP classes of the meta definition screen: definitions, validation, registration and abilities
src/admin/                      The meta definition screen (React), calls the abilities through the REST API
src/editor/                     Block editor post meta panel (React), a script per field type
src/classic/                    Classic admin scripts (vanilla JS) enhancing the PHP rendered controls
src/shared/                     Modules shared by both
dev/                            Demo and test fields, not released
build/                          wp-scripts output, never edit directly
```

A field type's script and style are enqueued by its `enqueue_control` callback, only on screens with a field of that
type. Some types need none. Classic control scripts that listen to bindings depend on
`peroks-meta-fields-columns-classic`, which exposes `window.peroksMetaFieldsColumns.bindings`.
