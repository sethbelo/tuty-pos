<?php

namespace App\Livewire\Service;

use App\Enums\KitchenStatus;
use App\Enums\Role;
use App\Models\KitchenTicket;
use App\Models\User;
use App\Services\KitchenService;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Écran cuisine : les bons arrivent « à valider », passent en préparation,
 * puis « prêts » (le serveur ou la serveuse est prévenu·e). Historique du
 * jour, ou d'une autre date, avec le nom du serveur et les durées.
 */
#[Layout('layouts.pos')]
#[Title('Cuisine')]
class Kitchen extends Component
{
    /** board | history */
    #[Url(as: 'vue', except: 'board')]
    public string $view = 'board';

    #[Url(as: 'date', except: '')]
    public string $date = '';

    #[Url(as: 'serveur', except: '')]
    public string $waiterId = '';

    public ?int $rejectingId = null;

    public string $rejectReason = '';

    /** Bons à valider, pour l'alerte sonore des nouveaux bons. */
    public array $pendingIds = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->canUseKitchenScreen(), 403, 'Écran réservé à la cuisine.');
    }

    /** Bons en cours, regroupés par étape. */
    #[Computed]
    public function board()
    {
        $tickets = KitchenTicket::with(['order.table.room', 'waiter', 'items'])
            ->whereIn('status', KitchenStatus::active())
            ->oldest('id')
            ->get();

        return [
            'pending' => $tickets->where('status', KitchenStatus::Pending)->values(),
            'preparing' => $tickets->where('status', KitchenStatus::Preparing)->values(),
            'ready' => $tickets->where('status', KitchenStatus::Ready)->values(),
        ];
    }

    #[Computed]
    public function day(): CarbonImmutable
    {
        try {
            return $this->date !== '' ? CarbonImmutable::createFromFormat('Y-m-d', $this->date)->startOfDay() : CarbonImmutable::today();
        } catch (\Throwable) {
            return CarbonImmutable::today();
        }
    }

    /** Historique d'une journée, avec le nom du serveur. */
    #[Computed]
    public function history()
    {
        return KitchenTicket::with(['order.table.room', 'waiter', 'handler', 'items'])
            ->whereDate('created_at', $this->day)
            ->when($this->waiterId !== '', fn ($q) => $q->where('waiter_id', (int) $this->waiterId))
            ->latest('id')
            ->get();
    }

    /** Synthèse de la journée affichée dans l'historique. */
    #[Computed]
    public function stats(): array
    {
        $done = $this->history->filter(fn ($t) => $t->ready_at);

        return [
            'total' => $this->history->count(),
            'served' => $this->history->where('status', KitchenStatus::Served)->count(),
            'rejected' => $this->history->where('status', KitchenStatus::Rejected)->count(),
            'avg' => $done->isNotEmpty() ? (int) round($done->avg(fn ($t) => $t->created_at->diffInMinutes($t->ready_at))) : null,
            'late' => $done->filter(fn ($t) => $t->created_at->diffInMinutes($t->ready_at) >= KitchenTicket::LATE_AFTER)->count(),
        ];
    }

    #[Computed]
    public function waiters()
    {
        return User::where('establishment_id', auth()->user()->establishment_id)
            ->whereIn('id', KitchenTicket::whereNotNull('waiter_id')->select('waiter_id'))
            ->orderBy('name')->get(['id', 'name']);
    }

    public function show(string $view): void
    {
        $this->view = $view === 'history' ? 'history' : 'board';
    }

    public function accept(int $id, KitchenService $kitchen): void
    {
        $this->run(fn () => $kitchen->accept(KitchenTicket::findOrFail($id), auth()->user()));
    }

    public function ready(int $id, KitchenService $kitchen): void
    {
        $ticket = KitchenTicket::with('waiter')->findOrFail($id);
        $this->run(fn () => $kitchen->ready($ticket, auth()->user()));
        Flux::toast($ticket->reference().' prêt : '.($ticket->waiter?->name ?? 'le service').' est prévenu·e.', variant: 'success');
    }

    public function served(int $id, KitchenService $kitchen): void
    {
        $this->run(fn () => $kitchen->served(KitchenTicket::findOrFail($id), auth()->user()));
    }

    public function startReject(int $id): void
    {
        $this->rejectingId = KitchenTicket::findOrFail($id)->id;
        $this->rejectReason = '';
        Flux::modal('reject')->show();
    }

    public function reject(KitchenService $kitchen): void
    {
        $this->validate(['rejectReason' => ['required', 'string', 'max:255']], [], ['rejectReason' => 'motif']);
        $this->run(fn () => $kitchen->reject(KitchenTicket::findOrFail($this->rejectingId), auth()->user(), $this->rejectReason));
        $this->reset('rejectingId', 'rejectReason');
        Flux::modal('reject')->close();
    }

    private function run(callable $action): void
    {
        try {
            $action();
        } catch (ValidationException $e) {
            Flux::toast(collect($e->errors())->flatten()->first(), variant: 'danger');
        }
        unset($this->board, $this->history, $this->stats);
    }

    public function render()
    {
        $this->pendingIds = $this->board['pending']->pluck('id')->all();

        return view('livewire.service.kitchen', [
            'isKitchenAccount' => auth()->user()->role === Role::Kitchen,
        ]);
    }
}
