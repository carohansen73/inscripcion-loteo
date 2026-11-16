<?php

namespace App\Enums;

/**
 * Roles del sistema. Un usuario tiene uno solo; el superadmin hace todo lo del admin y además
 * gestiona usuarios y configuración.
 *
 * Los roles viven en la tabla `roles` (spatie) y este enum es la lista de nombres que usa el código.
 * Para agregar un rol nuevo:
 *   1. Agregar el `case` acá.
 *   2. Correr `php artisan db:seed --class=RoleSeeder` en cada entorno (crea la fila en `roles`;
 *      es idempotente). No hace falta insertarlo a mano en la base.
 *   3. Si debe entrar al panel de administración, sumarlo en `adminPanel()`.
 * Nunca escribir los nombres como texto suelto en el código: usar siempre `UserRole::X`.
 */
enum UserRole: string
{
    case Member = 'member';
    case Admin = 'admin';
    case Superadmin = 'superadmin';

    /**
     * Cómo se muestra el rol en las pantallas.
     */
    public function label(): string
    {
        return match ($this) {
            self::Member => 'Alumno',
            self::Admin => 'Administrador',
            self::Superadmin => 'Superadmin',
        };
    }

    /**
     * Roles que pueden entrar al panel de administración (para `role:...` en las rutas).
     */
    public static function adminPanel(): string
    {
        return self::Admin->value.'|'.self::Superadmin->value;
    }
}
