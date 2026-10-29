<?php

namespace App\Enums;

/**
 * Roles del sistema. Un usuario tiene uno solo; el superadmin hace todo lo del admin y además
 * gestiona usuarios y configuración.
 */
enum UserRole: string
{
    case Member = 'member';
    case Admin = 'admin';
    case Superadmin = 'superadmin';

    /**
     * Roles que pueden entrar al panel de administración (para `role:...` en las rutas).
     */
    public static function adminPanel(): string
    {
        return self::Admin->value.'|'.self::Superadmin->value;
    }
}
