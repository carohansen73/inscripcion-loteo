<?php

namespace App\Models;

use App\Enums\ScholarshipType;
use Database\Factories\ScholarshipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo de becas (`study` y `transport`). Las reglas de cada una van en código, no acá.
 */
class Scholarship extends Model
{
    /** @use HasFactory<ScholarshipFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function type(): ScholarshipType
    {
        return ScholarshipType::fromScholarship($this);
    }

    public function documentRequirements(): HasMany
    {
        return $this->hasMany(DocumentRequirement::class);
    }

    public function inscriptionScholarships(): HasMany
    {
        return $this->hasMany(InscriptionScholarship::class);
    }
}
