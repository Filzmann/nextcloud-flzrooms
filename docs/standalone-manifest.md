# Standalone-Abhängigkeitsmanifest (ROOM-STORE-03)

Stand: 29. November 2026. Erhoben nach ADR 0001
(Parent `docs/architecture-decisions/0001-shared-code-runtime-and-app-store.md`)
als alleinige kanonische Quelle für die Abhängigkeitsmanifestation von
`flzrooms`. Ziel: Filzmann Rooms muss mit allein seinem Store-Paket auf einer
sauberen Nextcloud-Installation vollständig nutzbar sein.

Verwendete Nachweis-Commands (alle im Repo-Root ausgeführt):
`find lib js templates tests -type f`, `grep -rn "LocalBase" lib appinfo templates js resources`,
`grep -rn "require\|include" lib appinfo templates`, `grep -rn "addScript\|addStyle" templates`,
`grep -rhoE "private const [A-Z_]+ = '[a-z_0-9]+'" lib`, `php tests/run.php` (Exit 0),
`node tests/run-js.mjs` (Exit 0).

## 1. Inventarisierung und Klassifikation nach ADR 0001

### (a) Eigene App-Klassen und -Assets (Kategorie: eigene App, PSR-4 `OCA\FlzRooms`)

| Bestandteil | Umfang | Nachweis |
| --- | --- | --- |
| PHP-Produktionsklassen `lib/` | 61 Dateien (AppInfo, BackgroundJob, Command, Controller ×8, Exception, Listener ×3, Migration ×4, Model ×2, Notification, Permission ×2, Privacy ×7, Repair, Repository ×6, Service ×15, Settings ×2) | `find lib -name '*.php' \| wc -l` = 61; PSR-4 via Nextcloud-App-Autoloader, `appinfo/info.xml` `<namespace>FlzRooms</namespace>` |
| Templates | `templates/index.php`, `templates/admin.php` | Asset-Ladung ausschließlich eigene App: `\OCP\Util::addScript/addStyle('flzrooms', …)` |
| Browser-Assets eigene App | 20 Dateien unter `js/` (ohne `js/shared/`), 2 CSS, 1 SVG | `find js -type f` = 26 gesamt, davon 6 gebündelt (siehe b) |
| Events/Registrierungen | `lib/AppInfo/Application.php`: 7 Event-Listener, Notifier, 2 Service-Aliases; 1 Background-Job, 1 Repair-Step, 1 Command, Admin-Settings in `appinfo/info.xml` | Kern-Events: `LoadAdditionalEntriesEvent`, `UserDeletedEvent`; Kategorie-B-Events siehe (c) |
| Routen | 24 eigene Routen in `appinfo/routes.php` | alle `/apps/flzrooms/...` |
| DB-Migrationen | 4 Migrationen, Tabellen `flz_room_rooms`, `flz_room_bookings`, `flz_room_admin_access`, `flz_room_booking_audit`, `flz_room_notify_queue`, `flz_room_retention_holds` | `lib/Migration/Version000001..000004` |
| Konfigurations-/Datenquellen | AppConfig: `flzrooms:retention-policy` (`retention_policy_history_v1`), `permission_role_assignments_v1`; IUserConfig: `admin_dashboard_layout`; eigene DB-Tabellen; `resources/privacy-processing.json` | `grep` der Config-Keys (siehe oben) |
| l10n | `l10n/en.*`, `l10n/en_GB.*` (129 Schlüssel, Gate via `tests/Ui/L10nCatalogContractTest.php`) | Tests grün |

### (b) Gebündelte Kategorie-A-Abhängigkeiten (app-lokal, namespace-isoliert, reproduzierbar)

