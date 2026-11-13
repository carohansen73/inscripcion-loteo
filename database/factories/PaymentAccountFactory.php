<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Models\PaymentAccount;
use App\Models\Person;
use App\Rules\Cbu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentAccount>
 */
class PaymentAccountFactory extends Factory
{
    /**
     * El CBU de ejemplo es válido (prefijo 014 y dígitos verificadores) pero no es de una cuenta real.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'person_id' => Person::factory(),
            'cbu' => Cbu::generar('0140'.fake()->numerify('###'), fake()->numerify('#############')),
        ];
    }

    public function verificada(): static
    {
        return $this->state(fn () => ['status' => AccountStatus::Verificada, 'reviewed_at' => now()]);
    }

    public function rechazada(string $motivo = 'El CBU no coincide con la imagen.'): static
    {
        return $this->state(fn () => ['status' => AccountStatus::Rechazada, 'reviewed_at' => now(), 'rejection_reason' => $motivo]);
    }
}
