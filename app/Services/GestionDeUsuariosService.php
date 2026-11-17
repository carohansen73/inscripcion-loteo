<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Exceptions\UserChangeNotAllowedException;
use App\Mail\AltaDeAdministracion;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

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
 *  - Quien administra tiene nombre y apellido: si la persona no los tiene, `cambiarRol` los pide y los guarda.
 *  - Los permisos sueltos (ver CBU, etc.) los da solo un superadmin, a administradores, y nunca a sí mismo. Se suman
 *    a los del rol: no se pueden quitar los que el rol ya trae (para eso hay que cambiar de rol).
 *  - Al volver a alguien alumno se le sacan también los permisos sueltos que tuviera (ver_cuentas, etc.).
 *
 * Cada cambio queda en la auditoría (`AuditoriaService`): quién lo hizo, sobre quién y el detalle, sin datos personales.
 *
 * Dónde tocar: las reglas, en `motivoDeBloqueo()`, `verificarQueNoSeaElUltimoSuperadmin()` y `verificarElRolAsignable()`;
 * qué muestra el listado, en `listar()`.
 */
class GestionDeUsuariosService
{
    private const POR_PAGINA = 25;

    public function __construct(
        private readonly UserRegistrationService $registro,
        private readonly AuditoriaService $auditoria,
    ) {}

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
            ->with(['person', 'roles', 'permissions'])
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

        $usuario = DB::transaction(function () use ($actor, $datos, $rol) {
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

            $this->auditoria->registrar(AuditEvent::UsuarioRegistrado, $actor, $usuario, ['rol' => $rol->value]);

            return $usuario;
        });