| Bestandteil | Nachweis |
| --- | --- |
| PHP: `vendor/flz-shared/php/` — Klassen `ApiResponder`, `ModelApiTrait`, `AppLogger`, `DemoAccountProvisioningService` im Namespace `OCA\FlzRooms\Vendor\Filzmann\Shared` | `vendor/flz-shared/php/composer.json`: PSR-4-Präfix `OCA\\FlzRooms\\Vendor\\Filzmann\\Shared\\` auf `src/`, `autoloader-suffix: FlzRoomsFlzShared16c9528d0b813465`; erzeugter Autoloader unter `vendor/flz-shared/php/vendor/` liegt im Paket |
| Versionierung/Reproduzierbarkeit | `vendor/flz-shared/flz-shared.lock.json`: `filzmann/shared-runtime` 0.2.0, sha256 `ff892d12…a187d`; `js/shared/flz-shared.lock.json`: `@filzmann/shared-browser` 0.1.0, sha256 `1c402945…4d7` |
| Build-Mechanismus | zentrales, separat versioniertes Paket-Repo `flz_shared` (Parent-Workspace) mit `scripts/build-app-bundle.php` (erzeugt app-lokales Bundle mit App-ID/Namespace-Präfixing; Pakete `packages/php-runtime`, `packages/browser`) und `LICENSE` (AGPL-3.0-or-later) im Bundle |
| Einbindung | genau eine `require_once …/vendor/flz-shared/php/vendor/autoload.php` in `lib/AppInfo/Application.php:40` — der nach ADR 0001 zulässige einmalige Bootstrap des gebündelten Composer-Autoloaders; keine weiteren `require`/`include` in `lib/`, `appinfo/`, `templates/` |
| Browser: `js/shared/` (api-client, model, repository, ui, overlay + LICENSE + Lock) | globales `window.OCA.FlzRooms.Shared` (nicht `window.LocalBase`); Nachweis: `tests/js/category-a-bundle-smoke.mjs` (wirft bei `window.LocalBase`), `tests/CategoryABrowserBundleContractTest.php` (mustert `templates/admin.php` auf LocalBase-Assets) — beide grün |

### (c) Optionale Kategorie-B-Runtime-Apps (aktivierungs- und versionsgeprüft, fehlender Provider ist gültiger Standalone-Zustand)

| App | Vertrag | Konsum in flzrooms | Verhalten bei Fehlen |
| --- | --- | --- | --- |
| `flz_organization` | `OCA\FlzOrganization\PublicApi\V1` (Contract, OrganizationSnapshot, CalendarContext, HolidayCalendar) | `OrganizationRoleCatalogService`, `OrganizationCalendarContextService`, `OrganizationHolidayCalendarService` (guarded via `class_exists(Contract::class)` + Provider-Check; Status `MISSING`), `IntegrationCapabilityQueryListener` | Standalone-Fallback (Abschnitt 5.1, umgesetzt 29.11.2026): Nutzungsrechte (lesen, eigene Buchungen, Freititel) über native App-Aktivierung; Rollen-Catalog `MISSING`, keine Rechtezuordnung; Raumverwaltung nur native Admins; Feiertage: keine behauptet; Zeitzone: Fallback UTC — App bleibt funktionsfähig (kein Fatal) |
| `flz_permission_matrix` | `PublicApi\V1\RegisterPermissionProvidersEvent` | `RoomPermissionProviderListener` (lazy) | Listener feuert nicht; App funktionsfähig |
| `flz_data_protection` | `PublicApi\V1` Registry-Events (PersonalData, ProcessingMetadata, Retention V1, RetentionExecution V2) + `ScopeAuthorizationQueryEvent` | 5 lazy Listener in `lib/Privacy/*`, `RoomPermissionProviderListener`; `SecretariatForeignBookingInterventionGuard` konsumiert Risk-Scope `flzrooms.secretariat_foreign_booking_intervention` fail-closed | App funktionsfähig, Provider werden nicht instanziiert; Fremdeingriff ohne Provider = deny (fail-closed) |
| `orgsuite` | kein Code-Vertrag | nur `IAppManager::isEnabledForUser('orgsuite')` in `StandaloneNavigationListener` + Menühost `data-suite="flz"` in `templates/index.php` | eigene Navigation wird registriert; keine OrgSuite-Assets geladen |

Aktivierungs-/Versionierungsnachweis: `Contract::CONTRACT_VERSION` wird in
`OrganizationCalendarContextService`/`OrganizationRoleCatalogService` per
`class_exists` und Provider-Verfügbarkeit geprüft; der Guard prüft
`ScopeAuthorizationQueryEvent::CONTRACT_VERSION`. Testseitige Stubs liegen
unter `tests/stubs/FlzDataProtection/` und werden über die eine zentrale
Test-Übergangsstelle `tests/bootstrap.php` geladen.

