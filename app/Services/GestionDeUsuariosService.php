<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\UserChangeNotAllowedException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Gestión de usuarios desde el panel del superadmin: registrar administradores, cambiar el rol de alguien y
 * habilitar o deshabilitar cuentas. Las pantallas piden el permiso `gestionar_usuarios` (solo el superadmin);
 * las reglas de abajo valen siempre, aunque el permiso se le dé a otro.
 *
 * Reglas (si no se cumplen, `UserChangeNotAllowedException` con un mensaje para mostrar):
 *  - Nadie cambia su propio rol ni se deshabilita a sí mismo.
 *  - Nunca puede quedar el sistema sin un superadmin habilitado.
 *  - Solo un superadmin puede dar el rol de superadmin, o cambiarle el rol a otro superadmin.
 *  - Quien tiene inscripciones (de cualquier convocatoria) no puede ser administrador: podría aprobarse a sí mismo.
 *  - Al volver a alguien alumno se le sacan también los permisos sueltos que tuviera (ver_cuentas, etc.).
 *
 * Quedan en el log (sin datos personales: solo los ids y los roles) quién cambió qué.
 *
 * Dónde tocar: las reglas, en `motivoDeBloqueo()`, `verificarQueNoSeaElUltimoSuperadmin()` y `verificarElRolAsignable()`;
 * qué muestra el listado, en `listar()`.
 */
class GestionDeUsuariosService
{
    private const POR_PAGINA = 25;

    public function __construct(private readonly UserRegistrationService $registro) {}

    /**
     * El listado: sin buscador ni filtro, solo el equipo (administradores y superadmins); con el buscador, cualquier
     * usuario (también los alumnos), para poder darle un rol a quien ya tiene cuenta.
     *
     * @param  array{buscar?: string, rol?: string}  $filtros
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        // `tiene_inscripciones` (de cualquier convocatoria, también las dadas de baja) se calcula en la misma consulta.
        $consulta = User::query()
            ->with(['person', 'roles'])
            ->withExists(['person as tiene_inscripciones' => fn (Builder $persona) => $persona
                ->whereHas('inscriptions', fn (Builder $inscripcion) => $inscripcion->withTrashed())]);

        if (isset($filtros['rol'])) {
            $consulta->role($filtros['rol']);
        } elseif (! isset($filtros['buscar'])) {
            $consulta->role([UserRole::Admin->value, UserRole::Superadmin->value]);
        }

        if (isset($filtros['buscar'])) {
            $texto = '%'.addcslashes($filtros['buscar'], '%_\\').'%';

            $consulta->where(fn (Builder $usuario) => $usuario
                ->where('email', 'like', $texto)
                ->orWhereHas('person', fn (Builder $persona) => $persona->buscar($filtros['buscar'])));
        }

        return $consulta->orderBy('email')->paginate(self::POR_PAGINA)->withQueryString();
    }

    /**
     * Registra un administrador (o un superadmin): crea el usuario con su persona, con el email ya verificado y con
     * una clave al azar que nadie conoce. Después hay que mandarle el enlace para que elija la suya (`enviarEnlaceDeClave`).
     *
     * @param  array{email: string, dni: string, nombre: string, apellido: string}  $datos
     *
     * @throws UserChangeNotAllowedException
     */
    public function crear(User $actor, array $datos, UserRole $rol): User
    {
        $this->verificarElRolAsignable($actor, $rol, [UserRole::Admin, UserRole::Superadmin]);

        $usuario = DB::transaction(function () use ($datos, $rol) {
            $usuario = $this->registro->register([
                'dni' => $datos['dni'],
                'email' => mb_strtolower(trim($datos['email'])),
                'password' => Str::random(64),
            ]);

            // Si el DNI ya estaba cargado como persona y tiene inscripciones, no puede administrar: se deshace todo.
            $this->verificarQueNoTengaInscripciones($usuario);

            $usuario->person->update([
                'first_name' => $datos['nombre'],
                'last_name' => $datos['apellido'],
            ]);

            // Recibir el enlace en su casilla y elegir la clave es la prueba de que el email es suyo.
            $usuario->forceFill(['email_verified_at' => now()])->save();
            $usuario->syncRoles([$rol->value]);

            return $usuario;
        });

        Log::info('Usuario registrado desde el panel', ['actor_id' => $actor->id, 'usuario_id' => $usuario->id, 'rol' => $rol->value]);

        return $usuario;
    }

    /**
     * Manda al usuario el mail con el enlace para elegir su clave (es el mismo de "Olvidé mi contraseña").
     * Devuelve false si no se pudo (por ejemplo, ya se mandó uno hace menos de un minuto).
     */
    public function enviarEnlaceDeClave(User $usuario): bool
    {
        return Password::broker()->sendResetLink(['email' => $usuario->email]) === Password::RESET_LINK_SENT;
    }

