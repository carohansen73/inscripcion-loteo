<?php

namespace Database\Seeders;

use App\Enums\UserPermission;
use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Crea los roles y los permisos, y le da a cada rol los suyos por defecto (UserPermission::paraRol).
     * Idempotente: se puede correr todas las veces que haga falta. Solo suma permisos, nunca quita.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (UserPermission::cases() as $permiso) {
            Permission::findOrCreate($permiso->value, 'web');
        }

        foreach (UserRole::cases() as $rol) {
            Role::findOrCreate($rol->value, 'web')
                ->givePermissionTo(array_map(fn (UserPermission $permiso) => $permiso->value, UserPermission::paraRol($rol)));
        }
    }
}
