# Peroks Meta Fields and Columns

WordPress plugin to display admin fields and table columns for post, term and user meta, new and existing, from a
`field` or `column` key on registered meta and settings, or from definitions made on its meta definition screen.
Namespace `Peroks\Meta_Fields_Columns`, text domain `peroks-meta-fields-columns`, prefix `peroks_meta_fields_columns`.
PHP 8.2+, WordPress 6.9+ (Abilities API). See DEVELOPERS.md for the public API and the architecture.

- Service classes use the `Singleton` trait, are listed in `Plugin::autoload()` and started in `Plugin::run()`.
- `inc/class-render.php` holds the classic field controls, `inc/class-post-fields.php` the block editor field types.
- Definitions made on the meta definition screen are one autoloaded option, handled by `Definitions` (storage, lookup,
  export, import). `Validator` checks and normalises a definition, given the other definitions, and `Catalog` knows what
  the site offers (registered meta keys, post types, taxonomies, field types). `Registry` adds the `field` and `column`
  of a definition to the args of a meta key through the `register_meta_args` filter (code wins: only where the
  registration has none) and registers new meta on `init` at priority 25, after meta registered by code. It adds neither
  hook when there are no definitions. A definition only holds data: `Registry` picks its callbacks.
- `Sanitizer` (`inc/class-sanitizer.php`) gives every meta key and setting with a field and no `sanitize_callback` one
  that converts and sanitizes by the schema of the field type (`Schema`, the string `format` says how), and adds that
  schema to arrays and objects in the REST API. Don't add REST rules to other types: see Trac #66377. The screens
  validate and convert with its static methods.
- The meta definition screen (`Admin`) runs through abilities (`inc/admin/class-abilities.php`), which only map their
  input to `Definitions`, `Catalog` and `Settings`. The React app (`src/admin`) calls them through core's
  `/wp-abilities/v1` REST routes. They are also open to AI tools through the MCP Adapter (`meta.mcp.public`).
- `build/` is generated, never edit it.
- Check with `npm run lint`, `npm run build` and `composer lint`.
- Translations are made on translate.wordpress.org: the repo has only the `.pot` (`composer i18n:pot`), no `.po`, `.mo`
  or `.json`, and no `Domain Path` header.
- Demo fields: symlink `dev/demo-fields.php` into the site's `mu-plugins` folder.
- Releases: keep the version equal in the plugin header and `readme.txt` (`Stable tag`); push a tag.

## Docs

- **Three files, three audiences:** `README.md` is for site owners and has no code (its hero image is
  `.github/hero.png`), `DEVELOPERS.md` is for developers, `readme.txt` is the WordPress.org page. They share wording
  (the Description bullets, the FAQ, the screenshot captions): when one changes, check the other two.
- **Names:** "meta definition screen" is the plugin's own screen (Settings > Peroks Meta Fields and Columns). "Classic
  admin" means the term, user and setting screens, and "block editor" the post panel. Don't write "admin screen" alone.
- **Copy** says what the reader gets, not what they don't need or what is missing ("Ready to use", not "No code
  needed").
- **Code examples** use generic names (`my_text`, `my-post-type`, `my-settings-page`, `my-text-domain`) and start every
  `auth_callback` with `$allowed &&`. Where the registration isn't the point, show only the relevant argument, i.e. the
  `field` or `column` array.
- **Formatting:** `npm run format` (Prettier) covers the Markdown files.
- `README.md`, `DEVELOPERS.md`, `CHANGELOG.md` and this file stay out of the release zip (`.distignore`); `readme.txt`
  and the `.wordpress-org` assets are the WordPress.org page.
