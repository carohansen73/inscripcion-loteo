<?php

namespace App\Models;

use App\Enums\ScholarshipStatus;
use App\Services\DecisionService;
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
            'corrected_at' => 'datetime',
        ];
    }

    /**
     * La observación de la Oficina de Becas que el alumno tiene que ver: solo mientras la beca está en una
     * decisión (incompleta, aprobada o rechazada). Si reenvió la inscripción y vuelve a estar en revisión,
     * la observación vieja ya no corresponde y no se muestra.
     */
    public function observacionVisible(): ?string
    {
        return in_array($this->status, ScholarshipStatus::decisiones(), true) && filled($this->decision_reason)
            ? $this->decision_reason
            : null;
    }

    /**
     * Lo que escribió el administrador, sin la lista de documentos rechazados que el sistema agrega sola al pedir
     * correcciones (ver `DecisionService`). Es lo que vuelve a aparecer en el formulario de la decisión.
     */
    public function comentarioDelAdministrador(): ?string
    {
        return DecisionService::sinListaDeDocumentos($this->decision_reason);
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
