# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.1] – 2026-12-08

### Changed

- The bundled library is Kntnt Engagement Metrics 2.1.0, up from 2.0.0. It counts only the text that is shown, so the hidden answers in a list of questions, a folded accordion and the rest of a story behind "Read more" no longer keep the reading ratio low, and it leaves tables, navigation and forms out of the text by default. [Its changelog](https://github.com/Kntnt/kntnt-engagement-metrics/blob/main/CHANGELOG.md) lists every change.
- The *Exclude* setting says that empty means the library's default, `table, nav, form`, and that a selector of your own replaces it, so a site that sets one adds `table, nav, form` to keep them left out.
- The script tags load the library from a directory named after its build, such as `js/2.1.0-67d65bc/`, instead of carrying the build in a `?ver=` query string. An optimisation plugin or a CDN that drops query strings, such as LiteSpeed Cache with *Remove Query Strings* on, can no longer leave browsers running the old library after an update. A page cached before an update points at the previous build's files, which the update removes, so its views are not measured until the page cache is renewed.

### Security

- The bundled library, 2.1.0, fixes security problems that 2.0.0, bundled until now, has in the core and the Matomo add-on. Update the plugin to get the fixes.

## [0.2.0] – 2026-12-04

### Added

- Updates from the plugin's GitHub releases. WordPress offers a newer version on its Updates page, as for a plugin from the directory, and *View version details* shows its changes. Deleting the plugin also removes the cached answer from GitHub.
- On a PHP older than 8.4, the plugin deactivates itself and says why in the admin, instead of failing to load.
- The constant `KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL`, for how much the plugin writes to PHP's error log.
- `CONTRIBUTING.md`, on how to set up the plugin for development and contribute a change.

### Changed

- The plugin requires PHP 8.4 or later, up from 8.3.
- The installable zip is attached to each GitHub release, and the README links to the latest. Developers build it with `bin/build-release-assets`, which replaces `bin/build-zip` and writes to `release-assets/`.
- The zip includes the README.
- The README is written for three readers: those who read the reports in Matomo, those who install and configure the plugin, and those who develop it.

## [0.1.0] – 2026-12-04

### Added

- The core and the Matomo add-on of Kntnt Engagement Metrics 2.0.0, bundled with the plugin, on singular views of the selected post types, for visitors who are not logged in.
- A settings page for the text root, text to exclude, the reading speed and the measured post types, translated into Swedish.
- Both scripts kept out of the JavaScript optimisations of LiteSpeed Cache, WP Rocket and Perfmatters.
- The filters `kntnt_engagement_metrics_wp_measure`, to decide which requests are measured, and `kntnt_engagement_metrics_wp_attributes`, to set any of the library's options.
