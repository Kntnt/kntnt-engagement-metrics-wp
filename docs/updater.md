# Updates and releases

How the plugin is released and how sites receive a release. The plugin is not in the WordPress.org directory. It is released on GitHub, and the class `Updater` teaches WordPress to find releases there. [`agents.d/releasing.md`](../agents.d/releasing.md) is the short checklist for a release; this document explains why it works as it does.

## How a site finds an update

`Plugin`'s constructor adds two filters, on every request, since WordPress checks for updates from cron as well as in the admin:

- **`pre_set_site_transient_update_plugins`,** where WordPress collects the updates it offers. `Updater::check_for_updates()`:
  1. passes the value through unchanged when it is not WordPress's object, since any code may set the transient to false to clear it, or when it lists no installed plugins;
  2. derives `owner/repo` from the header's **Plugin URI**, `https://github.com/Kntnt/kntnt-engagement-metrics-wp`;
  3. fetches `https://api.github.com/repos/{owner}/{repo}/releases/latest`, with a timeout of 5 seconds;
  4. compares the header's `Version` with the release's tag, without its leading `v`;
  5. takes the release's first file whose **content type is `application/zip`**;
  6. adds an update with the slug, the new version, the release's page, the zip, and the header's `Requires at least` and `Requires PHP`, so that WordPress never installs it on a site that does not meet them.
- **`plugins_api`,** which answers WordPress's *View version details* dialog. For this plugin's slug, `Updater::plugin_information()` describes the latest release, with its notes as the changelog. Every other request passes through.

The answer from GitHub is cached in the site transient `kntnt_engagement_metrics_wp_release` for six hours, because the filter runs several times per admin page and GitHub allows 60 unauthenticated requests an hour. A failed lookup, an error, a status other than 200 or a body without a release, is cached for 15 minutes and logged at the level `debug` (README, *Extending*). In every such case the updater offers nothing and raises nothing. Deleting the plugin removes the transient.

This is the only request the plugin makes, and it is never part of a visitor's page view.

The header's **Update URI** is the same GitHub address. WordPress then never offers a plugin from the directory with the same slug as an update of this one.

The updater is unit-tested against a stubbed GitHub (`test/UpdaterTest.php`), never against the live one.

## The zip

`bin/build-release-assets` stages the files a site runs under one top directory, `kntnt-engagement-metrics-wp/`, and writes `release-assets/kntnt-engagement-metrics-wp.zip`:

- `kntnt-engagement-metrics-wp.php`, `autoloader.php`, `uninstall.php`, `README.md`, `LICENSE`;
- `classes/` and `js/`, the bundled library with its licence;
- the compiled translations from `languages/`, the `.mo` and `.l10n.php` files.

Tests, tooling, sources and documents for developers stay out, and the plugin needs no `vendor/` at runtime.

**The name carries no version.** The tag in the release's download address already does, the updater finds the zip by its content type, and a fixed name keeps the README's link to the latest release working. **A release without the zip offers nothing:** the updater sees no package to install, even though a newer tag exists.

The script only builds; it never uploads. On a commit tagged `vX.Y.Z` it first checks that the header says version `X.Y.Z` and that the working tree is clean, since the zip is built from the working tree, and it runs `composer gate`. On any other commit it skips these checks, for inspecting the package or for the end-to-end suite, which installs the zip it builds. On every commit it checks that `js/` holds the library's licence and one build's directory with the core, the two add-ons and the overlay, and no other entry, so that neither a replaced build nor a stray copy ships. A failure stops it with a message on stderr and exit code 1.

## Cutting a release

Releases are made with the `/code:release` skill, from a clean `main`. The skill:

1. adds the changes since the last release to `[Unreleased]` in `CHANGELOG.md`, and works out the version from them unless it is given one;
2. writes the version into the header's `Version` and turns `[Unreleased]` into the release's section;
3. commits, pushes `main`, and tags the commit `vX.Y.Z`;
4. empties `release-assets/` and runs `bin/build-release-assets`, which checks the version, checks that the tree is clean and runs the gates before it builds the zip;
5. only then pushes the tag, and creates the GitHub release with the changelog's section as its notes and the zip attached.

A failed build leaves the tag on the machine, so no release is ever seen without its zip. GitHub serves a `.zip` with the content type `application/zip`, which is what the updater looks for.

Once the release is published it is the latest release, and a site offers it at its next update check after its cached answer has expired. WordPress checks twice a day, and the cache may keep the previous answer for up to six hours more. The release is published at once, not as a draft, because `/releases/latest` does not include drafts.

CI, in `.github/workflows/ci.yml`, runs `composer gate` on every push to `main` and every pull request. It does not build or publish releases.
