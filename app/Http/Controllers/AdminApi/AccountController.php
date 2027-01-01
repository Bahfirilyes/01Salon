<?php

namespace App\Http\Controllers\AdminApi;

use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Services\SalonFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * API d'administration (contrat commun aux produits 01Consulting) : comptes salons.
 * Appelée uniquement par l'admin central, avec le jeton ADMIN_API_TOKEN.
 */
class AccountController extends Controller
{
    private const FILTERS = ['all', 'expiring', 'expired', 'suspended', 'unlimited', 'onboarding'];

    public function meta()
    {
        return [
            'product' => ['key' => 'salon', 'name' => '01Salon', 'account' => 'salon', 'accounts' => 'salons'],
            'delete_warning' => 'Le salon, sa file d\'attente, ses rendez-vous, prestations et coiffeurs seront effacés. L\'affiche QR imprimée ne fonctionnera plus.',
            'plans' => collect(config('salon.plans'))->map(fn ($p) => ['name' => $p['name'], 'tagline' => $p['tagline'] ?? ''])->all(),
            'trial_days' => (int) config('salon.trial_days'),
            'trial_plan' => config('salon.trial_plan'),
            'login_url' => route('login'),
            'annual_offer' => null,
            'flash_offer' => null,
            'create_fields' => [
                ['key' => 'kind', 'label' => 'Type de salon', 'type' => 'select', 'options' => ['men' => 'Hommes (barbier)', 'women' => 'Femmes / esthétique'], 'required' => false],
            ],
            'plan_fields' => [
                ['key' => 'name', 'label' => 'Nom affiché', 'type' => 'text', 'required' => true],
                ['key' => 'tagline', 'label' => 'Accroche', 'type' => 'text'],
                ['key' => 'max_staff', 'label' => 'Coiffeurs max', 'type' => 'number', 'nullable' => true, 'placeholder' => 'illimité'],
                ['key' => 'fidelite', 'label' => 'Liaison avec 01Fidélité (tampon automatique, QR commun)', 'type' => 'bool'],
                ['key' => 'branding', 'label' => 'Mention « 01Salon » sur les pages client', 'type' => 'bool'],
            ],
            'setting_fields' => [],
        ];
    }

