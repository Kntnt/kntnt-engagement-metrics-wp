# Releasing

Read before a release, or before changing `bin/build-release-assets`, the updater or the header's `Version`, `Plugin URI` or `Update URI`.

Release with `/code:release` from a clean `main`. Never upload a zip or edit a release by hand. The skill reconciles `CHANGELOG.md`, bumps the header's `Version` (the only version file), commits, pushes, tags `vX.Y.Z`, runs `bin/build-release-assets` into an emptied `release-assets/`, then pushes the tag and creates the release with every file there attached.

- `bin/build-release-assets` is the skill's build contract. It runs from the repo root with no input, prints only the zip's path on stdout, and leaves only `release-assets/kntnt-engagement-metrics-wp.zip`, which git ignores. On every commit it refuses a `js/` that is not the licence and one build's directory with the four files. On a tagged commit it also refuses a version mismatch or a dirty tree, and runs `composer gate`; exit 1 keeps the tag local.
- Keep the zip's name without a version. `Updater` takes the first asset with content type `application/zip`; README's download link uses `releases/latest/download/kntnt-engagement-metrics-wp.zip`.
- `Updater` derives the repository from `Plugin URI`, which must stay `https://github.com/Kntnt/kntnt-engagement-metrics-wp`.
- A pushed tag reaches every site at its next update check. Finish the changelog and the version before the release.
- A site on 0.1.0 has no updater: install the first release with it by hand.

`docs/updater.md` explains the why.
