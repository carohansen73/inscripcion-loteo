<?php

namespace App\Http\Requests\Admin;

use App\Enums\EstadoCivil;
use App\Rules\Cuil;
use Illuminate\Validation\Rule;

/**
 * Reglas de los campos de una persona cargada por la oficina. Son los de components/inscripcion/persona.blade.php.
 * `$prefijo` es lo que va delante de cada campo: '' (solicitante), 'fiador_' o 'integrantes.0.'.
 */
trait ReglasDePersona
{
    public const CAMPOS_PERSONA = [
        'dni' => 'DNI', 'cuil' => 'CUIL', 'nombre' => 'nombre', 'apellido' => 'apellido',
        'fecha_nacimiento' => 'fecha de nacimiento', 'nacionalidad' => 'nacionalidad', 'estado_civil' => 'estado civil',
        'telefono' => 'teléfono', 'email' => 'email', 'calle' => 'calle', 'numero' => 'número', 'piso' => 'piso',
        'departamento' => 'departamento', 'localidad' => 'localidad',
    ];

    /** @return array<string, array<mixed>> */
    protected function reglasDePersona(string $prefijo = '', bool $nombreObligatorio = true): array
    {
        $dni = (string) data_get($this->all(), $prefijo.'dni');
        $nombre = [$nombreObligatorio ? 'required' : 'nullable', 'string', 'max:100'];

        $reglas = [
            'dni' => ['required', 'regex:/^\d{7,8}$/'],
            'cuil' => ['nullable', new Cuil(preg_match('/^\d{7,8}$/', $dni) ? $dni : null, 'el DNI')],
            'nombre' => $nombre,
            'apellido' => $nombre,
            'fecha_nacimiento' => ['nullable', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'nacionalidad' => ['nullable', 'string', 'max:100'],
            'estado_civil' => ['nullable', Rule::enum(EstadoCivil::class)],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'calle' => ['nullable', 'string', 'max:150'],
            'numero' => ['nullable', 'string', 'max:20'],
            'piso' => ['nullable', 'string', 'max:10'],
            'departamento' => ['nullable', 'string', 'max:10'],
            'localidad' => ['nullable', 'string', 'max:100'],
        ];

        return collect($reglas)->mapWithKeys(fn ($regla, $campo) => [$prefijo.$campo => $regla])->all();
    }

    /** @return array<string, string> */
    protected function nombresDePersona(string $prefijo = '', string $deQuien = ''): array
    {
        return collect(self::CAMPOS_PERSONA)
            ->mapWithKeys(fn ($nombre, $campo) => [$prefijo.$campo => trim($nombre.' '.$deQuien)])
            ->all();
    }

    /** "30.111.222" y "20-30111222-3" se guardan solo con números. */
    protected function soloDigitos(mixed $valor): ?string
    {
        $digitos = is_string($valor) ? preg_replace('/\D/', '', $valor) : '';

        return $digitos === '' ? null : $digitos;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $dni = 'El DNI debe tener 7 u 8 números.';

        return ['dni.regex' => $dni, 'fiador_dni.regex' => $dni, 'integrantes.*.dni.regex' => $dni];
    }
}
