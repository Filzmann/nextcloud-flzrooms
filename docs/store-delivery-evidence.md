# Store-Delivery Evidence – Filzmann Rooms (ROOM-STORE-08)

Stand: 30. November 2026

## 1. Zertifikat
- Zertifikats-PR nextcloud/app-certificate-requests #1507 MERGED am 2026-11-30, Checks grün (validate-csr-cn, validate-folders, DCO).
- Zertifikat `~/.nextcloud/certificates/flzrooms.crt`, CN=flzrooms, gültig bis 2037-03-07, chmod 600. Signing-Key für flzrooms ist `~/.nextcloud/certificates/flzroom.key` (Legacy-Name, Modulus-Match verifiziert). Niemals Keys in Repo/Doku.

## 2. Signiertes Store-Paket (aktuell: store-2 — siehe Abschnitt 3a)
- **Aktuelles Paket:** `/tmp/storesign/dist/flzrooms-store-flzrooms-store-2-signed.tar.gz` (Repo-Stand Commit 86732bb, Version 0.13.1-rc.1 aus `appinfo/info.xml`)
- **SHA-256 (store-2):** `d1e74d43f61bbee52f226e43d8093faf361eb7cfe6adc7fad846dcc55aaa3f93`
- **Verworfen (store-1):** `/tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz`, SHA-256 `f05ac921881a084189b8472f1d4c35683b3c6d3ee1009c42794db86a4f5787be` — defekte `appinfo/signature.json`, siehe Abschnitt 3a.
- Signierung: reproduzierbarer Build (`scripts/build-app-store-candidate.sh` + `create-reproducible-tar-gz.sh`, `SOURCE_DATE_EPOCH`=Commit-Zeit 1795987211), dann in DDEV (nextcloud-dev) `ddev exec -d /var/www/html/html php occ integrity:sign-app --path=<entpacktes App-Verzeichnis> --privateKey=... --certificate=...` — **wichtig: das entpackte App-Verzeichnis signieren, nicht das tar.gz** (sonst landen die Hash-Pfade mit `flzrooms/`-Präfix in der signature.json, siehe 3a). NC 35 hat kein `appstore:sign`. `signature.json` liegt im Verzeichnis, danach repack. Keine Schlüssel im Repo/Workflow.

## 3. GitHub-Release (Download-Quelle für den Store)
- **Aktueller Release-Tag `store-2`** in Filzmann/nextcloud-flzrooms: https://github.com/Filzmann/nextcloud-flzrooms/releases/download/store-2/flzrooms-store-flzrooms-store-2-signed.tar.gz
- Download-URL per curl verifiziert: HTTP 200 am 2026-11-30.
- Release-Signatur store-2 (base64 sha512, `openssl dgst -sha512 -sign ~/.nextcloud/certificates/flzroom.key <tar.gz> | openssl base64 -A`): `/tmp/sig-flzrooms-store-2.txt` (Wert beim Store-Release hinterlegt; öffentlich einsehbar im Store-API-Feld `releases[].signature`).
- Älterer Tag `store-1` (defektes Paket, nicht mehr referenziert): https://github.com/Filzmann/nextcloud-flzrooms/releases/download/store-1/flzrooms-store-flzrooms-store-1-signed.tar.gz

### 3a. Korrektur am 2026-11-30: signature.json-Pfadpräfix (store-1 → store-2)
- **Befund:** Beim Store-Install-Test in DDEV (`occ app:install flzrooms --allow-unstable` nach Umbiegen der apps_paths auf einen Test-Pfad) schlug `occ integrity:check-app flzrooms` mit FILE_MISSING für alle 131 Dateien fehl. Ursache: `occ integrity:sign-app --path=<tar.gz>` signierte die tar-internen Pfade **mit** `flzrooms/`-Präfix; nach dem Entpacken stimmen die Hash-Keys nicht mehr zu den relativen Pfaden.
- **Fix:** App-Verzeichnis entpacken, `appinfo/signature.json` entfernen, `occ integrity:sign-app --path=<verzeichnis>` ausführen (Hash-Keys ohne Präfix, 131 Dateien), reproduzierbar repacken (store-2). Verifiziert: `occ integrity:check-app flzrooms` Exit 0 nach frischem Entpacken.
- flzcalendar und flzurlaub waren nicht betroffen (deren signature.json-Keys sind unpräfixiert; `integrity:check-app` Exit 0 nach Store-Install).
- **Store-seitig nachzuziehen:** Release im Developer-Dashboard auf die store-2-URL + neue Release-Signatur aktualisieren.

