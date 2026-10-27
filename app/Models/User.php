<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
        'disabled',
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
            'disabled' => 'boolean',
        ];
    }

    /**
     * TODO BORRAR
     *  ahora con la tabla profile!!!!!!
     *
     */
    public function studentProfile()
    {
        return $this->hasOne(StudentProfile::class);
    }

     /**
     * Perfil del usuario (para alumnos)
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function Profile()
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * Inscripciones pertenecientes al usuario (como alumno)
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function inscriptions()
    {
        return $this->hasMany(Inscription::class);
    }

    /**
     * Inscripciones evaluadas por el usuairo (como administrador)
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function evaluatedInscriptions()
    {
        return $this->hasMany(Inscription::class, 'admin_id');
    }
}
