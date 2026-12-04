<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/banner-dark.png">
  <img src=".github/banner-light.png" alt="MSLS Integration for Bricks – Multilingual WordPress Multisites with Bricks Builder and the Multisite Language Switcher" width="100%">
</picture>

# MSLS Integration for Bricks

Connects the [Multisite Language Switcher](https://wordpress.org/plugins/multisite-language-switcher/) (MSLS) with [Bricks Builder](https://bricksbuilder.io/): a language switcher element and translation links right inside the Bricks page settings.

## Features

### Element "Language Switcher (MSLS)"

Found in the builder under the category **HejBricks**.

- Outputs the languages configured in MSLS as a list inside a `<nav>`, linked to the translation of the current page.
- Text as MSLS description, language code (DE, EN) or none; flag before or after the text.
- Optional icon with position (left, right, top, bottom), alignment and gap.
- "Only languages with a translation" (default) and "Hide current language".
- Style groups for list, item, link, active language and icon with the standard Bricks controls.
- Accessible markup: `aria-label` on the `nav`, `aria-current="page"`, `hreflang` and `lang` on every link, full language name for screen readers when only codes or flags are shown.
- BEM classes (`hejchris-msls-language-switcher__…`) for global classes and custom CSS. The minimal base CSS sits in the cascade layer `bricks.reset`, so global classes always override it.
- The builder always shows all languages.

### Group "Translations" in the page settings

Found in the builder under **Settings → Page settings → Translations**.

- One searchable select per MSLS language with the entries of the same post type on the target site (same post statuses as the MSLS meta box).
- Marks entries that are already linked to another page.
- Link "Edit in builder" for linked translations (Bricks builder or WordPress editor of the target site), or "Create translation" (MSLS link).
- "Apply" saves through the MSLS save routine, including the sync on the linked sites – live immediately, even while working in a Bricks draft.
- MSLS stays the only data source: nothing is stored in the Bricks page settings.

## Requirements

- WordPress Multisite 6.5 or higher
- PHP 8.3 or higher
- Bricks 2.0 or higher as the active theme or parent theme
- Multisite Language Switcher 3.0 or higher, active on every site that uses the integration

The dependencies are checked on every site at runtime. If one is missing, the integration stays inactive on that site and administrators see a notice in the dashboard.

## Installation

1. Download the ZIP of the latest release.
2. In the network admin, go to **Plugins → Add New → Upload Plugin** and install the ZIP.
3. Activate the plugin for the network or on the individual sites that use Bricks and MSLS.

WordPress only allows activation if Multisite Language Switcher is installed (`Requires Plugins`).

## Updates

Updates are delivered through [Git Updater](https://git-updater.com/). The plugin header contains:

```
Update URI:        https://github.com/christopherkurth/msls-integration-for-bricks
GitHub Plugin URI: https://github.com/christopherkurth/msls-integration-for-bricks
Primary Branch:    main
Release Asset:     true
```

Git Updater installs the release asset `msls-integration-for-bricks-<version>.zip` of the latest release (tag `<version>`, without `v`), which contains the compiled translations. `Update URI` prevents WordPress from replacing the plugin with a different plugin of the same slug from wordpress.org. The plugin also registers itself in the Git Updater filter `gu_override_dot_org`, so updates keep coming from GitHub even if such a plugin appears on wordpress.org later.

## Translations

English is the source language. A German translation (informal) is included. The plugin loads its translations from its own `languages/` folder.

## Development

Development happens in a private repository; issues and pull requests are welcome as suggestions and are ported manually.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
