<?php

namespace App\Http\Requests;

use App\Services\ParentProfileService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreParentProfileRequest extends FormRequest
{
    /**
     * Solo el dueño de la inscripción puede cargar a sus progenitores.
     */
    public function authorize(): bool
    {
        return $this->route('inscription')->user_id === $this->user()->id;
    }

    /**
     * Si el progenitor está ausente se pide motivo y certificado; si no, sus datos personales.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'parent_type' => ['required', Rule::in(ParentProfileService::TYPES)],
            'is_absent' => ['nullable', 'boolean'],
        ];

        if ($this->boolean('is_absent')) {
            return $rules + [
                'absence_reason' => ['required', Rule::in(['fallecido', 'no_relacion'])],
                'absence_certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ];
        }

        return $rules + [
            'name' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'dni' => ['required', 'string', 'max:20', Rule::notIn([$this->user()->dni])],
            'cuil' => ['required', 'string', 'max:15'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'phone' => ['nullable', 'string', 'max:20'],
            'marital_state' => ['nullable', 'string', 'max:50'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'income' => ['nullable', 'numeric', 'min:0'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:10'],
            'floor' => ['nullable', 'string', 'max:10'],
            'apartment' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'postcode' => ['nullable', 'string', 'max:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.not_in' => 'El DNI del progenitor no puede ser el suyo.',
            'absence_reason.required' => 'Indique el motivo de la ausencia.',
        ];
    }

    /**
     * El certificado es obligatorio al declarar un progenitor ausente, salvo que ya se haya subido.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->boolean('is_absent') || $this->hasFile('absence_certificate')) {
                    return;
                }

                $alreadyUploaded = app(ParentProfileService::class)
                    ->hasAbsenceCertificate($this->user(), $this->input('parent_type'));

                if (! $alreadyUploaded) {
                    $validator->errors()->add('absence_certificate', 'Adjunte el certificado que acredita la ausencia.');
                }
            },
        ];
    }
}
