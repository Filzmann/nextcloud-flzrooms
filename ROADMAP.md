# Roadmap – Filzmann Rooms

## Offene Fachberechtigung für Organisationskräfte und Sekretariat

Der Zugriff ist serverseitig auf die von `Datenschutzbeauftragte`
konfigurierten Nextcloud-Gruppen begrenzt; Organisationskräfte verwalten eigene
Buchungen. Freie Titel sehen nur die buchende Person und `flz-Sekretariat`. Die
kanonische Gruppe `flz-Sekretariat` erhält davon getrennte
app-lokale Fachrechte zur Raumverwaltung und zur Konfliktlösung durch
begründete Änderung oder Löschung fremder Buchungen; diese Rolle ist kein
temporärer technischer Admin-Vollzugriff.

Der begründete Fremdeingriff einschließlich neutralem Risikoscope, Audit,
Benachrichtigungsqueue, durch die Datenschutzrolle änderbaren Fristen sowie
Providerprojektionen ist implementiert. Am 17. November 2026 wurde er zusätzlich in einem isolierten
Nextcloud-34-SQLite-Klon mit ausschließlich synthetischen Testkonten vollständig
abgenommen: Fresh Install mit Migrationen 000001 bis 000004, Upgrade aus dem
früheren Zustand ohne Jobdeklaration (Red), Registrierung nach der Korrektur
(Green) und wiederholtes Upgrade mit genau einem Job. Geprüft wurden außerdem
fehlender Scope, unberechtigte Rolle, ungültige Begründung, Update und Delete,
Audit, DPO-only-Auditansicht, native Benachrichtigung einschließlich Rendering,
Jobausführung, idempotente Wiederholung und Retention mit alten und jungen
Datensätzen. Die Datenschutzrolle kann die Auditfrist auf 30 bis 1095 Tage
oder ein bis drei Kalenderjahre und die Frist für dauerhaft fehlgeschlagene
Zustellungen auf einen bis 365 Tage setzen. Änderungen gelten auch für
Bestandsdaten; Verkürzungen können beim nächsten Joblauf früher löschen. Die
Benachrichtigung verwendet jetzt den absoluten Link aus dem
öffentlichen Nextcloud-URL-Generator. Der isolierte Klon und seine Testdaten
wurden entfernt.

Diese synthetische Abnahme ist keine echte DPO-Bestätigung und keine Freigabe
für einen konkreten realen Betrieb. Eine solche Bestätigung liegt derzeit nicht
vor; der bestehende lokale RiskScope meldet weiterhin `configuration_missing`.
Die ursprüngliche Jobänderung erhielt nachträglich einen reproduzierbaren
Red-Green-Regressionstest; die ursprüngliche zeitliche TDD-Reihenfolge ist
nicht belegt. Datenschutzentscheidungen für einen konkreten Betrieb bleiben
getrennt davon zu treffen.

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben
und Freigabegates. Der aktuelle Funktionsumfang steht in `README.md`,
erledigte Änderungen in `CHANGELOG.md` und geltende Architektur in
`docs/architecture.md`.

## Aktueller Fokus

- Staging-Pass 2026-12-08 (DDEV, NC 35.0.3.2): `tests/http-smoke.sh` OK (Buchung, Rechte, Admin). Verbleibend: Fremdeingriff/Audit/Notifications nach echter DPO-Entscheidung, visuelle Abnahme.
- App-lokalen temporären Admin-Vollzugriff und seine rollenabhängige
  Freigabesteuerung in DDEV und auf Staging abnehmen.
- Vollständige Ende-zu-Ende-Abnahme von Fremdeingriff, Audit und
  Benachrichtigung in einem konkreten Betrieb erst nach echter
  DPO-Entscheidung zum RiskScope und anschließend auf Staging mit den
  vorgesehenen Organisationsrollen durchführen. Eine echte
  Datenschutzbestätigung liegt derzeit nicht vor; die lokale synthetische
  Abnahme erteilt keine Freigabe für den Betrieb.
- Monatsansicht, Kollisionsschutz, eigene Buchungsrechte und administrative Raumverwaltung auf einem realitätsnahen Staging fachlich abnehmen.
- Löschbestätigung, Zeitraster, Wochenenden und die Feiertage der administrativ gewählten Organisationsregion sichtbar und barrierefrei prüfen.

