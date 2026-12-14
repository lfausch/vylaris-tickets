# Hinweise für Claude Code

Antworten an den Benutzer erfolgen auf Deutsch. Die Version steht in `VERSION` (einzige Quelle).

## Release-Regeln

Branches: `canary` (Entwicklung), `beta` (veröffentlichte Betas), `main` (Stable). Releases entstehen ausschliesslich über die manuellen Workflows in `.github/workflows/`. Ein normaler Push löst nie einen Release aus. Vollständige Beschreibung: `docs/RELEASES.md`.

### Arbeitsweise (Anweisung des Benutzers)
- Entwickelt wird auf `canary`. Nach jeder neuen Änderung oder Funktion: Tests, `VERSION` anheben, auf `canary` pushen, dann einen Beta-Release starten.
- Kleinstfixes und unfertige Zwischenstände bleiben ohne Beta, bis die Arbeit abgeschlossen ist.

### Beta
- Nur starten, wenn die Arbeit abgeschlossen und getestet ist und der Stand auf `canary` liegt. Nicht nach jedem Push oder Kleinfix.
- Start: `.github/scripts/run-release.sh beta` (oder `gh workflow run beta-release.yml --ref main`).
- Erfolg erst melden, wenn GitHub den Lauf als erfolgreich bestätigt hat. Im Bericht Beta-Version und Tag nennen.

### Stable
- Nie von selbst und nie automatisch nach einer Beta. Nur auf ausdrückliche Anweisung des Benutzers.
- Start: `.github/scripts/run-release.sh stable --yes-stable`.

### Beta-Bypass (canary direkt auf main)
- Kein normaler Weg. Nur auf ausdrückliche Anforderung oder Freigabe des Benutzers.
- Vorher klar sagen: `beta` wird übersprungen, der aktuelle Stand von `canary` geht direkt live, es entsteht ein regulärer Stable-Release. Danach auf die Freigabe warten.
- Start: `.github/scripts/run-release.sh bypass --yes-bypass --reason "Begründung"`.

### Grundsätzlich
- Keine Tokens oder Zugangsdaten ins Repository. Anmeldung über die vorhandene `gh`-Verbindung.
- Tags und Releases nie überschreiben oder löschen, nie Force-Push.
- Beim Entwickeln der Pipeline selbst keine produktiven Releases auslösen.
