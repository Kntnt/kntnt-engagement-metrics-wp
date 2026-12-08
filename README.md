# Kntnt Engagement Metrics for WordPress

[![License: GPL v3+](https://img.shields.io/badge/license-GPL--3.0--or--later-blue.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-21759b.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-8.4%2B-777bb4.svg)](https://www.php.net/)
[![Release](https://img.shields.io/github/v/release/Kntnt/kntnt-engagement-metrics-wp?sort=semver)](https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/latest)

A WordPress plugin that shows which articles your visitors actually read. It puts [Kntnt Engagement Metrics](https://github.com/Kntnt/kntnt-engagement-metrics) on your site and sends the Matomo you already use how long each visitor read, how much of the text, and how far down they scrolled. It can send the same to Google Analytics 4 instead, or as well, though that is untested. The scripts are bundled with the plugin, it sets no cookie of its own, and on most themes it works without any settings.

## Description

Page views and time on page say little about reading. A visitor who opens an article and leaves it in a tab can look like a long read, and one who reads it to the end and closes the tab can count as a bounce. Kntnt Engagement Metrics estimates the reading itself: text in the middle of the window earns reading time at a normal reading speed, but only while the visitor is present and not scrolling fast, and each letter earns it once. This plugin puts the library on a WordPress site and connects it to Matomo, where the reports appear as events next to the rest of the site's statistics, or to Google Analytics 4.

### Key features

- **Reading, not page views.** For each page view, the library measures the reading time, the share of the text that was read, and how far down the text the visitor scrolled. It measures the text alone, not menus, sidebars or footers.
- **Reports in your Matomo.** Milestones such as `read 50%` and `scroll 75%`, and the reading time, arrive as events in the category `Reading`, with the page's title as the event name. Matomo's classic tracking code and Matomo Tag Manager both work.
- **Or in Google Analytics 4, untested.** The same milestones arrive in GA4 as events such as `read_50pct` and `scroll_75pct`. The plugin's maintainer has no GA4 site and has not tested it on one (see *Limitations*).
- **Consent stays with the analytics tool.** The plugin never loads Matomo or GA4 and never calls a consent function. The library sets no cookie and stores nothing in the browser.
- **Nothing from a CDN.** The scripts are bundled with the plugin and load from your own site.
- **Only where it matters.** The scripts are added only to single posts and pages, or the post types you choose, and never for logged-in users, so editors reading their own texts are not counted.
- **See what is measured.** Those who manage the settings can turn on the library's overlay for themselves, which shows on your own pages the reading zone, the text that is covered or credited, and the metrics as they change. Visitors never get it.
- **Safe from optimisation plugins.** The scripts are kept out of the JavaScript optimisations of LiteSpeed Cache, WP Rocket and Perfmatters, which would otherwise break them.
- **Updates like any other plugin.** New versions are offered on WordPress's Updates page, from the plugin's GitHub releases.

### The problem

Matomo counts page views and the time between them. Neither says whether the text was read. An article left open in a background tab while the visitor does something else looks like a long visit, and the last page of a visit gets no time at all unless Matomo's heartbeat timer is on. A site that wants to know which texts work, and how far readers get in them, needs a measure of the reading itself.

### How this plugin helps

The library treats the middle of the window as where reading happens. Text there earns reading time at a set reading speed while the page is visible, the visitor is present, and the visitor is not scrolling fast. Text that has earned its time does not earn it again, so a tab left open earns at most one window of text. From this it reports milestones of reading time, reading ratio and scroll depth, and the reading time added each time the page is hidden. The plugin adds the script tags to the right pages with your settings, keeps them out of the way of optimisation plugins, and leaves everything else to the analytics tool.

### Limitations

- **Google Analytics 4 is untested.** The plugin installs the library's GA4 add-on when GA4 is ticked, but its maintainer has no GA4 site and has not tested it on one. The add-on is tested in the library against a stand-in for Google's tag, as the plugin is here. If you use it, please [report how it works](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues); contributions are welcome.
- **An estimate.** The reading speed is an assumption, 1100 letters per minute by default. Below your readers' pace, it keeps the reading time about right but gives too low a reading ratio; above it, it gives too low a reading time. The library counts too little rather than too much. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#reading-speed-per-script) explains this, and how to estimate your readers' pace from the reports.
- **Some themes need a setting.** Without an `<article>` or a `<main>` element, the library measures the whole page as text, menus and footers included, until you set the text root.
- **Old browsers are not measured.** The library needs a browser from about the last two years. In an older one it measures nothing and raises no error.

## Requirements

- **WordPress** 6.4 or later. Since 6.4, every script tag WordPress prints passes through the filter that gives the core's tag its `data-` attributes.
- **PHP** 8.4 or later. On an older PHP the plugin deactivates itself and says why in the admin.
- **An analytics tool's tracking code** on the site: Matomo's, from Matomo's own snippet or from a Matomo Tag Manager container whose Matomo configuration registers a default tracker, or Google's tag for GA4, from `gtag.js` or Google Tag Manager.

The plugin is not in the WordPress.org directory. It is distributed through its GitHub releases and updates itself from there.

## Installation

1. Download the latest release, [`kntnt-engagement-metrics-wp.zip`](https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases/latest/download/kntnt-engagement-metrics-wp.zip).
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload the zip, and activate **Kntnt Engagement Metrics**.
3. Go to **Settings → Engagement Metrics**, and set the text root if your theme has neither `<article>` nor `<main>` (see *Settings*).

Once installed, the plugin keeps itself up to date. When WordPress checks for updates, the plugin asks GitHub for its latest release, `https://api.github.com/repositories/1483562701/releases/latest`, by the repository's ID, and WordPress offers a newer version on its Updates page, as for a plugin from the directory. It also reads the new version's required PHP and WordPress versions from the release, so that WordPress does not install a version that the site cannot run, not even automatically. The answers are cached for six hours. These are the only requests the plugin makes, and they are never part of a visitor's page view.

## Usage

### Settings

All settings are on **Settings → Engagement Metrics**, for users who can manage options, and are kept in the option `kntnt_engagement_metrics_wp`.

| Setting | Default | Meaning |
|---|---|---|
| Text root | empty | A CSS selector for the part of the page that holds the text, such as `.entry-content`. Empty means the first `<article>`, else the first `<main>`, else the whole page. **If your theme has neither `<article>` nor `<main>`, set it,** or menus, sidebars and footers are measured as text. A selector that matches nothing falls back to the whole page, with a warning in the browser's console. |
| Exclude | empty | A CSS selector for text inside the text root that is not measured, such as `.related, .comments`. Empty means the library's default, `table, nav, form`, which leaves out tables, navigation and forms. A selector of your own replaces it, so write `table, nav, form, .related, .comments` to keep them left out. |
| Reading speed | empty | Letters per minute. Letters are letters and digits; spaces and punctuation are not counted. Empty means the library's default, 1100, the rate for English. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#reading-speed-per-script) lists rates for other languages and scripts, and explains how to estimate your own readers' pace from the reports. |
| Post types | Posts and Pages | The public post types whose singular views are measured. Tick a custom post type to measure it too. |
| Analytics tools | Matomo | The tools the reports go to: Matomo, Google Analytics 4, both or neither. Only the add-ons of the tools ticked are loaded. GA4 is untested (see *Limitations*). |
| GA4 measurement IDs | empty | One or more GA4 measurement IDs, such as `G-AB12CD34EF`, separated by spaces. Empty means the IDs that the page loads. With IDs, the events go only to those of them that the page loads, and wait until it loads one, so an ID that the page never loads gets nothing. |

The first three settings become `data-` attributes on the core's tag (`data-root`, `data-exclude`, `data-reading-speed`), and the measurement IDs one on the GA4 add-on's tag (`data-measurement-id`), each only when it is set, so the library's own default applies otherwise. Deleting the plugin removes the option, on a network from every site, each user's switch of the overlay, and the updater's cached release.

### What Matomo receives

Nothing is sent before 10 seconds of reading time, so a visitor who did not read still counts as a bounce. After that, the plugin sends events in the category `Reading`, with the page's title as the event name:

| Report | Event action | Event value |
|---|---|---|
| Reading time milestones | `read 10s`, `read 30s`, `read 60s`, `read 120s`, `read 300s` | none |
| Reading ratio milestones | `read 25%`, `read 50%`, `read 75%`, `read 90%` | none |
| Scroll depth milestones | `scroll 25%`, `scroll 50%`, `scroll 75%`, `scroll 100%` | none |
| Summary, each time the page is hidden | `read time` | the whole seconds of reading time added since the last summary |

Each milestone is sent once per page view. In Matomo, under **Behaviour → Events**, the category `Reading` lists these actions. The event names under an action, such as `read 50%`, show which pages were read at least halfway and how often. The total value of `read time` is the total reading time, in seconds. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#names-in-matomo-and-ga4) describes the events and how to read them.

### What GA4 receives

As for Matomo, nothing is sent before 10 seconds of reading time. After that, the GA4 add-on sends these events, each with the parameters `reading_time`, in seconds, and `reading_ratio` and `scroll_depth`, in percent, all whole numbers. It never sends the page's title or any of its text.

| Report | Event name | Extra parameter |
|---|---|---|
| Reading time milestones | `read_10s`, `read_30s`, `read_60s`, `read_120s`, `read_300s` | none |
| Reading ratio milestones | `read_25pct`, `read_50pct`, `read_75pct`, `read_90pct` | none |
| Scroll depth milestones | `scroll_25pct`, `scroll_50pct`, `scroll_75pct`, `scroll_100pct` | none |
| Summary, each time the page is hidden | `read_time` | `read_seconds`, the whole seconds of reading time added since the last summary |

The add-on sends to the IDs that the page loads, or to those of the measurement IDs set that it loads. It calls `gtag()` when the page has it, and otherwise pushes to the data layer, as Google's snippet does. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#names-in-matomo-and-ga4) describes the events.

### Overlay

The library's overlay shows what it measures on a page: the reading zone as a band, the text that is covered, and the text that has been credited, with the metrics as they change and sliders for the reading speed and the reading zone. It is how to see the effect of the settings, such as the text root, on your own articles, with their fonts, fixed headers and banners.

Turn it on under **Settings → Engagement Metrics**, below the settings, with **Show the overlay for me**. It then shows on the measured views, for you alone, while you are logged in. Ctrl+Shift+D hides it and shows it again. **Hide the overlay for me** turns it off. Only users who can manage options can turn it on, and only for themselves.

While the overlay shows, the page gets the core and the overlay but no analytics add-on, so your own reading is not reported. A page cache that stores pages for logged-in users, as LiteSpeed Cache and WP Rocket can, may go on serving you a page it stored before you turned the overlay on; purge it, and the overlay shows.

**Visitors never get it.** The overlay is a developer tool, never to be loaded in production, so a page that shows it must never be stored in a page cache that serves visitors. The plugin prints its tag only for the logged-in user who turned it on, and a page with it tells every cache not to store it: it defines `DONOTCACHEPAGE`, WordPress's usual signal for that, and sends WordPress's headers against caching, `Cache-Control: no-cache, must-revalidate, max-age=0, no-store, private`. The page caches the plugin's users run respect the signal, by their source:

| Plugin | How it respects `DONOTCACHEPAGE` | Source |
|---|---|---|
| LiteSpeed Cache | Its header to the LiteSpeed server is `X-LiteSpeed-Cache-Control: no-cache`, whatever else it would have cached the page as, also with logged-in users cached. It decides at the end of the page, so the constant counts wherever the page defines it. | `src/control.cls.php`, `Control::output()`, called from the output buffer's `Core::send_headers_force()` in `src/core.cls.php`, version 7.9.4. |
| WP Rocket | It does not cache the page, whatever its settings for logged-in users, including the cache it can share between them. It decides on the finished page. | `inc/classes/Buffer/class-tests.php`, `Tests::can_process_buffer()` and `has_donotcachepage()`, called from the output buffer's `Cache::maybe_process_buffer()` in `inc/classes/Buffer/class-cache.php`, version 3.24.3. |
| Perfmatters | Caches no pages. | |

Each lets a site override the constant on purpose, with the filter `litespeed_const_DONOTCACHEPAGE` or `rocket_override_donotcachepage`; a site that does so for every page should not turn the overlay on. Neither runs in the plugin's tests: LiteSpeed's page cache needs a LiteSpeed server, and WP Rocket is premium. The tests show that a visitor's page has no overlay, and that a page with it carries both signals.

### Optimisation plugins

The core and the GA4 add-on read their settings from their own script tags while they run, through `document.currentScript`. Plugins that minify, combine, defer or delay scripts can drop the `data-` attributes, break `document.currentScript`, or hold the start back until the visitor clicks or scrolls. The plugin therefore keeps each of its scripts out of every JavaScript optimisation of these three plugins, by each one's documented attributes and filters. No setting in them is needed.

| Plugin | What the plugin does | Source |
|---|---|---|
| LiteSpeed Cache | Adds `data-no-optimize="1"` and `data-no-defer="1"` to each tag. They keep them out of JS Minify, JS Combine, Load JS Deferred and its Delayed mode, also in Guest Mode. | Its source, `src/optimize.cls.php`, `Optimize::_parse_js()` and `_js_defer()`, version 7.9.4. Verified in a real WordPress with all four settings on. |
| WP Rocket | Adds `nowprocket` (Delay JavaScript Execution) and `data-no-minify="1"` (Minify and Combine JavaScript) to each tag, and each file name to the filters `rocket_exclude_js`, `rocket_exclude_defer_js` and `rocket_delay_js_exclusions`. Load JavaScript Deferred already skips a tag with `defer`. | [Delay JavaScript Execution](https://docs.wp-rocket.me/article/1349-delay-javascript-execution), [Minify and combine](https://docs.wp-rocket.me/article/1351-js-minify-combine), and its source, version 3.24.3. Not installed in a test: it is premium. |
| Perfmatters | Adds each file name to the filters `perfmatters_minify_js_exclusions`, `perfmatters_defer_js_exclusions` and `perfmatters_delay_js_exclusions`. It documents no attribute. | [Perfmatters' filters](https://perfmatters.io/docs/filters/). Not installed in a test: it is premium. |

Another plugin that optimises scripts, such as Autoptimize, or a service such as Cloudflare's Rocket Loader, needs the plugin's files, `kntnt-engagement-metrics.min.js`, `kntnt-engagement-metrics-matomo.min.js`, `kntnt-engagement-metrics-gtag.min.js` and `kntnt-engagement-metrics-overlay.min.js`, excluded by hand.

### Privacy

The plugin adds scripts to the head of the measured pages, each with `defer` and loaded from your own site: the core, `kntnt-engagement-metrics.min.js`, which measures, and the add-on of each analytics tool ticked, which passes the core's reports to it: `kntnt-engagement-metrics-matomo.min.js` for Matomo and `kntnt-engagement-metrics-gtag.min.js` for GA4. The core sends nothing anywhere, sets no cookie and stores nothing in the browser. Each add-on uses the tool already on the page and never calls a consent function. The Matomo add-on sends only after Matomo has loaded and applied its settings. If the visitor's consent keeps Matomo from loading, the events wait and are dropped when the visitor leaves. The GA4 add-on sends names and whole numbers, never the page's title or text, and only to IDs that the page has loaded, so a site that holds Google's tag back until consent holds the events back too. A consent tool such as Real Cookie Banner therefore needs no rule for these files; its rules for the tools decide what reaches them. The overlay is never on a visitor's page (see *Overlay*).

The only requests the plugin itself makes are the update check's, to GitHub, described under *Installation*.

## Frequently asked questions (FAQ)

#### Why do I see no events from my own visits?

Logged-in users are not measured, so editors do not count their own reading, and neither is a user with the overlay on. Nothing is sent either before 10 seconds of reading time. Log out, or use a private window, and read for a while.

#### How do I see what the library measures on my pages?

Turn on the overlay for yourself under **Settings → Engagement Metrics** (see *Overlay*), and open an article.

#### My theme has neither `<article>` nor `<main>`. What do I set?

Set the text root to the element that holds the article's text, such as `.entry-content` or `#content`, and use Exclude for what inside it is not part of the text, such as share buttons and lists of related posts. Your browser's developer tools show which element wraps the text.

#### Does it work with Matomo Tag Manager?

Yes, when the container's Matomo configuration registers a default tracker. The plugin waits until Matomo has loaded and applied its settings.

#### Can I measure other pages, such as the blog's front page?

Yes, with the filter `kntnt_engagement_metrics_wp_measure`, under *Extending*.

#### Can I change the milestones or other options of the library?

Yes, with the filter `kntnt_engagement_metrics_wp_attributes`, under *Extending*. Any option in the [library's settings table](https://github.com/Kntnt/kntnt-engagement-metrics#settings) can be set there.

#### Can it report to Google Analytics?

Yes, to Google Analytics 4: tick it under *Analytics tools*. It is untested on a real GA4 site, so please [report how it works](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues).

## Questions, bugs, and feature requests

Found a bug, have a question, or want to request a feature? Please [open an issue](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues), and search the existing issues first to avoid duplicates. A question about the measurement itself, rather than the plugin, belongs in the [library's issues](https://github.com/Kntnt/kntnt-engagement-metrics/issues).

## Extending

The plugin has two filters, both named `kntnt_engagement_metrics_wp_*`.

### `kntnt_engagement_metrics_wp_measure`

Decides whether a request is measured, and so gets the core and the add-ons of the tools ticked. It receives `true` for a singular view of a selected post type on the front end, not a feed, for a visitor who is not logged in, and `false` otherwise. It has no say over the overlay, which shows on those views for the user who turned it on, whatever the filter says.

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

The site's mu-plugin, `test/e2e/site/e2e-site.php`, adds a `magasin` post type, stubs of Matomo and GA4, a mark of a page that asked not to be cached, and the content. Once the site is made, WordPress makes no request outside the machine (`WP_HTTP_BLOCK_EXTERNAL`), and the suite aborts every request the browser makes to another host. Playwright's fake clock fast-forwards the reading time.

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

`bin/update-library` copies nothing unless `SRI.txt` carries the GitHub attestation of the library's release workflow at the release's tag, built from the checkout's commit, and every file has the SHA-384 that `SRI.txt` lists for its name, so that only the release's files are bundled. It checks the attestation with `gh attestation verify`, so `gh` must be installed and logged in. It also refuses a checkout with uncommitted changes to tracked files, since the files would not match the commit it records. Then commit the changes in `js/`, where the new build's directory replaces the old one, `classes/Library.php` and this README.

Copying the files from a GitHub release of the library, instead of from a build, is not supported yet.

### Technical documentation

How the plugin updates itself and how a release is made is in [`docs/updater.md`](docs/updater.md). The measurement, its terms and the reasons behind it are in the [library's documentation](https://github.com/Kntnt/kntnt-engagement-metrics/tree/main/docs). The guide for AI coding agents is [`AGENTS.md`](AGENTS.md).

## How you can contribute

Contributions are welcome, large or small: report a bug, suggest an improvement, or send a pull request with a fix, a translation or better documentation. [`CONTRIBUTING.md`](CONTRIBUTING.md) describes the setup, the quality gates a change must pass, and how to open a pull request.

## License

GPL-3.0-or-later; see [`LICENSE`](LICENSE). The bundled library files are under the MIT licence in [`js/LICENSE`](js/LICENSE).

## Changelog

All notable changes are recorded in [`CHANGELOG.md`](CHANGELOG.md), which follows [Keep a Changelog](https://keepachangelog.com/) and [Semantic Versioning](https://semver.org/). Each release is also on the [GitHub releases page](https://github.com/Kntnt/kntnt-engagement-metrics-wp/releases).
