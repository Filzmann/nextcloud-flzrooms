# Changelog

## Unreleased

- PermissionChangeHandler: `RoomPermissionChangeHandler` (Detailed-Vertrag) registriert flzrooms am `right-change`-Event der flz_permission_matrix; Grant/Revoke bildet die Gruppe über `RoomPermissionPolicyService::setGroupAssigned()` auf die Organigrammrolle ab und schreibt die native Rechtezuordnung (`permission_role_assignments_v1`). DPO-/Admin-Zeilen bleiben read-only. Test: `tests/RoomPermissionChangeHandlerTest.php`; PHP-/JS-Suiten grün, L10nCatalogContractTest OK.

- Graduelle Berechtigungen auch in der Laufzeit wirksam (2026-12-29, Simon): `booking.write-own`/`booking.delete-own` und `booking.intervene-foreign.write`/`booking.intervene-foreign.delete` sind eigene Runtime-Policy-Keys. `ApiController` prüft updateBooking gegen `canWriteBooking`, deleteBooking gegen `canDeleteBooking`; der Fremdeingriffs-Guard wertet die Operation aus (`write`/`delete`); die Monatsliste meldet `canDelete` getrennt von `canManage`. Migration `Version000005Date202612290001` kopiert gespeicherte Zuordnungen idempotent auf die neuen Schlüssel (Versions-Bump 0.13.7 → 0.13.8); DDEV-`occ upgrade` verifiziert. Tests: PermissionProviderTest (echte Schlüssel), RoomAccessServiceTest (write/delete unabhängig), ApiControllerExecutionTest, BookingMonthTest, RoomPermissionPolicyServiceTest; PHP-/JS-Suiten grün, L10nCatalogContractTest OK.

- - Graduelle Berechtigungen (2026-12-29, Simon): Buchungsrechte pro Operation getrennt — `booking.manage-own` als `.write` (anlegen/ändern/verschieben) und `.delete` (löschen), `booking.intervene-foreign` als `.write`/`.delete`. Runtime-Policy-Keys unverändert. Test: PermissionProviderTest (12 Zeilen inkl. Zuordnungsgleichheit), PHP-Suite grün.

- Rollenschlüssel-Nutzung an flz_organization gemeldet: Neuer optionaler Provider-Listener `lib/Listener/OrganizationRoleUsageQueryListener.php` beantwortet das öffentliche `OrganizationRoleUsageQueryEvent` (V1) mit allen verwendeten Rollenschlüsseln (`RoomPermissionPolicyService::allUsedRoleKeys()`, Rechtezuordnungen inkl. Defaults). Unbedingte Registrierung in `Application::register` neben dem bestehenden IntegrationCapabilityQueryListener (kein `class_exists`-Guard — Boot-Reihenfolge; Standalone: Event wird nie dispatcht, instanceof-Prüfung im Listener). Damit sperrt flz_organization die Bearbeitung verwendeter Rollenschlüssel. Test: `tests/OrganizationRoleUsageQueryListenerTest.php`; PHP-Suite grün.

## 0.13.7 (2026-12-20)

- Store-Release 0.13.7 LIVE: Kandidat `nc35-rc20261220-01` aus Merge-Commit 31dbc77
  gebaut (Gate exit 0, SHA-256 `d27d3c21…`), in DDEV signiert
  (`flzrooms-store-nc35-rc20261220-01-signed.tar.gz`, SHA-256 `a676aca2…`, 184
  unpräfixierte Hash-Einträge, sha512-Signatur verifiziert), GitHub-Release v0.13.7
  mit signiertem Asset (HTTP 200), Store-Release-POST **HTTP 201** am 2026-12-20;
  Store-Seite listet 0.13.7 (apps.json-CDN puffert bis zu 4 h).

- Public Repository Readiness (2026-12-20): Englisches README als internationaler
  Einstieg mit verlinkter deutscher Fassung (`README.de.md`); CONTRIBUTING.md,
  SECURITY.md und Issue-Templates ergänzt; `info.xml`-Store-Texte (de/en) auf
  nachweisbare technische Eigenschaften umgestellt (keine pauschalen
  DSGVO-/Rechtsversprechen); Standalone-Fallback-Dokumentation in AGENTS.md,
  `docs/architecture.md`, `docs/manual-acceptance.md` und
  `docs/standalone-manifest.md` synchronisiert; ROADMAP gekürzt. Neue Gates/Tests:
  `tests/check-markdown-links.sh` (inkl. Scan auf absolute Home-Pfade),
  `tests/Ui/AssetReferenceContractTest.php` (37 Asset-Referenzen),
  `tests/Service/RoomAdminLayoutBackupRestoreTest.php`,
  `tests/http-smoke-admin-access.sh`, l10n-`node --check`-Gate in
  `tests/run-js.mjs`; l10n-JS-Parsefehler in en/en_GB/de/de_DE behoben.
  Review (2026-12-20) mit Fixes abgeschlossen; PHP-/JS-Suiten und Linkcheck grün.

- FR-02 Teil 4 (2026-12-20): Öffentlicher V1-Handshake vollständig — neue `lib/PublicApi/V1/Contract.php` (APP_ID/VERSION `1.0`/`supports()`), `ProductFamilyCapability` deklariert additiv `version = Contract::VERSION`; bestehende Vertragskonstanten (`CONTRACT_VERSION`) an `Contract::VERSION` gekoppelt. Test: `tests/Contract/ProductFamilyCapabilityV1ContractTest.php` (Handshake, Version im Payload, exakte V1-Schlüsselmenge); PHP-Suite grün.

- DC-01 Demo-Content: in 0.13.6 veröffentlicht (Commit 27f643a, siehe Abschnitt
  0.13.6). Die parallel lokal entwickelte Implementierung (3eb7f9e) wurde beim
  Merge verworfen — Entscheidung Simon 2026-12-20: „Origin gewinnt“.

