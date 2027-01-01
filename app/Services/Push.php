<?php

namespace App\Services;

use App\Models\PushSubscription;
use GuzzleHttp\Client;
use Illuminate\Database\Eloquent\Model;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Notifications Web Push : au client (ticket, rendez-vous) ou au salon (compte).
 * Les abonnements expirés (404 / 410) sont supprimés.
 */
class Push
{
    public static function configured(): bool
    {
        return filled(config('salon.push.public_key')) && filled(config('salon.push.private_key'));
    }

    /** @return int appareils atteints */
    public static function send(Model $subscriber, string $title, string $body, string $url, ?string $icon = null): int
    {
        // ticket ou rendez-vous pris depuis la carte 01Fidélité : la notification arrive sur la carte (une seule appli)
        if (($subscriber instanceof \App\Models\Ticket || $subscriber instanceof \App\Models\Booking) && $subscriber->source === 'card') {
            return app(Fidelite::class)->notify($subscriber, $title, $body) ? 1 : 0;
        }
        if (! self::configured()) {
            return 0;
        }
        $subs = PushSubscription::where('subscriber_type', $subscriber->getMorphClass())->where('subscriber_id', $subscriber->getKey())->get();
        if ($subs->isEmpty()) {
            return 0;
        }

        $push = new WebPush(['VAPID' => [
            'subject' => config('salon.push.subject'),
            'publicKey' => config('salon.push.public_key'),
            'privateKey' => config('salon.push.private_key'),
        ]], ['TTL' => 3600, 'urgency' => 'high'], new Client(array_filter([
            'timeout' => 10,
            'connect_timeout' => 6,
            'force_ip_resolve' => config('salon.push.force_ipv4') ? 'v4' : null,
        ])));

        $payload = json_encode([
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'icon' => $icon ?? asset('img/apple-touch-icon.png'),
            'tag' => 'salon-'.$subscriber->getMorphClass().'-'.$subscriber->getKey(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $byEndpoint = [];
        foreach ($subs as $sub) {
            $byEndpoint[$sub->endpoint] = $sub;
            $push->queueNotification(Subscription::create(['endpoint' => $sub->endpoint, 'keys' => ['p256dh' => $sub->p256dh, 'auth' => $sub->auth]]), $payload);
        }

        $reached = 0;
        try {
            foreach ($push->flush() as $report) {
                $sub = $byEndpoint[$report->getEndpoint()] ?? null;
                if ($report->isSuccess()) {
                    $reached++;
                } elseif ($sub && $report->isSubscriptionExpired()) {
                    $sub->delete();
                } else {
                    logger()->warning('Notification non envoyée', ['reason' => $report->getReason()]);
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $reached;
    }

    /** Enregistre l'abonnement d'un navigateur. */
    public static function subscribe(Model $subscriber, array $data): void
    {
        PushSubscription::updateOrCreate(
            ['subscriber_type' => $subscriber->getMorphClass(), 'subscriber_id' => $subscriber->getKey(), 'endpoint_hash' => hash('sha256', $data['endpoint'])],
            ['endpoint' => $data['endpoint'], 'p256dh' => $data['keys']['p256dh'], 'auth' => $data['keys']['auth']],
        );
    }
}
