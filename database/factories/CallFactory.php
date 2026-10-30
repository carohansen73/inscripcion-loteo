<?php

namespace Database\Factories;

use App\Models\Call;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Call>
 */
class CallFactory extends Factory
{
    /**
     * Por defecto, una convocatoria abierta ahora.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2030, 2099);

        return [
            'year' => $year,
            'name' => "Becas Municipales {$year}",
            'opens_at' => now()->subWeek(),
            'closes_at' => now()->addMonth(),
        ];
    }

    /**
     * Seguimiento de mitad de año abierto ahora.
     */
    public function followUpOpen(): static
    {
        return $this->state(fn () => [
            'follow_up_opens_at' => now()->subDay(),
            'follow_up_closes_at' => now()->addWeek(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'opens_at' => now()->subMonths(3),
            'closes_at' => now()->subMonth(),
        ]);
    }

    public function notOpenYet(): static
    {
        return $this->state(fn () => [
            'opens_at' => now()->addWeek(),
            'closes_at' => now()->addMonths(2),
        ]);
    }
}
