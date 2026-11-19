<?php

namespace App\Http\Requests\Admin;

use App\Enums\ScholarshipStatus;
use App\Services\DetalleAdminService;
use App\Services\DocumentosService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * La decisión sobre una beca: qué se decide (aprobar, pedir correcciones o rechazar), la observación que lee
 * el alumno (obligatoria si pide correcciones o rechaza) y la nota interna (opcional). El permiso y que la beca
 * esté enviada se controlan en el controller, con la policy.
 *
 * Si se piden correcciones y hay documentos rechazados, la observación no es obligatoria: el sistema arma sola la lista
 * (ver `DecisionService`) y el administrador puede sumar un comentario.
 */
class DecideScholarshipRequest extends FormRequest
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
        $pidenObservacion = array_map(
            fn (ScholarshipStatus $estado) => $estado->value,
            array_filter(ScholarshipStatus::decisiones(), fn (ScholarshipStatus $estado) => $estado->pideObservacion()),
        );

        return [
            'decision' => ['required', Rule::in(array_map(fn (ScholarshipStatus $estado) => $estado->value, ScholarshipStatus::decisiones()))],
            'observation' => ['nullable', 'string', 'max:1000', Rule::requiredIf(fn () => in_array($this->input('decision'), $pidenObservacion, true) && ! $this->alcanzaConLosDocumentos())],
            'internal_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => 'decisión',
            'observation' => 'observación para el alumno',
            'internal_note' => 'nota interna',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'observation.required' => 'Escribí la observación para el alumno: qué tiene que corregir o por qué no se aprobó.',
        ];
    }

    /** Al pedir correcciones con documentos rechazados, la lista de esos documentos ya es la observación. */
    private function alcanzaConLosDocumentos(): bool
    {
        return $this->input('decision') === ScholarshipStatus::Incompleta->value
            && app(DocumentosService::class)->rechazados($this->route('inscription'), $this->route('scholarship')->scholarship->type())->isNotEmpty();
    }

    /** Si algo falla, vuelve a la decisión de esa beca (al final de la ficha) y no al principio de la página. */
    protected function getRedirectUrl(): string
    {
        return DetalleAdminService::url($this->route('inscription'), $this->route('scholarship')->scholarship->type(), 'beca-'.$this->route('scholarship')->id);
    }

    public function decision(): ScholarshipStatus
    {
        return ScholarshipStatus::from($this->validated('decision'));
    }
}
