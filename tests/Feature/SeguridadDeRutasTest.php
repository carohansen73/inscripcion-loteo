<?php

namespace Tests\Feature;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Routing\Route as RutaDeLaravel;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Inventario de seguridad de las rutas: si alguien agrega una pantalla y se olvida de protegerla, estos tests fallan.
 *
 *  - Solo las rutas de `PUBLICAS` se pueden abrir sin sesión (y esa lista es corta a propósito).
 *  - Todo lo que está bajo `/admin` exige entrar al panel y, además, un permiso propio de esa pantalla.
 *  - Ningún permiso del panel se le da "de regalo" a un alumno.
 *
 * Para agregar una pantalla pública, sumarla a `PUBLICAS` (y pensar si de verdad tiene que serlo).
 */
class SeguridadDeRutasTest extends TestCase
{
    /** Direcciones que se pueden abrir sin iniciar sesión (la home, el contacto y el ingreso, registro y recuperación de la clave). */
    private const PUBLICAS = [
        '/', 'contacto', 'login', 'register', 'forgot-password', 'reset-password', 'reset-password/{token}',
    ];

    /**
     * @return list<RutaDeLaravel>
     */
    private function rutasDeLaAplicacion(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->reject(fn (RutaDeLaravel $ruta) => in_array($ruta->uri(), ['up', 'sanctum/csrf-cookie', 'storage/{path}'], true) || str_starts_with($ruta->uri(), '_'))
            ->values()
            ->all();
    }

    /**
     * @return list<string> los nombres de permisos que exige la ruta
     */
    private function permisosQueExige(RutaDeLaravel $ruta): array
    {
        $permisos = [];

        // `gatherMiddleware` trae los nombres cortos ("permission:ver_cuentas") o la clase completa, según cómo se declaró.
        foreach ($ruta->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }

            foreach (['permission:', PermissionMiddleware::class.':'] as $prefijo) {
                if (str_starts_with($middleware, $prefijo)) {
                    $permisos[] = substr($middleware, strlen($prefijo));
                }
            }
        }

        return $permisos;
    }

    private function exigeSesion(RutaDeLaravel $ruta): bool
    {
        foreach ($ruta->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && (str_starts_with($middleware, Authenticate::class) || str_starts_with($middleware, 'auth'))) {
                return true;
            }
        }

        return false;
    }

    public function test_solo_las_rutas_publicas_se_abren_sin_sesion(): void
    {
        $sinSesion = [];

        foreach ($this->rutasDeLaAplicacion() as $ruta) {
            if (! $this->exigeSesion($ruta) && ! in_array($ruta->uri(), self::PUBLICAS, true)) {
                $sinSesion[] = implode('|', $ruta->methods()).' '.$ruta->uri();
            }
        }

        $this->assertSame([], $sinSesion, "Rutas sin protección que no están en PUBLICAS:\n".implode("\n", $sinSesion));
    }

    public function test_todo_lo_de_admin_exige_entrar_al_panel_y_un_permiso_propio(): void
    {
        $falla = [];

        foreach ($this->rutasDeLaAplicacion() as $ruta) {
            if (! str_starts_with($ruta->uri(), 'admin')) {
                continue;
            }

            $permisos = $this->permisosQueExige($ruta);

            if (! in_array(UserPermission::AccederAlPanel->value, $permisos, true)) {
                $falla[] = $ruta->uri().': no exige entrar al panel';
            }

            // El tablero (`/admin`) y la ayuda (`/admin/ayuda`, que muestra cada sección según los permisos) se abren solo con entrar al panel.
            if (! in_array($ruta->getName(), ['admin.dashboard', 'admin.ayuda'], true) && count(array_diff($permisos, [UserPermission::AccederAlPanel->value])) === 0) {
                $falla[] = $ruta->uri().': no exige ningún permiso propio';
            }

            if (! $this->exigeSesion($ruta)) {
                $falla[] = $ruta->uri().': no exige sesión';
            }
        }

        $this->assertSame([], $falla, implode("\n", $falla));
    }

    public function test_el_resto_de_las_rutas_con_sesion_exigen_el_mail_verificado(): void
    {
        // Pantallas que una persona sin verificar tiene que poder abrir (para verificar, salir o cambiar de mail).
        $sinVerificar = ['verify-email', 'verify-email/{id}/{hash}', 'email/verification-notification', 'logout', 'confirm-password', 'password', 'profile'];

        $falla = [];

        foreach ($this->rutasDeLaAplicacion() as $ruta) {
            if (! $this->exigeSesion($ruta) || in_array($ruta->uri(), $sinVerificar, true)) {
                continue;
            }

            $verificado = collect($ruta->gatherMiddleware())->contains(fn ($m) => is_string($m) && (str_contains($m, 'EnsureEmailIsVerified') || $m === 'verified'));

            if (! $verificado) {
                $falla[] = implode('|', $ruta->methods()).' '.$ruta->uri();
            }
        }

        $this->assertSame([], $falla, "Rutas con sesión pero sin exigir el mail verificado:\n".implode("\n", $falla));
    }

    public function test_el_rol_de_alumno_no_trae_ningun_permiso_del_panel(): void
    {
        $this->seed(RoleSeeder::class);

        $permisosDelAlumno = Role::findByName(UserRole::Member->value)->permissions->pluck('name')->all();

        $this->assertSame([], $permisosDelAlumno);
    }

    public function test_el_rol_de_administrador_no_trae_los_permisos_de_sistemas(): void
    {
        $this->seed(RoleSeeder::class);

        $permisosDelAdmin = Role::findByName(UserRole::Admin->value)->permissions->pluck('name')->all();

        // Lo que solo tiene que dar un superadmin, a mano y por usuario.
        foreach ([
            UserPermission::GestionarUsuarios, UserPermission::VerCuentas, UserPermission::CargarCuentas,
            UserPermission::ExportarCuentas, UserPermission::VerAuditoria, UserPermission::GestionarConvocatorias,
            UserPermission::GestionarRequisitos, UserPermission::GestionarPersonas, UserPermission::VerBorradores, UserPermission::HabilitarBorradores,
        ] as $permiso) {
            $this->assertNotContains($permiso->value, $permisosDelAdmin, "El rol admin no debería traer {$permiso->value}.");
        }
    }
}
