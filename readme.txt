=== Peroks Meta Fields and Columns ===
Contributors: peroks
Tags: custom fields, post meta, term meta, user meta, admin columns
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 2.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Display admin fields and table columns for post, term and user meta, both new and existing.

== Description ==

Edit post, term and user meta in the WordPress admin, and see it in columns you can sort and search, whether the meta key is new or already registered:

* **New meta:** Create your own meta keys in the WordPress admin, with a field, a column or both.
* **Existing meta:** Select meta keys that core, themes or plugins already register, and display them as fields, columns or both.
* **Built on Metadata API:** Fields and columns take their label, type and default value from the WordPress meta registration. Fields also take its description and permissions. You just choose how to show them.
* **Ultra lightweight:** Written for high performance. Nothing loads on the frontend, and assets load only on the admin pages that actually use them.
* **AI support:** AI tools can manage your fields and columns through the MCP Adapter.

= Getting started =

Go to **Settings > Peroks Meta Fields and Columns**, the meta definition screen, and use **Add new** to add a field, a column or both to post, term or user meta. A definition either

* **uses a meta key that is already registered**: the field and/or column is added, and the registration keeps its own type and permissions. It keeps its own sanitizing too, and a field without one is sanitized by its field type, or
* **defines a new meta key**: the label, value type and default value are set here, and the plugin registers the key with a sanitize callback that matches the field type, and a check that the user may edit the post, term or user.

Fields and columns apply to the post types or taxonomies you choose. A column can have its own name and position, be sortable and searchable, and be hidden by default. Fields and columns that code defines are listed on the screen too, marked with a lock. You can move the definitions to another site with the import and export tab.

= Where fields and columns appear =

* Post meta: a panel in the block editor, and columns in the post list.
* Term meta: the term screens, and columns in the term list tables.
* User meta: the profile screens, and columns in the user list table.

= Field types =

Text, phone, email, URL, password, number, color, color palette, gradient palette, date, date and time, time, checkbox, toggle, multibox, radio buttons, dropdown, post selector, post picker, textarea, list, media and focal point. Rich text fields are available on term, user and setting screens.

= For developers =

With code, all you need to do is add a `field` or `column` property when **registering** post, term or user meta with the native WordPress functions, or a `field` property when registering a setting. Fields and columns defined in code are listed on the meta definition screen too, with a lock.

`
register_post_meta( 'post', 'my_subtitle', [
    'type'              => 'string',
    'label'             => 'Subtitle',
    'sanitize_callback' => 'sanitize_text_field',
    'auth_callback'     => fn( bool $allowed, string $key, int $id, int $user_id ): bool =>
        $allowed && user_can( $user_id, 'edit_post', $id ),
    'show_in_rest'      => true,
    'single'            => true,
    'field'             => [ 'type' => 'text' ],
    'column'            => [],
] );
`

You can add your own field types, and change the built-in ones, with PHP and JavaScript filters.

= Source code =

