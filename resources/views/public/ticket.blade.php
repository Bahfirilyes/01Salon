@extends('layouts.public')
@section('title', __('Ticket n° :n', ['n' => $ticket->number]))
@section('content')
    <section class="pub-card text-center" data-ticket="{{ route('ticket.status', [$salon->slug, $ticket->token]) }}" data-status="{{ $state['status'] }}">
        <p class="text-sm font-bold tracking-wide text-muted uppercase">{{ __('Votre ticket') }}</p>
        <p class="big-num mt-2" style="color: var(--c)" dir="ltr">{{ $ticket->number }}</p>
        <p class="mt-2 font-bold text-navy">{{ $ticket->name }}</p>

        <div class="mt-5 rounded-2xl bg-soft p-4" data-state="waiting" @if ($state['status'] !== 'waiting') hidden @endif>
            <p class="text-muted">{{ __('Personnes avant vous') }}</p>
            <p class="text-4xl font-black text-navy" data-ahead dir="ltr">{{ $state['ahead'] }}</p>
            <p class="mt-1 text-sm text-muted">{{ __('Attente estimée') }} : <b class="text-navy" data-eta>{{ __(':n min', ['n' => $state['eta']]) }}</b></p>
        </div>
        <div class="mt-5 rounded-2xl p-4 text-white" style="background: var(--c)" data-state="called" @if ($state['status'] !== 'called') hidden @endif>
            <p class="text-2xl font-black">{{ __('C\'est votre tour !') }}</p>
            <p class="mt-1">{{ __('Présentez-vous au salon.') }} <span data-staff>{{ $state['staff'] }}</span></p>
        </div>
        <div class="mt-5 rounded-2xl bg-emerald-50 p-4 font-bold text-emerald-800" data-state="done" @if ($state['status'] !== 'done') hidden @endif>{{ __('Merci et à bientôt !') }}</div>
        <div class="mt-5 rounded-2xl bg-soft p-4 font-bold text-muted" data-state="over" @if (! in_array($state['status'], ['no_show', 'cancelled', 'expired'])) hidden @endif>{{ __('Ce ticket n\'est plus valable.') }}
            <a href="{{ route('salon.show', $salon->slug) }}" class="mt-2 block" style="color: var(--c)">{{ __('Prendre un nouveau ticket') }} ›</a></div>
    </section>

    @if ($ticket->isActive())
        @if (config('salon.push.public_key'))
            <section class="pub-card mt-4" data-push="{{ route('ticket.push', [$salon->slug, $ticket->token]) }}">
                <p class="font-bold text-navy">🔔 {{ __('Soyez prévenu sur ce téléphone') }}</p>
                <p class="mt-1 text-sm text-muted">{{ __('Activez les notifications : vous pouvez fermer cette page, on vous prévient quand c\'est bientôt à vous.') }}</p>
                <button type="button" class="pub-btn mt-3">{{ __('Activer les notifications') }}</button>
                <p class="mt-2 text-sm font-semibold" data-push-msg hidden></p>
            </section>
        @endif
        <p class="mt-4 text-center text-sm text-muted">{{ __('Gardez ce lien : cette page se met à jour toute seule.') }}</p>
        <form method="post" action="{{ route('ticket.cancel', [$salon->slug, $ticket->token]) }}" class="mt-4" data-confirm="{{ __('Annuler votre ticket ?') }}">
            @csrf
            <button class="pub-btn-line text-red-700">{{ __('Je ne viens plus') }}</button>
        </form>
    @endif
    <a href="{{ route('salon.show', $salon->slug) }}" class="mt-3 block text-center text-sm font-bold" style="color: var(--c)">{{ $salon->name }} ›</a>
@endsection
