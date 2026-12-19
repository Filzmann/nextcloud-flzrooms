# Filzmann Rooms

Monatliche Raumbelegung und kollisionsfreie Raumbuchungen.

## Für Anwenderinnen und Anwender

Sie öffnen die App über das App-Menü oben in Nextcloud. Der Raumkalender
zeigt alle aktiven Räume und Buchungen des gewählten Monats in einer Matrix:
Tage stehen in den Zeilen, Räume in den Spalten. Über den Monatswähler
wechseln Sie den Monat.

![Monatsübersicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

Über das Plus in einer freien Zelle legen Sie eine Buchung an. Über den
Stift an einer eigenen Buchung bearbeiten Sie diese wieder.

![Buchungsdialog mit synthetischen Demo-Daten](screenshots/bedienung.png)

Im Dialog wählen Sie Raum und Datum und tragen Beginn und Ende in
5-Minuten-Schritten ein. Zweck und Titel beschreiben nur die notwendigen
Sachangaben – die Oberfläche weist sichtbar darauf hin, keine Namen,
Gesundheits-, Fall- oder andere unnötige Drittpersonenangaben einzutragen.
Buchungen desselben Raums dürfen sich nicht überschneiden; angrenzende
Buchungen sind erlaubt.

**Datenexport „Meine Buchungen" (Art. 20 DSGVO / EU Data Act):** Über
`GET /api/export/json` oder `GET /api/export/csv` laden Sie alle Ihre eigenen
Buchungen als maschinenlesbare Datei herunter (JSON bzw. CSV mit den Spalten
`id`, `room_id`, `user_uid`, `purpose`, `title`, `starts_at`, `ends_at`). Der
Export enthält ausschließlich Ihre eigenen Buchungen; die Prüfung erfolgt
serverseitig an der angemeldeten Sitzung.

## Für Administratorinnen und Administratoren

Aktivieren Sie die App in der App-Verwaltung von Nextcloud. Als
Nextcloud-Administratorin oder -Administrator öffnen Sie **Administration →
Filzmann Rooms**, um Räume einzurichten. Für die Berechtigungsmatrix, die
Aufbewahrungsfristen und die Freigabesteuerung müssen Sie zusätzlich der
Gruppe `Datenschutzbeauftragte` angehören.

![Adminabschnitt Filzmann Rooms mit Raumverwaltung, Berechtigungsmatrix und Aufbewahrungsprüfung](screenshots/admin.png)

Beim Löschen eines Raums werden auch alle zugehörigen Buchungen gelöscht.
Die Berechtigungsmatrix zeigt Berechtigungen als Zeilen und
Organigrammrollen als Spalten; Änderungen werden erst mit
`Berechtigungen speichern` wirksam. Die Aufbewahrungsprüfung legt die
Kalenderfrist, die Adminfreigabehistorie, das Eingriffsaudit und dauerhaft
fehlgeschlagene Benachrichtigungen fest. Unter **Freigabesteuerung** können
Sie einem nativen Nextcloud-Administrationskonto für höchstens 24 Stunden
Vollzugriff auf alle Buchungen erteilen, die Freigabe vorzeitig widerrufen
und vergangene Freigaben einsehen.

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
