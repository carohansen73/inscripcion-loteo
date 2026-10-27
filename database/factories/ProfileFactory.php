<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * Define the model's default state (perfil de alumno).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'cuil' => fake()->unique()->numerify('2#########'),
            'name' => fake()->firstName(),
            'lastname' => fake()->lastName(),
            'phone' => fake()->numerify('2983######'),
            'birthday' => fake()->date(max: '-16 years'),
            'city' => 'Tres Arroyos',
            'profile_type' => 'student',
        ];
    }

    /**
     * Familiar: no tiene usuario y se identifica por su propio DNI.
     */
    public function parent(): static
    {
        return $this->state(fn () => [
            'user_id' => null,
            'dni' => fake()->unique()->numerify('########'),
            'profile_type' => 'parent',
        ]);
    }
}
