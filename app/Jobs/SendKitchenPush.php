<?php

namespace App\Jobs;

use App\Models\KitchenTicket;
use App\Services\PushNotifier;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Notification push d'une étape du circuit cuisine. Lancée après la réponse
 * HTTP : l'écran n'attend pas les services de push, et aucune file n'est requise.
 */
class SendKitchenPush
{
    use Dispatchable;

    public const NEW = 'new';

    public const READY = 'ready';

    public const REJECTED = 'rejected';

    public function __construct(public int $ticketId, public string $event) {}

    public function handle(PushNotifier $notifier): void
    {
        $ticket = KitchenTicket::withoutGlobalScopes()->find($this->ticketId);
        if (! $ticket) {
            return;
        }

        match ($this->event) {
            self::NEW => $notifier->newTicket($ticket),
            self::READY => $notifier->ticketReady($ticket),
            self::REJECTED => $notifier->ticketRejected($ticket),
            default => null,
        };
    }
}
