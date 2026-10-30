<?php

namespace Database\Factories;

use App\Models\PaymentAccount;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAccount>
 */
class PaymentAccountFactory extends Factory
{
    /**
     * El CBU de ejemplo tiene el formato (22 dígitos, empieza con 014) pero no es un CBU real.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'person_id' => Person::factory(),
            'cbu' => '014'.fake()->numerify('###################'),
        ];
    }
}
