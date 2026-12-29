<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Réserve l'espace salon aux comptes qui possèdent un salon. */
class EnsureSalon
{
    public function handle(Request $request, Closure $next): Response
    {
        $salon = $request->user()?->salon;
        abort_unless($salon, 403, 'Aucun salon associé à ce compte.');

        $request->attributes->set('salon', $salon);
        View::share('salon', $salon);

        return $next($request);
    }
}
