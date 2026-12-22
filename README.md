# Filzmann Rooms

Collision-free room booking and monthly room occupancy planning for Nextcloud.

> Deutsch: [README.de.md](README.de.md)

## Why Filzmann Rooms

Filzmann Rooms solves the everyday problem of double-booked meeting rooms: a monthly matrix shows all active rooms and bookings at a glance, bookings in the same room can never overlap, and everyone sees the same time-aligned plan.

## Features

- Monthly matrix: days as rows, active rooms as columns, one shared vertical time axis per day
- Booking dialog with room, date, start/end in 5-minute steps, free-text purpose and freely named title
- Automatic conflict detection (adjacent bookings are allowed)
- Export of your own bookings as JSON or CSV (`GET /api/export/json` or `/api/export/csv`)
- Weekends and holidays of the configured organization region are highlighted
- Role-based permissions with server-side checks on every access

## Screenshots

All screenshots show synthetic demo data only:

![Month view](img/screenshots/rooms-01-raumkalender.webp)
![Booking dialog](img/screenshots/rooms-02-buchungsdialog.webp)
![Room administration](img/screenshots/rooms-03-verwaltung.webp)

## Requirements

- Nextcloud 33 to 35
- PHP 8.3 or newer within the range supported by Nextcloud 33 to 35
- No other apps required: Filzmann Rooms runs standalone

## Installation

Install from the official [Nextcloud App Store](https://apps.nextcloud.com/apps/flzrooms) and enable it in the app management. Manually, unpack the app package to `custom_apps/flzrooms` and run `occ app:enable flzrooms`.

## First-time setup

After activation, set up rooms in the dedicated Nextcloud admin section `Filzmann Rooms`. `occ flzrooms:demo:seed` installs only a manually confirmed synthetic demo pack for testing.

## Permissions

The room plan uses separate app-local permissions and semantic organization roles from the public V1 snapshot of `flz_organization`. By default, all organization roles except `flz-AS` and `flz-ASN-*` may read the room plan, manage their own bookings and read free booking titles. `Datenschutzbeauftragte` (data protection officers) can assign roles per individual permission in the app's `Einstellungen` (Settings) tab without changing group memberships.

Without a valid `flz_organization` snapshot, the documented standalone fallback applies (decision of 2026-11-29, see [standalone manifest](docs/standalone-manifest.md)): native Nextcloud app activation decides server-side whether a user may use the app (read the room plan, manage own bookings, read free titles). Room administration remains reserved for native Nextcloud admin accounts; foreign-booking intervention, the permission matrix, retention/holds and full admin access remain deny by default (fail-closed) without a valid snapshot.

Foreign bookings may by default be edited only by the secretariat, (deputy) office management, (deputy) PDL and executive management, and only with a justification plus an additional risk-scope authorization. All bookings remain manageable for native admins only with an active, app-local grant valid for at most 24 hours.

## Optional integrations

All optional integrations use public, versioned V1 contracts; a missing provider is a valid standalone state (fail-closed, not an error):

- `flz_organization` (organization snapshot, calendar context, holidays, capability events)
- `flz_data_protection` (privacy registry)
- `flz_permission_matrix` (permission registry)
- `orgsuite` (shared FLZ/BR suite entry point with two or more specialist products)

Without a usable holiday snapshot the month view claims no holidays; without a valid calendar context, UTC is used as the functional timezone.

## Privacy

All booking data stays on your own Nextcloud server; the app does not call any external services. With an active, compatible data protection center, Filzmann Rooms registers its subject-bound `PersonalDataProvider`, a versioned `ProcessingMetadataProvider` and a read-only retention provider. If the data protection center is missing or incompatible, the room planner remains fully usable standalone and the missing provider is not concealed. Open functional decisions remain explicitly `PRIVACY-DECISION-REQUIRED`; the product package contains no instance-specific legal basis or controller assignment — that must be documented per installation outside the package.

## Dokumentation / Documentation

- [Architecture](docs/architecture.md)
- [Localization inventory](docs/l10n-inventory.md)
- [Manual acceptance checklist](docs/manual-acceptance.md)
- [Manual](docs/manual/HANDBUCH.md)
- [Store readiness and renaming matrix](docs/store-readiness.md)
- [Standalone manifest](docs/standalone-manifest.md)
- [Release evidence](docs/release-evidence.md)
- [Roadmap](ROADMAP.md)
- [Changelog](CHANGELOG.md)
- [Working rules (German)](AGENTS.md)

## Support and bug reports

Please report questions and bugs as a [GitHub issue](https://github.com/Filzmann/nextcloud-flzrooms/issues). Security vulnerabilities: see [SECURITY.md](SECURITY.md). Contributions: see [CONTRIBUTING.md](CONTRIBUTING.md).

## Development philosophy

> "Good software is allowed to be boring." – "Gute Software darf langweilig sein."

Proven workflows stay as they are; visible changes need a concrete benefit. Processing inside the app follows transparent, rule-based logic — there is no AI or ML component at runtime. The source code itself is developed with AI assistance (Mistral Vibe) under human review and explicit approval of every step; see [CONTRIBUTING.md](CONTRIBUTING.md) for how rule-based processing and AI-assisted development are kept distinct.

## License

[AGPL-3.0](LICENSE) — open source by Filzmann Software, more at https://simonbeyer.de/filzmann/