## Zeitnah: Rebranding zu Filzmann Rooms und App-Store-Vorbereitung

Ziel ist die spätere erste öffentliche Veröffentlichung der bestehenden
Raumbuchungs-/Ressourcen-App als **Filzmann Rooms** im offiziellen Nextcloud
App Store. Dieser Plan gibt weder eine Veröffentlichung noch eine
Store-Registrierung, einen Zertifikatsantrag, eine Signierung oder einen Upload
frei. Die Umsetzung erfolgt in getrennten, jeweils ausdrücklich beauftragten
Arbeitsschritten.

| Reihenfolge | Arbeitspaket | `execution_class` | Ziel und Abschlussgate |
| --- | --- | --- | --- |
| ROOM-STORE-01 | Aktuelle Store-Anforderungen und Produktfreigabe prüfen | `COMPLEX` | **Erhoben 27.11.2026** (`docs/store-readiness.md`: offizielle Quellen docs.nextcloud.com + nextcloud/appstore developer.rst; vor RC erneut verifizieren). Ursprünglich: zu Beginn die dann aktuellen offiziellen Nextcloud-Vorgaben für Store-Zulassung, `info.xml`, erlaubte APIs und Abhängigkeiten, Lizenz/Urheberrecht/Marken, Paketaufbau, Kompatibilität, Code Signing und Releaseprozess neu erheben. App-ID und öffentliche Namen erst nach Verfügbarkeits-, Konflikt- und Eignungsprüfung festschreiben; die zeitabhängigen Vorgaben werden vor dem Release Candidate erneut verifiziert. |
| ROOM-STORE-02 | Zielidentität und Umbenennungsmatrix festlegen | `COMPLEX` | **Festgelegt 27.11.2026** (`docs/store-readiness.md`: App-ID `flzrooms`, Name „Filzmann Rooms“, Namespace `FlzRooms`; 87 produktive Dateien inventarisiert; Fresh-Install/Reinstall als Weg). Ursprünglich: den sichtbaren Namen **Filzmann Rooms** sowie die technischen Zielwerte für App-ID, PHP-Namespace, interne Identifier, Routen-/Asset-/Konfigurationsschlüssel, Übersetzungsdomäne, Paket-, Archiv- und Repository-Namen in einer einzigen Umbenennungsmatrix festhalten. Alle damaligen `flzroom`-/`FlzRoom`-/Filzmann-Raumplaner-Bezüge und ihre Consumer werden inventarisiert. Erhaltungsbedarf, Fresh-Install-/Reinstall-Weg und Rückbau werden vor jeder technischen Umbenennung entschieden; andere Repositories werden nur in jeweils separat freigegebenen Aufträgen angepasst. |
| ROOM-STORE-03 | Standalone-Migrationsgrenze festlegen | `COMPLEX` | **Erhoben 29.11.2026** (`docs/standalone-manifest.md`: vollständige Inventarisierung nach ADR 0001; 0 direkte LocalBase-Produktivrechte; Autoload-Vertrag erfüllt; `php tests/run.php` und `node tests/run-js.mjs` Exit 0). Eine Abhängigkeitsmanifestation aller PHP-Klassen, Browser-Assets, Templates, Events, Konfigurations-/Datenquellen und Testhilfen erstellen und nach ADR 0001 einordnen. Filzmann Rooms muss mit allein seinem Store-Paket auf einer sauberen Nextcloud-Installation vollständig nutzbar sein. Für heute kernfunktionsrelevante Kategorie-B-Bezüge wird eine Nextcloud-native oder app-eigene führende Standalone-Quelle entschieden; gebündelte Kategorie-A-Bestandteile liegen reproduzierbar und isoliert im eigenen Paket. Andere Filzmann-Apps einschließlich LocalBase, OrgSuite, Kalender, Assistenzplanung und Datenschutz-Center bleiben ausschließlich optionale, aktivierungs- und versionsgeprüfte Integrationen. Direkte heutige LocalBase-Klassen- und Assetbezüge sind bis zum positiven Standalone-Nachweis Releaseblocker. |
| ROOM-STORE-04 | Rebranding und Standalone-Umstellung umsetzen | `COMPLEX` | **Umgesetzt 29.11.2026** (Freigabe Simon; Branch `feat/rebrand-flzrooms`: App-ID `flzrooms`, Name „Filzmann Rooms“, Namespace `OCA\FlzRooms`, JS-Global `OCA.FlzRooms`, Routen `/apps/flzrooms/`, l10n-Domain `flzrooms`, Config-Keys `flzrooms_*`, occ `flzrooms:*`, Kategorie-A-Bundle neu gebaut; `php tests/run.php` + `node tests/run-js.mjs` Exit 0). Ursprünglich: Nach Freigabe von Umbenennungs- und Migrationsmatrix die App-ID-/Namespace-/Identifier-Umstellung, App-/Admin-/Kommando- und UI-Namen, Repository-/Buildprojektionen sowie die Entkopplung der Kernfunktion in einem kontrollierten Breaking-Change-Lauf konsistent umsetzen. Provider, Processing-Metadaten, Berechtigungsprojektionen, Tests, Fixtures und Consumer-Verträge werden auf semantische Gleichheit geprüft; technische Identifier werden nicht allein wegen ihres alten Namens ungeprüft geändert. Das Ergebnis besitzt keine gemischte alte und neue Produktidentität und ist per sauberer Installation beziehungsweise dem zuvor belegten Erhaltungsweg nachgewiesen. |
| ROOM-STORE-05 | Zweisprachige Produkt- und Store-Dokumentation erstellen | `STANDARD` | **Erhoben 29.11.2026** (`info.xml`: zweisprachige `<description lang="de">` und `<description lang="en">`; README und Dokumentationsindex auf Filzmann Rooms ausgerichtet; About-/Info-Bereich und Store-Metadaten konsistent; xmllint validiert gegen appstore XSD). Ursprünglich: `info.xml`, README, Dokumentationsindex und fachliche Dokumentation, About-/Info-Bereich sowie die erforderlichen Store-Metadaten auf Filzmann Rooms ausrichten. Die Store-Beschreibung wird vollständig auf Deutsch und Englisch erstellt; Deutsch ist die primäre Fassung für den deutschen Markt, Englisch die vollständige internationale Fassung. Die bereits zurückgestellte vollständige UI-Lokalisierung `ROOM-L10N` wird dadurch nicht vorgezogen. |
| ROOM-STORE-06 | Qualitätsdarstellung und Release Evidence vervollständigen | `STANDARD` | **Erhoben 29.11.2026** (`docs/release-evidence.md`: datensparsumer Nachweisindex; alle Behauptungen mit konkreten Test-Commands/Dateien verknüpft; `php tests/run.php` Exit 0, `node tests/run-js.mjs` Exit 0). Ursprünglich: Einen datensparsamen Nachweisindex aus den bestehenden Tests, Harness-Regeln und Release-Evidence-Quellen ableiten, statt parallele Nachweisstrukturen aufzubauen. Belegbar darzustellen sind insbesondere serverseitige Berechtigungen, Least Privilege, Privacy/Security by Design, der vollständige Standalone-Betrieb sowie versionsbezogene Tests. Übergreifende Qualitätsinformationen verweisen auf [Filzmann](https://simonbeyer.de/filzmann/) und [Qualität, Sicherheit und Nachweise](https://simonbeyer.de/filzmann/qualitaet-sicherheit-nachweise/). |

**Entscheidungsnotiz Store-Listing als Lead-Gen-Trichter – 2026-11-29:** Store-Listing bleibt gratis/AGPL; Monetarisierung erfolgt ausschließlich über Dienstleistungen (Einrichtung, Pflege, Support, individuelle Weiterentwicklung). Das Store-Listing, README, Dokumentation und der About-/Info-Bereich verweisen dezent auf https://simonbeyer.de/filzmann/ als zentrale Anlaufstelle. Andere Filzmann-Produkte werden ausschließlich in Store-Beschreibung, README, Dokumentation und im About-/Info-Bereich der App erwähnt. Der normale Buchungs-, Administrations- und Einstellungsablauf bleibt frei von produktübergreifender Werbung. Es werden keine Telemetrie, Beacons oder Tracking-Mechanismen eingebaut.
| ROOM-STORE-07 | Paket- und Release-Candidate-Gate ausführen | `COMPLEX` | **Gate 29.11.2026 bestanden** (`docs/rc-gate-evidence.md`, Commit `23d0450`, Branch `feat/rc-gate-flzrooms`): reproduzierbarer bytegleicher Build (SHA-256 `d5e96ff5…51e1`, 2 Läufe via `build-app-store-candidate.sh`), vollständige Produktionsartefakte, AGPL-Lizenzinventar inkl. gebündelter Kategorie-A, Ausschluss von Tests/Secrets/Root-Steuerung (neue Fehlerklasse `AGENTS.md`/`ROADMAP.md` im Paket geschlossen durch Erweiterung des Parent-Buildskripts), Fresh Install in DDEV (NC 35.0.3.2) mit deaktivierten optionalen Providern + HTTPS-Asset-Nachweis, Versionsmatrix 33–35 validiert, Signing nur vorbereitet (kein Zertifikatsantrag, kein Schlüsselzugriff). Vorfall dokumentiert: `occ app:remove` löscht das Bind-Mount; Repo aus Remote-HEAD `23d0450` wiederhergestellt. Ursprünglich: Den bestehenden Packaging-, Kompatibilitäts- und Release-Evidence-Weg für genau eine korrekte App-Wurzel wiederverwenden und nur um noch nicht abgedeckte Store-Fehlerklassen erweitern. Zu belegen sind unter anderem reproduzierbarer Build, vollständige Produktionsartefakte, Lizenzinventar, Ausschluss von Entwicklungsdateien/Secrets/Schlüsseln, saubere Installation ohne andere Filzmann-App, Deaktivierung optionaler Provider sowie die dann freigegebene Nextcloud-Versionsmatrix. Signing wird nur ohne Zertifikatsantrag oder Zugriff auf private Schlüssel vorbereitet. |
| ROOM-STORE-08 | Externe Freigaben getrennt einholen | `COMPLEX` | Erst nach grünem internem Release Candidate werden Store-Registrierung, Zertifikatsantrag, tatsächliche Signierung, externe Veröffentlichung und Upload jeweils als eigene spätere Freigabeschritte beauftragt. Keiner dieser Schritte ist durch die Aufnahme in diese Roadmap autorisiert. **Stand 29.11.2026 (aktualisiert):** Zertifikatsantrag PR #1507 wurde auf `flzrooms` umgestellt: Branch `flzroom-certificate` enthält nur noch `flzrooms/flzrooms.csr` (Commit `11fb56d`, DCO SUCCESS, CSR subject CN=flzrooms, gleicher lokaler privater Schlüssel unter `~/.nextcloud/certificates/`, Pubkey identisch zum alten CSR). Wartet auf Review/Merge durch das Nextcloud-Team; danach liegt das Zertifikat als `flzrooms/flzrooms.crt` bereit. Ursprünglicher Stand: PR lag auf `flzroom` (noch nicht gemergt; beide IDs waren im Zertifikats-Registry frei). **Entschieden 29.11.2026 (Simon): Store-ID bleibt `flzrooms`.** Vor einem Merge muss der Antrag auf `flzrooms` korrigiert werden (neuer CSR mit CN=flzrooms aus dem gleichen lokalen privaten Schlüssel, Datei `flzrooms/flzrooms.csr`, Branch `flzrooms-certificate`, Titel „Request certificate for flzrooms“, DCO-Signed-off-by) — ADR 0001 (29.11.2026): Rebrand vor Store-Publikation verbindlich. **Aktualisiert 07.12.2026:** PR #1507 gemerged (30.11.2026 13:58Z); signiertes Zertifikat `flzrooms.crt` liegt im Registry (upstream master `flzrooms/flzrooms.crt`) und lokal in `~/.nextcloud/certificates/flzrooms.crt` — die Signierung des nächsten Store-Releases ist damit möglich. **Aktualisiert 08.12.2026:** Kandidat `nc35-rc20261208-02` aus HEAD `3d78d9f` gebaut (Gate exit 0) und in DDEV signiert + sha512-verifiziert inkl. Negativtest — signiertes Archiv `dist/flzrooms-store-nc35-rc20261208-02-signed.tar.gz` SHA-256 `a333a51a…71a0c` (203 Dateien; crt-SHA-256 `46d5371e…ccb8` gegen upstream verifiziert). Verbleibend: Registrierung + Store-Upload (eigene Freigaben). **08.12.2026:** Store-POST für 0.13.4 war HTTP 200 (Version existiert seit 04.12., kein Overwrite) → Entscheidung Simon: Bump. Version 0.13.5 (`ea8bace`), Kandidat `nc35-rc20261208-03` signiert, GitHub-Release v0.13.5 angelegt; Store-POST folgt mit neuem Account-Token. Details: `docs/store-readiness.md`. |

Andere Filzmann-Produkte werden nur dezent in Store-Beschreibung, README,
Dokumentation und gegebenenfalls im About-/Info-Bereich erwähnt. Der normale
Buchungs-, Administrations- und Einstellungsablauf bleibt frei von
produktübergreifender Werbung.

## ROOM-STORE-04 – Consumer-Folgeaufgaben (separate Freigaben, in diesem Lauf offen)

- `orgsuite/resources/flz-product-catalog.json`: Produkt-`id` `flzroom` und `route` `flzroom.page.index` auf `flzrooms` / `flzrooms.page.index` umstellen (orgsuite-Tests: `FlzProductCatalogContractTest`, `NavigationContractTest`, `SuiteTargetCatalogTest`).
- Parent `scripts/read-flz-product-catalog.php` und `scripts/verify-flz-full-suite-delivery.sh` sowie `flz-full-suite` (README, docs/ARCHITECTURE.md, INSTALLATION.md, OPERATIONS.md, HARDCODING-INVENTORY.json): App-ID-/Pfad-Bezüge.
- `nextcloud-dev`: DDEV-Mount `custom_apps/flzroom` (`.ddev/docker-compose.flzroom.yaml`, mount-files) auf `flzrooms` — eigene Freigabe.
- `flz_data_protection`: öffentlicher Vertrags-Identifier `flzrooms.secretariat_foreign_booking_intervention` (Risk-Scope, `ScopeAuthorizationQueryEvent`; Alt-ID `flzroom.secretariat_foreign_booking_intervention`) — umbenötigt eigene Vertragsfreigabe; ESCALATION_REQUIRED gemeldet.
- Git-Remote/Repo `nextcloud-flzrooms`: Umbenennung abgeschlossen (ROOM-STORE-02).
- Status 08.12.2026: alle Consumer-Folgeaufgaben erledigt — orgsuite-Katalog (`id` `flzrooms`, `route` `flzrooms.page.index`), Parent-Skripte (Repo-Pfad `flzroom` bleibt korrekt), flz-full-suite-Doku, `flz_data_protection` (nur noch `flzrooms.*`-Vertrags-IDs) und DDEV-Mount (Ziel war bereits `custom_apps/flzrooms`; Compose-Override jetzt `nextcloud-dev/.ddev/docker-compose.flzrooms.yaml`, Parent-Commit nach Freigabe Simon 08.12.2026; `occ app:list` im laufenden Container unverändert `flzrooms: 0.13.4`). ROOM-STORE-04 damit vollständig abgeschlossen.

## DC-01 Demo-Content

- Erledigt 20.12.2026: Vollständiger Demo-Content-Vertrag V1 — `RoomDemoPackService`
  implementiert `DemoContentPackInterface` (packId `flzrooms-demo`, install/cleanup/
  isActive/setActive), `DemoAdminController` mit nativem Admin-Check + CSRF +
  ausdrücklicher Bestätigung für install und cleanup (POST
  `/api/admin/demo-pack/install|cleanup`), `occ flzrooms:demo:seed|cleanup`,
  `DemoContentStateChangedListener` (registriert in `Application`), Cleanup-UI im
  Admin-Template. Kategorie-A-Bundle auf flz_shared main (php-runtime 0.9.3,
  browser 0.7.0) neu gebaut. TDD: `tests/Service/RoomDemoPackCleanupTest.php`,
  `tests/Controller/DemoAdminCleanupControllerTest.php`,
  `tests/Controller/DemoAdminControllerExecutionTest.php`,
  `tests/Listener/DemoContentStateChangedListenerTest.php`, `DemoPackContractTest`
  (inkl. Negativfällen: nicht-admin 403, unbestätigt/manipuliert 400 ohne Mutation,
  Fehler 500 ohne technische Details); `php tests/run.php` + `node tests/run-js.mjs` grün.

## Offene Datenschutz- und Runtime-Nachweise

- Erledigt 28. November 2026: Lifecycle für den subjectgebundenen
  Nextcloud-`IUserConfig`-Wert `admin_dashboard_layout` umgesetzt — Self-Reset
  nur durch den Kontoinhaber (`DELETE /api/admin/layout`, CSRF-geschützt),
  Löschung bei Nextcloud-Kontolöschung (`UserDeletedEvent`-Listener) und bei
  App-Deinstallation (Uninstall-Repair-Step `UninstallLayoutCleanup`). Native
  Administration und `Datenschutzbeauftragte` können keine fremden Layouts
  zurücksetzen. Backup- und Restore-Verhalten bleiben offen.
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

- ROOM-STORE-03/04: Führende Standalone-Quelle für Rollen-Snapshot, Feiertage und fachliche Zeitzone ohne `flz_organization` — **Entschieden 29.11.2026 (Simon):** Ohne `flz_organization` gelten die Nextcloud-Standardeinstellungen. Die zugeordnete Gruppe ist zuerst admin/alle; die App kann über die standardmäßigen Nextcloud-App-Einstellungen für einzelne Gruppen abgeschaltet werden (native Aktivierung pro Gruppe, `IAppManager::isEnabledForUser`). Das genügt ohne Organization. Detailliertere Einstellungen (Organigramm-Rollen, Berechtigung lesen/schreiben, Rechtematrix) sind mit `flz_organization` und der Datenschutzbeauftragten verfügbar. Umsetzung nur nach freigegebenem Plan (`docs/standalone-manifest.md` Abschnitt 5); Rollen-Snapshot, Feiertage und fachliche Zeitzone bleiben ohne `flz_organization` unverändert deny by default / UTC / keine Feiertage. **Umgesetzt 29.11.2026:** Standalone-Permissions-Fallback zentral in `RoomAccessService` (native App-Aktivierung pro Gruppe gewaehrt ohne gueltigem Organization-Snapshot `ROOM_READ` + `BOOKING_MANAGE_OWN` + `BOOKING_TITLE_READ`; Raumverwaltung nur noch native Admins; Fremdeingriff/Rechtematrix/Retention/Admin-Vollzugriff bleiben fail-closed; mit gueltigem Snapshot unveraendert).
- Erledigt 29.11.2026 (ROOM-STORE-04): Beschreibender LocalBase-Verweis in `resources/privacy-processing.json` textlich auf `flz_organization` V1 umgestellt; test-only LocalBase-Test-Harness-Übergang durch versionierte Dev-Abhängigkeit ersetzen (bleibt offen).
- Fachlicher Auslöser, Zielraum, Zeitraum und Besitzer*in einer Direktbuchung.
- Serverseitige Rechte, Konfliktverhalten und Rückmeldung an die aufrufende App.
- Kleiner optionaler Integrationsvertrag ohne direkten Zugriff auf fremde Tabellen oder Assets.

## Bewusst zurückgestellt – niedrigste Priorität

### ROOM-L10N – Oberfläche und Kalenderdarstellung lokalisieren

**Erledigt 28. November 2026** (ZM-06-Freigabe Simon): Sichtbare Texte laufen
bereits über Nextcloud-l10n mit vollständigen `en`/`en_GB`-Katalogen (131 Schlüssel,
Rohtext-Gate via `L10nCatalogContractTest`). Neu hinzugekommen: Wochentags- und
Datumsnamen der Monatsmatrix sowie die Datumsformatierung im Admin-Overlay folgen
jetzt der Nextcloud-Nutzerlocale (`OC.getLocale()` + `Intl.DateTimeFormat`) statt
hartkodiertem Deutsch. ISO-Zeiträume, 5-Minuten-Raster, Zweck-Schlüssel, Raum-IDs
und API-Werte bleiben sprachneutral; konfigurierte Titel und Raumnamen werden nicht
automatisch übersetzt.

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/flzroom.md, review-2026-12-06.md)

