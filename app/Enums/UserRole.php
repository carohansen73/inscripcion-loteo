<?php

namespace App\Enums;

/**
 * Roles del sistema (tabla `roles` de Spatie). Un usuario tiene uno solo.
 *
 * Para agregar uno: sumar el `case`, correr `php84 artisan db:seed --class=RoleSeeder` en cada entorno y, si debe
 * entrar al panel, darle el permiso `AccederAlPanel` en `UserPermission::paraRol()`.
 * Nunca escribir los nombres como texto suelto en el código: usar siempre `UserRole::X`.
 */
enum UserRole: string
{
    case Ciudadano = 'ciudadano';
    case Admin = 'administrador';
    case Superadmin = 'superadmin';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ciudadano => 'Ciudadano',
            self::Admin => 'Administrador',
            self::Superadmin => 'Superadmin',
        };
    }
}
