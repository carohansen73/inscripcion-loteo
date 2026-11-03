<?php

namespace App\Services;

use App\Enums\HouseholdRelationship;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Madre, padre y responsable del alumno (los hijos están en HijosService).
 *
 * Cada uno son dos filas:
 *  - en `people`: sus datos fijos (DNI, CUIL, nombre, domicilio...). La persona se busca por DNI,
 *    así que un mismo progenitor se comparte entre hermanos;
 *  - en `household_members`: el vínculo con ESTA inscripción, más lo que se declara cada año
 *    (ocupación e ingresos) y si está ausente.
 *
 * Dónde tocar:
 *  - Qué datos se piden y cómo se validan: FamilyMemberRequest.
 *  - Qué se guarda y las reglas de personas compartidas: este archivo.
 *  - Qué devuelve la API: FamilyMemberResource.
 *  - Qué familiares pide cada beca: ScholarshipType::vinculosAPedir.
 */
class FamiliaService
{
    /** Datos que van a `people`. El resto de lo que llega va a `household_members`. */
    private const DATOS_DE_PERSONA = [
        'cuil', 'first_name', 'last_name', 'birth_date', 'sex', 'phone', 'email',
        'street', 'street_number', 'floor', 'apartment', 'city', 'postal_code',
    ];

    /** Lo que puede ser la persona que el alumno menor de Transporte carga como su responsable. */
    public const VINCULOS_DE_UN_RESPONSABLE = [
        HouseholdRelationship::Responsable,
        HouseholdRelationship::Madre,
        HouseholdRelationship::Padre,
    ];

    public function __construct(private readonly InscriptionService $inscripciones) {}

    /**
     * Los familiares que hay que cargar en esta inscripción, según la beca que rige y la edad del alumno.
     *
     * @return list<HouseholdRelationship>
     */
    public function vinculosAPedir(Inscription $inscripcion): array
    {
        $tipo = $this->inscripciones->tipoQueRige($inscripcion);

        return $tipo?->vinculosAPedir($inscripcion->applicant->isMinor()) ?? [];
    }

    /**
     * Lo que el alumno ya cargó en ese casillero (null si todavía no cargó nada).
     *
     * Madre y padre son casilleros fijos. El de Transporte (`Responsable`) es distinto: es UNA sola
     * persona que el alumno dice si es su madre, su padre u otro responsable, así que se busca entre
     * los tres vínculos (primero el responsable, después madre y padre).
     */
    public function obtener(Inscription $inscripcion, HouseholdRelationship $casillero): ?HouseholdMember
    {
        if ($casillero !== HouseholdRelationship::Responsable) {
            return $inscripcion->householdMembers()
                ->where('relationship', $casillero)
                ->with('person')
                ->first();
        }

        $orden = array_flip(array_map(fn (HouseholdRelationship $vinculo) => $vinculo->value, self::VINCULOS_DE_UN_RESPONSABLE));

        return $this->losDelResponsable($inscripcion)
            ->sortBy(fn (HouseholdMember $miembro) => $orden[$miembro->relationship->value])
            ->first();
    }

    /**
     * Deja guardado el familiar de ese casillero. Si está ausente se guarda solo el motivo.
     *
     * En el casillero del responsable, `$datos['relationship']` dice qué es esa persona del alumno.
     *
     * @param  array<string, mixed>  $datos  Ya validado por FamilyMemberRequest
     */
    public function guardar(Inscription $inscripcion, HouseholdRelationship $casillero, array $datos): HouseholdMember
    {
        return DB::transaction(function () use ($inscripcion, $casillero, $datos) {
            $vinculo = $casillero === HouseholdRelationship::Responsable
                ? HouseholdRelationship::from($datos['relationship'])
                : $casillero;

            $miembro = $this->miembroParaGuardar($inscripcion, $casillero, $vinculo);

            if ($datos['is_absent'] ?? false) {
                // Solo se desvincula: la persona queda en `people` porque puede estar en otra inscripción.
                $miembro->fill([
                    'person_id' => null,
                    'is_absent' => true,
                    'absence_reason' => $datos['absence_reason'],
                    'occupation' => null,
                    'declared_income' => null,
                ]);
            } else {
                $persona = $this->personaPara($inscripcion, $datos);

                $miembro->fill([
                    'person_id' => $persona->id,
                    'is_absent' => false,
                    'absence_reason' => null,
                    'occupation' => $datos['occupation'] ?? null,
                    'declared_income' => $datos['declared_income'] ?? null,
                ]);
            }

            $miembro->save();

            return $miembro->load('person');
        });
    }

