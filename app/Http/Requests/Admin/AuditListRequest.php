<?php

namespace App\Http\Requests\Admin;

use App\Enums\AuditEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los filtros de la pantalla de auditoría (llegan en la URL: ?evento=...&buscar=...&desde=...&hasta=...). El acceso lo
 * controla el permiso de la ruta (`ver_auditoria`), por eso `authorize` deja pasar.
 */
class AuditListRequest extends FormRequest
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
            'evento' => ['nullable', Rule::in(array_map(fn (AuditEvent $evento) => $evento->value, AuditEvent::cases()))],
            'buscar' => ['nullable', 'string', 'max:100'],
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
     * @return array{evento?: string, buscar?: string, desde?: string, hasta?: string}
     */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => $valor !== null && $valor !== '');
    }
}
