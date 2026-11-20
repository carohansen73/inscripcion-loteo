<?php

namespace App\Services;

use App\Enums\FamilySlot;
use App\Enums\HouseholdRelationship;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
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
 * uno solo (`Progenitor`) donde el alumno menor elige a su madre o a su padre: si ya los cargó (por Estudio) aparecen
 * sus datos; si no, los carga ahí. Se guarda con el vínculo elegido y queda anotado cuál es el de Transporte
 * (`inscription_scholarships.parent_member_id`). Si primero se inscribe en Transporte y carga a su madre, esos mismos
 * datos aparecen en el paso "Madre" cuando suma Estudio, y solo le falta lo que Estudio pide de más.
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
     * la madre o el padre: la que eligió el alumno (ver `elegidoParaTransporte`).
     */
    public function obtener(Inscription $inscripcion, FamilySlot $casillero): ?HouseholdMember
    {
        if ($casillero === FamilySlot::Progenitor) {
            return $this->elegidoParaTransporte($inscripcion);
        }

        return $this->losDelCasillero($inscripcion, $casillero)
            ->sortBy(fn (HouseholdMember $miembro) => array_search($miembro->relationship, $casillero->vinculosPosibles(), true))
            ->first();
    }

    /**
     * La madre o el padre de esta inscripción para el vínculo pedido (null si todavía no se cargó). Es lo que muestra
     * el paso de Transporte al elegir "mi madre" o "mi padre": los datos que ya cargó Estudio (o Transporte antes).
     */
    public function delVinculo(Inscription $inscripcion, HouseholdRelationship $vinculo): ?HouseholdMember
    {
        return $inscripcion->householdMembers()->where('relationship', $vinculo)->with('person')->first();
    }

    /**
     * A quiénes puede elegir el alumno en Transporte: la madre y el padre, menos quien se declaró ausente.
     *
     * @return list<HouseholdRelationship>
     */
    public function vinculosElegibles(Inscription $inscripcion): array
    {
        $ausentes = $this->losDelCasillero($inscripcion, FamilySlot::Progenitor)
            ->filter(fn (HouseholdMember $miembro) => $miembro->is_absent)
            ->pluck('relationship')
            ->all();

        return array_values(array_filter(
            FamilySlot::Progenitor->vinculosPosibles(),
            fn (HouseholdRelationship $vinculo) => ! in_array($vinculo, $ausentes, true),
        ));
    }

    /**
     * La madre o el padre que figura en la beca de Transporte: el que eligió el alumno si sigue presente; si no eligió
     * y hay una sola persona cargada y presente, esa; si no, null. Quien está ausente no se puede elegir.
     */
    public function elegidoParaTransporte(Inscription $inscripcion): ?HouseholdMember
    {
        $presentes = $this->losDelCasillero($inscripcion, FamilySlot::Progenitor)
            ->filter(fn (HouseholdMember $miembro) => ! $miembro->is_absent && $miembro->person_id !== null);

        $idElegido = InscriptionScholarship::where('inscription_id', $inscripcion->id)
            ->whereHas('scholarship', fn ($beca) => $beca->where('code', 'transport'))
            ->value('parent_member_id');

        return $presentes->firstWhere('id', $idElegido) ?? ($presentes->count() === 1 ? $presentes->first() : null);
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

            $miembro = $this->miembroParaGuardar($inscripcion, $vinculo);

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

            if ($casillero === FamilySlot::Progenitor) {
                $this->elegirParaTransporte($inscripcion, $miembro);
            }

            return $miembro->load('person');
        });
    }

    /** Deja anotado que la beca de Transporte va con esa madre o ese padre. */
    private function elegirParaTransporte(Inscription $inscripcion, HouseholdMember $miembro): void
    {
        InscriptionScholarship::where('inscription_id', $inscripcion->id)
            ->whereHas('scholarship', fn ($beca) => $beca->where('code', 'transport'))
            ->update(['parent_member_id' => $miembro->is_absent ? null : $miembro->id]);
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
     * La fila de `household_members` que se va a completar: la que ya hay con ese vínculo o una nueva. Nunca se
     * cambia el vínculo de una fila ya cargada (la madre que cargó Estudio sigue siendo la madre aunque en Transporte
     * se elija al padre).
     */
    private function miembroParaGuardar(Inscription $inscripcion, HouseholdRelationship $vinculo): HouseholdMember
    {
        return $inscripcion->householdMembers()->where('relationship', $vinculo)->first()
            ?? new HouseholdMember(['inscription_id' => $inscripcion->id, 'relationship' => $vinculo]);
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
