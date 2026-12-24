# Oberfläche: Bausteine und Entscheidungen

Die Oberfläche bleibt serverseitig gerendert (Blade, Alpine, Tailwind 4). Alles Folgende ist eine Ergänzung, keine Neuentwicklung. Logik, Routen, API und Datenbank sind unverändert.

## Zentrales Skript: `resources/js/ui.js`

Wird über `initUi()` aus `app.js` gestartet. Es arbeitet fast ausschliesslich mit Datenattributen, damit Views keinen eigenen Skriptcode brauchen. Für Skripte gibt es `window.vt = { toast, ask, copy }`.

| Baustein | Verwendung |
| --- | --- |
| Bestätigungsdialog | `data-confirm="Text"` am Formular oder Button. Optional `data-confirm-title`, `data-confirm-label`, `data-confirm-tone="danger\|neutral"`. Zerstörerisch ist, was DELETE nutzt, `tone=danger` trägt oder wie ein roter Löschen-Button aussieht. Dort startet der Fokus auf «Abbrechen». |
| Doppelklick-Schutz | Automatisch für jedes Formular. Der Button wird nach dem Absenden gesperrt (damit Name und Wert noch mitgehen), zeigt einen Spinner und wird nach 15 s oder bei `pageshow` wieder freigegeben. Opt-out: `data-no-lock`. Beschriftung beim Senden: `data-loading="Speichere..."`. |
| Fortschrittsbalken | Erscheint erst nach 200 ms bei Formular-Absenden und Seitenwechsel. Unbestimmt, es werden keine Prozentwerte erfunden. |
| Toasts | `vt.toast(type, text, {action, onAction, duration})`. Fehler bleiben stehen, alles andere verschwindet nach 6 s. |
| Kopieren | `data-copy="Wert"`, optional `data-copy-target`, `data-copy-label`; oder `<x-copy value="..." label="..." />`. |
| Relative Zeit | `<x-time :at="$datum" />`. Bis 7 Tage relativ, danach absolut. Ohne Skript bleibt das absolute Datum, der `title` zeigt immer das genaue Datum. |
| Tabellen auf dem Handy | Klasse `table-stack` auf dem `.table-wrap`. Zeilen werden zu Karten, die Spaltenköpfe kommen aus `th` (`data-label`). |
| Felder | Passwort anzeigen/verbergen (Opt-out `data-no-toggle`), Textarea mit automatischer Höhe (Opt-out `data-fixed`), Zeichenzähler bei `maxlength`, Sprung zum ersten fehlerhaften Feld. |
| Ungespeicherte Änderungen | `data-draft` oder `data-warn-unsaved` am Formular. |
| Sonstiges | Nach-oben-Knopf, Tastaturhilfe mit `?`, Hinweis «Wieder online.». |

## CSS: `resources/css/app.css`

Animationsdauern liegen zentral in `--duration-fast`, `--duration-base`, `--duration-slow` (120, 180, 280 ms). Bei `prefers-reduced-motion` entfallen die Animationen. Buttons haben bewusst keine Klick-Animation, nur Hover.

## Fehlerseiten: `resources/views/errors/`

401, 403, 404, 419, 429, 500 und 503 nutzen ein eigenständiges Layout (`errors/layout.blade.php`) ohne Vite, ohne Datenbank und ohne Sitzung, damit sie auch dann erscheinen, wenn die Anwendung selbst kaputt ist. Die 429 nennt die Wartezeit (`Retry-After`), die 503 prüft alle 15 s, ob die Seite wieder erreichbar ist.

## Bewusst nicht umgesetzt

- `x-skeleton` ist nur ein Baustein. Die Seiten sind serverseitig gerendert, es gibt keinen echten asynchronen Inhalt, den man vorab andeuten müsste.
- Keine Diagramm-Bibliothek, kein Kanban, kein Drag and Drop, keine virtualisierten Tabellen: dafür gibt es hier keinen Anwendungsfall.
