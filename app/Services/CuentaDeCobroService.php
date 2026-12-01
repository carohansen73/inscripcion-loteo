<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\DocumentSubject;
use App\Enums\HouseholdRelationship;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Enums\ScholarshipType;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\PaymentAccount;
use App\Models\Person;
use App\Models\User;
use App\Support\TitularPosible;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * La cuenta de cobro: CBU e imagen del CBU. Se carga después de que se aprueba una beca y es UNA SOLA por
 * inscripción: sirve para todas las becas aprobadas (Estudio, Transporte o las dos).
 *
 * Quién puede ser el titular: el alumno o su madre o su padre (o tutora o tutor), siempre con nombre, apellido,
 * DNI y CUIL, porque el sistema de subsidios los necesita. Si el titular no está cargado en la inscripción (o
 * le falta algún dato), se le piden al cargar la cuenta; si no estaba, queda vinculado como madre o padre.
 * Un alumno menor de Transporte no puede ser el titular: cobra su madre o su padre (ver `ScholarshipType`).
 *
 * Si el alumno cambia de cuenta se crea una nueva y la anterior se conserva (con su imagen). El CBU se guarda
 * cifrado y nunca se muestra entero: en pantalla salen solo sus últimos cuatro dígitos.
 *
 * Dónde tocar:
 *  - Quién puede ser titular y qué datos se piden: `titulares()`.
 *  - Validación del CBU y de los datos del formulario: `App\Rules\Cbu` y `PaymentAccountRequest`.
 *  - Formatos, tamaño de la imagen y prefijo `014`: tipo de documento `cbu_image` y config/becas.php (`cuenta`).
 */
class CuentaDeCobroService
{
    /** Los datos del titular que tiene que tener cargados para poder guardar la cuenta. */
    public const DATOS_DEL_TITULAR = ['document_number', 'cuil', 'first_name', 'last_name', 'birth_date'];

    public const CODIGO_IMAGEN = 'cbu_image';

    public function __construct(
        private readonly ArchivoSeguroService $archivos,
        private readonly FamiliaService $familia,
    ) {}

    /**
     * ¿Puede cargar la cuenta? Solo si alguna de sus becas está aprobada.
     */
    public function puedeCargar(Inscription $inscripcion): bool
    {
        return $inscripcion->scholarships->contains(fn ($pedida) => $pedida->status === ScholarshipStatus::Aprobada);
    }

    /**
     * Las personas que pueden ser titulares, con lo que falta pedirles. El alumno menor de Transporte no está.
     * Una madre o un padre marcado como ausente tampoco: no hay a quién cargar.
     *
     * @return Collection<int, TitularPosible>
     */
    public function titulares(Inscription $inscripcion): Collection
    {
        $inscripcion->loadMissing(['applicant', 'householdMembers.person']);

        $titulares = collect();

        if (! $this->alumnoNoPuedeSerTitular($inscripcion)) {
            $titulares->push(new TitularPosible(
                DocumentSubject::Alumno,
                'Yo, el alumno',
                $inscripcion->applicant,
                $this->datosQueFaltan($inscripcion->applicant),
            ));
        }

        foreach ([HouseholdRelationship::Madre, HouseholdRelationship::Padre] as $vinculo) {
            $miembro = $inscripcion->householdMembers->first(fn ($miembro) => $miembro->relationship === $vinculo);

            if ($miembro?->is_absent) {
                continue;
            }

            $persona = $miembro?->person;

            $titulares->push(new TitularPosible(
                DocumentSubject::from($vinculo->value),
                $vinculo->enPrimeraPersona().($persona?->full_name ? ' ('.$persona->full_name.')' : ''),
                $persona,
                $persona === null ? self::DATOS_DEL_TITULAR : $this->datosQueFaltan($persona),
            ));
        }

        return $titulares->values();
    }

