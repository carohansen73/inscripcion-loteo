<?php

namespace Database\Factories;

use App\Enums\DocumentSubject;
use App\Models\DocumentRequirement;
use App\Models\DocumentType;
use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentRequirement>
 */
class DocumentRequirementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scholarship_id' => Scholarship::factory(),
            'document_type_id' => DocumentType::factory(),
            'subject' => DocumentSubject::Alumno,
        ];
    }
}
