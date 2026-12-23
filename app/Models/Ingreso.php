<?php

namespace App\Models;

use App\Enums\TipoIngreso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ingreso extends Model
{
    protected $table = 'ingresos';

    protected $fillable = ['inscripcion_id', 'persona_id', 'tipo', 'monto_mensual', 'antiguedad_meses'];

    protected function casts(): array
    {
        return ['tipo' => TipoIngreso::class, 'monto_mensual' => 'decimal:2'];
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
