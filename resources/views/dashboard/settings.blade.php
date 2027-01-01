@extends('layouts.app', ['title' => 'Paramètres'])
@section('content')
    <h1 class="mb-6 text-2xl font-extrabold text-navy">{{ __('Paramètres') }}</h1>

    <nav class="mb-6 flex flex-wrap gap-2 text-sm font-bold">
        @foreach (['#salon' => 'Salon', '#horaires' => 'Horaires', '#affiche' => 'Affiche QR', '#fidelite' => 'Carte de fidélité', '#acces' => 'Mot de passe'] as $href => $label)
            <a href="{{ $href }}" class="rounded-lg border border-line bg-white px-3 py-1.5 text-navy hover:border-navy">{{ __($label) }}</a>
        @endforeach
    </nav>

    <form id="salon" method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="card grid gap-5 p-5 sm:grid-cols-2">
        @csrf @method('put')
        <h2 class="text-lg font-extrabold text-navy sm:col-span-2">{{ __('Salon') }}</h2>
        <label><span class="label">{{ __('Nom du salon') }}</span><input name="name" class="input" value="{{ old('name', $salon->name) }}" maxlength="120" required></label>
        <label><span class="label">{{ __('Adresse (affichée aux clients)') }}</span><input name="address" class="input" value="{{ old('address', $salon->address) }}" maxlength="190"></label>
        <label><span class="label">{{ __('Téléphone') }}</span><input name="phone" type="tel" inputmode="tel" class="input" value="{{ old('phone', $salon->phone) }}" maxlength="20"></label>
        <label><span class="label">{{ __('WhatsApp') }}</span><input name="whatsapp" type="tel" inputmode="tel" class="input" value="{{ old('whatsapp', $salon->whatsapp ? \App\Support\Phone::display($salon->whatsapp) : '') }}" maxlength="20"></label>
        <div>
            <span class="label">{{ __('Logo') }}</span>
            <div class="flex items-center gap-3">
                <img id="logo-preview" src="{{ $salon->logoUrl() }}" alt="" class="h-14 w-auto max-w-32 rounded-lg border border-line object-contain p-1" @unless ($salon->logoUrl()) hidden @endunless>
                <input type="file" name="logo" accept="image/*" data-preview="#logo-preview" class="text-sm">
            </div>
            @if ($salon->logoUrl())<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1" class="check"> {{ __('Retirer le logo') }}</label>@endif
        </div>
        <div>
            <span class="label">{{ __('Couleur') }}</span>
            <div class="flex flex-wrap items-center gap-2">
                {{-- placé avant les pastilles : une pastille cochée l'emporte (dernière valeur envoyée) --}}
                <input type="color" name="color" value="{{ old('color', $salon->color) }}" class="h-9 w-12 cursor-pointer rounded border border-line" aria-label="{{ __('Autre couleur') }}" onclick="document.querySelectorAll('input[name=color][type=radio]').forEach(r => r.checked = false)">
                @foreach (config('salon.colors') as $c)
                    <label class="relative"><input type="radio" name="color" value="{{ $c }}" class="peer sr-only" @checked(strtolower(old('color', $salon->color)) === $c)><span class="block size-9 rounded-full ring-offset-2 peer-checked:ring-3 peer-checked:ring-brand" style="background: {{ $c }}"></span></label>
                @endforeach
            </div>
        </div>

        <h2 class="mt-2 text-lg font-extrabold text-navy sm:col-span-2">{{ __('Fonctionnement') }}</h2>
        <fieldset class="sm:col-span-2">
            <legend class="label">{{ __('Ce que vos clients peuvent faire') }}</legend>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach (['queue' => ['File d\'attente seule', 'Les clients prennent leur tour à distance (salons hommes).'], 'booking' => ['Rendez-vous seuls', 'Les clients choisissent un créneau (salons femmes, esthétique).'], 'both' => ['Les deux', 'Rendez-vous prioritaires + file pour les clients sans rendez-vous.']] as $mode => [$label, $hint])
                    <label class="relative"><input type="radio" name="mode" value="{{ $mode }}" class="peer sr-only" @checked(old('mode', $salon->mode) === $mode)>
                        <span class="block h-full rounded-xl border-2 border-line p-3 peer-checked:border-brand peer-checked:bg-brand/5"><b class="block text-navy">{{ __($label) }}</b><span class="text-sm text-muted">{{ __($hint) }}</span></span></label>
                @endforeach
            </div>
        </fieldset>
        <label><span class="label">{{ __('Durée moyenne d\'un client (min)') }}</span><input name="avg_minutes" type="number" inputmode="numeric" min="5" max="240" class="input" value="{{ old('avg_minutes', $salon->avg_minutes) }}" required><p class="hint">{{ __('Sert à estimer l\'attente affichée aux clients de la file.') }}</p></label>
        <label><span class="label">{{ __('Prévenir le client quand il reste') }}</span>
            <select name="notify_before" class="input">@foreach (range(0, 5) as $n)<option value="{{ $n }}" @selected(old('notify_before', $salon->notify_before) == $n)>{{ $n === 0 ? __('Seulement quand c\'est son tour') : __(':n personne(s) avant lui', ['n' => $n]) }}</option>@endforeach</select></label>
        <label><span class="label">{{ __('Créneaux proposés toutes les') }}</span>
            <select name="slot_minutes" class="input">@foreach ([10, 15, 20, 30, 60] as $n)<option value="{{ $n }}" @selected(old('slot_minutes', $salon->slot_minutes) == $n)>{{ \App\Models\Service::minutes($n) }}</option>@endforeach</select></label>
        <label><span class="label">{{ __('Réservation possible jusqu\'à (jours)') }}</span><input name="days_ahead" type="number" inputmode="numeric" min="0" max="60" class="input" value="{{ old('days_ahead', $salon->days_ahead) }}" required></label>
        <label><span class="label">{{ __('Délai minimum avant un rendez-vous (min)') }}</span><input name="min_notice" type="number" inputmode="numeric" min="0" max="2880" step="15" class="input" value="{{ old('min_notice', $salon->min_notice) }}" required></label>
        <label><span class="label">{{ __('Langue des pages client') }}</span>
            <select name="default_locale" class="input"><option value="ar" @selected($salon->default_locale === 'ar')>العربية</option><option value="fr" @selected($salon->default_locale === 'fr')>Français</option></select></label>
        <div class="sm:col-span-2"><button class="btn">{{ __('Enregistrer') }}</button></div>
    </form>

    <form id="horaires" method="post" action="{{ route('settings.hours') }}" class="card mt-6 p-5">
        @csrf @method('put')
        <h2 class="text-lg font-extrabold text-navy">{{ __('Horaires d\'ouverture') }}</h2>
        <p class="mb-4 text-sm text-muted">{{ __('Deuxième plage facultative (ex. pause de midi).') }}</p>
        @php($week = $salon->weekHours())
        @foreach ([6, 0, 1, 2, 3, 4, 5] as $d)
            @php($ranges = $week[(string) $d])
            <div class="flex flex-wrap items-center gap-3 border-t border-line py-3 first:border-0">
                <label class="flex w-32 items-center gap-2 font-bold text-navy"><input type="checkbox" name="hours[{{ $d }}][open]" value="1" class="check" @checked($ranges !== [])> {{ $days[$d] }}</label>
                @foreach ([0, 1] as $i)
                    <span class="flex items-center gap-1" dir="ltr">
                        <input type="time" name="hours[{{ $d }}][ranges][{{ $i }}][0]" value="{{ $ranges[$i][0] ?? ($i === 0 ? '09:00' : '') }}" class="input w-30" step="900">
                        <span>–</span>
                        <input type="time" name="hours[{{ $d }}][ranges][{{ $i }}][1]" value="{{ $ranges[$i][1] ?? ($i === 0 ? '19:00' : '') }}" class="input w-30" step="900">
                    </span>
                @endforeach
            </div>
        @endforeach
        <button class="btn mt-3">{{ __('Enregistrer les horaires') }}</button>
    </form>

    <section id="affiche" class="card mt-6 grid gap-3 p-5">
        <h2 class="text-lg font-extrabold text-navy">{{ __('Affiche QR code') }}</h2>
        <p class="text-sm text-muted">{{ $salon->fideliteOn() ? __('Un seul QR code pour tout : la carte de fidélité, prendre son tour et réserver.') : __('Posez-la à l\'entrée et sur le miroir : vos clients scannent pour prendre leur tour ou réserver.') }}</p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('settings.poster') }}" target="_blank" class="btn">{{ __('Imprimer l\'affiche') }}</a>
            <button type="button" class="btn btn-line" data-copy="{{ $salon->publicUrl() }}">{{ __('Copier le lien du salon') }}</button>
        </div>
        <p class="text-sm text-muted">{{ __('Partagez aussi ce lien sur Facebook, Instagram et WhatsApp :') }} <span class="font-semibold text-navy" dir="ltr">{{ $salon->publicUrl() }}</span></p>
    </section>

    <section id="fidelite" class="card mt-6 grid gap-3 p-5">
        <h2 class="text-lg font-extrabold text-navy">{{ __('Carte de fidélité 01Fidélité') }} @unless ($salon->allows('fidelite'))<span class="pro">Pro</span>@endunless</h2>
        @if ($salon->fideliteLinked())
            <p class="text-sm">{{ __('Lié à la carte « :name » depuis le :date.', ['name' => $salon->fidelite_name, 'date' => $salon->fidelite_linked_at?->format('d/m/Y')]) }}</p>
            <ul class="list-disc ps-5 text-sm text-muted">
                <li>{{ __('Chaque client servi (« Terminé » ou « Servi ») reçoit automatiquement un tampon, grâce à son numéro de téléphone.') }}</li>
                <li>{{ __('Le QR code de la carte de fidélité devient votre QR unique : la carte propose « Prendre mon tour » et « Réserver ».') }}</li>
            </ul>
            @unless ($salon->allows('fidelite'))<p class="locked">{{ __('La liaison est en pause : elle est incluse dans la formule Pro.') }}</p>@endunless
            <form method="post" action="{{ route('settings.fidelite.unlink') }}" data-confirm="{{ __('Supprimer la liaison ? Les clients ne recevront plus de tampon automatique.') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Supprimer la liaison') }}</button></form>
        @else
            <p class="text-sm text-muted">{{ __('Vous avez aussi la carte de fidélité 01Fidélité ? Liez-les : chaque client servi gagne un tampon automatiquement, et un seul QR code suffit.') }}</p>
            <form method="post" action="{{ route('settings.fidelite.link') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <label class="min-w-64 flex-1"><span class="label">{{ __('Clé de liaison') }}</span><input name="key" class="input" dir="ltr" maxlength="100" required placeholder="{{ __('01Fidélité › Paramètres › 01Salon') }}" @disabled(! $salon->allows('fidelite'))></label>
                <button class="btn" @disabled(! $salon->allows('fidelite'))>{{ __('Lier') }}</button>
            </form>
            @error('key')<p class="error">{{ $message }}</p>@enderror
        @endif
    </section>

    <form id="acces" method="post" action="{{ route('settings.password') }}" class="card mt-6 grid gap-4 p-5 sm:grid-cols-3">
        @csrf @method('put')
        <h2 class="text-lg font-extrabold text-navy sm:col-span-3">{{ __('Mot de passe') }}</h2>
        <p class="text-sm text-muted sm:col-span-3">{{ __('Connexion avec votre numéro WhatsApp :number ou votre e-mail.', ['number' => $salon->whatsapp ? \App\Support\Phone::display($salon->whatsapp) : '—']) }}</p>
        <label><span class="label">{{ __('Mot de passe actuel') }}</span><input type="password" name="current_password" class="input" required autocomplete="current-password"></label>
        <label><span class="label">{{ __('Nouveau mot de passe') }}</span><input type="password" name="password" class="input" required minlength="8" autocomplete="new-password"></label>
        <label><span class="label">{{ __('Confirmer') }}</span><input type="password" name="password_confirmation" class="input" required minlength="8" autocomplete="new-password"></label>
        <div class="sm:col-span-3"><button class="btn">{{ __('Changer le mot de passe') }}</button></div>
    </form>
@endsection
