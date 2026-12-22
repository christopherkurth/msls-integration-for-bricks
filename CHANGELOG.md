# Changelog

All notable changes to MSLS Integration for Bricks.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.2] – 2026-12-22

Tested with: WordPress 7.2 · MSLS 3.2.0 · Bricks 2.5.1 · PHP 8.4

### Changed

- Tested with MSLS 3.2.0 and Bricks 2.5.1 (no code changes, `Tested up to: 7.2` unchanged)

## [1.1.1] – 2026-12-13

Tested with: WordPress 7.2 · MSLS 3.1.1 · Bricks 2.5 · PHP 8.4

### Added

- Luganda (`lug`, new WordPress locale) uses the flag of Uganda: `ug.svg` added to Flag Icons 4:3, Flag Icons 1:1 and Country Flags (unchanged upstream state c09927e63705)

### Changed

- Tested with WordPress 7.2, MSLS 3.1.1 and Bricks 2.5 (`Tested up to: 7.2`)
- Flag Icons updated to v7.8.0 (60 files with graphic changes only, same proportions)

## [1.1.0] – 2026-12-06

Tested with: WordPress 7.1.5 · MSLS 3.1.0 · Bricks 2.5-rc · PHP 8.4

### Added

- Flag sets for the element "Language Switcher (MSLS)" as an alternative to the MSLS flags: Flag Icons 4:3, Flag Icons 1:1 and Country Flags (SVG). MSLS stays the default and the fallback for missing flags
- Section "Flags in Bricks" on the MSLS settings page: default set and dark mode adjustment for all sites with the same MSLS reference user, editable by network administrators
- Element settings: flag set, shape (square, rounded, circle), border, dark mode adjustment with brightness and contrast
- Style group "Flag" with height and width
- Regional flags for Catalan, Basque, Galician, Welsh and Scottish Gaelic if the set has them
- Filters `hejchris_msls_flag_sets`, `hejchris_msls_flag_default` and `hejchris_msls_flag_code`
- Third-party assets with license and checksums: Flag Icons v7.6.0 (MIT) and Country Flags c09927e63705 (public domain according to its README)

## [1.0.1] – 2026-12-04

Tested with: WordPress 7.1.5 · MSLS 3.1.0 · Bricks 2.5-rc · PHP 8.4

### Added

- Banner at the top of the README (light and dark variant in `.github/`). The `.github` folder is part of the repository only, not of the release ZIP

### Changed

- `Author URI` in the plugin header with UTM parameters (`utm_source=wordpress`, `utm_medium=plugin`, `utm_campaign=msls-integration-for-bricks`), German translation updated

## [1.0.0] – 2026-12-03

Tested with: WordPress 7.1.5 · MSLS 3.1.0 · Bricks 2.5-rc · PHP 8.4

### Added

- Bricks element "Language Switcher (MSLS)" (`hejchris-msls-language-switcher`) in the builder category "HejBricks"
  - Text as MSLS description, language code or none; flag before or after the text
  - Optional icon with position, alignment and gap
  - "Only languages with a translation" and "Hide current language"
  - Style groups for list, item, link, active language and icon
  - Accessible markup (`aria-label`, `aria-current`, `hreflang`, `lang`) and BEM classes
  - Base CSS in the cascade layer `bricks.reset`, loaded in the head
- Group "Translations" in the Bricks page settings
  - Searchable select per MSLS language with the entries of the same post type on the target site
  - Marks entries that are already linked to another page
  - "Edit in builder" or "Create translation" link per language
  - "Apply" saves through the MSLS save routine, also while working in a Bricks draft
  - MSLS stays the only data source
- Runtime check per site for Bricks 2.0+ (active or parent theme) and Multisite Language Switcher 3.0+, with an admin notice if something is missing
- German translation (informal)
- Updates through Git Updater from the release asset `msls-integration-for-bricks-<version>.zip` (`Update URI`, `GitHub Plugin URI`, `Release Asset`, `gu_override_dot_org`)