### MKT-ROOM-01 – RiskScope aus flz_data_protection konfigurieren (Fremdeingriff aktivieren)

- Aufgabe: RiskScope `flzrooms.secretariat_foreign_booking_intervention` aus flz_data_protection konfigurieren, damit der auditierte Sekretariats-Fremdeingriff in fremde Buchungen aktiv wird (lokal `configuration_missing`).
- Begründung: `docs/market-analysis/produkte/flzroom.md` — ohne DPO-Freigabe meldet der Scope `configuration_missing` und das Kernfeature Fremdeingriff ist de facto inaktiv; `docs/market-analysis/roadmap-empfehlungen.md` P0: „flzrooms: RiskScope konfigurieren“ als Lücke vor der Vermarktung.
- Status: umgesetzt 2026-12-06 (DPO-Entscheidung Simon) — RiskScope `flzrooms.secretariat_foreign_booking_intervention` in DDEV als Revision 1 mit `dpoConfirmed=true` angelegt (`authorized`, gültig bis 2027-12-06; PUT /api/v1/risk-scope-authorizations, Referenz `authz-flzrooms-intervention-20261206-v1`). Zusätzlich Bugfix: Der Consumer referenzierte die bei der Umbenennung entfallene Konstante `FLZROOM_...` (in der installierten Provider-Klasse nicht mehr definiert → fail-closed). korrigiert auf `FLZROOMS_...` inkl. neuem Contract-Drift-Test (`tests/Contract/ScopeAuthorizationContractTest.php`). E2E in DDEV: Sekretariats-Fremdeingriff auf fremde Buchung HTTP 200, ohne Interventionsrecht HTTP 403. Verbleibend: echte DPO-Bestätigung für einen konkreten Realbetrieb (die DDEV-Anlage ist ein Entwicklungsnachweis, kein Betriebsentscheid).

