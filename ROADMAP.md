# Roadmap – Filzmann Rooms

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben,
Freigabegates und stehende Entscheidungen. Der aktuelle Funktionsumfang
steht in `README.md`, erledigte Änderungen in `CHANGELOG.md` und geltende
Architektur in `docs/architecture.md`.

## Aktueller Fokus

- Release-Vorbereitung 0.13.7 (2026-12-20): Release-Basis ist `origin/main@d1c50fa` (Store-Release 0.13.6, Tag v0.13.6). DC-01-Doppelimplementierung entschieden 2026-12-20 (Simon): „Origin gewinnt“ — veröffentlichte Implementierung 27f643a bleibt authoritative, lokale 3eb7f9e wird beim Merge verworfen. Verbleibende Gates (freigabepflichtig): Merge auf Release-Branch, Kandidaten-Build, Signierung, GitHub-Release, Store-POST. Details: `docs/store-readiness.md` Abschnitt „Release-Vorbereitung 0.13.7“.
- Staging-Pass 2026-12-08 (DDEV, NC 35.0.3.2): `tests/http-smoke.sh` OK (Buchung, Rechte, Admin). Verbleibend: Fremdeingriff/Audit/Notifications nach echter DPO-Entscheidung, visuelle Abnahme.
- App-lokalen temporären Admin-Vollzugriff und seine rollenabhängige
  Freigabesteuerung auf Staging abnehmen — automatisiert ausführbar via
  `tests/http-smoke-admin-access.sh` (Grant → Fremdzugriff → Widerruf → deny,
  synthetische Daten; benötigt Staging-Zugangsdaten als `FLZR_*`-Env).
- Vollständige Ende-zu-Ende-Abnahme von Fremdeingriff, Audit und
  Benachrichtigung in einem konkreten Betrieb erst nach echter
  DPO-Entscheidung zum RiskScope und anschließend auf Staging mit den
  vorgesehenen Organisationsrollen durchführen. Eine echte
  Datenschutzbestätigung liegt derzeit nicht vor; die lokale synthetische
  Abnahme erteilt keine Freigabe für den Betrieb.
- Monatsansicht, Kollisionsschutz, eigene Buchungsrechte und administrative Raumverwaltung auf einem realitätsnahen Staging fachlich abnehmen.
- Löschbestätigung, Zeitraster, Wochenenden und die Feiertage der administrativ gewählten Organisationsregion sichtbar und barrierefrei prüfen.

## Offene Datenschutz- und Runtime-Nachweise

- Echte DPO-Bestätigung des RiskScope
  `flzrooms.secretariat_foreign_booking_intervention` für einen konkreten
  Realbetrieb. Die DDEV-Anlage vom 2026-12-06 (Revision 1, `authorized`) ist
  ein Entwicklungsnachweis, kein Betriebsentscheid.
- Backup- und Restore-Verhalten des `IUserConfig`-Werts
  `admin_dashboard_layout` klären.

## Geplante Erweiterungen

- Persönliche Einstellungen erhalten erst bei einem konkreten dauerhaften Nutzerwert einen eigenen App-Tab.
- Optionale Direktbuchungen aus Kalender oder Assistenzplanung können nach einem konkreten Anwendungsfall ergänzt werden; der manuelle Standalone-Betrieb bleibt erhalten.
- Änderungswünsche zu fremden Buchungen werden vorerst weiterhin direkt
  außerhalb der App zwischen den Beteiligten abgestimmt. Das Sekretariat darf
  den abgestimmten Eingriff über den implementierten begründeten und
  auditierten Pfad in der App ausführen; dies ist kein In-App-Anfrageworkflow.
  Ein späterer
  Anfrageworkflow wird erst bei einem konkreten Bedarf und nach einem eigenen
  Vertrag für Akteur*innen, Empfänger*innen, erforderliche Daten und
  Datenschutz, Zustände, Wiederholungen, Ablauf, Auditierung sowie
  serverseitige Autorisierung geprüft; eine Anfrage darf niemals automatisch
  die Buchung ändern.

## Vor der Umsetzung zu klären

- Test-only LocalBase-Test-Harness-Übergang (`tests/bootstrap.php`,
  `tests/run.php`) durch eine versionierte Dev-Abhängigkeit ersetzen.
- Fachlicher Auslöser, Zielraum, Zeitraum und Besitzer*in einer Direktbuchung.
- Serverseitige Rechte, Konfliktverhalten und Rückmeldung an die aufrufende App.
- Kleiner optionaler Integrationsvertrag ohne direkten Zugriff auf fremde Tabellen oder Assets.

## Stehende Entscheidungen

- **Store-ID und Rebrand (2026-11-29):** App-ID `flzrooms`, Name „Filzmann Rooms“; Store-Release 0.13.5 ist live im offiziellen Nextcloud App Store. Umbenennungsmatrix und Delivery-Nachweise: `docs/store-readiness.md`, `docs/store-delivery-evidence.md`, `CHANGELOG.md`.
- **Standalone-Fallback (2026-11-29):** Ohne gültigen `flz_organization`-Snapshot entscheidet die native Nextcloud-App-Aktivierung serverseitig über die Nutzungsrechte (lesen, eigene Buchungen verwalten, freie Titel lesen); Raumverwaltung, Fremdeingriff, Rechtematrix, Retention und Admin-Vollzugriff bleiben fail-closed. Details: `docs/standalone-manifest.md` Abschnitt 5.
- **Store-Listing als Dienstleistungs-Einstieg (2026-11-29):** Store-Listing bleibt gratis/AGPL; Monetarisierung erfolgt ausschließlich über Dienstleistungen (Einrichtung, Pflege, Support, individuelle Weiterentwicklung). Store-Beschreibung, README, Dokumentation und About-/Info-Bereich verweisen dezent auf https://simonbeyer.de/filzmann/ als zentrale Anlaufstelle. Der normale Buchungs-, Administrations- und Einstellungsablauf bleibt frei von produktübergreifender Werbung; es werden keine Telemetrie, Beacons oder Tracking-Mechanismen eingebaut.
- **Public Repository Readiness (2026-12-20):** flzrooms ist Referenzimplementierung des systemweiten Public-Repository-Readiness-Standards (Parent `docs/zukunftsplan.md`, Eintrag PRR-05): englisches README mit deutscher Fassung, Community-Dateien, Store-Metadaten ohne pauschale Rechtsversprechen, Hygiene-Gates (Linkcheck, Home-Pfad-Scan, l10n-Parse, Asset-Reference-Contract). Review 2026-12-20 abgeschlossen; Review-Evidence in `docs/release-evidence.md`.
