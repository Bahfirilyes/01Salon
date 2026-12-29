<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Filet de sécurité si le cron n'est pas installé : rappels de rendez-vous au plus toutes les 5 minutes, après l'envoi de la page. */
class RunPendingTasks
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (app()->runningUnitTests() || ! Cache::add('salon.remind.tick', true, now()->addMinutes(5))) {
            return;
        }
        try {
            Artisan::call('salon:remind');
        } catch (Throwable $e) {
            report($e);
        }
    }
}
