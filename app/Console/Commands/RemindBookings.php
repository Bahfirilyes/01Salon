<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\Push;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('salon:remind')]
#[Description('Rappelle leurs rendez-vous aux clients (notification, environ 2 h avant)')]
class RemindBookings extends Command
{
    public function handle(): int
    {
        $before = (int) config('salon.booking.remind_before', 120);
        $sent = 0;

        Booking::with('salon')
            ->where('status', 'confirmed')
            ->whereNull('reminded_at')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addMinutes($before))
            ->each(function (Booking $b) use (&$sent) {
                $b->forceFill(['reminded_at' => now()])->save();
                $sent += Push::send(
                    $b,
                    __('Rappel de rendez-vous', [], $b->locale),
                    __('Aujourd\'hui à :time chez :salon (:service).', ['time' => $b->starts_at->format('H:i'), 'salon' => $b->salon->name, 'service' => $b->service_name], $b->locale),
                    $b->url(),
                ) > 0 ? 1 : 0;
            });

        $this->info("Rappels envoyés : $sent");

        return self::SUCCESS;
    }
}