    /**
     * La fila de `household_members` que se va a completar.
     *
     * Si ya hay una con ese vínculo, se usa esa. En el casillero del responsable, si el alumno había
     * cargado a su persona con otro vínculo (por ejemplo "madre" y ahora dice "padre"), se le cambia
     * el vínculo a esa misma fila, pero solo si es la única: nunca se pisa a una madre y un padre
     * ya cargados (por ejemplo de Estudio).
     */
    private function miembroParaGuardar(Inscription $inscripcion, HouseholdRelationship $casillero, HouseholdRelationship $vinculo): HouseholdMember
    {
        $conEseVinculo = $inscripcion->householdMembers()->where('relationship', $vinculo)->first();

        if ($conEseVinculo !== null) {
            return $conEseVinculo;
        }

        if ($casillero === HouseholdRelationship::Responsable) {
            $cargados = $this->losDelResponsable($inscripcion);

            if ($cargados->count() === 1) {
                return $cargados->first()->fill(['relationship' => $vinculo]);
            }
        }

        return new HouseholdMember(['inscription_id' => $inscripcion->id, 'relationship' => $vinculo]);
    }

    /**
     * Los familiares ya cargados que podrían ser "el responsable" (madre, padre o responsable).
     *
     * @return Collection<int, HouseholdMember>
     */
    private function losDelResponsable(Inscription $inscripcion): Collection
    {
        return $inscripcion->householdMembers()
            ->whereIn('relationship', self::VINCULOS_DE_UN_RESPONSABLE)
            ->with('person')
            ->get();
    }

    /**
     * La persona con ese DNI: se crea si no existe. Si ya existe (porque la cargó un hermano, por
     * ejemplo) se enlaza a la misma, siempre que el CUIL coincida.
     *
     * Los datos se actualizan con lo que se envió, salvo que la persona tenga cuenta propia en el
     * sistema: sus datos son suyos y no los cambia nadie desde otra inscripción.
     *
     * @param  array<string, mixed>  $datos
     */
    private function personaPara(Inscription $inscripcion, array $datos): Person
    {
        $datosDePersona = Arr::only($datos, self::DATOS_DE_PERSONA);

        $persona = Person::withTrashed()
            ->where('document_type', UserRegistrationService::DOCUMENT_TYPE)
            ->where('document_number', $datos['document_number'])
            ->first();

        if ($persona === null) {
            return Person::create([
                'document_type' => UserRegistrationService::DOCUMENT_TYPE,
                'document_number' => $datos['document_number'],
                ...$datosDePersona,
            ]);
        }

        if ($persona->id === $inscripcion->applicant_person_id) {
            throw ValidationException::withMessages(['document_number' => 'Ese es tu propio DNI.']);
        }

        if ($persona->cuil !== null && $persona->cuil !== $datos['cuil']) {
            throw ValidationException::withMessages([
                'cuil' => 'Ya tenemos cargada a una persona con ese DNI y su CUIL es otro. Revisá los números.',
            ]);
        }

        if ($persona->trashed()) {
            $persona->restore();
        }

        if ($persona->user_id === null) {
            $persona->update($datosDePersona);
        }

        return $persona;
    }
}
