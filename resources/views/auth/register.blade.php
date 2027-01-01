@extends('layouts.auth')
@section('title', 'Inscription')
@section('content')
    <h2 class="text-3xl font-extrabold text-navy">{{ __('Inscrire mon salon') }}</h2>
    <p class="mt-2 text-muted">{{ __(':n jours gratuits, sans engagement.', ['n' => config('salon.trial_days')]) }}</p>

    <form method="post" action="{{ route('register') }}" class="mt-8 grid gap-5">
        @csrf
        <div>
            <label class="label" for="salon">{{ __('Nom du salon') }}</label>
            <input class="input" id="salon" name="salon" value="{{ old('salon') }}" required maxlength="120" autofocus>
            @error('salon')<p class="error">{{ $message }}</p>@enderror
        </div>
        <fieldset>
            <legend class="label">{{ __('Type de salon') }}</legend>
            <div class="grid grid-cols-2 gap-3">
                <label class="relative"><input type="radio" name="kind" value="men" class="peer sr-only" @checked(old('kind', 'men') === 'men')><span class="flex min-h-12 items-center justify-center rounded-xl border-2 border-line px-3 text-sm font-bold text-navy peer-checked:border-brand peer-checked:bg-brand/5 peer-checked:text-brand">💈 {{ __('Hommes (barbier)') }}</span></label>
                <label class="relative"><input type="radio" name="kind" value="women" class="peer sr-only" @checked(old('kind') === 'women')><span class="flex min-h-12 items-center justify-center rounded-xl border-2 border-line px-3 text-sm font-bold text-navy peer-checked:border-brand peer-checked:bg-brand/5 peer-checked:text-brand">💇‍♀️ {{ __('Femmes / esthétique') }}</span></label>
            </div>
        </fieldset>
        <div>
            <label class="label" for="name">{{ __('Votre nom') }}</label>
            <input class="input" id="name" name="name" value="{{ old('name') }}" required maxlength="120">
            @error('name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="whatsapp">{{ __('Numéro WhatsApp') }}</label>
            <input class="input" id="whatsapp" name="whatsapp" type="tel" inputmode="tel" value="{{ old('whatsapp') }}" required maxlength="20" placeholder="0555 12 34 56">
            <p class="hint">{{ __('Il vous sert aussi à vous connecter.') }}</p>
            @error('whatsapp')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="email">{{ __('E-mail') }}</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="label" for="password">{{ __('Mot de passe') }}</label>
                <input class="input" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label" for="password_confirmation">{{ __('Confirmer') }}</label>
                <input class="input" id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
            </div>
        </div>
        <button class="btn w-full">{{ __('Créer mon espace') }}</button>
    </form>
    <p class="mt-8 text-sm text-muted">{{ __('Déjà inscrit ?') }} <a class="font-bold text-brand" href="{{ route('login') }}">{{ __('Se connecter') }}</a></p>
@endsection