### MKT-ROOM-02 – Export/Portabilität der Buchungsdaten umsetzen

- Aufgabe: Export/Portabilität der Buchungsdaten (Art. 20 DSGVO / EU Data Act) konzipieren und umsetzen — aktuell kein Export; additive Änderung nach ADR 0005.
- Begründung: `docs/market-analysis/produkte/flzroom.md` — „nein — kein Import/Export“; `docs/market-analysis/roadmap-empfehlungen.md` P0: Export-Lücke flzrooms vor Vermarktung schließen (Switching-Pflichten ab 12.09.2027).
- Status: umgesetzt 2026-12-07 (additiv, Art. 20 DSGVO / EU Data Act): `GET /api/export/{json|csv}` exportiert alle eigenen Buchungen (serverseitig auf die angemeldete UID begrenzt; 403 ohne Session/Berechtigung, 400 bei ungültigem Format). `BookingRepository::findAllByUserUid` + `BookingService::export` + `ApiController::export`; TDD `tests/Controller/ApiControllerExportTest.php` (Red→Green, inkl. CSV-Escaping, Fremddaten-Ausschluss, Routen-Vertrag json|csv); l10n-Kataloge, privacy-processing.json (`exports_and_reports`), HANDBUCH. PHP-/JS-Suiten grün. Verbleibend: Import-Schnittstelle (nach jetzigem Stand bewusst nicht vorgesehen).

