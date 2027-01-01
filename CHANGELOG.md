# Changelog

All notable changes to this plugin are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this plugin adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.1.0] - 2027-01-01

### Changed

- Every meta key and setting with a field and no `sanitize_callback` gets one that converts and sanitizes each value by
  the field type, whether it is saved from a screen, the block editor, the REST API or code. Register your own
  `sanitize_callback` for a key that stores something else, i.e. markup in a text field.
- The term, user and setting screens don't store an invalid value. A setting screen says which one it was.
- An empty dropdown or radio choice on the term and user screens is now saved as empty, as core does, so a registered
  default no longer returns.
- Arrays and objects in the REST API get their schema from the field type, so registering one needs no `show_in_rest`
  schema of its own.
- For a meta key defined on the meta definition screen, the REST API no longer checks the value against the options, or
  the format of a date or time.
- A date field stores the date alone, i.e. `2026-09-13`, not a date and time.
- The block editor's date and datetime pickers follow the site's time format, date order and first day of the week.
- Spaces at either end of a password are removed when it is saved, as core does with account passwords.

### Fixed

- A date, time, radio or dropdown field defined on the meta definition screen without a default made the block editor
  show "Updating failed" on posts where the field had never been saved.
- Saving a term, user or setting screen turned an HTML entity in a password, i.e. `&amp;`, into the character it stands
  for.
- The classic screens showed a date that doesn't exist, i.e. `2026-02-30`, as 2 March, and saved it that way.
- `Convert::to_timestamp()` turned such a date into a timestamp of another day.
- The classic screens ignored a time zone offset in a date or datetime.
- A plugin that shows dates in another calendar with the `wp_date` filter also changed the datetime that was stored.
- A multibox setting without a default showed an option stored as `0` as ticked before it was first saved, and saving
  stored it.

## [2.0.0] - 2026-12-29

### Added

- Initial public release, numbered 2.0.0 because it follows a private 1.x plugin.
- Fields from registered post, term and user meta and settings, in the block editor and classic admin.
- Columns in the post, term and user list tables.
- Helper for simple setting pages.
- Settings > Peroks Meta Fields and Columns: add a field and/or column to a meta key that is already registered by code,
  or define a new meta key, for post, term and user meta, with a table of the definitions (search, filter, duplicate,
  delete and bulk delete) that also lists the meta code registers with a field or a column, and a form to add or edit
  one. Needs WordPress 6.9.
- Abilities for every operation, which the screen runs through and AI tools can use through the MCP Adapter.
- Each stored definition holds the version of the plugin that saved it (`plugin_version`). A definition from an older
  version is upgraded when it is read, and an export of an older format version is imported. An export of a newer one is
  refused.
- A meta key that WordPress uses for user capabilities, a key over 255 characters, an integer option that is not a whole
  number and a repeated option value are refused.
- Tabs: Fields and columns, Import / export and Settings.
- Import / export: all definitions as JSON to copy or download, with the plugin version, and back from pasted JSON or a
  file. A definition with problems is skipped and listed.
- Settings: whether the definitions and settings are deleted when the plugin is deleted.
- The field of post meta that is not in the REST API is off and cannot be turned on, as the block editor cannot show it.

[2.1.0]: https://github.com/peroks/peroks-meta-fields-columns/compare/2.0.0...2.1.0
[2.0.0]: https://github.com/peroks/peroks-meta-fields-columns/releases/tag/2.0.0
