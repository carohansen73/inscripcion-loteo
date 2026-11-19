<?php

namespace App\Services;

use App\Enums\FamilySlot;
use App\Enums\HouseholdRelationship;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Madre y padre del alumno, o tutora y tutor (los hijos están en HijosService). Una tutora o un tutor se carga
 * como "madre o tutora" o "padre o tutor": no hay un vínculo aparte, así los datos sirven para las dos becas.
 *
 * Cada uno son dos filas:
 *  - en `people`: sus datos fijos (DNI, CUIL, nombre, domicilio...). La persona se busca por DNI,
 *    así que un mismo progenitor se comparte entre hermanos;
 *  - en `household_members`: el vínculo con ESTA inscripción, más lo que se declara cada año
 *    (ocupación e ingresos) y si está ausente.
 *
 * El formulario tiene "casilleros" (`FamilySlot`): Estudio, uno para la madre y otro para el padre; Transporte,
 * uno solo (`Progenitor`) donde el alumno menor elige si carga a su madre o a su padre. Se guarda con el vínculo
 * elegido: si primero se inscribe en Transporte y carga a su madre, esos mismos datos aparecen en el paso
 * "Madre" cuando suma Estudio.
 *
 * Dónde tocar:
 *  - Qué datos se piden y cómo se validan: FamilyMemberRequest.
 *  - Qué se guarda y las reglas de personas compartidas: este archivo.
 *  - Qué devuelve la API: FamilyMemberResource.
 *  - Qué casilleros pide cada beca: ScholarshipType::casillerosAPedir.
 */
class FamiliaService
{
    /** Datos que van a `people`. El resto de lo que llega va a `household_members`. */
    private const DATOS_DE_PERSONA = [
        'cuil', 'first_name', 'last_name', 'birth_date', 'sex', 'phone', 'email',
        'street', 'street_number', 'floor', 'apartment', 'city', 'postal_code',
    ];

    public function __construct(
        private readonly InscriptionService $inscripciones,
        private readonly IdentificacionDePersonasService $identificacion,
    ) {}

    /**
     * Los casilleros que hay que completar en esta inscripción, según la beca que rige y la edad del alumno.
     *
     * @return list<FamilySlot>
     */
    public function casillerosAPedir(Inscription $inscripcion, bool $todasLasPedidas = false): array
    {
        $tipo = $this->inscripciones->tipoQueRige($inscripcion, $todasLasPedidas);

        return $tipo?->casillerosAPedir($inscripcion->applicant->isMinor()) ?? [];
    }

    /**
     * Lo que el alumno ya cargó en ese casillero (null si todavía no cargó nada).
     *
     * Madre y padre son casilleros fijos. El de Transporte (`Progenitor`) es UNA sola persona que puede ser
     * la madre o el padre, así que se busca entre los dos vínculos (primero la madre).
     */
    public function obtener(Inscription $inscripcion, FamilySlot $casillero): ?HouseholdMember
    {
        return $this->losDelCasillero($inscripcion, $casillero)
            ->sortBy(fn (HouseholdMember $miembro) => array_search($miembro->relationship, $casillero->vinculosPosibles(), true))
            ->first();
    }

    /**
     * Deja guardado el familiar de ese casillero. Si está ausente se guarda solo el motivo.
     *
     * En el casillero de Transporte, `$datos['relationship']` dice si es la madre o el padre.
     *
     * @param  array<string, mixed>  $datos  Ya validado por FamilyMemberRequest
     */
    public function guardar(Inscription $inscripcion, FamilySlot $casillero, array $datos): HouseholdMember
    {
        return DB::transaction(function () use ($inscripcion, $casillero, $datos) {
            $vinculo = $casillero->vinculoFijo() ?? HouseholdRelationship::from($datos['relationship']);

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
                    // Ocupación e ingresos los pide solo Estudio: si esta carga no los trae (por ejemplo, se completa
                    // Transporte con Estudio ya enviada), se conservan los que ya estaban.
                    'occupation' => array_key_exists('occupation', $datos) ? $datos['occupation'] : $miembro->occupation,
                    'declared_income' => array_key_exists('declared_income', $datos) ? $datos['declared_income'] : $miembro->declared_income,
                ]);
            }

            $miembro->save();

