<?php

namespace App\Models;

use Database\Factories\ConvocatoriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Convocatoria extends Model
{
    /** @use HasFactory<ConvocatoriaFactory> */
    use HasFactory;

    protected $table = 'convocatorias';

    protected $fillable = ['nombre', 'apertura', 'cierre'];

    protected function casts(): array
    {
        return ['apertura' => 'datetime', 'cierre' => 'datetime'];
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }

    /** ¿Está abierta la inscripción en este momento? */
    public function estaAbierta(): bool
    {
        return now()->between($this->apertura, $this->cierre);
    }

    /** La convocatoria vigente: la última cargada. */
    public static function vigente(): ?self
    {
        return static::query()->latest('apertura')->first();
    }
}
