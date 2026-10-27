<?php

namespace App\Http\Requests;

use App\Models\Inscription;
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

        // El controller no tipa el parámetro, así que la ruta trae el id y no el modelo
        $inscription = $this->route('inscription');
        if (! $inscription instanceof Inscription) {
            $inscription = Inscription::findOrFail($inscription);
        }
        $isStudy = $inscription->scholarship->code === 'E';

        if ($isStudy) {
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
