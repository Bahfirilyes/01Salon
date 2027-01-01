@extends('layouts.public')
@section('title', __('Réserver'))
@section('content')
    @if (! $available)
        <section class="pub-card text-center">
            <p class="font-bold text-navy">{{ __('La réservation en ligne n\'est pas disponible pour le moment.') }}</p>
            @if ($salon->whatsapp)<a href="{{ \App\Support\Phone::whatsappLink($salon->whatsapp) }}" class="pub-btn mt-4" target="_blank" rel="noopener">{{ __('Contacter le salon sur WhatsApp') }}</a>@endif
        </section>
    @else
        <form method="post" action="{{ route('booking.store', $salon->slug) }}" class="grid gap-4" data-booking="{{ route('booking.slots', $salon->slug) }}" data-once>
            @csrf
            <section class="pub-card">
                <h2 class="mb-3 font-extrabold text-navy">① {{ __('Prestation') }}</h2>
                <div class="grid gap-2">
                    @foreach ($services as $s)
                        <label class="relative">
                            <input type="radio" name="service" value="{{ $s->id }}" class="peer sr-only" required @checked(old('service', $services->count() === 1 ? $s->id : null) == $s->id)>
                            <span class="chip w-full justify-between gap-3 px-4 py-2 text-start">
                                <span>{{ $s->name }} <span class="block text-xs font-semibold text-muted">{{ $s->durationLabel() }}</span></span>
                                @if ($s->price)<b dir="ltr">{{ number_format($s->price, 0, ',', "\u{00A0}") }} DA</b>@endif
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            @if ($staff->count() > 1)
                <section class="pub-card">
                    <h2 class="mb-3 font-extrabold text-navy">② {{ __('Coiffeur') }}</h2>
                    <div class="flex flex-wrap gap-2">
                        <label class="relative"><input type="radio" name="staff" value="" class="peer sr-only" @checked(! old('staff'))><span class="chip">{{ __('Peu importe') }}</span></label>
                        @foreach ($staff as $m)
                            <label class="relative"><input type="radio" name="staff" value="{{ $m->id }}" class="peer sr-only" @checked(old('staff') == $m->id)><span class="chip">{{ $m->name }}</span></label>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="pub-card">
                <h2 class="mb-3 font-extrabold text-navy">{{ $staff->count() > 1 ? '③' : '②' }} {{ __('Jour et heure') }}</h2>
                <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-2">
                    @foreach ($days as $i => $d)
                        <label class="relative shrink-0">
                            <input type="radio" name="date" value="{{ $d['date'] }}" class="peer sr-only" @disabled(! $d['open']) @checked(old('date') ? old('date') === $d['date'] : $i === collect($days)->search(fn ($x) => $x['open']))>
                            <span class="chip w-16 flex-col py-1.5 peer-disabled:opacity-40">
                                <span class="text-xs font-semibold">{{ $i === 0 ? __('Auj.') : ($i === 1 ? __('Demain') : $d['day']->translatedFormat('D')) }}</span>
                                <span class="text-lg leading-tight" dir="ltr">{{ $d['day']->format('j') }}</span>
                                <span class="text-[11px] font-semibold">{{ $d['day']->translatedFormat('M') }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <div class="mt-3 grid grid-cols-4 gap-2" data-slots dir="ltr"></div>
                <p class="mt-2 text-sm text-muted" data-slots-msg>{{ __('Choisissez d\'abord une prestation.') }}</p>
                <input type="hidden" name="time" value="{{ old('time') }}">
                @error('time')<p class="error">{{ $message }}</p>@enderror
            </section>

            <section class="pub-card grid gap-3">
                <h2 class="font-extrabold text-navy">{{ $staff->count() > 1 ? '④' : '③' }} {{ __('Vos coordonnées') }}</h2>
                <input class="input min-h-12" name="name" value="{{ old('name', $client['name'] ?? '') }}" maxlength="80" required placeholder="{{ __('Votre prénom') }}" autocomplete="given-name">
                @error('name')<p class="error">{{ $message }}</p>@enderror
                <input class="input min-h-12" name="phone" type="tel" inputmode="tel" value="{{ old('phone', $client['phone'] ?? '') }}" maxlength="20" required placeholder="{{ __('Votre téléphone') }}" autocomplete="tel">
                @error('phone')<p class="error">{{ $message }}</p>@enderror
                <input class="input min-h-12" name="note" value="{{ old('note') }}" maxlength="190" placeholder="{{ __('Remarque (facultatif)') }}">
                <button class="pub-btn" data-submit disabled>{{ __('Confirmer le rendez-vous') }}</button>
            </section>
        </form>
    @endif
@endsection
