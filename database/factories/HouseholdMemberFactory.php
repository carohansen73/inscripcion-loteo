<?php

namespace Database\Factories;

use App\Enums\AbsenceReason;
use App\Enums\HouseholdRelationship;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HouseholdMember>
 */
class HouseholdMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inscription_id' => Inscription::factory(),
            'person_id' => Person::factory(),
            'relationship' => HouseholdRelationship::Madre,
        ];
    }

    /**
     * Madre o padre ausente: no tiene persona asociada.
     */
    public function absent(AbsenceReason $reason = AbsenceReason::Fallecido): static
    {
        return $this->state(fn () => [
            'person_id' => null,
            'is_absent' => true,
            'absence_reason' => $reason,
        ]);
    }
}
