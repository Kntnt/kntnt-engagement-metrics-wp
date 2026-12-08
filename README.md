# Kntnt Engagement Metrics for WordPress

[![License: GPL v3+](https://img.shields.io/badge/license-GPL--3.0--or--later-blue.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777bb4.svg)](https://www.php.net/)
[![Release](https://img.shields.io/github/v/release/Kntnt/kntnt-engagement-metrics-wp?sort=semver)](https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/latest)

A WordPress plugin that shows which articles your visitors actually read. It puts [Kntnt Engagement Metrics](https://github.com/Kntnt/kntnt-engagement-metrics) on your site and sends the Matomo you already use how long each visitor read, how much of the text, and how far down they scrolled. The scripts are bundled with the plugin, it sets no cookie of its own, and on most themes it works without any settings.

## Description

Page views and time on page say little about reading. A visitor who opens an article and leaves it in a tab can look like a long read, and one who reads it to the end and closes the tab can count as a bounce. Kntnt Engagement Metrics estimates the reading itself: text in the middle of the window earns reading time at a normal reading speed, but only while the visitor is present and not scrolling fast, and each letter earns it once. This plugin puts the library on a WordPress site and connects it to Matomo, where the reports appear as events next to the rest of the site's statistics.

### Key features

- **Reading, not page views.** For each page view, the library measures the reading time, the share of the text that was read, and how far down the text the visitor scrolled. It measures the text alone, not menus, sidebars or footers.
- **Reports in your Matomo.** Milestones such as `read 50%` and `scroll 75%`, and the reading time, arrive as events in the category `Reading`, with the page's title as the event name. Matomo's classic tracking code and Matomo Tag Manager both work.
- **Consent stays with Matomo.** The plugin never loads Matomo and never calls a consent function. The library sets no cookie and stores nothing in the browser.
- **Nothing from a CDN.** Both scripts are bundled with the plugin and load from your own site.
- **Only where it matters.** The scripts are added only to single posts and pages, or the post types you choose, and never for logged-in users, so editors reading their own texts are not counted.
- **Safe from optimisation plugins.** The scripts are kept out of the JavaScript optimisations of LiteSpeed Cache, WP Rocket and Perfmatters, which would otherwise break them.
- **Updates like any other plugin.** New versions are offered on WordPress's Updates page, from the plugin's GitHub releases.

### The problem

Matomo counts page views and the time between them. Neither says whether the text was read. An article left open in a background tab while the visitor does something else looks like a long visit, and the last page of a visit gets no time at all unless Matomo's heartbeat timer is on. A site that wants to know which texts work, and how far readers get in them, needs a measure of the reading itself.

### How this plugin helps

The library treats the middle of the window as where reading happens. Text there earns reading time at a set reading speed while the page is visible, the visitor is present, and the visitor is not scrolling fast. Text that has earned its time does not earn it again, so a tab left open earns at most one window of text. From this it reports milestones of reading time, reading ratio and scroll depth, and the reading time added each time the page is hidden. The plugin adds the two script tags to the right pages with your settings, keeps them out of the way of optimisation plugins, and leaves everything else to Matomo.

### Limitations

- **Matomo only.** The library also has an add-on for Google Analytics 4, but this plugin does not install it.
- **An estimate.** The reading speed is an assumption, 1100 letters per minute by default. Below your readers' pace, it keeps the reading time about right but gives too low a reading ratio; above it, it gives too low a reading time. The library counts too little rather than too much. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#reading-speed-per-script) explains this, and how to estimate your readers' pace from the reports.
- **Some themes need a setting.** Without an `<article>` or a `<main>` element, the library measures the whole page as text, menus and footers included, until you set the text root.
- **Old browsers are not measured.** The library needs a browser from about the last two years. In an older one it measures nothing and raises no error.

## Requirements

- **WordPress** 6.4 or later. Since 6.4, every script tag WordPress prints passes through the filter that gives the core's tag its `data-` attributes.
- **PHP** 8.4 or later. On an older PHP the plugin deactivates itself and says why in the admin.
- **Matomo's tracking code** on the site, from Matomo's own snippet or from a Matomo Tag Manager container whose Matomo configuration registers a default tracker.

The plugin is not in the WordPress.org directory. It is distributed through its GitHub releases and updates itself from there.

## Installation

1. Download the latest release, [`kntnt-engagement-metrics-wp.zip`](https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/latest/download/kntnt-engagement-metrics-wp.zip).
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload the zip, and activate **Kntnt Engagement Metrics**.
3. Go to **Settings → Engagement Metrics**, and set the text root if your theme has neither `<article>` nor `<main>` (see *Settings*).

Once installed, the plugin keeps itself up to date. When WordPress checks for updates, the plugin asks GitHub for its latest release, `https://api.github.com/repos/Kntnt/kntnt-engagement-metrics-wp/releases/latest`, and WordPress offers a newer version on its Updates page, as for a plugin from the directory. The answer is cached for six hours. This is the only request the plugin makes, and it is never part of a visitor's page view.

## Usage

### Settings

All settings are on **Settings → Engagement Metrics**, for users who can manage options, and are kept in the option `kntnt_engagement_metrics_wp`.

| Setting | Default | Meaning |
|---|---|---|
| Text root | empty | A CSS selector for the part of the page that holds the text, such as `.entry-content`. Empty means the first `<article>`, else the first `<main>`, else the whole page. **If your theme has neither `<article>` nor `<main>`, set it,** or menus, sidebars and footers are measured as text. A selector that matches nothing falls back to the whole page, with a warning in the browser's console. |
| Exclude | empty | A CSS selector for text inside the text root that is not measured, such as `.related, .comments`. Empty means the library's default, `table, nav, form`, which leaves out tables, navigation and forms. A selector of your own replaces it, so write `table, nav, form, .related, .comments` to keep them left out. |
| Reading speed | empty | Letters per minute. Letters are letters and digits; spaces and punctuation are not counted. Empty means the library's default, 1100, the rate for English. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#reading-speed-per-script) lists rates for other languages and scripts, and explains how to estimate your own readers' pace from the reports. |
| Post types | Posts and Pages | The public post types whose singular views are measured. Tick a custom post type to measure it too. |

Each setting becomes a `data-` attribute on the core's tag (`data-root`, `data-exclude`, `data-reading-speed`), and only when it is set, so the library's own default applies otherwise. Deleting the plugin removes the option, and the updater's cached release with it.

### What Matomo receives

Nothing is sent before 10 seconds of reading time, so a visitor who did not read still counts as a bounce. After that, the plugin sends events in the category `Reading`, with the page's title as the event name:

| Report | Event action | Event value |
|---|---|---|
| Reading time milestones | `read 10s`, `read 30s`, `read 60s`, `read 120s`, `read 300s` | none |
| Reading ratio milestones | `read 25%`, `read 50%`, `read 75%`, `read 90%` | none |
| Scroll depth milestones | `scroll 25%`, `scroll 50%`, `scroll 75%`, `scroll 100%` | none |
| Summary, each time the page is hidden | `read time` | the whole seconds of reading time added since the last summary |

Each milestone is sent once per page view. In Matomo, under **Behaviour → Events**, the category `Reading` lists these actions. The event names under an action, such as `read 50%`, show which pages were read at least halfway and how often. The total value of `read time` is the total reading time, in seconds. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#names-in-matomo-and-ga4) describes the events and how to read them.

### Optimisation plugins

The core reads its settings from its own script tag while it runs, through `document.currentScript`. Plugins that minify, combine, defer or delay scripts can drop the `data-` attributes, break `document.currentScript`, or hold the start back until the visitor clicks or scrolls. The plugin therefore keeps both of its scripts out of every JavaScript optimisation of these three plugins, by each one's documented attributes and filters. No setting in them is needed.

| Plugin | What the plugin does | Source |
|---|---|---|
| LiteSpeed Cache | Adds `data-no-optimize="1"` and `data-no-defer="1"` to both tags. They keep them out of JS Minify, JS Combine, Load JS Deferred and its Delayed mode, also in Guest Mode. | Its source, `src/optimize.cls.php`, `Optimize::_parse_js()` and `_js_defer()`, version 7.9.4. Verified in a real WordPress with all four settings on. |
| WP Rocket | Adds `nowprocket` (Delay JavaScript Execution) and `data-no-minify="1"` (Minify and Combine JavaScript) to both tags, and both file names to the filters `rocket_exclude_js`, `rocket_exclude_defer_js` and `rocket_delay_js_exclusions`. Load JavaScript Deferred already skips a tag with `defer`. | [Delay JavaScript Execution](https://docs.wp-rocket.me/article/1349-delay-javascript-execution), [Minify and combine](https://docs.wp-rocket.me/article/1351-js-minify-combine), and its source, version 3.24.3. Not installed in a test: it is premium. |
| Perfmatters | Adds both file names to the filters `perfmatters_minify_js_exclusions`, `perfmatters_defer_js_exclusions` and `perfmatters_delay_js_exclusions`. It documents no attribute. | [Perfmatters' filters](https://perfmatters.io/docs/filters/). Not installed in a test: it is premium. |

Another plugin that optimises scripts, such as Autoptimize, or a service such as Cloudflare's Rocket Loader, needs the two files, `kntnt-engagement-metrics.min.js` and `kntnt-engagement-metrics-matomo.min.js`, excluded by hand.

### Privacy

The plugin adds two scripts to the head of the measured pages, both with `defer` and both loaded from your own site: the core, `kntnt-engagement-metrics.min.js`, which measures, and the Matomo add-on, `kntnt-engagement-metrics-matomo.min.js`, which passes the core's reports to Matomo. The core sends nothing anywhere, sets no cookie and stores nothing in the browser. The add-on uses the Matomo on the page, sends only after Matomo has loaded and applied its settings, and never calls a consent function. If the visitor's consent keeps Matomo from loading, the events wait and are dropped when the visitor leaves. A consent tool such as Real Cookie Banner therefore needs no rule for the two files; its rule for Matomo decides what reaches Matomo.

The only request the plugin itself makes is the update check against GitHub, described under *Installation*.

## Frequently asked questions (FAQ)

#### Why do I see no events from my own visits?

Logged-in users are not measured, so editors do not count their own reading. Nothing is sent either before 10 seconds of reading time. Log out, or use a private window, and read for a while.

#### My theme has neither `<article>` nor `<main>`. What do I set?

Set the text root to the element that holds the article's text, such as `.entry-content` or `#content`, and use Exclude for what inside it is not part of the text, such as share buttons and lists of related posts. Your browser's developer tools show which element wraps the text.

#### Does it work with Matomo Tag Manager?

Yes, when the container's Matomo configuration registers a default tracker. The plugin waits until Matomo has loaded and applied its settings.

#### Can I measure other pages, such as the blog's front page?

Yes, with the filter `kntnt_engagement_metrics_wp_measure`, under *Extending*.

#### Can I change the milestones or other options of the library?

Yes, with the filter `kntnt_engagement_metrics_wp_attributes`, under *Extending*. Any option in the [library's settings table](https://github.com/Kntnt/kntnt-engagement-metrics#settings) can be set there.

#### Can it report to Google Analytics?

Not this plugin. The library has an add-on for GA4, which can be installed on a site with script tags, as the [library's README](https://github.com/Kntnt/kntnt-engagement-metrics) describes.

## Questions, bugs, and feature requests

Found a bug, have a question, or want to request a feature? Please [open an issue](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues), and search the existing issues first to avoid duplicates. A question about the measurement itself, rather than the plugin, belongs in the [library's issues](https://github.com/Kntnt/kntnt-engagement-metrics/issues).

## Extending

The plugin has two filters, both named `kntnt_engagement_metrics_wp_*`.

### `kntnt_engagement_metrics_wp_measure`

Decides whether a request gets the two script tags. It receives `true` for a singular view of a selected post type on the front end, not a feed, for a visitor who is not logged in, and `false` otherwise.

```php
// Measure the blog's front page too.
add_filter( 'kntnt_engagement_metrics_wp_measure', fn( bool $measure ): bool => $measure || is_home() );

// Never measure a post in the category "jobs".
add_filter( 'kntnt_engagement_metrics_wp_measure', fn( bool $measure ): bool => $measure && ! in_category( 'jobs' ) );
```

### `kntnt_engagement_metrics_wp_attributes`

Receives and returns the core's `data-` attributes, by name, as the settings give them. Through it a developer can set any of the library's options in [its settings table](https://github.com/Kntnt/kntnt-engagement-metrics#settings). Write each value as the library reads it: a number as a decimal string, a list of milestones as numbers separated by spaces, and a boolean as `true`, which prints the attribute without a value. Only `data-` attributes with a string, number or boolean value are kept, so the filter cannot change the tag's address or loading.

```php
add_filter(
	'kntnt_engagement_metrics_wp_attributes',
	function ( array $attributes ): array {
		$attributes['data-scroll-depth-milestones'] = '10 20 30 40 50 60 70 80 90 100';
		$attributes['data-reading-time-milestones'] = '10 30 60 120 300 600';
		return $attributes;
	},
);
```

### `KNTNT_ENGAGEMENT_METRICS_WP_LOG_LEVEL`

A constant, set in `wp-config.php`, for how much the plugin writes to PHP's error log: `none`, `error` (the default), `warning`, `info` or `debug`. At `debug` it logs a failed update check.

## Development

The plugin follows Kntnt's coding standard, in `agents.d/coding-standard/`, with the deviations in `agents.d/deviations.md`. Composer and npm are for development only; the plugin has no runtime dependency.

### Build from source

```bash
git clone https://github.com/Kntnt/kntnt-engagement-metrics-wp.git
cd kntnt-engagement-metrics-wp
composer install   # PHP_CodeSniffer, PHPStan, PHPUnit and WP-CLI's i18n commands
npm ci             # Playwright, for the end-to-end suite
```

The bundled library is committed in `js/`, so there is nothing to compile.

### Build the zip

```bash
bin/build-release-assets
```

This writes `release-assets/kntnt-engagement-metrics-wp.zip`, with only the files a site runs, under one top directory, `kntnt-engagement-metrics-wp/`. It only builds; it never uploads, so it is safe to run to inspect the package. It checks that `js/` holds the bundled library's licence and a single build. On a commit tagged `vX.Y.Z` it also checks that the plugin header says version `X.Y.Z` and that the working tree is clean, and runs the quality gates. The name carries no version: the updater finds the zip in a release by its content type, and a fixed name keeps the download link under *Installation* stable.

Releases are made with `/code:release`, which runs this script and attaches the zip to the GitHub release. [`docs/updater.md`](docs/updater.md) describes the release and how sites receive it.

### Run tests

```bash
composer gate      # phpcs, phpstan at level max, and the unit tests
```

The unit tests run without WordPress: `test/bootstrap.php` stands in for the little of it they reach. CI runs the same gates on PHP 8.4 and 8.5 on every push to `main` and every pull request.

The end-to-end suite runs Playwright against a throwaway WordPress site on PHP 8.4, made with [mkwp](https://github.com/Kntnt/mkwp) and DDEV, with LiteSpeed Cache installed. It needs a running Docker provider, DDEV and mkwp.

```bash
bash test/e2e/site.sh create        # makes the DDEV project kntnt-em-wp-e2e, in $E2E_SITE_HOME or $TMPDIR
npm run test:e2e                    # installs the plugin as bin/build-release-assets builds it, then runs the suite
bash test/e2e/site.sh destroy       # deletes the project and its directory
```

The site's mu-plugin, `test/e2e/site/e2e-site.php`, adds a `magasin` post type, a stub of Matomo, and the content. Once the site is made, WordPress makes no request outside the machine (`WP_HTTP_BLOCK_EXTERNAL`), and the suite aborts every request the browser makes to another host. Playwright's fake clock fast-forwards the reading time.

### Translations

The admin is translated into Swedish. After changing a translatable string, run `composer i18n`: it updates the template and `languages/kntnt-engagement-metrics-wp-sv_SE.po`. Translate the new or changed entries in the `.po` file, then run `composer i18n` again, which compiles it into the `.mo` and `.l10n.php` files the zip ships.

### The bundled library

The bundled files are version 2.1.1, built from commit [`cb26a96`](https://github.com/Kntnt/kntnt-engagement-metrics/commit/cb26a964fb7a9687bd9cf30bf54a84498b2bb804).

The files are in a directory named after the build, `js/<version>-<short commit>/`, with the library's MIT licence in `js/LICENSE`, which must stay with them. The directory is part of the script tags' addresses, so a new build gets new addresses and browsers fetch its files, even where an optimisation plugin or a CDN drops query strings. The version and commit are also in `classes/Library.php`, whose `Library::version()` names the directory, and on the settings page.

The plugin bundles all four of the library's script-tag files: the core, the Matomo and GA4 add-ons, and the overlay. To update them, build the library at its release tag in a clone of it, download the release's `SRI.txt`, then copy the files from the build:

```bash
cd ../kntnt-engagement-metrics
git checkout v<version> && bun install && bun run build   # the release to bundle, such as v2.1.1
gh release download v<version> --pattern SRI.txt --dir /tmp/sri
cd ../kntnt-engagement-metrics-wp
bin/update-library ../kntnt-engagement-metrics /tmp/sri/SRI.txt
```

`bin/update-library` copies nothing unless every file has the SHA-384 that `SRI.txt` lists for its name, so that only the release's files are bundled. It also refuses a checkout with uncommitted changes to tracked files, since the files would not match the commit it records. Then commit the changes in `js/`, where the new build's directory replaces the old one, `classes/Library.php` and this README.

Copying the files from a GitHub release of the library, instead of from a build, is not supported yet.

### Technical documentation

How the plugin updates itself and how a release is made is in [`docs/updater.md`](docs/updater.md). The measurement, its terms and the reasons behind it are in the [library's documentation](https://github.com/Kntnt/kntnt-engagement-metrics/tree/main/docs). The guide for AI coding agents is [`AGENTS.md`](AGENTS.md).

## How you can contribute

Contributions are welcome, large or small: report a bug, suggest an improvement, or send a pull request with a fix, a translation or better documentation. [`CONTRIBUTING.md`](CONTRIBUTING.md) describes the setup, the quality gates a change must pass, and how to open a pull request.

## License

GPL-3.0-or-later; see [`LICENSE`](LICENSE). The bundled library files are under the MIT licence in [`js/LICENSE`](js/LICENSE).

## Changelog

All notable changes are recorded in [`CHANGELOG.md`](CHANGELOG.md), which follows [Keep a Changelog](https://keepachangelog.com/) and [Semantic Versioning](https://semver.org/). Each release is also on the [GitHub releases page](https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases).
