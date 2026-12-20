# Filzmann Rooms

Monatliche, zeitlich ausgerichtete Raumbelegung mit kollisionsfreien Buchungen, Buchungstiteln und standardisierten Zwecken.

> English: [README.md](README.md)

## Produktnutzen

Filzmann Rooms löst das alltägliche Problem der Doppelbelegung von Besprechungsräumen: Eine Monatsmatrix zeigt alle aktiven Räume und Buchungen auf einen Blick, Buchungen derselben Räume können sich nicht überschneiden, und alle Beteiligten sehen denselben zeitlich ausgerichteten Plan.

## Funktionen

- Monatsmatrix: Tage als Zeilen, aktive Räume als Spalten, gemeinsame vertikale Zeitachse je Tag
- Buchungsdialog mit Raum, Datum, Beginn/Ende in 5-Minuten-Schritten, frei eingebbarem Zweck und frei benennbarem Titel
- Automatische Kollisionsprüfung (angrenzende Buchungen erlaubt)
- Export der eigenen Buchungen als JSON oder CSV (`GET /api/export/json` bzw. `/api/export/csv`)
- Kennzeichnung von Wochenenden und Feiertagen der konfigurierten Organisationsregion
- Rollenbasierte Berechtigungen mit serverseitiger Prüfung jedes Zugriffs

## Screenshots

Alle Screenshots zeigen ausschließlich synthetische Demo-Daten:

![Monatsübersicht](img/screenshots/rooms-01-raumkalender.webp)
![Buchungsdialog](img/screenshots/rooms-02-buchungsdialog.webp)
![Raumverwaltung](img/screenshots/rooms-03-verwaltung.webp)

## Voraussetzungen

- Nextcloud 33 bis 35
- PHP 8.3 oder neuer innerhalb des von Nextcloud 33 bis 35 unterstützten Bereichs
- Laufzeitbasis: keine. Filzmann Rooms ist alleinstehend lauffähig

## Installation

Über den offiziellen [Nextcloud App Store](https://apps.nextcloud.com/apps/flzrooms) installieren und in der App-Verwaltung aktivieren. Manuell genügt es, das App-Paket nach `custom_apps/flzrooms` zu entpacken und mit `occ app:enable flzrooms` zu aktivieren.

## Erste Einrichtung

Räume richten Sie nach der Aktivierung im eigenen Nextcloud-Adminabschnitt `Filzmann Rooms` ein. `occ flzrooms:demo:seed` installiert ausschließlich einen manuell bestätigten synthetischen Demo-Pack zu Testzwecken.

## Berechtigungen

Der Raumplan verwendet getrennte app-lokale Einzelrechte und semantische Organigrammrollen aus dem öffentlichen V1-Snapshot von `flz_organization`. Standardmäßig dürfen alle Organigrammrollen außer `flz-AS` und `flz-ASN-*` den Raumplan lesen, eigene Buchungen verwalten und freie Buchungstitel lesen. `Datenschutzbeauftragte` können die Rollen je Einzelrecht im App-Tab `Einstellungen` zuordnen, ohne Gruppenmitgliedschaften zu verändern.

Ohne gültigen `flz_organization`-Snapshot greift der dokumentierte Standalone-Fallback (Entscheidung 29.11.2026, siehe [Standalone-Manifest](docs/standalone-manifest.md)): Die native Nextcloud-App-Aktivierung entscheidet serverseitig, ob eine Person die App nutzen darf (Raumplan lesen, eigene Buchungen verwalten, freie Titel lesen). Raumverwaltung bleibt nativen Nextcloud-Administrationskonten vorbehalten; Fremdeingriff, Rechtematrix, Retention/Holds und Admin-Vollzugriff bleiben ohne gültigen Snapshot deny by default (fail-closed).

Fremde Buchungen dürfen standardmäßig Sekretariat, (stellvertretende) Büroleitungen, (stellvertretende) PDL und Geschäftsführung ausschließlich mit Begründung und zusätzlicher Risikoskop-Freigabe bearbeiten. Alle Buchungen bleiben für native Admins nur mit aktiver, höchstens 24 Stunden gültiger app-lokaler Freigabe verwaltbar.

## Optionale Integrationen

Alle optionalen Integrationen erfolgen über öffentliche, versionierte V1-Verträge; ein fehlender Provider ist ein gültiger Standalone-Zustand (fail-closed, kein Fehler):

- `flz_organization` (Organisations-Snapshot, Kalenderkontext, Feiertage, Capability-Events)
- `flz_data_protection` (Datenschutz-Registry)
- `flz_permission_matrix` (Berechtigungs-Registry)
- `orgsuite` (gemeinsamer FLZ-/BR-Suite-Einstieg ab zwei Fachprodukten)

Ohne verwendbaren Feiertagssnapshot behauptet die Monatsansicht keine Feiertage; ohne gültigen Kalenderkontext wird UTC als fachliche Zeitzone verwendet.

## Datenschutz

Alle Buchungsdaten bleiben auf Ihrem eigenen Nextcloud-Server; die App ruft keine externen Dienste auf. Bei aktivem, kompatiblem Datenschutz-Center registriert Filzmann Rooms seinen subjectgebundenen `PersonalDataProvider`, einen versionierten `ProcessingMetadataProvider` sowie einen ausschließlich lesenden Retention-Provider. Fehlt das Datenschutz-Center oder ist es inkompatibel, bleibt der Raumplaner eigenständig nutzbar und der fehlende Provider wird nicht verschleiert. Offene fachliche Entscheidungen bleiben ausdrücklich `PRIVACY-DECISION-REQUIRED`; das Produktpaket enthält keine instanzspezifische Rechtsgrundlage oder Verantwortlichenzuordnung — diese ist je Installation außerhalb des Pakets zu dokumentieren.

## Dokumentation

- [Architektur](docs/architecture.md)
- [Lokalisierungsinventar](docs/l10n-inventory.md)
- [Manuelle Abnahme](docs/manual-acceptance.md)
- [Handbuch](docs/manual/HANDBUCH.md)
- [Store-Readiness und Umbenennungsmatrix](docs/store-readiness.md)
- [Standalone-Manifest](docs/standalone-manifest.md)
- [Release Evidence – Qualitätsnachweise](docs/release-evidence.md)
- [Roadmap](ROADMAP.md)
- [Changelog](CHANGELOG.md)
- [Arbeitsregeln](AGENTS.md)

## Support und Fehlerberichte

Fragen und Fehler bitte als [GitHub-Issue](https://github.com/Filzmann/nextcloud-flzrooms/issues) melden. Sicherheitslücken siehe [SECURITY.md](SECURITY.md). Mitwirkung siehe [CONTRIBUTING.md](CONTRIBUTING.md).

## Entwicklungsphilosophie

> „Gute Software darf langweilig sein.“ – „Good software is allowed to be boring.“

Bewährte Bedienabläufe bleiben erhalten; sichtbare Änderungen brauchen einen konkreten Nutzen. Die Verarbeitung in der App folgt nachvollziehbaren, regelbasierten Abläufen — es gibt keine KI- oder ML-Komponente zur Laufzeit. Die Entwicklung des Quellcodes erfolgt KI-gestützt (Mistral Vibe) mit menschlicher Prüfung und Freigabe jedes Schritts; Beitragen sind in [CONTRIBUTING.md](CONTRIBUTING.md) eingeordnet.

## Lizenz

[AGPL-3.0](LICENSE) — Open Source von Filzmann Software, mehr unter https://simonbeyer.de/filzmann/
