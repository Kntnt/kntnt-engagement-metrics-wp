# Kntnt Engagement Metrics for WordPress

A WordPress plugin that installs [Kntnt Engagement Metrics](https://github.com/Kntnt/kntnt-engagement-metrics) on a site and reports to the Matomo already there. The library estimates how long a visitor actually read a page's text, and how much of it. Matomo then tells a visitor who read an article apart from one who opened it and left.

## What it does

On the singular views of the post types you select, and only for visitors who are not logged in, the plugin adds two script tags to the page's head, both with `defer`:

- **The core,** `kntnt-engagement-metrics.min.js`, which measures. Its settings are `data-` attributes on its own tag.
- **The Matomo add-on,** `kntnt-engagement-metrics-matomo.min.js`, which passes the core's reports to Matomo.

Both files are bundled with the plugin; nothing is loaded from a CDN. The plugin adds nothing to the admin, to feeds, or for logged-in users, so editors reading their own texts are not counted.

## What is measured

The library measures three things for each page view, all on the text alone, not on menus, sidebars or footers:

- **Reading time:** the time the visitor is estimated to have spent reading, in seconds. A clock runs only while the page is visible, the visitor is present, is not scrolling fast, and has text in the middle of the window that has not yet earned its time.
- **Reading ratio:** the share of the text's letters that have earned their reading time.
- **Scroll depth:** how far down the text the visitor has seen.

The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#what-it-measures) explains the model: the reading zone, the reading speed, when the clock runs, and how covered text is handled.

## What Matomo receives

Nothing is sent before 10 seconds of reading time, so a visitor who did not read still counts as a bounce. After that, the add-on sends events in the category `Reading`, with the page's title as the event name:

| Report | Event action | Event value |
|---|---|---|
| Reading time milestones | `read 10s`, `read 30s`, `read 60s`, `read 120s`, `read 300s` | none |
| Reading ratio milestones | `read 25%`, `read 50%`, `read 75%`, `read 90%` | none |
| Scroll depth milestones | `scroll 25%`, `scroll 50%`, `scroll 75%`, `scroll 100%` | none |
| Summary, each time the page is hidden | `read time` | the whole seconds of reading time added since the last summary |

Each milestone is sent once per page view. Summed, the `read time` values give the page view's reading time. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#names-in-matomo-and-ga4) describes the events and how to read them.

The add-on uses the Matomo on the page, from Matomo's classic tracking code or from a Matomo Tag Manager container whose Matomo configuration registers a default tracker. It sends only after Matomo has loaded and applied its settings, it never loads Matomo, and it never calls a consent function. Consent stays with Matomo and the site's consent tool: if the visitor's consent keeps Matomo from loading, the events wait and are dropped when the visitor leaves. The core sends nothing anywhere, sets no cookie and stores nothing in the browser, so a consent tool such as Real Cookie Banner needs no rule for the two files; its rule for Matomo decides what reaches Matomo.

## Requirements

- WordPress 6.4 or later. Since 6.4, every script tag WordPress prints passes through the filter that gives the core's tag its `data-` attributes.
- PHP 8.3 or later.
- Matomo's tracking code on the site, as above.

## Installation

1. Build the zip with `bin/build-zip`, or get it from whoever maintains your copy.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload `kntnt-engagement-metrics-wp.zip` and activate it.
3. Go to **Settings → Engagement Metrics**, and set the text root if your theme needs it (below).

The plugin does not update itself and is not checked for updates on wordpress.org. Install a new zip to update it.

## Settings

All settings are on **Settings → Engagement Metrics**, for users who can manage options, and are kept in the option `kntnt_engagement_metrics_wp`.

| Setting | Default | Meaning |
|---|---|---|
| Text root | empty | A CSS selector for the part of the page that holds the text, such as `.entry-content`. Empty means the first `<article>`, else the first `<main>`, else the whole page. **If your theme has neither `<article>` nor `<main>`, set it,** or menus, sidebars and footers are measured as text. A selector that matches nothing falls back to the whole page, with a warning in the browser's console. |
| Exclude | empty | A CSS selector for text inside the text root that is not measured, such as `.related, .comments`. |
| Reading speed | empty | Letters per minute. Letters are letters and digits; spaces and punctuation are not counted. Empty means the library's default, 1100, the rate for English. The [library's README](https://github.com/Kntnt/kntnt-engagement-metrics#reading-speed-per-script) lists rates for other languages and scripts. |
| Post types | Posts and Pages | The public post types whose singular views are measured. Tick a custom post type to measure it too. |

Each setting becomes a `data-` attribute on the core's tag (`data-root`, `data-exclude`, `data-reading-speed`), and only when it is set, so the library's own default applies otherwise. Uninstalling the plugin removes the option.

## Filters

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

## Optimisation plugins

The core reads its settings from its own script tag while it runs, through `document.currentScript`. Plugins that minify, combine, defer or delay scripts can drop the `data-` attributes, break `document.currentScript`, or hold the start back until the visitor clicks or scrolls. The plugin therefore keeps both of its scripts out of every JavaScript optimisation of these three plugins, by each one's documented attributes and filters. No setting in them is needed.

| Plugin | What the plugin does | Source |
|---|---|---|
| LiteSpeed Cache | Adds `data-no-optimize="1"` and `data-no-defer="1"` to both tags. They keep them out of JS Minify, JS Combine, Load JS Deferred and its Delayed mode, also in Guest Mode. | Its source, `src/optimize.cls.php`, `Optimize::_parse_js()` and `_js_defer()`, version 7.9.4. Verified in a real WordPress with all four settings on. |
| WP Rocket | Adds `nowprocket` (Delay JavaScript Execution) and `data-no-minify="1"` (Minify and Combine JavaScript) to both tags, and both file names to the filters `rocket_exclude_js`, `rocket_exclude_defer_js` and `rocket_delay_js_exclusions`. Load JavaScript Deferred already skips a tag with `defer`. | [Delay JavaScript Execution](https://docs.wp-rocket.me/article/1349-delay-javascript-execution), [Minify and combine](https://docs.wp-rocket.me/article/1351-js-minify-combine), and its source, version 3.24.3. Not installed in a test: it is premium. |
| Perfmatters | Adds both file names to the filters `perfmatters_minify_js_exclusions`, `perfmatters_defer_js_exclusions` and `perfmatters_delay_js_exclusions`. It documents no attribute. | [Perfmatters' filters](https://perfmatters.io/docs/filters/). Not installed in a test: it is premium. |

Another plugin that optimises scripts, such as Autoptimize, or a service such as Cloudflare's Rocket Loader, needs the two files, `kntnt-engagement-metrics.min.js` and `kntnt-engagement-metrics-matomo.min.js`, excluded by hand.

LiteSpeed Cache's *Remove Query Strings* also removes the `?ver=` the tags carry for cache busting, so after an update of the plugin, browsers may run the old library until their cached copy expires.

## The bundled library

The bundled files are version 2.0.0, built from commit [`10780f2`](https://github.com/Kntnt/kntnt-engagement-metrics/commit/10780f247e1185d9f9b6350b49f7731c94a3d824).

The files are in `js/`, with the library's MIT licence in `js/LICENSE`, which must stay with them. The version and commit are also in `classes/Library.php`, where the script tags take them for cache busting, and on the settings page.

To update them, build the library in a clone of it, then copy the files from there:

```bash
cd ../kntnt-engagement-metrics
git checkout v2.0.0 && bun install && bun run build
cd ../kntnt-engagement-metrics-wp
bin/update-library ../kntnt-engagement-metrics
```

`bin/update-library` refuses a checkout with uncommitted changes to tracked files, since the files would not match the commit it records. Commit the changed files in `js/`, `classes/Library.php` and this README.

Copying the files from a GitHub release of the library, instead of from a build, is not supported yet.

## Development

The plugin follows Kntnt's coding standard, in `agents.d/coding-standard/`, with the deviations in `agents.d/deviations.md`. Composer and npm are for development only; the plugin has no runtime dependency.

```bash
composer install   # PHP_CodeSniffer, PHPStan and PHPUnit
composer gate      # phpcs, phpstan at level max, and the unit tests
bin/build-zip      # build/kntnt-engagement-metrics-wp.zip, with only the runtime files
```

The unit tests run without WordPress: `test/bootstrap.php` stands in for the little of it they reach.

### Translations

The settings page is translated into Swedish. After changing a translatable string, run `composer i18n`: it updates the template and `languages/kntnt-engagement-metrics-wp-sv_SE.po`. Translate the new or changed entries in the `.po` file, then run `composer i18n` again, which compiles it into the `.mo` and `.l10n.php` files the zip ships.

### End-to-end tests

The end-to-end suite runs Playwright against a throwaway WordPress site on PHP 8.4, made with [mkwp](https://github.com/Kntnt/mkwp) and DDEV, with LiteSpeed Cache installed. It needs a running Docker provider, DDEV and mkwp.

```bash
npm ci                              # Playwright
bash test/e2e/site.sh create        # makes the DDEV project kntnt-em-wp-e2e, in $E2E_SITE_HOME or $TMPDIR
npm run test:e2e                    # installs the plugin as bin/build-zip builds it, then runs the suite
bash test/e2e/site.sh destroy       # deletes the project and its directory
```

The site's mu-plugin, `test/e2e/site/e2e-site.php`, adds a `magasin` post type, a stub of Matomo, and the content. Once the site is made, WordPress makes no request outside the machine (`WP_HTTP_BLOCK_EXTERNAL`), and the suite aborts every request the browser makes to another host. Playwright's fake clock fast-forwards the reading time.

## License

GPL-3.0-or-later. The bundled library files are under the MIT licence in `js/LICENSE`.
