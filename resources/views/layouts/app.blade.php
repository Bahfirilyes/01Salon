<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ isset($title) ? __($title) : __('Espace salon') }} · 01Salon</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ route('app.manifest') }}">
    <meta name="theme-color" content="#068fd9">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|cairo:400,600,700&display=swap" rel="stylesheet">
    <script>window.I18N = {{ \Illuminate\Support\Js::from(['copied' => __('Copié')]) }};</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" @if (config('salon.push.public_key')) data-vapid="{{ config('salon.push.public_key') }}" data-push-url="{{ route('dashboard.push') }}" data-sw="{{ asset('sw.js') }}" data-scope="{{ url('/dashboard') }}" @endif>
@php($user = auth()->user())
<div class="lg:flex">
    <aside id="side" class="max-lg:hidden bg-navy text-white max-lg:fixed max-lg:inset-x-0 max-lg:top-16 max-lg:bottom-0 max-lg:z-50 max-lg:overflow-y-auto lg:fixed lg:inset-y-0 lg:w-64 flex flex-col">
        <div class="hidden lg:flex items-center gap-2 px-6 h-18 border-b border-white/10">
            <img src="{{ asset('img/logo-01-white.png') }}" alt="01" width="58" height="32" class="h-8 w-auto">
            <div class="leading-tight"><b class="block text-lg font-semibold text-[#6cc4f5]">Salon</b><span class="text-xs text-[#8ea3c4]">{{ __('par :vendor', ['vendor' => config('salon.vendor_name')]) }}</span></div>
        </div>
        @isset($salon)
            <div class="mx-4 mt-4 flex items-center gap-3 rounded-xl bg-white/5 p-3">
                @if ($salon->logoUrl())
                    <img src="{{ $salon->logoUrl() }}" alt="" class="h-10 w-auto max-w-28 shrink-0 rounded-lg bg-white object-contain p-1">
                @else
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg text-lg font-extrabold" style="background: {{ $salon->color }}">{{ $salon->initial() }}</span>
                @endif
                <b class="min-w-0 truncate text-sm">{{ $salon->name }}</b>
            </div>
        @endisset
        <nav class="flex flex-col gap-1 p-4">
            @isset($salon)
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'on' : '' }}">{{ $salon->hasQueue() ? __('File d\'attente') : __('Aujourd\'hui') }}</a>
                @if ($salon->hasBooking())
                    <a href="{{ route('bookings.index') }}" class="nav-link {{ request()->routeIs('bookings.*') ? 'on' : '' }}">{{ __('Rendez-vous') }}</a>
                @endif
                <a href="{{ route('services.index') }}" class="nav-link {{ request()->routeIs('services.*') ? 'on' : '' }}">{{ __('Prestations') }}</a>
                <a href="{{ route('staff.index') }}" class="nav-link {{ request()->routeIs('staff.*') ? 'on' : '' }}">{{ __('Équipe') }}</a>
                <a href="{{ route('settings.edit') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'on' : '' }}">{{ __('Paramètres') }}</a>
                <a href="{{ $salon->clientUrl() }}" target="_blank" rel="noopener" class="nav-link">{{ __('Voir la page client') }} ↗</a>
            @endisset
        </nav>
        @include('apps.nav')
        <div class="mt-auto p-4 border-t border-white/10">
            <div class="px-3 text-sm"><b class="block truncate">{{ $user->name }}</b><span class="block truncate text-xs text-[#8ea3c4]">{{ $user->email }}</span></div>
            @include('partials.lang-switch', ['class' => 'mt-2'])
            <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-link w-full">{{ __('Déconnexion') }}</button></form>
        </div>
    </aside>

    <div class="flex-1 lg:ms-64 min-w-0">
        <header class="lg:hidden sticky top-0 z-30 flex items-center justify-between h-16 px-4 bg-navy text-white">
            <span class="flex items-center gap-2"><img src="{{ asset('img/logo-01-white.png') }}" alt="01" width="51" height="28" class="h-7 w-auto"><b class="font-semibold text-[#6cc4f5]">Salon</b></span>
            <button type="button" data-toggle-nav class="btn btn-sm bg-white/10 hover:bg-white/20" aria-controls="side">{{ __('Menu') }}</button>
        </header>
        @if (session('impersonated'))
            <div class="sticky top-0 z-40 flex flex-wrap items-center justify-center gap-3 bg-amber-400 px-4 py-2 text-sm font-semibold text-navy max-lg:top-16">
                {{ __('Vous êtes dans l\'espace de « :name » (mode administrateur).', ['name' => $salon->name ?? $user->name]) }}
                <form method="post" action="{{ route('sso.leave') }}">@csrf<button class="rounded-lg bg-navy px-3 py-1 text-white hover:bg-navy/90">{{ __('Revenir à l\'admin') }}</button></form>
            </div>
        @endif
        <main class="mx-auto max-w-6xl px-4 sm:px-8 py-8">
            @isset($salon)
                @if (! $salon->is_active)
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><b>{{ __('Compte suspendu.') }}</b> {{ __('Vos clients ne peuvent plus prendre leur tour ni réserver. Contactez :vendor.', ['vendor' => config('salon.vendor_name')]) }}</div>
                @elseif ($salon->isExpired())
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><b>{{ __($salon->paidOnce() ? 'Abonnement terminé le :date.' : 'Essai gratuit terminé le :date.', ['date' => $salon->expires_at->format('d/m/Y')]) }}</b> {{ __('Vos clients ne peuvent plus prendre leur tour ni réserver en ligne. Tout est conservé : contactez :vendor pour activer votre formule.', ['vendor' => config('salon.vendor_name')]) }} <a class="font-bold underline" href="{{ \App\Support\Phone::whatsappLink(config('salon.vendor_whatsapp'), __('Bonjour, je veux activer 01Salon pour :salon.', ['salon' => $salon->name])) }}" target="_blank" rel="noopener">WhatsApp ›</a></div>
                @elseif ($salon->expiresSoon())
                    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ __('Votre formule :plan se termine le :date.', ['plan' => __($salon->planName()), 'date' => $salon->expires_at->format('d/m/Y')]) }} <a class="font-bold underline" href="{{ \App\Support\Phone::whatsappLink(config('salon.vendor_whatsapp'), __('Bonjour, je veux renouveler 01Salon pour :salon.', ['salon' => $salon->name])) }}" target="_blank" rel="noopener">{{ __('Renouveler') }} ›</a></div>
                @endif
            @endisset
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
