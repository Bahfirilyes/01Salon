<?php

namespace App\Http\Controllers\CardApi;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Salon;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\Availability;
use App\Services\Push;
use App\Services\Queue;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API appelée par 01Fidélité quand les deux applis sont liées : la carte de fidélité du client
 * affiche la file et les rendez-vous du salon (une seule carte, une seule appli sur son téléphone).
 * Authentifiée par la clé de liaison du salon ; le client est reconnu par son numéro (connu de sa carte).
 */
class CardController extends Controller
{
    /** État du salon et du client : ouverture, file, prestations, son ticket du jour et ses rendez-vous à venir. */
    public function state(Request $request, Salon $salon, Queue $queue, Availability $availability): JsonResponse
    {
        $this->authorizeCard($request, $salon);
        $phone = $this->phone($request->query('phone'));

        return response()->json($this->payload($salon, $phone, $queue, $availability));
    }

    public function takeTicket(Request $request, Salon $salon, Queue $queue, Availability $availability): JsonResponse
    {
        $this->authorizeCard($request, $salon);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20'],
            'service_id' => ['nullable', Rule::exists('services', 'id')->where('salon_id', $salon->id)->where('active', true)],
            'locale' => ['nullable', 'in:fr,ar,en'],
        ]);
        $phone = $this->phone($data['phone']);
        abort_unless($phone, 422, 'phone');

        $active = $salon->tickets()->whereDate('day', today()->toDateString())->where('phone', $phone)->whereIn('status', Ticket::ACTIVE)->exists();
        if (! $active) {
            if (! $salon->queueAcceptsOnline()) {
                return response()->json(['error' => 'closed'], 409);
            }
            if ($queue->waiting($salon)->count() >= config('salon.queue.max_waiting')) {
                return response()->json(['error' => 'full'], 409);
            }
        }
        $queue->take($salon, [
            'name' => $data['name'],
            'phone' => $phone,
            'service_id' => $data['service_id'] ?? null,
            'locale' => $data['locale'] ?? null,
        ], 'card');

        return response()->json($this->payload($salon, $phone, $queue, $availability));
    }

    public function cancelTicket(Request $request, Salon $salon, Queue $queue, Availability $availability): JsonResponse
    {
        $this->authorizeCard($request, $salon);
        $phone = $this->phone($request->input('phone'));
        $ticket = $phone ? $this->activeTicket($salon, $phone) : null;
        if ($ticket) {
            $queue->finish($ticket->setRelation('salon', $salon), 'cancelled');
        }

        return response()->json($this->payload($salon, $phone, $queue, $availability));
    }

    public function slots(Request $request, Salon $salon, Availability $availability): JsonResponse
    {
        $this->authorizeCard($request, $salon);
        if (! $salon->bookingAvailable()) {
            return response()->json(['slots' => []]);
        }
        $data = $request->validate([
            'service' => ['required', 'integer'],
            'staff' => ['nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);
        $service = $salon->services()->where('active', true)->findOrFail($data['service']);

        return response()->json(['slots' => array_keys($availability->slots($salon, $service, $data['staff'] ?? null, CarbonImmutable::parse($data['date'])))]);
    }

    public function book(Request $request, Salon $salon, Queue $queue, Availability $availability): JsonResponse
    {
        $this->authorizeCard($request, $salon);
        if (! $salon->bookingAvailable()) {
            return response()->json(['error' => 'closed'], 409);
        }
        $data = $request->validate([
            'service' => ['required', Rule::exists('services', 'id')->where('salon_id', $salon->id)->where('active', true)],
            'staff' => ['nullable', Rule::exists('staff', 'id')->where('salon_id', $salon->id)->where('active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:190'],
            'locale' => ['nullable', 'in:fr,ar,en'],
        ]);
        $phone = $this->phone($data['phone']);
        abort_unless($phone, 422, 'phone');

        $booking = $availability->book($salon, Service::find($data['service']), $data['staff'] ?? null, CarbonImmutable::parse($data['date']), $data['time'], [
            'name' => $data['name'],
            'phone' => $phone,
            'note' => $data['note'] ?? null,
            'locale' => $data['locale'] ?? null,
            'source' => 'card',
        ]);
        // alerte sur le téléphone du salon, comme pour un rendez-vous pris sur sa page
        Push::send($salon->owner, __('Nouveau rendez-vous', [], $salon->owner->locale), $booking->starts_at->format('d/m H:i').' · '.$booking->name.' · '.$booking->service_name, route('bookings.index', ['date' => $booking->starts_at->toDateString()]));

        return response()->json($this->payload($salon, $phone, $queue, $availability) + ['booked' => $booking->id]);
    }

    public function cancelBooking(Request $request, Salon $salon, int $booking, Queue $queue, Availability $availability): JsonResponse
    {
        $this->authorizeCard($request, $salon);
        $phone = $this->phone($request->input('phone'));
        $b = Booking::where('salon_id', $salon->id)->whereKey($booking)->where('phone', $phone)->firstOrFail();
        if ($b->cancellable()) {
            $b->forceFill(['status' => 'cancelled', 'cancelled_by' => 'client'])->save();
            Push::send($salon->owner, __('Rendez-vous annulé', [], $salon->owner->locale), $b->starts_at->format('d/m H:i').' · '.$b->name, route('bookings.index', ['date' => $b->starts_at->toDateString()]));
        }

        return response()->json($this->payload($salon, $phone, $queue, $availability));
    }

    private function payload(Salon $salon, ?string $phone, Queue $queue, Availability $availability): array
    {
        $now = CarbonImmutable::now();
        $chairs = max(1, $salon->staff()->where('active', true)->count());
        $waiting = $salon->hasQueue() ? $queue->waiting($salon)->count() : 0;
        $ticket = $phone ? $this->activeTicket($salon, $phone) : null;
        $bookingOn = $salon->bookingAvailable();

        return [
            'name' => $salon->name,
            'online' => $salon->isOnline(),
            'open_now' => $salon->isOpenAt($now),
            'hours_today' => array_map(fn ($r) => $r[0]->format('H:i').'–'.$r[1]->format('H:i'), $salon->intervalsOn($now)),
            'queue' => $salon->hasQueue() && $salon->isOnline() ? [
                'accepts' => $salon->queueAcceptsOnline() && $waiting < config('salon.queue.max_waiting'),
                'waiting' => $waiting,
                'eta' => (int) ceil(($waiting + 1) * max(5, $salon->avg_minutes) / $chairs),
            ] : null,
            'booking' => $bookingOn ? [
                'services' => $salon->services()->where('active', true)->get()->map(fn (Service $s) => ['id' => $s->id, 'name' => $s->name, 'duration' => $s->duration, 'price' => $s->price])->values(),
                'staff' => $salon->staff()->where('active', true)->get()->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])->values(),
                'days' => array_map(fn ($d) => ['date' => $d['date'], 'open' => (bool) $d['open']], $availability->days($salon)),
            ] : null,
            'ticket' => $ticket ? [
                'number' => $ticket->number,
                'status' => $ticket->status,
                'ahead' => $queue->ahead($ticket),
                'eta' => $ticket->status === 'waiting' ? $queue->eta($ticket) : 0,
                'staff' => $ticket->staff?->name,
            ] : null,
            'bookings' => $phone ? $salon->bookings()->with('staff')->where('phone', $phone)->where('status', 'confirmed')
                ->where('starts_at', '>=', $now->subHour())->orderBy('starts_at')->limit(5)->get()
                ->map(fn (Booking $b) => [
                    'id' => $b->id,
                    'date' => $b->starts_at->toDateString(),
                    'time' => $b->starts_at->format('H:i'),
                    'service' => $b->service_name,
                    'staff' => $b->staff?->name,
                    'cancellable' => $b->cancellable(),
                ])->values() : [],
        ];
    }

    private function activeTicket(Salon $salon, string $phone): ?Ticket
    {
        return $salon->tickets()->with('staff')->whereDate('day', today()->toDateString())->where('phone', $phone)
            ->whereIn('status', Ticket::ACTIVE)->latest('id')->first()?->setRelation('salon', $salon);
    }

    private function phone(?string $number): ?string
    {
        return Phone::valid($number) ? Phone::normalize($number) : null;
    }

    private function authorizeCard(Request $request, Salon $salon): void
    {
        abort_unless($salon->fideliteOn() && $salon->isOnline() && filled($request->bearerToken())
            && hash_equals((string) $salon->fidelite_key, (string) $request->bearerToken()), 401);
    }
}
