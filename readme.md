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
- Flags from MSLS or from one of the bundled SVG sets, see [Flag sets](#flag-sets).
- Optional icon with position (left, right, top, bottom), alignment and gap.
- "Only languages with a translation" (default) and "Hide current language".
- Style groups for list, item, link, active language, flag and icon with the standard Bricks controls.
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

### Flag sets

The element uses the PNG flags of MSLS by default. Three SVG sets are available as an alternative:

| Key | Set | Proportions |
| --- | --- | --- |
| `msls` | MSLS flags (PNG, default and fallback) | as delivered by MSLS |
| `flag-icons-4x3` | Flag Icons | 4:3 |
| `flag-icons-1x1` | Flag Icons | 1:1, also as a circle |
| `country-flags` | Country Flags | original proportions of every flag |

- **Order:** setting of the element, then the default of the MSLS group, then the MSLS flags.
- **Fallback:** if a set has no file for a language, this one flag comes from MSLS. The sets contain the flags for all locales WordPress has translations for.
- **Regional flags:** Catalan, Basque, Galician, Welsh and Scottish Gaelic use their regional flag if the set has it.
- **Languages without a country:** Luganda (`lug`) uses the flag of Uganda.
- **Size:** in the style group "Flag". With SVG sets, the height counts and the width follows from the proportions. A width alone is converted into a height. Without a size, the flags are `1em` high.
- **Shape:** square, rounded or circle. Circle needs a set with square flags, other sets use rounded instead.
- **Border** and **Adjust in dark mode** (brightness and contrast). Dark mode is detected by the Bricks attribute `data-brx-theme` on the `<html>` element.
  - Bricks (2.2 or higher) always sets `data-brx-theme` on `<html>`, so the flag adjustment follows the system setting (`prefers-color-scheme`) only when the Bricks default mode is set to "auto". With a fixed light/dark default or the mode toggle, the Bricks mode wins.
  - Without the attribute (older Bricks versions), the system setting decides.

CSS variables, for example for a global class on the element:

| Variable | Default |
| --- | --- |
| `--hejchris-msls-flag-height`, `--hejchris-msls-flag-width` | `1em` high |
| `--hejchris-msls-flag-radius` | `0.15em` |
| `--hejchris-msls-flag-border-color` | `var(--color-border)`, otherwise a transparent black |
| `--hejchris-msls-flag-border-color-dark` | `var(--color-border)`, otherwise a transparent white; used if the dark mode adjustment is on |
| `--hejchris-msls-flag-dark-brightness` | `0.92` |
| `--hejchris-msls-flag-dark-contrast` | `1.05` |

#### Default per MSLS group

Found under **Settings → Multisite Language Switcher → Flags in Bricks**, editable by network administrators.

- The default applies to all sites with the same MSLS **reference user**. Sites without a reference user share one common default.
- This is deliberately simpler than MSLS itself: without a reference user, MSLS uses the first registered user of the site. The flag groups do not follow this fallback.
- If you change the reference user and the flag settings in the same step, the flag settings are saved for the previous group.
- Sites excluded in MSLS ("Exclude this blog from output") always use the MSLS flags.
- The values are stored in the network option `hejchris_msls_flag_defaults`, separate from the MSLS options.

#### Filters

Add your own set (the built-in sets use the same filter):

```php
add_filter( 'hejchris_msls_flag_sets', function ( array $sets ): array {
	$sets['my-flags'] = array(
		'label'           => 'My flags',
		'description'     => 'My flags · 3:2',
		'path'            => WP_CONTENT_DIR . '/my-flags',
		'url'             => content_url( 'my-flags' ),
		'extension'       => 'svg',
		'ratio'           => 3 / 2,  // Width / height.
		'supports_circle' => false,
		// Optional: JSON file with {"files": {"de.svg": {"ratio": 1.6667}}}.
		'manifest'        => '',
	);

	return $sets;
} );
```

The files are named after the flag code, e.g. `de.svg` or `es-ct.svg`.

Change the flag code of a locale:

```php
add_filter( 'hejchris_msls_flag_code', function ( string $code, string $locale, string $set ): string {
	return 'en_US' === $locale ? 'gb' : $code;
}, 10, 3 );
```

Set the default by code (`$group` is `user_<ID>` or `default`):

```php
add_filter( 'hejchris_msls_flag_default', function ( array $flag_default, string $group ): array {
	return array(
		'set'       => 'flag-icons-4x3',
		'dark_mode' => true,
	);
}, 10, 2 );
```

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

## Third-party assets

The SVG files are unmodified copies. Checksums and the exact source are in the `manifest.json` of each folder.

| Name | Version | License |
| --- | --- | --- |
| [Flag Icons](https://github.com/lipis/flag-icons) | <!-- flag-icons -->[v7.8.0](https://github.com/lipis/flag-icons/releases/tag/v7.8.0)<!-- /flag-icons --> | MIT, see [LICENSE](assets/flags/flag-icons/LICENSE) |
| [Country Flags](https://github.com/hampusborgos/country-flags) | <!-- country-flags -->[`c09927e63705`](https://github.com/hampusborgos/country-flags/commit/c09927e63705529bbf59ca6684cd9b23225dddad)<!-- /country-flags --> | Public domain according to the README, see [NOTICE](assets/flags/country-flags/NOTICE.md) |

Other restrictions can apply to the use of flags and national symbols.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE). The third-party assets have their own licenses, see above.
