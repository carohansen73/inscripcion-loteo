<?php

namespace Database\Factories;

use App\Models\Person;
use App\Rules\Cuil;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_type' => 'DNI',
            'document_number' => fake()->unique()->numerify('########'),
        ];
    }

    /**
     * Persona con todos los datos fijos cargados.
     */
    public function complete(): static
    {
        return $this->state(fn (array $attributes) => [
            'cuil' => Cuil::generate($attributes['document_number']),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => fake()->dateTimeBetween('-30 years', '-17 years')->format('Y-m-d'),
            'sex' => fake()->randomElement(['F', 'M']),
            'marital_status' => 'soltero',
            'phone' => fake()->numerify('2983######'),
            'street' => fake()->streetName(),
            'street_number' => fake()->buildingNumber(),
            'city' => 'Tres Arroyos',
            'postal_code' => '7500',
        ]);
    }
}
