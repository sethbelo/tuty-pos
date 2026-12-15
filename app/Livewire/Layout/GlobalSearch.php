<?php

namespace App\Livewire\Layout;

use App\Enums\Permission;
use App\Enums\Role;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * Recherche globale de la barre du haut : pages, onglets de paramètres,
 * articles, commandes et personnel, selon les droits de l'utilisateur.
 */
class GlobalSearch extends Component
{
    public string $query = '';

    private const LIMIT = 5;

    /** @return list<array{group: string, items: list<array{icon: string, label: string, hint: ?string, url: string}>}> */
    public function results(): array
    {
        $term = trim($this->query);
        if ($term === '') {
            return [];
        }

        $user = auth()->user();
        $groups = [
            'Pages' => $this->pages($user, $term),
            'Articles' => mb_strlen($term) >= 2 ? $this->products($user, $term) : [],
            'Commandes' => $this->orders($user, $term),
            'Personnel' => mb_strlen($term) >= 2 ? $this->staff($user, $term) : [],
        ];

        return collect($groups)
            ->filter()
            ->map(fn ($items, $group) => ['group' => $group, 'items' => $items])
            ->values()
            ->all();
    }

    private function matches(string $haystack, string $term): bool
    {
        return Str::contains(Str::ascii(Str::lower($haystack)), Str::ascii(Str::lower($term)));
    }

    private function pages(User $user, string $term): array
    {
        $pages = [];
        foreach (Navigation::for($user) as $group => $items) {
            foreach ($items as [$icon, $route, $label]) {
                if ($this->matches($label.' '.$group, $term)) {
                    $pages[] = ['icon' => $icon, 'label' => $label, 'hint' => $group, 'url' => route($route)];
                }
            }
        }
        foreach (SettingsIndex::tabsFor($user) as $key => $tab) {
            if ($this->matches($tab['label'].' '.$tab['description'].' paramètres', $term)) {
                $pages[] = ['icon' => $tab['icon'], 'label' => $tab['label'], 'hint' => 'Paramètres', 'url' => route('settings', ['onglet' => $key])];
            }
        }

        return array_slice($pages, 0, self::LIMIT + 1);
    }

    private function products(User $user, string $term): array
    {
        $canStock = $user->hasRole(Role::Manager) && $user->hasPermission(Permission::StockManage);

        return Product::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('sku', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Product $p) => [
                'icon' => 'papi-tag',
                'label' => $p->name,
                'hint' => money($p->price).($p->sku ? ' · '.$p->sku : ''),
                'url' => $canStock
                    ? route('manager.inventory', ['search' => $p->name])
                    : route('pos', ['recherche' => $p->name]),
            ])
            ->all();
    }

    private function orders(User $user, string $term): array
    {
        $number = (int) preg_replace('/\D/', '', $term);
        $byNumber = $number > 0 && preg_match('/^\s*(cmd-?)?\s*\d+\s*$/i', $term);
        $isManager = $user->hasRole(Role::Manager);

        if (! $byNumber && mb_strlen($term) < 2) {
            return [];
        }

        return Order::query()
            ->with('table')
            ->when(! $isManager, fn ($q) => $q->where('user_id', $user->id))
            ->where(fn ($q) => $byNumber
                ? $q->where('number', $number)->orWhere('number', 'like', $number.'%')
                : $q->where('customer_name', 'like', "%{$term}%"))
            ->latest('id')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Order $o) => [
                'icon' => 'papi-list',
                'label' => $o->reference().($o->customer_name ? ' · '.$o->customer_name : ''),
                'hint' => $o->status->label().' · '.money($o->total).' · '.$o->created_at->format('d/m H:i'),
                'url' => match (true) {
                    $o->isOpen() => route('pos', ['commande' => $o->id]),
                    $isManager => route('manager.orders.show', $o),
                    default => route('print.receipt', $o),
                },
            ])
            ->all();
    }

    private function staff(User $user, string $term): array
    {
        if (! $user->hasPermission(Permission::StaffManage)) {
            return [];
        }

        return User::query()
            ->where('establishment_id', $user->establishment_id)
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (User $u) => [
                'icon' => 'papi-user',
                'label' => $u->name,
                'hint' => $u->role->label().' · '.$u->email,
                'url' => route('settings', ['onglet' => 'utilisateurs']),
            ])
            ->all();
    }

    public function render()
    {
        return view('livewire.layout.global-search', ['groups' => $this->results()]);
    }
}
