#!/usr/bin/env bash
# Prüft alle relativen Markdown-Links in den öffentlichen Dokumenten des Repos
# auflösbar. Absolute http(s)-Links werden nicht angefasst.
# Aufruf aus dem Repo-Root: bash tests/check-markdown-links.sh
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
cd "$root"

documents=(
    README.md README.de.md AGENTS.md ROADMAP.md CHANGELOG.md
    CONTRIBUTING.md SECURITY.md
    docs/*.md docs/manual/HANDBUCH.md
    .github/ISSUE_TEMPLATE/*.md
)

status=0
for f in "${documents[@]}"; do
    [[ -f "$f" ]] || continue
    { grep -oE '\]\([^)]+\)' "$f" || true; } | sed -E 's/^\]\(//; s/\)$//' \
        | { grep -v '^http' || true; } | { grep -v '^mailto' || true; } | { grep -v '^#' || true; } | while read -r link; do
            case "$link" in
                /*) target="$link" ;;
                *)  target="$(dirname "$f")/$link" ;;
            esac
            if [[ ! -e "$target" ]]; then
                echo "DEAD: $f -> $link" >&2
                exit 1
            fi
        done || status=1
done

# Regression-Gate: öffentliche Dokumente dürfen keine lokalen Maschinenpfade enthalten
for f in "${documents[@]}"; do
    [[ -f "$f" ]] || continue
    if grep -q '/home/' "$f"; then
        echo "LOKALER PFAD: $f enthält /home/" >&2
        status=1
    fi
done

if (( status != 0 )); then
    echo "Markdown-Linkcheck: FEHLER" >&2
    exit 1
fi
echo "Markdown-Linkcheck: OK"
