# kntnt-engagement-metrics-wp – agent guide

## Ground rules

- This file, what it points to and the code win over a README or any other document that disagrees, unless the user says otherwise.
- The plugin installs Kntnt Engagement Metrics and decides only where it runs and with which settings. What is measured and reported, and when, belongs to the library: add no measuring, threshold or report of its own.

## Non-obvious

- `js/` is a verbatim copy of the library's build. Never edit it; run `bin/update-library`.
- The core reads its settings from its own tag through `document.currentScript`: keep it a separate, classic `<script src>` with its `data-` attributes, out of every optimisation plugin (`classes/Optimizer_Exclusions.php`).
- `autoloader.php` stays hand-written. No runtime deps; `vendor/` and `node_modules/` are dev-only and unshipped → `vendor/autoload.php` is fatal on a normal install.
- PHP floor is 8.4 (header, `composer.json`, `phpVersion` in `phpstan.neon.dist`, the guard in the main file), not 8.5, which WordPress also supports: the first client's site runs 8.4. Use every PHP 8.4 construct the tools accept; raise the floor only with the maintainer.
- The unit tests take the plugin's slug from its checkout's directory, as WordPress does. A worktree must therefore end in a directory named `kntnt-engagement-metrics-wp`, such as `<tmp>/pr/kntnt-engagement-metrics-wp`, or the tests of the tags' URLs and the updater fail.
- The e2e suite owns only the DDEV project `kntnt-em-wp-e2e`. Never start, stop or change another: on the maintainer's machine one is a copy of a client's production site whose mail and CRM plugins can send real email.

## References

- `agents.d/coding-standard/general.md` — read before any code change
- `agents.d/coding-standard/php.md` — read before PHP
- `agents.d/coding-standard/wordpress.md` — read before WordPress plugin code
- `agents.d/coding-standard/bash.md` — read before Bash
- `agents.d/deviations.md` — read before `phpcs`/`phpcbf`, or 'fixing' style, naming or test tooling
- `agents.d/releasing.md` — read before a release, or before changing `bin/build-release-assets`, the updater or the header's `Version`, `Plugin URI` or `Update URI`
- `docs/updater.md` — read when changing how the plugin updates itself or is released
- `docs/security.md` — read before a security review, or a change to who may change the settings, what the tags print, the updater or the release
- `README.md`, *Development* — read when testing, building the zip, translating, or updating the bundled library
