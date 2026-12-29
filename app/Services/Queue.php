<?php

namespace App\Services;

use App\Models\Salon;
use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * File d'attente du jour : numéros, position, attente estimée,
 * appel du suivant et notification « c'est bientôt votre tour ».
 */
class Queue
{
    /** Tickets en attente aujourd'hui, dans l'ordre d'arrivée. */
    public function waiting(Salon $salon): Collection
    {
        return $salon->tickets()->whereDate('day', today()->toDateString())->where('status', 'waiting')->orderBy('number')->get();
    }

    /** Clients appelés, pas encore terminés. */
    public function called(Salon $salon): Collection
    {
        return $salon->tickets()->whereDate('day', today()->toDateString())->where('status', 'called')->orderBy('called_at')->get();
    }

    /**
     * Nouveau ticket. Un même numéro de téléphone qui a déjà un ticket actif aujourd'hui retrouve le sien.
     *
     * @param  array{name: string, phone: ?string, locale?: ?string, service_id?: ?int, staff_id?: ?int}  $data
     */
    public function take(Salon $salon, array $data, string $source = 'online'): Ticket
    {
        return DB::transaction(function () use ($salon, $data, $source) {
            Salon::whereKey($salon->id)->lockForUpdate()->first();
            $day = today()->toDateString();

            if (! empty($data['phone'])) {
                $existing = $salon->tickets()->whereDate('day', $day)->where('phone', $data['phone'])->whereIn('status', Ticket::ACTIVE)->first();
                if ($existing) {
                    return $existing;
                }
            }

            $ticket = new Ticket([
                'day' => $day,
                'number' => (int) $salon->tickets()->whereDate('day', $day)->max('number') + 1,
                'token' => Str::random(40),
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'locale' => $data['locale'] ?? null,
                'service_id' => $data['service_id'] ?? null,
                'staff_id' => $data['staff_id'] ?? null,
                'source' => $source,
                'status' => 'waiting',
            ]);
            $ticket->salon()->associate($salon);
            $ticket->save();

            return $ticket;
        });
    }

    /** Nombre de personnes devant ce ticket (0 = c'est le prochain). */
    public function ahead(Ticket $ticket): int
    {
        if ($ticket->status !== 'waiting') {
            return 0;
        }

        return Ticket::where('salon_id', $ticket->salon_id)->whereDate('day', $ticket->day->toDateString())
            ->where('status', 'waiting')->where('number', '<', $ticket->number)->count();
    }

    /** Attente estimée en minutes : personnes devant × durée moyenne ÷ coiffeurs actifs. */
    public function eta(Ticket $ticket): int
    {
        $salon = $ticket->salon;
        $chairs = max(1, $salon->staff()->where('active', true)->count());

        return (int) ceil(($this->ahead($ticket) + 1) * max(5, $salon->avg_minutes) / $chairs);
    }

    /** Appelle le premier client en attente. */
    public function callNext(Salon $salon, ?int $staffId = null): ?Ticket
    {
        $ticket = $this->waiting($salon)->first();
        if ($ticket) {
            $this->call($ticket, $staffId);
        }

        return $ticket;
    }

    public function call(Ticket $ticket, ?int $staffId = null): void
    {
        $ticket->forceFill([
            'status' => 'called',
            'called_at' => now(),
            'staff_id' => $staffId ?? $ticket->staff_id,
        ])->save();

        Push::send($ticket, __('C\'est votre tour !', [], $ticket->locale), __('Présentez-vous au salon :salon, ticket n° :n.', ['salon' => $ticket->salon->name, 'n' => $ticket->number], $ticket->locale), $ticket->url());
        $this->notifyUpcoming($ticket->salon);
    }

    /** Termine un passage : servi (tampon de fidélité), absent ou annulé. */
    public function finish(Ticket $ticket, string $status): void
    {
        $ticket->forceFill(['status' => $status, 'finished_at' => now()])->save();
        if ($status === 'done') {
            app(Fidelite::class)->stamp($ticket);
        }
        $this->notifyUpcoming($ticket->salon);
    }

    /** Prévient (une seule fois) les clients qui n'ont plus que N personnes devant eux. */
    public function notifyUpcoming(Salon $salon): void
    {
        $before = max(0, $salon->notify_before);
        foreach ($this->waiting($salon)->take($before + 1)->values() as $i => $ticket) {
            if ($ticket->notified_at) {
                continue;
            }
            $ticket->forceFill(['notified_at' => now()])->save();
            Push::send(
                $ticket->setRelation('salon', $salon),
                __('Bientôt votre tour', [], $ticket->locale),
                $i === 0
                    ? __('Vous êtes le prochain chez :salon. Venez maintenant.', ['salon' => $salon->name], $ticket->locale)
                    : __('Plus que :n personne(s) avant vous chez :salon. Mettez-vous en route.', ['n' => $i, 'salon' => $salon->name], $ticket->locale),
                $ticket->url(),
            );
        }
    }
}
