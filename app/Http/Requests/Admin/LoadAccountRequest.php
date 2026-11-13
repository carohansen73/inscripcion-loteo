<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Inscription\PaymentAccountRequest;
use App\Models\Inscription;

/**
 * Validación de la cuenta de cobro que un administrador carga en nombre del alumno. Las reglas son las mismas que
 * cuando la carga el alumno (`PaymentAccountRequest`: titular, CBU, imagen y los datos que falten del titular); lo
 * que cambia es de dónde sale la inscripción (la de la URL, no la del usuario logueado) y quién puede (la policy
 * `cargarCuentaDelAlumno`: permiso `cargar_cuentas`, inscripción enviada y con una beca aprobada).
 */
class LoadAccountRequest extends PaymentAccountRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cargarCuentaDelAlumno', $this->inscripcion());
    }

    public function inscripcion(): Inscription
    {
        return $this->route('inscription');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'document_number.not_in' => 'Ese DNI ya está cargado en esta inscripción (es el del alumno o el de otro familiar).',
        ];
    }
}
