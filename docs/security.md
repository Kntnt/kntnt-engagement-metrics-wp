# Security

> **Status:** the threat model for 1.0.0 and later. The review in #2 is judged against it. How to report a vulnerability, and which versions get fixes, is in `SECURITY.md`.

This document says what the plugin protects, against whom, and by which paths an attacker could reach it. It ends with a scale for grading a finding and the risks the maintainer has accepted. It does not say whether the code is safe: the reviews decide that.

The plugin installs [Kntnt Engagement Metrics](https://github.com/Kntnt/kntnt-engagement-metrics), and builds on [the library's threat model](https://github.com/Kntnt/kntnt-engagement-metrics/blob/main/docs/security.md). What the library's files do on a page is the library's: a finding there belongs to the library's repository. This model covers what the plugin adds: who may change what it prints, what it prints, how it updates itself, and how it is built and released.

## What is protected

1. **The site:** its database, its files, its pages and the PHP that runs them. The plugin runs with WordPress's full power, on every request.
2. **The site's administrators and other users:** their sessions and their rights in wp-admin. A user should be able to do through the plugin only what their role lets them do anyway.
3. **Visitors:** their privacy, and the pages they are served. The plugin prints the library's tags only on the measured views, for visitors who are not logged in, and the add-ons send only through the analytics tools already on the page (the library's README, *Privacy*). The overlay, a developer tool, is never served to a visitor.
4. **The releases and the supply chain behind them:** the zip attached to each GitHub release, which every site with the plugin installs at its next update check, the library's files bundled in it, and the repository with its tags and workflows.

## Against whom

The maintainer, the site's administrators on a single site, and the code that runs in WordPress, its core, themes and other plugins, are trusted: an administrator can install any plugin. The threat from them is that their accounts or machines are taken over (7).

1. **A user with fewer rights in wp-admin,** such as an editor, an author or a subscriber, who tries to change the plugin's settings, turn the overlay on, or get script into a page through the plugin.
2. **Cross-site request forgery:** a page on another site that makes a logged-in administrator's browser post to the site's forms.
3. **Hostile setting values.** On a multisite network, a site's administrator has `manage_options` but not `unfiltered_html`, so a setting is the way for them to try to put script in a page. A value can also come from a crafted request to `options.php`, past the browser's own checks.
4. **A visitor:** an anonymous request to any URL of the site, the front end, `admin-post.php`, `admin-ajax.php` or WP-Cron, with any query, body or cookie.
5. **A hijacked or forged GitHub release** reaching the updater: a release that the maintainer did not make, a release's zip replaced after it was published, or an answer from GitHub's API that is not GitHub's.
6. **A compromised dependency or action:** the development tools in `composer.lock` and `package-lock.json`, the actions in `.github/workflows/`, and the library's build, whose files the plugin bundles. They run on the maintainer's Mac, where the release zip is built, and in CI.
7. **Stolen credentials:** the maintainer's GitHub account or Mac, or an administrator's account on a site. With the maintainer's, an attacker can publish a release that every site installs. The defences are two-factor authentication and the repository's rules (`Kntnt/kntnt-engagement-metrics#56`), not the code.

## Paths

Each path names the files to check.

### Saving the settings

