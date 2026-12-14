<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'En cours',
            self::Closed => 'Clôturée',
            self::Cancelled => 'Annulée',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'sky',
            self::Closed => 'zinc',
            self::Cancelled => 'red',
        };
    }
}
