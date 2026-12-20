# Architektur – Filzmann Rooms

## Verantwortung

Filzmann Rooms ist die kanonische Quelle für Räume und Raumbuchungen. Kalender,
Assistenzplanung und OrgSuite bleiben optionale Integrationen ohne direkten
Zugriff auf Raumtabellen oder private Assets.

## Fach- und Datenmodell

- Buchungen besitzen Raum, Beginn, Ende, Zweck, Titel und die Nextcloud-UID
  der buchenden Person.
- Beginn und Ende jeder Buchung liegen am selben lokalen Kalendertag der
  fachlichen Organisationszeitzone; Buchungen über eine lokale
  Kalendertagsgrenze hinweg sind nicht vorgesehen.
- Buchungen desselben Raums dürfen sich nicht überschneiden; angrenzende
  Buchungen bleiben erlaubt.
- Validierung und Konfliktprüfung liegen im Booking-Service, Rechte im
  Access-Service und Persistenz in Repositorys.
- Feiertage werden ausschließlich aus dem öffentlichen V1-Kalendersnapshot
  von `flz_organization` projiziert. Die fachliche Zeitzone der Buchungen
  bleibt Teil des gemeinsamen Kalenderkontexts. Es gibt keinen
  LocalBase-Feiertagsfallback.

## Frontend und gebündelte Browserbibliothek

API-Zugriffe, Modelle, Repository-Basis und sichtbare Statusmeldungen verwenden
die app-lokal gebündelten Kategorie-A-Verträge `ApiClient`, `Model`,
`Repository` und `Notice` aus `flz_shared`. Das reproduzierbare
Browserartefakt liegt vollständig unter `js/shared`, besitzt einen eigenen
Paket-Lock und stellt seine Laufzeittypen ausschließlich unter
`window.OCA.FlzRooms.Shared` bereit. Es lädt weder die entsprechenden privaten
LocalBase-Browserassets noch Dateien aus einem benachbarten
Workspace-Repository.

Die ARIA-Tablist des App-Root wird von `shared.ui.Tabs` aus dem Browser-Paket
0.7.0 (PHP-Runtime 0.9.3, siehe `js/shared/flz-shared.lock.json` /
`vendor/flz-shared/flz-shared.lock.json`) betrieben: `templates/index.php` lädt `shared/tabs` an der bisherigen
Position des Einstellungstab-Skripts, das verbleibende `js/settings-tabs.js`
initiert ausschließlich `new shared.ui.Tabs({ root: document, hash: true })`
und wählt per Location-Hash initial den Tab, dessen Panel das Hash-Ziel
enthält (Vorrang vor dem serverseitig mit `aria-selected="true"` markierten
Tab). Klick, ArrowLeft/ArrowRight/Home/End mit Fokus, `aria-selected`/`tabindex`
und die Panel-Umschaltung bleiben damit unverändert.

Die im technischen Nextcloud-Adminbereich weiterhin verwendete
`OrganizationDashboard`-Komponente und deren Stylesheet sind nicht Teil
dieses zustandslosen Kategorie-A-Pakets. Sie bleiben bis zu ihrem getrennten
Kategorie-B-Migrationsschritt unverändert; aus dem Browserbundle entsteht
keine zweite Organisations- oder Kalenderquelle.

## Rechte und Datenschutz

Eigene Buchungen werden aus der Session-UID serverseitig gebunden. Der
Raumplaner trennt app-lokale Einzelrechte von semantischen Organigrammrollen.
Die Rechtematrix referenziert nur Rollen des öffentlichen V1-
Organisationssnapshots von `flz_organization`; Nextcloud bleibt Quelle der
aufgelösten Gruppen und
Mitgliedschaften. Standardmäßig erhalten alle Organigrammrollen außer
`flz-AS` und `flz-ASN-*` Lese-, Eigenbuchungs- und Freititelrechte. Ein
fehlender, deaktivierter, inkompatibler oder ungültiger Snapshot sowie eine
ungültige Zuordnung sperren reguläre Zugriffe — dokumentierte Ausnahme
(Entscheidung Simon, 29.11.2026, `docs/standalone-manifest.md` Abschnitt 5):
Ohne gültigem Snapshot gewährt die native Nextcloud-App-Aktivierung
(`IAppManager::isEnabledForUser`) serverseitig die Nutzungsrechte Lesen,
eigene Buchungen verwalten und Freititel lesen; Raumverwaltung, Fremdeingriff,
Rechtematrix, Retention und Admin-Vollzugriff bleiben fail-closed. LocalBase
ist keine zweite Rollenquelle. Organisationskräfte verwalten
ausschließlich eigene Buchungen, sofern ihnen nicht das getrennte,
risikoskopgeschützte Fremdeingriffsrecht zugeordnet ist. Der höchstens 24
Stunden freigegebene Adminpfad bleibt die ausdrücklich dokumentierte Ausnahme
für die Verwaltung aller Buchungen.

