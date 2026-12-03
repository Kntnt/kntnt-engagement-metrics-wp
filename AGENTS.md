# kntnt-engagement-metrics-wp – agent guide

## Ground rules

- This file, what it points to and the code win over a README or any other document that disagrees, unless the user says otherwise.
- The plugin installs Kntnt Engagement Metrics and decides only where it runs and with which settings. What is measured and reported, and when, belongs to the library: add no measuring, threshold or report of its own.

## Non-obvious

- `js/` is a verbatim copy of the library's build. Never edit it; run `bin/update-library`.
- The core reads its settings from its own tag through `document.currentScript`: keep it a separate, classic `<script src>` with its `data-` attributes, out of every optimisation plugin (`classes/Optimizer_Exclusions.php`).
- `autoloader.php` stays hand-written. No runtime deps; `vendor/` and `node_modules/` are dev-only and unshipped → `vendor/autoload.php` is fatal on a normal install.
- The e2e suite owns only the DDEV project `kntnt-em-wp-e2e`. Never start, stop or change another: on the maintainer's machine one is a copy of a client's production site whose mail and CRM plugins can send real email.

## References

- `agents.d/coding-standard/general.md` — read before any code change
- `agents.d/coding-standard/php.md` — read before PHP
- `agents.d/coding-standard/wordpress.md` — read before WordPress plugin code
- `agents.d/coding-standard/bash.md` — read before Bash
- `agents.d/deviations.md` — read before `phpcs`/`phpcbf`, or 'fixing' style, naming or test tooling
- `README.md`, *Development* and *The bundled library* — read when testing, building the zip, translating, or updating the bundled library
