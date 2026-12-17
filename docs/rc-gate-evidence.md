# Release-Candidate-Gate Evidence – Filzmann Rooms (ROOM-STORE-07)

Stand: 29. November 2026 | Branch `feat/rc-gate-flzrooms` | definierter Commit
`23d04508417daddf35378cb27065e8188340e53f` (Merge `feat/rebrand-flzrooms`,
identisch mit `main` zum Gate-Zeitpunkt). Dieser Index erweitert
`docs/release-evidence.md` um die Paket-/Installations-/Versionsgates und
vermeidet Doppelungen: Abschnitt 6 in `release-evidence.md` bleibt die Quelle
für Test-Nachweise.

## (1) Reproduzierbarer Build aus definiertem Commit mit Lock-Dateien

- **Command:** `bash scripts/build-app-store-candidate.sh --app flzrooms --label rc-gate-1` (Parent-Workspace; `--commit` default = HEAD `23d0450`) und zweiter Lauf `--label rc-gate-2` — Exit 0, alle 10 Maschinenprüfungen OK.
- **Reproduzierbarkeit:** beide Läufe liefern bytegleiche Archive
  (`cmp` OK), SHA-256 `d5e96ff55a9e2d5e00324796bf354766edd21a98adc307c31acf9d811ef051e1`,
  167→164 Dateien nach Ausschluss der Root-Steuerung (siehe (4)),
  `SOURCE_DATE_EPOCH` = Commit-Zeit 1795965785 über `create-reproducible-tar-gz.sh`.
- **Artefakte:** `dist/flzrooms-store-rc-gate-1.tar.gz` +
  `dist/flzrooms-store-rc-gate-1.evidence.json` (+ `.sha256`) im Parent-Workspace.
- **Lock-Dateien im Paket:** `vendor/flz-shared/flz-shared.lock.json` (PHP-Kategorie-A,
  sha256-gepinnt) und `js/shared/flz-shared.lock.json` (Browser) — im Archiv
  enthalten (`tar -tzf`).
- **Bekannte Abweichung:** die App-Wurzel heißt im Workspace `flzroom/`, die
  App-ID `flzrooms` (bewusste Ausnahme, ROOM-STORE-02-Folgeaufgabe). Der Build
  wurde daher mit einem temporären Symlink `flzrooms -> flzroom` im Parent
  ausgeführt (danach entfernt); App-ID-Prüfung gegen `info.xml` griff normal.

## (2) Vollständige Produktionsartefakte

Im Archiv (eine Wurzel `flzrooms/`): `appinfo/info.xml` + `routes.php`,
`lib/` (61 PHP-Klassen, PHP-Lint OK), `templates/`, `js/` inkl. gebündeltem
Kategorie-A-Bundle `js/shared/`, `css/`, `img/`, `l10n/` (`en.json`/`en.js`),
`resources/privacy-processing.json`, `vendor/flz-shared/` inkl. erzeugtem
Composer-Autoloader, `LICENSE`, `README.md`, `CHANGELOG.md`, `docs/`.

## (3) Lizenzinventar

- App-Lizenz: `LICENSE` = GNU AFFERO GENERAL PUBLIC LICENSE v3; `info.xml`
  `<licence>agpl</licence>` (Build-Check OK).
- Gebündelte Kategorie-A-Lizenzen im Paket: `vendor/flz-shared/LICENSE` und
  `js/shared/LICENSE` (je AGPL-3.0-or-later, aus `flz_shared`), plus
  `vendor/flz-shared/php/vendor/composer/LICENSE` (Composer-Plattformlizenz).
- Content-Scan des entpackten Archivs: keine `PRIVATE KEY`-/CSR-Muster
  (`grep -rIl "PRIVATE KEY\|BEGIN CERTIFICATE REQUEST"` → 0 Treffer, Exit 1).

## (4) Ausschluss von Entwicklungsdateien/Tests/Secrets/privaten Schlüsseln/Root-Steuerung

