<?php

namespace Database\Factories;

use App\Enums\InscriptionEventType;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InscriptionEvent>
 */
class InscriptionEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory(),
            'type' => InscriptionEventType::CambioDeEstado,
            'message' => fake()->sentence(),
        ];
    }
}
