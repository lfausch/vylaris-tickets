#!/usr/bin/env bash
# Prüft die Logik von release-lib.sh gegen ein lokales Test-Repository (bare «Remote» im Temp-Verzeichnis).
# Veröffentlicht nichts und braucht weder Netzwerk noch GitHub. Aufruf: .github/scripts/test-release-lib.sh
set -uo pipefail

LIB="$(cd "$(dirname "$0")" && pwd)/release-lib.sh"
NOTES="$(cd "$(dirname "$0")" && pwd)/release-notes.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
PASS=0; FAIL=0

ok()   { PASS=$((PASS + 1)); echo "  ok    $1"; }
nok()  { FAIL=$((FAIL + 1)); echo "  FEHLER $1"; }
check() { # check "Beschreibung" erwartet tatsächlich
    if [ "$2" = "$3" ]; then ok "$1"; else nok "$1 (erwartet «$2», erhalten «$3»)"; fi
}
fails() { # fails "Beschreibung" befehl... : erwartet Abbruch
    local d="$1"; shift
    if ( "$@" ) >/dev/null 2>&1; then nok "$d (lief durch, sollte abbrechen)"; else ok "$d"; fi
}

git init -q --bare "$TMP/remote.git"
git init -q -b canary "$TMP/work"
cd "$TMP/work" || exit 1
git config user.email t@example.com; git config user.name Test
git remote add origin "$TMP/remote.git"
# shellcheck source=release-lib.sh
source "$LIB"

commit() { echo "$2" > "$1"; git add -A; git commit -qm "$3"; }

echo "1.2.0" > VERSION
commit a0.txt a0 "Vorläufer"
git tag v1.1.0
commit a.txt a "Start"
git tag v1.2.0
git push -q origin canary main:main 2>/dev/null || git push -q origin canary:main
git push -q origin --tags
SHA="$(git rev-parse HEAD)"

echo "Version"
check "VERSION lesen" "1.2.0" "$(rl_read_version)"
echo "x1.2" > "$TMP/bad"; fails "ungültige VERSION wird abgelehnt" rl_read_version "$TMP/bad"
check "Eingabe leer erlaubt" "" "$(rl_check_input_version '' 1.2.0 2>&1)"
check "Eingabe v-Präfix erlaubt" "" "$(rl_check_input_version v1.2.0 1.2.0 2>&1)"
fails "abweichende Eingabe wird abgelehnt" rl_check_input_version 1.3.0 1.2.0
check "letzte Stable-Version" "v1.2.0" "$(rl_latest_stable_tag)"
rl_ver_gt 1.10.0 v1.9.0 && ok "1.10.0 > 1.9.0 (numerisch)" || nok "1.10.0 > 1.9.0"
rl_ver_gt 1.2.0 v1.2.0 && nok "gleiche Version ist nicht grösser" || ok "gleiche Version ist nicht grösser"

echo "Beta-Nummern"
check "erste Beta" "1" "$(rl_next_beta 1.3.0)"
git tag v1.3.0-beta.1; git push -q origin v1.3.0-beta.1
check "zweite Beta (Remote-Tag)" "2" "$(rl_next_beta 1.3.0)"
git tag -d v1.3.0-beta.1 >/dev/null
check "Remote-Tag zählt auch ohne lokalen Tag" "2" "$(rl_next_beta 1.3.0)"
git tag v1.3.0-beta.10; git push -q origin v1.3.0-beta.10
check "Nummer 10 wird numerisch erkannt" "11" "$(rl_next_beta 1.3.0)"
check "andere Version unberührt" "1" "$(rl_next_beta 1.4.0)"
check "Beta-Tags zählen nicht als Stable" "v1.2.0" "$(rl_latest_stable_tag)"

echo "Tags"
check "Tag-Commit (leichter Tag)" "$SHA" "$(rl_tag_commit_remote v1.2.0)"
git tag -a v9.0.0 -m x; git push -q origin v9.0.0
check "Tag-Commit (annotierter Tag)" "$SHA" "$(rl_tag_commit_remote v9.0.0)"
rl_tag_exists_remote v1.2.0 && ok "vorhandener Tag erkannt" || nok "vorhandener Tag"
rl_tag_exists_remote v7.7.7 && nok "fehlender Tag" || ok "fehlender Tag erkannt"
git tag -d v9.0.0 >/dev/null; git push -q origin :refs/tags/v9.0.0

