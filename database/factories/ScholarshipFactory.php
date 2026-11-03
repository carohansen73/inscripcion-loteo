<?php

namespace Database\Factories;

use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scholarship>
 */
class ScholarshipFactory extends Factory
{
    /**
     * Por defecto una beca cualquiera con código único; `study()` y `transport()` dan las reales.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('beca-????-###'),
            'name' => fake()->unique()->words(3, true),
            'is_active' => true,
        ];
    }

    public function study(): static
    {
        return $this->state(fn () => [
            'code' => 'study',
            'name' => 'Beca de Estudio',
            'sort' => 1,
        ]);
    }

    public function transport(): static
    {
        return $this->state(fn () => [
            'code' => 'transport',
            'name' => 'Beca de Transporte',
            'sort' => 2,
        ]);
    }
}
