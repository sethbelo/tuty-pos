<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case Return = 'return';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Entrée',
            self::Out => 'Sortie / perte',
            self::Sale => 'Vente',
            self::Adjustment => 'Ajustement inventaire',
            self::Return => 'Retour (annulation)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::In, self::Return => 'green',
            self::Out => 'red',
            self::Sale => 'sky',
            self::Adjustment => 'amber',
        };
    }
}
