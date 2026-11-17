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

    /** Ver el CBU completo y la imagen de una cuenta de cobro, y verificarla o rechazarla. Por defecto, solo el superadmin; se le puede dar a un administrador desde Usuarios → Permisos. */
    case VerCuentas = 'ver_cuentas';

    /** Cargar la cuenta de cobro en nombre de un alumno (queda en el historial). Por defecto, solo el superadmin; se le puede dar a un administrador desde Usuarios → Permisos. */
    case CargarCuentas = 'cargar_cuentas';

    /** Descargar el CSV con los CBU de todas las cuentas de cobro, para el sistema de subsidios. Por defecto, solo el superadmin; se le puede dar a un administrador desde Usuarios → Permisos. */
    case ExportarCuentas = 'exportar_cuentas';

    /** Registrar administradores, cambiar el rol de un usuario y habilitar o deshabilitar cuentas. Solo el superadmin. */
    case GestionarUsuarios = 'gestionar_usuarios';

    /** Crear la convocatoria del año y cambiar las fechas de inscripción y de seguimiento. Por defecto nadie lo trae (ni el administrador): el superadmin se lo da, por usuario, a quien maneja las fechas. */
    case GestionarConvocatorias = 'gestionar_convocatorias';

    /** Agregar, editar, activar o desactivar y unificar las instituciones del listado de Estudios. Lo trae todo administrador: no es delicado. */
    case GestionarInstituciones = 'gestionar_instituciones';

    /** Cambiar qué documentos se piden a cada beca (y a quién y en qué paso) y los tipos de documento. Por defecto nadie lo trae: el superadmin se lo da, por usuario, a quien corresponda. */
    case GestionarRequisitos = 'gestionar_requisitos';

    /** Ver la auditoría: quién hizo cada cambio importante (usuarios, roles, permisos, fechas y descargas). Por defecto, solo el superadmin; se le puede dar a un administrador. */
    case VerAuditoria = 'ver_auditoria';

    /** Buscar a cualquier persona cargada en el sistema (también familiares sin cuenta) y corregir su nombre y fecha de nacimiento. Por defecto nadie lo trae: el superadmin se lo da, por usuario, a quien atiende los reclamos. */
    case GestionarPersonas = 'gestionar_personas';

    /**
     * El nombre del permiso para mostrar en la pantalla de permisos.
     */
    public function label(): string
    {
        return match ($this) {
            self::AccederAlPanel => 'Entrar al panel de administración',
            self::VerInscripciones => 'Ver las inscripciones',
            self::RevisarDocumentos => 'Revisar documentos',
            self::DecidirBecas => 'Decidir las becas',
            self::VerBorradores => 'Ver los borradores',
            self::HabilitarBorradores => 'Habilitar borradores',
            self::VerCuentas => 'Ver y revisar las cuentas de cobro',
            self::CargarCuentas => 'Cargar la cuenta de cobro por el alumno',
            self::ExportarCuentas => 'Exportar las cuentas de cobro',
            self::GestionarUsuarios => 'Gestionar usuarios',
            self::GestionarConvocatorias => 'Gestionar las convocatorias',
            self::GestionarInstituciones => 'Gestionar las instituciones',
            self::GestionarRequisitos => 'Gestionar los requisitos de documentos',
            self::VerAuditoria => 'Ver la auditoría',
            self::GestionarPersonas => 'Buscar y corregir personas',
        };
    }

    /**
     * Qué permite hacer, en una frase.
     */
    public function descripcion(): string
    {
        return match ($this) {
            self::AccederAlPanel => 'Entrar al panel de administración.',
            self::VerInscripciones => 'Ver los listados y el detalle de las inscripciones, y descargar los informes en Excel.',
            self::RevisarDocumentos => 'Aprobar o rechazar los documentos que subió el alumno.',
            self::DecidirBecas => 'Aprobar, pedir correcciones o rechazar cada beca.',
            self::VerBorradores => 'Ver quiénes empezaron una inscripción y no la enviaron.',
            self::HabilitarBorradores => 'Dejar que un alumno complete y envíe un borrador después del cierre.',
            self::VerCuentas => 'Ver el CBU completo y la imagen de una cuenta, y verificarla o rechazarla.',
            self::CargarCuentas => 'Cargar la cuenta de cobro en nombre de un alumno.',
            self::ExportarCuentas => 'Descargar el archivo con los CBU de todas las cuentas, para el sistema de subsidios.',
            self::GestionarUsuarios => 'Registrar administradores, cambiar roles y habilitar o deshabilitar cuentas.',
            self::GestionarConvocatorias => 'Crear la convocatoria del año y cambiar las fechas de inscripción y de seguimiento.',
            self::VerAuditoria => 'Ver quién hizo cada cambio importante: usuarios, roles, permisos, fechas de las convocatorias y descargas.',
            self::GestionarInstituciones => 'Agregar, editar, activar o desactivar y unificar las instituciones del listado de Estudios.',
            self::GestionarRequisitos => 'Cambiar qué documentos se piden a cada beca, a quién y en qué paso, y agregar tipos de documento.',
            self::GestionarPersonas => 'Buscar por DNI o nombre a cualquier persona cargada (también familiares sin cuenta), ver en qué inscripciones aparece y corregir su nombre y fecha de nacimiento si se cargaron mal.',
        };
    }

    /**
     * ¿Toca datos de cobro (el CBU)? Esos permisos se avisan en la pantalla de permisos.
     */
    public function esSensible(): bool
    {
        return in_array($this, [self::VerCuentas, self::CargarCuentas, self::ExportarCuentas], true);
    }

    /**
     * Los permisos que el superadmin puede dar a un administrador, uno por uno. Quedan afuera "entrar al panel" (lo da
     * el rol) y "gestionar usuarios" (solo se obtiene siendo superadmin).
     *
     * @return list<self>
     */
    public static function asignables(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $permiso) => ! in_array($permiso, [self::AccederAlPanel, self::GestionarUsuarios], true),
        ));
    }

    /**
     * Qué permisos trae cada rol por defecto. El superadmin tiene todos.
     *
     * @return list<self>
     */
    public static function paraRol(UserRole $rol): array
    {
        return match ($rol) {
            UserRole::Member => [],
            UserRole::Admin => [self::AccederAlPanel, self::VerInscripciones, self::RevisarDocumentos, self::DecidirBecas, self::GestionarInstituciones],
            UserRole::Superadmin => self::cases(),
        };
    }
}
