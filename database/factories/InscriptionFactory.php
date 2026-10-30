<?php

namespace Database\Factories;

use App\Models\Call;
use App\Models\Inscription;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inscription>
 */
class InscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'call_id' => Call::factory(),
            'applicant_person_id' => Person::factory(),
        ];
    }
}
