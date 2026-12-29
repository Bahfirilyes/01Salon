<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => \Illuminate\Support\Facades\Route::group([], base_path('routes/apps.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'salon' => \App\Http\Middleware\EnsureSalon::class,
            'client.locale' => \App\Http\Middleware\ClientLocale::class,
        ]);
        // abonnement aux notifications : protégé par le lien secret du ticket / du rendez-vous
        $middleware->validateCsrfTokens(except: ['s/*/tour/*/push', 's/*/rdv/*/push']);
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->web(append: [\App\Http\Middleware\PanelLocale::class, \App\Http\Middleware\RunPendingTasks::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