            return $miembro->load('person');
        });
    }

    /**
     * Carga a la madre o al padre con los pocos datos que pide la cuenta de cobro (DNI, CUIL, nombre y apellido):
     * el caso de un alumno mayor de Transporte que quiere cobrar en la cuenta de su madre y no la había cargado.
     * Queda vinculada como madre o padre, igual que si la hubiera cargado en el formulario. El resto de sus datos
     * (domicilio, nacimiento) no se piden: Transporte no los necesita.
     *
     * Solo para un vínculo que todavía no tiene fila en esta inscripción.
     *
     * @param  array<string, mixed>  $datos  `document_number`, `cuil`, `first_name`, `last_name` y `birth_date`, ya validados
     * @param  bool  $porAdministracion  la carga un administrador en nombre del alumno (no se exige que la fecha coincida)
     */
    public function cargarComoTitular(Inscription $inscripcion, HouseholdRelationship $vinculo, array $datos, bool $porAdministracion = false): HouseholdMember
    {
        return DB::transaction(function () use ($inscripcion, $vinculo, $datos, $porAdministracion) {
            $persona = $this->personaPara($inscripcion, $datos, $porAdministracion);

            return HouseholdMember::create([
                'inscription_id' => $inscripcion->id,
                'person_id' => $persona->id,
                'relationship' => $vinculo,
                'is_absent' => false,
            ])->load('person');
        });
    }

    /**
     * La fila de `household_members` que se va a completar.
     *
     * Si ya hay una con ese vínculo, se usa esa. En el casillero de Transporte, si el alumno había cargado
     * a su persona con el otro vínculo (por ejemplo "madre" y ahora dice "padre"), se le cambia el vínculo a
     * esa misma fila, pero solo si es la única: nunca se pisan una madre y un padre ya cargados (por ejemplo
     * de Estudio).
     */
    private function miembroParaGuardar(Inscription $inscripcion, FamilySlot $casillero, HouseholdRelationship $vinculo): HouseholdMember
    {
        $conEseVinculo = $inscripcion->householdMembers()->where('relationship', $vinculo)->first();

        if ($conEseVinculo !== null) {
            return $conEseVinculo;
        }

        if ($casillero === FamilySlot::Progenitor) {
            $cargados = $this->losDelCasillero($inscripcion, $casillero);

            if ($cargados->count() === 1) {
                return $cargados->first()->fill(['relationship' => $vinculo]);
            }
        }

        return new HouseholdMember(['inscription_id' => $inscripcion->id, 'relationship' => $vinculo]);
    }

    /**
     * Los familiares ya cargados que corresponden a ese casillero (uno solo en madre y padre; en Transporte,
     * la madre y/o el padre).
     *
     * @return Collection<int, HouseholdMember>
     */
    private function losDelCasillero(Inscription $inscripcion, FamilySlot $casillero): Collection
    {
        return $inscripcion->householdMembers()
            ->whereIn('relationship', $casillero->vinculosPosibles())
            ->with('person')
            ->get();
    }

    /**
     * La persona con ese DNI: se crea si no existe. Si ya existe (porque la cargó un hermano, por
     * ejemplo) se enlaza a la misma, pero solo si quien la carga demuestra que la conoce: el CUIL y la fecha de
     * nacimiento tienen que coincidir (`IdentificacionDePersonasService`).
     *
     * Los datos se actualizan con lo que se envió, salvo que la persona tenga cuenta propia en el
     * sistema: sus datos son suyos y no los cambia nadie desde otra inscripción (y tampoco se le muestran, ver
     * `FamilyMemberResource`).
     *
     * @param  array<string, mixed>  $datos
     */
    private function personaPara(Inscription $inscripcion, array $datos, bool $porAdministracion = false): Person
    {
        $datosDePersona = Arr::only($datos, self::DATOS_DE_PERSONA);

        // Si la persona ya existe, quien la carga tiene que demostrar que la conoce (CUIL y fecha de nacimiento).
        $persona = $this->identificacion->buscar(
            $inscripcion,
            $datos['document_number'],
            $datos['cuil'] ?? null,
            $datos['birth_date'] ?? null,
            'document_number',
            'el DNI, el CUIL y la fecha de nacimiento',
            exigirFecha: ! $porAdministracion,
        );

        if ($persona === null) {
            return Person::create([
                'document_type' => UserRegistrationService::DOCUMENT_TYPE,
                'document_number' => $datos['document_number'],
                ...$datosDePersona,
            ]);
        }

        if ($persona->trashed()) {
            $persona->restore();
        }

        if ($persona->user_id === null) {
            // La fecha de nacimiento que figura no se pisa nunca (es con lo que se comprueba quién es); solo se completa si faltaba.
            $persona->update($persona->birth_date === null ? $datosDePersona : Arr::except($datosDePersona, ['birth_date']));
        }

        return $persona;
    }
}
