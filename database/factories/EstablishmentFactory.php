<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EstablishmentFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'currency' => 'FC',
            'currency_decimals' => 0,
            'tax_rate' => 0,
            'receipt_footer' => 'Merci de votre visite !',
            'receipt_format' => '80',
        ];
    }
}
