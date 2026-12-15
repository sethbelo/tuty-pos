<?php

namespace App\Enums;

/** Type d'affectation à une zone de la salle. */
enum AssignmentKind: string
{
    case Waiter = 'waiter';
    case Contractor = 'contractor';

    public function label(): string
    {
        return match ($this) {
            self::Waiter => 'Serveur·se',
            self::Contractor => 'Prestataire',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiter => 'sky',
            self::Contractor => 'violet',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Waiter => 'papi-user',
            self::Contractor => 'papi-pillar',
        };
    }
}
