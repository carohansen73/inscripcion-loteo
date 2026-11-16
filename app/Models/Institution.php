<?php

namespace App\Models;

use Database\Factories\InstitutionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    /** @use HasFactory<InstitutionFactory> */
    use HasFactory;

    /** Valor de la opción "Otra" del desplegable: no es una fila, el alumno escribe el nombre. */
    public const OTRA = 'otra';

    /** @var list<string> */
    protected $fillable = [
        'name',
        'is_active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Las instituciones que se ofrecen en el formulario de Estudios: las activas y, si la inscripción ya tenía elegida una
     * que después se desactivó, esa también (para que el alumno no la pierda al editar).
     *
     * @param  Builder<Institution>  $consulta
     */
    public function scopeDisponibles(Builder $consulta, ?int $incluirId = null): void
    {
        $consulta->where(fn (Builder $institucion) => $institucion
            ->where('is_active', true)
            ->when($incluirId !== null, fn (Builder $q) => $q->orWhere('id', $incluirId)));
    }

    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class);
    }
}
