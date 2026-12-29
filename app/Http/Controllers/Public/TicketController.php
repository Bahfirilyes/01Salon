<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Models\Ticket;
use App\Services\Push;
use App\Services\Queue;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ticket de la file d'attente, côté client. */
class TicketController extends Controller
{
    public function store(Request $request, Salon $salon, Queue $queue)
    {
        abort_unless($salon->hasQueue() && $salon->isOnline(), 404);
        if (! $salon->queue_open) {
            return back()->with('error', __('La file d\'attente en ligne est fermée pour le moment.'));
        }
        if ($queue->waiting($salon)->count() >= config('salon.queue.max_waiting')) {
            return back()->with('error', __('La file d\'attente est complète. Réessayez un peu plus tard.'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20', fn ($a, $v, $fail) => Phone::valid($v) || $fail(__('Numéro de téléphone invalide.'))],
            'service_id' => ['nullable', Rule::exists('services', 'id')->where('salon_id', $salon->id)->where('active', true)],
        ], [], ['name' => __('prénom'), 'phone' => __('téléphone')]);

        $ticket = $queue->take($salon, [
            'name' => $data['name'],
            'phone' => Phone::normalize($data['phone']),
            'service_id' => $data['service_id'] ?? null,
            'locale' => app()->getLocale(),
        ]);
        $request->session()->put('salon_tickets.'.$salon->id, $ticket->token);
        $request->session()->put('client', ['name' => $data['name'], 'phone' => Phone::display($data['phone'])]);

        return redirect()->route('ticket.show', [$salon->slug, $ticket->token]);
    }

    public function show(Salon $salon, string $token, Queue $queue)
    {
        $ticket = $this->ticket($salon, $token);

        return view('public.ticket', ['salon' => $salon, 'ticket' => $ticket, 'state' => $this->state($ticket, $queue)]);
    }

    /** État pour la mise à jour automatique de la page (toutes les 20 s). */
    public function status(Salon $salon, string $token, Queue $queue)
    {
        return response()->json($this->state($this->ticket($salon, $token), $queue));
    }

    public function cancel(Request $request, Salon $salon, string $token, Queue $queue)
    {
        $ticket = $this->ticket($salon, $token);
        if ($ticket->isActive()) {
            $queue->finish($ticket, 'cancelled');
        }
        $request->session()->forget('salon_tickets.'.$salon->id);

        return redirect()->route('salon.show', $salon->slug)->with('status', __('Votre ticket est annulé.'));
    }

    public function subscribe(Request $request, Salon $salon, string $token)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);
        Push::subscribe($this->ticket($salon, $token), $data);

        return response()->json(['ok' => true]);
    }

    private function ticket(Salon $salon, string $token): Ticket
    {
        return Ticket::where('salon_id', $salon->id)->where('token', $token)->firstOrFail()->setRelation('salon', $salon);
    }

    private function state(Ticket $ticket, Queue $queue): array
    {
        $ahead = $queue->ahead($ticket);

        return [
            'status' => $ticket->day->isToday() ? $ticket->status : ($ticket->isActive() ? 'expired' : $ticket->status),
            'ahead' => $ahead,
            'eta' => $ticket->status === 'waiting' ? $queue->eta($ticket) : 0,
            'staff' => $ticket->staff?->name,
        ];
    }
}
