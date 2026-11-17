<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Person;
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
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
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

    /**
     * Todo usuario nace con su persona, porque el DNI vive ahí.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            Person::factory()->for($user)->create();
        });
    }

    /**
     * Le pone ese DNI a la persona del usuario.
     */
    public function withDni(string $dni): static
    {
        return $this->afterCreating(function (User $user) use ($dni) {
            $user->person()->update(['document_number' => $dni]);
        });
    }

    public function admin(): static
    {
        return $this->withRole(UserRole::Admin);
    }

    public function superadmin(): static
    {
        return $this->withRole(UserRole::Superadmin);
    }

    /**
     * Crea los roles y permisos si todavía no existen (corre el seeder, que es idempotente), así los
     * tests no dependen de haberlo corrido antes.
     */
    private function withRole(UserRole $role): static
    {
        return $this->afterCreating(function (User $user) use ($role) {
            (new RoleSeeder)->run();
            $user->assignRole($role);

            // Quien administra siempre tiene nombre y apellido (ver `GestionDeUsuariosService::cambiarRol`).
            $user->person()->update(['first_name' => fake()->firstName(), 'last_name' => fake()->lastName()]);
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
