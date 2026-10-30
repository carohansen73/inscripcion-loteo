<?php

namespace Database\Factories;

use App\Enums\ScholarshipStatus;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InscriptionScholarship>
 */
class InscriptionScholarshipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory(),
            'scholarship_id' => Scholarship::factory(),
        ];
    }

    public function withStatus(ScholarshipStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