        return $usuario;
    }

    /**
     * Manda al usuario el mail de alta (`AltaDeAdministracion`) con el enlace para elegir su clave (el mismo de
     * "Olvidé mi contraseña"). Devuelve false si no se pudo: ya se mandó uno hace menos de un minuto, o falló el envío.
     */
    public function enviarEnlaceDeClave(User $usuario): bool
    {
        $broker = Password::broker();

        if ($broker->getRepository()->recentlyCreatedToken($usuario)) {
            return false;
        }

        try {
            Mail::to($usuario->email)->send(new AltaDeAdministracion($usuario, $broker->createToken($usuario), $this->rolDe($usuario)));
        } catch (Throwable $error) {
            report($error);

            return false;
        }

        return true;
    }

    /**
     * ¿Tiene sentido reenviarle el enlace? Si es de la administración, está habilitado y todavía no entró nunca
     * (quien ya entró cambia su clave con "Olvidé mi contraseña").
     */
    public function puedeReenviarEnlace(User $usuario): bool
    {
        return in_array($this->rolDe($usuario), [UserRole::Admin, UserRole::Superadmin], true)
            && $usuario->last_login_at === null
            && ! $usuario->isDisabled();
    }

    /**
     * Le vuelve a mandar el mail con el enlace para elegir su clave. Devuelve false si no se pudo mandar.
     *
     * @throws UserChangeNotAllowedException
     */
    public function reenviarEnlace(User $actor, User $objetivo): bool
    {
        $this->verificarQuePuedeModificar($actor, $objetivo);

        if (! $this->puedeReenviarEnlace($objetivo)) {
            throw new UserChangeNotAllowedException('Solo se reenvía el enlace a quien es de la administración, está habilitado y todavía no entró. Quien ya entró puede usar "Olvidé mi contraseña".');
        }

        if (! $this->enviarEnlaceDeClave($objetivo)) {
            return false;
        }

        $this->auditoria->registrar(AuditEvent::EnlaceDeClaveReenviado, $actor, $objetivo);

        return true;
    }

    /**
     * Le deja a la persona ese rol (y solo ese). Quien administra tiene que tener nombre y apellido cargados: si todavía
     * no los tiene (se registró sola y nunca completó "Tus datos"), hay que pasarlos acá y se guardan en su persona.
     *
     * @throws UserChangeNotAllowedException
     */
    public function cambiarRol(User $actor, User $objetivo, UserRole $rol, ?string $nombre = null, ?string $apellido = null): void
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

        $nombre = trim((string) $nombre);
        $apellido = trim((string) $apellido);
        $faltaElNombre = $rol !== UserRole::Member && $this->faltaElNombre($objetivo);

        if ($faltaElNombre && ($nombre === '' || $apellido === '')) {
            throw new UserChangeNotAllowedException('Esa persona todavía no tiene nombre y apellido cargados y quien administra los necesita: escribilos al lado del rol.');
        }

        DB::transaction(function () use ($actor, $objetivo, $rol, $anterior, $faltaElNombre, $nombre, $apellido) {
            if ($faltaElNombre) {
                $objetivo->person->update(['first_name' => $nombre, 'last_name' => $apellido]);
            }

            $objetivo->syncRoles([$rol->value]);

            // Un alumno no tiene permisos de administración: se le sacan también los que se le hayan dado sueltos.
            if ($rol === UserRole::Member) {
                $objetivo->syncPermissions([]);
            }

            $this->auditoria->registrar(AuditEvent::RolCambiado, $actor, $objetivo, [
                'rol_anterior' => $anterior?->value,
                'rol_nuevo' => $rol->value,
            ]);
        });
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

        $this->auditoria->registrar(AuditEvent::UsuarioDeshabilitado, $actor, $objetivo);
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

        $this->auditoria->registrar(AuditEvent::UsuarioHabilitado, $actor, $objetivo);
    }

    /**
     * Los permisos que ya trae el rol de la persona (no se pueden quitar desde la pantalla de permisos).
     *
     * @return list<UserPermission>
     */
    public function permisosDelRol(User $usuario): array
    {
        $rol = $this->rolDe($usuario);

        return $rol === null ? [] : UserPermission::paraRol($rol);
    }

    /**
     * Los permisos sueltos de la persona: los que se le dieron además de los de su rol.
     *
     * @return list<UserPermission>
     */
    public function permisosExtra(User $usuario): array
    {
        $sueltos = $usuario->getDirectPermissions()->pluck('name')->all();
        $delRol = $this->permisosDelRol($usuario);

        return array_values(array_filter(
            UserPermission::asignables(),
            fn (UserPermission $permiso) => in_array($permiso->value, $sueltos, true) && ! in_array($permiso, $delRol, true),
        ));
    }

    /**
     * Deja a la persona con exactamente esos permisos sueltos (además de los de su rol): da los que faltan y saca los
     * que ya no se marcan. Solo se dan a administradores y solo un superadmin puede hacerlo; un permiso que el rol ya
     * trae se ignora (no hace falta darlo).
     *
     * @param  list<string>  $permisos  nombres de `UserPermission`
     *
     * @throws UserChangeNotAllowedException
     */
    public function darPermisos(User $actor, User $objetivo, array $permisos): void
    {
        $this->verificarQuePuedeModificar($actor, $objetivo);

        if (! $actor->hasRole(UserRole::Superadmin->value)) {
            throw new UserChangeNotAllowedException('Solo un superadmin puede dar permisos.');
        }

        if ($this->rolDe($objetivo) !== UserRole::Admin) {
            throw new UserChangeNotAllowedException('Los permisos sueltos se dan solo a administradores: el superadmin ya los tiene todos y el alumno no tiene ninguno.');
        }

        $asignables = array_map(fn (UserPermission $permiso) => $permiso->value, UserPermission::asignables());
        $delRol = array_map(fn (UserPermission $permiso) => $permiso->value, $this->permisosDelRol($objetivo));

        $nuevos = array_values(array_diff(array_intersect($permisos, $asignables), $delRol));
        $anteriores = array_map(fn (UserPermission $permiso) => $permiso->value, $this->permisosExtra($objetivo));

        if (array_diff($nuevos, $anteriores) === [] && array_diff($anteriores, $nuevos) === []) {
            return;
        }

        DB::transaction(function () use ($actor, $objetivo, $nuevos, $anteriores) {
            $objetivo->syncPermissions($nuevos);

            $this->auditoria->registrar(AuditEvent::PermisosCambiados, $actor, $objetivo, [
                'permisos_anteriores' => $anteriores,
                'permisos_nuevos' => $nuevos,
            ]);
        });
    }

    /**
     * ¿Le falta el nombre o el apellido? (la pantalla de usuarios los pide al darle un rol de administración)
     */
    public function faltaElNombre(User $usuario): bool
    {
        $persona = $usuario->person;

        return $persona === null || trim((string) $persona->first_name) === '' || trim((string) $persona->last_name) === '';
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
