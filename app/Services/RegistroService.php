<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Persona;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Alta de cuentas: el usuario con rol `ciudadano` y su persona (DNI y fecha de nacimiento).
 *
 * La fecha de nacimiento impide que alguien se quede con el registro de otra persona (o vea sus datos precargados)
 * solo por saber su DNI: si el DNI ya estaba cargado por un familiar, la fecha tiene que coincidir. La comprobación
 * está en `RegistroRequest`, antes de crear nada.
 */
class RegistroService
{
    /**
     * ¿Se puede registrar alguien con ese DNI y esa fecha de nacimiento? Sí si no hay una persona cargada con ese DNI
     * (y sin cuenta), o si la que hay no tiene fecha, o si la fecha es la misma.
     */
    public function fechaCoincide(string $dni, string $fechaDeNacimiento): bool
    {
        $existente = Persona::where('dni', $dni)->whereNull('usuario_id')->first();

        return $existente?->fecha_nacimiento === null
            || $existente->fecha_nacimiento->isSameDay(Carbon::parse($fechaDeNacimiento));
    }

    /**
     * Crea el usuario con rol `ciudadano` y su persona. Si ya existe una persona con ese DNI sin cuenta (por ejemplo,
     * la declararon como integrante de otra inscripción), se la vincula en lugar de duplicarla.
     *
     * @param  array{dni: string, email: string, password: string, fecha_nacimiento: string}  $datos
     */
    public function registrar(array $datos): User
    {
        return DB::transaction(function () use ($datos) {
            $usuario = User::create([
                'email' => $datos['email'],
                'password' => $datos['password'],
            ]);

            $persona = Persona::firstOrNew(['dni' => $datos['dni']]);

            // Si la persona ya estaba cargada con su fecha, no se toca (ya se comprobó que coincide).
            $persona->fecha_nacimiento ??= $datos['fecha_nacimiento'];
            $persona->email ??= $datos['email'];
            $persona->usuario()->associate($usuario);
            $persona->save();

            $usuario->assignRole(UserRole::Ciudadano);

            return $usuario;
        });
    }
}
