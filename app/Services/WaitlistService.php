<?php

namespace App\Services;

use App\Mail\WaitlistMail;
use App\Models\Event;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WaitlistService
{
    /** Stunden, die ein benachrichtigter Wartender Vorrang hat, bevor die nächste Person nachrückt. */
    public const CLAIM_HOURS = 24;

    /** Benachrichtigt Wartende der Reihe nach, solange Plätze frei sind. Gibt die Anzahl Mails zurück. */
    public function notifyFor(Event $event): int
    {
        if ($event->status->value !== 'published' || $event->is_blocked || ! $event->isOnSale()) {
            return 0;
        }

        $available = [];
        foreach ($event->ticketTypes()->where('is_active', true)->get() as $type) {
            $available[$type->id] = $type->isSeated() ? $this->freeSeats($event, $type->id) : $type->remaining();
        }

        $this->settle($event);

        // Plätze, die benachrichtigten Wartenden noch zustehen, zählen als vergeben.
        foreach ($event->waitlistEntries()->whereNotNull('notified_at')->whereNull('claimed_at')->whereNull('expired_at')->get() as $held) {
            $keys = $held->ticket_type_id ? [$held->ticket_type_id] : [];
            foreach ($keys as $k) {
                if (isset($available[$k]) && $available[$k] !== null) {
                    $available[$k] = max(0, $available[$k] - $held->quantity);
                }
            }
            if (! $held->ticket_type_id) {
                $first = array_key_first($available);
                if ($first !== null && $available[$first] !== null) {
                    $available[$first] = max(0, $available[$first] - $held->quantity);
                }
            }
        }

        $sent = 0;

        foreach ($event->waitlistEntries()->whereNull('notified_at')->orderBy('id')->get() as $entry) {
            $candidates = $entry->ticket_type_id ? [$entry->ticket_type_id] : array_keys($available);

            $match = collect($candidates)->first(fn ($id) => isset($available[$id]) && ($available[$id] === null || $available[$id] >= $entry->quantity));

            if ($match === null) {
                continue;
            }

            if ($available[$match] !== null) {
                $available[$match] -= $entry->quantity;
            }

            $entry->claim_until = now()->addHours(self::CLAIM_HOURS);

            try {
                Mail::to($entry->email)->send(new WaitlistMail($entry->load('event.organizer')));
            } catch (\Throwable $e) {
                Log::error('Wartelisten-Mail fehlgeschlagen', ['entry' => $entry->id, 'error' => $e->getMessage()]);

                continue;
            }

            $entry->update(['notified_at' => now(), 'claim_until' => now()->addHours(self::CLAIM_HOURS)]);
            $sent++;
        }

        return $sent;
    }

    /** Schliesst Einträge ab: Wer nach der Benachrichtigung bestellt hat, gilt als erledigt. Wer die Frist verpasst, rutscht weiter. */
    public function settle(Event $event): void
    {
        $event->waitlistEntries()->whereNotNull('notified_at')->whereNull('claimed_at')->whereNull('expired_at')->get()->each(function ($entry) use ($event) {
            $ordered = $event->orders()->where('customer_email', $entry->email)->where('created_at', '>=', $entry->notified_at)
                ->whereNotIn('status', ['cancelled', 'expired', 'refunded'])->exists();

            if ($ordered) {
                $entry->update(['claimed_at' => now()]);
            } elseif ($entry->claim_until && $entry->claim_until->isPast()) {
                $entry->update(['expired_at' => now()]);
            }
        });
    }

    private function freeSeats(Event $event, int $ticketTypeId): int
    {
        $total = Seat::where('event_id', $event->id)->where('is_blocked', false)
            ->whereHas('section', fn ($q) => $q->where('ticket_type_id', $ticketTypeId))->count();

        $taken = Ticket::holding()->where('event_id', $event->id)->whereNotNull('seat_id')->where('ticket_type_id', $ticketTypeId)->count();

        return max(0, $total - $taken);
    }
}
