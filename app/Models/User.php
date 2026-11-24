<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Atributos que deben ser casteados por Laravel.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'disabled_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    public function disable(): void
    {
        $this->forceFill(['disabled_at' => now()])->save();
    }

    public function enable(): void
    {
        $this->forceFill(['disabled_at' => null])->save();
    }

    /**
     * ¿Es una cuenta de administración (administrador o superadmin)? Esas cuentas no se inscriben a las becas:
     * podrían aprobarse a sí mismas.
     */
    public function tieneRolDeAdministracion(): bool
    {
        return $this->hasAnyRole([UserRole::Admin->value, UserRole::Superadmin->value]);
    }

    /**
     * Su rol de administración (Administrador o Superadmin), o null si es una cuenta de alumno. Sirve para marcar las
     * cuentas de administración en Personas.
     */
    public function rolDeAdministracion(): ?UserRole
    {
        return match (true) {
            $this->hasRole(UserRole::Superadmin->value) => UserRole::Superadmin,
            $this->hasRole(UserRole::Admin->value) => UserRole::Admin,
            default => null,
        };
    }

    /**
     * ¿Tiene alguna inscripción, de cualquier convocatoria (también las que se dio de baja)? Quien tiene una no puede
     * ser administrador.
     */
    public function tieneInscripciones(): bool
    {
        return $this->person?->inscriptions()->withTrashed()->exists() ?? false;
    }

    /**
     * Persona (con DNI y datos fijos) que corresponde a este usuario.
     */
    public function person(): HasOne
    {
        return $this->hasOne(Person::class);
    }

    /**
     * Nombre para mostrar: "Nombre Apellido" de la persona, o el email si todavía no lo completó.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->person?->full_name ?? $this->email;
    }
}
