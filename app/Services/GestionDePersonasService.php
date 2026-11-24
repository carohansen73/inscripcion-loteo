<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Exceptions\PersonChangeNotAllowedException;
use App\Models\HouseholdMember;
use App\Models\Inscription;
use App\Models\Person;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Personas cargadas en el sistema, para quien atiende los reclamos (permiso `gestionar_personas`): buscar a cualquiera
 * por DNI o nombre (también familiares que no tienen cuenta), ver si tiene cuenta y en qué inscripciones aparece, y
 * corregir su nombre, apellido y fecha de nacimiento cuando se cargaron mal.
 *
 * El caso típico: un alumno cargó mal la fecha de nacimiento de su madre; cuando la madre intenta registrarse, el
 * sistema no la deja (la fecha no coincide con la cargada). Se busca su DNI acá, se ve qué figura y se corrige.
 *
 * Reglas (si no se cumplen, `PersonChangeNotAllowedException` con un mensaje para mostrar):
 *  - Solo se corrige a quien NO tiene cuenta: los datos de quien tiene cuenta son suyos y los cambia ella en "Tus datos".
 *  - Solo se pueden corregir el nombre, el apellido y la fecha de nacimiento. El DNI se corrige con `CambioDeDniService` (también para quien tiene cuenta).
 *
 * Cada corrección queda en la auditoría: quién, sobre qué persona (su número) y qué datos, nunca los valores.
 *
 * Dónde tocar: qué datos se pueden corregir, en `CAMPOS_CORREGIBLES` (y en `UpdatePersonRequest`); qué se ve de cada
 * persona, en `apariciones()`.
 */
class GestionDePersonasService
{
    /** Los únicos datos que la administración puede corregir de una persona. */
    public const CAMPOS_CORREGIBLES = ['first_name', 'last_name', 'birth_date'];

    private const POR_PAGINA = 25;

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Las personas que coinciden con lo que se escribió (DNI, CUIL, nombre o apellido). Sin texto no se lista a nadie:
     * es un buscador, no un listado de todos.
     *
     * @return LengthAwarePaginator<int, Person>
     */
    public function buscar(string $texto): LengthAwarePaginator
    {
        return Person::withTrashed()
            ->buscar($texto)
            ->with('user.roles')
            ->withCount(['inscriptions as inscripciones_como_alumno' => fn ($inscripciones) => $inscripciones->withTrashed()])
            ->withCount('householdMemberships as inscripciones_como_familiar')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('document_number')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();
    }

    /**
     * Dónde aparece la persona: como alumno (sus inscripciones) y como familiar de otro alumno (madre, padre, hijo). De
     * cada una, el número, el año, si ya se envió y qué es la persona en ella. El nombre del alumno y el enlace a la
     * inscripción salen solo cuando `$puedeVerInscripciones` y la inscripción ya se envió (los borradores no se ven).
     *
     * @return Collection<int, array{referencia: string, anio: int, enviada: bool, como: string, alumno: ?string, inscripcion: ?Inscription}>
     */
    public function apariciones(Person $persona, bool $puedeVerInscripciones): Collection
    {
        $comoAlumno = $persona->inscriptions()->withTrashed()->with('call')->get()
            ->map(fn (Inscription $inscripcion) => $this->fila($inscripcion, 'Alumno', $puedeVerInscripciones, false));

        $comoFamiliar = $persona->householdMemberships()
            ->with(['inscription' => fn ($consulta) => $consulta->withTrashed()->with(['call', 'applicant'])])
            ->get()
            ->filter(fn (HouseholdMember $miembro) => $miembro->inscription !== null)
            ->map(fn (HouseholdMember $miembro) => $this->fila($miembro->inscription, ucfirst($miembro->relationship->value), $puedeVerInscripciones, true));

        return $comoAlumno->concat($comoFamiliar)->values();
    }

    /**
     * Corrige el nombre, el apellido y la fecha de nacimiento de una persona sin cuenta.
     *
     * @param  array{first_name?: ?string, last_name?: ?string, birth_date?: ?string}  $datos
     *
     * @throws PersonChangeNotAllowedException
     */
    public function corregir(User $actor, Person $persona, array $datos): void
    {
        if ($persona->user_id !== null) {
            throw new PersonChangeNotAllowedException('Esa persona tiene cuenta propia: sus datos son suyos y los cambia ella desde "Tus datos".');
        }

        $nuevos = array_intersect_key($datos, array_flip(self::CAMPOS_CORREGIBLES));
        $cambiados = [];

        foreach ($nuevos as $campo => $valor) {
            $actual = $campo === 'birth_date' ? $persona->birth_date?->format('Y-m-d') : $persona->{$campo};

            if ($actual !== $valor) {
                $cambiados[$campo] = $valor;
            }
        }

        if ($cambiados === []) {
            return;
        }

        DB::transaction(function () use ($actor, $persona, $cambiados) {
            $persona->update($cambiados);

            $this->auditoria->registrar(AuditEvent::PersonaCorregida, $actor, $persona, ['campos' => array_keys($cambiados)]);
        });
    }

    /**
     * @return array{referencia: string, anio: int, enviada: bool, como: string, alumno: ?string, inscripcion: ?Inscription}
     */
    private function fila(Inscription $inscripcion, string $como, bool $puedeVerInscripciones, bool $mostrarAlAlumno): array
    {
        $enviada = $inscripcion->submitted_at !== null;
        $sePuedeVer = $puedeVerInscripciones && $enviada;

        return [
            'referencia' => $inscripcion->reference ?? 'sin número',
            'anio' => $inscripcion->call->year,
            'enviada' => $enviada,
            'como' => $como,
            'alumno' => $mostrarAlAlumno && $sePuedeVer ? $inscripcion->applicant->full_name : null,
            'inscripcion' => $sePuedeVer ? $inscripcion : null,
        ];
    }
}
