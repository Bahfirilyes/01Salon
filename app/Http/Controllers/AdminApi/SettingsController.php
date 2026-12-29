<?php

namespace App\Http\Controllers\AdminApi;

use App\Http\Controllers\Controller;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * API d'administration : réglages de la plateforme (identité, inscription, formules, e-mails).
 * PUT accepte une mise à jour partielle : seules les clés envoyées sont modifiées.
 */
class SettingsController extends Controller
{
    public function show()
    {
        $c = fn ($k) => config('salon.'.$k);

        return [
            'values' => [
                'vendor_name' => $c('vendor_name'),
                'vendor_url' => $c('vendor_url'),
                'vendor_whatsapp' => $c('vendor_whatsapp'),
                'registration' => (bool) $c('registration'),
                'trial_days' => (int) $c('trial_days'),
                'trial_plan' => $c('trial_plan'),
                'expiring_days' => (int) $c('expiring_days'),
                'reminder_days' => [],
                'plans' => $c('plans'),
            ],
            'mail' => [
                'mailer' => config('mail.default') === 'smtp' ? 'smtp' : 'log',
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'scheme' => config('mail.mailers.smtp.scheme'),
                'username' => config('mail.mailers.smtp.username'),
                'has_password' => filled(config('mail.mailers.smtp.password')),
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
            ],
            'last_run' => null,
        ];
    }

    public function update(Request $request)
    {
        $plans = array_keys(config('salon.plans'));

        $data = $request->validate([
            'vendor_name' => ['sometimes', 'required', 'string', 'max:60'],
            'vendor_url' => ['sometimes', 'nullable', 'url', 'max:190'],
            'vendor_whatsapp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'registration' => ['sometimes', 'boolean'],
            'trial_days' => ['sometimes', 'required', 'integer', 'min:0', 'max:365'],
            'trial_plan' => ['sometimes', 'required', Rule::in($plans)],
            'expiring_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:60'],
            'plans' => ['sometimes', 'array'],
            'plans.*.name' => ['required', 'string', 'max:40'],
            'plans.*.tagline' => ['nullable', 'string', 'max:120'],
            'plans.*.max_staff' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'mail_mailer' => ['sometimes', 'required', Rule::in(['log', 'smtp'])],
            'mail_host' => ['nullable', 'required_if:mail_mailer,smtp', 'string', 'max:190'],
            'mail_port' => ['nullable', 'required_if:mail_mailer,smtp', 'integer', 'min:1', 'max:65535'],
            'mail_scheme' => ['nullable', Rule::in(['smtp', 'smtps'])],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:190'],
            'mail_password_clear' => ['sometimes', 'boolean'],
            'mail_from_address' => ['nullable', 'required_if:mail_mailer,smtp', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:80'],
        ], [], ['vendor_name' => 'nom', 'trial_days' => "durée d'essai", 'expiring_days' => 'délai « à renouveler »']);

        $values = [];
        foreach (['vendor_name', 'vendor_url', 'trial_plan'] as $k) {
            if (array_key_exists($k, $data)) {
                $values[$k] = $data[$k];
            }
        }
        foreach (['trial_days', 'expiring_days'] as $k) {
            if (array_key_exists($k, $data)) {
                $values[$k] = (int) $data[$k];
            }
        }
        if (array_key_exists('registration', $data)) {
            $values['registration'] = (bool) $data['registration'];
        }
        if (array_key_exists('vendor_whatsapp', $data)) {
            $values['vendor_whatsapp'] = Phone::normalize($data['vendor_whatsapp']);
        }
        if (array_key_exists('plans', $data)) {
            foreach ($plans as $p) {
                if (! isset($data['plans'][$p])) {
                    continue;
                }
                $in = $data['plans'][$p];
                $values['plans'][$p] = [
                    'name' => $in['name'],
                    'tagline' => $in['tagline'] ?? '',
                    'max_staff' => isset($in['max_staff']) ? (int) $in['max_staff'] : null,
                    'fidelite' => (bool) ($request->input("plans.$p.fidelite") ?? false),
                    'branding' => (bool) ($request->input("plans.$p.branding") ?? false),
                ];
            }
            $values['plans'] = array_merge(Settings::get('plans', []), $values['plans'] ?? []);
        }
        if (array_key_exists('mail_mailer', $data)) {
            foreach (['mail_mailer', 'mail_host', 'mail_port', 'mail_scheme', 'mail_username', 'mail_from_address', 'mail_from_name'] as $k) {
                $values[$k] = $data[$k] ?? null;
            }
            if (filled($data['mail_password'] ?? null)) {
                $values['mail_password'] = $data['mail_password'];
            }
            if (! empty($data['mail_password_clear'])) {
                $values['mail_password'] = null;
            }
        }

        if ($values) {
            Settings::put($values);
        }

        return ['message' => 'Réglages enregistrés.', 'settings' => $this->show()];
    }

    public function testMail(Request $request)
    {
        $to = $request->validate(['to' => ['required', 'email']])['to'];
        try {
            Mail::raw("Ceci est un e-mail de test envoyé par 01Salon.", fn ($m) => $m->to($to)->subject('01Salon : e-mail de test'));
        } catch (Throwable $e) {
            return response()->json(['message' => "Échec de l'envoi : ".$e->getMessage()], 422);
        }

        return ['message' => config('mail.default') === 'smtp' ? "E-mail de test envoyé à {$to}." : "Mode « Journal » : l'e-mail est écrit dans le journal de 01Salon."];
    }

    public function runReminders()
    {
        return ['message' => 'Pas encore de rappels d\'échéance par e-mail dans 01Salon.', 'last_run' => null];
    }
}
