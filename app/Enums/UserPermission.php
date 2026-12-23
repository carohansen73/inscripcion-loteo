<?php

namespace App\Enums;

/**
 * Permisos del sistema. Las pantallas del panel se autorizan con permisos, no con roles: un rol es un paquete de
 * permisos (ver `paraRol()`).
 *
 * Para agregar uno: sumar el `case`, decir en `paraRol()` qué roles lo traen, correr
 * `php84 artisan db:seed --class=RoleSeeder` y proteger la ruta con `permission:...`.
 * Nunca escribir los nombres como texto suelto en el código: usar siempre `UserPermission::X`.
 */
enum UserPermission: string
{
    case AccederAlPanel = 'acceder_al_panel';
    case VerInscripciones = 'ver_inscripciones';
    case RevisarInscripciones = 'revisar_inscripciones';
    case CargarPresenciales = 'cargar_presenciales';
    case ExportarListados = 'exportar_listados';
    case GestionarConvocatorias = 'gestionar_convocatorias';
    case GestionarUsuarios = 'gestionar_usuarios';
    case VerAuditoria = 'ver_auditoria';

    public function etiqueta(): string
    {
        return match ($this) {
            self::AccederAlPanel => 'Entrar al panel de administración',
            self::VerInscripciones => 'Ver las inscripciones y sus documentos',
            self::RevisarInscripciones => 'Cambiar el estado de las inscripciones',
            self::CargarPresenciales => 'Cargar inscripciones presenciales',
            self::ExportarListados => 'Exportar listados',
            self::GestionarConvocatorias => 'Gestionar las fechas de la convocatoria',
            self::GestionarUsuarios => 'Gestionar usuarios',
            self::VerAuditoria => 'Ver la auditoría',
        };
    }

    /**
     * Qué permisos trae cada rol por defecto. El superadmin tiene todos.
     *
     * @return list<self>
     */
    public static function paraRol(UserRole $rol): array
    {
        return match ($rol) {
            UserRole::Ciudadano => [],
            UserRole::Admin => [self::AccederAlPanel, self::VerInscripciones, self::RevisarInscripciones, self::CargarPresenciales, self::ExportarListados],
            UserRole::Superadmin => self::cases(),
        };
    }
}
