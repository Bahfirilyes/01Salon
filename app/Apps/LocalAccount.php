<?php

namespace App\Apps;

use App\Models\Salon;
use App\Models\User;
use App\Services\SalonFactory;

/**
 * « Mes applications », partie propre à 01Salon : le compte est le salon.
 * Avec 01Fidélité, l'activation relie aussi la carte de fidélité (QR commun, tampon automatique).
 */
class LocalAccount
{
    /** Synchronisation des comptes liés (Sync) : le modèle du commerce et ses champs partagés avec les autres applis. */
    public const BUSINESS = \App\Models\Salon::class;

    public const SYNC = ['name', 'phone', 'whatsapp', 'address'];

    public function business(User $user): ?\App\Models\Salon
    {
        return $user->salon;
    }

    /** Valeurs reçues d'une autre appli, au format de celle-ci. */
    public function incoming(array $values): array
    {
        if (array_key_exists('whatsapp', $values)) {
            $values['whatsapp'] = \App\Support\Phone::normalize($values['whatsapp']);
        }

        return $values;
    }

    public function storeLogo(\Illuminate\Database\Eloquent\Model $b, \Illuminate\Http\UploadedFile $file): void
    {
        $b->logo_path = \App\Services\Logo::store($file, $b->logo_path);
        $b->save();
    }

    public function removeLogo(\Illuminate\Database\Eloquent\Model $b): void
    {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($b->logo_path);
        $b->logo_path = null;
        $b->save();
    }

    public function profile(User $user): array
    {
        $s = $user->salon;
        abort_unless($s, 404);

        return ['account_id' => $s->id, 'name' => $user->name, 'email' => $user->email, 'business' => $s->name, 'whatsapp' => $s->whatsapp, 'locale' => $user->locale ?? 'ar'];
    }

    public function userFor(int $accountId): ?User
    {
        return Salon::find($accountId)?->owner;
    }

    /** @return array{0: User, 1: int, 2: string} */
    public function create(array $data): array
    {
        $salon = app(SalonFactory::class)->create([
            'salon' => $data['business'], 'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
            'whatsapp' => $data['whatsapp'] ?? null,
            'kind' => ($data['extra']['kind'] ?? 'men') === 'women' ? 'women' : 'men',
        ]);

        return [$salon->owner, $salon->id, $salon->name];
    }

    public function outgoingExtra(User $user, string $app): array
    {
        return $app === 'fidelite' ? ['activity' => 'coiffeur'] + $this->salonInfo($user->salon) : [];
    }

    public function activated(User $user, string $app, array $extra): void
    {
        if ($app === 'fidelite') {
            $this->setFidelite($user->salon, $extra);
        }
    }

    public function provisioned(User $user, string $from, array $extra): array
    {
        if ($from !== 'fidelite') {
            return [];
        }
        $salon = $user->salon;
        $this->setFidelite($salon, $extra);

        return $this->salonInfo($salon);
    }

    private function salonInfo(Salon $salon): array
    {
        return ['salon_name' => $salon->name, 'salon_url' => $salon->publicUrl(), 'queue' => $salon->hasQueue(), 'booking' => $salon->hasBooking()];
    }

    private function setFidelite(Salon $salon, array $extra): void
    {
        if (blank($extra['fidelite_key'] ?? null)) {
            return;
        }
        $salon->forceFill([
            'fidelite_key' => $extra['fidelite_key'],
            'fidelite_name' => $extra['fidelite_name'] ?? null,
            'fidelite_url' => $extra['fidelite_join'] ?? null,
            'fidelite_linked_at' => now(),
        ])->save();
    }
}
