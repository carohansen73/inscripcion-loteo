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
use Illuminate\Database\Eloquent\Relations\HasMany;


class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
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

    /** ¿Es una cuenta de administración (administrador o superadmin)? Esas cuentas no se inscriben. */
    public function tieneRolDeAdministracion(): bool
    {
        return $this->hasAnyRole([UserRole::Admin->value, UserRole::Superadmin->value]);
    }

    /** La persona (DNI y datos personales) de este usuario. */
    public function persona(): HasOne
    {
        return $this->hasOne(Persona::class, 'usuario_id');
    }

    /** Nombre para mostrar: nombre y apellido de la persona, o el email si todavía no los completó. */
    public function getDisplayNameAttribute(): string
    {
        return $this->persona?->nombre_completo ?? $this->email;
    }



public function personas(): HasMany
{
    return $this->hasMany(Persona::class, 'usuario_id');
}
}
