<?php

namespace App\Livewire\Manager;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Rapports')]
class Reports extends Component
{
    public string $from = '';
    public string $to = '';
    public string $format = 'a4';

    public function mount(): void
    {
        $this->authorize('reports.view');
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function preset(string $preset): void
    {
        [$from, $to] = match ($preset) {
            'today' => [now(), now()],
            'week' => [now()->startOfWeek(), now()],
            'month' => [now()->startOfMonth(), now()],
            'quarter' => [now()->firstOfQuarter(), now()],
            'year' => [now()->startOfYear(), now()],
            default => [now(), now()],
        };
        $this->from = $from->toDateString();
        $this->to = $to->toDateString();
    }

    public function render()
    {
        $p = ['from' => $this->from, 'to' => $this->to, 'format' => $this->format];

        return view('livewire.manager.reports', [
            'reports' => [
                ['icon' => 'papi-pie', 'title' => 'Statistiques de ventes', 'text' => 'Synthèse, ventes par jour, trimestres, moyens de paiement, top produits, ventes par caissier.', 'url' => route('print.stats', $p)],
                ['icon' => 'papi-list', 'title' => 'Journal des ventes', 'text' => 'Liste des commandes de la période avec statut et règlement.', 'url' => route('print.sales', $p)],
                ['icon' => 'papi-card', 'title' => 'Journal des paiements', 'text' => 'Encaissements détaillés et totaux par moyen de paiement.', 'url' => route('print.payments', $p)],
                ['icon' => 'papi-alert-triangle', 'title' => 'Commandes impayées', 'text' => 'Commandes impayées ou partiellement payées.', 'url' => route('print.sales', $p + ['payment' => 'unpaid'])],
                ['icon' => 'papi-archive', 'title' => 'État du stock', 'text' => 'Inventaire valorisé à date (quantités, coûts, alertes).', 'url' => route('print.inventory', ['format' => $this->format])],
                ['icon' => 'papi-check-circle', 'title' => 'Fiche de comptage', 'text' => 'Feuille vierge pour l\'inventaire physique.', 'url' => route('print.inventory', ['format' => $this->format, 'sheet' => 1])],
                ['icon' => 'papi-arrow-right-down', 'title' => 'Mouvements de stock', 'text' => 'Entrées, sorties, ventes et ajustements de la période.', 'url' => route('print.movements', $p)],
            ],
        ]);
    }
}
