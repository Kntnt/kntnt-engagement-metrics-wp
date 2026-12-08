# Updates and releases

How the plugin is released and how sites receive a release. The plugin is not in the WordPress.org directory. It is released on GitHub, and the class `Updater` teaches WordPress to find releases there. [`agents.d/releasing.md`](../agents.d/releasing.md) is the short checklist for a release; this document explains why it works as it does.

## How a site finds an update

`Plugin`'s constructor adds two filters, on every request, since WordPress checks for updates from cron as well as in the admin:

- **`update_plugins_github.com`,** which WordPress applies, within its own check for updates, to each plugin whose header's **Update URI** is on `github.com`. It does so only once it has saved the time of the check, so that requests that start a check at the same moment do not all ask GitHub, and only once wordpress.org has answered; a check that fails at wordpress.org finds no update here either. `Updater::check_for_updates()`:
  1. passes every other plugin's question through unchanged;
  2. fetches `https://api.github.com/repositories/1483562701/releases/latest`, with a timeout of 5 seconds. The number is the repository's ID, not its name: if the organisation Kntnt were ever renamed or deleted, anyone could take the old name and publish a release under the same repository name, while the ID survives a rename or a transfer and no one else can take it;
  3. accepts the release only when its tag is `v` and three numbers, such as `v1.2.3`. WordPress's Updates screen prints the version without escaping, so a tag with markup offers nothing;
  4. takes the release's first file whose **content type is `application/zip`**;
  5. reads the new version's floors, `Requires at least` and `Requires PHP`, from its main file's header at its tag, `https://api.github.com/repositories/1483562701/contents/kntnt-engagement-metrics-wp.php?ref=vX.Y.Z`, of which it keeps as much as WordPress reads for a header. The zip is built from that tag, so they are the zip's own. A floor that is not a version offers nothing;
  6. when the site's WordPress is older than the new version's `Requires at least`, gives the installed version instead, without a zip, as wordpress.org does for a plugin whose new version the site cannot run. WordPress checks only an update's PHP floor before it installs it, and would install it, in an automatic update and through the update link, on a site that cannot run it. Given the installed version, it files the plugin under no update, and the Plugins screen keeps its controls for automatic updates;
  7. otherwise gives WordPress the version, the release's page, the zip and the new version's floors, and WordPress offers it when it is newer than the installed version. When the site's PHP is older than the new version's `Requires PHP`, WordPress says so beside the update, and none of its own ways to update, nor WP-CLI, installs it: the Updates screen, the Plugins screen and the automatic updates. Code that calls WordPress's plugin upgrader itself, as a remote-management plugin may, checks no floor, for this plugin as for any other.
- **`plugins_api`,** which answers WordPress's *View version details* dialog. For this plugin's slug, `Updater::plugin_information()` describes the latest release, with its notes as the changelog. Without a release it gives an error, and never lets the dialog ask wordpress.org, where a plugin of the same slug would describe itself instead. Every other request passes through.

What the updater uses of the release, its version, its page, its notes, its zip's address and its floors, is cached in the site transient `kntnt_engagement_metrics_wp_release` for six hours, because WordPress checks several times a day, the dialog asks again, and GitHub allows 60 unauthenticated requests an hour. A failed lookup, an error, a status other than 200, a body without a release whose tag is a version, or a header without floors that are versions, is cached for 15 minutes and logged at the level `debug` (README, *Extending*). In every such case the updater offers nothing and raises nothing. Deleting the plugin removes the transient.

These are the only requests the plugin makes, and they are never part of a visitor's page view. WordPress runs its check from cron, in the admin, and on a request to wp-admin, `admin-post.php` included, once its last check is 12 hours old; the updater adds two requests to GitHub, of at most 5 seconds each, to the requests WordPress itself makes to wordpress.org then.

The header's **Update URI** is the same GitHub address. WordPress then never offers a plugin from the directory with the same slug as an update of this one, and it names the first filter after its host.

The updater is unit-tested against a stubbed GitHub (`test/UpdaterTest.php`), and tested end to end within WordPress's own check, its Updates screen and its dialog, with GitHub's and wordpress.org's answers set by the suite's mu-plugin (`test/e2e/updater.spec.ts`), never against the live ones.

## The zip

`bin/build-release-assets` stages the files a site runs under one top directory, `kntnt-engagement-metrics-wp/`, and writes `release-assets/kntnt-engagement-metrics-wp.zip`:

- `kntnt-engagement-metrics-wp.php`, `autoloader.php`, `uninstall.php`, `README.md`, `LICENSE`;
- `classes/` and `js/`, the bundled library with its licence;
- the compiled translations from `languages/`, the `.mo` and `.l10n.php` files.

Tests, tooling, sources and documents for developers stay out, and the plugin needs no `vendor/` at runtime.

**The name carries no version.** The tag in the release's download address already does, the updater finds the zip by its content type, and a fixed name keeps the README's link to the latest release working. **A release without the zip offers nothing:** the updater sees no package to install, even though a newer tag exists.

The script only builds; it never uploads. On a commit tagged `vX.Y.Z` it first checks that the header says version `X.Y.Z` and that the working tree is clean, and it runs `composer gate`. It then takes the files from the tagged commit, as `git archive` exports it, not from the working tree: the gates run the development tools, which could change a file once the tree has been found clean, and a file that git ignores, such as an editor's, would otherwise ship. On any other commit it skips these checks and takes the working tree, for inspecting the package or for the end-to-end suite, which installs the zip it builds. On every commit it checks that `js/` holds the library's licence and one build's directory with the core, the two add-ons and the overlay, and no other entry, so that neither a replaced build nor a stray copy ships. A failure stops it with a message on stderr and exit code 1.

## Cutting a release

Releases are made with the `/code:release` skill, from a clean `main`. The skill:

1. adds the changes since the last release to `[Unreleased]` in `CHANGELOG.md`, and works out the version from them unless it is given one;
2. writes the version into the header's `Version` and turns `[Unreleased]` into the release's section;
3. commits, pushes `main`, and tags the commit `vX.Y.Z`;
4. empties `release-assets/` and runs `bin/build-release-assets`, which checks the version, checks that the tree is clean and runs the gates before it builds the zip from the tagged commit;
5. only then pushes the tag, and creates the GitHub release with the changelog's section as its notes and the zip attached.

A failed build leaves the tag on the machine, so no release is ever seen without its zip. GitHub serves a `.zip` with the content type `application/zip`, which is what the updater looks for.

Once the release is published it is the latest release, and a site offers it at its next update check after its cached answer has expired. WordPress checks twice a day, and the cache may keep the previous answer for up to six hours more. The release is published at once, not as a draft, because `/releases/latest` does not include drafts.

CI, in `.github/workflows/ci.yml`, runs `composer gate` on every push to `main` and every pull request. It does not build or publish releases.
