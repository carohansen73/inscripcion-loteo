<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Persona;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /** Todo usuario nace con su persona, porque el DNI vive ahí. */
    public function configure(): static
    {
        return $this->afterCreating(function (User $usuario) {
            Persona::factory()->for($usuario, 'usuario')->create();
        });
    }

    /** Le pone ese DNI a la persona del usuario. */
    public function conDni(string $dni): static
    {
        return $this->afterCreating(function (User $usuario) use ($dni) {
            $usuario->persona()->update(['dni' => $dni]);
        });
    }

    public function admin(): static
    {
        return $this->conRol(UserRole::Admin);
    }

    public function superadmin(): static
    {
        return $this->conRol(UserRole::Superadmin);
    }

    /** Crea los roles y permisos si todavía no existen, así los tests no dependen de haber corrido el seeder. */
    private function conRol(UserRole $rol): static
    {
        return $this->afterCreating(function (User $usuario) use ($rol) {
            (new RoleSeeder)->run();
            $usuario->assignRole($rol);
        });
    }

    public function sinVerificar(): static
    {
        return $this->state(fn (array $atributos) => ['email_verified_at' => null]);
    }
}
