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

    protected $fillable = [
        'nombre',
        'apertura',
        'cierre',
        'cerrada_manualmente',
        'listado_publicado',
        'listado_publicado_at',
        'listado_estados' => 'array',
    ];

    protected function casts(): array
    {
        return [
            'apertura' => 'datetime',
            'cierre' => 'datetime',
            'cerrada_manualmente' => 'boolean',
            'listado_publicado' => 'boolean',
            'listado_publicado_at' => 'datetime',
        ];
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class);
    }

    /** ¿Está abierta la inscripción en este momento? */
    public function estaAbierta(): bool
    {
        if ($this->cerrada_manualmente) {
            return false;
        }

        return now()->between($this->apertura, $this->cierre);
    }

    /** La convocatoria vigente: la última cargada. */
    public static function vigente(): ?self
    {
        return static::query()->latest('apertura')->first();
    }
}