    /**
     * La cuenta que está cargada hoy, con el CBU enmascarado, o null si todavía no cargó ninguna.
     *
     * @return array{ultimos_digitos: string, titular: ?string, vinculo: ?string, cargada_el: string, imagen_url: ?string, estado: AccountStatus, motivo_rechazo: ?string}|null
     */
    public function cuentaActual(Inscription $inscripcion): ?array
    {
        $cuenta = $inscripcion->paymentAccount()->with(['person', 'document'])->first();

        if ($cuenta === null) {
            return null;
        }

        return [
            'ultimos_digitos' => substr($cuenta->cbu, -4),
            'titular' => $cuenta->person->full_name,
            'vinculo' => $this->vinculoDelTitular($inscripcion, $cuenta->person)?->label(),
            'cargada_el' => $cuenta->created_at->format('d/m/Y'),
            'imagen_url' => $cuenta->document ? route('documentos.mostrar', $cuenta->document) : null,
            'estado' => $cuenta->status,
            'motivo_rechazo' => $cuenta->status === AccountStatus::Rechazada ? $cuenta->rejection_reason : null,
        ];
    }

    /**
     * Lo que ve la administración de la cuenta vigente SIN el permiso `ver_cuentas`: quién es el titular, cuándo la
     * cargó, cómo va la revisión y los últimos cuatro dígitos del CBU (nunca el número entero ni la imagen).
     *
     * @return array{ultimos_digitos: string, titular: ?string, vinculo: ?string, cargada_el: string, estado: AccountStatus, revisada_por: ?string, revisada_el: ?string, motivo_rechazo: ?string}|null
     */
    public function resumenParaAdmin(Inscription $inscripcion): ?array
    {
        $cuenta = $inscripcion->paymentAccount()->with(['person', 'reviewedBy'])->first();

        if ($cuenta === null) {
            return null;
        }

        return [
            'ultimos_digitos' => substr($cuenta->cbu, -4),
            'titular' => $cuenta->person->full_name,
            'vinculo' => $this->vinculoDelTitular($inscripcion, $cuenta->person)?->label(),
            'cargada_el' => $cuenta->created_at->format('d/m/Y'),
            'estado' => $cuenta->status,
            'revisada_por' => $cuenta->reviewedBy?->email,
            'revisada_el' => $cuenta->reviewed_at?->format('d/m/Y H:i'),
            'motivo_rechazo' => $cuenta->status === AccountStatus::Rechazada ? $cuenta->rejection_reason : null,
        ];
    }

    /**
     * Guarda la cuenta nueva: la imagen del CBU, el titular (si hace falta, lo carga o completa sus datos) y deja
     * la cuenta como la vigente de la inscripción. La anterior, si había, no se borra.
     *
     * @param  array<string, mixed>  $datosDelTitular  lo que falta del titular, ya validado por PaymentAccountRequest
     * @param  bool  $cargadaPorLaAdministracion  la cargó un administrador en nombre del alumno (se aclara en el historial)
     *
     * @throws ValidationException si el titular no es de los permitidos, o si el archivo no sirve
     */
    public function guardar(
        Inscription $inscripcion,
        User $actor,
        DocumentSubject $titular,
        string $cbu,
        UploadedFile $imagen,
        array $datosDelTitular,
        bool $cargadaPorLaAdministracion = false,
    ): PaymentAccount {
        $elegido = $this->titulares($inscripcion)->first(fn (TitularPosible $posible) => $posible->clave === $titular)
            ?? throw ValidationException::withMessages(['holder' => 'Elegí quién es el titular de la cuenta.']);

        $tipo = DocumentType::where('code', self::CODIGO_IMAGEN)->firstOrFail();

        try {
            $guardado = $this->archivos->guardar($imagen, $tipo, (int) config('becas.cuenta.imagen_lado_max'), ArchivoSeguroService::carpetaDe($inscripcion));
        } catch (ValidationException $error) {
            // ArchivoSeguroService informa el error en `archivo`; en esta pantalla el campo se llama `imagen`.
            throw ValidationException::withMessages(['imagen' => $error->errors()['archivo'] ?? $error->errors()]);
        }

        try {
            return DB::transaction(function () use ($inscripcion, $actor, $elegido, $cbu, $imagen, $datosDelTitular, $tipo, $guardado, $cargadaPorLaAdministracion) {
                $persona = $this->personaDelTitular($inscripcion, $elegido, $datosDelTitular, $cargadaPorLaAdministracion);

                $documento = Document::create([
                    'document_type_id' => $tipo->id,
                    'person_id' => $persona->id,
                    'subject' => $elegido->clave,
                    'original_name' => Str::limit(basename(str_replace('\\', '/', $imagen->getClientOriginalName())), 200, ''),
                    'uploaded_by' => $actor->id,
                    ...$guardado,
                ]);

                $cuenta = PaymentAccount::create([
                    'person_id' => $persona->id,
                    'cbu' => $cbu,
                    'document_id' => $documento->id,
                    'created_by' => $actor->id,
                ]);

                $inscripcion->forceFill(['payment_account_id' => $cuenta->id])->save();

                // El historial dice quién la cargó y de quién es, pero nunca el CBU.
                InscriptionEvent::create([
                    'inscription_id' => $inscripcion->id,
                    'type' => InscriptionEventType::CuentaCargada,
                    'message' => 'Titular: '.$elegido->clave->label().'.'.($cargadaPorLaAdministracion ? ' Cargada por la administración en nombre del alumno.' : ''),
                    'visible_to_applicant' => false,
                    'actor_id' => $actor->id,
                ]);

                return $cuenta;
            });
        } catch (Throwable $error) {
            // No quedó registrada: se borra la imagen para no dejar huérfanos.
            Storage::disk($guardado['disk'])->delete($guardado['path']);

            throw $error;
        }
    }

