<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStudentProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'cuil' => 'required|string|max:15',
            'name' => 'required|string|max:100',
            'lastname' => 'required|string|max:100',

            'phone' => 'required|string|max:20',
            'birthday' => 'required|date',

            'city' => 'required|string|max:255',
            'postcode' => 'nullable|string|max:10',

            'front_document' => 'nullable|image|mimes:jpg,jpeg,png,webp,jfif|max:5120',
            'back_document' => 'nullable|image|mimes:jpg,jpeg,png,webp,jfif|max:5120',
        ];

        // La inscripción llega como modelo (el controller la tipa), define qué campos se exigen
        if ($this->route('inscription')->scholarship->code === 'E') {
            $rules = array_merge($rules, [
                'marital_state' => 'required|string|max:50',
                'occupation'    => 'required|string|max:100',
                'income'        => 'nullable|numeric|min:0',
                'street'        => 'required|string|max:255',
                'number'        => 'required|string|max:10',
                'floor'         => 'nullable|string|max:10',
                'apartment'     => 'nullable|string|max:10',
            ]);
        }

        return $rules;
    }
}
