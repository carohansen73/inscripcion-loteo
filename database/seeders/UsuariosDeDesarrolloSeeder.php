<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Person;
use App\Models\User;
use App\Services\UserRegistrationService;
use Illuminate\Database\Seeder;

/**
 * Crea un admin y un superadmin para probar el panel en el entorno local.
 *
 * No está en `DatabaseSeeder` a propósito: se corre a mano (`php artisan db:seed --class=UsuariosDeDesarrolloSeeder`)
 * y se niega a correr fuera de local, para no dejar usuarios con claves conocidas en un servidor real.
 *
 * Dónde tocar: el email y la clave de cada uno van en el .env (ver `usuarios_de_desarrollo` en config/becas.php).
 * Se puede correr todas las veces que haga falta: si el usuario ya existe, se le deja el rol y se le pone la
 * clave que tenga el .env en ese momento (así, cambiarla en el .env y volver a correr el seeder alcanza).
 */
class UsuariosDeDesarrolloSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->error('Este seeder solo corre en local: crea usuarios con claves de prueba.');

            return;
        }

        $this->call(RoleSeeder::class);

        $rolDe = ['admin' => UserRole::Admin, 'superadmin' => UserRole::Superadmin];

        foreach ($rolDe as $clave => $rol) {
            $datos = config("becas.usuarios_de_desarrollo.{$clave}");

            if (blank($datos['email'] ?? null) || blank($datos['password'] ?? null)) {
                $this->command?->warn("Falta el email o la clave de {$clave} en el .env: no se crea.");

                continue;
            }

            $this->crear($rol, $datos);
            $this->command?->info("Listo: {$clave} ({$datos['email']}).");
        }
    }

    /**
     * @param  array{email: string, password: string, dni: string, nombre: string}  $datos
     */
    private function crear(UserRole $rol, array $datos): void
    {
        $usuario = User::firstOrNew(['email' => $datos['email']]);
        $usuario->password = $datos['password'];
        $usuario->email_verified_at ??= now();
        $usuario->disabled_at = null;
        $usuario->save();

        // El DNI vive en la persona. Si el usuario ya tenía una, se respeta.
        if ($usuario->person === null) {
            Person::create([
                'document_type' => UserRegistrationService::DOCUMENT_TYPE,
                'document_number' => $datos['dni'],
                'first_name' => $datos['nombre'],
                'last_name' => 'de prueba',
            ])->user()->associate($usuario)->save();
        }

        // Solo el rol que corresponde (sin dejarle el de alumno).
        $usuario->syncRoles([$rol->value]);
    }
}
