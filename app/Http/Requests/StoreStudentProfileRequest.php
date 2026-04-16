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
        return [
            //user_id lo saco porque no lo completa el usuairo
            'phone' => 'required|string|max:20',
            'birthday' => 'required|date',
            'marital_state' => 'required|string|max:50',
            'occupation' => 'required|string|max:100',
            'income' => 'nullable|numeric|min:0',

            'street' => 'required|string|max:255',
            'number' => 'required|string|max:10',
            'floor' => 'nullable|string|max:10',
            'apartment' => 'nullable|string|max:10',
            'city' => 'required|string|max:255',
            'postcode' => 'nullable|string|max:10',

            'cuil' => 'nullable|string|max:15',
            'front_document' => 'nullable|image|mimes:jpg,jpeg,png,webp,jfif|max:5120',
            'back_document' => 'nullable|image|mimes:jpg,jpeg,png,webp,jfif|max:5120',
        ];
    }
}
