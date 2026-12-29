<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@hasSection('title')@yield('title') · @endif{{ $salon->name }}</title>
    <meta name="theme-color" content="{{ $salon->color }}">
    <link rel="icon" href="{{ $salon->logoUrl() ?? asset('img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,600,700,800|cairo:400,600,700,800,900&display=swap" rel="stylesheet">
    <script>window.I18N = {{ \Illuminate\Support\Js::from([
        'min' => __(':n min'),
        'no_slot' => __('Plus de créneau libre ce jour-là. Essayez un autre jour.'),
        'loading' => __('Chargement…'),
        'push_on' => __('Notifications activées : on vous prévient sur ce téléphone.'),
        'push_denied' => __('Notifications bloquées : autorisez-les dans les réglages du navigateur pour ce site.'),
        'push_error' => __('Impossible d\'activer les notifications sur ce téléphone. Gardez cette page ouverte.'),
    ]) }};</script>
    @vite(['resources/css/app.css', 'resources/js/public.js'])
</head>
<body class="pub" style="--c: {{ $salon->color }}" @if (config('salon.push.public_key')) data-vapid="{{ config('salon.push.public_key') }}" data-sw="{{ asset('sw.js') }}" @endif>
    <header class="pub-head">
        <div class="mx-auto flex max-w-md items-center gap-3">
            @if ($salon->logoUrl())
                <img src="{{ $salon->logoUrl() }}" alt="" class="h-14 w-auto max-w-32 rounded-2xl bg-white object-contain p-1.5">
            @else
                <span class="grid size-14 place-items-center rounded-2xl bg-white/15 text-2xl font-black">{{ $salon->initial() }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-xl font-extrabold">{{ $salon->name }}</h1>
                @if ($salon->address)<p class="truncate text-sm text-white/75">{{ $salon->address }}</p>@endif
            </div>
            @php($other = app()->getLocale() === 'ar' ? 'fr' : 'ar')
            <a href="?lang={{ $other }}" class="rounded-xl bg-white/15 px-3 py-1.5 text-sm font-bold" lang="{{ $other }}">{{ \App\Http\Middleware\ClientLocale::LOCALES[$other] }}</a>
        </div>
    </header>
    <main class="pub-main">
        @include('partials.flash')
        @yield('content')
        @if ($salon->allows('branding'))
            <p class="mt-8 text-center text-xs text-muted"><a href="{{ rtrim(config('salon.vendor_url'), '/') }}/" target="_blank" rel="noopener">{{ __('File d\'attente et rendez-vous : 01Salon, une solution :vendor', ['vendor' => config('salon.vendor_name')]) }}</a></p>
        @endif
    </main>
</body>
</html>