- Erste Build-Läufe zeigten eine **Lücke**: `AGENTS.md` und `ROADMAP.md`
  (Root-Steuerung/Planung) gelangten in das Archiv. Behebung (neue
  Fehlerklasse, minimal): `scripts/build-app-store-candidate.sh` im Parent
  schließt `AGENTS.md` und `ROADMAP.md` aus und prüft deren Abwesenheit jetzt
  als eigene Maschinenprüfung („keine Entwicklungsdateien/Tests/Root-Steuerung
  im Paket" OK).
- Rebuild: `tar -tzf` enthält keine `tests/`, `.git`, `.agents`, `.vibe`,
  `.codex`, `node_modules`, `dist`, `build`, `*.log`, `*.csr`, `*.key`,
  `*.pem`, `id_rsa`, `secrets.*`, `.env`, keine Symlinks (Find-Scan Exit 1 =
  keine Treffer).
- Private Schlüssel unter `~/.nextcloud/certificates/` wurden zu keinem
  Zeitpunkt gelesen oder verwendet.

## (5) Saubere Installation in lokaler DDEV-Instanz (ohne andere Filzmann-App aktiv)

Dev-Instanz `nextcloud-dev` (Nextcloud 35.0.3.2, PHP 8.4), alle Commands mit
Exit-Codes:

| Command | Ergebnis | Exit |
| --- | --- | --- |
| `ddev exec php html/occ app:disable flzrooms` | `flzrooms 0.13.1-rc.1 disabled` | 0 |
| `ddev exec php html/occ app:remove flzrooms` | Uninstall-Steps liefen; **Achtung:** löscht das DDEV-Mount-Verzeichnis (siehe Vorfall unten) | 0 |
| `ddev exec php html/occ app:disable flz_organization` | disabled | 0 |
| `ddev exec php html/occ app:disable flz_data_protection` | disabled | 0 |
| `ddev exec php html/occ app:enable flzrooms` (nach Wiederherstellung des Mounts + `ddev restart`) | `flzrooms 0.13.1-rc.1 enabled` — Fresh Install mit Migrationen | 0 |
| `ddev exec php html/occ status` | `installed: true`, `needsDbUpgrade: false`, NC 35.0.3.2 | 0 |
| `ddev exec php html/occ app:list --enabled \| grep flzrooms` | `flzrooms: 0.13.1-rc.1` (keine weitere flz-App außer unabhängigen Bestandteilen aktiv; `flz_organization`/`flz_data_protection` unter `--disabled`) | 0 |
| `curl -sk https://nextcloud-dev.ddev.site/apps/flzrooms/` | HTTP 401 (Route existiert, auth-geschützt) | 0 |
| `curl -sk …/custom_apps/flzrooms/css/style.css` | HTTP 200 `text/css` | 0 |
| `curl -sk …/custom_apps/flzrooms/css/organization-admin.css` | HTTP 200 `text/css` | 0 |
| `curl -sk …/custom_apps/flzrooms/js/main.js` | HTTP 200 `text/javascript` | 0 |
| `curl -sk …/custom_apps/flzrooms/img/app.svg` | HTTP 200 `image/svg+xml` | 0 |

**Vorfall (dokumentiert, behoben):** `occ app:remove flzrooms` löschte das
gemountete Host-Verzeichnis `flzroom/` mitsamt `.git`. Wiederherstellung durch
Clone von `github.com/Filzmann/nextcloud-flzrooms` (Remote-HEAD identisch
`23d0450`), Branch `feat/rc-gate-flzrooms` neu angelegt, `php tests/run.php`
Exit 0. Danach `ddev restart` und frisches `app:enable`. Lektion: auf
Dev-Instanzen mit Bind-Mount `app:remove` nicht erneut verwenden; Fresh
Install über disable → enable nachweisen.

## (6) Freigegebene Nextcloud-Versionsmatrix

- `appinfo/info.xml`: `<nextcloud min-version="33" max-version="35"/>`, PHP
  `min-version="8.3"`; `xmllint --noout appinfo/info.xml` Exit 0.
- `php scripts/validate-nextcloud-support-range.php flzroom/appinfo/info.xml flzrooms 33 35` Exit 0.
- `php tests/nextcloud-compatibility-smoke.php` Exit 0.
- Runtime-Nachweis: Installation auf Nextcloud 35.0.3.2 (oberes Matrixende) grün
  siehe (5).

## (7) Signing-Vorbereitung ohne Zertifikatsantrag/Schlüsselzugriff

- Evidence-JSON des Kandidaten deklariert: `"signing": "separates menschlich
  freizugebendes Delivery-Ereignis (kein Schlüssel im Workflow)"`.
- Kein Zertifikatsantrag gestellt, kein CSR erzeugt, kein Zugriff auf
  `~/.nextcloud/certificates/` (weder `flzroom.key` noch `flzrooms.csr`).
- Zertifikatsantrag/Signierung/Upload bleiben ROOM-STORE-08 (separate
  Freigaben; offener PR #1507 muss vor Merge auf `flzrooms` korrigiert werden).

## Lokale Checks zum Gate-Zeitpunkt

- `php tests/run.php` Exit 0; `node tests/run-js.mjs` Exit 0
- `xmllint --noout appinfo/info.xml` Exit 0
- Parent `env -u CI bash scripts/check-fast` Exit 0 (enthält u. a.
  `tests/check-reproducible-release-archive.sh` „Reproduzierbarer
  Release-Archivvertrag: OK")
- `git diff --check` sauber
