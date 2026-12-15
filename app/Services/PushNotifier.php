<?php

namespace App\Services;

use App\Models\KitchenTicket;
use App\Models\PushSubscription;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Envoie les notifications push du circuit cuisine : nouveau bon pour la
 * cuisine, bon prêt ou refusé pour le serveur ou la serveuse.
 */
class PushNotifier
{
    public static function enabled(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key'));
    }

    /** Nouveau bon : tous les écrans cuisine abonnés de l'établissement. */
    public function newTicket(KitchenTicket $ticket): int
    {
        $subscriptions = PushSubscription::where('establishment_id', $ticket->establishment_id)
            ->where('context', PushSubscription::KITCHEN)
            ->get();

        $count = $ticket->items()->sum('quantity');

        return $this->send($subscriptions, [
            'title' => 'Nouveau bon · '.$ticket->reference(),
            'body' => collect([$ticket->destination(), $ticket->waiter?->name, $this->articles($count)])->filter()->implode(' · '),
            'tag' => 'tuty-kitchen-'.$ticket->id,
            'url' => route('service.kitchen'),
        ]);
    }

    /** Bon prêt : le serveur ou la serveuse du bon. */
    public function ticketReady(KitchenTicket $ticket): int
    {
        return $this->toWaiter($ticket, [
            'title' => $ticket->reference().' est prêt',
            'body' => $ticket->destination().' : à servir.',
            'tag' => 'tuty-ready-'.$ticket->id,
            'url' => route('service.waiter', ['vue' => 'suivi']),
        ]);
    }

    /** Bon refusé par la cuisine : le serveur ou la serveuse du bon. */
    public function ticketRejected(KitchenTicket $ticket): int
    {
        return $this->toWaiter($ticket, [
            'title' => $ticket->reference().' refusé par la cuisine',
            'body' => collect([$ticket->destination(), $ticket->reject_reason])->filter()->implode(' : '),
            'tag' => 'tuty-rejected-'.$ticket->id,
            'url' => route('service.waiter', ['vue' => 'suivi']),
        ]);
    }

    private function toWaiter(KitchenTicket $ticket, array $payload): int
    {
        if (! $ticket->waiter_id) {
            return 0;
        }

        $subscriptions = PushSubscription::where('user_id', $ticket->waiter_id)
            ->where('establishment_id', $ticket->establishment_id)
            ->where('context', PushSubscription::WAITER)
            ->get();

        return $this->send($subscriptions, $payload);
    }

    /**
     * Envoie le message à chaque abonnement et supprime ceux que le service de
     * push déclare expirés. Renvoie le nombre d'envois réussis.
     *
     * @param  Collection<int, PushSubscription>  $subscriptions
     */
    private function send(Collection $subscriptions, array $payload): int
    {
        if ($subscriptions->isEmpty() || ! self::enabled()) {
            return 0;
        }

        try {
            $webPush = app(WebPush::class);
            $body = json_encode($payload + ['icon' => asset('images/tuty-pos-icone.svg')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            foreach ($subscriptions as $subscription) {
                $webPush->queueNotification(Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding ?: 'aes128gcm',
                ]), $body);
            }

            $sent = 0;
            foreach ($webPush->flush() as $report) {
                $hash = PushSubscription::hashEndpoint($report->getEndpoint());
                if ($report->isSuccess()) {
                    $sent++;
                    PushSubscription::where('endpoint_hash', $hash)->update(['last_used_at' => now()]);
                } elseif ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', $hash)->delete();
                } else {
                    Log::warning('Notification push non envoyée', ['reason' => $report->getReason()]);
                }
            }

            return $sent;
        } catch (Throwable $e) {
            // Une notification ratée ne doit jamais bloquer le service.
            report($e);

            return 0;
        }
    }

    private function articles(float $count): string
    {
        $n = (float) $count == (int) $count ? (int) $count : $count;

        return $n.' article'.($n > 1 ? 's' : '');
    }
}
