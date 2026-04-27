<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicStudyRequest extends FormRequest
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
        $inscription = $this->route('inscription');

        $rules = [
            'career' => 'required|string|max:255',
            'career_year' => 'required|integer|min:1',
            'establishment' => 'required|string',
            'establishment_city' => 'required|string',
            'ticket_price' => 'nullable',
            'living_place' => 'required|string',
            'owns_car' => 'required|boolean',
        ];

        $requiredFiles = \App\Models\RequiredFile::where('scholarship_id', $inscription->scholarship_id)
            ->where('step', 2)
            ->with('fileType')
            ->get();

        foreach ($requiredFiles as $file) {
            $rules["files.{$file->fileType->name}"] = 'nullable|file|mimetypes:image/jpeg,image/png,application/pdf|max:5120';
        }

        return $rules;
    }

}
