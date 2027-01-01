@extends('layouts.public')
@section('title', __('Mon rendez-vous'))
@section('content')
    <section class="pub-card text-center">
        @if (session('booked'))<p class="mb-3 rounded-2xl bg-emerald-50 p-3 font-bold text-emerald-800">✅ {{ __('Rendez-vous confirmé !') }}</p>@endif
        @if ($booking->status === 'cancelled')<p class="mb-3 rounded-2xl bg-red-50 p-3 font-bold text-red-800">{{ __('Rendez-vous annulé') }}</p>@endif
        <p class="text-sm font-bold tracking-wide text-muted uppercase">{{ $booking->starts_at->translatedFormat('l j F') }}</p>
        <p class="big-num mt-2" style="color: var(--c)" dir="ltr">{{ $booking->starts_at->format('H:i') }}</p>
        <p class="mt-3 text-lg font-bold text-navy">{{ $booking->service_name }}</p>
        <p class="text-muted">{{ $booking->staff ? __('avec :name', ['name' => $booking->staff->name]) : '' }}</p>
        <p class="mt-2 text-sm text-muted">{{ $booking->name }} · <span class="whitespace-nowrap" dir="ltr">{{ \App\Support\Phone::display($booking->phone) }}</span></p>
    </section>

    @if ($booking->cancellable())
        @if (config('salon.push.public_key'))
            <section class="pub-card mt-4" data-push="{{ route('booking.push', [$salon->slug, $booking->token]) }}">
                <p class="font-bold text-navy">🔔 {{ __('Recevoir un rappel') }}</p>
                <p class="mt-1 text-sm text-muted">{{ __('Activez les notifications pour un rappel environ 2 h avant votre rendez-vous.') }}</p>
                <button type="button" class="pub-btn mt-3">{{ __('Activer les notifications') }}</button>
                <p class="mt-2 text-sm font-semibold" data-push-msg hidden></p>
            </section>
        @endif
        <p class="mt-4 text-center text-sm text-muted">{{ __('Gardez ce lien pour retrouver ou annuler votre rendez-vous.') }}</p>
        <form method="post" action="{{ route('booking.cancel', [$salon->slug, $booking->token]) }}" class="mt-4" data-confirm="{{ __('Annuler ce rendez-vous ?') }}">
            @csrf
            <button class="pub-btn-line text-red-700">{{ __('Annuler mon rendez-vous') }}</button>
        </form>
    @endif
    @if ($salon->whatsapp)
        <a href="{{ \App\Support\Phone::whatsappLink($salon->whatsapp) }}" target="_blank" rel="noopener" class="pub-btn-line mt-3">{{ __('Contacter le salon sur WhatsApp') }}</a>
    @endif
    @if ($salon->fideliteOn())<a href="{{ $salon->fidelite_url }}" class="pub-btn-line mt-3">🎁 {{ __('Ma carte de fidélité') }}</a>@endif
    <a href="{{ route('salon.show', $salon->slug) }}" class="mt-3 block text-center text-sm font-bold" style="color: var(--c)">{{ $salon->name }} ›</a>
@endsection
