#!/usr/bin/env bash
# Gemeinsame Funktionen der Release-Workflows (beta-release, stable-release, beta-bypass).
# Wird mit «source» eingebunden und enthält bewusst keine Seiteneffekte ausser den Funktionsaufrufen.
# Die Logik ist in .github/scripts/test-release-lib.sh gegen ein lokales Test-Repository geprüft.

RL_STABLE_RE='^v[0-9]+\.[0-9]+\.[0-9]+$'

rl_fail() { echo "::error::$*" >&2; exit 1; }
rl_warn() { echo "::warning::$*" >&2; }
rl_notice() { echo "::notice::$*" >&2; }

# Projektname aus der bestehenden Konfiguration (TICKETS_NAME), sonst Verzeichnisname.
rl_project_name() {
    local name=''
    [ -f config/tickets.php ] && name="$(sed -n "s/.*env('TICKETS_NAME', '\([^']*\)').*/\1/p" config/tickets.php | head -n1)"
    echo "${name:-$(basename "$PWD")}"
}

# Liest die Versionsnummer (X.Y.Z) aus VERSION, der einzigen Quelle der Wahrheit des Projekts.
rl_read_version() {
    local file="${1:-VERSION}" v
    [ -f "$file" ] || rl_fail "Die Datei $file fehlt."
    v="$(tr -d '[:space:]' < "$file")"
    [[ "$v" =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]] || rl_fail "VERSION enthält «$v». Erwartet wird eine Nummer wie 1.24.0 (ohne «v» und ohne Zusatz)."
    echo "$v"
}

# Die optionale Eingabe darf die Version nur bestätigen, nicht ändern: Sonst würden Tag und VERSION-Datei auseinanderlaufen.
rl_check_input_version() {
    local input="${1#v}" actual="$2"
    [ -z "$input" ] && return 0
    [ "$input" = "$actual" ] || rl_fail "Die Eingabe «$input» passt nicht zur VERSION-Datei ($actual). Ändere zuerst VERSION auf dem Quellbranch und committe, damit Tag, Release und Projektdateien übereinstimmen."
}

# Neueste veröffentlichte Stable-Version (Tag ohne Zusatz), leer wenn es keine gibt.
rl_latest_stable_tag() {
    git tag -l 'v*' | grep -E "$RL_STABLE_RE" | sort -V | tail -n1 || true
}

# Ist Version a (ohne «v») grösser als b? Leeres b zählt als «nichts veröffentlicht».
rl_ver_gt() {
    local a="$1" b="${2#v}"
    [ -z "$b" ] && return 0
    [ "$a" != "$b" ] && [ "$(printf '%s\n%s\n' "$a" "$b" | sort -V | tail -n1)" = "$a" ]
}

# Gibt es den Tag schon auf dem Remote?
rl_tag_exists_remote() {
    [ -n "$(git ls-remote --tags "${RL_REMOTE:-origin}" "refs/tags/$1" 2>/dev/null)" ]
}

# Commit, auf den ein Tag zeigt (auch bei annotierten Tags), leer wenn der Tag nicht existiert.
rl_tag_commit_remote() {
    local out
    out="$(git ls-remote --tags "${RL_REMOTE:-origin}" "refs/tags/$1" "refs/tags/$1^{}" 2>/dev/null)"
    # Der «^{}»-Eintrag nennt bei annotierten Tags den Commit, sonst steht der Commit in der ersten Zeile.
    echo "$out" | awk -v t="refs/tags/$1" '$2==t"^{}"{p=$1} $2==t{d=$1} END{print (p!=""?p:d)}'
}

# Nächste Beta-Nummer für eine Version: höchste vorhandene + 1 (lokale und Remote-Tags).
rl_next_beta() {
    local base="$1" max=0 n
    while read -r n; do
        [ -n "$n" ] && [ "$n" -gt "$max" ] && max="$n"
    done < <({ git tag -l "v${base}-beta.*"; git ls-remote --tags "${RL_REMOTE:-origin}" "refs/tags/v${base}-beta.*" 2>/dev/null | sed 's#.*refs/tags/##; s#\^{}$##'; } | sed -n "s/^v${base//./\\.}-beta\.\([0-9][0-9]*\)$/\1/p")
    echo $((max + 1))
}

# Beta-Tag dieser Version, der bereits auf genau diesem Commit liegt (leer, wenn keiner).
rl_beta_tag_at() {
    local sha="$1" base="$2"
    git tag --points-at "$sha" | grep -E "^v${base//./\\.}-beta\.[0-9]+$" | sort -V | tail -n1 || true
}

# Liegt target (Branch auf dem Remote) im Verlauf von sha? Dann ist eine reine Vorwärtsübernahme möglich.
# Ausgabe: missing | same | ff | diverged
rl_branch_relation() {
    local target="$1" sha="$2" cur
    cur="$(git ls-remote --heads "${RL_REMOTE:-origin}" "refs/heads/$target" | cut -f1)"
    [ -z "$cur" ] && { echo missing; return; }
    git cat-file -e "$cur^{commit}" 2>/dev/null || git fetch -q "${RL_REMOTE:-origin}" "$target" || true
    if [ "$cur" = "$sha" ]; then echo same
    elif git merge-base --is-ancestor "$cur" "$sha" 2>/dev/null; then echo ff
    else echo diverged; fi
}

# Setzt den Zielbranch auf genau den Quellcommit. Nur vorwärts, niemals erzwungen: Der Zielbranch zeigt danach auf
# denselben Commit wie die Quelle (keine Merge-Commits, keine neue Commit-ID).
rl_promote() {
    local target="$1" sha="$2" rel
    rel="$(rl_branch_relation "$target" "$sha")"
    case "$rel" in
        same) rl_notice "$target steht bereits auf ${sha:0:9}, nichts zu übernehmen."; return 0 ;;
        diverged) rl_fail "$target enthält Commits, die nicht im Quellstand ${sha:0:9} liegen (z. B. neuere Änderungen oder ein abweichender Verlauf). Es wird nichts überschrieben. Prüfe den Branch $target und gleiche den Verlauf von Hand ab." ;;
    esac
    if ! git push "${RL_REMOTE:-origin}" "$sha:refs/heads/$target" 2>push.err; then
        cat push.err >&2
        rl_fail "Der Push auf $target wurde abgelehnt. Ist $target durch Branch Protection geschützt, muss der Token (RELEASE_TOKEN bzw. github-actions) dort Push-Rechte haben. Siehe docs/RELEASES.md."
    fi
    rm -f push.err
    [ "$(git ls-remote --heads "${RL_REMOTE:-origin}" "refs/heads/$target" | cut -f1)" = "$sha" ] || rl_fail "Nach dem Push zeigt $target nicht auf ${sha:0:9}."
}

# Nächstliegender Vorgänger-Tag im Verlauf von sha: «any» (Beta oder Stable) oder «stable».
rl_previous_tag() {
    local sha="$1" kind="${2:-any}"
    if [ "$kind" = stable ]; then
        git describe --tags --abbrev=0 --match 'v[0-9]*' --exclude '*-*' "$sha" 2>/dev/null || true
    else
        git describe --tags --abbrev=0 --match 'v[0-9]*' "$sha" 2>/dev/null || true
    fi
}
