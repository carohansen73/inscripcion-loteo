<?php

namespace App\Models;

use App\Enums\ScholarshipStatus;
use Database\Factories\InscriptionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Inscripción de un alumno en una convocatoria (lo común a las dos becas). No tiene estado propio:
 * el estado está en cada beca pedida (`InscriptionScholarship`).
 */
class Inscription extends Model
{
    /** @use HasFactory<InscriptionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Solo lo que completa el alumno. Referencia, cuenta, asignación y envío los fijan los servicios.
     *
     * @var list<string>
     */
    protected $fillable = [
        'career',
        'career_year',
        'institution_id',
        'establishment_city',
        'housing',
        'has_vehicle',
        'ticket_price',
        'occupation',
        'declared_income',
        'applicant_note',
    ];

    protected function casts(): array
    {
        return [
            'has_vehicle' => 'boolean',
            'ticket_price' => 'decimal:2',
            'declared_income' => 'decimal:2',
            'snapshot' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * Solo las inscripciones con alguna beca ya enviada (en revisión, incompleta, aprobada o rechazada):
     * es lo único que ven los administradores. Los borradores y las retiradas quedan afuera.
     *
     * @param  Builder<Inscription>  $consulta
     */
    public function scopeEnviada(Builder $consulta): void
    {
        $consulta->whereHas('scholarships', fn (Builder $becas) => $becas->whereIn(
            'status',
            array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas()),
        ));
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'applicant_person_id');
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(PaymentAccount::class);
    }

    /**
     * Administrador que la atiende (solo lo ve la administración).
     */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scholarships(): HasMany
    {
        return $this->hasMany(InscriptionScholarship::class);
    }

    public function householdMembers(): HasMany
    {
        return $this->hasMany(HouseholdMember::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(InscriptionEvent::class);
    }
}
