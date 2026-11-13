<?php

namespace App\Models;

use App\Enums\HouseholdRelationship;
use App\Enums\ScholarshipStatus;
use Database\Factories\InscriptionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Inscripción de un alumno en una convocatoria (lo común a las dos becas). No tiene estado propio:
 * el estado está en cada beca pedida (`InscriptionScholarship`).
 */
class Inscription extends Model
{
    /** @use HasFactory<InscriptionFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Solo lo que completa el alumno. Referencia, cuenta y envío los fijan los servicios.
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

    /**
     * Inscripciones de renovación: el alumno ya tuvo una beca aprobada en otra convocatoria. Es la misma regla
     * con la que se deciden los documentos que se piden (ver `DocumentosService`).
     *
     * @param  Builder<Inscription>  $consulta
     */
    public function scopeRenovacion(Builder $consulta): void
    {
        $consulta->whereExists(fn ($anteriores) => $anteriores
            ->select(DB::raw(1))
            ->from('inscriptions as anteriores')
            ->whereColumn('anteriores.applicant_person_id', 'inscriptions.applicant_person_id')
            ->whereColumn('anteriores.call_id', '!=', 'inscriptions.call_id')
            ->whereNull('anteriores.deleted_at')
            ->whereExists(fn ($becas) => $becas
                ->select(DB::raw(1))
                ->from('inscription_scholarships as becas_anteriores')
                ->whereColumn('becas_anteriores.inscription_id', 'anteriores.id')
                ->where('becas_anteriores.status', ScholarshipStatus::Aprobada->value)));
    }

    /**
     * Inscripciones con hermanos: otra inscripción ya enviada, de la misma convocatoria, que comparte madre,
     * padre (la misma persona, que se reutiliza por DNI). Los hijos del alumno no cuentan.
     *
     * @param  Builder<Inscription>  $consulta
     */
    public function scopeConHermanos(Builder $consulta): void
    {
        $progenitores = array_map(fn (HouseholdRelationship $vinculo) => $vinculo->value, HouseholdRelationship::progenitores());
        $enviadas = array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::enviadas());

        $consulta->whereExists(fn ($propios) => $propios
            ->select(DB::raw(1))
            ->from('household_members as propios')
            ->whereColumn('propios.inscription_id', 'inscriptions.id')
            ->whereIn('propios.relationship', $progenitores)
            ->whereNotNull('propios.person_id')
            ->whereExists(fn ($ajenos) => $ajenos
                ->select(DB::raw(1))
                ->from('household_members as ajenos')
                ->join('inscriptions as otras', 'otras.id', '=', 'ajenos.inscription_id')
                ->whereColumn('ajenos.person_id', 'propios.person_id')
                ->whereColumn('ajenos.inscription_id', '!=', 'propios.inscription_id')
                ->whereIn('ajenos.relationship', $progenitores)
                ->whereColumn('otras.call_id', 'inscriptions.call_id')
                ->whereNull('otras.deleted_at')
                ->whereExists(fn ($becas) => $becas
                    ->select(DB::raw(1))
                    ->from('inscription_scholarships as becas_ajenas')
                    ->whereColumn('becas_ajenas.inscription_id', 'otras.id')
                    ->whereIn('becas_ajenas.status', $enviadas))));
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
