<?php

namespace App\Models;

use App\Enums\DocumentStage;
use App\Enums\DocumentStatus;
use App\Enums\DocumentSubject;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Archivo subido. Al reemplazarlo o sacarlo se borran el registro y el archivo (ver DocumentosService),
 * para no llenar el servidor. Conserva SoftDeletes por si más adelante hace falta.
 */
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'document_type_id',
        'person_id',
        'inscription_id',
        'stage',
        'subject',
        'disk',
        'path',
        'original_name',
        'mime',
        'size_kb',
        'uploaded_by',
    ];

    /** Misma default que la base, para que el modelo recién creado ya tenga estado. */
    protected $attributes = [
        'status' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'stage' => DocumentStage::class,
            'subject' => DocumentSubject::class,
            'status' => DocumentStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    /**
     * De quién es el documento (alumno, madre, hijo…).
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function inscription(): BelongsTo
    {
        return $this->belongsTo(Inscription::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