### (d) Externe Nicht-App-Abhängigkeiten

- Nextcloud Core/OCP (PSR-4 über Core-Autoloader), PHP >= 8.3,
  Nextcloud min 33 / max 35 (`appinfo/info.xml` `<dependencies>`).
- Keine weiteren externen Dienste; kein SMTP, kein HTTP-Drittanbieter im Produktivcode.

## 2. Releaseblocker-Liste: direkte LocalBase-Bezüge

Grep-Nachweis: `grep -rn "LocalBase" lib appinfo templates js resources` ergibt
**keine Treffer im Produktivcode** (lib/, appinfo/, templates/, js/, resources
mit Ausnahme eines beschreibenden Textes). Treffer ausschließlich in Tests
und Test-Strings:

| Fundstelle | Art | Bewertung / Standalone-Alternative für ROOM-STORE-04 |
| --- | --- | --- |
| `tests/bootstrap.php:16` (`OCA\\LocalBase\\Tests\\` → Parent `test-harness/`) | test-only, eine zentrale Übergangsstelle | zulässig nach ADR 0001 Regel 4; bleibt test-only, nie im Releasearchiv. Alternative: versionierte Dev-Abhängigkeit (Vorschlag, nicht umgesetzt) |
| `tests/run.php:7` (`PhpTestRunner` aus Parent-Test-Harness) | test-only Runner | wie oben |
| `tests/CategoryABrowserBundleContractTest.php:64-85`, `tests/js/category-a-bundle-smoke.mjs:56-57` | Negativ-Assertions (verbieten LocalBase-Globals) | Belege, keine Blocker |
| `tests/Service/OrganizationHolidayCalendarServiceTest.php:199`, `OrganizationGroupCatalogServiceTest.php:135` | Assert-Texte | Belege, keine Blocker |
| `resources/privacy-processing.json` | beschreibender Katalogtext (ehemals „öffentlicher LocalBase-V1-Organisationssnapshot“) | rein textlich, kein Code-Bezug; **erledigt:** Formulierung auf `flz_organization` V1 umgestellt |

**Ergebnis: 0 direkte LocalBase-Klassen- und Assetbezüge im Produktivcode —
keine Releaseblocker aus LocalBase.**

## 3. Kategorie-B-Kernbezüge: Funktionsfähigkeit ohne Provider

- `flz_organization` (Rechte-Snapshot, Feiertage, fachliche Zeitzone): ohne
  Provider bleibt die App lauffähig; Lese-/Eigenbuchungsrechte/Freititel-Rechte
  erhält der Session-User über den Standalone-Fallback der nativen
  App-Aktivierung (`RoomAccessService::standaloneFallbackGranted`,
  `OrganizationRoleCatalogService` Status `MISSING`; Test
  `tests/Service/RoomAccessStandaloneFallbackTest.php`), Feiertage werden keine
  behauptet (`HolidayService` über leeren Snapshot), Zeitzone fällt auf UTC
  zurück (`OrganizationCalendarContextService`). Raumverwaltung, Fremdeingriff,
  Rechtematrix, Retention und Admin-Vollzugriff bleiben deny by default.
  **Entschieden 29.11.2026 (Simon):** keine app-eigene führende Rollenquelle;
  der native Aktivierungs-Fallback ist der dokumentierte Standalone-Zustand
  (Abschnitt 5.1).
- `flz_data_protection` (PersonalDataProvider / ProcessingMetadata /
  Retention): Registrierung erfolgt lazy über Registry-Events; ohne die App
  bleibt flzrooms vollständig funktionsfähig, es läuft keine automatische
  Löschung (`architecture.md`: „expliziter Standalone-Zustand“). Der
  Fremdeingriffs-Guard ist fail-closed. Code-Fundstellen siehe (c).

Keine kernfunktionale Hart-Abhängigkeit gefunden; beide Provider sind nach
App-AGENTS.md „deny by default, App bleibt funktionsfähig“.

## 4. Autoload-Status gegen ADR 0001

