<?php

namespace App\Enums;

/** Forme d'une table sur le plan de salle. */
enum TableShape: string
{
    case Square = 'square';
    case Round = 'round';
    case Rectangle = 'rect';

    public function label(): string
    {
        return match ($this) {
            self::Square => 'Carrée',
            self::Round => 'Ronde',
            self::Rectangle => 'Rectangulaire',
        };
    }

    /** Classes de la tuile sur le plan. */
    public function classes(): string
    {
        return match ($this) {
            self::Square => 'aspect-square rounded-xl',
            self::Round => 'aspect-square rounded-full',
            self::Rectangle => 'col-span-2 aspect-[2/1] rounded-xl',
        };
    }
}
