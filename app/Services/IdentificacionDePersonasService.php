<?php

namespace App\Services;

use App\Models\Inscription;
use App\Models\Person;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Busca por DNI a una persona que un alumno carga como familiar (madre, padre, hijo o titular de la cuenta) y
 * comprueba que quien la carga sabe quién es.
 *
 * El problema que resuelve: escribir un DNI (y el CUIL, que se calcula del DNI) no puede alcanzar para ver los datos
 * de otra persona ya cargada, ni para modificarlos. Si la persona ya existe, hay que escribir también su fecha de
 * nacimiento y tiene que coincidir con la que figura (igual que en el registro: `UserRegistrationService::fechaCoincide`).
 * Si no coincide, el aviso es genérico (no dice qué dato falló ni qué hay cargado) y cuenta como un intento fallido:
 * pasados los `MAX_FALLOS` por hora en la misma inscripción, se frena para que nadie vaya probando fechas.
 *
 * Quien carga a una persona nueva (que no existía) no pasa por nada de esto.
 *
 * Dónde tocar: qué se compara, en `coincide()`; cuántos intentos se permiten, en `MAX_FALLOS`.
 */
class IdentificacionDePersonasService
{
    /** Intentos que no coinciden, por hora y por inscripción, antes de frenar. */
    public const MAX_FALLOS = 10;

    /**
     * La persona ya cargada con ese DNI, o null si no existe (hay que crearla).
     *
     * @param  string|null  $cuil  null si el formulario no lo pide (los hijos): entonces no se compara
     * @param  string  $campo  el campo del formulario donde se muestra el error
     * @param  string  $queRevisar  "el DNI, el CUIL y la fecha de nacimiento": lo que se le pide revisar al alumno
     * @param  bool  $exigirFecha  false cuando carga la administración en nombre del alumno (conoce al alumno, no a su familia)
     *
     * @throws ValidationException si es el propio alumno, si lo escrito no coincide o si ya hizo demasiados intentos
     */
    public function buscar(
        Inscription $inscripcion,
        string $dni,
        ?string $cuil,
        ?string $fechaDeNacimiento,
        string $campo,
        string $queRevisar,
        bool $exigirFecha = true,
    ): ?Person {
        $persona = Person::withTrashed()
            ->where('document_type', UserRegistrationService::DOCUMENT_TYPE)
            ->where('document_number', $dni)
            ->first();

        if ($persona === null) {
            return null;
        }

        if ($persona->id === $inscripcion->applicant_person_id) {
            throw ValidationException::withMessages([$campo => 'Ese es tu propio DNI.']);
        }

        $clave = 'validar-persona:'.$inscripcion->id;
        $contacto = config('becas.mails.contacto');

        if (RateLimiter::tooManyAttempts($clave, self::MAX_FALLOS)) {
            throw ValidationException::withMessages([$campo => "Hiciste muchos intentos que no coinciden. Esperá un rato y volvé a probar, o escribinos a {$contacto}."]);
        }

        if (! $this->coincide($persona, $cuil, $fechaDeNacimiento, $exigirFecha)) {
            RateLimiter::hit($clave, 3600);

            throw ValidationException::withMessages([$campo => "No pudimos validar los datos de esa persona. Revisá {$queRevisar}, o escribinos a {$contacto}."]);
        }

        return $persona;
    }

    /**
     * El CUIL, si se pide y la persona ya tiene uno, tiene que ser el mismo; y la fecha de nacimiento, si la persona ya
     * tiene una, tiene que ser la misma (si no la tiene, no hay con qué comparar y se acepta la que se escribió).
     */
    private function coincide(Person $persona, ?string $cuil, ?string $fechaDeNacimiento, bool $exigirFecha): bool
    {
        if ($cuil !== null && $persona->cuil !== null && $persona->cuil !== $cuil) {
            return false;
        }

        if ($exigirFecha && $persona->birth_date !== null) {
            return $fechaDeNacimiento !== null && $persona->birth_date->isSameDay($fechaDeNacimiento);
        }

        return true;
    }
}
