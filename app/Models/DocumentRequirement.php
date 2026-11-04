<?php

namespace App\Models;

use App\Enums\DocumentAppliesTo;
use App\Enums\DocumentStage;
use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use Database\Factories\DocumentRequirementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Qué documento se pide a quién y en qué etapa. Es fijo por beca (no cambia de año en año).
 */
class DocumentRequirement extends Model
{
    /** @use HasFactory<DocumentRequirementFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'scholarship_id',
        'document_type_id',
        'subject',
        'is_required',
        'stage',
        'step',
        'applies_to',
        'help_text',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'subject' => DocumentSubject::class,
            'stage' => DocumentStage::class,
            'step' => FormStep::class,
            'applies_to' => DocumentAppliesTo::class,
            'is_required' => 'boolean',
        ];
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }
}
