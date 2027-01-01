<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Salon extends Model
{
    public const MODES = ['queue', 'booking', 'both'];

    protected $fillable = [
        'name', 'slug', 'phone', 'whatsapp', 'address', 'logo_path', 'color', 'mode', 'queue_open',
        'avg_minutes', 'notify_before', 'slot_minutes', 'days_ahead', 'min_notice', 'hours', 'default_locale',
        'plan', 'expires_at', 'is_active',
    ];

    protected $hidden = ['fidelite_key'];

    protected function casts(): array
    {
        return [
            'queue_open' => 'boolean',
            'is_active' => 'boolean',
            'hours' => 'array',
            'expires_at' => 'date',
            'fidelite_key' => 'encrypted',
            'fidelite_linked_at' => 'datetime',
            'avg_minutes' => 'integer',
            'notify_before' => 'integer',
            'slot_minutes' => 'integer',
            'days_ahead' => 'integer',
            'min_notice' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class)->orderBy('position')->orderBy('id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('position')->orderBy('id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /* ---------- Modes ---------- */

    public function hasQueue(): bool
    {
        return in_array($this->mode, ['queue', 'both'], true);
    }

    public function hasBooking(): bool
    {
        return in_array($this->mode, ['booking', 'both'], true);
    }

    /** La file accepte-t-elle des tickets en ligne maintenant ? */
    public function queueAcceptsOnline(): bool
    {
        return $this->isOnline() && $this->hasQueue() && $this->queue_open;
    }

    /** Réservation en ligne possible (au moins une prestation et un coiffeur actifs). */
    public function bookingAvailable(): bool
    {
        return $this->isOnline() && $this->hasBooking()
            && $this->services()->where('active', true)->exists()
            && $this->staff()->where('active', true)->exists();
    }

    /* ---------- Horaires ---------- */

    /** Horaires de la semaine : ['0' => [['09:00', '19:00']], …] (0 = dimanche). */
    public function weekHours(): array
    {
        $hours = $this->hours ?: config('salon.default_hours');
        $out = [];
        for ($d = 0; $d <= 6; $d++) {
            $out[(string) $d] = array_values(array_filter($hours[(string) $d] ?? $hours[$d] ?? [], fn ($r) => is_array($r) && count($r) === 2 && $r[0] < $r[1]));
        }

        return $out;
    }

    /**
     * Plages d'ouverture d'un jour donné, en dates complètes.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function intervalsOn(CarbonImmutable $day): array
    {
        $day = $day->startOfDay();

        return array_map(fn ($r) => [$day->setTimeFromTimeString($r[0]), $day->setTimeFromTimeString($r[1])], $this->weekHours()[(string) $day->dayOfWeek]);
    }

    public function isOpenAt(CarbonImmutable $at): bool
    {
        foreach ($this->intervalsOn($at) as [$from, $to]) {
            if ($at->gte($from) && $at->lt($to)) {
                return true;
            }
        }

        return false;
    }

    /* ---------- Abonnement ---------- */

    public function isOnline(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->endOfDay()->isPast();
    }

    public function daysLeft(): ?int
    {
        return $this->expires_at === null ? null : (int) now()->startOfDay()->diffInDays($this->expires_at->copy()->startOfDay(), false);
    }

    public function expiresSoon(): bool
    {
        $d = $this->daysLeft();

        return $d !== null && $d >= 0 && $d <= config('salon.expiring_days', 7);
    }

    /** Au moins une échéance au-delà de l'essai d'inscription (formule payée un jour). */
    public function paidOnce(): bool
    {
        return $this->expires_at !== null && $this->created_at !== null
            && $this->expires_at->gt($this->created_at->copy()->addDays((int) config('salon.trial_days') + 1));
    }

    public function planConfig(): array
    {
        $plans = config('salon.plans');

        return $plans[$this->plan] ?? $plans[array_key_first($plans)];
    }

    public function planName(): string
    {
        return $this->planConfig()['name'];
    }

    public function allows(string $feature): bool
    {
        return (bool) ($this->planConfig()[$feature] ?? false);
    }

    public function limit(string $key): ?int
    {
        return $this->planConfig()[$key] ?? null;
    }

    public function canAddStaff(): bool
    {
        $max = $this->limit('max_staff');

        return $max === null || $this->staff()->count() < $max;
    }

    /* ---------- 01Fidélité ---------- */

    public function fideliteLinked(): bool
    {
        return filled($this->fidelite_key) && filled($this->fidelite_url);
    }

    /** Liaison active : liée et incluse dans la formule. */
    public function fideliteOn(): bool
    {
        return $this->fideliteLinked() && $this->allows('fidelite');
    }

    /* ---------- Liens ---------- */

    public function publicUrl(): string
    {
        return route('salon.show', $this->slug);
    }

    /** Page des clients (QR code, lien à partager, « Voir la page client ») : la carte unique 01Fidélité quand les deux sont liées. */
    public function clientUrl(): string
    {
        return $this->fideliteOn() && $this->fidelite_url ? $this->fidelite_url : $this->publicUrl();
    }

    public function qrUrl(): string
    {
        return $this->clientUrl();
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1));
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'salon';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