## 0.13.6 (2026-12-20)

- Store-Release 0.13.6 (signiertes Kandidatenarchiv, GitHub-Release v0.13.6,
  publiziert 2026-12-20; Store-Seite listet 0.13.6). PATCH-Bump, keine breaking
  changes (ADR 0005). Inhalt seit 0.13.5:
- DC-01 Demo-Pack (27f643a, TDD): Admin-Install/Cleanup, `occ flzrooms:demo:seed` /
  `flzrooms:demo:cleanup`, DPO-Event-Listener; Fix (9ed5b00): `IAppConfig::deleteKey`
  statt nichtexistentem `deleteValue` im Demo-Cleanup.
- CSV-Export (7d11ae8): Formel-Neutralisierung und leeres Escape-Zeichen (SEC-02/03)
  in `lib/Service/BookingService.php`.
- Handbuch/Screenshots (41caa97, 6693de5): ausführliche Handbücher mit Screenshots
  synthetischer Demo-Daten, Admin-Teil inkl. Querverweisen.
- JS-Coverage (8deaef7): `room-settings.js` Laufzeit-Verhalten abgedeckt;
  `js/shared` aus Coverage ausgeschlossen.
- Raumverwaltung, Rechtematrix, Aufbewahrung und temporäre Adminfreigaben sind
  in der Oberfläche unter **Administration → Filzmann Rooms** gebündelt
  (nativer Nextcloud-Adminabschnitt, nur native Admins; Datenschutz-Einstellungen
  zusätzlich mit Datenschutzberechtigung).
- Der Raumkalender lässt sich mit dem Mausrad vertikal scrollen, auch wenn der
  Zeiger über der Monatsmatrix steht.
- Hinweis: Der 0.13.6-Bump-Commit (388c414) änderte nur `appinfo/info.xml`;
  dieser CHANGELOG-Eintrag wurde 2026-12-20 retroaktiv ergänzt.

## 0.13.5 (2026-12-08)

- Store-Release 0.13.5: Versions-Bump, weil der Store bestehende Versionen nicht überschreibt (Kandidat nc35-rc20261208-02 wurde als 0.13.4 mit HTTP 200 abgelehnt). Inhalt: alle seit 0.13.4 unreleased Änderungen (siehe bisheriger Unreleased-Abschnitt). Kandidat nc35-rc20261208-03, signiert, Store-Upload HTTP 201.


