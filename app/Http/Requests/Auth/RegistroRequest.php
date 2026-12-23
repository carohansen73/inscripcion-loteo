<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\RegistroService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** El DNI se guarda solo con dígitos: "30.111.222" y "30111222" son la misma persona. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => preg_replace('/[\s.]/', '', (string) $this->input('dni')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Repetido solo si ya tiene cuenta: una persona declarada por otro (sin usuario) puede registrarse.
            'dni' => [
                'required',
                'regex:/^\d{7,8}$/',
                Rule::unique('personas', 'dni')->where(fn (Builder $query) => $query->whereNotNull('usuario_id')),
            ],
            // Con esta fecha se comprueba que sos vos si tu DNI ya estaba cargado por un familiar (ver `after()`).
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * Si el DNI ya estaba cargado por un familiar, la fecha de nacimiento tiene que coincidir. El aviso no dice qué
     * falló: así no se puede ir probando fechas para ver qué hay cargado.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! app(RegistroService::class)->fechaCoincide((string) $this->input('dni'), (string) $this->input('fecha_nacimiento'))) {
                    $validator->errors()->add('fecha_nacimiento', 'No pudimos validar tus datos. Revisá lo que cargaste o escribinos a '.config('loteo.mails.contacto').'.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
            'fecha_nacimiento.required' => 'Escribí tu fecha de nacimiento.',
            'fecha_nacimiento.date_format' => 'Escribí tu fecha de nacimiento completa.',
            'fecha_nacimiento.before' => 'La fecha de nacimiento tiene que ser anterior a hoy.',
            'fecha_nacimiento.after' => 'Revisá la fecha de nacimiento.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['fecha_nacimiento' => 'fecha de nacimiento'];
    }
}
