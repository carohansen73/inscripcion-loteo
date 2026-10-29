<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        // 'name',
        // 'lastname',
        'dni',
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
     * Perfil del usuario (para alumnos)
     *
     * @return HasOne
     */
    public function profile()
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Nombre para mostrar: "Nombre Apellido" del perfil, o el email si todavía no lo completó.
     */
    public function getDisplayNameAttribute(): string
    {
        $profile = $this->profile;

        return $profile ? trim("{$profile->name} {$profile->lastname}") : $this->email;
    }

    /**
     * Inscripciones pertenecientes al usuario (como alumno)
     *
     * @return HasMany
     */
    public function inscriptions()
    {
        return $this->hasMany(Inscription::class);
    }

    /**
     * Inscripciones evaluadas por el usuairo (como administrador)
     *
     * @return HasMany
     */
    public function evaluatedInscriptions()
    {
        return $this->hasMany(Inscription::class, 'admin_id');
    }
}
