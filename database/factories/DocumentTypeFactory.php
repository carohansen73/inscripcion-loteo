<?php

namespace Database\Factories;

use App\Enums\DocumentOwner;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('doc-????-###'),
            'name' => fake()->unique()->words(3, true),
            'owner' => DocumentOwner::Persona,
        ];
    }

    public function ofInscription(): static
    {
        return $this->state(fn () => ['owner' => DocumentOwner::Inscripcion]);
    }
}
