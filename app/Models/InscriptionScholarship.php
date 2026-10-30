<?php

namespace App\Models;

use App\Enums\ScholarshipStatus;
use Database\Factories\InscriptionScholarshipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una beca pedida en una inscripción, con su estado y su decisión. Es el único lugar donde vive el estado.
 */
class InscriptionScholarship extends Model
{
    /** @use HasFactory<InscriptionScholarshipFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'inscription_id',
        'scholarship_id',
    ];

    /** Misma default que la base, para que el modelo recién creado ya tenga estado. */
    protected $attributes = [
        'status' => 'borrador',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScholarshipStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
