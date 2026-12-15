<?php

namespace App\Enums;

/**
 * Permissions fines, accordées en plus de l'accès lié au rôle.
 * Chaque permission n'a de sens qu'à partir d'un rôle minimal (minRole) :
 * une caissière ne peut pas recevoir « gérer le stock », dont les pages sont réservées aux gérants.
 * L'administrateur possède toujours toutes les permissions.
 */
enum Permission: string
{
    case PosDiscount = 'pos.discount';
    case PosCancel = 'pos.cancel';
    case PosOnAccount = 'pos.on_account';
    case PosForeignCurrency = 'pos.foreign_currency';
    case StockManage = 'stock.manage';
    case ReportsView = 'reports.view';
    case StaffManage = 'staff.manage';
    case FloorManage = 'floor.manage';
    case ExchangeRateManage = 'exchange.manage';
    case SettingsManage = 'settings.manage';

    public function label(): string
    {
        return match ($this) {
            self::PosDiscount => 'Appliquer une remise',
            self::PosCancel => 'Annuler une commande',
            self::PosOnAccount => 'Clôturer une commande avec un solde impayé',
            self::PosForeignCurrency => 'Encaisser en devise secondaire',
            self::StockManage => 'Modifier les articles et le stock',
            self::ReportsView => 'Consulter les rapports et statistiques',
            self::StaffManage => 'Gérer le personnel',
            self::FloorManage => 'Personnaliser la salle et affecter le personnel aux zones',
            self::ExchangeRateManage => 'Modifier le taux de change',
            self::SettingsManage => 'Modifier les paramètres de l\'établissement',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::PosDiscount, self::PosCancel, self::PosOnAccount, self::PosForeignCurrency => 'Caisse',
            self::StockManage, self::ReportsView, self::StaffManage, self::FloorManage => 'Gestion',
            self::ExchangeRateManage, self::SettingsManage => 'Administration',
        };
    }

    public function minRole(): Role
    {
        return match ($this) {
            self::PosDiscount, self::PosCancel, self::PosOnAccount, self::PosForeignCurrency => Role::Cashier,
            self::StockManage, self::ReportsView, self::StaffManage, self::FloorManage, self::ExchangeRateManage => Role::Manager,
            self::SettingsManage => Role::Admin,
        };
    }

    /** Permissions accordées par défaut (comportement d'origine de TUTY POS). */
    public static function defaultsFor(Role $role): array
    {
        return match ($role) {
            Role::Admin => self::values(),
            Role::Manager => self::values(except: [self::SettingsManage]),
            Role::Cashier => self::values(only: [self::PosDiscount, self::PosCancel, self::PosOnAccount, self::PosForeignCurrency]),
            Role::Waiter, Role::Kitchen => [],
        };
    }

    /** Permissions qu'un rôle peut recevoir. */
    public static function assignableTo(Role $role): array
    {
        return array_values(array_filter(self::cases(), fn (self $p) => $role->atLeast($p->minRole())));
    }

    public static function values(array $only = [], array $except = []): array
    {
        return collect(self::cases())
            ->filter(fn (self $p) => ($only === [] || in_array($p, $only, true)) && ! in_array($p, $except, true))
            ->map(fn (self $p) => $p->value)
            ->values()
            ->all();
    }

    /** Nettoie une liste reçue d'un formulaire : valeurs connues et autorisées pour le rôle. */
    public static function sanitize(array $values, Role $role): array
    {
        $allowed = array_map(fn (self $p) => $p->value, self::assignableTo($role));

        return array_values(array_intersect($allowed, $values));
    }
}
