<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Persona;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crea un administrador o un superadmin desde la consola. Es la forma de crear el primer superadmin en el servidor.
 *
 *   php84 artisan loteo:crear-administrador persona@tresarroyos.gov.ar --rol=superadmin
 *
 * Pide DNI, nombre, apellido y la clave (oculta, dos veces: nunca por argumento, para que no quede en el historial).
 * Si el email ya existe, solo le asigna el rol.
 */
class CrearAdministrador extends Command
{
    protected $signature = 'loteo:crear-administrador
        {email : Email con el que va a entrar}
        {--rol=administrador : administrador o superadmin}';

    protected $description = 'Crea un administrador o un superadmin (o le da ese rol a un usuario que ya existe)';

    public function handle(): int
    {
        $rol = UserRole::tryFrom((string) $this->option('rol'));

        if (! in_array($rol, [UserRole::Admin, UserRole::Superadmin], true)) {
            $this->components->error('El rol tiene que ser "administrador" o "superadmin".');

            return self::FAILURE;
        }

        (new RoleSeeder)->run();

        $email = mb_strtolower((string) $this->argument('email'));
        $usuario = User::where('email', $email)->first();

        if ($usuario) {
            $this->components->info('Ese email ya tiene cuenta: solo se le asigna el rol.');
            $usuario->syncRoles([$rol]);
            $this->components->info("Listo: {$email} ahora es {$rol->value}.");

            return self::SUCCESS;
        }

        $datos = [
            'email' => $email,
            'dni' => preg_replace('/[\s.]/', '', (string) $this->ask('DNI (solo números)')),
            'nombre' => (string) $this->ask('Nombre'),
            'apellido' => (string) $this->ask('Apellido'),
            'password' => (string) $this->secret('Clave (mínimo 8 caracteres)'),
        ];

        if ($datos['password'] !== (string) $this->secret('Repetí la clave')) {
            $this->components->error('Las dos claves no coinciden. No se creó nada.');

            return self::FAILURE;
        }

        $validador = Validator::make($datos, [
            'email' => ['required', 'email', 'unique:users,email'],
            'dni' => ['required', 'regex:/^\d{7,8}$/', 'unique:personas,dni'],
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $mensaje) {
                $this->components->error($mensaje);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($datos, $rol) {
            $usuario = User::create(['email' => $datos['email'], 'password' => $datos['password']]);
            $usuario->forceFill(['email_verified_at' => now()])->save();

            Persona::create([
                'dni' => $datos['dni'],
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'email' => $datos['email'],
            ])->usuario()->associate($usuario)->save();

            $usuario->assignRole($rol);
        });

        $this->components->info("Listo: se creó {$email} como {$rol->value}, con el email ya verificado.");

        return self::SUCCESS;
    }
}
