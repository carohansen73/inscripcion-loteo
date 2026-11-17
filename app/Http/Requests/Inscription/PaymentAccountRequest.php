<?php

namespace App\Http\Requests\Inscription;

use App\Enums\DocumentSubject;
use App\Models\Inscription;
use App\Rules\Cbu;
use App\Rules\Cuil;
use App\Services\CuentaDeCobroService;
use App\Services\InscriptionService;
use App\Support\TitularPosible;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validación de la cuenta de cobro: titular, CBU, imagen del CBU y, si el titular no está cargado o le faltan
 * datos, DNI, CUIL, nombre, apellido y fecha de nacimiento (solo se piden los que faltan: ver `CuentaDeCobroService::titulares`).
 *
 * El formato real de la imagen y su tamaño los controla ArchivoSeguroService; acá solo se corta lo que es
 * evidentemente demasiado grande.
 */
class PaymentAccountRequest extends FormRequest
{
    private ?Inscription $inscripcion = null;

    public function authorize(): bool
    {
        return $this->user()->can('cargarCuenta', Inscription::class);
    }

    /**
     * El CBU, el DNI y el CUIL se guardan solo con números: se aceptan espacios o guiones al escribirlos.
     */
    protected function prepareForValidation(): void
    {
        foreach (['cbu', 'document_number', 'cuil'] as $campo) {
            if ($this->filled($campo)) {
                $this->merge([$campo => preg_replace('/\D/', '', (string) $this->input($campo))]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $titulares = app(CuentaDeCobroService::class)->titulares($this->inscripcion());

        $reglas = [
            'holder' => ['required', Rule::enum(DocumentSubject::class)->only($titulares->map->clave->all())],
            'cbu' => ['required', new Cbu],
            'imagen' => ['required', 'file', 'max:'.config('becas.documentos.foto_max_kb')],
        ];

        $elegido = $titulares->first(fn (TitularPosible $posible) => $posible->clave->value === $this->input('holder'));

        // Sin titular válido ya falla `holder`: no hay datos que pedir.
        foreach ($elegido?->faltan ?? [] as $dato) {
            $reglas[$dato] = match ($dato) {
                'document_number' => ['required', 'regex:/^\d{7,8}$/', Rule::notIn($this->dnisYaCargados())],
                'cuil' => ['required', new Cuil($elegido->persona?->document_number ?? $this->input('document_number'))],
                // Si esa persona ya existía en el sistema, tiene que coincidir con la que figura (ver `IdentificacionDePersonasService`).
                'birth_date' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
                default => ['required', 'string', 'max:100'],
            };
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'holder' => 'titular',
            'cbu' => 'CBU',
            'imagen' => 'imagen del CBU',
            'document_number' => 'DNI',
            'cuil' => 'CUIL',
            'first_name' => 'nombre',
            'last_name' => 'apellido',
            'birth_date' => 'fecha de nacimiento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'holder.required' => 'Elegí quién es el titular de la cuenta.',
            'holder.enum' => 'Elegí quién es el titular de la cuenta.',
            'imagen.required' => 'Subí la imagen del CBU.',
            'imagen.file' => 'No pudimos recibir el archivo. Probá de nuevo.',
            'imagen.max' => 'El archivo pesa demasiado.',
            'document_number.regex' => 'El DNI debe tener 7 u 8 números, sin puntos.',
            'document_number.not_in' => 'Ese DNI ya está cargado en tu inscripción (es el tuyo o el de otro familiar).',
        ];
    }

    /**
     * DNI del alumno y de todos los familiares de la inscripción: el titular que se carga ahora no puede ser
     * ninguno de ellos (si ya estuviera cargado, se elige de la lista en vez de escribirlo).
     *
     * @return list<string>
     */
    private function dnisYaCargados(): array
    {
        $inscripcion = $this->inscripcion()->loadMissing(['applicant', 'householdMembers.person']);

        return $inscripcion->householdMembers
            ->map(fn ($miembro) => $miembro->person?->document_number)
            ->push($inscripcion->applicant->document_number)
            ->filter()
            ->values()
            ->all();
    }

    public function inscripcion(): Inscription
    {
        return $this->inscripcion ??= app(InscriptionService::class)->currentFor($this->user());
    }
}