- **The settings page** is added with `add_options_page()` under the capability `manage_options` (`Settings_Page::CAPABILITY`), and its form posts to `options.php`. The option is registered with `register_setting()` in the group `kntnt-engagement-metrics-wp`, so `options.php` checks the group's nonce from `settings_fields()` and the capability `manage_options` before it saves, and `Settings::sanitize()` is its sanitize callback (`Settings_Page::register()`). The option is not shown in the REST API.
- **Sanitising** (`Settings::sanitize()`): an input that is not an array changes nothing. The text root and the exclusion are passed through `sanitize_text_field()`. The reading speed must be a whole number greater than 0, the post types must be public post types, the two tools are `true` only for `'1'`, and the measurement IDs must each match `G-[A-Z0-9]+`. An invalid reading speed or ID keeps the saved value, with an error. The library validates every value again when it reads its tag, and ignores one it cannot use (the library's `docs/api-contracts.md`, *Validation*).

### The overlay's switch

- **The form** on the settings page posts to `admin-post.php` with the action `kntnt_engagement_metrics_wp_overlay` (`Settings_Page::render_overlay()`). `Overlay::save()` refuses a user without `manage_options` with status 403, then checks the nonce with `check_admin_referer()`, and only then sets or deletes the user meta `kntnt_engagement_metrics_wp_overlay` of the user who posted. No other user's switch can be changed. There is no `admin_post_nopriv_` handler, so an anonymous request does nothing.
- **Who gets the overlay** (`Overlay::is_on()`, `Scripts::shows_overlay()`): a logged-in user with `manage_options` whose meta is `'1'`, on the measured views. A user who loses the capability loses the overlay, whatever the meta says.
- **Page caches.** A page with the overlay must never be stored and served to a visitor. `Scripts::prevent_caching()` defines `DONOTCACHEPAGE` and calls `nocache_headers()` at `template_redirect` on such a page, and `Scripts::enqueue()` does so again where it adds the overlay, the headers only while they can still be sent, so that a theme or plugin that renders the page from `template_redirect`, or changes the main query after it, cannot print the overlay on a page without them. The README, *Overlay*, shows from their source how LiteSpeed Cache and WP Rocket respect the constant. A logged-in user's page is also one that page caches do not serve to visitors anyway.

### Printing the tags

- **The tags** are enqueued with `wp_enqueue_script()` on the measured views (`Scripts::enqueue()`): the core, the add-ons of the tools ticked, and, for the user who turned it on, the overlay instead of the add-ons. Their attributes are added with the filter `wp_script_attributes` (`Scripts::add_attributes()`), and WordPress prints every attribute name and value through `esc_attr()` in `wp_sanitize_script_attributes()`. The core's `data-` attributes come from the settings and the filter `kntnt_engagement_metrics_wp_attributes`, which keeps only names that begin with `data-` and scalar values, so that a filter cannot change the tag's address. The GA4 add-on gets `data-measurement-id`.
- **The optimisation plugins' exclusions** (`Optimizer_Exclusions`) add fixed attributes and file names to LiteSpeed Cache's, WP Rocket's and Perfmatters' filters. They print nothing that comes from a setting.
- **The settings page** prints the saved settings into its inputs with `esc_attr()`, and every text with `esc_html()` or `esc_html__()` (`Settings_Page`).

### The updater

- **The lookup** (`Updater::latest_release()`): within WordPress's own check for updates, through the filter `update_plugins_github.com`, the updater fetches `https://api.github.com/repositories/1483562701/releases/latest` with `wp_remote_get()`, which verifies GitHub's TLS certificate. The number is the repository's ID, which survives a rename or a transfer and which no one else can take, while its name could change hands if the organisation Kntnt were renamed or deleted. WordPress applies the filter only once it has saved the time of its check and wordpress.org has answered. It runs its check from WP-Cron, in the admin, and on any request to wp-admin, `admin-post.php` included, once its last check is 12 hours old, so a visitor can make the site ask GitHub no more often than WordPress asks wordpress.org. What the updater uses of the answer, or a failure, is cached in a site transient, for six hours or 15 minutes.
- **What it trusts** (`Updater::check_for_updates()`, `Updater::plugin_information()`): the release's tag as the new version, only when it is `v` and three numbers, since WordPress's Updates screen prints the version without escaping; and the address of its first file of type `application/zip` as the package that WordPress downloads and installs. It checks no signature or checksum: a release in this repository is trusted as the maintainer's. The release's notes are shown in *View version details* through `wp_kses_post()`. Without a release, the dialog gives an error rather than ask wordpress.org about the plugin's slug.
- **What it installs:** the offer carries the new version's own floors, read from its main file's header at its tag (`Updater::floors()`), of which the updater keeps the first 8 KB, as much as WordPress reads for a header. A floor that is not a version offers nothing, since WordPress prints it, and `bin/build-release-assets` refuses to build a release with one. None of WordPress's own ways to update, nor WP-CLI, then installs a version whose `Requires PHP` the site does not meet, also not automatically. The updater offers no version whose `Requires at least` the site does not meet, but the installed one, since WordPress checks that floor only when it updates plugins in a batch. Code that calls WordPress's plugin upgrader itself, as a remote-management plugin may, checks no floor, for this plugin as for any other; it is trusted. Sites on 0.2.x are offered each release with 0.2.x's floors, so a release that raises a floor can reach a site on 0.2.x that cannot run it (`agents.d/releasing.md`).
- **The `Update URI`** header is the repository's address, so WordPress never offers a plugin from the directory with the same slug as an update. Sites on 0.2.0 and 0.2.1 ask for the releases by the repository's name, so the organisation Kntnt must never be renamed or deleted while such sites remain (`agents.d/releasing.md`).

### The bundled library

- **The files** in `js/` are the library's script-tag files, copied from a build of the library at its release tag by `bin/update-library`, which copies nothing unless `gh attestation verify` finds that the library's `release.yml` built the release's `SRI.txt` at the tag `v<version>`, from the checkout's commit, and each file has the SHA-384 that `SRI.txt` lists for its name. `classes/Library.php` records the version and the commit. The zip ships them as they are.
- **The zip** is built by `bin/build-release-assets` on the maintainer's Mac, within `/code:release`, which also creates the GitHub release and attaches the zip (`docs/updater.md`). On a tagged commit it checks the version, a clean tree and the gates, and then builds from `git archive` of the tag, so that neither a file changed after the check nor one that git ignores ships. On every commit it checks that `js/` holds the licence and one build's directory with the four files. CI does not build or publish releases, and the zip carries no attestation: a compromised tool on the Mac (actor 6) runs with the maintainer's own access there.

### Uninstalling and direct access

- **`uninstall.php`** runs only when WordPress defines `WP_UNINSTALL_PLUGIN`, and removes the option, on a network from every site, every user's overlay switch and the cached release.
- **Direct access:** every PHP file exits unless WordPress has defined `ABSPATH`. The files in `js/` and `languages/`, the README and the licence are public anyway.

### CI and the repository

- **`.github/workflows/ci.yml`** runs the gates on pushes to `main`, on pull requests and by hand, with `contents: read` and checkouts that keep no credentials. It installs the development tools with Composer, which setup-php downloads at an exact version and checks against the SHA-256 its release lists, so the tools' code runs in the job, which holds no secret and no write access. Each action is pinned to a commit SHA, and Dependabot updates them, and the development tools, once a week, proposing a version only once it has been out for 7 days.
- **The security jobs** in `ci.yml` each ask for `security-events: write` as well, to upload their findings to code scanning, and list them with `.github/scripts/security-findings.sh`, a copy of the library's. Psalm's taint analysis follows data from a request, a setting or GitHub's answer to the page (`psalm.xml`, `test/psalm/wordpress-taint.php`); zizmor audits the workflows; osv-scanner looks up the development tools in the OSV database; gitleaks scans the whole history for secrets. Psalm, osv-scanner and gitleaks are downloaded from their releases and checked against a SHA-256 kept in the workflow. `SECURITY_FINDINGS` at the top of `ci.yml` decides whether a high or critical finding fails CI. `scorecard.yml` runs OpenSSF Scorecard once a week.
- **Secrets:** the repository holds none that CI needs. The pre-commit hook in `.githooks/` runs gitleaks on the staged changes where a clone points Git at it and gitleaks is installed (`CONTRIBUTING.md`), and CI's gitleaks job scans every push.
- **Work lands on `main` without pull requests,** as in the library. A push to `main` reaches the next release, and the release, tagged and published from the maintainer's Mac, reaches every site.

## Outside the model

- **The library's code,** reviewed in `Kntnt/kntnt-engagement-metrics#48` against its own threat model.
- **WordPress, its other plugins and themes,** and the analytics tools and page caches on the site.
- **Client sites and their local copies.**
- **A visitor who changes their own metrics,** as in the library's model.

## Severity

Grade a finding by what an attacker gains through it, against what they must already control to use it. What a trusted actor could do anyway gains nothing. Where a finding fits two grades, take the higher. The maintainer sets the final grade.

- **Critical:** someone without access to the repository or the site gets code to run on sites that use the plugin, or in the site's PHP. Examples:
  - the updater installing a package that is not the zip of a release in this repository;
  - a release or a zip that the maintainer did not make;
  - a visitor who gets script into a page, or PHP to run.
- **High:** a user gets more than their role allows, or visitors' privacy is breached on every site that uses the plugin. Examples:
  - a user without `manage_options` who changes the settings or turns the overlay on;
  - a forged request that changes the settings or a user's switch;
  - a setting value, saved by a site's administrator on a network, that runs as script in a page or in wp-admin;
  - the overlay served to visitors from a page cache, or a logged-in user's page cached for visitors because of the plugin;
  - reports sent from a page that the site did not choose to measure.
- **Medium:** the plugin breaks a promise to the site, with harm that the site or its visitors notice, but no attacker gains code or data; or a gap that would turn a later mistake into a high or critical finding. Examples:
  - a fatal error or a warning on a page, or a page left without its tags;
  - a request to GitHub on every page view, or one that holds a visitor's page;
  - a job with more permission than it needs, or an action not pinned to a SHA.
- **Low:** hardening, and findings that give an attacker nothing they did not already have. Examples:
  - an administrator on a single site who saves a value that breaks the measurement;
  - a message that says more than it needs to.

## Accepted risks

A risk is listed here only when the maintainer accepts it, with the finding, its grade, the reason and the date. An agent never accepts a risk.
