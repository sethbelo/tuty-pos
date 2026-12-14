<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case MobileMoney = 'mobile_money';
    case Cheque = 'cheque';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::Card => 'Carte bancaire',
            self::MobileMoney => 'Mobile Money',
            self::Cheque => 'Chèque',
            self::Transfer => 'Virement',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'banknotes',
            self::Card => 'papi-card',
            self::MobileMoney => 'device-phone-mobile',
            self::Cheque => 'papi-paper',
            self::Transfer => 'papi-arrow-right-up',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $m) => [$m->value => $m->label()])->all();
    }
}