Raumstammdaten werden über einen eigenen Endpunkt ohne Buchungsdaten
projiziert. Native Nextcloud-Administrationskonten und standardmäßig das
Sekretariat dürfen sie verwalten; daraus entsteht weder Buchungsleserecht noch
fachlicher Admin-Vollzugriff. Datenschutzbeauftragte verwalten Rechtematrix,
Eingriffsaudit, Retention und Holds sowie temporäre Adminfreigaben im getrennten
App-Einstellungstab.

Das Fremdeingriffsrecht ist eine app-lokale Berechtigung und keine
Organigrammrolle. Standardmäßig ist es Sekretariat, (stellvertretenden)
Büroleitungen, (stellvertretender) PDL und Geschäftsführung zugeordnet; die
DPO-geschützte Rechtematrix kann diese Zuordnung auf andere vorhandene
semantische Rollen ändern. Das Recht ist ausdrücklich kein Ersatz für den
getrennten, höchstens 24 Stunden gültigen technischen Admin-Vollzugriff.
Jeder solche Eingriff setzt eine vorab
angegebene Begründung voraus und muss app-lokal auditierbar sein. Die
betroffene buchende Person erhält über den nativen Nextcloud-Mechanismus eine
datensparsame Benachrichtigung: alter und, soweit anwendbar, neuer Raum und
Zeitraum sowie die Begründung. Namen oder Inhalte anderer Personen und
Buchungen und weitere Buchungsdaten werden nicht mitgeteilt.

Der Fremdeingriff besitzt zusätzlich einen serverseitigen
`SecretariatForeignBookingInterventionGuard`. Er kombiniert die aktuelle
Session, eine tatsächlich fremde Zielbuchung, das app-lokale
Fremdeingriffsrecht und den öffentlichen V1-Risikoscope
`flzrooms.secretariat_foreign_booking_intervention` des optionalen
Datenschutz-Centers. Fehlender oder deaktivierter Provider, ausbleibende
Antwort, Deny, Vertragsinkompatibilität und Providerfehler bleiben
fail-closed. Das Datenschutz-Center liefert dabei weder Kunden-, Policy-,
Vereinbarungs- noch DPO-Details. Die Buchungsänderung beziehungsweise
-löschung, der append-only Nachweis und die persistente Outbox werden in einer
Datenbanktransaktion gespeichert. Audit- oder Outbox-Schreibfehler rollen die
Fachmutation zurück; ein Fehler der erst nach dem Commit versuchten nativen
Benachrichtigung lässt die Änderung bestehen und wird aus der Queue genau nach
5 Minuten, 1 Stunde und 24 Stunden wiederholt. Erfolgreiche Queuezeilen werden
sofort gelöscht. Für dauerhaft fehlgeschlagene Zustellungen gilt standardmäßig
eine Frist von 30 Tagen ab dauerhaftem Fehler, für das Eingriffsaudit ein
Kalenderjahr ab Eingriff. Das Audit enthält weder Titel noch Zweck oder
Eigentümer-UID. Ausschließlich `Datenschutzbeauftragte` dürfen beide Fristen
im app-lokalen Einstellungstab als neue Revision ändern: Audit 30 bis 1095
ganze Tage oder ein bis drei Kalenderjahre, Fehlernachweis ein bis 365 ganze
Tage. Die aktuelle Revision gilt ausdrücklich auch für vorhandene Datensätze;
eine Verkürzung kann beim nächsten Joblauf eine frühere vollständige Löschung
bewirken. Job, Vorschau und persönliche Auskunft beziehen diese Fristen aus
derselben `RoomRetentionPolicyService`-Historie. Native Nextcloud-Schreibsperre
und erwartete Revision schützen gleichzeitige Konfigurationsänderungen;
ungültige, unberechtigte und veraltete Änderungen bleiben ohne Nebenwirkung.
Die getrennte Buchungsfrist behält ihren ursprünglichen triggergebundenen
Revisionsvertrag. Die Audit-API ist nur für
`Datenschutzbeauftragte` lesbar; ein Betriebsratszugriff wird nicht als
Produktrolle hardcodiert. Normale Raumansicht, eigene Buchungen und der
getrennte temporäre Admin-Vollzugriff verwenden den Scopevertrag nicht.

