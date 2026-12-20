# Filzmann Rooms

Filzmann Rooms verwaltet die monatliche, zeitlich ausgerichtete Raumbelegung mit
kollisionsfreien Buchungen, Buchungstiteln und standardisierten Zwecken.

## Für Anwenderinnen und Anwender

### Belegungsplan (Hauptansicht)

Die Hauptansicht zeigt den Monat als Belegungsplan (Tage als Zeilen). Gemischte
Buchungen verschiedener Mitarbeitender sind sichtbar; manche Buchungen sind
bearbeitbar (eigene), andere read-only.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Buchung bearbeiten (Bedienung)

Über den Bearbeiten-Dialog legen Sie Buchungen an oder ändern sie: Zeitraum, Titel
und standardisierter Zweck. Kollisionen mit bestehenden Buchungen werden
abgewiesen — freie Räume werden kollisionsfrei gehalten.

![Bedienung (Buchungsdialog) mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Einrichtung

Aktivieren Sie die App. Filzmann Rooms ist alleinstehend lauffähig; optionale
Integrationen laufen über öffentliche V1-Verträge (fehlender Provider ist ein
gültiger Standalone-Zustand). Räume und Zwecke konfigurieren Sie im Admin-Bereich.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flzrooms:demo:seed` / `occ flzrooms:demo:cleanup`; zentral (de-)aktivierbar
über `flz_organization`.

### Querverträge zu anderen Apps

- **flzplaner** bucht Räume direkt bei der Schichteintragung über
  `RoomBookingRequestEvent` (V1, fail-closed: ohne Raumbuchungsdienst wird kontrolliert
  ohne Buchung eingetragen). Deshalb ist es ratsam, Rooms zusammen mit der
  Assistenzplanung zu betreiben.
- **flz_organization** liefert Raumkatalog (`RoomCatalogQueryEvent`) und
  Kalenderkontext; **flz_data_protection**/**flz_permission_matrix** bündeln
  Auskunft und Berechtigungen.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

Öffentliche V1-Grenze (kanonisch: `lib/PublicApi/V1/`, Vertragsdoku
`docs/architecture.md` in der App):

- Provider: `RoomCatalogQueryEvent` (Raumkatalog).
- Consumer: `RoomBookingRequestEvent` — Buchungsanfrage mit Kollisionsprüfung.
- `ProductFamilyCapability` (Version 1.0), Produktfamilie `flz`.
- Demo-Content-Vertrag DC-01: `flzrooms:demo:seed` / `flzrooms:demo:cleanup`.
- Fail-closed, additive Änderungen, deny by default — siehe
  `docs/contracts/public-v1-registry.md` (Parent).

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
