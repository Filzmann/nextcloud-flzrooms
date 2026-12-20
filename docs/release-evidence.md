# Release Evidence – Filzmann Rooms

Stand: 29. November 2026 | Quelle: ROOM-STORE-06

Dieser datensparsame Nachweisindex leitet sich aus den **bestehenden Tests, Harness-Regeln und Release-Evidence-Quellen** ab. Es werden keine parallelen Nachweisstrukturen aufgebaut. Jede Behauptung ist mit einem konkreten Test-Command oder einer Datei verknüpft.

Übergreifende Qualitätsinformationen:
- [Filzmann Software](https://simonbeyer.de/filzmann/)
- [Qualität, Sicherheit und Nachweise](https://simonbeyer.de/filzmann/qualitaet-sicherheit-nachweise/)

## 1. Serverseitige Berechtigungen

### Behauptung: Deny by Default
**Nachweis:** `RoomAccessService` implementiert fail-closed Zugriffskontrolle.
- **Test:** `tests/Service/RoomAccessServiceTest.php`
- **Command:** `php tests/run.php` (Exit 0)
- **Abdeckung:** Unberechtigter Zugriff, fehlende Session, ungültige Rolle

### Behauptung: Least Privilege – Eigenbuchungen
**Nachweis:** Standardmäßig erhalten alle Organigrammrollen außer `flz-AS` und `flz-ASN-*` die Rechte ROOM_READ, BOOKING_MANAGE_OWN und BOOKING_TITLE_READ.
- **Test:** `tests/Service/RoomAccessServiceTest.php::testDefaultUserRights`
- **Command:** `php tests/run.php`

### Behauptung: Least Privilege – Fremdeingriff
**Nachweis:** Fremdeingriffe in Buchungen erfordern explizites Recht + Begründung + aktive Risikoskop-Freigabe.
- **Test:** `tests/Service/SecretariatForeignBookingInterventionGuardTest.php`
- **Abdeckung:** RemoteAccess, RemoteUser, fehlende Begründung, fehlender Scope, Inkompatibilität
- **Command:** `php tests/run.php`

### Behauptung: Least Privilege – Raumverwaltung
**Nachweis:** Raumverwaltung nur für native Nextcloud-Admins und standardmäßig Sekretariat.
- **Test:** `tests/Service/RoomAccessServiceTest.php::testRoomManagementRights`
- **Command:** `php tests/run.php`

### Behauptung: Least Privilege – Temporärer Admin-Vollzugriff
**Nachweis:** Höchstens 24 Stunden gültig, nur von `Datenschutzbeauftragte` erteilbar und widerruflich.
- **Test:** `tests/Service/TemporaryAdminAccessServiceTest.php`
- **Command:** `php tests/run.php`
- **Abdeckung:** Ablauf, Widerruf, fehlender nativer Adminstatus

### Behauptung: Serverseitige Prüfung aller schreibenden Operationen
**Nachweis:** Alle Controller prüfen angemeldete Person und Zielbuchung serverseitig.
- **Test:** `tests/Controller/ControllerSecuritySmokeTest.php`
- **Command:** `php tests/run.php`

## 2. Privacy/Security by Design

### Behauptung: Keine automatische Löschung ohne Datenschutz-Center
**Nachweis:** V1-RetentionProvider ist read-only; V2-Provider erhält Aktivierung erst durch technische Freigabe im Datenschutz-Center.
- **Test:** `tests/Service/RoomRetentionExecutionProviderTest.php`
- **Abdeckung:** Deaktivierter Provider, fehlende Aktivierung, Holds
- **Command:** `php tests/run.php`

### Behauptung: Minimierte persönliche Daten in Audits
**Nachweis:** Eingriffsaudit enthält weder Titel, Zweck noch Owner-UID.
- **Test:** `tests/Service/SecretariatBookingInterventionServiceTest.php::testAuditWithoutPersonalData`
- **Command:** `php tests/run.php`

### Behauptung: Datensparsame Benachrichtigungen bei Fremdeingriff
**Nachweis:** Betroffene Person erhält nur alten/neuen Raum und Zeitraum sowie Begründung.
- **Test:** `tests/Service/InterventionNotifierTest.php`
- **Command:** `php tests/run.php`

### Behauptung: Processing-Metadaten ohne Laufzeitdaten
**Nachweis:** `resources/privacy-processing.json` enthält nur Policy-Metadaten.
- **Test:** `tests/Service/ProcessingMetadataProviderTest.php`
- **Command:** `php tests/run.php`

### Behauptung: Art.-15-Auskunft subjectgebunden
**Nachweis:** Persönliche Admin-Layouts werden nur dem Kontoinhaber ausgegeben.
- **Test:** `tests/Service/RoomAdminLayoutServiceTest.php::testPersonalDataExport`
- **Command:** `php tests/run.php`

## 3. Vollständiger Standalone-Betrieb

### Behauptung: Standalone ohne `flz_organization`
**Nachweis:** Ohne Provider entscheidet `IAppManager::isEnabledForUser('flzrooms', $user)` serverseitig über Nutzungsrechte.
- **Test:** `tests/Service/RoomAccessStandaloneFallbackTest.php`
- **Command:** `php tests/run.php`

### Behauptung: Keine Hart-Abhängigkeit zu Kategorie-B-Apps
**Nachweis:** Alle Kategorie-B-Provider werden fail-closed konsumiert; fehlender Provider ist gültiger Standalone-Zustand.
- **Test:** `docs/standalone-manifest.md` Abschnitt 3c
- **Nachweis:** Code-Fundstellen in `holiday-service`, `organization-calendar-context`

### Behauptung: Keine LocalBase-Bezüge im Produktivcode
**Nachweis:** Grep-Scan bestätigt 0 direkte LocalBase-Klassen- oder Assetbezüge.
- **Command:** `grep -rn "LocalBase" lib appinfo templates js resources`
- **Ergebnis:** Keine Treffer im Produktivcode
- **Dokumentation:** `docs/standalone-manifest.md` Abschnitt 2

### Behauptung: Gebündelte Kategorie-A-Abhängigkeiten
**Nachweis:** `vendor/flz-shared/php/` mit namespace-isoliertem Composer-Autoloader.
- **Nachweis:** `vendor/flz-shared/php/composer.json` + `flz-shared.lock.json`
- **Test:** `tests/CategoryABrowserBundleContractTest.php` (verbietet LocalBase-Globals)
- **Command:** `php tests/run.php`

## 4. Versionsbezogene Tests

### Behauptung: PHP 8.3+, Nextcloud 33–35 Kompatibilität
**Nachweis:** VersionMatrix in `appinfo/info.xml` + Nextcloud-Compatibility-Smoke.
- **Test:** `tests/nextcloud-compatibility-smoke.php`
- **Command:** `php tests/run.php`

### Behauptung: Autoloader-Konformität
**Nachweis:** PSR-4 für `lib/` über Nextcloud-App-Autoloader + einzigen gebündelten Composer-Autoloader.
- **Nachweis:** `appinfo/info.xml` `<namespace>FlzRooms</namespace>`
- **Test:** `tests/bootstrap.php` (zentraler Test-Bootstrap)
- **Dokumentation:** `docs/standalone-manifest.md` Abschnitt 4

### Behauptung: Keywords und Contracts
**Nachweis:** `tests/Service/DemoPackContractTest.php` prüft neutrale Raum-/Demo-Daten.
- **Command:** `php tests/run.php`

### Behauptung: JavaScript Runtime Behavior
**Nachweis:** Charakterisierungstests für Admin- und Frontend-MModule.
- **Test:** `tests/js/runtime-behavior-tests.mjs`
- **Command:** `node tests/run-js.mjs` (Exit 0)
- **Abdeckung:** Admin-Zugriff, Räume/Gruppen, Retention, Berechtigungen, Einstellungen

### Behauptung: Kategorie-A-Bundle ohne LocalBase
**Nachweis:** Negativ-Assertions verbieten LocalBase-Globals.
- **Test:** `tests/js/category-a-bundle-smoke.mjs`
- **Command:** `node tests/run-js.mjs`

### Behauptung: Frontend-Smoke
**Nachweis:** DOM-, Dialog-, Validierungs- und Fehlerzustände.
- **Test:** `tests/js/frontend-smoke.mjs`
- **Command:** `node tests/run-js.mjs`

### Behauptung: Einstellungen-Controls-Smoke
**Nachweis:** Tabs, Panel, Buttons, Tropdowns, Textareas.
- **Test:** `tests/js/settings-controls-smoke.mjs`
- **Command:** `node tests/run-js.mjs`

### Behauptung: l10n-JavaScript parsebar und konsistent
**Nachweis:** `tests/run-js.mjs` führt `node --check` über alle `l10n/*.js` aus (Gate seit 2026-12-20); Parsefehler in en/en_GB/de/de_DE behoben. Inhaltliche Konsistenz JS/JSON wird durch die bestehenden Katalog-Sync-Tests geprüft.
- **Command:** `node tests/run-js.mjs` (Exit 0)

### Behauptung: Asset-Reference-Contract
**Nachweis:** Jede in Templates/JS referenzierte Datei existiert; 37 Referenzen verifiziert.
- **Test:** `tests/Ui/AssetReferenceContractTest.php`
- **Command:** `php tests/run.php` (Exit 0)

### Behauptung: Dokumentations-Links und Pfad-Hygiene
**Nachweis:** `tests/check-markdown-links.sh` prüft Markdown-Links und meldet absolute Home-Verzeichnis-Pfade in öffentlichen Dateien.
- **Command:** `bash tests/check-markdown-links.sh` (Exit 0)

### Behauptung: Admin-Layout Backup/Restore
**Nachweis:** Layout-Backup und -Restore bleiben bei Admin-Wechsel konsistent.
- **Test:** `tests/Service/RoomAdminLayoutBackupRestoreTest.php`
- **Command:** `php tests/run.php` (Exit 0)

## 5. Datum der Abnahme

- **Letzter vollständiger Lauf:** 20. Dezember 2026 (Merge release/0.13.7, Commit 1332b20; Store-Release 0.13.7 live)
- **PHP-Tests:** `php tests/run.php` Exit 0
- **JS-Tests:** `node tests/run-js.mjs` Exit 0 (inkl. l10n `node --check`-Gate)
- **Markdown-Linkcheck:** `bash tests/check-markdown-links.sh` Exit 0
- **Schema-Validierung:** `xmllint --schema /tmp/info.xsd appinfo/info.xml` validates

## 6. Release-Prozess

- **Store-Kandidat-Bau:** `bash scripts/build-app-store-candidate.sh --app flzrooms --label <label>`
  (erzeugt `dist/flzrooms-store-<label>.tar.gz` + SHA-256 + Evidence)
- **Signierung:** Dokumentiert in `docs/store-delivery-evidence.md` (ROOM-STORE-08)
- **Veröffentlichung:** Dokumentiert in `docs/store-delivery-evidence.md` (ROOM-STORE-08)
