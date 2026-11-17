<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use App\Exceptions\UserChangeNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeUserRoleRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserPermissionsRequest;
use App\Http\Requests\Admin\UserListRequest;
use App\Models\User;
use App\Services\GestionDeUsuariosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Usuarios del panel: listado, registrar un administrador, cambiar el rol de alguien, darle permisos sueltos y
 * habilitar o deshabilitar cuentas. Todas las rutas exigen el permiso `gestionar_usuarios` (hoy, solo el superadmin; ver routes/web.php).
 * Las reglas (nadie se cambia a sí mismo, siempre queda un superadmin) están en `GestionDeUsuariosService`; si una
 * no se cumple, se vuelve a la pantalla con el motivo.
 */
class UsersController extends Controller
{
    public function index(UserListRequest $request, GestionDeUsuariosService $usuarios): View
    {
        return view('admin.usuarios.index', [
            'usuarios' => $usuarios->listar($request->filtros()),
            'filtros' => $request->filtros(),
            'roles' => UserRole::cases(),
            'servicio' => $usuarios,
            'yo' => $request->user(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.usuarios.create', [
            'roles' => $this->rolesQueSePuedenRegistrar($request->user()),
        ]);
    }

    public function store(StoreUserRequest $request, GestionDeUsuariosService $usuarios): RedirectResponse
    {
        try {
            $usuario = $usuarios->crear($request->user(), $request->safe()->only(['email', 'dni', 'nombre', 'apellido']), $request->rol());
        } catch (UserChangeNotAllowedException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $mensaje = $usuarios->enviarEnlaceDeClave($usuario)
            ? "Listo: registramos a {$usuario->display_name} como {$request->rol()->label()}. Le mandamos un mail a {$usuario->email} con el enlace para elegir su clave (dura 60 minutos)."
            : "Registramos a {$usuario->display_name} como {$request->rol()->label()}, pero no pudimos mandarle el mail con el enlace. Que use \"Olvidé mi contraseña\" en el ingreso con ese email.";

        return redirect()->route('admin.usuarios.index', ['buscar' => $usuario->email])->with('status', $mensaje);
    }

    public function updateRole(ChangeUserRoleRequest $request, User $user, GestionDeUsuariosService $usuarios): RedirectResponse
    {
        return $this->aplicar(
            fn () => $usuarios->cambiarRol($request->user(), $user, $request->rol(), $request->validated('nombre'), $request->validated('apellido')),
            "Listo: {$user->display_name} ahora es {$request->rol()->label()}.",
        );
    }

    public function resendLink(Request $request, User $user, GestionDeUsuariosService $usuarios): RedirectResponse
    {
        try {
            $enviado = $usuarios->reenviarEnlace($request->user(), $user);
        } catch (UserChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $enviado
            ? back()->with('status', "Listo: le mandamos a {$user->email} un mail nuevo con el enlace para elegir su clave (dura 60 minutos).")
            : back()->with('error', 'No pudimos mandar el mail. Si le mandaste otro hace menos de un minuto, esperá un poco y probá de nuevo.');
    }

    public function editPermissions(Request $request, User $user, GestionDeUsuariosService $usuarios): View|RedirectResponse
    {
        $motivo = $usuarios->motivoDeBloqueo($request->user(), $user);

        if ($motivo !== null) {
            return redirect()->route('admin.usuarios.index')->with('error', $motivo);
        }

        return view('admin.usuarios.permisos', [
            'usuario' => $user->load('person'),
            'rol' => $usuarios->rolDe($user),
            'delRol' => $usuarios->permisosDelRol($user),
            'extra' => $usuarios->permisosExtra($user),
            'asignables' => UserPermission::asignables(),
            'sePuedeEditar' => $usuarios->rolDe($user) === UserRole::Admin,
        ]);
    }

    public function updatePermissions(UpdateUserPermissionsRequest $request, User $user, GestionDeUsuariosService $usuarios): RedirectResponse
    {
        try {
            $usuarios->darPermisos($request->user(), $user, $request->permisos());
        } catch (UserChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.usuarios.permisos', $user)->with('status', "Listo: guardamos los permisos de {$user->display_name}.");
    }

    public function disable(Request $request, User $user, GestionDeUsuariosService $usuarios): RedirectResponse
    {
        return $this->aplicar(
            fn () => $usuarios->deshabilitar($request->user(), $user),
            "Listo: deshabilitamos la cuenta de {$user->display_name}. Ya no puede entrar.",
        );
    }

    public function enable(Request $request, User $user, GestionDeUsuariosService $usuarios): RedirectResponse
    {
        return $this->aplicar(
            fn () => $usuarios->habilitar($request->user(), $user),
            "Listo: habilitamos la cuenta de {$user->display_name}.",
        );
    }

    /**
     * Corre el cambio y vuelve al listado: con el mensaje de éxito, o con el motivo si una regla lo impide.
     *
     * @param  callable(): void  $cambio
     */
    private function aplicar(callable $cambio, string $exito): RedirectResponse
    {
        try {
            $cambio();
        } catch (UserChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $exito);
    }

    /**
     * Los roles que se ofrecen al registrar: solo un superadmin puede registrar a otro superadmin.
     *
     * @return list<UserRole>
     */
    private function rolesQueSePuedenRegistrar(User $actor): array
    {
        return $actor->hasRole(UserRole::Superadmin->value)
            ? [UserRole::Admin, UserRole::Superadmin]
            : [UserRole::Admin];
    }
}
