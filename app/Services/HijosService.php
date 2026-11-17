<?php

namespace App\Services;

use App\Enums\HouseholdRelationship;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hijos del alumno (solo beca de Estudio, sin tope).
 *
 * Cada hijo son dos filas:
 *  - en `people`: sus datos (DNI, nombre, apellido, fecha de nacimiento);
 *  - en `household_members`: el vínculo "es hijo de esta inscripción".
 *
 * Dónde tocar:
 *  - Qué datos se piden de cada hijo y cómo se validan: ChildrenRequest.
 *  - Qué se guarda y cómo: este archivo.
 *  - Qué devuelve la API: ChildResource.
 */
class HijosService
{
    public function __construct(private readonly IdentificacionDePersonasService $identificacion) {}

    /**
     * Los hijos que el alumno ya cargó en esta inscripción.
     *
     * @return Collection<int, HouseholdMember>
     */
    public function listar(Inscription $inscripcion): Collection
    {
        return $inscripcion->householdMembers()
            ->where('relationship', HouseholdRelationship::Hijo)
            ->with('person')
            ->orderBy('id')
            ->get();
    }

    /**
     * Deja guardados exactamente los hijos de la lista: agrega los nuevos, mantiene los que ya
     * estaban y quita los que ya no están. Una lista vacía quita todos.
     *
     * @param  list<array{dni: string, nombre: string, apellido: string, fecha_nacimiento: string}>  $hijos
     */
    public function guardar(Inscription $inscripcion, array $hijos): void
    {
        DB::transaction(function () use ($inscripcion, $hijos) {
            $idsDeLosQueQuedan = [];

            foreach ($hijos as $posicion => $datosDelHijo) {
                $persona = $this->buscarOCrearPersona($inscripcion, $datosDelHijo, $posicion);

                $this->vincularComoHijo($inscripcion, $persona, $posicion);

                $idsDeLosQueQuedan[] = $persona->id;
            }

            // Se borra solo el vínculo. La persona queda en `people` porque puede estar en otra inscripción.
            $inscripcion->householdMembers()
                ->where('relationship', HouseholdRelationship::Hijo)
                ->whereNotIn('person_id', $idsDeLosQueQuedan)
                ->delete();
        });
    }

    /**
     * Si el DNI ya existe en `people`, usa esa persona (siempre que la fecha de nacimiento escrita sea la que figura:
     * ver `IdentificacionDePersonasService`); si no, la crea.
     * A una persona que ya existía NO se le pisan los datos: solo se completan los que le faltaban.
     */
    private function buscarOCrearPersona(Inscription $inscripcion, array $datosDelHijo, int $posicion): Person
    {
        $persona = $this->identificacion->buscar(
            $inscripcion,
            $datosDelHijo['dni'],
            null,
            $datosDelHijo['fecha_nacimiento'],
            "hijos.{$posicion}.fecha_nacimiento",
            'el DNI y la fecha de nacimiento',
        );

        if ($persona === null) {
            return Person::create([
                'document_type' => UserRegistrationService::DOCUMENT_TYPE,
                'document_number' => $datosDelHijo['dni'],
                'first_name' => $datosDelHijo['nombre'],
                'last_name' => $datosDelHijo['apellido'],
                'birth_date' => $datosDelHijo['fecha_nacimiento'],
            ]);
        }

        if ($persona->trashed()) {
            $persona->restore();
        }

        if ($persona->first_name === null) {
            $persona->first_name = $datosDelHijo['nombre'];
        }

        if ($persona->last_name === null) {
            $persona->last_name = $datosDelHijo['apellido'];
        }

        if ($persona->birth_date === null) {
            $persona->birth_date = $datosDelHijo['fecha_nacimiento'];
        }

        $persona->save();

        return $persona;
    }

    /**
     * Registra a la persona como hijo de la inscripción (si ya lo era, no hace nada).
     * Si esa misma persona ya está cargada como madre o padre, avisa con un error.
     */
    private function vincularComoHijo(Inscription $inscripcion, Person $persona, int $posicion): void
    {
        $vinculo = $inscripcion->householdMembers()->where('person_id', $persona->id)->first();

        if ($vinculo === null) {
            $inscripcion->householdMembers()->create([
                'person_id' => $persona->id,
                'relationship' => HouseholdRelationship::Hijo,
            ]);

            return;
        }

        if ($vinculo->relationship !== HouseholdRelationship::Hijo) {
            throw ValidationException::withMessages([
                "hijos.{$posicion}.dni" => "Ese DNI ya está cargado en tu inscripción como {$vinculo->relationship->value}.",
            ]);
        }
    }
}