| Anforderung | Status | Fundstelle |
| --- | --- | --- |
| PSR-4 für `lib/` über Nextcloud-App-Autoloader | erfüllt | `appinfo/info.xml` namespace; keine manuellen Produktiv-Requires (`grep require` in lib/appinfo/templates: nur `Application.php:40`) |
| Genau ein reproduzierbar erzeugter app-lokaler Composer-Autoloader für gebündelte Kategorie A | erfüllt | `vendor/flz-shared/php/vendor/autoload.php`, Lock + Build-Skript `flz_shared/scripts/build-app-bundle.php` |
| Keine verteilten require-Ketten in Produktivcode | erfüllt | grep-Nachweis siehe oben |
| Zentraler Test-Bootstrap | erfüllt | `tests/bootstrap.php` (einmalig; inkl. der einen zulässigen test-only Übergangsstellen zu Parent-Test-Harness und Provider-Stubs) |
| App-lokale PHP-Tests grün | erfüllt | `php tests/run.php` Exit 0 (29.11.2026) |
| JS-Suite grün | erfüllt | `node tests/run-js.mjs` Exit 0 (29.11.2026) |

Keine fehlenden Punkte; keine Blocker/To-dos aus ADR 0001.

## 5. Entscheidungen und offene Punkte

1. Führende Standalone-Quelle für kernfunktionsrelevante Kategorie-B-Daten
   (Rollen-Snapshot, Feiertage, fachliche Zeitzone) ohne `flz_organization`:
   **Entschieden 29.11.2026 (Simon):** Ohne `flz_organization` gelten die
   Nextcloud-Standardeinstellungen; die zugeordnete Gruppe ist zuerst
   admin/alle, und die App kann über die standardmäßigen Nextcloud-App-
   Einstellungen für einzelne Gruppen abgeschaltet werden (native Aktivierung
   pro Gruppe, `IAppManager::isEnabledForUser`). Das genügt ohne Organization.
   **Standalone-Fallback-Verhalten (Zielzustand):** Das bisherige
   deny-by-default ohne Organization wird für die App-Nutzung (lesen +
   eigene Buchungen verwalten) durch die native Gruppen-Aktivierung ersetzt —
   `isEnabledForUser('flzrooms', $user)` entscheidet serverseitig, ob ein
   Nutzer die App lesen und eigene Buchungen verwalten darf (Default: alle /
   admin). Raumverwaltung bleibt nativen Nextcloud-Admins vorbehalten.
   Fremdeingriff, Rechtematrix, Organigramm-Rollen, Retention/Holds und der
   Risikoscope bleiben ohne Organization + `flz_data_protection` weiterhin
   deny (fail-closed). Detailliertere Einstellungen (Organigramm-Rollen,
   Berechtigung lesen/schreiben, Rechtematrix) sind mit `flz_organization`
   und der Datenschutzbeauftragten verfügbar. Rollen-Snapshot, Feiertage und
   fachliche Zeitzone ohne `flz_organization` bleiben unverändert
   deny by default / UTC / keine Feiertage. **Umgesetzt 29.11.2026:**
   Variante A — zentral in `RoomAccessService`: Ohne gueltigem
   Organization-Snapshot gewaehrt `IAppManager::isEnabledForUser('flzrooms',
   $sessionUser)` serverseitig die Nutzungsrechte `ROOM_READ`,
   `BOOKING_MANAGE_OWN` und `BOOKING_TITLE_READ`; `canManageRooms()` bleibt
   ohne gueltigen Snapshot auf native Nextcloud-Admins (`isAdmin`)
   beschraenkt; Fremdeingriff, Rechtematrix, Retention und Admin-Vollzugriff
   ohne Organization bleiben deny / fail-closed. Mit gueltigem Snapshot ist
   die bestehende Rollenlogik unveraendert. Nachweis:
   `tests/Service/RoomAccessStandaloneFallbackTest.php`.
2. **Erledigt:** Beschreibender LocalBase-Verweis in
   `resources/privacy-processing.json` textlich auf `flz_organization` V1
   umgestellt (kein `LocalBase`-Treffer mehr in `resources/`).
3. **Offen:** Test-only LocalBase-Test-Harness-Übergang (`tests/bootstrap.php`,
   `tests/run.php`) später durch versionierte Dev-Abhängigkeit ersetzen.
4. `OrganizationDashboard`-Komponente in `templates/admin.php` bleibt bis zum
   getrennten Kategorie-B-Schritt unverändert (bekannt, dokumentiert in
   `docs/architecture.md`).
