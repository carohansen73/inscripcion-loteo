<?php

namespace App\Models;

use App\Enums\TipoIngreso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\Rule;

class Ingreso extends Model
{
    protected $table = 'ingresos';

    protected $fillable = ['inscripcion_id', 'persona_id', 'tipo', 'monto_mensual', 'antiguedad_meses'];

    protected function casts(): array
    {
        return ['tipo' => TipoIngreso::class, 'monto_mensual' => 'decimal:2'];
    }

    /** Controles de una lista de ingresos. `campo` es su nombre en el pedido, ej. "ingresos". */
    public static function reglas(string $campo): array
    {
        return [
            $campo => ['required', 'array', 'max:5'],
            "$campo.*.tipo" => ['required', Rule::enum(TipoIngreso::class)],
            "$campo.*.monto_mensual" => ['required', 'numeric', 'min:1', 'max:999999999'],
            "$campo.*.antiguedad_meses" => ['required', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** Deja los montos como se guardan: "350.000,50" pasa a "350000.50". */
    public static function normalizarLista(mixed $ingresos): array
    {
        return collect($ingresos)->map(function ($ingreso) {
            $ingreso = (array) $ingreso;
            // Los puntos seguidos de tres números son de miles; el resto, decimales.
            $monto = preg_replace('/\.(?=\d{3}(\D|$))/', '', (string) ($ingreso['monto_mensual'] ?? ''));
            $ingreso['monto_mensual'] = str_replace(',', '.', $monto);

            return $ingreso;
        })->values()->all();
    }

    /** Como lo espera el formulario: el monto con coma decimal. */
    public function paraFormulario(): array
    {
        return [
            'tipo' => $this->tipo->value,
            'monto_mensual' => str_replace(',00', '', number_format((float) $this->monto_mensual, 2, ',', '')),
            'antiguedad_meses' => $this->antiguedad_meses,
        ];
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
