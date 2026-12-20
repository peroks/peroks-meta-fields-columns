# Peroks Meta Fields and Columns

WordPress plugin to display admin fields and table columns for post, term and user meta, new and existing, from a
`field` or `column` key on registered meta and settings, or from definitions made on its meta definition screen. Namespace
`Peroks\Meta_Fields_Columns`, text domain `peroks-meta-fields-columns`, prefix `peroks_meta_fields_columns`. PHP 8.2+,
WordPress 6.9+ (Abilities API). See DEVELOPERS.md for the public API and the architecture.

- Service classes use the `Singleton` trait, are listed in `Plugin::autoload()` and started in `Plugin::run()`.
- `inc/class-render.php` holds the classic field controls, `inc/class-post-fields.php` the block editor field types.
- Definitions made on the meta definition screen are one autoloaded option, handled by `Definitions` (storage, lookup, export,
  import). `Validator` checks and normalises a definition, given the other definitions, and `Catalog` knows what the
  site offers (registered meta keys, post types, taxonomies, field types). `Registry` adds the `field` and `column` of a
  definition to the args of a meta key through the `register_meta_args` filter (code wins: only where the registration
  has none) and registers new meta on `init` at priority 25, after meta registered by code. It adds neither hook when
  there are no definitions. A definition only holds data: sanitize and auth callbacks come from `Sanitizers`.
- The meta definition screen (`Admin`) runs through abilities (`inc/admin/class-abilities.php`), which only map their input to
  `Definitions`, `Catalog` and `Settings`. The React app (`src/admin`) calls them through core's `/wp-abilities/v1` REST
  routes. They are also open to AI tools through the MCP Adapter (`meta.mcp.public`).
- `build/` is generated, never edit it.
- Check with `npm run lint`, `npm run build` and `composer lint`.
- Translations are made on translate.wordpress.org: the repo has only the `.pot` (`composer i18n:pot`), no `.po`, `.mo`
  or `.json`, and no `Domain Path` header.
- Demo fields: symlink `dev/demo-fields.php` into the site's `mu-plugins` folder.
- Releases: keep the version equal in the plugin header and `readme.txt` (`Stable tag`); push a tag.
