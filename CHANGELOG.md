# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] – 2026-12-08

### Added

- Google Analytics 4, beside Matomo. Under *Analytics tools* on the settings page, tick Matomo, GA4, both or neither; only the add-ons of the tools ticked are loaded. *GA4 measurement IDs* takes the IDs to send to, and empty means the IDs that the page loads. GA4 is untested on a real GA4 site, as the settings page and the README say, and reports of how it works are welcome. ([#3](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues/3))
- The library's overlay, which shows on your own pages what the library measures there. A user who can manage options turns it on for themselves under **Settings → Engagement Metrics**, and gets it on the measured views while logged in, with no analytics add-on, so their reading is not reported. A page that shows it defines `DONOTCACHEPAGE` and sends headers against caching, so that no page cache serves it to a visitor; the README shows from their source that LiteSpeed Cache and WP Rocket respect this. ([#4](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues/4))
- `SECURITY.md`, on how to report a vulnerability privately and which versions get fixes, and the plugin's threat model in `docs/security.md`.

### Changed

- The bundled library is Kntnt Engagement Metrics 2.1.1, up from 2.1.0, with all four of its script-tag files: the core, the Matomo and GA4 add-ons, and the overlay. It no longer measures all the text once more 200 ms after load. [Its changelog](https://github.com/Kntnt/kntnt-engagement-metrics/blob/main/CHANGELOG.md) lists every change.
- `bin/update-library` takes the library's release's `SRI.txt` too, and copies nothing unless `SRI.txt` carries the attestation of the library's release workflow at the release's tag, built from the checkout's commit, and each file has the hash it lists.
- Deleting the plugin also removes each user's switch of the overlay.

### Fixed

- Deleting the plugin on a network removes the settings of every site, not only the main site's, so that they do not come back if the plugin is installed again. ([#2](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues/2))

### Security

From the security review in [#2](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues/2). None of these could be used against a site without the maintainer's own account or action.

- The updater asks GitHub for the releases by the repository's ID instead of its name, which could change hands if the organisation were ever renamed or deleted.
- The updater offers only a release whose tag is `v` and three numbers, since WordPress's Updates screen prints the version without escaping.
- The updater asks GitHub within WordPress's own check for updates, once WordPress has saved the time of the check, so that requests that start a check at the same moment do not all ask GitHub, also an anonymous request to `admin-post.php`.
- The updater offers a new version with its own floors, `Requires PHP` and `Requires at least`, read from its header at its tag, instead of the installed version's, and offers no version that needs a newer WordPress than the site has. WordPress, also in an automatic update, could otherwise install a version that the site cannot run, and leave the plugin deactivated.
- *View version details* says that GitHub could not be reached, instead of asking wordpress.org, where a plugin of the same slug would describe itself.
- The release zip is built from the tagged commit, not from the working tree.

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
