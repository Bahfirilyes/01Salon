<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Langue des pages client : ?lang=fr|ar (retenue en session), sinon celle du salon (arabe par défaut). */
class ClientLocale
{
    public const LOCALES = ['ar' => 'العربية', 'fr' => 'Français'];

    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->query('lang');
        if (is_string($lang) && isset(self::LOCALES[$lang])) {
            $request->session()->put('client_locale', $lang);
        }
        $salon = $request->route('salon');
        $locale = $request->session()->get('client_locale') ?? ($salon?->default_locale ?? 'ar');
        app()->setLocale(isset(self::LOCALES[$locale]) ? $locale : 'ar');

        return $next($request);
    }
}
