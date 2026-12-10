<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitlistEntry extends Model
{
    protected $fillable = ['event_id', 'ticket_type_id', 'name', 'email', 'quantity', 'notified_at', 'claim_until', 'claimed_at', 'expired_at'];

    protected function casts(): array
    {
        return ['notified_at' => 'datetime', 'claim_until' => 'datetime', 'claimed_at' => 'datetime', 'expired_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }
}
