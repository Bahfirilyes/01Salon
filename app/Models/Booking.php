<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Rendez-vous. */
class Booking extends Model
{
    /** Statuts qui occupent le créneau du coiffeur. */
    public const BLOCKING = ['confirmed', 'done'];

    protected $fillable = ['staff_id', 'service_id', 'service_name', 'starts_at', 'ends_at', 'token', 'name', 'phone', 'locale', 'note', 'status', 'source'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reminded_at' => 'datetime',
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

    /** Le client peut encore l'annuler (confirmé et pas commencé). */
    public function cancellable(): bool
    {
        return $this->status === 'confirmed' && $this->starts_at->isFuture();
    }

    public function url(): string
    {
        return route('booking.show', [$this->salon->slug, $this->token]);
    }
}