- Store 2026-12-08: Kandidat `nc35-rc20261208-02` aus HEAD `3d78d9f` gebaut (Gate exit 0, SHA-256 `23a60175…a16e`) und in DDEV signiert + sha512-verifiziert inkl. Negativtest — `dist/flzrooms-store-nc35-rc20261208-02-signed.tar.gz` (SHA-256 `a333a51a…71a0c`, 203 Dateien; Zertifikat PR #1507, crt-SHA-256 `46d5371e…ccb8` gegen upstream master verifiziert, key↔cert-Pubkey-Match). Verbleibend: Registrierung + Store-Upload (Simon). Details in `docs/store-readiness.md`.

- Neuer öffentlicher Provider-Vertrag `PublicApi\V1\RoomCatalogQueryEvent` (V1, CONTRACT_VERSION 1.0) + `RoomCatalogQueryListener`: liefert Konsumenten (flzcalendar, flz_planer) den buchbaren Raumkatalog (id, name, sortOrder — sortiert, ohne Buchungsdaten); antwortet nur bei passender Vertragsversion und actorUid, sonst leere Liste. Buchungsrechte-Prüfung bleibt beim `RoomBookingRequestListener` autoritativ. Registriert in `Application`; Test `tests/Contract/RoomCatalogQueryContractTest.php` (Version, Sortierung, Drift, Doppel-respond, Fremd-Event); PHP-/JS-Suiten grün.

- Datenexport „Meine Buchungen" (Art. 20 DSGVO / EU Data Act, additiv): `GET /api/export/{json|csv}` liefert alle eigenen Buchungen als JSON/CSV-Download (nur angemeldete UID, serverseitig erzwungen; 403 ohne Session/Berechtigung, 400 bei ungültigem Format). `BookingRepository::findAllByUserUid` + `BookingService::export` + `ApiController::export`; TDD `tests/Controller/ApiControllerExportTest.php` (Red→Green, inkl. CSV-Escaping, Fremddaten-Ausschluss, Routen-Vertrag). PHP-/JS-Suiten grün; l10n-Kataloge (en/en_GB/de/de_DE + en.js/en_GB.js), `resources/privacy-processing.json` (`exports_and_reports`) und HANDBUCH aktualisiert.
- Store: Zertifikats-PR nextcloud/app-certificate-requests#1507 am 30.11.2026 gemerged; `flzrooms.crt` liegt im Registry (upstream master) und lokal in `~/.nextcloud/certificates/flzrooms.crt` (geprüft 07.12.2026) — nächster Store-Release signierbar.
- Neuer öffentlicher V1-Vertrag für Direktbuchung (Cross-App-Sonderlauf flzroom+flzcalendar, 2026-12-06): `PublicApi\V1\RoomBookingRequestEvent` (Vertragsversion 1.0) + `RoomBookingRequestListener` (registriert in `Application`). Serverseitige Rechte: Eigenbuchung nur mit `booking.manage-own`; Fremdbuchung nur mit `booking.intervene-foreign` UND autorisiertem Risikoscope (Guard). Antworten: `booked` (mit Buchungs-ID), `denied`, `conflict`, `invalid`, `unavailable`. Test: `tests/Contract/RoomBookingRequestContractTest.php`; PHP-/JS-Suiten grün; DDEV-E2E über flzcalendar verifiziert.
- Fix (fail-closed-Verhalten, 2026-12-06): `SecretariatForeignBookingInterventionGuard` referenzierte die bei der App-ID-Umbenennung entfallene Konstante `ScopeAuthorizationQueryEvent::FLZROOM_SECRETARIAT_FOREIGN_BOOKING_INTERVENTION`, die in der installierten Provider-Klasse (flz_data_protection) nicht mehr definiert ist — der Fremdeingriff blieb dadurch auch mit autorisiertem RiskScope de facto inaktiv. Korrigiert auf `FLZROOMS_SECRETARIAT_FOREIGN_BOOKING_INTERVENTION`; Test-Stub und Integrationstest synchronisiert. Neuer Contract-Drift-Test `tests/Contract/ScopeAuthorizationContractTest.php` stellt sicher, dass jede in `lib/` referenzierte Event-Konstante in der realen Provider-Klasse definiert ist. `php tests/run.php` + `node tests/run-js.mjs` grün. DDEV-E2E (NC 35.0.3.2, RiskScope Revision 1 authorized): Sekretariats-Fremdeingriff auf fremde Buchung HTTP 200; ohne Interventionsrecht HTTP 403.
- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in name/summary/description; website/bugs-URL ergaenzt; l10n-Kataloge synchronisiert.
- Browser-Bundle `js/shared/` auf `flz_shared` 0.4.0 aktualisiert (inkl. `tabs.js`, `l10n.js`, `pdfjs-loader.js`; Lock-Datei entsprechend).
- Einstellungstab: `js/settings-tabs.js` nutzt statt eigener `SettingsTabs`-Klasse das gebündelte `shared.ui.Tabs` (`new shared.ui.Tabs({ root: document, hash: true })`); `templates/index.php` lädt `shared/tabs` an derselben Position vor dem Auto-Init. Verhalten identisch (Klick, ArrowLeft/Right/Home/End mit Fokus, aria-selected/tabindex, Panel-Umschaltung, Location-Hash-Initialwahl mit Vorrang vor dem serverseitig markierten Tab).
- `css/style.css`: tote Admin-Grant-Warnungs-Blöcke mit Fremdpräfixen (`.recr-`/`.bq-`/`.data-protection-admin-grant-warning` inkl. `summary`- und `__details`-Varianten) entfernt; das sichtbare Styling kommt aus `js/shared/overlay.js` (`.flz-shared-warn-trigger`/`.flz-shared-overlay`).

## 0.13.4 (2026-12-04)

- Store-Auftritt überarbeitet (beauftragt Simon, 04.12.2026): neues Filzmann-App-Icon (`img/app.svg`, Markenfarbe #245b78 mit Raum-Motiv), Markdown-Beschreibungen de/en in `appinfo/info.xml` mit Feature-Liste und dezentem Verweis auf https://simonbeyer.de/filzmann/ sowie drei Store-Screenshots (`<screenshot>`-URLs auf simonbeyer.de, lokale Kopien in `img/screenshots/`).

## 0.13.3 (2026-12-03)

- Processing-IDs im Katalog `resources/privacy-processing.json` schema-konform
  ohne App-Präfix/Punkt (`room_booking_management`,
  `secretariat_foreign_booking_intervention`, `temporary_admin_full_access`,
  `personal_admin_layout`); das Rebrand hatte `flzrooms.*` eingeführt, was das
  kanonische Muster `^[a-z][a-z0-9]*(?:_[a-z0-9]+)*$` (docs/contracts/
  privacy-processing-metadata.schema.json) verletzt und den zentralen
  Provider-Vertragstest im Parent brach. Die Risk-Scope-ID in flz_data_protection
  bleibt `flzrooms.secretariat_foreign_booking_intervention` (Scope-Verträge
  erlauben Punkte; `app_id.processing_id`-Konvention bleibt gewahrt).
- Handbuch-Screenshots gegen echte App-Ansichten ausgetauscht: Monatsübersicht
  Dezember 2026 mit Beispielbuchungen, Dialog `Raumbuchung bearbeiten` und
  Einstellungstab `Räume verwalten` (Raumliste, Berechtigungsmatrix,
  Aufbewahrungsprüfung). Alle Bilder wurden in der lokalen DDEV-Umgebung mit
  dem synthetischen Demo-Pack aufgenommen (`docs/manual/screenshots/`, Manifest
  in `screenshots.tsv`); das Handbuch referenziert jeden Eintrag.
- Standalone-Navigation: Registriert den eigenen Hauptnavigationseintrag zusätzlich, wenn
  die OrgSuite-Capability `menu_apps['flz']` meldet und `flzrooms` darin fehlt (Fallback gegen
  stilles Verschwinden aus dem Suite-Menü, z. B. nach App-ID-Umbenennungen). Vertrag:
  `orgsuite/docs/architecture.md`. Tests: `tests/StandaloneNavigationListenerTest.php` (Faelle a-g).

## 0.13.2 (2026-12-01)

- Provider-Missing-Guards: Fehlende oder zu alte optionale Provider-Apps
  (`flz_organization`, `flz_data_protection`, `flz_permission_matrix`, `orgsuite`)
  fuehren nicht mehr zu HTTP 500 ("Class not found"), sondern zu fail-closed
  Standalone-Verhalten. Store-Installation allein ist damit fehlerfrei nutzbar.

## 0.13.1 (2026-11-30)

- Stabile Version für den offiziellen Nextcloud App Store (Nachfolger von 0.13.1-rc.1).
- Store-Paket signiert (Zertifikat nextcloud/app-certificate-requests, appinfo/signature.json mit unpräfixierten Hash-Pfaden), reproduzierbarer Build.

## 0.13.0 (2026-11-28)

- Release für den offiziellen Nextcloud App Store: stabile Version 0.13.0
  (vorher 0.13.0-rc.2); Store-Artefakt rc3/rc4 über `scripts/build-app-store-candidate.sh`
  mit reproduzierbarem sha256 und Evidence geprüft.

## Unreleased

- ROOM-STORE-06 Release Evidence (29.11.2026): `docs/release-evidence.md` mit
  datensparsamem Nachweisindex abgeleitet aus bestehenden Tests und Harness-Regeln;
  alle Behauptungen mit konkreten Test-Commands/Dateien verknüpft: serverseitige
  Berechtigungen, Least Privilege, Privacy/Security by Design, Standalone-Betrieb,
  versionsbezogene Tests; Verweise zu https://simonbeyer.de/filzmann/ und
  https://simonbeyer.de/filzmann/qualitaet-sicherheit-nachweise/.

- ROOM-STORE-05 Zweisprachige Store-Dokumentation (29.11.2026): `info.xml` mit
  zweisprachiger Store-Beschreibung (`<description lang="de">` und `<description lang="en">`),
  validiert gegen Nextcloud-appstore-XSD (xmllint); README, Dokumentationsindex
  und About-/Info-Bereich konsistent auf Filzmann Rooms ausgerichtet.
  Dezenter Verweis auf https://simonbeyer.de/filzmann/ bleibt erhalten.

- ROOM-STORE-04 Rebranding (Freigabe Simon 29.11.2026, kontrollierter
  Breaking-Change-Lauf): App-ID `flzroom` -> `flzrooms`, Name „Filzmann
  Rooms“, PHP-Namespace `OCA\FlzRoom` -> `OCA\FlzRooms`, JS-Global
  `OCA.FlzRoom` -> `OCA.FlzRooms`, Routen `/apps/flzroom/` ->
  `/apps/flzrooms/`, l10n-Domain `flzroom` -> `flzrooms`, AppConfig-/Config-Keys
  `flzroom_*` -> `flzrooms_*`, occ-Kommando `flzroom:demo:seed` ->
  `flzrooms:demo:seed`, AdminSection/Admin-Name „Filzmann Rooms“.
  Kategorie-A-Vendor-Bundle (`vendor/flz-shared`, `js/shared`) mit
  `flz_shared/scripts/build-app-bundle.php` für `flzrooms`/`FlzRooms` neu
  erzeugt (neuer Autoloader-Suffix `FlzRoomsFlzShared3288cf9d068a2697`).
  Öffentliche Vertrags-IDs umbenannt (Freigabe Simon): Risk-Scope
  `flzrooms.secretariat_foreign_booking_intervention` (alt
  `flzroom.secretariat_foreign_booking_intervention`), Providerlabel
  `flzrooms:RoomAccessService` (alt `flzroom:RoomAccessService`),
  privacy-`processing_id`s `flzrooms.room_booking_management`,
  `flzrooms.secretariat_foreign_booking_intervention`,
  `flzrooms.temporary_admin_full_access`, `flzrooms.personal_admin_layout`.
  Fresh-Install/Reinstall ist der Weg; keine Datenmigration, DB-Tabellen
  `flz_room_*` bleiben als interne Identifier. Nicht umbenannt (Vertrag /
  eigener Schritt): CSS-/DOM-Präfix `flz-room-*`, Route-Name-Konsum in
  orgsuite, Repo-Name, DDEV-Mount. Tests: `php tests/run.php` Exit 0,
  `node tests/run-js.mjs` Exit 0.

- Suite-Navigationsfallback nach OrgSuite-Capability (GEMEINSAMER VERTRAG, 29.11.2026):
  Filzmann Rooms registriert eigenen Hauptnavigationseintrag, wenn OrgSuite
  nicht aktiv ODER `OCA\OrgSuite\Capability\SuiteMenuCapability` explizit
  `menu_enabled === false` meldet. Die Capability liefert
  `['orgsuite' => ['menu_enabled' => bool]]`. Abwärtskompatibel: Fehlende
  Capability-Klasse (alte OrgSuite-Version) erzeugt keinen eigenen Eintrag bei
  aktivierter OrgSuite. TDD-Nachweis: `tests/StandaloneNavigationListenerTest.php`
  (4 Zustände: orgsuite disabled -> own entry, orgsuite enabled + menu_enabled=true ->
  NO own entry, orgsuite enabled + menu_enabled=false -> own entry, orgsuite
  enabled + capability absent -> NO own entry).

- Standalone-Permissions-Fallback ohne `flz_organization` (Freigabe Simon
  29.11.2026, ROOM-STORE-03 Abschnitt 5): Ohne gueltigem
  Organization-Snapshot entscheidet die native Nextcloud-App-Aktivierung
  pro Gruppe (`IAppManager::isEnabledForUser('flzrooms', $sessionUser)`)
  serverseitig in `RoomAccessService` ueber die Nutzungsrechte Raumplan
  lesen, eigene Buchungen verwalten und freie Buchungstitel lesen.
  Raumverwaltung ohne Organization bleibt nativen Nextcloud-Admins
  vorbehalten; Fremdeingriff, Rechtematrix, Retention und Admin-Vollzugriff
  ohne Organization bleiben deny / fail-closed. Mit gueltigem
  Organization-Snapshot ist die bestehende Rollenlogik unveraendert.
  TDD-Nachweis: `tests/Service/RoomAccessStandaloneFallbackTest.php`.

- ROOM-L10N (ZM-06-Freigabe 28.11.2026): Wochentags- und Datumsnamen der
  Monatsmatrix sowie Datumsformatierung im Admin-Overlay folgen der
  Nextcloud-Nutzerlocale (`OC.getLocale()` + `Intl.DateTimeFormat`) statt
  hartkodiertem Deutsch; sichtbare Texte waren bereits vollständig über
  l10n mit en/en_GB-Katalogen lokalisiert.

- „Erste Schritte“-Karte im Adminbereich: Solange kein Raum existiert, weist eine
  Hinweis-Karte auf die Erstinbetriebnahme hin (ersten Raum anlegen,
  Standard-Rechtezuordnung über die Organigrammrollen, temporäre Admin-Freigabe
  im Tab „Einstellungen“). Die Karte verschwindet automatisch, sobald mindestens
  ein Raum geladen ist, ist rein informativ und erteilt keine Rechte.

- Lifecycle des persönlichen Admin-Layouts (`admin_dashboard_layout`):
  Self-Reset nur durch den Kontoinhaber (`DELETE /api/admin/layout`,
  CSRF-geschützt), Löschung bei Kontolöschung (`UserDeletedEvent`) und bei
  App-Deinstallation (Uninstall-Repair-Step `UninstallLayoutCleanup`).

- L10N-Migration (ZM-06): sichtbare Texte über Nextcloud-l10n (deutsche Quelltexte, Kataloge `l10n/en.*` + `l10n/en_GB.*`), inkl. `tests/Ui/L10nCatalogContractTest.php` und `docs/l10n-inventory.md`.

- Die Datenschutzrolle kann die Retention für Fremdeingriffe ändern: Audit
  standardmäßig ein Jahr (30 bis 1095 Tage oder ein bis drei Kalenderjahre),
  dauerhaft fehlgeschlagene Benachrichtigungen standardmäßig 30 Tage (ein bis
  365 Tage). Neue Revisionen gelten auch für bestehende Datensätze; verkürzte
  Fristen können beim nächsten Joblauf früher löschen. Erfolgreiche Queuezeilen
  werden sofort entfernt. DPO-Zugriff, ungültige und veraltete Revisionen,
  Verlängerung und Verkürzung wurden isoliert mit synthetischen Daten geprüft.
- `InterventionNotificationJob` zusätzlich dauerhaft in `appinfo/info.xml`
  registriert. Damit wird er auch bei App-Upgrades erkannt, wenn die bereits
  gelaufene Migration nicht erneut ausgeführt wird; die Migration bleibt
  idempotent. Ein isolierter SQLite-Lauf prüft Fresh Install, den früheren
  Upgradefehler ohne Metadatendeklaration (Red), die behobene Deklaration
  (Green) und wiederholte Upgrades mit genau einer Registrierung. Der Test
  behauptet keinen zeitlichen TDD-Nachweis für die ursprüngliche Änderung.
- Den absoluten Nextcloud-Link in der nativen Eingriffsbenachrichtigung über
  `IURLGenerator` erzeugt. Der echte Nextcloud-34-Notifier hatte den zuvor
  relativen Link abgewiesen; der Integrationstest reproduzierte den Fehler
  rot und ist mit dem nativen URL-Generator grün.
- Eine isolierte Nextcloud-34-Laufzeit mit ausschließlich synthetischen
  Testkonten prüfte Fremdeingriff und verweigerte Fälle, Auditbeschränkung auf
  Datenschutzbeauftragte, native Benachrichtigung samt Rendering, Joblauf,
  idempotente Wiederholung sowie konfigurierbare Löschung nach Audit- und
  Fehlerfristen. Die synthetische Scope-Fixture war ausdrücklich keine echte
  Datenschutzbestätigung; Klon und Testdaten wurden anschließend entfernt.
- Die lokale DDEV-Prüfung bestätigt jetzt eine gültige Organisationsdefinition
  aus `flz_organization` sowie gültigen Raumrollen- und Berechtigungskatalog.
  Eine echte DPO-Entscheidung für die Risikoskop-Freigabe liegt nicht vor und
  wurde durch die isolierte Testfixture nicht ersetzt.

- Neue Charakterisierungstests unter `tests/js/runtime-behavior-tests.mjs`
  prüfen das bestehende Verhalten von `js/admin-access.js`, `js/admin.js`,
  `js/main.js`, `js/retention-policy.js` und `js/room-management-settings.js`
  mit positiven und negativen Assertions (gerendertes DOM, Request-Payloads,
  Fehler- und Leerzustände); das Parent-Gate `scripts/check-js-runtime-coverage`
  für flzrooms ist damit grün.
- Die Kategorie-A- und Einstellungstests ordnen ausgeführte JavaScript-Dateien
  über ihre absoluten Quellpfade zuverlässig der Coverage zu.
- Gemeinsame Browser-Primitives als reproduzierbares, app-lokal isoliertes
  Kategorie-A-Bundle unter `window.OCA.FlzRooms.Shared` eingebunden. Modelle,
  Repository und API-/UI-Basis laden keine privaten LocalBase-Kategorie-A-
  Assets oder Dateien aus einem benachbarten Quellrepository mehr; der
  getrennte Kategorie-B-Dashboardvertrag bleibt unverändert.
- V2-DELETE-Provider gemeinsam mit dem Datenschutz-Center isoliert auf
  Nextcloud 34.0.2 und PostgreSQL 16 abgenommen: Fresh Install, Reinstall,
  Provider-Discovery, technische Fail-closed-Aktivierung, echte Löschung,
  Holds, Job-Wiederanlauf und Idempotenz, Nebenläufigkeit, Rollback vor Commit
  und Restore-Quarantäne sind grün. Ein historischer Upgradepfad wird mangels
  autoritativem früheren V2-Runtime-Snapshot nicht behauptet; der kanonische
  Entwicklungs-Reinstall ist nachgewiesen.
- Organigrammrollen und Raumplaner-Berechtigungen getrennt: DPO-geschützte,
  zugängliche Rechtematrix mit fünf Einzelrechten statt freier Gruppen-IDs,
  serverseitig gegen den öffentlichen Organisations-Snapshot von flz_organization
  validiert. Die Standardrechte bilden alle bestätigten Rollen einschließlich
  AS-/ASN-Ausschluss, begründeten Fremdeingriff, DPO-Steuerung und getrennten
  Admin-Vollzugriff ab; Provider- und Konfigurationsfehler wirken fail-closed.
- Feiertage werden ausschließlich aus dem öffentlichen V1-Snapshot von
  `flz_organization` projiziert. Fehlende, deaktivierte, inkompatible,
  unbrauchbare oder ausgefallene Provider erzeugen keine behaupteten
  Feiertage und keinen LocalBase-Fallback; Providerfehler bleiben mit
  datensparsamem Kontext diagnostizierbar.
- Die lazy V1-Registrierung des read-only Retentionproviders verwendet wieder
  den vollständigen Namespace des öffentlichen Datenschutzvertrags.
- Rollenübergreifende Fremdeingriffe werden in Oberfläche, Benachrichtigung
  und Datenschutz-Auskunft neutral bezeichnet; Verzeichnisfehler der
  serverseitigen Rechteprüfung bleiben fail-closed und datensparsam
  diagnostizierbar.
- Raumstammdaten sind über eine buchungsdatenfreie API für native Admins und
  standardmäßig das Sekretariat verwaltbar. Nichtadministrative Berechtigte
  nutzen dafür den App-Tab `Einstellungen`; fachlicher Vollzugriff auf fremde
  Buchungen bleibt an die zeitlich begrenzte Adminfreigabe gebunden.
- Nextcloud 35.0.1 durch Fresh Install, Upgrade 34→35 sowie Provider-,
  Berechtigungs-, Runtime-, UI-/API- und Asset-Smokes nachgewiesen und den
  unterstützten Bereich auf die lückenlosen Hauptversionen 33 bis 35
  erweitert. Der Permission-Provider-Listener erfüllt nun Nextclouds
  öffentlichen `IEventListener`-Vertrag. Die Vorschau dauerhaft
  fehlgeschlagener Zustellungen verwendet den gültigen Retention-Trigger
  `COMPLETED_AT`; Berechnung ab `failedAt`, 30-Tage-Frist und reine
  `REVIEW`-Semantik bleiben unverändert. Nextcloud 36 bleibt ungeprüft.
- Fail-closed Consumer-Guard für den neutralen öffentlichen V1-Risikoscope
  des Datenschutz-Centers ergänzt. Er verlangt für den künftigen
  organisatorischen Fremdeingriff zugleich Fachrolle, fremde Zielbuchung und eine
  kompatible aktive Scope-Freigabe, erhält keine kundenlokalen Policydetails
  und hält kundenlokale Policydetails aus der Fachapp heraus.
- Begründete Fremdeingriffe durch zugewiesene Organigrammrollen vollständig angebunden:
  10–500 Zeichen Pflichtbegründung, atomare Buchungsänderung mit append-only
  Audit und persistenter Nextcloud-Benachrichtigungsqueue, Wiederholungen nach
  5 Minuten, 1 Stunde und 24 Stunden sowie feste Löschung des Audits nach 12
  Monaten und dauerhaft fehlgeschlagener Queueeinträge nach 30 Tagen.
- Eingriffsaudit auf `Datenschutzbeauftragte` begrenzt und Processing-Katalog,
  PersonalDataProvider, PermissionProvider sowie Retention-Vorschau um die
  neuen Datenklassen ergänzt; kundenlokale Vereinbarungen oder BR-Gruppen
  werden nicht hardcodiert.
- Raumplan, eigene Buchungen und freie Buchungstitel serverseitig über
  getrennte App-Rechte an semantische Organigrammrollen gebunden; eine leere
  oder ungültige Zuordnung sperrt reguläre Zugriffe.
- Retention-Dry-Run vom LocalBase-Pilot auf den öffentlichen
  V1-Providervertrag des Datenschutz-Centers migriert; globale Vorschauen sind
  paginiert, datenminimiert und weiterhin strikt `REVIEW`-only.
- Fristen für Raumbuchungen und Adminfreigabehistorien ausschließlich für
  `Datenschutzbeauftragte` gemeinsam versioniert, mit Wirksamkeitszeitpunkt,
  optimistischer Revision und jährlichem Review geführt; die Vorschau wertet
  vorhandene Datensätze vom ursprünglichen Ende mit der aktuellen Version neu
  aus und bietet weiterhin keinen Ausführungspfad.
- Temporären fachlichen Admin-Vollzugriff auf höchstens 24 Stunden begrenzt:
  Nur `Datenschutzbeauftragte` dürfen aktuelle Nextcloud-Administrationskonten
  in der Hauptoberfläche freigeben oder widerrufen; native Administration
  allein bleibt ohne Freigabe- und Historienzugriff.
- App-eigenen Processing-Metadatenkatalog für Raumbuchungen,
  Adminfreigabehistorie und persönliche Adminanordnung sowie dessen optionalen
  öffentlichen V1-Provider ergänzt; offene Datenschutzentscheidungen bleiben
  sichtbar und lösen keine automatische Maßnahme aus.
- Tatsächlich gespeicherte persönliche Adminanordnungen subjectgebunden in die
  Art.-15-Auskunft aufgenommen; fremde und bloße Standardwerte bleiben außen vor.
- Nextcloud 33.0.7 bis 34.0.2 durch Fresh Install und Upgrade 33→34 mit
  App-Suiten, DI-/Registrierungs-, API-, Rechte-, HTTPS-, Asset- und UI-Smokes unterstützt.
- Dokumentations- und Steuerungsstruktur vereinheitlicht.

## 0.13.5 (2026-12-08)

- Store-Release 0.13.5: Versions-Bump, weil der Store bestehende Versionen nicht überschreibt (Kandidat nc35-rc20261208-02 wurde als 0.13.4 mit HTTP 200 abgelehnt). Inhalt: alle seit 0.13.4 unreleased Änderungen (siehe bisheriger Unreleased-Abschnitt). Kandidat nc35-rc20261208-03, signiert, Store-Upload HTTP 201.


- Store 2026-12-08: Kandidat `nc35-rc20261208-02` aus HEAD `3d78d9f` gebaut (Gate exit 0, SHA-256 `23a60175…a16e`) und in DDEV signiert + sha512-verifiziert inkl. Negativtest — `dist/flzrooms-store-nc35-rc20261208-02-signed.tar.gz` (SHA-256 `a333a51a…71a0c`, 203 Dateien; Zertifikat PR #1507, crt-SHA-256 `46d5371e…ccb8` gegen upstream master verifiziert, key↔cert-Pubkey-Match). Verbleibend: Registrierung + Store-Upload (Simon). Details in `docs/store-readiness.md`.

- Neuer öffentlicher Provider-Vertrag `PublicApi\V1\RoomCatalogQueryEvent` (V1, CONTRACT_VERSION 1.0) + `RoomCatalogQueryListener`: liefert Konsumenten (flzcalendar, flz_planer) den buchbaren Raumkatalog (id, name, sortOrder — sortiert, ohne Buchungsdaten); antwortet nur bei passender Vertragsversion und actorUid, sonst leere Liste. Buchungsrechte-Prüfung bleibt beim `RoomBookingRequestListener` autoritativ. Registriert in `Application`; Test `tests/Contract/RoomCatalogQueryContractTest.php` (Version, Sortierung, Drift, Doppel-respond, Fremd-Event); PHP-/JS-Suiten grün.

- Datenexport „Meine Buchungen" (Art. 20 DSGVO / EU Data Act, additiv): `GET /api/export/{json|csv}` liefert alle eigenen Buchungen als JSON/CSV-Download (nur angemeldete UID, serverseitig erzwungen; 403 ohne Session/Berechtigung, 400 bei ungültigem Format). `BookingRepository::findAllByUserUid` + `BookingService::export` + `ApiController::export`; TDD `tests/Controller/ApiControllerExportTest.php` (Red→Green, inkl. CSV-Escaping, Fremddaten-Ausschluss, Routen-Vertrag). PHP-/JS-Suiten grün; l10n-Kataloge (en/en_GB/de/de_DE + en.js/en_GB.js), `resources/privacy-processing.json` (`exports_and_reports`) und HANDBUCH aktualisiert.
- Store: Zertifikats-PR nextcloud/app-certificate-requests#1507 am 30.11.2026 gemerged; `flzrooms.crt` liegt im Registry (upstream master) und lokal in `~/.nextcloud/certificates/flzrooms.crt` (geprüft 07.12.2026) — nächster Store-Release signierbar.
- Neuer öffentlicher V1-Vertrag für Direktbuchung (Cross-App-Sonderlauf flzroom+flzcalendar, 2026-12-06): `PublicApi\V1\RoomBookingRequestEvent` (Vertragsversion 1.0) + `RoomBookingRequestListener` (registriert in `Application`). Serverseitige Rechte: Eigenbuchung nur mit `booking.manage-own`; Fremdbuchung nur mit `booking.intervene-foreign` UND autorisiertem Risikoscope (Guard). Antworten: `booked` (mit Buchungs-ID), `denied`, `conflict`, `invalid`, `unavailable`. Test: `tests/Contract/RoomBookingRequestContractTest.php`; PHP-/JS-Suiten grün; DDEV-E2E über flzcalendar verifiziert.
- Fix (fail-closed-Verhalten, 2026-12-06): `SecretariatForeignBookingInterventionGuard` referenzierte die bei der App-ID-Umbenennung entfallene Konstante `ScopeAuthorizationQueryEvent::FLZROOM_SECRETARIAT_FOREIGN_BOOKING_INTERVENTION`, die in der installierten Provider-Klasse (flz_data_protection) nicht mehr definiert ist — der Fremdeingriff blieb dadurch auch mit autorisiertem RiskScope de facto inaktiv. Korrigiert auf `FLZROOMS_SECRETARIAT_FOREIGN_BOOKING_INTERVENTION`; Test-Stub und Integrationstest synchronisiert. Neuer Contract-Drift-Test `tests/Contract/ScopeAuthorizationContractTest.php` stellt sicher, dass jede in `lib/` referenzierte Event-Konstante in der realen Provider-Klasse definiert ist. `php tests/run.php` + `node tests/run-js.mjs` grün. DDEV-E2E (NC 35.0.3.2, RiskScope Revision 1 authorized): Sekretariats-Fremdeingriff auf fremde Buchung HTTP 200; ohne Interventionsrecht HTTP 403.
- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in name/summary/description; website/bugs-URL ergaenzt; l10n-Kataloge synchronisiert.
- Browser-Bundle `js/shared/` auf `flz_shared` 0.4.0 aktualisiert (inkl. `tabs.js`, `l10n.js`, `pdfjs-loader.js`; Lock-Datei entsprechend).
- Einstellungstab: `js/settings-tabs.js` nutzt statt eigener `SettingsTabs`-Klasse das gebündelte `shared.ui.Tabs` (`new shared.ui.Tabs({ root: document, hash: true })`); `templates/index.php` lädt `shared/tabs` an derselben Position vor dem Auto-Init. Verhalten identisch (Klick, ArrowLeft/Right/Home/End mit Fokus, aria-selected/tabindex, Panel-Umschaltung, Location-Hash-Initialwahl mit Vorrang vor dem serverseitig markierten Tab).
- `css/style.css`: tote Admin-Grant-Warnungs-Blöcke mit Fremdpräfixen (`.recr-`/`.bq-`/`.data-protection-admin-grant-warning` inkl. `summary`- und `__details`-Varianten) entfernt; das sichtbare Styling kommt aus `js/shared/overlay.js` (`.flz-shared-warn-trigger`/`.flz-shared-overlay`).

## 0.13.4 (2026-12-04)

- Store-Auftritt überarbeitet (beauftragt Simon, 04.12.2026): neues Filzmann-App-Icon (`img/app.svg`, Markenfarbe #245b78 mit Raum-Motiv), Markdown-Beschreibungen de/en in `appinfo/info.xml` mit Feature-Liste und dezentem Verweis auf https://simonbeyer.de/filzmann/ sowie drei Store-Screenshots (`<screenshot>`-URLs auf simonbeyer.de, lokale Kopien in `img/screenshots/`).

## 0.13.3 (2026-12-03)

- Processing-IDs im Katalog `resources/privacy-processing.json` schema-konform
  ohne App-Präfix/Punkt (`room_booking_management`,
  `secretariat_foreign_booking_intervention`, `temporary_admin_full_access`,
  `personal_admin_layout`); das Rebrand hatte `flzrooms.*` eingeführt, was das
  kanonische Muster `^[a-z][a-z0-9]*(?:_[a-z0-9]+)*$` (docs/contracts/
  privacy-processing-metadata.schema.json) verletzt und den zentralen
  Provider-Vertragstest im Parent brach. Die Risk-Scope-ID in flz_data_protection
  bleibt `flzrooms.secretariat_foreign_booking_intervention` (Scope-Verträge
  erlauben Punkte; `app_id.processing_id`-Konvention bleibt gewahrt).
- Handbuch-Screenshots gegen echte App-Ansichten ausgetauscht: Monatsübersicht
  Dezember 2026 mit Beispielbuchungen, Dialog `Raumbuchung bearbeiten` und
  Einstellungstab `Räume verwalten` (Raumliste, Berechtigungsmatrix,
  Aufbewahrungsprüfung). Alle Bilder wurden in der lokalen DDEV-Umgebung mit
  dem synthetischen Demo-Pack aufgenommen (`docs/manual/screenshots/`, Manifest
  in `screenshots.tsv`); das Handbuch referenziert jeden Eintrag.
- Standalone-Navigation: Registriert den eigenen Hauptnavigationseintrag zusätzlich, wenn
  die OrgSuite-Capability `menu_apps['flz']` meldet und `flzrooms` darin fehlt (Fallback gegen
  stilles Verschwinden aus dem Suite-Menü, z. B. nach App-ID-Umbenennungen). Vertrag:
  `orgsuite/docs/architecture.md`. Tests: `tests/StandaloneNavigationListenerTest.php` (Faelle a-g).

## 0.13.2 (2026-12-01)

- Provider-Missing-Guards: Fehlende oder zu alte optionale Provider-Apps
  (`flz_organization`, `flz_data_protection`, `flz_permission_matrix`, `orgsuite`)
  fuehren nicht mehr zu HTTP 500 ("Class not found"), sondern zu fail-closed
  Standalone-Verhalten. Store-Installation allein ist damit fehlerfrei nutzbar.

## 0.13.1 (2026-11-30)

- Stabile Version für den offiziellen Nextcloud App Store (Nachfolger von 0.13.1-rc.1).
- Store-Paket signiert (Zertifikat nextcloud/app-certificate-requests, appinfo/signature.json mit unpräfixierten Hash-Pfaden), reproduzierbarer Build.

## 0.13.0 (2026-11-28)

- Release für den offiziellen Nextcloud App Store: stabile Version 0.13.0
  (vorher 0.13.0-rc.2); Store-Artefakt rc3/rc4 über `scripts/build-app-store-candidate.sh`
  mit reproduzierbarem sha256 und Evidence geprüft.

## 0.12.0-rc.1

- Subjectgebundene persönliche Datenauskunft für eigene Raumbuchungen mit Zweck, Zeitraum und Aufbewahrungshinweis ergänzt.
- Aufbewahrungsregel und ausschließlich lesende `REVIEW`-Vorschau im zugänglich klapp- und verschiebbaren Adminbereich ergänzt.
- Buchungszeiten im Frontend an der fachlichen Organisationszeitzone ausgerichtet.

## 0.11.0-rc.1

- Raumzeiten auf ein durchgängiges 5-Minuten-Raster ohne feste 06–21-Uhr-Grenze erweitert; Buchungen bleiben bis zur Produktentscheidung auf einen Kalendertag begrenzt.
- Buchungsfehler im aktiven Dialog sichtbar gemacht sowie Escape-Schließen und Fokusrückgabe abgesichert.
- Monatsnavigation und zweidimensional scrollbare Raummatrix für kleine Viewports stabilisiert.

## 0.9.0-rc.1

- Eigenständige Navigation ohne OrgSuite ergänzt.
- Raumverfügbarkeits- und Buchungsfähigkeiten über optionale LocalBase-Verträge veröffentlicht.
- Ungültige harte App-Abhängigkeiten aus den Nextcloud-Metadaten entfernt.

## 0.8.8-rc.1

- Eigener Nextcloud-Adminabschnitt für die ausschließlich appbezogene Raumverwaltung.
- Öffentliche Projekt-, Quellcode- und Fehlerkanäle ergänzt.

## 0.8.7-rc.1

- Erster reproduzierbarer Staging-Releasekandidat für Nextcloud 34 und PHP ab 8.3.
- Zeitachsenansicht für mehrere Räume und kollisionsfreie Buchungen.
- Titel und frei erweiterbare standardisierte Buchungszwecke.
- Authentifizierter DOM-, CSRF-, Anlege-, Kollisions- und Lösch-Smoke.
