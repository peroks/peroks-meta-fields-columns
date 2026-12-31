# Peroks Meta Fields and Columns

[![WordPress 6.9+](https://img.shields.io/badge/WordPress-6.9%2B-21759b.svg)](https://wordpress.org/)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777bb4.svg)](https://www.php.net/)

Display **admin fields** and **table columns** for post, term and user meta, both new and existing.

![Fields for post, term and user meta next to a post list with sortable meta columns: a media focal point, a color field, a color palette and a multibox beside the columns Subtitle, Distance and Level.](.github/hero.png)

## Contents

- [Why Peroks Meta Fields and Columns](#why-peroks-meta-fields-and-columns)
- [Getting started](#getting-started)
- [Fields](#fields)
- [Columns](#columns)
- [For developers](#for-developers)
- [Changelog](#changelog)

## Why Peroks Meta Fields and Columns

Edit post, term and user meta in the WordPress admin, and see it in columns you can sort and search, whether the meta
key is new or already registered:

- **Ready to use:** Activate it, open **Settings > Peroks Meta Fields and Columns**, and add your first field or column.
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

![The meta definition screen: the fields and columns defined for post, term and user meta](.wordpress-org/screenshot-3.png)

Use **Add new** to define a field, a column or both. The menu next to the button chooses what to add: a meta key that is
already registered, or **Create new meta key**.

A definition either

- **uses a meta key that is already registered**: the field and/or column is added, and the registration keeps its own
  type and permissions. It keeps its own sanitizing too, and a field without one is sanitized by its field type, or
- **defines a new meta key**: the label, type and default are set here, and the plugin registers the key with a sanitize
  callback that matches the field type, and a check that the user may edit the post, term or user.

![Adding a definition for a new meta key: the key, the field type and the column in the list table](.wordpress-org/screenshot-4.png)

Good to know:

- Fields and columns apply to the chosen post types or taxonomies.
- A post meta key needs `show_in_rest` to show its field in the block editor. For a new meta key the form has a **Show
  in the REST API** checkbox, on by default for post meta and off for term and user meta. Anyone who can read the object
  can read a value that is in the REST API.
- Fields and columns that code defines, such as a theme or another plugin, are listed on the screen too, marked with a
  lock. You can view them, but not change them here.
- Deleting a definition removes the field and column. Meta values that are already stored are kept.
- **Import / export** shows all definitions as JSON to copy or download, and adds them from pasted JSON or a file, for
  example on another site. A definition that has problems, such as a meta key that is already defined, is skipped and
  listed.
- **Settings** sets whether the definitions and settings are deleted when the plugin is deleted. Stored meta values are
  always kept.
- **Dates and times** are stored as picked, in the site's time zone and without the zone itself: a date as 2026-09-13, a
  date and time as 2026-09-13T12:00:00 and a time as 12:00. Changing the site's time zone doesn't change them. The block
  editor's date and datetime pickers follow the site's time format and first day of the week. Its time field and the
  classic screens follow the browser's format.
- **Multisite:** Network activation works, and everything is per site, except user fields: user meta is shared by the
  whole network.

## Fields

Where the fields appear:

- **Post meta:** a panel in the inspector of the block editor.
- **Term meta:** the add and edit term screens.
- **User meta:** the profile screens.

### Post meta field types - in the inspector panel of the block editor

![Selection of post meta fields in the block editor (in the inspector panel): text, textarea, list, number, color, color palette, date, time, multibox, radio, dropdown, post picker, media and two focal points.](.wordpress-org/screenshot-2.png)

The following post meta field types are supported out of the box:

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
- datetime         - A date and time picker field
- date             - A date picker field
- time             - A time-of-day input field (stored as HH:mm, 24-hour)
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

### Term, user and settings field types - on classic admin screens

![Selection of term, user and setting fields in the classic admin: text, number, color, color palette, date, time, multibox, radio, post picker, list, rich text, media and a focal point.](.wordpress-org/screenshot-1.png)

On classic admin screens (term meta, user meta and settings), the following field types are provided out of the box.
Settings fields are added in code, not on the meta definition screen, see
[DEVELOPERS.md](DEVELOPERS.md#settings-and-setting-pages).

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

## Columns

Turn on **Show column** on a definition to add a column to the post, term or user list table. It shows the meta value,
and you choose:

- **Column name:** the header. It defaults to the label of the meta key.
- **Position:** a number, or before or after another column, i.e. "before date". Empty puts it at the end.
- **Sortable:** click the header to sort the list. Numbers sort by value.
- **Searchable:** include the values in the list's search box.
- **Hidden by default:** off until a user turns it on in Screen options.

Use fields and columns together on the same meta key, or just one of them.

**Warning:** all column values are displayed transparently, to everyone who can see the list table. Don't add a column
to a meta key whose value must not be seen.

![Sortable columns in the post list table](.wordpress-org/screenshot-5.png)

To add columns in code, see [DEVELOPERS.md](DEVELOPERS.md#columns).

## For developers

Register fields and columns in code, add your own field types, and hook into the plugin. See
[DEVELOPERS.md](DEVELOPERS.md) for code examples, security callbacks, hooks and filters, setting pages and how to build
the plugin. The source code is at
[github.com/peroks/peroks-meta-fields-columns](https://github.com/peroks/peroks-meta-fields-columns).

## Changelog

Release history is in [CHANGELOG.md](CHANGELOG.md). A summary is in the Changelog tab on WordPress.org.