    public function index(Request $request)
    {
        $filter = in_array($request->query('f'), self::FILTERS, true) ? $request->query('f') : 'all';
        $today = now()->toDateString();
        $soon = now()->addDays((int) config('salon.expiring_days', 7))->toDateString();

        $scopes = [
            'all' => fn ($q) => $q,
            'expiring' => fn ($q) => $q->where('is_active', true)->whereBetween('expires_at', [$today, $soon]),
            'expired' => fn ($q) => $q->where('is_active', true)->where('expires_at', '<', $today),
            'suspended' => fn ($q) => $q->where('is_active', false),
            'unlimited' => fn ($q) => $q->whereNull('expires_at'),
            // à accompagner : inscrits depuis moins de 30 jours, presque aucun client servi
            'onboarding' => fn ($q) => $q->where('is_active', true)->where('created_at', '>=', now()->subDays(30))->has('tickets', '<', 5),
        ];
        $counts = collect($scopes)->map(fn ($scope) => $scope(Salon::query())->count());

        $page = Salon::with('owner')
            ->withCount($this->metricCounts())
            ->tap($scopes[$filter])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('slug', 'like', '%'.$request->q.'%')
                ->orWhere('address', 'like', '%'.$request->q.'%')
                ->orWhereHas('owner', fn ($o) => $o->where('email', 'like', '%'.$request->q.'%'))))
            ->when(in_array($filter, ['expiring', 'expired'], true), fn ($q) => $q->orderBy('expires_at'), fn ($q) => $q->latest())
            ->paginate(30);

        return [
            'data' => $page->getCollection()->map(fn (Salon $s) => $this->present($s))->values(),
            'counts' => $counts,
            'page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }

    public function store(Request $request, SalonFactory $factory)
    {
        $data = $request->validate([
            'account_name' => ['required', 'string', 'max:120'],
            'kind' => ['nullable', Rule::in(['men', 'women'])],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'plan' => ['required', Rule::in(array_keys(config('salon.plans')))],
            'duration' => ['required', Rule::in(['trial', '1', '3', '6', '12', 'unlimited'])],
        ], [], ['account_name' => 'nom du salon', 'name' => 'nom du gérant', 'duration' => 'durée']);

        $password = $this->newPassword();
        $salon = $factory->create([
            'salon' => $data['account_name'],
            'kind' => $data['kind'] ?? 'men',
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $password,
            'whatsapp' => $data['whatsapp'] ?? null,
            'plan' => $data['plan'],
            'expires_at' => $this->expiry($data['duration']),
        ]);

        return response()->json(['account' => $this->present($salon->fresh('owner')), 'credentials' => $this->credentials($salon, $password)], 201);
    }

    public function show(Salon $salon)
    {
        return ['account' => $this->present($salon)];
    }

    public function update(Request $request, Salon $salon)
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys(config('salon.plans')))],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['required', 'boolean'],
        ]);
        $salon->update(['plan' => $data['plan'], 'expires_at' => $data['expires_at'] ?? null, 'is_active' => (bool) $data['is_active']]);

        return ['account' => $this->present($salon->fresh('owner')), 'message' => "« {$salon->name} » mis à jour."];
    }

    /** Prolonge de N mois à partir de l'échéance actuelle (ou d'aujourd'hui si déjà expiré). */
    public function extend(Request $request, Salon $salon)
    {
        $months = (int) $request->validate(['months' => ['required', Rule::in(['1', '3', '6', '12', 1, 3, 6, 12])]])['months'];
        $from = $salon->expires_at && $salon->expires_at->isFuture() ? $salon->expires_at->copy() : now();
        $salon->update(['expires_at' => $from->addMonths($months)->toDateString()]);

        return ['account' => $this->present($salon->fresh('owner')), 'message' => "« {$salon->name} » prolongé jusqu'au {$salon->expires_at->format('d/m/Y')}."];
    }

    public function applyOffer()
    {
        abort(422, 'Aucune offre spéciale pour 01Salon.');
    }

    public function resetPassword(Salon $salon)
    {
        abort_unless($salon->owner, 404);
        $password = $this->newPassword();
        $salon->owner->update(['password' => $password]);

        return ['credentials' => $this->credentials($salon, $password), 'message' => "Nouveau mot de passe créé pour « {$salon->name} »."];
    }

    /** Lien de connexion signé (2 min, usage unique) (mode administrateur). */
    public function impersonate(Request $request, Salon $salon)
    {
        abort_unless($salon->owner, 404);
        $params = ['user' => $salon->owner->id, 'n' => Str::random(24)];

        return ['url' => URL::temporarySignedRoute('sso', now()->addMinutes(2), $params)];
    }

    public function destroy(Request $request, Salon $salon)
    {
        $request->validate(['confirm' => ['required', Rule::in([$salon->slug])]], [
            'confirm.in' => 'Saisissez exactement l\'adresse du salon pour confirmer.',
            'confirm.required' => 'Saisissez l\'adresse du salon pour confirmer.',
        ]);

        $name = $salon->name;
        if ($salon->logo_path) {
            Storage::disk('public')->delete($salon->logo_path);
        }
        $salon->owner ? $salon->owner->delete() : $salon->delete();

        return ['message' => "« {$name} » et toutes ses données ont été supprimés."];
    }

    private function metricCounts(): array
    {
        $since = now()->subDays(30);

        return [
            'tickets as served_30' => fn ($q) => $q->where('status', 'done')->where('created_at', '>=', $since),
            'bookings as bookings_30' => fn ($q) => $q->whereIn('status', ['confirmed', 'done'])->where('created_at', '>=', $since),
        ];
    }

    /** Fiche commune à tous les produits. */
    private function present(Salon $s): array
    {
        if (! isset($s->served_30)) {
            $s->loadCount($this->metricCounts());
        }
        $status = match (true) {
            ! $s->is_active => 'suspended',
            $s->isExpired() => 'expired',
            $s->expiresSoon() => 'expiring',
            default => 'active',
        };

        return [
            'id' => $s->id,
            'name' => $s->name,
            'slug' => $s->slug,
            'owner' => ['name' => $s->owner?->name, 'email' => $s->owner?->email],
            'whatsapp' => $s->whatsapp,
            'location' => $s->address,
            'plan' => $s->plan,
            'plan_name' => config('salon.plans.'.$s->plan.'.name', $s->plan),
            'active_plan_name' => $s->planName(),
            'expires_at' => $s->expires_at?->toDateString(),
            'days_left' => $s->daysLeft(),
            'is_active' => (bool) $s->is_active,
            'status' => $status,
            'expired_note' => $status === 'expired' ? 'file et réservations en ligne bloquées jusqu\'au paiement' : null,
            'public_url' => $s->clientUrl(),
            'metrics' => [
                ['label' => 'Clients servis 30 j', 'value' => (int) $s->served_30],
                ['label' => 'Rendez-vous 30 j', 'value' => (int) $s->bookings_30],
                ['label' => '01Fidélité', 'value' => $s->fideliteLinked() ? 'liée' : '—'],
            ],
            'created_at' => $s->created_at?->toDateString(),
            'source' => 'site',
            'onboarding' => $s->is_active && $s->created_at?->gte(now()->subDays(30)) && (int) $s->served_30 < 5,
        ];
    }

    private function expiry(string $duration): ?string
    {
        return match ($duration) {
            'unlimited' => null,
            'trial' => now()->addDays((int) config('salon.trial_days'))->toDateString(),
            default => now()->addMonths((int) $duration)->toDateString(),
        };
    }

    private function newPassword(): string
    {
        return collect(range(1, 10))->map(fn () => Str::of('abcdefghjkmnpqrstuvwxyz23456789')->substr(random_int(0, 30), 1))->implode('');
    }

    private function credentials(Salon $salon, string $password): array
    {
        return [
            'account' => $salon->name,
            'whatsapp' => $salon->whatsapp,
            'login' => route('login'),
            'email' => $salon->owner->email,
            'password' => $password,
        ];
    }
}
