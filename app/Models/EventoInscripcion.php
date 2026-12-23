<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoInscripcion extends Model
{
    public const CREATED_AT = 'fecha';

    public const UPDATED_AT = null;

    protected $table = 'eventos_inscripcion';

    protected $fillable = ['inscripcion_id', 'tipo', 'desde', 'hasta', 'mensaje', 'visible_para_solicitante', 'actor_id'];

    protected function casts(): array
    {
        return ['visible_para_solicitante' => 'boolean', 'fecha' => 'datetime'];
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
