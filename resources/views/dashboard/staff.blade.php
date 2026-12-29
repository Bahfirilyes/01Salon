@extends('layouts.app', ['title' => 'Équipe'])
@section('content')
    <h1 class="text-2xl font-extrabold text-navy">{{ __('Équipe') }}</h1>
    <p class="mb-6 text-sm text-muted">{{ __('Chaque coiffeur a son propre agenda : deux coiffeurs = deux clients en même temps.') }}
        @if ($salon->limit('max_staff')) {{ __('Formule :plan : jusqu\'à :n coiffeurs.', ['plan' => __($salon->planName()), 'n' => $salon->limit('max_staff')]) }} @endif</p>

    <section class="card divide-y divide-line">
        @foreach ($members as $m)
            <form method="post" action="{{ route('staff.update', $m) }}" class="flex flex-wrap items-end gap-3 p-4">
                @csrf @method('put')
                <label class="min-w-48 flex-1"><span class="label">{{ __('Nom') }}</span><input name="name" class="input" value="{{ $m->name }}" maxlength="80" required></label>
                <label class="flex min-h-11 items-center gap-2 text-sm font-semibold"><input type="checkbox" name="active" value="1" class="check" @checked($m->active)> {{ __('Disponible') }}</label>
                <button class="btn btn-sm">{{ __('Enregistrer') }}</button>
                <button class="btn btn-sm btn-danger" form="del-{{ $m->id }}">{{ __('Supprimer') }}</button>
            </form>
            <form id="del-{{ $m->id }}" method="post" action="{{ route('staff.destroy', $m) }}" data-confirm="{{ __('Supprimer ce coiffeur ?') }}" class="hidden">@csrf @method('delete')</form>
        @endforeach
    </section>

    <form method="post" action="{{ route('staff.store') }}" class="card mt-6 flex flex-wrap items-end gap-3 p-4">
        @csrf
        <label class="min-w-48 flex-1"><span class="label">{{ __('Ajouter un coiffeur') }}</span><input name="name" class="input" maxlength="80" required></label>
        <button class="btn" @disabled(! $salon->canAddStaff())>{{ __('Ajouter') }}</button>
    </form>
@endsection
