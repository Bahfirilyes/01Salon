@extends('layouts.public')
@section('content')
    @if ($ticket)
        <a href="{{ $ticket->url() }}" class="pub-card mb-4 flex items-center gap-4 border-2" style="border-color: var(--c)">
            <span class="grid size-14 place-items-center rounded-2xl text-2xl font-black text-white" style="background: var(--c)" dir="ltr">{{ $ticket->number }}</span>
            <span class="flex-1"><b class="block text-navy">{{ __('Votre ticket est en cours') }}</b><span class="text-sm text-muted">{{ __('Voir ma position') }} ›</span></span>
        </a>
    @endif

    @if ($salon->hasQueue())
        <section class="pub-card">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-navy">{{ __('Prendre mon tour') }}</h2>
                @if ($salon->queueAcceptsOnline())
                    <span class="pill bg-emerald-100 text-emerald-800">{{ __('Ouvert') }}</span>
                @else
                    <span class="pill bg-soft text-muted">{{ __('Fermé') }}</span>
                @endif
            </div>
            @if ($salon->queueAcceptsOnline())
                <p class="mt-1 text-muted">{{ $waiting === 0 ? __('Personne n\'attend : c\'est le bon moment !') : __(':n personne(s) avant vous, environ :m min.', ['n' => $waiting, 'm' => (int) ceil(($waiting + 1) * $salon->avg_minutes / max(1, $salon->staff()->where('active', true)->count()))]) }}</p>
                @unless ($ticket)
                    <form method="post" action="{{ route('ticket.store', $salon->slug) }}" class="mt-4 grid gap-3" data-once>
                        @csrf
                        <input class="input min-h-12" name="name" value="{{ old('name', session('client.name')) }}" maxlength="80" required placeholder="{{ __('Votre prénom') }}" autocomplete="given-name">
                        <input class="input min-h-12" name="phone" type="tel" inputmode="tel" value="{{ old('phone', session('client.phone')) }}" maxlength="20" required placeholder="{{ __('Votre téléphone') }}" autocomplete="tel">
                        @if ($services->isNotEmpty())
                            <select name="service_id" class="input min-h-12"><option value="">{{ __('Prestation (facultatif)') }}</option>@foreach ($services as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
                        @endif
                        <button class="pub-btn">{{ __('Prendre un ticket') }}</button>
                        <p class="text-center text-xs text-muted">{{ __('Attendez où vous voulez : on vous prévient sur ce téléphone quand c\'est bientôt à vous.') }}</p>
                    </form>
                @endunless
            @else
                <p class="mt-1 text-muted">{{ __('La file en ligne est fermée pour le moment.') }}@if ($salon->hasBooking()) {{ __('Vous pouvez réserver un rendez-vous.') }}@endif</p>
            @endif
        </section>
    @endif

    @if ($salon->hasBooking())
        <section class="pub-card mt-4">
            <h2 class="text-lg font-extrabold text-navy">{{ __('Réserver un rendez-vous') }}</h2>
            <p class="mt-1 text-muted">{{ __('Choisissez la prestation, le coiffeur et l\'heure qui vous arrangent.') }}</p>
            @if ($services->isNotEmpty())
                <ul class="mt-3 divide-y divide-line text-sm">
                    @foreach ($services->take(6) as $s)
                        <li class="flex justify-between gap-3 py-2"><span><bdi>{{ $s->name }}</bdi> <span class="text-muted">· {{ $s->durationLabel() }}</span></span>@if ($s->price)<b dir="ltr">{{ number_format($s->price, 0, ',', "\u{00A0}") }} DA</b>@endif</li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('booking.create', $salon->slug) }}" class="pub-btn mt-4">{{ __('Choisir un créneau') }}</a>
        </section>
    @endif

    @if ($salon->fideliteOn())
        <a href="{{ $salon->fidelite_url }}" class="pub-btn-line mt-4">🎁 {{ __('Ma carte de fidélité') }}</a>
    @endif

    <section class="pub-card mt-4 text-sm">
        <h2 class="mb-2 font-extrabold text-navy">{{ __('Horaires') }} @if ($openNow)<span class="pill bg-emerald-100 text-emerald-800">{{ __('Ouvert maintenant') }}</span>@endif</h2>
        @php($week = $salon->weekHours())
        @php($names = \App\Http\Controllers\Dashboard\SettingsController::days())
        @foreach ([6, 0, 1, 2, 3, 4, 5] as $d)
            <div @class(['flex justify-between py-1', 'font-bold text-navy' => now()->dayOfWeek === $d])>
                <span>{{ $names[$d] }}</span>
                <span dir="ltr">{{ $week[(string) $d] ? collect($week[(string) $d])->map(fn ($r) => $r[0].'–'.$r[1])->join(' / ') : __('Fermé') }}</span>
            </div>
        @endforeach
        <div class="mt-3 flex gap-2">
            @if ($salon->phone)<a href="tel:{{ preg_replace('/\s+/', '', $salon->phone) }}" class="pub-btn-line min-h-11 text-sm">📞 {{ __('Appeler') }}</a>@endif
            @if ($salon->whatsapp)<a href="{{ \App\Support\Phone::whatsappLink($salon->whatsapp) }}" target="_blank" rel="noopener" class="pub-btn-line min-h-11 text-sm">WhatsApp</a>@endif
        </div>
    </section>
@endsection
