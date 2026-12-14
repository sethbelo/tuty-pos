<?php

namespace App\Livewire\Pos;

use App\Enums\PaymentMethod;
use App\Models\CashSession;
use App\Services\OrderService;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Session de caisse')]
class CashRegister extends Component
{
    public string $openingFloat = '0';

    public ?string $countedCash = null;

    public ?string $notes = null;

    #[Computed]
    public function session(): ?CashSession
    {
        return auth()->user()->openCashSession();
    }

    #[Computed]
    public function history()
    {
        return CashSession::where('user_id', auth()->id())->whereNotNull('closed_at')->latest('closed_at')->limit(10)->get();
    }

    public function open(OrderService $orders): void
    {
        $this->validate(['openingFloat' => ['required', 'numeric', 'min:0']], [], ['openingFloat' => 'fond de caisse']);
        $orders->openCashSession(auth()->user(), (float) $this->openingFloat);
        unset($this->session);
        Flux::toast('Caisse ouverte. Bonnes ventes !', variant: 'success');
    }

    public function close(OrderService $orders)
    {
        $this->validate([
            'countedCash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['countedCash' => 'espèces comptées']);

        $session = $orders->closeCashSession($this->session, (float) $this->countedCash, $this->notes);
        $this->reset('countedCash', 'notes');
        unset($this->session, $this->history);
        Flux::toast('Caisse clôturée.', variant: 'success');

        return $this->redirect(route('print.cash-session', ['cashSession' => $session, 'auto' => 1]));
    }

    public function render()
    {
        $session = $this->session;

        return view('livewire.pos.cash-register', [
            'totals' => $session ? $session->totalsByMethod() : [],
            'expected' => $session ? $session->computeExpectedCash() : 0,
            'ordersCount' => $session ? $session->payments()->distinct('order_id')->count('order_id') : 0,
            'methods' => PaymentMethod::cases(),
        ]);
    }
}
