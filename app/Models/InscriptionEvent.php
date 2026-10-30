<?php

namespace App\Models;

use App\Enums\InscriptionEventType;
use Database\Factories\InscriptionEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de una inscripción. Solo tiene fecha de creación: los eventos no se modifican.
 */
class InscriptionEvent extends Model
{
    /** @use HasFactory<InscriptionEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [
        'inscription_id',
        'inscription_scholarship_id',
        'type',
        'from_value',
        'to_value',
        'message',
        'visible_to_applicant',
        'actor_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => InscriptionEventType::class,
            'visible_to_applicant' => 'boolean',
        ];
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    public function inscriptionScholarship(): BelongsTo
    {
        return $this->belongsTo(InscriptionScholarship::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
