<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Spatie\Permission\Models\Role;

/**
 * Crea (o promueve) los usuarios del panel de administración: administradores y superadmins. Lo usa el comando
 * `php artisan becas:crear-usuario` (es la forma de crear el primer superadmin en el servidor).
 *
 * Qué hace:
 *  - Si el email todavía no existe, crea el usuario con su persona (DNI, nombre y apellido), con el email ya
 *    verificado y con ese único rol. Si el DNI ya estaba cargado como persona sin cuenta (por ejemplo, un familiar
 *    de una inscripción), se vincula a esa persona en lugar de duplicarla.
 *  - Si el email ya existe, solo le deja ese rol (no toca la clave, el DNI ni el nombre).
 *
 * Los permisos no se dan acá: cada rol trae los suyos (`UserPermission::paraRol`, cargados por `RoleSeeder`).
 *
 * Dónde tocar: qué se pide de un usuario nuevo, en `reglasDeUsuarioNuevo()`; cuán fuerte tiene que ser la clave,
 * en `reglaDeClave()`; qué roles se pueden dar por acá, en `ROLES_PERMITIDOS`.
 */
class UsuariosConRolService
{
    /** Los roles que se pueden dar con este servicio. `member` no: ese es el de los alumnos y se da al registrarse. */
    public const ROLES_PERMITIDOS = [UserRole::Admin, UserRole::Superadmin];

    public function __construct(private readonly UserRegistrationService $registro) {}

    /**
     * ¿Ya hay un usuario con ese email? (Para saber si hay que pedir DNI, nombre y clave.)
     */
    public function existe(string $email): bool
    {
        return User::where('email', $this->normalizarEmail($email))->exists();
    }

    /**
     * Convierte el texto del rol (`admin`, `superadmin`) en el rol, o falla si no se puede dar por acá.
     *
     * @throws InvalidArgumentException
     */
    public function rolPermitido(string $texto): UserRole
    {
        $rol = UserRole::tryFrom($texto);

        if ($rol === null || ! in_array($rol, self::ROLES_PERMITIDOS, true)) {
            throw new InvalidArgumentException('El rol tiene que ser "admin" o "superadmin".');
        }

        return $rol;
    }

    /**
     * Crea el usuario nuevo con el rol, o (si el email ya existe) solo le asigna el rol.
     *
     * @param  array{email: string, dni?: string, nombre?: string, apellido?: string, clave?: string}  $datos
     *
     * @throws ValidationException si falta o está mal algún dato de un usuario nuevo
     * @throws InvalidArgumentException si el rol todavía no existe en la base (falta correr `RoleSeeder`)
     */
    public function crearOAsignar(array $datos, UserRole $rol): User
    {
        $this->verificarQueExisteElRol($rol);

        $email = $this->normalizarEmail($datos['email']);
        $existente = User::where('email', $email)->first();

        if ($existente !== null) {
            // Quien administra no puede tener inscripciones: podría aprobarse a sí mismo.
            if ($existente->tieneInscripciones()) {
                throw new InvalidArgumentException('Esa persona tiene inscripciones y un administrador no puede tener inscripciones. No se le asigna el rol.');
            }

            return $this->asignarRol($existente, $rol);
        }

        $datos = Validator::make(
            ['email' => $email] + $datos,
            $this->reglasDeUsuarioNuevo(),
            $this->mensajes(),
        )->validate();

        return DB::transaction(function () use ($datos, $rol) {
            $usuario = $this->registro->register([
                'dni' => $datos['dni'],
                'email' => $datos['email'],
                'password' => $datos['clave'],
            ]);

            $usuario->person->update([
                'first_name' => $datos['nombre'],
                'last_name' => $datos['apellido'],
            ]);

            return $this->asignarRol($usuario, $rol);
        });
    }

    /**
     * Las reglas de un usuario nuevo. El DNI puede repetirse solo si esa persona todavía no tiene cuenta.
     *
     * @return array<string, mixed>
     */
    public function reglasDeUsuarioNuevo(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'dni' => [
                'required',
                'regex:/^\d{7,8}$/',
                Rule::unique('people', 'document_number')
                    ->where(fn (Builder $consulta) => $consulta
                        ->where('document_type', UserRegistrationService::DOCUMENT_TYPE)
                        ->whereNotNull('user_id')),
            ],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'clave' => ['required', 'string', $this->reglaDeClave()],
        ];
    }

    /**
     * Las cuentas del panel ven datos de todos los alumnos: la clave tiene que ser más fuerte que la de un alumno.
     */
    public function reglaDeClave(): Password
    {
        return Password::min(12)->letters()->mixedCase()->numbers();
    }

    /**
     * @return array<string, string>
     */
    public function mensajes(): array
    {
        return [
            'dni.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
            'dni.unique' => 'Ese DNI ya pertenece a otra cuenta.',
            'email.unique' => 'Ese email ya tiene una cuenta.',
        ];
    }

    /**
     * Le deja solo ese rol (nunca queda además como alumno) y el email verificado, para que pueda entrar.
     * No lo habilita si estaba deshabilitado: eso es una decisión aparte.
     */
    private function asignarRol(User $usuario, UserRole $rol): User
    {
        $usuario->forceFill(['email_verified_at' => $usuario->email_verified_at ?? now()])->save();
        $usuario->syncRoles([$rol->value]);

        return $usuario;
    }

    /**
     * Falla si el rol todavía no está en la base (falta correr `RoleSeeder`). El comando lo revisa antes de preguntar
     * nada, para no hacer cargar todos los datos y recién después avisar.
     *
     * @throws InvalidArgumentException
     */
    public function verificarQueExisteElRol(UserRole $rol): void
    {
        if (! Role::where('name', $rol->value)->where('guard_name', 'web')->exists()) {
            throw new InvalidArgumentException('Todavía no existen los roles en la base. Corré primero: php artisan db:seed --class=RoleSeeder');
        }
    }

    private function normalizarEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
