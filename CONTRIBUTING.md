# Contributing to Kntnt Engagement Metrics for WordPress

Thanks for considering a contribution. Everything from a typo fix to a new feature is welcome. This guide covers the setup, the quality bar and how to open a pull request.

## Ways to contribute

- **Report a bug, ask a question or request a feature.** [Open an issue](https://github.com/Kntnt/kntnt-engagement-metrics-wp/issues), and search the existing issues first to avoid duplicates.
- **Report a problem with the measurement itself,** such as the reading time or the reports' names, in the [library's issues](https://github.com/Kntnt/kntnt-engagement-metrics/issues). This plugin only installs the library and decides where it runs and with which settings.
- **Submit a pull request.** Fix a bug, improve the documentation, add a translation or implement a feature.

For anything larger than a small fix, open an issue first, so that we can agree on the approach before you put in the work.

## Development setup

```bash
git clone https://github.com/Kntnt/kntnt-engagement-metrics-wp.git
cd kntnt-engagement-metrics-wp
composer install   # PHP_CodeSniffer, PHPStan, PHPUnit and WP-CLI's i18n commands
npm ci             # Playwright, for the end-to-end suite
git config core.hooksPath .githooks   # the pre-commit hook, which scans for secrets
```

The pre-commit hook runs [gitleaks](https://github.com/gitleaks/gitleaks) on the staged changes, and stops a commit that holds a token or a key, without printing it. Install gitleaks, such as with `brew install gitleaks` or from its releases; without it the hook only warns. A false alarm, such as a test's fake token, is let through with a `gitleaks:allow` comment on its line.

The plugin requires **PHP 8.4+** and **WordPress 6.4+**. It has no build step: the PHP runs as written, and the bundled library in `js/` is committed as the library's own build.

## Quality gates

Every change must pass the gates CI runs, on PHP 8.4 and 8.5. Run them before you open a pull request:

```bash
composer gate      # PHPCS, PHPStan at level max, and the unit tests
```

`composer phpcs` must be silent: a warning fails the gate as surely as an error. `composer phpcbf` fixes most coding-standard violations by itself.

CI also runs the security jobs, each of which uploads its findings to code scanning and lists them on the run (`docs/security.md`):

- **Psalm's taint analysis,** which follows data from a request or a setting to the page, with taint annotations for the WordPress functions the plugin uses in `test/psalm/wordpress-taint.php`. To run it locally, download `psalm.phar` from [Psalm's release](https://github.com/vimeo/psalm/releases) at the version in `ci.yml`, and run `php psalm.phar --taint-analysis`. When the plugin passes data through another WordPress function, annotate it there;
- **zizmor** on the workflows;
- **osv-scanner** on `composer.lock` and `package-lock.json`;
- **gitleaks** on the whole history.

A high or critical finding fails CI. OpenSSF Scorecard scores the repository once a week (`.github/workflows/scorecard.yml`).

## Testing

Tests are written first, and each goes at the lowest layer that covers the behaviour.

| Layer | Tooling | Where | What it covers |
|---|---|---|---|
| Unit | PHPUnit, with plain stand-ins for WordPress in `test/bootstrap.php` | `test/*Test.php` | Which requests are measured, the script tags and their attributes, the settings and their validation, the exclusions for the optimisation plugins, the updater against a stubbed GitHub, and what uninstalling removes. |
| End-to-end | Playwright, against a throwaway WordPress made with [mkwp](https://github.com/Kntnt/mkwp) and DDEV, with LiteSpeed Cache | `test/e2e/` | The plugin installed from its zip: the tags on a real page, the settings page, LiteSpeed Cache's optimisations with every exclusion, the events reaching stubs of Matomo and GA4, the overlay with its signals against caching, the updater within WordPress's own check for updates with stubs of GitHub and wordpress.org, and attacks on the settings and the overlay's switch. |

The end-to-end suite needs a running Docker provider, DDEV and mkwp. Run it when your change reaches what it covers; the README's *Development* section shows how. It makes and uses only the DDEV project `kntnt-em-wp-e2e`, which `bash test/e2e/site.sh destroy` deletes again.

The updater is not tested against the live GitHub, and the plugin is not tested with WP Rocket or Perfmatters, which are premium.

## Coding and writing standards

- **Code** follows Kntnt's coding standard in [`agents.d/coding-standard/`](agents.d/coding-standard/), with the deliberate deviations in [`agents.d/deviations.md`](agents.d/deviations.md), which are enforced in `phpcs.xml.dist` and must not be "corrected" towards the upstream standard.
- **Naming:** the namespace is `Kntnt\Engagement_Metrics_WP`, the slug and text domain `kntnt-engagement-metrics-wp`, and filters, constants and the option use the full prefix `kntnt_engagement_metrics_wp_`, unabbreviated.
- **The plugin's scope:** it installs the library and decides only where it runs and with which settings. What is measured and reported, and when, belongs to the library, so the plugin adds no measuring, threshold or report of its own.
- **The bundled library** in `js/` is never edited by hand. `bin/update-library` copies it from a build of the library; the README's *The bundled library* explains how.
- **Strings** shown to users are translatable and escaped where they are output. After changing one, run `composer i18n` and translate it in the Swedish `.po` file (README, *Translations*).
- **Documentation** is written in British English.

## Before opening a pull request

- **Make every gate green.** `composer gate` must pass, and the end-to-end suite too when your change reaches what it covers.
- **Ship new behaviour with tests,** written first. Watch a new test fail for the right reason before you make it pass: a test you have never seen fail proves nothing.
- **Record user-facing changes** under `[Unreleased]` in [`CHANGELOG.md`](CHANGELOG.md).
- **Say plainly what you did.** In the pull request, state which gates you ran and their result, and which you could not run and why, for example the end-to-end suite without Docker.

## Pull-request process

1. Branch from `main`, and keep each pull request to a single concern.
2. Make sure the quality gates pass locally.
3. Open the pull request against `main`. CI runs `composer gate` on PHP 8.4 and 8.5, and both must be green.
4. Describe what changed and why, and link any related issue.

Releases are made by the maintainer; [`docs/updater.md`](docs/updater.md) describes how.

## Licence

By contributing, you agree that your contributions are licensed under the [GPL-3.0-or-later](LICENSE) licence that covers the project.