## 4. Store-Registrierung und -Freigabe
- App registriert über https://apps.nextcloud.com/developer/apps/new (App-ID `flzrooms`, Zertifikat + ID-Signatur `echo -n "flzrooms" | openssl dgst -sha512 -sign <key> | openssl base64 -A`).
- Store-Seite: https://apps.nextcloud.com/apps/flzrooms → HTTP 200 am 2026-11-30.
- Öffentliche Store-API https://apps.nextcloud.com/api/v1/apps.json listet flzrooms mit Release `version=0.13.1-rc.1`, `rawPlatformVersionSpec` `">=33 <=35"`, `licenses=["agpl"]`, `isNightly=false`, `signatureDigest=sha512`, `created=2026-11-30T15:58:14.327853Z`.
- Freigabe-Zeitpunkt: 2026-11-30T15:58:14.327853Z (Eintrag in apps.json = freigegeben).

## 5. Nightly vs. Stable
- Aktuelles Release ist `isNightly=false` → Stable-Kanal. Nightly-/Dev-Kanal später über separat freigegebene Nightly-Releases (Store-UI-Kennzeichnung bzw. Dev-Versionsschema); noch nicht eingerichtet, bewusst offen.

## 6. Reproduktionsbefehle

### Zertifikat
```bash
# Zertifikats-PR mergen und Checks prüfen
gh pr view 1507 --repo nextcloud/app-certificate-requests --json state,statusCheckRollup --jq '{state, checks: [.statusCheckRollup[] | select(.name | test("validate-csr-cn|validate-folders|DCO")) | {name, conclusion}]}'

# Zertifikat prüfen
openssl x509 -in ~/.nextcloud/certificates/flzrooms.crt -noout -subject -enddate
openssl x509 -in ~/.nextcloud/certificates/flzrooms.crt -noout -modulus | openssl md5
openssl rsa -in ~/.nextcloud/certificates/flzroom.key -noout -modulus | openssl md5

# Dateiberechtigungen
stat -c '%a %n' ~/.nextcloud/certificates/flzrooms.crt
```

### Signiertes Store-Paket
```bash
# Reproduzierbaren Build erstellen
bash scripts/build-app-store-candidate.sh --app flzrooms --label flzrooms-store-1 --commit 86732bb
SOURCE_DATE_EPOCH=$(git show -s --format=%ct 86732bb) bash scripts/create-reproducible-tar-gz.sh

# Signierung in DDEV
cp /tmp/storesign/dist/flzrooms-store-flzrooms-store-1.tar.gz /var/www/html/html/custom_apps/
ddev exec -d /var/www/html/html php occ integrity:sign-app \
  --path=/var/www/html/html/custom_apps/flzrooms-store-flzrooms-store-1.tar.gz \
  --privateKey=~/.nextcloud/certificates/flzroom.key \
  --certificate=~/.nextcloud/certificates/flzrooms.crt

# Paket mit Signatur reproduzierbar repacken (signature.json liegt nach dem Signieren im Paket)
cd /tmp/storesign/dist
SOURCE_DATE_EPOCH=$(git -C /home/filzmann/projects/br-nextcloud-apps/flzroom show -s --format=%ct 86732bb) \
  bash /home/filzmann/projects/br-nextcloud-apps/scripts/create-reproducible-tar-gz.sh

# SHA-256 prüfen
sha256sum /tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz
```

### GitHub-Release
```bash
# Release erstellen
gh release create store-1 --repo Filzmann/nextcloud-flzrooms --title "flzrooms store-1" --notes "Signed store package (AGPL)" \
  /tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz

# Download-URL verifizieren
curl -I https://github.com/Filzmann/nextcloud-flzrooms/releases/download/store-1/flzrooms-store-flzrooms-store-1-signed.tar.gz

# Release-Signatur erstellen
openssl dgst -sha512 -sign ~/.nextcloud/certificates/flzroom.key \
  /tmp/storesign/dist/flzrooms-store-flzrooms-store-1-signed.tar.gz | \
  openssl base64 -A > /tmp/sig-flzrooms.txt
```

### Store-Registrierung
```bash
# App-ID-Signatur erstellen
echo -n "flzrooms" | openssl dgst -sha512 -sign ~/.nextcloud/certificates/flzroom.key | openssl base64 -A

# Store-API prüfen
curl -s https://apps.nextcloud.com/api/v1/apps.json | jq '.[] | select(.id == "flzrooms")'

# Store-Seite prüfen
curl -I https://apps.nextcloud.com/apps/flzrooms
```

