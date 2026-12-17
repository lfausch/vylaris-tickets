# Release-Pipeline

Dieses Dokument beschreibt Branches, Workflows, Versionierung, nötige GitHub-Einstellungen und die Anbindung von Claude Code.

## Branches

| Branch | Zweck |
| --- | --- |
| `canary` | Entwicklung. Hier landen alle Änderungen, auch die automatisch gebauten Assets. |
| `beta` | Stand der veröffentlichten Betas. Wird nur durch den Beta-Workflow bewegt. |
| `main` | Stable. Wird nur durch den Stable- oder den Bypass-Workflow bewegt. Standardbranch des Repositories. |

Wege: `canary` → `beta` → `main` (regulär) oder `canary` → `main` (Bypass). Keine Beförderung geschieht durch einen normalen Push. Alle drei Workflows sind reine `workflow_dispatch`-Workflows und lösen einander nicht aus.

Die Workflow-Dateien müssen auf dem Standardbranch `main` liegen, damit GitHub sie anbietet. Gestartet werden sie daher immer mit `--ref main`; sie arbeiten trotzdem auf dem Quellbranch (Checkout auf den exakten Commit).

## Workflows

| Datei | Weg | Ergebnis |
| --- | --- | --- |
| `beta-release.yml` | `canary` → `beta` | Pre-Release `vX.Y.Z-beta.N`, Titel «<Projekt> vX.Y.Z Beta N» |
| `stable-release.yml` | `beta` → `main` | Regulärer Release `vX.Y.Z` |
| `beta-bypass.yml` | `canary` → `main` | Regulärer Release `vX.Y.Z`, als Bypass gekennzeichnet, `beta` unberührt |

Der Projektname stammt aus `config/tickets.php` (`TICKETS_NAME`), sonst aus dem Repository-Verzeichnis.

### Eingaben

- Beta: `version` (optional, nur Bestätigung), `notes` (optional, Zusatztext).
- Stable: `confirm` (Pflicht, muss gesetzt sein), `version`, `notes`.
- Bypass: `confirm` (Pflicht, exakt `BETA-BYPASS`), `reason` (Pflicht, kommt in die Release-Notizen), `version`, `notes`.

### Ablauf (alle drei)

1. Quellcommit festhalten (Spitze des Quellbranches), danach nur noch mit diesem Commit arbeiten.
2. Version und Tag bestimmen, Konflikte und bereits vorhandene Releases erkennen.
3. Tests und Prüfungen (`.github/actions/verify`): `composer validate`, `php artisan test`, Integrität des Asset-Manifests.
4. Release-Notizen erzeugen.
5. Release als Entwurf anlegen (noch ohne Tag).
6. Zielbranch auf genau den Quellcommit setzen (nur Vorwärts, nie erzwungen).
7. Entwurf veröffentlichen, dabei entsteht der Tag auf dem Quellcommit.
8. Ergebnis bei GitHub abfragen: kein Entwurf, richtige Pre-Release-Markierung, Tag und Zielbranch zeigen auf den Quellcommit.
9. Bei einem Fehler wird nur ein unveröffentlichter Entwurf gelöscht. Veröffentlichte Releases und Tags bleiben unangetastet.

Ein Lauf ist wiederholbar: Steht der Zielbranch schon auf dem Quellcommit, wird nur noch der fehlende Rest erledigt. Ist ein Release mit gleichem Tag auf demselben Commit schon veröffentlicht, endet der Lauf mit einem Hinweis und ohne Duplikat. Zeigt der Tag auf einen anderen Commit, bricht der Lauf ab.

## Versionierung

Das Projekt nutzt SemVer (`MAJOR.MINOR.PATCH`) mit Tags `vX.Y.Z`. Die Datei `VERSION` ist die einzige Quelle. Die Release-Eingabe `version` bestätigt sie nur; weicht sie ab, bricht der Lauf ab, damit Tag und Dateistand nie auseinanderlaufen. Vor einem Release erhöht man `VERSION` auf `canary` (grössere Änderungen: zweite Stelle, kleine: dritte Stelle).

- Beta: `vX.Y.Z-beta.N`. `N` ist die höchste vorhandene Beta-Nummer dieser Version plus 1 (lokale und entfernte Tags). X.Y.Z muss grösser sein als die letzte Stable-Version.
- Stable: `vX.Y.Z`. Möglich nur, wenn die Spitze von `beta` einen Tag `vX.Y.Z-beta.N` trägt und `VERSION` X.Y.Z lautet.
- Bypass: `vX.Y.Z` aus `VERSION` von `canary`, grösser als die letzte Stable-Version.

Der Updater der Plattform kennt zwei Update-Kanäle, wählbar unter Administration → Updates (gespeichert je Installation in `storage/app/update-channel.json`):

