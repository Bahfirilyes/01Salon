@extends('layouts.app', ['title' => 'File d\'attente'])
@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold text-navy">{{ $salon->hasQueue() ? __('File d\'attente') : __('Aujourd\'hui') }}</h1>
            <p class="text-sm text-muted">{{ now()->translatedFormat('l j F') }} · {{ __('Servis aujourd\'hui : :n', ['n' => $served]) }}</p>
        </div>
        @if ($salon->hasQueue())
            <form method="post" action="{{ route('queue.toggle') }}">
                @csrf
                @if ($salon->queue_open)
                    <button class="btn btn-line"><span class="size-2.5 rounded-full bg-emerald-500"></span> {{ __('Ouverte en ligne · Fermer') }}</button>
                @else
                    <button class="btn bg-emerald-600 hover:bg-emerald-700"><span class="size-2.5 rounded-full bg-white/70"></span> {{ __('Ouvrir la file en ligne') }}</button>
                @endif
            </form>
        @endif
    </div>

    @if ($salon->hasQueue())
        @unless ($salon->queue_open)
            <div class="locked mb-6">{{ __('La file en ligne est fermée : vos clients voient « fermée » en scannant le QR code. Vous pouvez toujours ajouter les clients présents au salon.') }}</div>
        @endunless
        <div id="queue" data-refresh="{{ route('dashboard', ['partial' => 1]) }}">
            @include('dashboard.partials.queue')
        </div>
    @endif

    @if ($salon->hasBooking())
        <section class="card mt-6 p-5">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-extrabold text-navy">{{ __('Rendez-vous d\'aujourd\'hui') }}</h2>
                <a href="{{ route('bookings.index') }}" class="text-sm font-bold text-brand">{{ __('Agenda') }} ›</a>
            </div>
            @forelse ($bookings as $b)
                <div class="flex items-center gap-3 border-t border-line py-2.5 first:border-0">
                    <b class="w-14 text-lg text-navy" dir="ltr">{{ $b->starts_at->format('H:i') }}</b>
                    <div class="min-w-0 flex-1"><b class="block truncate">{{ $b->name }}</b><span class="text-sm text-muted"><bdi>{{ $b->service_name }}</bdi>@if ($b->staff) · {{ $b->staff->name }}@endif</span></div>
                    @if ($b->status === 'done')<span class="pill bg-emerald-100 text-emerald-800">{{ __('Servi') }}</span>@endif
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('Aucun rendez-vous aujourd\'hui.') }}</p>
            @endforelse
        </section>
    @endif

    @include('dashboard.partials.push-alerts')
@endsection
