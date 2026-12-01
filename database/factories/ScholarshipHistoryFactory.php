<?php

namespace Database\Factories;

use App\Enums\ScholarshipType;
use App\Models\ScholarshipHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipHistory>
 */
class ScholarshipHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_number' => fake()->unique()->numerify('########'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'year' => 2024,
            'type' => ScholarshipType::Estudio,
            'career' => 'Abogacía',
            'career_year' => '2',
            'institution' => 'Universidad Nacional del Sur',
            'establishment_city' => 'Bahía Blanca',
        ];
    }
}