The uncompressed JavaScript, TypeScript and CSS, the build tools and the full documentation ([DEVELOPERS.md](https://github.com/peroks/peroks-meta-fields-columns/blob/main/DEVELOPERS.md)) are at [github.com/peroks/peroks-meta-fields-columns](https://github.com/peroks/peroks-meta-fields-columns). The scripts and styles in `build/` are compiled from [`src/`](https://github.com/peroks/peroks-meta-fields-columns/tree/main/src). Build with `npm ci && npm run build`.

== Installation ==

1. Install and activate the plugin from the Plugins screen.
2. Go to Settings > Peroks Meta Fields and Columns and add a field or a column. With code, add a `field` or `column` property to a meta registration, or a `field` property to a setting registration.

== Frequently Asked Questions ==

= Do I need to write code or install another plugin? =

No. It works as soon as it is activated: add fields and columns to post, term and user meta on the Settings > Peroks Meta Fields and Columns screen. Setting pages and setting fields are made in code, and so are fields and columns that you want to register together with your own meta.

= What happens when I deactivate or delete the plugin? =

Meta values are standard WordPress meta and always stay. When you deactivate the plugin, the fields and columns disappear and your definitions are kept, so they are back when you activate it again. When you delete the plugin, the definitions and settings are deleted only if **Delete data** is ticked on the Settings tab.

= What happens when I delete a definition? =

The field and the column are removed. Meta values that are already stored are kept.

= Can I move the definitions to another site? =

Yes. Copy the JSON of the definitions or download it as a file on the Import / export tab, and paste it or choose the file on the other site. A definition with problems, such as a meta key that is already defined, is skipped and listed.

= How are dates and times stored? =

As picked, in the site's time zone and without the zone itself: a date as 2026-09-13, a date and time as 2026-09-13T12:00:00 and a time as 12:00. Changing the site's time zone doesn't change them. The block editor's date and datetime pickers follow the site's time format and first day of the week. Its time field and the classic screens follow the browser's format.

= Does it work on multisite? =

Yes. Network activation works, and everything is per site, except user fields: user meta is shared by the whole network.

= Who can manage the definitions? =

Users with the `manage_options` capability. The `peroks_meta_fields_columns/capability` filter changes it.

= Can I start a new meta key with an underscore? =

No. WordPress treats such keys as protected and hides them.

= Why is my post meta field missing in the block editor? =

The meta key must be registered with `show_in_rest`, and you must be allowed to edit it. For a meta key you define on the meta definition screen, use the Show in the REST API checkbox. It is on by default for post meta and off for term and user meta.

= Does the plugin sanitize values or check permissions? =

The value of every field is sanitized by its field type, and the term, user and setting screens don't save an invalid one, i.e. a wrong email address. A meta key or setting you register in code with its own `sanitize_callback` uses that instead. A post, term or user meta field is only shown to a user who may edit it, except on the Add New Term form, which shows every field but saves only those the user may edit. A column shows its value to everyone who can see the list. For a meta key you define on the meta definition screen the plugin also checks that the user may edit the post, term or user. For meta you register in code, register an `auth_callback` to restrict who can edit a key. A setting page can be saved by users with its `capability`, `manage_options` by default.

== Screenshots ==

1. Selection of term, user and setting fields in the classic admin: text, number, color, color palette, date, time, multibox, radio, post picker, list, rich text, media and a focal point.
2. Selection of post meta fields in the block editor (in the inspector panel): text, textarea, list, number, color, color palette, date, time, multibox, radio, dropdown, post picker, media and two focal points.
3. The meta definition screen: the fields and columns defined for post, term and user meta.
4. Adding a definition for a new meta key: the key, the field type and the column in the list table.
5. Sortable columns in the post list table.

== Changelog ==

= 2.1.0 =
* Every field without a `sanitize_callback` of its own is sanitized by its field type, whether it is saved from a screen, the block editor, the REST API or code.
* The term, user and setting screens don't save an invalid value.
* An empty dropdown or radio choice on the term and user screens is now saved as empty, as core does, so a registered default no longer returns.
* Fixed: a date, time, radio or dropdown field made on the meta definition screen without a default could make the block editor show "Updating failed".
* Fixed: saving a term, user or setting screen could change a password holding an HTML entity, i.e. `&amp;`.
* Spaces at either end of a password are removed when it is saved.
* A date field stores the date alone, i.e. `2026-09-13`.
* The block editor's date pickers follow the site's time format, date order and first day of the week.
* Fixed: the classic screens ignored a time zone offset in a date, and showed a date that doesn't exist as another one.
* Fixed: a multibox setting without a default could show a choice as ticked before it was first saved, and saving stored it.

= 2.0.0 =
* Initial public release, numbered 2.0.0 because it follows a private 1.x plugin.
* Settings > Peroks Meta Fields and Columns: add fields and columns to post, term and user meta, with import and export of the definitions.

== Upgrade Notice ==

= 2.1.0 =
Code that saves a field's value, i.e. with `update_post_meta()`, now gets it converted and sanitized. Register your own `sanitize_callback` for a key that stores something else, i.e. markup in a text field.
