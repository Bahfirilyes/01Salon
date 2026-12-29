<?php

use Illuminate\Support\Facades\Artisan;

use Illuminate\Support\Facades\Schedule;

// rappels de rendez-vous (aussi lancés par les visites si le cron n'est pas installé : RunPendingTasks)
Schedule::command('salon:remind')->everyFiveMinutes()->withoutOverlapping();

// comptes liés : changements de profil pas encore reçus par une autre appli (appli injoignable)
Artisan::command('apps:sync', function () {
    $this->info(\App\Apps\Sync::retry().' synchronisation(s) faite(s).');
})->purpose('Renvoyer les changements de profil en attente vers les applis liées');
Schedule::command('apps:sync')->everyFiveMinutes()->withoutOverlapping();
