<?php

namespace App\Models;

use App\Enums\MaritalStatus;
use App\Enums\Sex;
use Database\Factories\PersonFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Datos fijos de una persona (alumno, madre, padre, hijo). Lo que se declara cada año
 * vive en la inscripción.
 */
class Person extends Model
{
    /** @use HasFactory<PersonFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'people';

    /** @var list<string> */
    protected $fillable = [
        'document_type',
        'document_number',
        'cuil',
        'first_name',
        'last_name',
        'birth_date',
        'sex',
        'marital_status',
        'phone',
        'email',
        'street',
        'street_number',
        'floor',
        'apartment',
        'city',
        'postal_code',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'sex' => Sex::class,
            'marital_status' => MaritalStatus::class,
        ];
    }

    /**
     * Busca por nombre, apellido, "nombre apellido", DNI o CUIL (cualquier parte del texto). Los % y _ que
     * escriba quien busca se toman como texto, no como comodines.
     *
     * @param  Builder<Person>  $consulta
     */
    public function scopeBuscar(Builder $consulta, string $texto): void
    {
        $patron = '%'.addcslashes($texto, '%_\\').'%';

        $consulta->where(fn (Builder $persona) => $persona
            ->where('first_name', 'like', $patron)
            ->orWhere('last_name', 'like', $patron)
            ->orWhereRaw("concat(first_name, ' ', last_name) like ?", [$patron])
            ->orWhere('document_number', 'like', $patron)
            ->orWhere('cuil', 'like', $patron));
    }

    /**
     * "Nombre Apellido", o null si todavía no los cargó.
     */
    public function getFullNameAttribute(): ?string
    {
        $name = trim("{$this->first_name} {$this->last_name}");

        return $name === '' ? null : $name;
    }

    /**
     * Domicilio en una línea ("Calle 123, piso 2, depto A, Ciudad (7500)"), o null si no cargó nada.
     */
    public function getDomicilioAttribute(): ?string
    {
        $partes = array_filter([
            trim("{$this->street} {$this->street_number}"),
            $this->floor ? "piso {$this->floor}" : null,
            $this->apartment ? "depto {$this->apartment}" : null,
            $this->city,
            $this->postal_code ? "({$this->postal_code})" : null,
        ]);

        return $partes === [] ? null : implode(', ', $partes);
    }

    /**
     * Menor de edad (config/becas.php). Sin fecha de nacimiento se considera menor
     */
    public function isMinor(): bool
    {
        return $this->birth_date === null
            || $this->birth_date->age < config('becas.majority_age');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class, 'applicant_person_id');
    }

    public function householdMemberships(): HasMany
    {
        return $this->hasMany(HouseholdMember::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function paymentAccounts(): HasMany
    {
        return $this->hasMany(PaymentAccount::class);
    }
}
