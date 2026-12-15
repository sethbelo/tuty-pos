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
    case Waiter = 'waiter';
    case Kitchen = 'kitchen';

    public function level(): int
    {
        return match ($this) {
            self::Admin => 3,
            self::Manager => 2,
            self::Cashier => 1,
            // Rôles de service : pas d'accès à la caisse ni à la gestion.
            self::Waiter, self::Kitchen => 0,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Manager => 'Gérant',
            self::Cashier => 'Caissier·ère',
            self::Waiter => 'Serveur·se',
            self::Kitchen => 'Cuisine',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Admin => 'orange',
            self::Manager => 'sky',
            self::Cashier => 'emerald',
            self::Waiter => 'violet',
            self::Kitchen => 'rose',
        };
    }

    public function atLeast(self $role): bool
    {
        // Les rôles de service ne forment pas une hiérarchie entre eux.
        if ($role->isService()) {
            return $this === $role || $this->level() >= 1;
        }

        return $this->level() >= $role->level();
    }

    /** Serveur·se ou cuisine : se connecte avec un code PIN, sans accès à la caisse. */
    public function isService(): bool
    {
        return $this === self::Waiter || $this === self::Kitchen;
    }

    /** Rôles autorisés à recevoir un code PIN de service. */
    public function canHavePin(): bool
    {
        return in_array($this, [self::Waiter, self::Kitchen, self::Cashier], true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
