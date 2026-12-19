# Filzmann Rooms

Monatliche, zeitlich ausgerichtete Raumbelegung mit kollisionsfreien Buchungen, Buchungstiteln und standardisierten Zwecken.

## Staging-Kompatibilität

- Nextcloud 33 bis 35
- PHP 8.3 oder neuer innerhalb des von Nextcloud 33 bis 35 unterstützten Bereichs
- Laufzeitbasis: keine. Filzmann Rooms ist alleinstehend lauffähig; `localbase` wird nicht benötigt
- Optionale Integrationen über öffentliche, versionierte V1-Verträge (fehlender Provider ist ein gültiger Standalone-Zustand, deny by default):
  `flz_organization` (Organisations-Snapshot, Kalenderkontext, Feiertage, Capability-Events),
  `flz_data_protection` (Datenschutz-Registry), `flz_permission_matrix` (Berechtigungs-Registry),
  `orgsuite` (gemeinsamer FLZ-/BR-Suite-Einstieg ab zwei Fachprodukten)
- Zustandslose Browser- und PHP-Primitives: app-lokal gebündeltes und isoliertes `flz_shared`-Artefakt (`js/shared/`, Browser-Paket 0.4.0 inkl. `shared.ui.Tabs` für die ARIA-Tablist, `vendor/flz-shared/`)
- App-ID und Installationsordner: `flzrooms`

## Installation

Filzmann Rooms funktioniert einzeln und ohne weitere Filzmann-Apps;
Buchungen bleiben ohne Kalender oder Assistenzplanung manuell nutzbar.
Die Installation direkt aus dem Nextcloud App Store ist ohne Begleit-Apps
vollständig funktionsfähig; fehlende oder zu alte optionale Provider
(z. B. `flz_organization`) erzeugen keine Fehler, sondern fail-closed
Standalone-Verhalten.

Für den offiziellen Nextcloud App Store wird ein Store-Kandidat ohne
Entwicklungsdateien und ohne weitere App-Wurzel gebaut:

    bash scripts/build-app-store-candidate.sh --app flzrooms --label <label>

im Parent-Workspace (erzeugt `dist/flzrooms-store-<label>.tar.gz` plus SHA-256
und Evidence). Signierung und Veröffentlichung bleiben getrennte, menschlich
freizugebende Delivery-Ereignisse.

Native Nextcloud-Administrationskonten verwalten die App unter **Administration
→ Filzmann Rooms**. Dort richten sie die Räume ein. Rechtematrix, Aufbewahrung
und temporäre Adminfreigaben einschließlich Historie erfordern zusätzlich die
Mitgliedschaft in `Datenschutzbeauftragte`. `flzrooms:demo:seed` ist
ausschließlich für synthetische Testdaten bestimmt.

Der Raumplan verwendet getrennte app-lokale Einzelrechte und semantische
Organigrammrollen aus dem öffentlichen V1-Snapshot von `flz_organization`.
Standardmäßig
dürfen alle Organigrammrollen außer `flz-AS` und `flz-ASN-*` den Raumplan lesen,
eigene Buchungen verwalten und freie Titel lesen. Die Rechtematrix im
Adminabschnitt ordnet Einzelrechte den Rollen zu. Gruppenmitgliedschaften
werden weiterhin in Nextcloud verwaltet. Ein fehlender oder ungültiger Snapshot
oder eine ungültige Zuordnung sperrt den regulären Zugriff fail-closed;
LocalBase wird nicht als Fallback verwendet.

Fremde Buchungen dürfen standardmäßig Sekretariat, (stellvertretende)
Büroleitungen, (stellvertretende) PDL und Geschäftsführung ausschließlich mit
Begründung und zusätzlicher Risikoskop-Freigabe bearbeiten. Die API zur
Raumverwaltung steht nativen Nextcloud-Administrationskonten und standardmäßig
dem Sekretariat offen. Der Zugriff auf fremde Buchungen ist separat geregelt. Alle Buchungen bleiben nur für
native Admins mit aktiver, höchstens 24 Stunden gültiger app-lokaler Freigabe
verwaltbar.

Native Nextcloud-Administration besitzt keinen automatischen Vollzugriff auf
Buchungsdaten; die ausdrücklich getrennte Raumstammdatenverwaltung bleibt
davon unberührt. Im Adminabschnitt können Mitglieder der Nextcloud-Gruppe
`Datenschutzbeauftragte` ein aktuelles Administrationskonto für höchstens
24 Stunden freischalten oder die Freigabe vorzeitig widerrufen. Beginn,
geplantes Ende und tatsächliches Ende bleiben app-lokal protokolliert.
Die Verwaltung aller Buchungen und die Demo-Installation setzen eine
aktive Freigabe voraus. Betroffene native Administrationskonten sehen im
Raumkalender einen Hinweis. Mit der Datenschutzrolle führt der Hinweis
direkt zur Freigabesteuerung im Adminabschnitt.

