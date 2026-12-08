# Security policy

Kntnt Engagement Metrics for WordPress runs on other people's sites, and every site installs its releases from this repository, so a vulnerability in it can reach all of them. Please report one privately, as below, and not in a public issue, pull request or discussion.

## Reporting a vulnerability

Report it through GitHub's private vulnerability reporting: on the repository's **Security** tab, choose **Report a vulnerability**, or go straight to [the form](https://github.com/Kntnt/kntnt-engagement-metrics-wp/security/advisories/new). Only you and the maintainer can see the report.

Please include:

- what is affected: the plugin's version, and the page, form, setting or request involved;
- how to reproduce it, as the steps or a request;
- what an attacker gains, and what they must already control to gain it, such as a role on the site;
- whether anyone else knows of it, or it is already public.

What happens next:

1. The maintainer answers in the report, and tells you whether it is confirmed as a vulnerability.
2. A confirmed vulnerability is fixed in private, in the advisory's temporary fork.
3. The fix is released, and the advisory is published with the versions it affects and the version that fixes it. You are credited unless you ask not to be. Where it applies, GitHub assigns a CVE.

The plugin is open source and used at your own risk, with no promise of support, so there are no fixed response times.

Please keep the vulnerability to yourself for 90 days after you report it, or until a fix is released if that comes first, so that sites can update before others learn of it. If it is already being exploited, say so in the report.

[`docs/security.md`](docs/security.md) is the plugin's threat model: what it protects, against whom, and how severe a finding is. It also helps you judge whether something is a vulnerability before you report it.

## What this covers

- the plugin's code and the zip attached to each GitHub release, which sites install through its updater;
- the workflows in `.github/workflows/`.

The JavaScript files in `js/` are a copy of the library's. Report a vulnerability in them in [the library's repository](https://github.com/Kntnt/kntnt-engagement-metrics), and one in WordPress, Matomo, Google Analytics or a page cache to their makers.

## Supported versions

| Version | Security fixes |
|---|---|
| The latest release | Yes |
| Older releases | No: update to the latest |

A fix is released as a new version, which every site with the plugin is offered at its next update check. Older releases are not patched.
