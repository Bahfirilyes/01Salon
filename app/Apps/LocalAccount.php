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

    /* ---------- Page « Paramètres » unique (App\Apps\Settings) ---------- */

    /** Réglages propres à 01Salon (le salon et le compte sont dans la partie commune). */
    public function settingsSections(User $user): array
    {
        $salon = $user->salon;
        abort_unless($salon, 404);
        $days = \App\Http\Controllers\Dashboard\SettingsController::days();

        return [[
            'id' => 'fonctionnement',
            'title' => __('Fonctionnement'),
            'fields' => [
                ['name' => 'mode', 'type' => 'radio', 'label' => __('Ce que vos clients peuvent faire'), 'value' => $salon->mode, 'options' => [
                    ['value' => 'queue', 'label' => __('File d\'attente seule'), 'hint' => __('Les clients prennent leur tour à distance (salons hommes).')],
                    ['value' => 'booking', 'label' => __('Rendez-vous seuls'), 'hint' => __('Les clients choisissent un créneau (salons femmes, esthétique).')],
                    ['value' => 'both', 'label' => __('Les deux'), 'hint' => __('Rendez-vous prioritaires + file pour les clients sans rendez-vous.')],
                ]],
                ['name' => 'avg_minutes', 'type' => 'number', 'label' => __('Durée moyenne d\'un client (min)'), 'value' => $salon->avg_minutes, 'min' => 5, 'max' => 240, 'required' => true,
                    'hint' => __('Sert à estimer l\'attente affichée aux clients de la file.')],
                ['name' => 'notify_before', 'type' => 'select', 'label' => __('Prévenir le client quand il reste'), 'value' => $salon->notify_before,
                    'options' => array_map(fn ($n) => ['value' => $n, 'label' => $n === 0 ? __('Seulement quand c\'est son tour') : __(':n personne(s) avant lui', ['n' => $n])], range(0, 5))],
                ['name' => 'slot_minutes', 'type' => 'select', 'label' => __('Créneaux proposés toutes les'), 'value' => $salon->slot_minutes,
                    'options' => array_map(fn ($n) => ['value' => $n, 'label' => \App\Models\Service::minutes($n)], [10, 15, 20, 30, 60])],
                ['name' => 'days_ahead', 'type' => 'number', 'label' => __('Réservation possible jusqu\'à (jours)'), 'value' => $salon->days_ahead, 'min' => 0, 'max' => 60, 'required' => true],
                ['name' => 'min_notice', 'type' => 'number', 'label' => __('Délai minimum avant un rendez-vous (min)'), 'value' => $salon->min_notice, 'min' => 0, 'max' => 2880, 'step' => 15, 'required' => true],
                ['name' => 'default_locale', 'type' => 'select', 'label' => __('Langue des pages client'), 'value' => $salon->default_locale,
                    'options' => [['value' => 'ar', 'label' => 'العربية'], ['value' => 'fr', 'label' => 'Français']]],
                ['name' => 'color', 'type' => 'color', 'label' => __('Couleur des pages client'), 'value' => $salon->color],
            ],
        ], [
            'id' => 'horaires',
            'title' => __('Horaires d\'ouverture'),
            'hint' => __('Deuxième plage facultative (ex. pause de midi).'),
            'fields' => [
                ['name' => 'hours', 'type' => 'hours', 'label' => '', 'value' => $salon->weekHours(),
                    'days' => array_map(fn ($d) => [$d, $days[$d]], [6, 0, 1, 2, 3, 4, 5])],
            ],
        ]];
    }

    /** Enregistre une section de settingsSections ; renvoie le message à afficher. */
    public function saveSettings(User $user, string $section, array $values): string
    {
        $salon = $user->salon;
        abort_unless($salon, 404);

        if ($section === 'fonctionnement') {
            $data = $this->check($user, $section, $values, [
                'mode' => ['required', \Illuminate\Validation\Rule::in(Salon::MODES)],
                'avg_minutes' => ['required', 'integer', 'min:5', 'max:240'],
                'notify_before' => ['required', 'integer', 'min:0', 'max:10'],
                'slot_minutes' => ['required', \Illuminate\Validation\Rule::in([10, 15, 20, 30, 60])],
                'days_ahead' => ['required', 'integer', 'min:0', 'max:60'],
                'min_notice' => ['required', 'integer', 'min:0', 'max:2880'],
                'default_locale' => ['required', \Illuminate\Validation\Rule::in(['ar', 'fr'])],
                'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            ]);
            $salon->fill($data);
            $modeChanged = $salon->isDirty('mode');
            $salon->save();
            if ($modeChanged) {
                app(\App\Services\Fidelite::class)->sync($salon);
            }

            return __('Paramètres enregistrés.');
        }

        if ($section === 'horaires') {
            $input = $this->check($user, $section, $values, [
                'hours' => ['array'],
                'hours.*.open' => ['nullable', 'boolean'],
                'hours.*.ranges' => ['array', 'max:2'],
                'hours.*.ranges.*.0' => ['nullable', 'date_format:H:i'],
                'hours.*.ranges.*.1' => ['nullable', 'date_format:H:i'],
            ]);
            $days = \App\Http\Controllers\Dashboard\SettingsController::days();
            $hours = [];
            for ($d = 0; $d <= 6; $d++) {
                $day = $input['hours'][$d] ?? [];
                $ranges = [];
                if (! empty($day['open'])) {
                    foreach ($day['ranges'] ?? [] as $r) {
                        if (! empty($r[0]) && ! empty($r[1])) {
                            if ($r[0] >= $r[1]) {
                                throw \Illuminate\Validation\ValidationException::withMessages(['hours' => __('Horaires de :day : l\'heure de fermeture doit être après l\'ouverture.', ['day' => $days[$d]])]);
                            }
                            $ranges[] = [$r[0], $r[1]];
                        }
                    }
                }
                usort($ranges, fn ($a, $b) => strcmp($a[0], $b[0]));
                $hours[(string) $d] = $ranges;
            }
            $salon->forceFill(['hours' => $hours])->save();

            return __('Horaires enregistrés.');
        }

        abort(404);
    }

    /** Valide une section avec les libellés affichés comme noms de champs (« durée moyenne… » plutôt que « avg minutes »). */
    private function check(User $user, string $section, array $values, array $rules, array $messages = []): array
    {
        $fields = collect($this->settingsSections($user))->firstWhere('id', $section)['fields'] ?? [];
        $names = collect($fields)->filter(fn ($f) => filled($f['label']))->mapWithKeys(fn ($f) => [$f['name'] => mb_strtolower($f['label'])])
            ->put('latitude', mb_strtolower(__('Latitude')))->put('longitude', mb_strtolower(__('Longitude')))->all();

        return \Illuminate\Support\Facades\Validator::make($values, $rules, $messages, $names)->validate();
    }

    /** Formule et échéance, pour le bloc « Mes abonnements ». */
    public function planSummary(User $user): ?array
    {
        $salon = $user->salon;

        return $salon ? [
            'name' => $salon->planName(),
            'until' => $salon->expires_at?->format('d/m/Y'),
            'expired' => $salon->isExpired(),
            'days_left' => $salon->daysLeft(),
        ] : null;
    }
}
