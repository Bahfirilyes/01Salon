<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use App\Services\Queue;
use App\Support\Phone;
use Illuminate\Http\Request;

/** Tableau de bord : la file du jour et les rendez-vous d'aujourd'hui. */
class QueueController extends Controller
{
    public function index(Request $request, Queue $queue)
    {
        $salon = $request->attributes->get('salon');
        $today = today()->toDateString();

        $data = [
            'waiting' => $queue->waiting($salon)->load('service'),
            'called' => $queue->called($salon)->load('service', 'staff'),
            'served' => $salon->tickets()->whereDate('day', $today)->where('status', 'done')->count(),
            'bookings' => $salon->bookings()->with('staff')->whereDate('starts_at', $today)->whereIn('status', ['confirmed', 'done'])->orderBy('starts_at')->get(),
            'staff' => $salon->staff()->where('active', true)->get(),
            'services' => $salon->services()->where('active', true)->get(),
        ];

        // mise à jour automatique : seulement la partie « file »
        if ($request->boolean('partial')) {
            return view('dashboard.partials.queue', $data + ['salon' => $salon]);
        }

        return view('dashboard.queue', $data);
    }

    public function toggle(Request $request)
    {
        $salon = $request->attributes->get('salon');
        $salon->forceFill(['queue_open' => ! $salon->queue_open])->save();

        return back()->with('status', $salon->queue_open ? __('File d\'attente ouverte : vos clients peuvent prendre leur tour en ligne.') : __('File d\'attente fermée aux nouveaux tickets en ligne.'));
    }

    /** Client arrivé au salon sans ticket (ajouté par le coiffeur). */
    public function store(Request $request, Queue $queue)
    {
        $salon = $request->attributes->get('salon');
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20', fn ($a, $v, $fail) => $v === null || Phone::valid($v) || $fail(__('Numéro de téléphone invalide.'))],
        ]);
        $ticket = $queue->take($salon, [
            'name' => $data['name'] ?: __('Client'),
            'phone' => Phone::normalize($data['phone'] ?? null),
            'locale' => $salon->default_locale,
        ], 'walkin');

        return back()->with('status', __('Ticket n° :n ajouté.', ['n' => $ticket->number]));
    }

    public function next(Request $request, Queue $queue)
    {
        $salon = $request->attributes->get('salon');
        $staffId = $request->integer('staff_id') ?: null;
        $ticket = $queue->callNext($salon, $staffId && $salon->staff()->whereKey($staffId)->exists() ? $staffId : null);

        return back()->with('status', $ticket ? __('N° :n appelé : :name.', ['n' => $ticket->number, 'name' => $ticket->name]) : __('Personne en attente.'));
    }

    public function update(Request $request, Ticket $ticket, string $action, Queue $queue)
    {
        $salon = $request->attributes->get('salon');
        abort_unless($ticket->salon_id === $salon->id, 404);
        $ticket->setRelation('salon', $salon);

        match ($action) {
            'call' => $ticket->status === 'waiting' ? $queue->call($ticket, $request->integer('staff_id') ?: null) : null,
            'back' => $ticket->status === 'called' ? $ticket->forceFill(['status' => 'waiting', 'called_at' => null])->save() : null,
            'done' => $ticket->isActive() ? $queue->finish($ticket, 'done') : null,
            'no_show' => $ticket->isActive() ? $queue->finish($ticket, 'no_show') : null,
            'cancel' => $ticket->isActive() ? $queue->finish($ticket, 'cancelled') : null,
        };

        return back();
    }
}
