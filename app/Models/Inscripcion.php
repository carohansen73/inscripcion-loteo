<?php

namespace App\Models;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Inscripcion extends Model
{
    protected $table = 'inscripciones';

    protected $fillable = [
        'numero', 'convocatoria_id', 'solicitante_id', 'garante_id', 'estado', 'canal', 'cargada_por',
        'fecha_aceptacion_pliego', 'fecha_envio', 'mensaje_oficina', 'revisar_duplicado',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoInscripcion::class,
            'canal' => CanalInscripcion::class,
            'fecha_aceptacion_pliego' => 'datetime',
            'fecha_envio' => 'datetime',
            'revisar_duplicado' => 'boolean',
        ];
    }

    /** Borra los ingresos y archivos de alguien que se quitó, y la persona si no se usa en otro lado. */
    public function borrarDatosDe(Persona $persona): void
    {
        $this->ingresos()->where('persona_id', $persona->id)->delete();

        foreach ($this->documentos()->withTrashed()->where('persona_id', $persona->id)->get() as $documento) {
            Storage::disk($documento->disco)->delete($documento->ruta);
            $documento->forceDelete();
        }

        $persona->borrarSiQuedoSuelta();
    }

    public function convocatoria(): BelongsTo
    {
        return $this->belongsTo(Convocatoria::class);
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'solicitante_id');
    }

    public function garante(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'garante_id');
    }

    public function integrantes(): HasMany
    {
        return $this->hasMany(Integrante::class);
    }

    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class);
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoInscripcion::class);
    }
}
