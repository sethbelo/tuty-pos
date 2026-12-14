<?php

namespace App\Enums;

/**
 * Rôles d'un établissement. Le niveau définit la priorité :
 * un rôle de niveau supérieur hérite de tous les droits des rôles inférieurs.
 */
enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Cashier = 'cashier';

    public function level(): int
    {
        return match ($this) {
            self::Admin => 3,
            self::Manager => 2,
            self::Cashier => 1,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Manager => 'Gérant',
            self::Cashier => 'Caissier·ère',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'orange',
            self::Manager => 'sky',
            self::Cashier => 'emerald',
        };
    }

    public function atLeast(self $role): bool
    {
        return $this->level() >= $role->level();
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
