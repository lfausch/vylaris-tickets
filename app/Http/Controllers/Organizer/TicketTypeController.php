<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\TicketType;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketTypeController extends Controller
{
    public function store(Request $request, Organizer $organizer, Event $event): RedirectResponse
    {
        $event->ticketTypes()->create($this->validated($request) + ['sort' => ($event->ticketTypes()->max('sort') ?? 0) + 1]);

        return back()->with('status', 'Ticketart wurde hinzugefügt.');
    }

    public function update(Request $request, Organizer $organizer, Event $event, TicketType $ticketType): RedirectResponse
    {
        $ticketType->update($this->validated($request));

        return back()->with('status', 'Ticketart wurde gespeichert.');
    }

    /** Legt eine Kopie der Ticketart an (ohne Sitzplan-Zuordnung). */
    public function duplicate(Organizer $organizer, Event $event, TicketType $ticketType): RedirectResponse
    {
        abort_unless($ticketType->event_id === $event->id, 404);

        $copy = $ticketType->replicate(['sold_count', 'created_at', 'updated_at']);
        $copy->name = mb_substr($ticketType->name, 0, 108).' (Kopie)';
        $copy->sort = ($event->ticketTypes()->max('sort') ?? 0) + 1;
        $copy->save();

        return back()->with('status', 'Ticketart wurde dupliziert. Passe Name und Preis der Kopie an.');
    }

    /** CSV-Import: Name;Preis;Plätze;Max. pro Bestellung;Beschreibung (Kopfzeile optional, Trennzeichen ; , oder Tab). */
    public function import(Request $request, Organizer $organizer, Event $event): RedirectResponse
    {
        $request->validate(['csv' => ['nullable', 'file', 'max:512'], 'lines' => ['nullable', 'string', 'max:20000']]);

        $text = $request->hasFile('csv') ? (string) file_get_contents($request->file('csv')->getRealPath()) : (string) $request->input('lines');
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $added = 0;
        $skipped = 0;
        $sort = $event->ticketTypes()->max('sort') ?? 0;

        foreach (preg_split('/\R/u', $text) as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            // Mit «;» oder Tab getrennt, sonst mit «,» (dann ist das Komma kein Dezimaltrennzeichen).
            $sep = str_contains($line, ';') ? ';' : (str_contains($line, "\t") ? "\t" : ',');
            $cols = array_map(fn ($c) => trim((string) $c), str_getcsv($line, $sep, '"', ''));
            $name = $cols[0] ?? '';
            $cents = Money::toCents($cols[1] ?? '');

            // Kopfzeile und unbrauchbare Zeilen überspringen.
            if ($name === '' || $cents === null || ($i === 0 && in_array(mb_strtolower($name), ['name', 'ticketart', 'bezeichnung'], true))) {
                $skipped += ($i === 0 && in_array(mb_strtolower($name), ['name', 'ticketart', 'bezeichnung'], true)) ? 0 : 1;

                continue;
            }

            $quota = isset($cols[2]) && ctype_digit($cols[2]) && (int) $cols[2] > 0 ? (int) $cols[2] : null;
            $max = isset($cols[3]) && ctype_digit($cols[3]) && (int) $cols[3] > 0 ? min(100, (int) $cols[3]) : 10;

            $event->ticketTypes()->create([
                'name' => mb_substr($name, 0, 120), 'price_cents' => min($cents, 10000000), 'quota' => $quota, 'max_per_order' => $max,
                'description' => isset($cols[4]) && $cols[4] !== '' ? mb_substr($cols[4], 0, 255) : null, 'is_active' => true, 'sort' => ++$sort,
            ]);
            $added++;
        }

        if ($added === 0) {
            return back()->with('error_status', 'Es wurde nichts importiert. Erwartet wird pro Zeile: Name; Preis; Plätze; Max. pro Bestellung; Beschreibung.');
        }

        return back()->with('status', $added.' Ticketart'.($added === 1 ? '' : 'en').' importiert.'.($skipped ? " {$skipped} Zeile(n) übersprungen." : ''));
    }

    public function destroy(Organizer $organizer, Event $event, TicketType $ticketType): RedirectResponse
    {
        $ticketType->delete();

        return back()->with('status', 'Ticketart wurde gelöscht.');
    }

    private function validated(Request $request): array
    {
        // Preis akzeptiert "25", "25.50" und "25,50".
        $request->merge(['price_cents' => Money::toCents($request->input('price'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'price_cents' => ['required', 'integer', 'min:0', 'max:10000000'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_per_order' => ['required', 'integer', 'min:1', 'max:100'],
            'sales_start_at' => ['nullable', 'date'],
            'sales_end_at' => ['nullable', 'date', 'after_or_equal:sales_start_at'],
        ], ['price_cents.required' => 'Bitte einen gültigen Preis eingeben, z. B. 25.00.', 'price_cents.integer' => 'Bitte einen gültigen Preis eingeben, z. B. 25.00.']);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
