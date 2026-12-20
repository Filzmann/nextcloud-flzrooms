# Contributing to Filzmann Rooms

Thank you for your interest in improving Filzmann Rooms. This document is the
public entry point; the binding working, security and architecture rules live in
[AGENTS.md](AGENTS.md) (German) and the app-local skills under `.agents/skills/`.

> Deutsch: Die verbindlichen Regeln liegen in [AGENTS.md](AGENTS.md) und
> [README.de.md](README.de.md).

## Reporting issues

- Bugs and feature requests: [GitHub issues](https://github.com/Filzmann/nextcloud-flzrooms/issues)
  (templates are provided). Please include the app version, Nextcloud version
  and PHP version.
- Security vulnerabilities: **not** as a public issue — see [SECURITY.md](SECURITY.md).
- Test data, fixtures, screenshots, logs and examples must be synthetic and
  privacy-minimal. Never commit real personal, employee, customer, health or
  credential data.

## Pull requests

- Keep changes small, focused and reversible; one topic per pull request.
- Run the fast test suites from the repository root and make them pass:
  - `php tests/run.php`
  - `node tests/run-js.mjs`
  - `bash tests/check-markdown-links.sh` (documentation links)
- Optional staging smoke against a DDEV instance (synthetic data only):
  - `tests/http-smoke.sh` (booking/conflict flow)
  - `tests/http-smoke-admin-access.sh` (temporary admin grant lifecycle; needs
    `FLZR_BASE_URL`, a normal test user, a native admin and a
    `Datenschutzbeauftragte` member via `FLZR_*_USER`/`FLZR_*_PASSWORD`)
- Follow the existing code style and the architecture rules in `AGENTS.md`
  (thin controllers, server-side permission checks, deny by default, bound
  QueryBuilder values, CSRF on writes, German source strings via the l10n
  catalogs).
- Do not change the app ID, namespaces or technical identifiers on your own;
  those are part of the public product identity.

## AI-assisted development

This project is developed with AI assistance (Mistral Vibe) under human review:
every change is reviewed, tested and explicitly approved by the maintainer before
it lands. Please disclose AI assistance in your pull request description when you
used it, and make sure you can explain and stand behind every line you submit.
Note the distinction: **at runtime** the app processes data only through
transparent, deterministic, rule-based logic — there is no AI/ML component in the
running product. AI is a development tool here, not a runtime feature.
