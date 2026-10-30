<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'document_type_id' => DocumentType::factory(),
            'person_id' => Person::factory(),
            'disk' => 'local',
            'path' => 'documents/'.Str::uuid().'.pdf',
            'original_name' => 'documento.pdf',
            'mime' => 'application/pdf',
            'size_kb' => 120,
        ];
    }
}
