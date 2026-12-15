<?php

namespace App\Services;

use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Jobs\SendKitchenPush;
use App\Models\Establishment;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Circuit cuisine : envoi des articles « cuisine » d'une commande, validation
 * par la cuisine (préparation ou refus), commande prête, puis servie.
 */
class KitchenService
{
    /**
     * Envoie en cuisine les quantités pas encore envoyées des articles dont la
     * catégorie part en cuisine. Ne crée rien s'il n'y a rien à envoyer.
     */
    public function send(Order $order, User $by, ?string $note = null): ?KitchenTicket
    {
        if ($order->status !== OrderStatus::Open) {
            throw ValidationException::withMessages(['order' => 'Cette commande n\'est plus ouverte.']);
        }

        return DB::transaction(function () use ($order, $by, $note) {
            Establishment::whereKey($order->establishment_id)->lockForUpdate()->first();

            $lines = $order->items()->with('product.category')->get()
                ->filter(fn ($item) => $item->product?->category?->sends_to_kitchen && $item->unsentQuantity() > 0);

            if ($lines->isEmpty()) {
                return null;
            }

            $number = (int) KitchenTicket::withoutGlobalScopes()->where('establishment_id', $order->establishment_id)
                ->whereDate('created_at', today())->max('number') + 1;

            $ticket = KitchenTicket::create([
                'establishment_id' => $order->establishment_id,
                'order_id' => $order->id,
                'waiter_id' => $order->waiter_id ?? $by->id,
                'number' => $number,
                'status' => KitchenStatus::Pending,
                'note' => filled($note) ? mb_substr(trim($note), 0, 255) : null,
            ]);

            foreach ($lines as $item) {
                $ticket->items()->create([
                    'order_item_id' => $item->id,
                    'name' => $item->name,
                    'quantity' => $item->unsentQuantity(),
                    'notes' => $item->notes,
                ]);
                $item->update(['sent_quantity' => $item->quantity]);
            }

            SendKitchenPush::dispatchAfterResponse($ticket->id, SendKitchenPush::NEW);

            return $ticket;
        });
    }

    /** Nombre d'articles « cuisine » pas encore envoyés. */
    public function pendingCount(Order $order): float
    {
        return (float) $order->items()->with('product.category')->get()
            ->filter(fn ($item) => $item->product?->category?->sends_to_kitchen)
            ->sum(fn ($item) => $item->unsentQuantity());
    }

    /** La cuisine valide le bon : il passe en préparation. */
    public function accept(KitchenTicket $ticket, User $by): KitchenTicket
    {
        return $this->move($ticket, [KitchenStatus::Pending], KitchenStatus::Preparing, $by, ['accepted_at' => now()]);
    }

    /** Le bon est prêt : le serveur ou la serveuse est prévenu·e. */
    public function ready(KitchenTicket $ticket, User $by): KitchenTicket
    {
        $extra = ['ready_at' => now()];
        if (! $ticket->accepted_at) {
            $extra['accepted_at'] = now();
        }

        $this->move($ticket, [KitchenStatus::Pending, KitchenStatus::Preparing], KitchenStatus::Ready, $by, $extra);
        SendKitchenPush::dispatchAfterResponse($ticket->id, SendKitchenPush::READY);

        return $ticket;
    }

    /** Le plat a été servi ou remis au client. */
    public function served(KitchenTicket $ticket, User $by): KitchenTicket
    {
        return $this->move($ticket, [KitchenStatus::Ready], KitchenStatus::Served, $by, ['served_at' => now()], keepHandler: true);
    }

    /** La cuisine refuse le bon (rupture, erreur…) : les quantités redeviennent « à envoyer ». */
    public function reject(KitchenTicket $ticket, User $by, ?string $reason = null): KitchenTicket
    {
        return DB::transaction(function () use ($ticket, $by, $reason) {
            $this->move($ticket, [KitchenStatus::Pending, KitchenStatus::Preparing], KitchenStatus::Rejected, $by, [
                'reject_reason' => filled($reason) ? mb_substr(trim($reason), 0, 255) : null,
            ]);

            foreach ($ticket->items()->with('ticket')->get() as $line) {
                $item = $line->order_item_id ? $ticket->order->items()->find($line->order_item_id) : null;
                $item?->update(['sent_quantity' => max(0, (float) $item->sent_quantity - (float) $line->quantity)]);
            }

            SendKitchenPush::dispatchAfterResponse($ticket->id, SendKitchenPush::REJECTED);

            return $ticket;
        });
    }

    /** @param  list<KitchenStatus>  $from */
    private function move(KitchenTicket $ticket, array $from, KitchenStatus $to, User $by, array $extra = [], bool $keepHandler = false): KitchenTicket
    {
        if (! in_array($ticket->status, $from, true)) {
            throw ValidationException::withMessages([
                'ticket' => 'Ce bon est déjà « '.mb_strtolower($ticket->status->shortLabel()).' ».',
            ]);
        }

        $ticket->update(['status' => $to] + $extra + ($keepHandler ? [] : ['handled_by' => $by->id]));

        return $ticket;
    }
}
