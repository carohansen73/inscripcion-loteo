<?php

namespace App\Models;

use Database\Factories\PersonaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cualquier persona de una inscripción: solicitante, integrante del grupo familiar o garante.
 * Solo el solicitante tiene cuenta (`usuario`).
 */
class Persona extends Model
{
    /** @use HasFactory<PersonaFactory> */
    use HasFactory;

    protected $table = 'personas';

    protected $fillable = [
        'dni', 'cuil', 'nombre', 'apellido', 'fecha_nacimiento', 'nacionalidad', 'estado_civil',
        'telefono', 'email', 'localidad', 'calle', 'numero', 'piso', 'departamento',
    ];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** Inscripciones en las que esta persona es la solicitante. */
    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'solicitante_id');
    }

    public function getNombreCompletoAttribute(): ?string
    {
        $nombre = trim(($this->nombre ?? '').' '.($this->apellido ?? ''));

        return $nombre === '' ? null : $nombre;
    }

    /** Edad en años cumplidos hoy, o null si no tiene fecha de nacimiento. */
    public function edad(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }
}