Der temporäre fachliche Admin-Vollzugriff wird ausschließlich von Mitgliedern
der kanonischen Nextcloud-Gruppe `Datenschutzbeauftragte` erteilt und
widerrufen. Nativer Adminstatus allein erteilt weder Vollzugriff noch Zugriff
auf Freigabehistorie oder -steuerung. Ziel ist immer ein aktuell von
Nextcloud bestätigtes Administrationskonto; die app-lokale Freigabe gilt
höchstens 24 Stunden und wird bei Ablauf, Widerruf, Verlust des nativen
Adminstatus oder Prüffehlern deny by default unwirksam. Die Steuerung liegt
rollenabhängig in der Hauptoberfläche. Der Eintrittshinweis erscheint nur für
native Administrationskonten ohne aktive Freigabe; ein Direktlink wird nur
bei zusätzlicher Datenschutzrolle gerendert.

Für die direkte Abstimmung sind buchende Person und frei eingegebener Zweck
erforderlich und für berechtigte Organisationskräfte sichtbar. Der Freititel
wird serverseitig ausschließlich Konten mit dem eigenständigen
`booking.title.read`-Recht ausgegeben; standardmäßig sind dies alle
Organigrammrollen außer AS und ASN.
Zweck und Titel bleiben freie Eingaben, weil ein abschließender Zweckkatalog
den Planungsbedarf nicht abbildet. Die Oberfläche muss deshalb sichtbar zur
Datenminimierung auffordern und Namen, Gesundheits-, Fall- sowie andere
unnötige Drittpersonenangaben ausdrücklich ausschließen.

Organisationszuordnung, Seiten-/API-Zugriff, Freititelprojektion,
Fremdeingriffsrecht, Begründungs- und Auditpflicht sowie persistente
Benachrichtigungswiederholung sind serverseitig umgesetzt. Die reale
Nextcloud-Runtimeabnahme von Migration, nativer Benachrichtigung und Jobs
bleibt ein Release-Gate. Der Datenschutzprovider liefert weiterhin nur
app-eigene, typisierte Buchungsbezüge und redigiert freie Titel.

Der kanonische Policykatalog liegt unter
`resources/privacy-processing.json`. Der optionale
`RoomProcessingMetadataProvider` liest ausschließlich diese feste app-eigene
Datei und registriert sie lazy über den öffentlichen V1-Vertrag von
`flz_data_protection`. Der Katalog umfasst die Verarbeitung von
Raumbuchungen, der temporären Adminfreigabehistorie und der persönlichen
Admin-Kartenanordnung. Er enthält keine Laufzeitdatensätze und führt keine
Retention-Maßnahme aus. Als auslieferbare Metadatenquelle enthält er keine
kunden- oder instanzspezifische Rechtsgrundlage, verantwortliche Organisation,
Vereinbarung oder Evidenz. Diese Zuordnung wird je Installation außerhalb des
Produktpakets dokumentiert; ihr Fehlen wird nicht durch technische Defaults
ersetzt.

Für beendete Raumbuchungen gilt ein Jahr ab Buchungsende als administrativ
konfigurierbarer Standardwert. Mitglieder der Nextcloud-Gruppe
`Datenschutzbeauftragte` dürfen die Buchungsfrist innerhalb von 30 Tagen bis
drei Jahren verkürzen oder verlängern; eine neue, nicht rückdatierte Revision
wird für Buchungen anhand der bei ihrem ursprünglichen Buchungsende wirksamen
Policy ausgewertet. Derselbe versionierte Konfigurationsvertrag führt für die
Adminfreigabehistorie unveränderlich sechs Monate ab ihrem tatsächlichen Ende
als empfohlenen Standardwert. Jede Änderung enthält Revision,
Wirksamkeitszeitpunkt und Akteur; abgewiesene, veraltete oder beschädigte
Änderungen verändern die Historie nicht. Die Policyänderung wird mindestens
24 Monate auditierbar gehalten und mindestens jährlich durch diese Gruppe
überprüft. Bis zur ersten dokumentierten Konfiguration oder Prüfung gilt der
Review als fällig.
Nach Fristablauf wird die Buchung vollständig gelöscht; es verbleibt weder
ein anonymisierter Rest noch eine Statistik. Eine aktive rechtliche oder
datenschutzrechtliche Sperre blockiert die Löschung, begrenzt die Nutzung auf
den dokumentierten Sperrzweck und darf nur durch `Datenschutzbeauftragte`
begründet und auditiert aufgehoben werden. Nach einem Restore wird die Frist
vom ursprünglichen Buchungsende neu bewertet und eine abgelaufene ungesperrte
Buchung erneut zur Löschung eingeplant.

