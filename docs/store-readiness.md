# Store-Readiness und Umbenennungsmatrix (ROOM-STORE-01/02)

Stand: 27. November 2026. Erhoben als Grundlage für das Rebranding zu
**Filzmann Rooms**; die zeitabhängigen Store-Vorgaben werden vor jedem Release
Candidate erneut gegen die offiziellen Quellen verifiziert.

## Offizielle Store-Anforderungen (Quellen, abgerufen 27.11.2026)

- Nextcloud App Store Rules / Publishing: <https://docs.nextcloud.com/server/stable/developer_manual/app/publishing.html>
- App Developer Guide (appstore): <https://github.com/nextcloud/appstore/blob/master/docs/developer.rst>

Kernvorgaben daraus:

- App-ID: eindeutig, lowercase, alphanumerisch (Start mit Buchstabe); sichtbarer
  Name und Beschreibung in `info.xml` vollständig und korrekt.
- Lizenz muss App-Store-kompatibel sein (AGPL wie bisher).
- Paket als Archiv (tar.gz) aus genau einer App-Wurzel; keine Entwicklungsdateien,
  Secrets oder privaten Schlüssel; `info.xml` valide und vollständig.
- Code-Signing über Nextcloud-Zertifikat (`occ appstore:register`/`sign`) —
  erst als eigener späterer Freigabeschritt (ROOM-STORE-08), hier nur vorbereitet.
- Review-Prozess des App Store; Alpha/Beta-Kanäle möglich.
- Unterstützte Nextcloud-Versionen in `info.xml` (`min-version`/`max-version`)
  gemäß belegter Kompatibilitätsmatrix.

## Umbenennungsmatrix (festgelegt 27.11.2026)

| Objekt | heute | Ziel |
| --- | --- | --- |
| App-ID | `flzrooms` | `flzrooms` |
| Sichtbarer Name | Filzmann Rooms | **Filzmann Rooms** |
| PHP-Namespace | `OCA\FlzRooms` | `OCA\FlzRooms` |
| JS-Global | `OCA.FlzRooms` / `window.FlzRooms` | `OCA.FlzRooms` |
| CSS/DOM-Präfix | `flz-room-*` | `flz-rooms-*` |
| Routen | `/apps/flzrooms/...` | `/apps/flzrooms/...` |
| l10n-Domain | `flzrooms` | `flzrooms` |
| AppConfig-/Config-Keys | `flzrooms_*` | `flzrooms_*` |
| occ-Kommandos | `flzrooms:*` | `flzrooms:*` |
| Repositorium/Archiv | `nextcloud-flzrooms` | `nextcloud-flzrooms` (Umbenennung als eigener Schritt) |

Inventar: 87 produktive Dateien (ohne tests) tragen heute `flzrooms`/`FlzRooms`/
`Flzroom`-Bezüge; CSS/JS zusätzlich `flz-room`-Präfixe. Erhaltungsbedarf:
Entwicklungsphase ohne produktiven Bestand — Fresh Install/Reinstall ist der
kanonische Weg; Rückbau = Reinstall auf Ziel-ID. Consumer anderer Repositories
werden nur in jeweils separat freigegebenen Aufträgen angepasst (ROOM-STORE-04).

## Umsetzungsstand ROOM-STORE-04 (29.11.2026)

Die Matrix wurde im Repo `flzroom` (Branch `feat/rebrand-flzrooms`)
vollständig umgesetzt: App-ID `flzrooms`, Name „Filzmann Rooms“, Namespace
`FlzRooms`, JS-Global `OCA.FlzRooms`, Routen `/apps/flzrooms/...`,
l10n-Domain `flzrooms`, Config-Keys `flzrooms_*`, occ `flzrooms:*`,
Kategorie-A-Bundle neu gebaut. Ebenfalls umbenannt (öffentliche Verträge,
Freigabe Simon): Risk-Scope `flzrooms.secretariat_foreign_booking_intervention`,
Providerlabel `flzrooms:RoomAccessService`, privacy-`processing_id`s mit
Präfix `flzrooms.`. **Ausnahmen (bewusst nicht umbenannt):**
DB-Tabellen `flz_room_*` (interne Identifier, keine Produktidentität),
CSS-/DOM-Präfix `flz-room-*`,
Repo-/Archivname `nextcloud-flzrooms` (eigener Schritt), Verzeichnisname,
DDEV-Mount.
Consumer-Folgeaufgaben siehe ROADMAP.md.

## DDEV-Verifikation des Mount-/App-ID-Wechsels (29.11.2026)

Nach `ddev restart` mit umgestelltem Mount (`docker inspect`: Host `…/flzroom`
→ Container `/var/www/html/html/custom_apps/flzrooms`):

- `occ app:list` zeigt `flzrooms: 0.13.1-rc.1` (disabled); alte ID `flzroom` nicht mehr gelistet.
- `occ app:enable flzrooms` frisch erfolgreich (Migrationen liefen fehlerfrei), `occ status`: NC 35.0.3, `needsDbUpgrade: false`.
- App-Route `https://nextcloud-dev.ddev.site/apps/flzrooms/` → HTTP 401 (Route registriert, Auth greift).
- Statische Assets über HTTPS mit korrektem Content-Type: `/custom_apps/flzrooms/css/style.css` → 200 `text/css`; `/custom_apps/flzrooms/js/main.js` und `js/admin.js` → 200 `text/javascript`.

