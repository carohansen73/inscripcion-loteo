<?php

namespace App\Http\Requests\Admin;

use App\Enums\DocumentAppliesTo;
use App\Enums\DocumentSubject;
use App\Enums\FormStep;
use App\Enums\ScholarshipType;
use App\Models\DocumentRequirement;
use App\Services\GestionDeRequisitosService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Los datos para agregar o editar un requisito de documento (la misma para las dos pantallas: al editar va
 * `{requirement}` en la ruta). El acceso lo controla el permiso de la ruta (`gestionar_requisitos`).
 *
 * Al agregar, el "lugar" llega como `beca|persona|paso` (por ejemplo `study|alumno|estudios`) y tiene que ser una
 * combinación que el formulario realmente tiene. Al editar solo se cambia lo demás: a quién y en qué paso no.
 */
class SaveRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function esNuevo(): bool
    {
        return ! $this->route('requirement') instanceof DocumentRequirement;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'is_required' => ['nullable', 'boolean'],
            'applies_to' => ['required', Rule::enum(DocumentAppliesTo::class)],
            'help_text' => ['nullable', 'string', 'max:500'],
            'sort' => ['nullable', 'integer', 'between:0,65535'],
        ];

        if ($this->esNuevo()) {
            $reglas['lugar'] = ['required', 'string'];
            $reglas['document_type_id'] = ['required', 'integer', 'exists:document_types,id'];
        }

        return $reglas;
    }

    /**
     * La combinación elegida tiene que existir en el formulario y el requisito no puede estar ya. Se revisa solo si
     * lo demás está bien.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->esNuevo() || $validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->lugar() === null) {
                    $validator->errors()->add('lugar', 'Elegí a quién se le pide y en qué paso.');

                    return;
                }

                [$beca, $sujeto] = $this->lugar();

                if (app(GestionDeRequisitosService::class)->yaExiste($beca, (int) $this->input('document_type_id'), $sujeto)) {
                    $validator->errors()->add('document_type_id', 'Ese documento ya se pide a esa persona en esa beca. Editá el que ya está.');
                }
            },
        ];
    }

    /**
     * La combinación elegida al agregar: la beca, a quién y en qué paso. Null si no es una combinación del formulario.
     *
     * @return array{0: ScholarshipType, 1: DocumentSubject, 2: FormStep}|null
     */
    public function lugar(): ?array
    {
        $partes = explode('|', (string) $this->input('lugar'));

        if (count($partes) !== 3) {
            return null;
        }

        $beca = ScholarshipType::tryFrom($partes[0]);
        $sujeto = DocumentSubject::tryFrom($partes[1]);
        $paso = FormStep::tryFrom($partes[2]);

        if ($beca === null || $sujeto === null || $paso === null || ! $beca->admiteDocumentoEn($sujeto, $paso)) {
            return null;
        }

        return [$beca, $sujeto, $paso];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lugar' => 'a quién y en qué paso',
            'document_type_id' => 'documento',
            'applies_to' => 'cuándo se pide',
            'help_text' => 'texto de ayuda',
            'sort' => 'orden',
        ];
    }
}