Der technische Guard für den begründeten organisatorischen Fremdeingriff in
fremde Buchungen fragt optional den neutralen V1-Risikoscope des
Datenschutz-Centers ab. Fehlende, deaktivierte, abgelaufene oder inkompatible
Freigaben sperren fail-closed; der Raumplaner erhält keine kundenlokalen
Policy-, Vereinbarungs- oder DPO-Daten. Zugewiesene Rollen – standardmäßig
Sekretariat, (stellvertretende) Büroleitungen, (stellvertretende) PDL und
Geschäftsführung – können bei aktiver Risikoskop-Freigabe fremde Buchungen mit
einer Begründung von 10 bis 500 Zeichen ändern oder löschen. Mutation,
minimiertes Audit und persistente
Benachrichtigungsqueue werden atomar gespeichert. Das Audit wird nach zwölf
Monaten gelöscht; Zustellungen werden nach fünf Minuten, einer Stunde und 24
Stunden wiederholt, erfolgreiche Queuezeilen sofort und dauerhaft
fehlgeschlagene Einträge nach 30 Tagen gelöscht. Eigene Buchungen, normale
Raumfunktionen und der getrennte temporäre Admin-Vollzugriff bleiben davon
unabhängig. Der Zustellungsjob ist sowohl über die idempotente Migration als
auch dauerhaft in `appinfo/info.xml` registriert; den aktuellen lokalen
Abnahmestand dokumentiert [das manuelle Abnahmeformular](docs/manual-acceptance.md).
Ein isolierter Nextcloud-34-Test mit ausschließlich synthetischen Daten hat
Neuinstallation, Upgrade, Fremdeingriff, Audit, native Benachrichtigung,
Wiederholung und Retention geprüft. Die synthetische Testfreigabe war keine
reale Datenschutzbestätigung und erlaubt keinen Rückschluss auf eine Freigabe
für einen konkreten Betrieb.

Administrationskonten mit Mitgliedschaft in `Datenschutzbeauftragte`
können die Eingriffsfristen im Adminabschnitt ändern. Die Auditfrist beträgt
standardmäßig ein Jahr und kann auf 30 bis 1095 Tage oder ein bis drei
Kalenderjahre gesetzt werden. Die Frist für dauerhaft fehlgeschlagene
Zustellungen beträgt standardmäßig 30 Tage und kann auf einen bis 365 Tage
gesetzt werden. Erfolgreiche Queueeinträge werden weiterhin sofort gelöscht.
Eine neue Fristenrevision gilt auch für bereits vorhandene Audit- und
Fehlerdatensätze; eine Verkürzung kann sie beim nächsten Joblauf früher
löschen. Änderungen werden versioniert; veraltete Revisionen werden
abgewiesen.

Feiertage richten sich nach dem öffentlichen V1-Feiertagssnapshot von
`flz_organization`. Ein fehlender, deaktivierter, inkompatibler, ungültiger
oder nicht verfügbarer Provider wird nicht durch LocalBase ersetzt; ohne
verwendbaren Snapshot behauptet die Monatsansicht keine Feiertage.
Buchungszeiten und Monatsgrenzen verwenden weiterhin den gemeinsamen
fachlichen Kalenderkontext der Filzmann Nextcloud Plugins.

## Datenschutz

Filzmann Rooms registriert bei aktivem, kompatiblem Datenschutz-Center seinen
subjectgebundenen `PersonalDataProvider` und zusätzlich einen versionierten
`ProcessingMetadataProvider` sowie den ausschließlich lesenden
V1-`RetentionProvider`. Die globale Retention-Vorschau ist paginiert,
liefert nur datenminimierte `REVIEW`-Kandidaten und verändert keine
Buchungen oder Adminfreigaben. Die von `Datenschutzbeauftragte` versioniert
konfigurierten Standardfristen betragen ein Jahr ab Buchungsende und sechs
Monate ab tatsächlichem Ende einer Adminfreigabe; jede Änderung wird bei der
nächsten Vorschau anhand des ursprünglichen Endes neu berechnet. Fehlt das
Datenschutz-Center oder ist es inkompatibel, bleibt der
Raumplaner eigenständig nutzbar und der fehlende Provider wird nicht
verschleiert. Der app-eigene Katalog beschreibt
Raumbuchungen, temporäre Adminfreigaben und die persönliche Adminanordnung,
ohne personenbezogene Laufzeitdaten zu enthalten. Offene fachliche
Entscheidungen bleiben ausdrücklich `PRIVACY-DECISION-REQUIRED`; insbesondere
werden daraus keine automatische Löschung oder Anonymisierung abgeleitet.
Das Produktpaket enthält außerdem keine kunden- oder instanzspezifische
Rechtsgrundlage, verantwortliche Organisation, Vereinbarung oder Evidenz;
diese Zuordnung ist je Installation außerhalb des Pakets zu dokumentieren.
Der getrennte V2-Provider löscht nach gültiger technischer Aktivierung im
Datenschutz-Center fällige Buchungen und beendete Adminfreigabehistorien in
der jeweils app-eigenen Transaktion. Die isolierte Nextcloud-34-/PostgreSQL-16-
Runtime-Abnahme belegt Fresh Install, Reinstall, Provider-Discovery, echte
Löschung, aktive Holds, Job-Wiederanlauf und Idempotenz, Nebenläufigkeit,
Rollback vor Commit sowie Restore-Quarantäne. Mangels autoritativem früheren
V2-Runtime-Snapshot wird kein historischer Upgradepfad behauptet; der für die
Entwicklungsphase kanonische Reinstall ist nachgewiesen.

## Roadmap

Geplante Erweiterungen und offene Produktentscheidungen stehen in der [Roadmap](ROADMAP.md).

Für die fachliche, visuelle und sicherheitsbezogene Staging-Prüfung steht ein
ausfüllbares [manuelles Abnahmeformular](docs/manual-acceptance.md) bereit.
Vertrauliche Besprechungstitel und personenbezogene Echtdaten werden darin
nicht dokumentiert.

Installations-, Betriebs- und Abnahmeunterlagen stehen im öffentlichen [Filzmann Nextcloud Plugins-Projekt](https://github.com/Filzmann/flz-full-suite).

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
