<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Organizer;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const DAYS = 30;

    public function __invoke(Request $request, Organizer $organizer)
    {
        $canManage = $request->user()->canManageOrganizer($organizer);

        return view('organizer.dashboard', [
            'organizer' => $organizer,
            'canManage' => $canManage,
            'memberCount' => $organizer->users()->count(),
            'upcoming' => $organizer->events()->whereIn('status', ['published', 'draft'])->where('starts_at', '>=', now()->subDay())->orderBy('starts_at')->limit(5)->get(),
            'revenue' => (int) $organizer->orders()->where('status', 'paid')->sum('total_cents'),
            'ticketsSold' => Ticket::whereHas('order', fn ($q) => $q->where('organizer_id', $organizer->id)->where('status', 'paid'))->where('status', 'valid')->count(),
            'sales' => $canManage ? $this->sales($organizer) : null,
            'steps' => $canManage ? $this->onboarding($organizer) : [],
        ]);
    }

    /** Blendet die Einstiegs-Checkliste dauerhaft aus. */
    public function dismissOnboarding(Organizer $organizer): RedirectResponse
    {
        $organizer->update(['onboarding_dismissed_at' => now()]);

        return back()->with('status', 'Checkliste ausgeblendet.');
    }

    /** Verkäufe der letzten 30 Tage pro Tag, dazu Vergleich mit den 30 Tagen davor. */
    private function sales(Organizer $organizer): array
    {
        $from = now()->subDays(self::DAYS - 1)->startOfDay();
        $prevFrom = $from->copy()->subDays(self::DAYS);

        $orders = $organizer->orders()->where('status', 'paid')->where('paid_at', '>=', $prevFrom)
            ->withCount(['tickets as ticket_count' => fn ($q) => $q->where('status', 'valid')])->get(['id', 'paid_at', 'total_cents']);

        $days = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $d = $from->copy()->addDays($i);
            $days[$d->format('Y-m-d')] = ['date' => $d, 'cents' => 0, 'tickets' => 0];
        }

        $prevCents = 0;
        $prevTickets = 0;
        foreach ($orders as $o) {
            $key = $o->paid_at->format('Y-m-d');
            if ($o->paid_at->lt($from)) {
                $prevCents += $o->total_cents;
                $prevTickets += $o->ticket_count;
            } elseif (isset($days[$key])) {
                $days[$key]['cents'] += $o->total_cents;
                $days[$key]['tickets'] += $o->ticket_count;
            }
        }

        $cents = array_sum(array_column($days, 'cents'));
        $tickets = array_sum(array_column($days, 'tickets'));

        return [
            'days' => array_values($days),
            'cents' => $cents,
            'tickets' => $tickets,
            'prevCents' => $prevCents,
            'prevTickets' => $prevTickets,
            'max' => max(1, ...array_column($days, 'tickets')),
        ];
    }

    /** @return array<int,array{label:string,done:bool,href:string,hint:string}> */
    private function onboarding(Organizer $organizer): array
    {
        if ($organizer->onboarding_dismissed_at) {
            return [];
        }

        $events = $organizer->events();
        $hasEvent = (clone $events)->exists();
        $hasTicket = $hasEvent && TicketType::whereIn('event_id', (clone $events)->pluck('id'))->exists();
        $published = (clone $events)->where('status', 'published')->exists();
        $payments = filled($organizer->iban) || ! empty($organizer->payment_settings);
        $team = $organizer->users()->count() > 1;

        $steps = [
            ['label' => 'Erstes Event anlegen', 'done' => $hasEvent, 'href' => route('organizer.wizard', $organizer), 'hint' => 'Der Assistent führt dich in wenigen Schritten durch.'],
            ['label' => 'Ticketart mit Preis festlegen', 'done' => $hasTicket, 'href' => route('organizer.events.index', $organizer), 'hint' => 'Zum Beispiel «Normal» und «Ermässigt».'],
            ['label' => 'Zahlung einrichten', 'done' => $payments, 'href' => route('organizer.settings.edit', $organizer), 'hint' => 'IBAN für Überweisungen oder Online-Zahlung hinterlegen. Gratis-Events brauchen das nicht.'],
            ['label' => 'Event veröffentlichen', 'done' => $published, 'href' => route('organizer.events.index', $organizer), 'hint' => 'Erst dann ist es im Shop sichtbar.'],
            ['label' => 'Team einladen', 'done' => $team, 'href' => route('organizer.members.index', $organizer), 'hint' => 'Für Einlass und Abendkasse am Veranstaltungstag.'],
        ];

        // Sind alle Schritte erledigt, braucht es die Liste nicht mehr.
        return collect($steps)->every(fn ($s) => $s['done']) ? [] : $steps;
    }
}
