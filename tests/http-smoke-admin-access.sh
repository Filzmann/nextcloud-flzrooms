#!/usr/bin/env bash
# DDEV-Staging-Smoke für den app-lokalen temporären Admin-Vollzugriff (ADR 0004):
# DPO erteilt native Admins eine <=24h-Freigabe, Vollzugriff wirkt, Widerruf sperrt wieder.
# Synthetische Daten only. Aufruf (aus dem DDEV-Projekt oder mit erreichbarer Basis-URL):
#   FLZR_BASE_URL=https://nextcloud-dev.ddev.site \
#   FLZR_USER=... FLZR_PASSWORD=... \                       # normaler Testnutzer (Buchung anlegen)
#   FLZR_ADMIN_USER=... FLZR_ADMIN_PASSWORD=... \           # natives Nextcloud-Adminkonto (Grant-Ziel)
#   FLZR_DPO_USER=... FLZR_DPO_PASSWORD=... \               # Mitglied der Gruppe "Datenschutzbeauftragte"
#   bash tests/http-smoke-admin-access.sh
set -euo pipefail

: "${FLZR_BASE_URL:?FLZR_BASE_URL fehlt}"
: "${FLZR_USER:?FLZR_USER fehlt}"
: "${FLZR_PASSWORD:?FLZR_PASSWORD fehlt}"
: "${FLZR_ADMIN_USER:?FLZR_ADMIN_USER fehlt}"
: "${FLZR_ADMIN_PASSWORD:?FLZR_ADMIN_PASSWORD fehlt}"
: "${FLZR_DPO_USER:?FLZR_DPO_USER fehlt}"
: "${FLZR_DPO_PASSWORD:?FLZR_DPO_PASSWORD fehlt}"

workdir="$(mktemp -d)"
trap 'rm -rf "$workdir"' EXIT

req() { # req <user> <password> <outfile> <curl-args...>
    local user="$1" password="$2" out="$3"; shift 3
    curl --silent --show-error --insecure --user "$user:$password" --cookie "$workdir/cj-$user" --cookie-jar "$workdir/cj-$user" --output "$out" "$@"
}
# Passwort je Benutzer aus den FLZR_*_PASSWORD-Variablen auflösen
pw() { case "$1" in "$FLZR_USER") echo "$FLZR_PASSWORD";; "$FLZR_ADMIN_USER") echo "$FLZR_ADMIN_PASSWORD";; "$FLZR_DPO_USER") echo "$FLZR_DPO_PASSWORD";; esac; }
token_of() { # token_of <user> — Request-Token der App-Seite laden
    local user="$1"
    req "$user" "$(pw "$user")" "$workdir/page-$user.html" "$FLZR_BASE_URL/index.php/apps/flzrooms/"
    php -r '$html=file_get_contents($argv[1]); preg_match("~data-requesttoken=\\\"([^\\\"]+)\\\"~", $html, $m); echo html_entity_decode($m[1] ?? "", ENT_QUOTES);' "$workdir/page-$user.html"
}

base="$FLZR_BASE_URL/index.php/apps/flzrooms"
tok_user="$(token_of "$FLZR_USER")"
tok_admin="$(token_of "$FLZR_ADMIN_USER")"
tok_dpo="$(token_of "$FLZR_DPO_USER")"
for t in "$tok_user" "$tok_admin" "$tok_dpo"; do [[ -n "$t" ]] || { echo 'Request-Token fehlt.' >&2; exit 1; }; done

# 1. Normaler Nutzer legt eine Buchung an (synthetisch, 2035)
req "$FLZR_USER" "$FLZR_PASSWORD" "$workdir/month.json" "$base/api/month/2035-01"
room_id="$(php -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["rooms"][0]["id"] ?? "";' "$workdir/month.json")"
[[ -n "$room_id" ]] || { echo 'Demo-Raum fehlt.' >&2; exit 1; }
payload='{"roomId":%s,"start":"2035-01-15T00:05","end":"2035-01-15T00:10","purpose":"Sitzung","title":"Admin-Smoke"}'
create_booking() { # create_booking <outfile>
    curl --fail --silent --show-error --insecure --user "$FLZR_USER:$FLZR_PASSWORD" --cookie "$workdir/cj-$FLZR_USER" --cookie-jar "$workdir/cj-$FLZR_USER" \
        -H "requesttoken: $tok_user" -H 'Content-Type: application/json' -X POST \
        --data "$(printf "$payload" "$room_id")" "$base/api/bookings" --output "$1"
}
create_booking "$workdir/created.json"
booking_id="$(php -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["id"] ?? "";' "$workdir/created.json")"
[[ -n "$booking_id" ]] || { echo 'Buchung wurde nicht angelegt.' >&2; exit 1; }

# 2. NEGATIV: Admin ohne aktive Freigabe darf fremde Buchung nicht löschen
status="$(curl --silent --show-error --insecure --user "$FLZR_ADMIN_USER:$FLZR_ADMIN_PASSWORD" --cookie "$workdir/cj-$FLZR_ADMIN_USER" --cookie-jar "$workdir/cj-$FLZR_ADMIN_USER" -H "requesttoken: $tok_admin" -H 'Content-Type: application/json' -X DELETE -o "$workdir/del1.json" -w '%{http_code}' "$base/api/bookings/$booking_id")"
[[ "$status" == '403' ]] || { echo "Ohne Freigabe erwartet 403, erhalten $status." >&2; exit 1; }

