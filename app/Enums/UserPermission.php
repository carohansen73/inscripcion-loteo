<?php

namespace App\Enums;

/**
 * Permisos del sistema. Las pantallas y acciones del panel de administración se autorizan con
 * permisos, NO con roles: un rol es solo un paquete de permisos (ver `paraRol()`). Así se puede
 * dar un permiso suelto a un usuario, o crear uno de solo lectura, sin tocar código.
 *
 * Para agregar un permiso:
 *   1. Agregar el `case` acá y decir en `paraRol()` qué roles lo traen.
 *   2. Correr `php artisan db:seed --class=RoleSeeder` en cada entorno (crea el permiso y se lo da
 *      a los roles; es idempotente y no le saca permisos a nadie).
 *   3. Proteger la ruta con `permission:...` (ver routes/web.php) y, si va en el menú, sumar su
 *      enlace con `@can` en resources/views/layouts/admin.blade.php.
 * Nunca escribir los nombres como texto suelto en el código: usar siempre `UserPermission::X`.
 */
enum UserPermission: string
{
    case AccederAlPanel = 'acceder_al_panel';
    case VerInscripciones = 'ver_inscripciones';
    case RevisarDocumentos = 'revisar_documentos';
    case DecidirBecas = 'decidir_becas';
    case VerBorradores = 'ver_borradores';
    case HabilitarBorradores = 'habilitar_borradores';

    /** Ver el CBU completo y la imagen de una cuenta de cobro, y verificarla o rechazarla. Hoy, solo el superadmin. */
    case VerCuentas = 'ver_cuentas';

    /** Cargar la cuenta de cobro en nombre de un alumno (queda en el historial). Hoy, solo el superadmin. */
    case CargarCuentas = 'cargar_cuentas';

    /** Descargar el CSV con los CBU de todas las cuentas de cobro, para el sistema de subsidios. Hoy, solo el superadmin. */
    case ExportarCuentas = 'exportar_cuentas';

    /** Registrar administradores, cambiar el rol de un usuario y habilitar o deshabilitar cuentas. Solo el superadmin. */
    case GestionarUsuarios = 'gestionar_usuarios';

    /**
     * Qué permisos trae cada rol por defecto. El superadmin tiene todos.
     *
     * @return list<self>
     */
    public static function paraRol(UserRole $rol): array
    {
        return match ($rol) {
            UserRole::Member => [],
            UserRole::Admin => [self::AccederAlPanel, self::VerInscripciones, self::RevisarDocumentos, self::DecidirBecas],
            UserRole::Superadmin => self::cases(),
        };
    }
}
