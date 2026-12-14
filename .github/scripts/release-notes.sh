#!/usr/bin/env bash
# Erzeugt die Release-Notizen als Markdown auf stdout.
#
# Eingabe über Umgebungsvariablen:
#   RN_TYPE    «Beta» | «Stable» | «Beta-Bypass»
#   RN_NAME    Projektname            RN_VERSION  X.Y.Z
#   RN_TAG     Release-Tag            RN_SHA      Quellcommit
#   RN_SOURCE  Quellbranch            RN_TARGET   Zielbranch
#   RN_PREV    Vorgänger-Tag (optional, leer = gesamter Verlauf)
#   RN_REPO    owner/repo (für Links, optional)
#   RN_EXTRA   Freitext des Auslösers (optional)
#   RN_REASON  Begründung (nur Beta-Bypass)
set -euo pipefail

range="$RN_SHA"
[ -n "${RN_PREV:-}" ] && range="${RN_PREV}..${RN_SHA}"

# Commits ohne Merges und ohne automatische Asset-Commits einsammeln.
subjects="$(git log --no-merges --format='%h%x09%s' "$range" | grep -v -E $'\t(Assets neu gebaut|Merge )' || true)"

breaking=''; features=''; fixes=''; improvements=''; other=''
while IFS=$'\t' read -r sha subject; do
    [ -z "${sha:-}" ] && continue
    line="- ${subject} (\`${sha}\`)"
    lower="$(printf '%s' "$subject" | tr '[:upper:]' '[:lower:]')"
    if   [[ "$lower" =~ breaking|^[a-z]+(\(.*\))?!: ]]; then breaking+="$line"$'\n'
    elif [[ "$lower" =~ ^(fix|bugfix|hotfix)|behebt|behoben|korrigiert|korrektur|fehler ]]; then fixes+="$line"$'\n'
    elif [[ "$lower" =~ ^(feat|feature|neu)|neue[rsn]?[[:space:]]|hinzugefügt|hinzu:|einführung|implementiert|\(1\.[0-9]+\.0\) ]]; then features+="$line"$'\n'
    elif [[ "$lower" =~ ^(perf|refactor|chore|style)|verbesser|optimier|überarbeit|aufgeräumt|vereinfacht|update ]]; then improvements+="$line"$'\n'
    else other+="$line"$'\n'; fi
done <<< "$subjects"

echo "## ${RN_NAME} v${RN_VERSION}${RN_TYPE:+ ($RN_TYPE)}"
echo
if [ "$RN_TYPE" = "Beta-Bypass" ]; then
    echo "> **Direkter Release aus \`${RN_SOURCE}\`: Die Beta-Stufe wurde übersprungen.**"
    echo "> Dieser Stand ist nicht als Beta getestet worden."
    [ -n "${RN_REASON:-}" ] && echo "> Begründung: ${RN_REASON}"
    echo
fi
[ -n "${RN_EXTRA:-}" ] && { printf '%s\n\n' "$RN_EXTRA"; }

echo "| | |"
echo "|---|---|"
echo "| Version | \`${RN_VERSION}\` |"
echo "| Release-Typ | ${RN_TYPE} |"
echo "| Quellbranch | \`${RN_SOURCE}\` |"
echo "| Zielbranch | \`${RN_TARGET}\` |"
echo "| Quellcommit | \`${RN_SHA}\` |"
echo "| Release-Tag | \`${RN_TAG}\` |"
[ -n "${RN_PREV:-}" ] && echo "| Änderungen seit | \`${RN_PREV}\` |"
echo

section() { [ -n "$2" ] && { echo "### $1"; echo; printf '%s\n' "$2"; }; return 0; }
section "Breaking Changes" "$breaking"
section "Neue Funktionen" "$features"
section "Fehlerbehebungen" "$fixes"
section "Verbesserungen" "$improvements"
section "Weitere Änderungen" "$other"

if [ -z "$breaking$features$fixes$improvements$other" ]; then
    echo "Keine Commits seit dem letzten Release (nur automatische Asset-Builds)."
    echo
fi

if [ -n "${RN_PREV:-}" ] && [ -n "${RN_REPO:-}" ]; then
    echo "**Alle Änderungen:** https://github.com/${RN_REPO}/compare/${RN_PREV}...${RN_TAG}"
fi
