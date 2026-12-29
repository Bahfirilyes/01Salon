<?php

use Illuminate\Support\Facades\Schedule;

// rappels de rendez-vous (aussi lancés par les visites si le cron n'est pas installé : RunPendingTasks)
Schedule::command('salon:remind')->everyFiveMinutes()->withoutOverlapping();
