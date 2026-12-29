@extends('layouts.auth')
@section('title', 'Connexion')
@section('content')
    <h2 class="text-3xl font-extrabold text-navy">{{ __('Connexion') }}</h2>
    <p class="mt-2 text-muted">{{ __('Accédez à l\'espace de votre salon.') }}</p>

    <form method="post" action="{{ route('login') }}" class="mt-8 grid gap-5">
        @csrf
        <div>
            <label class="label" for="login">{{ __('Numéro de téléphone, WhatsApp ou e-mail') }}</label>
            <input class="input" id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username" dir="ltr" placeholder="0555 12 34 56">
            @error('login')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">{{ __('Mot de passe') }}</label>
            <input class="input" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="check" checked> {{ __('Rester connecté') }}</label>
        <button class="btn w-full">{{ __('Se connecter') }}</button>
    </form>

    @if (config('salon.registration'))
        <p class="mt-8 text-sm text-muted">{{ __('Pas encore de compte ?') }} <a class="font-bold text-brand" href="{{ route('register') }}">{{ __('Inscrire mon salon (14 jours gratuits)') }}</a></p>
    @endif
@endsection