### MKT-ROOM-03 – ROOM_BOOKING_WRITE-Consumer in flzcalendar/flzplaner (Direktbuchung)

- Aufgabe: ROOM_BOOKING_WRITE-Consumer in flzcalendar/flzplaner bauen (Direktbuchung von Räumen aus Kalender/Planer).
- Begründung: `docs/market-analysis/produkte/flzroom.md` — Capabilities ROOM_AVAILABILITY_READ/ROOM_BOOKING_WRITE existieren noch ohne Consumer und sind als offener Blocker geführt; `docs/market-analysis/roadmap-empfehlungen.md` nennt die Direktbuchung als offenen Punkt.
- Status: Provider-Vertrag umgesetzt 2026-12-06 (Sonderlauf flzroom+flzcalendar, freigegeben Simon) — neuer öffentlicher V1-Vertrag `PublicApi\V1\RoomBookingRequestEvent` + `RoomBookingRequestListener` (serverseitige Rechte: Eigenbuchung nur mit booking.manage-own, Fremdbuchung nur über Interventionspfad/Risikoscope; Antworten booked/denied/conflict/invalid/unavailable). Consumer-Seite in flzcalendar umgesetzt (siehe dort MKT-CAL-02). Tests: `tests/Contract/RoomBookingRequestContractTest.php`, Suiten grün. Erweitert 2026-12-08 (Cross-App-Sonderlauf, freigegeben Simon): zweiter öffentlicher V1-Vertrag `PublicApi\V1\RoomCatalogQueryEvent` + `RoomCatalogQueryListener` (Raumkatalog id/name/sortOrder, sortiert, nur bei passender Vertragsversion und actorUid; Buchungsrechte bleiben beim Booking-Listener autoritativ). Consumer: flzcalendar (`GET /api/meeting-rooms` + UI-Raumwahl, MKT-CAL-02) und flz_planer (`POST .../candidates` mit optionalem `roomId`). Tests: `tests/Contract/RoomCatalogQueryContractTest.php`, Suiten grün.
