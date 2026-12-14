#!/usr/bin/env bash
# Startet einen Release-Workflow über die GitHub-CLI und wartet auf das Ergebnis von GitHub.
# Aufruf:  run-release.sh beta
#          run-release.sh stable --yes-stable
#          run-release.sh bypass --yes-bypass --reason "Begründung"
# Optional: --version X.Y.Z (nur Bestätigung der VERSION-Datei), --repo OWNER/REPO, --notes "Text"
# Meldet Erfolg erst, wenn GitHub den Lauf als erfolgreich abgeschlossen hat und der Release samt Tag existiert.
set -euo pipefail

die() { echo "Fehler: $*" >&2; exit 1; }

KIND="${1:-}"; shift || true
REPO=""; VERSION=""; NOTES=""; REASON=""; YES_STABLE=0; YES_BYPASS=0
while [ $# -gt 0 ]; do
    case "$1" in
        --repo) REPO="$2"; shift 2 ;;
        --version) VERSION="$2"; shift 2 ;;
        --notes) NOTES="$2"; shift 2 ;;
        --reason) REASON="$2"; shift 2 ;;
        --yes-stable) YES_STABLE=1; shift ;;
        --yes-bypass) YES_BYPASS=1; shift ;;
        *) die "Unbekannte Option $1" ;;
    esac
done

command -v gh >/dev/null || die "Die GitHub-CLI (gh) fehlt."
[ -n "$REPO" ] || REPO="$(git remote get-url origin | sed -E 's#(git@github.com:|https://github.com/)##; s#\.git$##')"

case "$KIND" in
    beta)
        FILE=beta-release.yml
        ARGS=()
        # Nur fertigen, getesteten und auf canary vorhandenen Stand veröffentlichen.
        [ -z "$(git status --porcelain)" ] || die "Es gibt uncommittete Änderungen. Beta wird nur aus einem fertigen Stand veröffentlicht."
        git fetch -q origin canary
        [ -z "$(git rev-list origin/canary..HEAD)" ] || die "Lokale Commits sind nicht auf canary gepusht. Zuerst pushen, dann Beta starten."
        ;;
    stable)
        [ "$YES_STABLE" = 1 ] || die "Stable braucht die ausdrückliche Freigabe des Benutzers (--yes-stable)."
        FILE=stable-release.yml
        ARGS=(-f confirm=true)
        ;;
    bypass)
        [ "$YES_BYPASS" = 1 ] || die "Der Bypass braucht die ausdrückliche Freigabe des Benutzers (--yes-bypass)."
        [ -n "$REASON" ] || die "Der Bypass braucht eine Begründung (--reason)."
        FILE=beta-bypass.yml
        ARGS=(-f confirm=BETA-BYPASS -f "reason=$REASON")
        echo "Hinweis: beta wird übersprungen, der aktuelle Stand von canary geht direkt als Stable live."
        ;;
    *) die "Erster Parameter: beta | stable | bypass" ;;
esac
[ -z "$VERSION" ] || ARGS+=(-f "version=$VERSION")
[ -z "$NOTES" ] || ARGS+=(-f "notes=$NOTES")

before="$(date -u +%Y-%m-%dT%H:%M:%SZ)"
echo "Starte $FILE in $REPO ..."
gh workflow run "$FILE" --repo "$REPO" --ref main "${ARGS[@]}"

RUN=""
for _ in $(seq 1 30); do
    sleep 4
    RUN="$(gh run list --repo "$REPO" --workflow "$FILE" --event workflow_dispatch --created ">=$before" --limit 1 --json databaseId -q '.[0].databaseId' || true)"
    [ -n "$RUN" ] && break
done
[ -n "$RUN" ] || die "Der gestartete Lauf wurde auf GitHub nicht gefunden."
echo "Lauf $RUN: https://github.com/$REPO/actions/runs/$RUN"

gh run watch "$RUN" --repo "$REPO" --exit-status >/dev/null || { gh run view "$RUN" --repo "$REPO" --log-failed | tail -n 40; die "Der Lauf ist fehlgeschlagen. Es wurde nichts veröffentlicht oder der Zustand ist zu prüfen."; }
[ "$(gh run view "$RUN" --repo "$REPO" --json conclusion -q .conclusion)" = success ] || die "GitHub meldet keinen Erfolg."

# Ergebnis unabhängig vom Lauf nachprüfen: der neueste Release des passenden Typs
if [ "$KIND" = beta ]; then
    TAG="$(gh release list --repo "$REPO" --limit 20 --json tagName,isPrerelease,isDraft -q '[.[]|select(.isPrerelease and (.isDraft|not))][0].tagName')"
else
    TAG="$(gh release list --repo "$REPO" --limit 20 --json tagName,isPrerelease,isDraft -q '[.[]|select((.isPrerelease|not) and (.isDraft|not))][0].tagName')"
fi
[ -n "$TAG" ] || die "Auf GitHub wurde kein veröffentlichter Release gefunden."
echo "Bestätigt von GitHub: Release $TAG (Lauf $RUN erfolgreich)."
gh release view "$TAG" --repo "$REPO" --json url -q .url
