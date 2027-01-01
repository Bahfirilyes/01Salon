@extends('layouts.app', ['title' => 'Paramètres'])
@section('content')
    {{-- Page « Paramètres » unique (la même dans chaque appli du commerçant) : son salon et son compte une seule fois,
         puis une section par appli ajoutée avec ses réglages propres (App\Apps\Settings) --}}
    <h1 class="mb-6 text-2xl font-extrabold text-navy">{{ __('Paramètres') }}</h1>

    <nav class="mb-6 flex flex-wrap gap-2 text-sm font-bold">
        <a href="#commerce" class="rounded-lg border border-line bg-white px-3 py-1.5 text-navy hover:border-navy">{{ __('Mon commerce') }}</a>
        @foreach ($apps as $a)
            <a href="#app-{{ $a['key'] }}" class="rounded-lg border border-line bg-white px-3 py-1.5 text-navy hover:border-navy">{{ $a['icon'] }} {{ $a['name'] }}</a>
        @endforeach
        <a href="#affiche" class="rounded-lg border border-line bg-white px-3 py-1.5 text-navy hover:border-navy">{{ __('Affiche QR') }}</a>
        <a href="#plan" class="rounded-lg border border-line bg-white px-3 py-1.5 text-navy hover:border-navy">{{ __('Abonnements') }}</a>
        <a href="#acces" class="rounded-lg border border-line bg-white px-3 py-1.5 text-navy hover:border-navy">{{ __('Mot de passe') }}</a>
    </nav>

    {{-- partie commune : enregistrée ici et appliquée aux autres applis du commerçant (App\Apps\Sync) --}}
    <form id="commerce" method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="card grid gap-5 p-5 sm:grid-cols-2">
        @csrf @method('put')
        <div class="sm:col-span-2">
            <h2 class="text-xl font-extrabold text-navy">{{ __('Mon commerce') }}</h2>
            @if (count($apps) > 1)<p class="mt-1 text-sm text-muted">{{ __('Enregistré une fois pour toutes vos applications.') }}</p>@endif
        </div>
        <label><span class="label">{{ __('Nom du salon') }}</span><input name="name" class="input" value="{{ old('name', $salon->name) }}" maxlength="120" required>@error('name')<span class="error">{{ $message }}</span>@enderror</label>
        <label><span class="label">{{ __('Adresse (affichée aux clients)') }}</span><input name="address" class="input" value="{{ old('address', $salon->address) }}" maxlength="190"></label>
        <label><span class="label">{{ __('Téléphone') }}</span><input name="phone" type="tel" inputmode="tel" class="input" value="{{ old('phone', $salon->phone) }}" maxlength="20"></label>
        <label><span class="label">{{ __('WhatsApp') }}</span><input name="whatsapp" type="tel" inputmode="tel" class="input" value="{{ old('whatsapp', $salon->whatsapp ? \App\Support\Phone::display($salon->whatsapp) : '') }}" maxlength="20">@error('whatsapp')<span class="error">{{ $message }}</span>@enderror</label>
        <div class="sm:col-span-2">
            <span class="label">{{ __('Logo') }}</span>
            <div class="flex items-center gap-3">
                <img id="logo-preview" src="{{ $salon->logoUrl() }}" alt="" class="h-14 w-auto max-w-32 rounded-lg border border-line object-contain p-1" @unless ($salon->logoUrl()) hidden @endunless>
                <input type="file" name="logo" accept="image/*" data-preview="#logo-preview" class="text-sm">
            </div>
            @if ($salon->logoUrl())<label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_logo" value="1" class="check"> {{ __('Retirer le logo') }}</label>@endif
        </div>
        <div class="sm:col-span-2"><button class="btn">{{ __('Enregistrer') }}</button></div>
    </form>

    {{-- une section par appli : 01Salon, et chaque appli ajoutée dans « Mes applications » --}}
    @foreach ($apps as $a)
        <div class="mt-8">@include('apps.settings-section', ['app' => $a])</div>
    @endforeach

    <section id="affiche" class="card mt-8 grid gap-3 p-5">
        <h2 class="text-lg font-extrabold text-navy">{{ __('Affiche QR code') }}</h2>
        <p class="text-sm text-muted">{{ $salon->fideliteOn() ? __('Un seul QR code pour tout : la carte de fidélité, prendre son tour et réserver.') : __('Posez-la à l\'entrée et sur le miroir : vos clients scannent pour prendre leur tour ou réserver.') }}</p>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('settings.poster') }}" target="_blank" class="btn">{{ __('Imprimer l\'affiche') }}</a>
            <button type="button" class="btn btn-line" data-copy="{{ $salon->publicUrl() }}">{{ __('Copier le lien du salon') }}</button>
        </div>
        <p class="text-sm text-muted">{{ __('Partagez aussi ce lien sur Facebook, Instagram et WhatsApp :') }} <span class="font-semibold text-navy" dir="ltr">{{ $salon->publicUrl() }}</span></p>
    </section>

    {{-- liaison par clé : seulement si 01Fidélité n'est pas déjà relié par « Mes applications » --}}
    @unless (isset($apps['fidelite']))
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
    @endunless

    <div id="plan" class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card grid content-start gap-2 p-5 text-sm">
            <h3 class="font-extrabold text-navy">💈 01Salon · {{ __($salon->planName()) }}</h3>
            <p class="text-muted">@if ($salon->isExpired())<span class="font-bold text-red-700">{{ __('Expirée le :date', ['date' => $salon->expires_at->format('d/m/Y')]) }}</span>@else{{ __('Échéance :') }} <b>{{ $salon->expires_at?->format('d/m/Y') ?? __('sans limite') }}</b>@endif</p>
        </section>
        <div class="grid content-start gap-6">@include('apps.settings-plans')</div>
    </div>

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