    /**
     * Le deja a la persona ese rol (y solo ese).
     *
     * @throws UserChangeNotAllowedException
     */
    public function cambiarRol(User $actor, User $objetivo, UserRole $rol): void
    {
        $this->verificarQuePuedeModificar($actor, $objetivo);
        $this->verificarElRolAsignable($actor, $rol, UserRole::cases());

        $anterior = $this->rolDe($objetivo);

        if ($anterior === $rol) {
            return;
        }

        if ($rol !== UserRole::Member) {
            $this->verificarQueNoTengaInscripciones($objetivo);
        }

        if ($anterior === UserRole::Superadmin) {
            $this->verificarQueNoSeaElUltimoSuperadmin($objetivo);
        }

        DB::transaction(function () use ($objetivo, $rol) {
            $objetivo->syncRoles([$rol->value]);

            // Un alumno no tiene permisos de administración: se le sacan también los que se le hayan dado sueltos.
            if ($rol === UserRole::Member) {
                $objetivo->syncPermissions([]);
            }
        });

        Log::info('Cambio de rol de un usuario', [
            'actor_id' => $actor->id,
            'usuario_id' => $objetivo->id,
            'rol_anterior' => $anterior?->value,
            'rol_nuevo' => $rol->value,
        ]);
    }

    /**
     * Deshabilita la cuenta: en su próximo pedido se le cierra la sesión y no puede volver a entrar.
     *
     * @throws UserChangeNotAllowedException
     */
    public function deshabilitar(User $actor, User $objetivo): void
    {
        $this->verificarQuePuedeModificar($actor, $objetivo);

        if ($objetivo->isDisabled()) {
            return;
        }

        if ($objetivo->hasRole(UserRole::Superadmin->value)) {
            $this->verificarQueNoSeaElUltimoSuperadmin($objetivo);
        }

        $objetivo->disable();

        Log::info('Usuario deshabilitado desde el panel', ['actor_id' => $actor->id, 'usuario_id' => $objetivo->id]);
    }

    /**
     * @throws UserChangeNotAllowedException
     */
    public function habilitar(User $actor, User $objetivo): void
    {
        $this->verificarQuePuedeModificar($actor, $objetivo);

        if (! $objetivo->isDisabled()) {
            return;
        }

        $objetivo->enable();

        Log::info('Usuario habilitado desde el panel', ['actor_id' => $actor->id, 'usuario_id' => $objetivo->id]);
    }

    /**
     * El rol de la persona (tiene uno solo), o null si no tiene ninguno.
     */
    public function rolDe(User $usuario): ?UserRole
    {
        $nombre = $usuario->roles->first()?->name ?? $usuario->getRoleNames()->first();

        return $nombre === null ? null : UserRole::tryFrom($nombre);
    }

    /**
     * Por qué `$actor` no puede tocar a `$objetivo` (para avisarlo en la pantalla), o null si puede.
     */
    public function motivoDeBloqueo(User $actor, User $objetivo): ?string
    {
        if ($actor->is($objetivo)) {
            return 'No podés cambiar tu propia cuenta.';
        }

        if ($objetivo->hasRole(UserRole::Superadmin->value) && ! $actor->hasRole(UserRole::Superadmin->value)) {
            return 'Solo un superadmin puede modificar a otro superadmin.';
        }

        return null;
    }

    /**
     * @throws UserChangeNotAllowedException
     */
    private function verificarQuePuedeModificar(User $actor, User $objetivo): void
    {
        $motivo = $this->motivoDeBloqueo($actor, $objetivo);

        if ($motivo !== null) {
            throw new UserChangeNotAllowedException($motivo);
        }
    }

    /**
     * @param  list<UserRole>  $permitidos
     *
     * @throws UserChangeNotAllowedException
     */
    private function verificarElRolAsignable(User $actor, UserRole $rol, array $permitidos): void
    {
        if (! in_array($rol, $permitidos, true)) {
            throw new UserChangeNotAllowedException('Ese rol no se puede asignar desde acá.');
        }

        if ($rol === UserRole::Superadmin && ! $actor->hasRole(UserRole::Superadmin->value)) {
            throw new UserChangeNotAllowedException('Solo un superadmin puede dar el rol de superadmin.');
        }
    }

    /**
     * Quien administra no puede tener inscripciones (de ninguna convocatoria, ni las dadas de baja): podría aprobarse
     * a sí mismo. Es la misma regla que impide que una cuenta de administración se inscriba (`InscriptionService::enroll`).
     *
     * @throws UserChangeNotAllowedException
     */
    private function verificarQueNoTengaInscripciones(User $objetivo): void
    {
        if ($objetivo->tieneInscripciones()) {
            throw new UserChangeNotAllowedException('Esa persona tiene una inscripción (de esta u otra convocatoria) y un administrador no puede tener inscripciones: podría aprobarse a sí mismo. Para eso necesita una cuenta aparte, sin inscripciones.');
        }
    }

    /**
     * @throws UserChangeNotAllowedException
     */
    private function verificarQueNoSeaElUltimoSuperadmin(User $objetivo): void
    {
        if ($objetivo->isDisabled()) {
            return;
        }

        $habilitados = User::role(UserRole::Superadmin->value)->whereNull('disabled_at')->count();

        if ($habilitados <= 1) {
            throw new UserChangeNotAllowedException('Es el único superadmin habilitado: primero hacé superadmin a otra persona.');
        }
    }
}
