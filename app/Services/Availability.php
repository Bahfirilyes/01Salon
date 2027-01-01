<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\Service;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Créneaux libres pour un rendez-vous : horaires du salon, durée de la prestation,
 * rendez-vous déjà pris par chaque coiffeur, délai minimum et jours de réservation ouverts.
 */
class Availability
{
    /**
     * Jours réservables à partir d'aujourd'hui.
     *
     * @return list<array{date: string, day: CarbonImmutable, open: bool}>
     */
    public function days(Salon $salon): array
    {
        $today = CarbonImmutable::today();
        $days = [];
        for ($i = 0; $i <= max(0, $salon->days_ahead); $i++) {
            $d = $today->addDays($i);
            $days[] = ['date' => $d->toDateString(), 'day' => $d, 'open' => $salon->intervalsOn($d) !== []];
        }

        return $days;
    }

    /**
     * Heures de début possibles ce jour-là, avec le coiffeur attribué (le moins chargé si « peu importe »).
     *
     * @return array<string, int> ['09:15' => staff_id, …]
     */
    public function slots(Salon $salon, Service $service, ?int $staffId, CarbonImmutable $day, bool $bySalon = false): array
    {
        $day = $day->startOfDay();
        $today = CarbonImmutable::today();
        if ($day->lt($today) || (! $bySalon && $day->gt($today->addDays($salon->days_ahead)))) {
            return [];
        }

        $staff = $this->staff($salon, $staffId);
        if ($staff->isEmpty()) {
            return [];
        }

        $bookings = Booking::where('salon_id', $salon->id)
            ->whereIn('staff_id', $staff->pluck('id'))
            ->whereIn('status', Booking::BLOCKING)
            ->where('starts_at', '<', $day->addDay())
            ->where('ends_at', '>', $day)
            ->get(['staff_id', 'starts_at', 'ends_at'])
            ->groupBy('staff_id');

        // le salon (rendez-vous pris au téléphone) n'a pas de délai minimum
        $earliest = CarbonImmutable::now()->addMinutes($bySalon ? 0 : $salon->min_notice);
        $step = max(5, $salon->slot_minutes);
        $duration = max(5, $service->duration);
        $slots = [];

        foreach ($salon->intervalsOn($day) as [$from, $to]) {
            for ($t = $from; $t->addMinutes($duration)->lte($to); $t = $t->addMinutes($step)) {
                if ($t->lt($earliest)) {
                    continue;
                }
                $end = $t->addMinutes($duration);
                $free = $staff->filter(fn (Staff $s) => ! ($bookings[$s->id] ?? collect())->contains(
                    fn ($b) => $b->starts_at->lt($end) && $b->ends_at->gt($t)
                ));
                if ($free->isNotEmpty()) {
                    // « peu importe » : le coiffeur qui a le moins de rendez-vous ce jour-là
                    $slots[$t->format('H:i')] = $free->sortBy(fn (Staff $s) => [($bookings[$s->id] ?? collect())->count(), $s->position, $s->id])->first()->id;
                }
            }
        }

        return $slots;
    }

    /**
     * Enregistre un rendez-vous si le créneau est toujours libre (verrou sur le salon : deux clients ne peuvent pas prendre le même).
     *
     * @param  array{name: string, phone: string, note?: ?string, locale?: ?string}  $client
     */
    public function book(Salon $salon, Service $service, ?int $staffId, CarbonImmutable $day, string $time, array $client, bool $bySalon = false): Booking
    {
        return DB::transaction(function () use ($salon, $service, $staffId, $day, $time, $client, $bySalon) {
            Salon::whereKey($salon->id)->lockForUpdate()->first();

            $slots = $this->slots($salon, $service, $staffId, $day, $bySalon);
            if (! isset($slots[$time])) {
                throw ValidationException::withMessages(['time' => __('Ce créneau vient d\'être pris. Choisissez-en un autre.')]);
            }

            $start = $day->startOfDay()->setTimeFromTimeString($time);
            $booking = new Booking([
                'staff_id' => $slots[$time],
                'service_id' => $service->id,
                'service_name' => $service->name,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes(max(5, $service->duration)),
                'token' => Str::random(40),
                'name' => $client['name'],
                'phone' => $client['phone'],
                'note' => $client['note'] ?? null,
                'locale' => $client['locale'] ?? null,
                'status' => 'confirmed',
                'source' => $client['source'] ?? ($bySalon ? 'phone' : 'online'),
            ]);
            $booking->salon()->associate($salon);
            $booking->save();

            return $booking;
        });
    }

    /** @return Collection<int, Staff> */
    private function staff(Salon $salon, ?int $staffId): Collection
    {
        return $salon->staff()->where('active', true)->when($staffId, fn ($q) => $q->whereKey($staffId))->get();
    }
}
