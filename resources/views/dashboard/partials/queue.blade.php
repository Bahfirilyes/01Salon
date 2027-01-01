<div class="grid gap-6 lg:grid-cols-[1fr_1.2fr]">
    <section class="grid content-start gap-4">
        <form method="post" action="{{ route('queue.next') }}" class="card grid gap-3 p-5">
            @csrf
            @if ($staff->count() > 1)
                <select name="staff_id" class="input" aria-label="{{ __('Coiffeur') }}">
                    <option value="">{{ __('Coiffeur : peu importe') }}</option>
                    @foreach ($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                </select>
            @endif
            <button class="btn min-h-16 text-lg" @disabled($waiting->isEmpty())>{{ __('Appeler le suivant') }} @if ($waiting->isNotEmpty())<span class="rounded-lg bg-white/20 px-2" dir="ltr">#{{ $waiting->first()->number }}</span>@endif</button>
        </form>

        <section class="card p-5">
            <h2 class="mb-3 font-extrabold text-navy">{{ __('En cours') }}</h2>
            @forelse ($called as $t)
                <div class="flex flex-wrap items-center gap-3 border-t border-line py-3 first:border-0">
                    <b class="grid size-12 place-items-center rounded-xl bg-brand text-lg text-white" dir="ltr">{{ $t->number }}</b>
                    <div class="min-w-0 flex-1"><b class="block truncate">{{ $t->name }}</b><span class="text-sm text-muted">{{ $t->staff?->name ?? __('Appelé à :time', ['time' => $t->called_at?->format('H:i')]) }}</span></div>
                    <form method="post" action="{{ route('queue.update', [$t, 'done']) }}">@csrf<button class="btn btn-sm bg-emerald-600 hover:bg-emerald-700">{{ __('Terminé') }}</button></form>
                    <form method="post" action="{{ route('queue.update', [$t, 'back']) }}">@csrf<button class="btn btn-sm btn-line" title="{{ __('Remettre en attente') }}">↺</button></form>
                    <form method="post" action="{{ route('queue.update', [$t, 'no_show']) }}">@csrf<button class="btn btn-sm btn-line">{{ __('Absent') }}</button></form>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('Personne pour le moment.') }}</p>
            @endforelse
        </section>

        <form method="post" action="{{ route('queue.store') }}" class="card grid gap-3 p-5">
            @csrf
            <h2 class="font-extrabold text-navy">{{ __('Client présent au salon') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <input class="input" name="name" maxlength="80" placeholder="{{ __('Prénom (facultatif)') }}">
                <input class="input" name="phone" type="tel" inputmode="tel" maxlength="20" placeholder="{{ __('Téléphone (pour la fidélité)') }}">
            </div>
            <button class="btn btn-line">{{ __('Ajouter à la file') }}</button>
        </form>
    </section>

    <section class="card p-5">
        <h2 class="mb-3 font-extrabold text-navy">{{ __('En attente') }} <span class="pill bg-soft text-navy">{{ $waiting->count() }}</span></h2>
        @forelse ($waiting as $i => $t)
            <div class="flex flex-wrap items-center gap-3 border-t border-line py-3 first:border-0">
                <b class="grid size-12 place-items-center rounded-xl bg-soft text-lg text-navy" dir="ltr">{{ $t->number }}</b>
                <div class="min-w-0 flex-1">
                    <b class="block truncate">{{ $t->name }}</b>
                    <span class="text-sm text-muted">
                        {{ $t->source === 'online' ? __('En ligne') : __('Au salon') }} · {{ $t->created_at->format('H:i') }}@if ($t->service) · {{ $t->service->name }}@endif
                        @if ($t->phone) · <a href="tel:+{{ $t->phone }}" class="whitespace-nowrap font-semibold text-brand" dir="ltr">{{ \App\Support\Phone::display($t->phone) }}</a>@endif
                    </span>
                </div>
                <form method="post" action="{{ route('queue.update', [$t, 'call']) }}">@csrf<button class="btn btn-sm">{{ __('Appeler') }}</button></form>
                <form method="post" action="{{ route('queue.update', [$t, 'cancel']) }}" data-confirm="{{ __('Retirer ce client de la file ?') }}">@csrf<button class="btn btn-sm btn-line" title="{{ __('Retirer') }}">✕</button></form>
            </div>
        @empty
            <p class="text-sm text-muted">{{ __('Personne en attente.') }}</p>
        @endforelse
    </section>
</div>
