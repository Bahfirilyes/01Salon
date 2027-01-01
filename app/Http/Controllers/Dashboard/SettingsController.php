<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Services\Fidelite;
use App\Services\Logo;
use App\Services\QrCode;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function edit(Request $request)
    {
        return view('dashboard.settings', [
            'days' => self::days(),
            // cette appli et les applis reliées, chacune avec ses réglages propres
            'apps' => app(\App\Apps\Settings::class)->all($request->user()),
        ]);
    }

    /** Partie commune : le salon (appliqué aux autres applis reliées par App\Apps\Sync). */
    public function update(Request $request, Fidelite $fidelite)
    {
        $salon = $request->attributes->get('salon');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'whatsapp' => ['nullable', 'string', 'max:20', fn ($a, $v, $fail) => $v === null || Phone::valid($v) || $fail(__('Numéro de téléphone invalide.'))],
            'address' => ['nullable', 'string', 'max:190'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [], ['name' => __('nom du salon')]);

        if ($request->hasFile('logo')) {
            $salon->logo_path = Logo::store($request->file('logo'), $salon->logo_path);
        } elseif ($request->boolean('remove_logo') && $salon->logo_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($salon->logo_path);
            $salon->logo_path = null;
        }

        $salon->fill(collect($data)->except(['logo', 'remove_logo', 'whatsapp'])->all());
        $salon->whatsapp = Phone::normalize($data['whatsapp'] ?? null);
        $changed = $salon->isDirty('name');
        $salon->save();
        if ($changed) {
            $fidelite->sync($salon);
        }

        return redirect(route('settings.edit').'#commerce')->with('status', __('Paramètres enregistrés.'));
    }

    /** Horaires d'ouverture : jusqu'à deux plages par jour (ex. 09:00–12:30 et 14:00–19:00). */
    public function hours(Request $request)
    {
        $salon = $request->attributes->get('salon');
        $input = $request->validate([
            'hours' => ['array'],
            'hours.*.open' => ['nullable', 'boolean'],
            'hours.*.ranges' => ['array', 'max:2'],
            'hours.*.ranges.*.0' => ['nullable', 'date_format:H:i'],
            'hours.*.ranges.*.1' => ['nullable', 'date_format:H:i'],
        ]);

        $hours = [];
        for ($d = 0; $d <= 6; $d++) {
            $day = $input['hours'][$d] ?? [];
            $ranges = [];
            if (! empty($day['open'])) {
                foreach ($day['ranges'] ?? [] as $r) {
                    if (! empty($r[0]) && ! empty($r[1])) {
                        if ($r[0] >= $r[1]) {
                            return back()->withErrors(['hours' => __('Horaires de :day : l\'heure de fermeture doit être après l\'ouverture.', ['day' => self::days()[$d]])])->withInput();
                        }
                        $ranges[] = [$r[0], $r[1]];
                    }
                }
            }
            usort($ranges, fn ($a, $b) => strcmp($a[0], $b[0]));
            $hours[(string) $d] = $ranges;
        }
        $salon->forceFill(['hours' => $hours])->save();

        return redirect(route('settings.edit').'#horaires')->with('status', __('Horaires enregistrés.'));
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();

        return redirect(route('settings.edit').'#acces')->with('status', __('Mot de passe modifié.'));
    }

    public function link(Request $request, Fidelite $fidelite)
    {
        $salon = $request->attributes->get('salon');
        if (! $salon->allows('fidelite')) {
            return back()->with('error', __('La liaison avec 01Fidélité est incluse dans la formule Pro.'));
        }
        $data = $request->validate(['key' => ['required', 'string', 'min:20', 'max:100']], [], ['key' => __('clé de liaison')]);
        $fidelite->link($salon, trim($data['key']));

        return redirect(route('settings.edit').'#fidelite')->with('status', __('Salon lié à votre carte de fidélité « :name ». Imprimez la nouvelle affiche : un seul QR code pour tout.', ['name' => $salon->fidelite_name]));
    }

    public function unlink(Request $request, Fidelite $fidelite)
    {
        $fidelite->unlink($request->attributes->get('salon'));

        return redirect(route('settings.edit').'#fidelite')->with('status', __('Liaison avec 01Fidélité supprimée.'));
    }

    /** Affiche A5 à imprimer : QR code du salon (ou QR commun avec la carte de fidélité). */
    public function poster(Request $request)
    {
        $salon = $request->attributes->get('salon');

        return view('dashboard.poster', ['qr' => QrCode::svg($salon->qrUrl(), 480, 0)]);
    }

    /** Appli installable de l'espace salon. */
    public function manifest()
    {
        return response()->json([
            'name' => '01Salon',
            'short_name' => '01Salon',
            'start_url' => route('dashboard'),
            'scope' => url('/dashboard'),
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#068fd9',
            'icons' => [
                ['src' => asset('img/apple-touch-icon.png'), 'sizes' => '180x180', 'type' => 'image/png'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }

    /** @return array<int, string> 0 = dimanche */
    public static function days(): array
    {
        return [__('Dimanche'), __('Lundi'), __('Mardi'), __('Mercredi'), __('Jeudi'), __('Vendredi'), __('Samedi')];
    }
}
