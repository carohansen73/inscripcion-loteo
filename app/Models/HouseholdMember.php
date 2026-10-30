<?php

namespace App\Models;

use App\Enums\AbsenceReason;
use App\Enums\HouseholdRelationship;
use Database\Factories\HouseholdMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HouseholdMember extends Model
{
    /** @use HasFactory<HouseholdMemberFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'inscription_id',
        'person_id',
        'relationship',
        'is_absent',
        'absence_reason',
        'occupation',
        'declared_income',
    ];

    protected function casts(): array
    {
        return [
            'relationship' => HouseholdRelationship::class,
            'absence_reason' => AbsenceReason::class,
            'is_absent' => 'boolean',
            'declared_income' => 'decimal:2',
        ];
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
