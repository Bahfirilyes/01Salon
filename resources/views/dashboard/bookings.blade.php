@extends('layouts.app', ['title' => 'Rendez-vous'])
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-navy">{{ __('Rendez-vous') }}</h1>
            <p class="text-sm text-muted">{{ __('À venir : :n', ['n' => $upcoming]) }}</p>
        </div>
        <form method="get" class="flex items-center gap-2">
            <a class="btn btn-sm btn-line" href="{{ route('bookings.index', ['date' => $date->subDay()->toDateString()]) }}" aria-label="{{ __('Jour précédent') }}"><span class="inline-block rtl:rotate-180">‹</span></a>
            <input type="date" name="date" value="{{ $date->toDateString() }}" class="input w-auto" onchange="this.form.submit()">
            <a class="btn btn-sm btn-line" href="{{ route('bookings.index', ['date' => $date->addDay()->toDateString()]) }}" aria-label="{{ __('Jour suivant') }}"><span class="inline-block rtl:rotate-180">›</span></a>
            @unless ($date->isToday())<a class="btn btn-sm btn-line" href="{{ route('bookings.index') }}">{{ __('Aujourd\'hui') }}</a>@endunless
        </form>
    </div>

    @if (session('share'))
        <div class="locked mb-6 flex flex-wrap items-center gap-3">{{ __('Envoyez le lien du rendez-vous au client : il pourra l\'annuler et recevoir le rappel.') }}
            <button type="button" class="btn btn-sm btn-line" data-copy="{{ session('share') }}">{{ __('Copier le lien') }}</button>
        </div>
    @endif

    <section class="card p-5">
        <h2 class="mb-3 font-extrabold text-navy">{{ $date->translatedFormat('l j F Y') }}</h2>
        @if ($salon->intervalsOn($date) === [])<p class="mb-3 text-sm font-semibold text-amber-800">{{ __('Salon fermé ce jour-là (voir les horaires).') }}</p>@endif
        @forelse ($bookings as $b)
            <div @class(['flex flex-wrap items-center gap-3 border-t border-line py-3 first:border-0', 'opacity-50' => in_array($b->status, ['cancelled', 'no_show'])])>
                <div class="w-16 text-center" dir="ltr"><b class="block text-lg text-navy">{{ $b->starts_at->format('H:i') }}</b><span class="text-xs text-muted">{{ $b->ends_at->format('H:i') }}</span></div>
                <div class="min-w-0 flex-1 basis-48">
                    <b class="block truncate">{{ $b->name }}</b>
                    <span class="text-sm text-muted"><bdi>{{ $b->service_name }}</bdi>@if ($b->staff) · {{ $b->staff->name }}@endif · <a href="{{ \App\Support\Phone::whatsappLink($b->phone) }}" target="_blank" rel="noopener" class="whitespace-nowrap font-semibold text-brand" dir="ltr">{{ \App\Support\Phone::display($b->phone) }}</a></span>
                    @if ($b->note)<p class="text-sm text-ink">« {{ $b->note }} »</p>@endif
                </div>
                @switch($b->status)
                    @case('confirmed')
                        <form method="post" action="{{ route('bookings.update', [$b, 'done']) }}">@csrf<button class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">{{ __('Servi') }}</button></form>
                        <form method="post" action="{{ route('bookings.update', [$b, 'no_show']) }}">@csrf<button class="btn btn-sm btn-line">{{ __('Absent') }}</button></form>
                        <form method="post" action="{{ route('bookings.update', [$b, 'cancel']) }}" data-confirm="{{ __('Annuler ce rendez-vous ? Le client sera prévenu s\'il a activé les notifications.') }}">@csrf<button class="btn btn-sm btn-danger">{{ __('Annuler') }}</button></form>
                        @break
                    @case('done')<span class="pill bg-emerald-100 text-emerald-800">{{ __('Servi') }}</span>@break
                    @case('no_show')<span class="pill bg-amber-100 text-amber-800">{{ __('Absent') }}</span>@break
                    @default<span class="pill bg-red-100 text-red-800">{{ $b->cancelled_by === 'client' ? __('Annulé par le client') : __('Annulé') }}</span>
                @endswitch
            </div>
        @empty
            <p class="text-sm text-muted">{{ __('Aucun rendez-vous ce jour-là.') }}</p>
        @endforelse
    </section>

    <details class="card mt-6 p-5" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer font-extrabold text-navy">{{ __('Ajouter un rendez-vous (pris par téléphone)') }}</summary>
        <form method="post" action="{{ route('bookings.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2" data-salon-slots="{{ route('bookings.slots') }}">
            @csrf
            <label><span class="label">{{ __('Prestation') }}</span>
                <select name="service" class="input" required>@foreach ($services as $s)<option value="{{ $s->id }}" @selected(old('service') == $s->id)>{{ $s->name }} ({{ $s->durationLabel() }})</option>@endforeach</select></label>
            <label><span class="label">{{ __('Coiffeur') }}</span>
                <select name="staff" class="input"><option value="">{{ __('Peu importe') }}</option>@foreach ($staff as $s)<option value="{{ $s->id }}" @selected(old('staff') == $s->id)>{{ $s->name }}</option>@endforeach</select></label>
            <label><span class="label">{{ __('Jour') }}</span><input type="date" name="date" class="input" value="{{ old('date', $date->toDateString()) }}" min="{{ today()->toDateString() }}" required></label>
            <label><span class="label">{{ __('Heure') }}</span><select name="time" class="input" required><option value="">…</option></select></label>
            <label><span class="label">{{ __('Prénom') }}</span><input name="name" class="input" value="{{ old('name') }}" maxlength="80" required></label>
            <label><span class="label">{{ __('Téléphone') }}</span><input name="phone" type="tel" inputmode="tel" class="input" value="{{ old('phone') }}" maxlength="20" required></label>
            <div class="sm:col-span-2"><button class="btn">{{ __('Enregistrer le rendez-vous') }}</button></div>
        </form>
    </details>
@endsection
