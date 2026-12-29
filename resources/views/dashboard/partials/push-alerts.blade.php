@if (config('salon.push.public_key'))
    <div class="card mt-6 hidden items-center justify-between gap-3 p-4" data-merchant-push>
        <p class="text-sm"><b class="text-navy">{{ __('Alertes sur ce téléphone') }}</b><br><span class="text-muted">{{ __('Soyez prévenu à chaque nouveau rendez-vous ou annulation.') }}</span></p>
        <button type="button" class="btn btn-sm">{{ __('Activer') }}</button>
    </div>
@endif