## 7. Stabile Version 0.13.1 (2026-11-30)
- Version in appinfo/info.xml auf 0.13.1 erhöht (Nachfolger der rc-Version), CHANGELOG ergänzt, PR gemerged (Commit 7a59b41e5c28f82d1a75692cfe49f33433d7a17c).
- Signiertes Stable-Paket: GitHub-Release v0.13.1 in Filzmann/nextcloud-flzrooms:
  https://github.com/Filzmann/nextcloud-flzrooms/releases/download/v0.13.1/flzrooms-store-flzrooms-stable-1-signed.tar.gz (HTTP 200 verifiziert)
- SHA-256: 7e49f343a8de595db96901a47d209ecc95d355a4810b63589f66d536e77dc33e
- Release-Signatur (base64 sha512): /tmp/sig-flzrooms-stable.txt
- Signierung korrekt über das entpackte App-Verzeichnis (unpräfixierte Hash-Keys); `occ integrity:check-app flzrooms --path=<entpackt>` Exit 0.
- Store-Formular: neues Release 0.13.1, NC 33–35, URL + Signatur wie oben. Stable (kein „-" im Versionsstring) → auf Stable-Channel-Instanzen sichtbar.

## 8. Patch-Release 0.13.2 (2026-12-01) — Provider-Missing-Guards
- Version in appinfo/info.xml auf 0.13.2 erhöht, CHANGELOG ergänzt, PR #39 gemerged.
- Guards: fehlende/alte optionale Provider-Apps (`flz_organization`, `flz_data_protection`, `flz_permission_matrix`, `orgsuite`) erzeugen kein HTTP 500 mehr, sondern fail-closed Standalone-Verhalten (PR #37). Store-Install allein fehlerfrei (DDEV-Nachweis: alle Seiten/APIs HTTP 200 ohne Provider-Apps).
- Signiertes Patch-Paket: GitHub-Release v0.13.2 in Filzmann/nextcloud-flzrooms:
  https://github.com/Filzmann/nextcloud-flzrooms/releases/download/v0.13.2/flzrooms-store-flzrooms-stable-2-signed.tar.gz (HTTP 200 verifiziert)
- SHA-256: 6e92f42949c751ab50f88377ad7969dd0068f9a84e3ba07fc538b6c93688a7b7
- Release-Signatur (base64 sha512, gegen flzrooms.crt verifiziert): /tmp/storesign2/dist/flzrooms-store-flzrooms-stable-2-signed.tar.gz.sig
- signature.json: 132 Hash-Keys, 0 mit `flzrooms/`-Präfix (integrity:sign-app auf entpacktem Verzeichnis).
- Store-Upload via API (JSON, POST /api/v1/apps/releases): HTTP 200 am 2026-12-01; Store-Seite apps/flzrooms listet 0.13.1 + 0.13.2 mit der v0.13.2-Download-URL. apps.json-CDN puffert (max-age 14400s) — teamcloud-seitig Fetcher-Cache löschen.
- Production-Regel: ab Store-Release gilt die App als Production ohne breaking changes (ADR 0005 im Parent).

## 9. Patch-Release 0.13.3 (2026-12-03)
- Version 0.13.3 in `appinfo/info.xml`, CHANGELOG ergänzt; Commit 9b06944 auf Branch `docs/evidence-0.13.2` (gepusht).
- Inhalt: Handbuch-Screenshots gegen echte DDEV-Ansichten ausgetauscht; Processing-IDs schema-konform ohne Punkt-Präfix (Rebrand-Regression); Parent-Builder löst App-ID über `workspace-repositories.tsv` auf.
- Store-Kandidat: `dist/flzrooms-store-0.13.3.tar.gz` (Gate grün, 26 Maschinenchecks OK); signiert `dist/flzrooms-store-v0.13.3-signed.tar.gz`, SHA-256 `f8811a468aefae15fa793f0f9e85136625c8db79e41ba6b94bc5f6a5699bcdf5`; signature.json 138 Hash-Keys ohne Präfix; `occ integrity:check-app` Exit 0 + manuelle sha512-Verifikation 138/138.
- GitHub-Release v0.13.3 (Commit 9b06944): https://github.com/Filzmann/nextcloud-flzrooms/releases/download/v0.13.3/flzrooms-store-v0.13.3-signed.tar.gz (HTTP 200 verifiziert).
- Store-Upload: POST /api/v1/apps/releases (JSON download+signature) → HTTP 201 am 2026-12-03; Store-Seite apps/flzrooms listet 0.13.3.
