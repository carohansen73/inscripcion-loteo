<?php

namespace App\Models;

use App\Enums\EstadoDocumento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Archivo subido. Vive en un disco privado: solo se descarga a través de una ruta con permisos. */
class Documento extends Model
{
    use SoftDeletes;

    protected $table = 'documentos';

    protected $fillable = [
        'inscripcion_id', 'tipo_documento_id', 'persona_id', 'disco', 'ruta', 'nombre_original', 'mime', 'tamano_kb',
        'estado', 'revisado_por', 'fecha_revision', 'motivo_rechazo', 'subido_por',
    ];

    protected function casts(): array
    {
        return ['estado' => EstadoDocumento::class, 'fecha_revision' => 'datetime'];
    }

    public function inscripcion(): BelongsTo
    {
        return $this->belongsTo(Inscripcion::class);
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }
}