# 3. NEGATIV: normaler Nutzer darf keine Freigabe erteilen (nur DPO-Gruppe)
status="$(curl --silent --show-error --insecure --user "$FLZR_USER:$FLZR_PASSWORD" --cookie "$workdir/cj-$FLZR_USER" --cookie-jar "$workdir/cj-$FLZR_USER" -H "requesttoken: $tok_user" -H 'Content-Type: application/json' -X POST --data "{\"targetUid\":\"$FLZR_ADMIN_USER\",\"durationMinutes\":60}" -o "$workdir/act-denied.json" -w '%{http_code}' "$base/api/admin/full-access")"
[[ "$status" == '403' ]] || { echo "Ohne DPO-Rolle erwartet 403, erhalten $status." >&2; exit 1; }

# 4. POSITIV: DPO erteilt dem nativen Admin eine Freigabe (60 Minuten)
status="$(curl --silent --show-error --insecure --user "$FLZR_DPO_USER:$FLZR_DPO_PASSWORD" --cookie "$workdir/cj-$FLZR_DPO_USER" --cookie-jar "$workdir/cj-$FLZR_DPO_USER" -H "requesttoken: $tok_dpo" -H 'Content-Type: application/json' -X POST --data "{\"targetUid\":\"$FLZR_ADMIN_USER\",\"durationMinutes\":60}" -o "$workdir/grant.json" -w '%{http_code}' "$base/api/admin/full-access")"
[[ "$status" == '200' ]] || { echo "Freigabe erwartet 200, erhalten $status." >&2; cat "$workdir/grant.json" >&2; exit 1; }
grep -q "\"targetUid\":\"$FLZR_ADMIN_USER\"" "$workdir/grant.json" || { echo 'Grant enthält Ziel-UID nicht.' >&2; exit 1; }

# 5. POSITIV: Admin löscht fremde Buchung mit aktiver Freigabe
status="$(curl --silent --show-error --insecure --user "$FLZR_ADMIN_USER:$FLZR_ADMIN_PASSWORD" --cookie "$workdir/cj-$FLZR_ADMIN_USER" --cookie-jar "$workdir/cj-$FLZR_ADMIN_USER" -H "requesttoken: $tok_admin" -H 'Content-Type: application/json' -X DELETE -o /dev/null -w '%{http_code}' "$base/api/bookings/$booking_id")"
[[ "$status" == '200' ]] || { echo "Mit Freigabe erwartet 200, erhalten $status." >&2; exit 1; }

# 6. Widerruf: DPO widerruft, erneuter Fremdzugriff schlägt fehl
create_booking "$workdir/created2.json"
booking_id2="$(php -r '$d=json_decode(file_get_contents($argv[1]),true); echo $d["id"] ?? "";' "$workdir/created2.json")"
[[ -n "$booking_id2" ]] || { echo 'Zweite Buchung wurde nicht angelegt.' >&2; exit 1; }
status="$(curl --fail --silent --show-error --insecure --user "$FLZR_DPO_USER:$FLZR_DPO_PASSWORD" --cookie "$workdir/cj-$FLZR_DPO_USER" --cookie-jar "$workdir/cj-$FLZR_DPO_USER" -H "requesttoken: $tok_dpo" -H 'Content-Type: application/json' -X DELETE -o "$workdir/revoke.json" -w '%{http_code}' "$base/api/admin/full-access/$FLZR_ADMIN_USER")"
[[ "$status" == '200' ]] || { echo "Widerruf erwartet 200, erhalten $status." >&2; exit 1; }
status="$(curl --silent --show-error --insecure --user "$FLZR_ADMIN_USER:$FLZR_ADMIN_PASSWORD" --cookie "$workdir/cj-$FLZR_ADMIN_USER" --cookie-jar "$workdir/cj-$FLZR_ADMIN_USER" -H "requesttoken: $tok_admin" -H 'Content-Type: application/json' -X DELETE -o "$workdir/del2.json" -w '%{http_code}' "$base/api/bookings/$booking_id2")"
[[ "$status" == '403' ]] || { echo "Nach Widerruf erwartet 403, erhalten $status." >&2; exit 1; }

# 7. Aufräumen: eigene Buchung des Testnutzers löschen, ggf. Rest-Freigabe widerrufen
curl --silent --show-error --insecure --user "$FLZR_USER:$FLZR_PASSWORD" --cookie "$workdir/cj-$FLZR_USER" --cookie-jar "$workdir/cj-$FLZR_USER" -H "requesttoken: $tok_user" -H 'Content-Type: application/json' -X DELETE -o /dev/null "$base/api/bookings/$booking_id2" || true
curl --silent --show-error --insecure --user "$FLZR_DPO_USER:$FLZR_DPO_PASSWORD" --cookie "$workdir/cj-$FLZR_DPO_USER" --cookie-jar "$workdir/cj-$FLZR_DPO_USER" -H "requesttoken: $tok_dpo" -H 'Content-Type: application/json' -X DELETE -o /dev/null "$base/api/admin/full-access/$FLZR_ADMIN_USER" || true

echo "Filzmann Rooms Admin-Access HTTP smoke: OK (Vollzugriff grant/revoke verifiziert)"
