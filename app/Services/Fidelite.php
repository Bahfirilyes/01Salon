<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Salon;
use App\Models\Ticket;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Liaison avec 01Fidélité : le salon colle la clé de liaison affichée dans 01Fidélité (Paramètres › 01Salon).
 * Ensuite chaque client servi reçoit automatiquement un tampon (retrouvé ou inscrit par son numéro),
 * et le QR code de la carte devient le QR commun (la carte propose « Prendre mon tour / Réserver »).
 */
class Fidelite
{
    public function link(Salon $salon, string $key): void
    {
        try {
            $res = Http::acceptJson()->timeout(10)->withToken($key)
                ->post(config('salon.fidelite_url').'/api/salon/link', [
                    'salon_name' => $salon->name,
                    'salon_url' => $salon->publicUrl(),
                    'queue' => $salon->hasQueue(),
                    'booking' => $salon->hasBooking(),
                    'salon_id' => $salon->id,
                ]);
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['key' => __('01Fidélité ne répond pas. Réessayez dans quelques minutes.')]);
        }
        if ($res->status() === 401 || $res->status() === 404) {
            throw ValidationException::withMessages(['key' => __('Clé de liaison incorrecte. Copiez-la depuis 01Fidélité › Paramètres › 01Salon.')]);
        }
        if (! $res->successful() || ! $res->json('join_url')) {
            throw ValidationException::withMessages(['key' => __('01Fidélité ne répond pas. Réessayez dans quelques minutes.')]);
        }

        $salon->forceFill([
            'fidelite_key' => $key,
            'fidelite_name' => $res->json('name'),
            'fidelite_url' => $res->json('join_url'),
            'fidelite_linked_at' => now(),
        ])->save();
        // « Mes applications » : passage d'une appli à l'autre pour le même commerçant
        if ($res->json('account_id') && $salon->owner) {
            \App\Apps\Apps::remember($salon->owner, 'fidelite', (int) $res->json('account_id'), $res->json('name'));
        }
    }

    /** Met à jour, côté 01Fidélité, le nom et les modes proposés (après un changement des paramètres). */
    public function sync(Salon $salon): void
    {
        if (! $salon->fideliteLinked()) {
            return;
        }
        try {
            Http::acceptJson()->timeout(8)->withToken($salon->fidelite_key)->post(config('salon.fidelite_url').'/api/salon/link', [
                'salon_name' => $salon->name,
                'salon_url' => $salon->publicUrl(),
                'queue' => $salon->hasQueue() && $salon->fideliteOn(),
                'booking' => $salon->hasBooking() && $salon->fideliteOn(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function unlink(Salon $salon): void
    {
        if ($salon->fidelite_key) {
            try {
                Http::acceptJson()->timeout(8)->withToken($salon->fidelite_key)->delete(config('salon.fidelite_url').'/api/salon/link');
            } catch (Throwable $e) {
                report($e);
            }
        }
        if ($salon->owner) {
            \App\Apps\Apps::forget($salon->owner, 'fidelite');
        }
        $salon->forceFill(['fidelite_key' => null, 'fidelite_name' => null, 'fidelite_url' => null, 'fidelite_linked_at' => null])->save();
    }

    /** Notification d'un ticket ou rendez-vous pris depuis la carte : envoyée sur la carte 01Fidélité du client. */
    public function notify(Ticket|Booking $visit, string $title, string $body): bool
    {
        $salon = $visit->salon;
        if (! $salon->fideliteOn() || ! $visit->phone) {
            return false;
        }
        try {
            return Http::acceptJson()->timeout(8)->withToken($salon->fidelite_key)->post(config('salon.fidelite_url').'/api/salon/notify', [
                'phone' => $visit->phone,
                'title' => $title,
                'body' => $body,
            ])->successful();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Tampon pour un client servi (une seule fois par passage). */
    public function stamp(Ticket|Booking $visit): bool
    {
        $salon = $visit->salon;
        if (! $salon->fideliteOn() || ! $visit->phone || $visit->stamped_at) {
            return false;
        }
        try {
            $res = Http::acceptJson()->timeout(8)->withToken($salon->fidelite_key)->post(config('salon.fidelite_url').'/api/salon/stamp', [
                'phone' => $visit->phone,
                'name' => $visit->name,
                'locale' => $visit->locale,
                'ref' => ($visit instanceof Ticket ? 't' : 'b').$visit->id,
            ]);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
        if ($res->successful()) {
            $visit->forceFill(['stamped_at' => now()])->save();

            return true;
        }
        logger()->warning('01Fidélité : tampon refusé', ['salon' => $salon->id, 'status' => $res->status(), 'body' => mb_substr($res->body(), 0, 200)]);

        return false;
    }
}