Der öffentliche V1-Provider bleibt eine read-only Vorschau ohne
`execute()`-Methode. Der getrennte V2-Provider bietet die beiden ausdrücklich
versionierten DELETE-Policies `room_booking_delete` und
`temporary_admin_access_history_delete` an. Er ermittelt Kandidaten aus den
app-eigenen Repositories, prüft Policyversion, Fälligkeit, Ausführungstoken,
aktuellen Datensatz und Hold unmittelbar vor der Mutation erneut und löscht
nur innerhalb der app-eigenen Transaktionsgrenze. Veraltete, manipulierte,
zwischenzeitlich geänderte oder gesperrte Kandidaten werden ohne verbotene
Nebenwirkung abgewiesen.

Die Ausführung startet im Datenschutz-Center standardmäßig deaktiviert. Nur
native Nextcloud-Administration kann sie über die dortige technische
Aktivierungsrevision ein- oder ausschalten. Kundenlokale Rechtsgrundlagen,
Betriebs- oder Dienstvereinbarungen, DPO-/Betriebsratsbestätigungen und
Evidenzreferenzen sind weder Felder dieser Aktivierung noch technische
DELETE-Gates. Fail-closed bleiben dagegen fehlende, deaktivierte, zukünftige,
fällige oder beschädigte Aktivierung, nicht aktuelle Backup-/Restore-
Prüfzeitpunkte, unzulässige Backupgrenzen, Policy- oder
Providerinkompatibilität, Holds, Integritäts- und Nebenläufigkeitskonflikte
sowie nicht atomar ausführbare Löschungen. Die technische Backupgrenze liegt
bei 1 bis 365 Tagen plus 0 bis 5 Tagen Puffer; der nächste technische
Prüftermin darf höchstens ein Jahr entfernt liegen.

V1 und V2 registrieren sich lazy über die öffentlichen Verträge von
`flz_data_protection`. Die app-eigene Abfrage und Löschung bleiben
Eigentum des Raumplaners; UID, freier Titel und Zweck verlassen den
Retentionpfad nicht. Ein fehlendes, deaktiviertes oder inkompatibles
Datenschutz-Center ist ein expliziter Standalone-Zustand, in dem keine
automatische Löschung läuft, und kein Anlass für einen LocalBase-, SQL- oder
Reflection-Fallback. Die reale Datenbank-, Migrations-, Job-,
Nebenläufigkeits- und Restore-Abnahme des V2-Piloten steht noch aus; aus den
lokalen Unit- und Contract-Tests folgt kein Releaseurteil.

Die Katalogwerte sind die künftige kanonische Policyquelle. Die bestehenden
Projektionen in `RoomPersonalDataProvider` und `RoomRetentionProvider` bleiben
im ersten Consumer-Schritt unverändert; ihre Ableitung aus dem Katalog ist ein
gesonderter Rolloutschritt. Ein tatsächlich gespeicherter `IUserConfig`-Wert
`admin_dashboard_layout` wird inzwischen subjectgebunden und mit
verständlichen Kartenbezeichnungen ausgegeben. Fremde Layoutwerte und das nur
berechnete Standardlayout bleiben ausgeschlossen. Die Layoutpräferenz hat
keine eigene zeitliche Aufbewahrungsfrist: Sie wird beim ausdrücklichen Reset
durch die jeweilige Kontoinhaberin oder den jeweiligen Kontoinhaber, bei
Löschung dieses Nextcloud-Kontos oder bei Deinstallation der App gelöscht.
Nur das betroffene Konto darf seinen Wert zurücksetzen; weder native
Administration noch Mitglieder von `Datenschutzbeauftragte` dürfen fremde
Layouts zurücksetzen. Der bestehende Service kann den Wert derzeit nur lesen
und speichern. Ein selbstautorisierter Reset-Endpunkt sowie die verifizierte
Anbindung an Konto- und App-Lifecycle-Auslöser sind daher noch umzusetzen;
Backup- und Restore-Verhalten bleiben bis zu einer eigenen Entscheidung
offen.
