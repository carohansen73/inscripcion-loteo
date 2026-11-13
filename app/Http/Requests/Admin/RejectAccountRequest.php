<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * El motivo con el que se rechaza una cuenta de cobro (lo lee el alumno). El permiso y que la cuenta sea la
 * vigente de esa inscripción se controlan en el controller, con la policy.
 */
class RejectAccountRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'motivo del rechazo'];
    }
}
