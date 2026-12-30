<?php

namespace App\Http\Requests;

use App\Models\Ingreso;
use Illuminate\Foundation\Http\FormRequest;

/** Controles del paso "Ingresos" (los de quien se inscribe). Llega { ingresos: [ {...}, {...} ] }. */
class IngresosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->persona !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['ingresos' => Ingreso::normalizarLista($this->input('ingresos'))]);
    }

    public function rules(): array
    {
        return Ingreso::reglas('ingresos');
    }

    public function messages(): array
    {
        return ['ingresos.required' => 'Cargá al menos un ingreso.'];
    }

    public function attributes(): array
    {
        return [
            'ingresos.*.tipo' => 'tipo de ingreso',
            'ingresos.*.monto_mensual' => 'ingreso mensual',
            'ingresos.*.antiguedad_meses' => 'antigüedad',
        ];
    }
}