- **Stabil** (Standard): nur reguläre Releases (`releases/latest`). Betas erscheinen nicht.
- **Beta**: zusätzlich Pre-Releases, angeboten wird die höchste Version. `1.25.0-beta.2` gilt als neuer als `1.24.0`, aber älter als `1.25.0`. Erscheint die Stable-Version, wird sie normal als Update angeboten. Ein Zurückwechseln auf «Stabil» installiert nichts; die Installation bleibt auf ihrer Version, bis ein neueres Stable erscheint.

Beta-Releases bekommen wie Stable-Releases das `vendor.zip` angehängt, damit sie auch auf Servern ohne Composer installierbar sind.

## Release-Notizen

Aus den Commits seit dem letzten passenden Tag (Beta: nächster Vorgänger-Tag, Stable und Bypass: letzter Stable-Tag), ohne Merge- und Asset-Commits. Gruppen: Features, Fehlerbehebungen, Verbesserungen, Breaking Changes, Weitere Änderungen. Die Notizen nennen Version, Typ, Quell- und Zielbranch, Quellcommit und Tag. Beim Bypass steht deutlich, dass `beta` übersprungen wurde, samt Begründung.

## Nötige GitHub-Einstellungen

1. Branches `canary` und `beta` anlegen (beide zunächst auf den Stand von `main`). Standardbranch bleibt `main`.
2. Einstellungen → Actions → General: Workflow permissions auf «Read and write permissions».
3. Branch Protection (falls aktiv) für `beta` und `main`: Der Pushende muss direkt pushen dürfen (Bypass). Pull-Requests würden die Commit-Identität zerstören (Merge-/Squash-Commit), deshalb setzt die Pipeline die Branches per Fast-Forward-Push. Force-Pushes bleiben verboten.
4. Optional, aber empfohlen: Secret `RELEASE_TOKEN` (siehe unten).

### Token

Standardmässig genügt `GITHUB_TOKEN` (Rechte `contents: write`, `actions: write`). Zwei Grenzen:

- Ereignisse, die `GITHUB_TOKEN` auslöst, starten keine weiteren Workflows. Deshalb stossen Stable und Bypass `release-vendor.yml` (Vendor-Paket) selbst an.
- `GITHUB_TOKEN` darf keine Commits pushen, die Dateien unter `.github/workflows/` ändern. Betrifft eine Beförderung solche Dateien, bricht der Push ab.

Beides löst ein Secret `RELEASE_TOKEN`: ein feingranularer Personal Access Token nur für dieses Repository mit Contents, Actions und Workflows jeweils Lesen und Schreiben. Er wird ausschliesslich als Repository-Secret hinterlegt, nie im Repository. Ist das Secret gesetzt, verwenden die Workflows es automatisch, und die Veröffentlichung löst `release-vendor.yml` selbst aus.

## Fehlerbehandlung

| Meldung | Bedeutung und Abhilfe |
| --- | --- |
| Version passt nicht zu VERSION | `VERSION` auf dem Quellbranch ändern und committen, nicht den Tag anpassen. |
| Kein veröffentlichter Beta-Stand | Zuerst den Beta-Workflow ausführen. |
| Tag existiert auf anderem Commit | Version erhöhen. Tags werden nie überschrieben. |
| Zielbranch enthält andere Commits | Verlauf von Hand klären (z. B. `main` in `canary` mergen), dann wiederholen. |
| Push abgelehnt | Branch Protection: dem Token Push-Rechte geben oder `RELEASE_TOKEN` verwenden. |
| Tests fehlgeschlagen | Es wurde nichts veröffentlicht. Fehler beheben, Lauf wiederholen. |

Die Asset-Prüfung bricht nur ab, wenn das Manifest unvollständig ist. Weicht ein frischer Build ab, gibt es nur eine Warnung (Builds sind zwischen Umgebungen nicht bitgleich). `build-assets.yml` läuft auf `canary`.

## Claude Code

Regeln stehen in `CLAUDE.md`. Kurz: Beta nur für fertige, getestete Stände auf `canary`; Stable nur auf ausdrückliche Anweisung; Bypass nur auf ausdrückliche Freigabe, nach klarem Hinweis, dass `beta` übersprungen und `canary` direkt live geht. Gestartet wird mit `.github/scripts/run-release.sh`, das den Lauf bei GitHub abwartet und das Ergebnis prüft. Anmeldung über die vorhandene `gh`-Verbindung. Erfolg wird erst gemeldet, wenn GitHub ihn bestätigt.

## Tests der Pipeline

`.github/scripts/test-release-lib.sh` prüft Versionsregeln, Beta-Nummern, Tags, Fast-Forward, Abweichung und Notizen gegen ein lokales Test-Repository, ohne Netzwerk. Der Test läuft auch in `tests.yml`.
