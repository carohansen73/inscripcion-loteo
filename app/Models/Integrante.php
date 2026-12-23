<?php

namespace App\Models;

use App\Enums\Vinculo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Integrante del grupo familiar de una inscripción. */
class Integrante extends Model
{
    protected $table = 'integrantes';

    protected $fillable = ['inscripcion_id', 'persona_id', 'vinculo', 'aporta_ingresos'];

    protected function casts(): array
    {
        return ['vinculo' => Vinculo::class, 'aporta_ingresos' => 'boolean'];
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }
}
