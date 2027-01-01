<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Models\Ticket;
use App\Services\Queue;
use Carbon\CarbonImmutable;

/** Page du QR code : « Prendre mon tour », « Réserver », et la carte de fidélité si le salon est lié à 01Fidélité. */
class SalonController extends Controller
{
    public function show(Salon $salon, Queue $queue)
    {
        abort_unless($salon->is_active, 404);

        // ticket ou rendez-vous déjà en cours sur ce téléphone
        $mine = collect(session('salon_tickets', []))[$salon->id] ?? null;
        $ticket = $mine ? Ticket::where('salon_id', $salon->id)->where('token', $mine)->whereIn('status', Ticket::ACTIVE)->whereDate('day', today()->toDateString())->first() : null;

        // 01Fidélité reliée : une seule carte pour tout (tour, rendez-vous, fidélité)
        if ($salon->fideliteOn() && ! $ticket) {
            return redirect()->away($salon->clientUrl());
        }

        return view('public.salon', [
            'salon' => $salon,
            'waiting' => $salon->hasQueue() ? $queue->waiting($salon)->count() : 0,
            'openNow' => $salon->isOpenAt(CarbonImmutable::now()),
            'ticket' => $ticket,
            'services' => $salon->services()->where('active', true)->get(),
        ]);
    }
}
