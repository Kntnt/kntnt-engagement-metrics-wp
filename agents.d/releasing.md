# Releasing

Read before a release, or before changing `bin/build-release-assets`, the updater or the header's `Version`, `Plugin URI` or `Update URI`.

Release with `/code:release` from a clean `main`. Never upload a zip or edit a release by hand. The skill reconciles `CHANGELOG.md`, bumps the header's `Version` (the only version file), commits, pushes, tags `vX.Y.Z`, runs `bin/build-release-assets` into an emptied `release-assets/`, then pushes the tag and creates the release with every file there attached.

- `bin/build-release-assets` is the skill's build contract. It runs from the repo root with no input, prints only the zip's path on stdout, and leaves only `release-assets/kntnt-engagement-metrics-wp.zip`, which git ignores. On every commit it refuses a `js/` that is not the licence and one build's directory with the four files. On a tagged commit it also refuses a version mismatch or a dirty tree, runs `composer gate`, and builds from `git archive` of the tag; exit 1 keeps the tag local.
- Keep the zip's name without a version. `Updater` takes the first asset with content type `application/zip`; README's download link uses `releases/latest/download/kntnt-engagement-metrics-wp.zip`.
- `Updater` asks for the releases by the repository's ID, `Updater::REPOSITORY_ID`, which survives a rename or a transfer. Sites on 0.2.x ask by the name `Kntnt/kntnt-engagement-metrics-wp`: never rename or delete the organisation Kntnt while such sites remain, since anyone could then take the name. `Update URI` must stay on `github.com`, which names the filter `update_plugins_github.com`.
- A release's tag must be `v` and three numbers, and the header's `Requires at least` and `Requires PHP` must be versions: the updater offers no other, and reads the floors from the header at the tag. `bin/build-release-assets` checks both.
- Sites on 0.2.x offer each release with 0.2.x's floors, `Requires at least: 6.4` and `Requires PHP: 8.4`, and WordPress then installs it there even if its own floors are higher. Raise a floor only once no site that cannot meet it runs 0.2.x.
- A pushed tag reaches every site at its next update check. Finish the changelog and the version before the release.
- A site on 0.1.0 has no updater: install the first release with it by hand.

`docs/updater.md` explains the why.
