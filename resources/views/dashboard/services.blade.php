@extends('layouts.app', ['title' => 'Prestations'])
@section('content')
    <h1 class="text-2xl font-extrabold text-navy">{{ __('Prestations') }}</h1>
    <p class="mb-6 text-sm text-muted">{{ __('La durée sert à calculer les créneaux libres. Le prix est affiché au client (laissez vide pour « sur place »).') }}</p>

    <section class="card divide-y divide-line">
        @forelse ($services as $s)
            <form method="post" action="{{ route('services.update', $s) }}" class="grid items-end gap-3 p-4 sm:grid-cols-[1fr_7rem_8rem_auto_auto]">
                @csrf @method('put')
                <label><span class="label">{{ __('Nom') }}</span><input name="name" class="input" value="{{ $s->name }}" maxlength="80" required></label>
                <label><span class="label">{{ __('Durée (min)') }}</span><input name="duration" type="number" inputmode="numeric" min="5" max="600" step="5" class="input" value="{{ $s->duration }}" required></label>
                <label><span class="label">{{ __('Prix (DA)') }}</span><input name="price" type="number" inputmode="numeric" min="0" class="input" value="{{ $s->price }}"></label>
                <label class="flex min-h-11 items-center gap-2 text-sm font-semibold"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" class="check" @checked($s->active)> {{ __('Proposée') }}</label>
                <div class="flex gap-2">
                    <button class="btn btn-sm">{{ __('Enregistrer') }}</button>
                    <button class="btn btn-sm btn-danger" form="del-{{ $s->id }}">{{ __('Supprimer') }}</button>
                </div>
            </form>
            <form id="del-{{ $s->id }}" method="post" action="{{ route('services.destroy', $s) }}" data-confirm="{{ __('Supprimer cette prestation ?') }}" class="hidden">@csrf @method('delete')</form>
        @empty
            <p class="p-4 text-sm text-muted">{{ __('Aucune prestation.') }}</p>
        @endforelse
    </section>

    <form method="post" action="{{ route('services.store') }}" class="card mt-6 grid items-end gap-3 p-4 sm:grid-cols-[1fr_7rem_8rem_auto]">
        @csrf
        <label><span class="label">{{ __('Nouvelle prestation') }}</span><input name="name" class="input" maxlength="80" required placeholder="{{ __('ex. Coupe + barbe') }}"></label>
        <label><span class="label">{{ __('Durée (min)') }}</span><input name="duration" type="number" inputmode="numeric" min="5" max="600" step="5" class="input" value="30" required></label>
        <label><span class="label">{{ __('Prix (DA)') }}</span><input name="price" type="number" inputmode="numeric" min="0" class="input"></label>
        <button class="btn">{{ __('Ajouter') }}</button>
    </form>
@endsection