echo "Branches (Vorwärtsübernahme)"
check "beta fehlt" "missing" "$(rl_branch_relation beta "$SHA")"
git push -q origin "$SHA:refs/heads/beta"
check "beta gleich" "same" "$(rl_branch_relation beta "$SHA")"
echo "1.3.0" > VERSION; commit b.txt b "Neue Funktion"
SHA2="$(git rev-parse HEAD)"
check "beta ist Vorgänger (ff)" "ff" "$(rl_branch_relation beta "$SHA2")"
( rl_promote beta "$SHA2" ) >/dev/null 2>&1 && ok "Promotion läuft" || nok "Promotion läuft"
check "beta zeigt exakt auf Quellcommit" "$SHA2" "$(git ls-remote "$TMP/remote.git" refs/heads/beta | cut -f1)"
( rl_promote beta "$SHA2" ) >/dev/null 2>&1 && ok "zweite Promotion ist idempotent" || nok "Idempotenz"

# Abweichender Verlauf: main bekommt einen Commit, den canary nicht hat
git clone -q "$TMP/remote.git" "$TMP/other"
( cd "$TMP/other" && git config user.email t@example.com && git config user.name T && git checkout -q main && echo z > z.txt && git add -A && git commit -qm Hotfix && git push -q origin main )
check "main weicht ab" "diverged" "$(rl_branch_relation main "$SHA2")"
fails "Promotion auf abweichenden Branch bricht ab" rl_promote main "$SHA2"
check "main bleibt unverändert" "$(git -C "$TMP/other" rev-parse HEAD)" "$(git ls-remote "$TMP/remote.git" refs/heads/main | cut -f1)"

echo "Beta-Tag am Commit"
git tag v1.3.0-beta.11 "$SHA2"
check "höchster Beta-Tag auf dem Commit gefunden" "v1.3.0-beta.11" "$(rl_beta_tag_at "$SHA2" 1.3.0)"
check "Beta-Tags am älteren Commit" "v1.3.0-beta.10" "$(rl_beta_tag_at "$SHA" 1.3.0)"
check "Beta-Tag einer anderen Version wird ignoriert" "" "$(rl_beta_tag_at "$SHA2" 1.4.0)"
check "Vorgänger (Stable)" "v1.2.0" "$(rl_previous_tag "$SHA2" stable)"
check "Vorgänger (beliebig)" "v1.3.0-beta.11" "$(rl_previous_tag "$SHA2" any)"

echo "Release-Notizen"
git tag -f v1.3.0-beta.11 >/dev/null
commit c.txt c "Fix: Fehler beim Speichern behoben"
commit d.txt d "Assets neu gebaut [skip ci]"
OUT="$(RN_TYPE=Beta-Bypass RN_NAME=Demo RN_VERSION=1.3.0 RN_TAG=v1.3.0 RN_SHA="$(git rev-parse HEAD)" RN_SOURCE=canary RN_TARGET=main RN_PREV=v1.2.0 RN_REPO=o/r RN_REASON="Dringender Fix" "$NOTES")"
grep -qi "übersprungen" <<<"$OUT" && ok "Bypass-Hinweis in den Notizen" || nok "Bypass-Hinweis fehlt"
grep -q "Dringender Fix" <<<"$OUT" && ok "Begründung in den Notizen" || nok "Begründung fehlt"
grep -q "v1.3.0" <<<"$OUT" && grep -q "canary" <<<"$OUT" && ok "Metadaten vorhanden" || nok "Metadaten fehlen"
grep -q "Assets neu gebaut" <<<"$OUT" && nok "Asset-Commits gehören nicht in die Notizen" || ok "Asset-Commits ausgeblendet"

echo
echo "Ergebnis: $PASS bestanden, $FAIL fehlgeschlagen"
[ "$FAIL" -eq 0 ]
