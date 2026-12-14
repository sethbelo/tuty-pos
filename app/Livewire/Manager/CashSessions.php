<?php

namespace App\Livewire\Manager;

use App\Models\CashSession;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Clôtures de caisse')]
class CashSessions extends Component
{
    use WithPagination;

    public function render()
    {
        return view('livewire.manager.cash-sessions', [
            'sessions' => CashSession::with('user')->withCount('payments')->withSum('payments', 'amount')->latest('opened_at')->paginate(25),
        ]);
    }
}
