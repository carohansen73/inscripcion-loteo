<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Person;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Alta de cuentas: el usuario con rol `member` y su persona (DNI y fecha de nacimiento).
 *
 * La fecha de nacimiento es lo que impide que alguien se quede con el registro de otra persona (o vea sus datos
 * precargados) solo por saber su DNI: si el DNI ya estaba cargado por un familiar, la fecha tiene que coincidir con la
 * que figura (`fechaCoincide`). La comprobación está en `RegisterRequest`, antes de crear nada.
 *
 * Dónde tocar: qué se pide al registrarse, en `RegisterRequest`; cómo se vincula con una persona ya cargada, en `register()`.
 */
class UserRegistrationService
{
    public const DOCUMENT_TYPE = 'DNI';

    /**
     * ¿Se puede registrar alguien con ese DNI y esa fecha de nacimiento? Es que no haya una persona cargada con ese DNI
     * (y sin cuenta), o que la que hay no tenga fecha, o que la fecha sea la misma.
     */
    public function fechaCoincide(string $dni, string $fechaDeNacimiento): bool
    {
        $existente = Person::withTrashed()
            ->where('document_type', self::DOCUMENT_TYPE)
            ->where('document_number', $dni)
            ->whereNull('user_id')
            ->first();

        return $existente?->birth_date === null
            || $existente->birth_date->isSameDay(Carbon::parse($fechaDeNacimiento));
    }

    /**
     * Crea el usuario con rol `member` y su persona. Si ya existe una persona con ese DNI sin cuenta
     * (por ejemplo, la declararon como hermano o familiar en otra inscripción), se la vincula en lugar
     * de duplicarla.
     *
     * @param  array{dni: string, email: string, password: string, birth_date?: ?string}  $data  la fecha de nacimiento es opcional (no la piden los administradores que se registran desde el panel)
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $person = Person::withTrashed()
                ->where('document_type', self::DOCUMENT_TYPE)
                ->where('document_number', $data['dni'])
                ->whereNull('user_id')
                ->first()
                ?? new Person([
                    'document_type' => self::DOCUMENT_TYPE,
                    'document_number' => $data['dni'],
                ]);

            // Si la persona ya estaba cargada con su fecha, no se toca (ya se comprobó que coincide); si no la tenía, se completa.
            $person->birth_date ??= $data['birth_date'] ?? null;

            $person->user()->associate($user);
            if ($person->trashed()) {
                $person->restore();
            }

            $person->save();

            $user->assignRole(UserRole::Member);

            return $user;
        });
    }
}