## Store-Kandidat rc-gate-2026-12-03 (03.12.2026)

`scripts/build-app-store-candidate.sh --app flzrooms --label rc-gate-2026-12-03`
aus sauberem Commit 59951c5: alle Maschinenprüfungen OK (Archivwurzel
`flzrooms/` = App-ID, keine Entwicklungsdateien, AGPL-Lizenz, l10n-Kataloge,
kein LocalBase-Bezug, Handbuch-Vertrag vollständig, PHP-Lint, Handbuch-PDF
im Paket, Bilder seitenhoch skaliert). Artefakt + Evidence:
`dist/flzrooms-store-rc-gate-2026-12-03.tar.gz(.evidence.json)`.
Das Builder-Skript löst `--app` inzwischen über `config/workspace-repositories.tsv`
auf (App-ID `flzrooms` ↔ Repo-Pfad `flzroom`). Processing-IDs sind wieder
schema-konform ohne Punkt-Präfix (siehe CHANGELOG Unreleased).

## Stand 2026-12-08 (Signierung nc35-rc20261208-02)

- Store-Kandidat frisch gebaut aus HEAD `3d78d9f` (Repo `flzroom`, Arbeitsbaum clean; Gate exit 0, alle Maschinenprüfungen OK): `dist/flzrooms-store-nc35-rc20261208-02.tar.gz`, SHA-256 `23a601752da5684aadd3cd5ef2f72f1e69f594190546e42a4a44bdae4f7aa16e`, Evidence `dist/flzrooms-store-nc35-rc20261208-02.evidence.json`.
- Signierung in DDEV (NC 35.0.3.2) mit `occ integrity:sign-app` (privateKey `~/.nextcloud/certificates/flzroom.key` — Pubkey-Match gegen crt/CSR verifiziert — + `flzrooms.crt` aus PR #1507, SHA-256 `46d5371e54e3ba0916ff4573bb6471daa1e0a54830cd86fa03c0067ddf3bccb8`, identisch mit upstream master): signiertes Archiv `dist/flzrooms-store-nc35-rc20261208-02-signed.tar.gz`, SHA-256 `a333a51ac2e20f51c6a614ffd24d9ab7b7ecd52116ea7f7fcc89908d48271a0c`, 203 Dateien, signiert 2026-12-08T13:59:04Z (reproduzierbar, SOURCE_DATE_EPOCH=1796672476 = Commit-Epoche), Evidence `dist/flzrooms-store-nc35-rc20261208-02-signed.tar.gz.evidence.json`.
- Verifikation: alle 156 Hashes aus `appinfo/signature.json` sha512-match (mismatches=0); Negativtest (Tamper an `appinfo/info.xml`) erkannt (mismatches=1), nach Restore wieder 0. Log: `/home/filzmann/br-compat-gate/work/buildsign-20261208-02.log`.
- Verbleibend (eigene Freigabeschritte, Simon): App-Registrierung/Store-Upload, GitHub-Release. ROOM-STORE-08 bleibt bis dahin offen.

## Stand 2026-12-08 (Store-Upload-Versuch nc35-rc20261208-02)

- Release-POST `POST /api/v1/apps/releases` für 0.13.4 mit Kandidat `-02`: **HTTP 200, kein 201** — die Version 0.13.4 ist bereits seit 2026-12-04 im Store (altes Archiv); der Store überschreibt bestehende Versionen nicht.
- Store-Seite listet weiterhin 0.13.4 (geprüft 2026-12-08). Kandidat `-02` (SHA-256 `a333a51a…`) liegt signiert bereit.
- Offene Entscheidung (Simon): bestehende Version 0.13.4 stehen lassen oder Versions-Bump (z. B. 0.13.5) + Rebuild + Re-Sign + neuer POST. ROOM-STORE-08 bleibt bis zur Entscheidung offen.

## Stand 2026-12-08 (Store-Release 0.13.5 — LIVE nach Versions-Bump)

- Store-POST für 0.13.4 mit Kandidat `-02` war HTTP 200 (Version existierte seit 04.12., kein Overwrite) → Entscheidung Simon: Bump.
- Version 0.13.5 in info.xml + CHANGELOG (Commit `ea8bace`); Kandidat `dist/flzrooms-store-nc35-rc20261208-03.tar.gz` aus `ea8bace` gebaut (Gate exit 0), in DDEV signiert: `dist/flzrooms-store-nc35-rc20261208-03-signed.tar.gz`, SHA-256 `64f16b9e…` (vollständig in Evidence), sha512-Hashes verifiziert + Tamper-Negativtest bestanden, Release-Signatur gegen crt Verified OK.
- GitHub-Release v0.13.5 angelegt (Asset HTTP 200). Store-Release-POST `POST /api/v1/apps/releases`: **HTTP 201** am 2026-12-08 (neuer Account-API-Token nach Rotation).
- Store-Seite `https://apps.nextcloud.com/apps/flzrooms` listet **0.13.5** (geprüft 2026-12-08). ROOM-STORE-08 damit erledigt.
