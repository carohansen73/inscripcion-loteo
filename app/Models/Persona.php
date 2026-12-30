<?php

namespace App\Models;

use Database\Factories\PersonaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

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

    /** Ids de las inscripciones donde figura, como solicitante, integrante o fiador. */
    public function idsDeInscripciones(): Collection
    {
        return Inscripcion::where('solicitante_id', $this->id)->orWhere('garante_id', $this->id)->pluck('id')
            ->merge(Integrante::where('persona_id', $this->id)->pluck('inscripcion_id'))
            ->unique();
    }

    /** ¿Figura en alguna inscripción que no sea esta? */
    public function estaEnOtraInscripcion(?int $inscripcionId): bool
    {
        return $this->idsDeInscripciones()->reject(fn ($id) => $id === $inscripcionId)->isNotEmpty();
    }

    /** Si figura en más de una inscripción, las marca a todas para que la oficina las revise. */
    public function marcarSiEstaRepetida(): void
    {
        $ids = $this->idsDeInscripciones();

        if ($ids->count() > 1) {
            Inscripcion::whereKey($ids)->update(['revisar_duplicado' => true]);
        }
    }

    /** Borra la persona si no tiene cuenta y ya no figura en ningún lado. */
    public function borrarSiQuedoSuelta(): void
    {
        $seUsa = $this->usuario_id !== null
            || $this->idsDeInscripciones()->isNotEmpty()
            || Ingreso::where('persona_id', $this->id)->exists()
            || Documento::withTrashed()->where('persona_id', $this->id)->exists();

        if (! $seUsa) {
            $this->delete();
        }
    }

    /** Crea o actualiza a un integrante o fiador. Si sus datos son de otro, no se pisan. */
    public static function guardarDeFamiliar(array $datos, int $inscripcionId): self
    {
        $persona = static::firstOrNew(['dni' => $datos['dni']]);

        if (! $persona->exists || ! $persona->esAjena($inscripcionId)) {
            $persona->fill(Arr::only($datos, $persona->getFillable()))->save();
        }

        return $persona;
    }

    /** ¿Ese DNI es de otro y la fecha de nacimiento cargada no es la que figura? */
    public static function fechaNoCoincide(string $dni, string $fecha, ?int $inscripcionId): bool
    {
        $persona = static::where('dni', $dni)->first();

        return $persona !== null
            && $persona->esAjena($inscripcionId)
            && $persona->fecha_nacimiento !== null
            && $persona->fecha_nacimiento->format('Y-m-d') !== $fecha;
    }

    /** ¿Sus datos son de otro? (tiene cuenta propia o figura en otra inscripción): no se deben pisar. */
    public function esAjena(?int $inscripcionId): bool
    {
        return $this->usuario_id !== null || $this->estaEnOtraInscripcion($inscripcionId);
    }

    public function esMenor(): bool
    {
        return $this->fecha_nacimiento !== null && $this->edad() < config('loteo.mayoria_de_edad');
    }

    /** ¿Figura además en otra inscripción de la misma convocatoria? */
    public function estaEnOtraDeLaConvocatoria(Inscripcion $inscripcion): bool
    {
        return Inscripcion::whereKey($this->idsDeInscripciones())
            ->whereKeyNot($inscripcion->id)
            ->where('convocatoria_id', $inscripcion->convocatoria_id)
            ->exists();
    }

    /** Los documentos de menores: alumno regular, y la excepción si además está en otra inscripción. */
    public function admiteDocumento(string $codigo, Inscripcion $inscripcion): bool
    {
        return match ($codigo) {
            'alumno_regular' => $this->esMenor() && $this->edad() >= config('loteo.edad_escolar'),
            'ddjj_excepcion' => $this->esMenor() && $this->estaEnOtraDeLaConvocatoria($inscripcion),
            default => true,
        };
    }

    /** Edad en años cumplidos hoy, o null si no tiene fecha de nacimiento. */
    public function edad(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }
}
