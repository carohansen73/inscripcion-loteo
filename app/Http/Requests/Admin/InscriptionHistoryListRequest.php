<?php

namespace App\Http\Requests\Admin;

use App\Enums\InscriptionEventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los filtros del historial de inscripciones (en la pantalla de auditoría): ?tipo=...&buscar=...&inscripcion=...&desde=...&hasta=...
 * El acceso lo controla el permiso de la ruta (`ver_auditoria`), por eso `authorize` deja pasar.
 */
class InscriptionHistoryListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['nullable', Rule::in(array_map(fn (InscriptionEventType $tipo) => $tipo->value, InscriptionEventType::cases()))],
            'buscar' => ['nullable', 'string', 'max:100'],
            'inscripcion' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['desde' => 'fecha desde', 'hasta' => 'fecha hasta'];
    }

    /**
     * Los filtros ya validados, sin los vacíos.
     *
     * @return array{tipo?: string, buscar?: string, inscripcion?: string, desde?: string, hasta?: string}
     */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
