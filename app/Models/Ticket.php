<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Ticket de la file d'attente (numéro du jour). */
class Ticket extends Model
{
    public const ACTIVE = ['waiting', 'called'];

    protected $fillable = ['staff_id', 'service_id', 'day', 'number', 'token', 'name', 'phone', 'locale', 'source', 'status'];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'number' => 'integer',
            'called_at' => 'datetime',
            'finished_at' => 'datetime',
            'notified_at' => 'datetime',
            'stamped_at' => 'datetime',
        ];
    }

    public function salon(): BelongsTo
    {
        return $this->belongsTo(Salon::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function pushSubscriptions(): MorphMany
    {
        return $this->morphMany(PushSubscription::class, 'subscriber');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function url(): string
    {
        return route('ticket.show', [$this->salon->slug, $this->token]);
    }
}
