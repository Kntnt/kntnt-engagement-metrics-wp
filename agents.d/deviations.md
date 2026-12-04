Read before running `phpcs`/`phpcbf`, or 'fixing' style, naming or test tooling.

`phpcs.xml.dist` and `phpstan.neon.dist` document each exclusion at the exclusion. Only what they cannot say lives here.

- `composer phpcs` must be **silent**: 0 errors, 0 warnings. Warnings fail the gate. Never add `ignore_warnings_on_exit`.
- **`agents.d/coding-standard/php.md` is locally amended** (*Line width*), as in kntnt-seatwirl. `/coding-standard --update` reverts it – re-apply until [kntnt-code-skills#37](https://github.com/Kntnt/kntnt-code-skills/issues/37) ships. Only hand-edited file in `agents.d/coding-standard/`; the rest are plugin-owned – never touch.
- **Plugin header block is exempt from the 80-col comment rule.** WordPress parses one field per line, so `Description` cannot wrap. Everything else conforms.
- Translators comment sits **directly** above its `__()` call – nothing between, not even an annotation.
- **Unit tests use PHPUnit with plain stand-ins** in `test/bootstrap.php`, not Pest, Brain Monkey or Mockery (`php.md`, `wordpress.md`), as in kntnt-seatwirl. Tests live in `test/`, not `tests/`.
- **End-to-end tests run in DDEV through mkwp, not WordPress Playground** (`wordpress.md`): they need LiteSpeed Cache's optimisation on PHP 8.4, as on the first client's site.
- **No `javascript-vanilla.md`:** the plugin ships no browser JavaScript of its own; `js/` is the library's build, and the Playwright tests are TypeScript under `general.md`.
- Hooks and the option use the full prefix `kntnt_engagement_metrics_wp_`, unabbreviated.
- **No property hooks,** though `php.md` asks for modern features: WPCS 3.4 requires PHPCS 3, whose tokenizer misreads them. The rest of PHP 8.4 passes both PHPCS and PHPStan. Recheck when WPCS allows PHPCS 4.
- **The main file keeps pre-7.3 syntax,** with no trailing commas in calls: its PHP version guard must parse on the old PHP it guards against.
