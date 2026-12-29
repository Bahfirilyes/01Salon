<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Push;
use Illuminate\Http\Request;

/** Alertes sur le téléphone du salon (nouveau rendez-vous, annulation). */
class PushController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);
        Push::subscribe($request->user(), $data);

        return response()->json(['ok' => true]);
    }
}
