<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;

/** Crée un compte + son salon, avec des prestations et un coiffeur de départ (inscription libre ou admin central). */
class SalonFactory
{
    /** @param array{salon: string, name: string, email: string, password: string, whatsapp: ?string, kind?: string, mode?: string, plan?: string, expires_at?: ?string} $data */
    public function create(array $data): Salon
    {
        return DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'locale' => 'ar']);
            $women = ($data['kind'] ?? 'men') === 'women';

            $salon = new Salon([
                'name' => $data['salon'],
                'slug' => Salon::uniqueSlug($data['salon']),
                'whatsapp' => Phone::normalize($data['whatsapp'] ?? null),
                'phone' => $data['whatsapp'] ?? null,
                // salons hommes : surtout sans rendez-vous ; salons femmes : surtout sur rendez-vous
                'mode' => $data['mode'] ?? ($women ? 'booking' : 'both'),
                'avg_minutes' => $women ? 45 : config('salon.queue.avg_minutes'),
                'notify_before' => config('salon.queue.notify_before'),
                'slot_minutes' => config('salon.booking.slot_minutes'),
                'days_ahead' => config('salon.booking.days_ahead'),
                'min_notice' => config('salon.booking.min_notice'),
                'hours' => config('salon.default_hours'),
                'default_locale' => 'ar',
                'plan' => $data['plan'] ?? config('salon.trial_plan', 'pro'),
                'expires_at' => array_key_exists('expires_at', $data) ? $data['expires_at'] : now()->addDays((int) config('salon.trial_days'))->toDateString(),
            ]);
            $salon->owner()->associate($user);
            $salon->save();

            $salon->staff()->create(['name' => $data['name'], 'position' => 1]);
            $services = $women
                ? [['قص الشعر', 45, 1000], ['براشينغ', 30, 800], ['صبغة', 120, 3000], ['تسريحة عروس', 180, null]]
                : [['حلاقة', 20, 300], ['حلاقة + لحية', 30, 500], ['لحية', 15, 200], ['حلاقة أطفال', 20, 250]];
            foreach ($services as $i => [$name, $duration, $price]) {
                $salon->services()->create(['name' => $name, 'duration' => $duration, 'price' => $price, 'position' => $i + 1]);
            }

            return $salon;
        });
    }
}
