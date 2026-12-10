<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Verlauf eines Gastes: Einladung, Erinnerung, Antwort. */
class PartyGuestEvent extends Model
{
    public const UPDATED_AT = null;

    public const LABELS = [
        'invited' => 'Einladung gesendet', 'reminded' => 'Erinnerung gesendet', 'auto_reminded' => 'Automatische Erinnerung',
        'opened' => 'Einladung geöffnet', 'responded' => 'Geantwortet',
    ];

    protected $fillable = ['party_id', 'party_guest_id', 'type', 'detail'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(PartyGuest::class, 'party_guest_id');
    }

    public function label(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }
}
