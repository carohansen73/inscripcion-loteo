<?php

namespace Database\Factories;

use App\Models\Convocatoria;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Convocatoria>
 */
class ConvocatoriaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Mi Lote – Mi Casa',
            'apertura' => now()->subDays(5),
            'cierre' => now()->addDays(25),
        ];
    }

    public function cerrada(): static
    {
        return $this->state(fn () => ['apertura' => now()->subDays(30), 'cierre' => now()->subDay()]);
    }
}