    /**
     * Qué muestra "Mi panel": null si no tiene ninguna beca aprobada (no puede cargar la cuenta todavía).
     *
     * @return array{cargada: bool, ultimos_digitos: ?string, titular: ?string, estado: ?AccountStatus, motivo_rechazo: ?string}|null
     */
    public function paraElPanel(?Inscription $inscripcion): ?array
    {
        if ($inscripcion === null || ! $this->puedeCargar($inscripcion)) {
            return null;
        }

        $cuenta = $this->cuentaActual($inscripcion);

        return [
            'cargada' => $cuenta !== null,
            'ultimos_digitos' => $cuenta['ultimos_digitos'] ?? null,
            'titular' => $cuenta['titular'] ?? null,
            'estado' => $cuenta['estado'] ?? null,
            'motivo_rechazo' => $cuenta['motivo_rechazo'] ?? null,
        ];
    }

    /**
     * Alumno menor y la beca aprobada que rige es de las que piden cuenta del madre o padre (Transporte).
     */
    private function alumnoNoPuedeSerTitular(Inscription $inscripcion): bool
    {
        $aprobadas = $inscripcion->scholarships
            ->filter(fn ($pedida) => $pedida->status === ScholarshipStatus::Aprobada)
            ->map(fn ($pedida) => $pedida->scholarship->type());

        return $inscripcion->applicant->isMinor()
            && ScholarshipType::governing($aprobadas)?->cuentaDebeSerDeProgenitorSiEsMenor() === true;
    }

    /**
     * De los datos que necesita el titular, los que esa persona no tiene todavía.
     *
     * @return list<string>
     */
    private function datosQueFaltan(Person $persona): array
    {
        return array_values(array_filter(
            self::DATOS_DEL_TITULAR,
            fn (string $dato) => blank($persona->{$dato}),
        ));
    }

    /**
     * La persona titular lista para guardar: si no estaba cargada se la carga como madre o padre; si le faltaban
     * datos se completan (solo lo que faltaba: lo que ya tenía no se pisa).
     *
     * @param  array<string, mixed>  $datos
     */
    private function personaDelTitular(Inscription $inscripcion, TitularPosible $elegido, array $datos, bool $porAdministracion): Person
    {
        if ($elegido->persona === null) {
            return $this->familia
                ->cargarComoTitular($inscripcion, HouseholdRelationship::from($elegido->clave->value), $datos, $porAdministracion)
                ->person;
        }

        if ($elegido->faltan !== []) {
            $elegido->persona->update(Arr::only($datos, $elegido->faltan));
        }

        return $elegido->persona;
    }

    /**
     * Qué es esa persona del alumno: él mismo, o su madre o su padre.
     */
    private function vinculoDelTitular(Inscription $inscripcion, Person $persona): ?DocumentSubject
    {
        if ($persona->id === $inscripcion->applicant_person_id) {
            return DocumentSubject::Alumno;
        }

        $miembro = $inscripcion->householdMembers()->where('person_id', $persona->id)->first();

        return $miembro === null ? null : DocumentSubject::from($miembro->relationship->value);
    }
}
