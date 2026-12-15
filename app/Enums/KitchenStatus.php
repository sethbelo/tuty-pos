<?php

namespace App\Enums;

/**
 * Étapes d'un bon de cuisine. Le code couleur est le même partout :
 * caisse, écran serveur et écran cuisine.
 */
enum KitchenStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Served = 'served';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente de validation',
            self::Preparing => 'En préparation',
            self::Ready => 'Prête à servir',
            self::Served => 'Servie',
            self::Rejected => 'Refusée',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Pending => 'À valider',
            self::Preparing => 'En préparation',
            self::Ready => 'Prête',
            self::Served => 'Servie',
            self::Rejected => 'Refusée',
        };
    }

    /** Couleur Tailwind / Flux du statut. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Preparing => 'sky',
            self::Ready => 'emerald',
            self::Served => 'zinc',
            self::Rejected => 'red',
        };
    }

    /** Pastille (classes complètes, lues par Tailwind). */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-200',
            self::Preparing => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-200',
            self::Ready => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-200',
            self::Served => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300',
            self::Rejected => 'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-200',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-500',
            self::Preparing => 'bg-sky-500',
            self::Ready => 'bg-emerald-500',
            self::Served => 'bg-zinc-400',
            self::Rejected => 'bg-red-500',
        };
    }

    /** Fond léger de la carte du bon. */
    public function cardClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 dark:bg-amber-500/10',
            self::Preparing => 'bg-sky-50 dark:bg-sky-500/10',
            self::Ready => 'bg-emerald-50 dark:bg-emerald-500/10',
            self::Served => 'bg-white dark:bg-zinc-900',
            self::Rejected => 'bg-red-50 dark:bg-red-500/10',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'papi-clock',
            self::Preparing => 'papi-cutlery',
            self::Ready => 'papi-check',
            self::Served => 'papi-check',
            self::Rejected => 'papi-cross',
        };
    }

    /** Statuts encore « vivants » côté cuisine. */
    public static function active(): array
    {
        return [self::Pending, self::Preparing, self::Ready];
    }
}
