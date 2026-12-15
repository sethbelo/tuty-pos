<?php

namespace App\Support;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

/**
 * Menu principal de l'application, partagé par le menu latéral,
 * la barre supérieure et la recherche globale.
 */
class Navigation
{
    /**
     * @return array<string, list<array{0: string, 1: string, 2: string, 3: list<string>}>>
     *                                                                                      Groupe => [icône, route, libellé, routes actives]
     */
    public static function for(User $user): array
    {
        $nav = [
            'Caisse' => [
                ['papi-cutlery', 'pos', 'Prise de commande', ['pos']],
                ['papi-tasks', 'pos.orders', 'Commandes du jour', ['pos.orders']],
                ['papi-piggy-bank', 'pos.session', 'Session de caisse', ['pos.session']],
            ],
            'Service' => array_values(array_filter([
                $user->canUseWaiterScreen() ? ['papi-chair', 'service.waiter', 'Écran serveurs', ['service.waiter']] : null,
                $user->canUseKitchenScreen() ? ['papi-cutlery', 'service.kitchen', 'Écran cuisine', ['service.kitchen']] : null,
            ])),
        ];

        if ($user->hasRole(Role::Manager)) {
            $nav['Gestion'] = array_values(array_filter([
                ['papi-pie', 'manager.dashboard', 'Tableau de bord', ['manager.dashboard']],
                ['papi-list', 'manager.sales', 'Ventes', ['manager.sales', 'manager.orders.*']],
                ['papi-card', 'manager.payments', 'Paiements', ['manager.payments']],
                ['papi-archive', 'manager.inventory', 'Inventaire & stock', ['manager.inventory']],
                ['papi-arrow-right-down', 'manager.movements', 'Mouvements de stock', ['manager.movements']],
                ['papi-tag', 'manager.categories', 'Catégories', ['manager.categories']],
                $user->hasPermission(Permission::FloorManage) ? ['papi-chair', 'manager.floor', 'Zones & tables', ['manager.floor']] : null,
                $user->hasPermission(Permission::StaffManage) ? ['papi-users', 'manager.staff', 'Personnel', ['manager.staff']] : null,
                ['papi-lock', 'manager.cash-sessions', 'Clôtures de caisse', ['manager.cash-sessions']],
                $user->hasPermission(Permission::ReportsView) ? ['papi-paper', 'manager.reports', 'Rapports', ['manager.reports']] : null,
            ]));
        }

        $nav['Réglages'] = [
            ['papi-gears', 'settings', 'Paramètres', ['settings']],
        ];

        return array_filter($nav);
    }

    /** Titre de la page courante, d'après le menu (repli : null). */
    public static function current(User $user): ?array
    {
        foreach (self::for($user) as $group => $items) {
            foreach ($items as [$icon, $route, $label, $active]) {
                if (request()->routeIs(...$active)) {
                    return ['group' => $group, 'label' => $label, 'icon' => $icon];
                }
            }
        }

        return null;
    }
}
