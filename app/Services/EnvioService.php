<?php

namespace App\Services;

use App\Enums\FamilySlot;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Exceptions\InscriptionNotAllowedException;
use App\Mail\InscripcionEnviada;
use App\Models\Inscription;
use App\Models\InscriptionEvent;
use App\Models\Person;
use App\Models\User;
use App\Support\ResumenDePaso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * "Revisar y enviar": dice qué le falta a la inscripción y la envía cuando está completa.
 *
 * Un paso está completo cuando tiene todos los datos obligatorios y todos sus documentos obligatorios.
 * Al enviar, las becas que estaban en borrador (o "incompleta") pasan a `en_revision`, se guarda una
 * copia de lo enviado (`snapshot`) y queda en el historial. Desde ahí el alumno ya no puede editar.
 *
 * Dónde tocar:
 *  - Qué datos son obligatorios en cada paso: los *_OBLIGATORIOS de abajo y los métodos `...Completo`.
 *    Tienen que coincidir con los `required` de cada FormRequest (IdentityRequest, StudiesRequest,
 *    ExtraRequest, FamilyMemberRequest): si agregás un campo obligatorio allá, sumalo acá.
 *  - Qué documentos son obligatorios: tabla `document_requirements` (ver DocumentosService).
 *  - Qué se guarda como copia de lo enviado: fotografia().
 *  - El mail de confirmación: App\Mail\InscripcionEnviada.
 */
class EnvioService
{
    /** Datos del alumno (en `people`) sin los cuales no se puede enviar. */
    private const ALUMNO_OBLIGATORIO = [
        'first_name', 'last_name', 'cuil', 'birth_date', 'sex', 'marital_status', 'phone', 'street', 'street_number', 'city',
    ];

    /** Datos de madre o padre, o tutora o tutor (en `people`). */
    private const FAMILIAR_OBLIGATORIO = [
        'first_name', 'last_name', 'cuil', 'birth_date', 'sex', 'street', 'street_number', 'city',
    ];

    public function __construct(
        private readonly InscriptionService $inscripciones,
        private readonly FamiliaService $familia,
        private readonly DocumentosService $documentos,
    ) {}

    /**
     * Cómo está cada paso del formulario que tiene esta inscripción (clave del paso => resumen).
     *
     * @return array<string, ResumenDePaso>
     */
    public function revisar(Inscription $inscripcion): array
    {
        $tipo = $this->inscripciones->tipoQueRige($inscripcion);
        $faltantes = $this->documentos->faltantes($inscripcion)->groupBy(fn ($pedido) => $pedido->paso->value);

        $claves = ['identidad', 'estudios'];

        foreach ($this->familia->casillerosAPedir($inscripcion) as $casillero) {
            $claves[] = $casillero->value;
        }

        if ($tipo?->pideDatosExtra()) {
            $claves[] = 'extra';
        }

        $resumen = [];

        foreach ($claves as $clave) {
            $resumen[$clave] = new ResumenDePaso(
                $clave,
                $this->datosCompletos($inscripcion, $clave),
                $faltantes->get($clave, collect()),
            );
        }

        return $resumen;
    }

    /**
     * Las claves de los pasos que ya están completos (para tildarlos en la barra de progreso).
     *
     * @return list<string>
     */
    public function pasosCompletos(Inscription $inscripcion): array
    {
        return collect($this->revisar($inscripcion))
            ->filter(fn (ResumenDePaso $paso) => $paso->estaCompleto())
            ->keys()
            ->all();
    }

    public function estaCompleta(Inscription $inscripcion): bool
    {
        return collect($this->revisar($inscripcion))->every(fn (ResumenDePaso $paso) => $paso->estaCompleto());
    }

    /**
     * Envía la inscripción: las becas editables pasan a `en_revision`.
     *
     * @throws InscriptionNotAllowedException si todavía falta algo
     */
    public function enviar(User $actor, Inscription $inscripcion): void
    {
        if (! $this->estaCompleta($inscripcion)) {
            throw new InscriptionNotAllowedException('Todavía faltan datos o documentos. Revisá la lista y completalos.');
        }

        DB::transaction(function () use ($actor, $inscripcion) {
            // Se envía de a una beca: la que el alumno está completando (la otra tiene su propio formulario y su propio envío).
            $editables = collect([$this->inscripciones->becaActiva($inscripcion)])
                ->filter(fn ($becaPedida) => $becaPedida !== null && in_array($becaPedida->status, [ScholarshipStatus::Borrador, ScholarshipStatus::Incompleta], true));

            foreach ($editables as $becaPedida) {
                $desde = $becaPedida->status;

                // Si venía de "incompleta" es una corrección: se marca para que la administración la vea.
                $becaPedida->forceFill([
                    'status' => ScholarshipStatus::EnRevision,
                    'corrected_at' => $desde === ScholarshipStatus::Incompleta ? now() : null,
                ])->save();

                InscriptionEvent::create([
                    'inscription_id' => $inscripcion->id,
                    'inscription_scholarship_id' => $becaPedida->id,
                    'type' => InscriptionEventType::CambioDeEstado,
                    'from_value' => $desde->value,
                    'to_value' => ScholarshipStatus::EnRevision->value,
                    'visible_to_applicant' => true,
                    'actor_id' => $actor->id,
                ]);
            }

            $inscripcion->forceFill([
                'reference' => $inscripcion->reference ?? sprintf('BEC-%d-%06d', $inscripcion->call->year, $inscripcion->id),
                'submitted_at' => now(),
                'snapshot' => $this->fotografia($inscripcion),
            ])->save();
        });

        // Envía mail de confirmacion de envío de inscripción al estudiante.
        $this->mandarConfirmacion($inscripcion);
    }

    /**
     * Mail de confirmación por la cola. Si no se puede encolar, la inscripción ya quedó enviada:
     * se registra el error y el alumno sigue, sin ver un fallo de algo que sí salió bien.
     */
    private function mandarConfirmacion(Inscription $inscripcion): void
    {
        $email = $inscripcion->applicant->user?->email;

        if ($email === null) {
            return;
        }

        try {
            Mail::to($email)->queue(new InscripcionEnviada($inscripcion));
        } catch (Throwable $error) {
            report($error);
        }
    }

    private function datosCompletos(Inscription $inscripcion, string $clave): bool
    {
        $tipo = $this->inscripciones->tipoQueRige($inscripcion);

        return match ($clave) {
            'identidad' => $this->personaCompleta($inscripcion->applicant, self::ALUMNO_OBLIGATORIO),
            'estudios' => $this->estudiosCompletos($inscripcion),
            'extra' => $this->lleno($inscripcion->housing)
                && $inscripcion->has_vehicle !== null
                && $this->lleno($inscripcion->occupation)
                && $inscripcion->declared_income !== null,
            default => $this->familiarCompleto($inscripcion, FamilySlot::from($clave), $tipo?->asksParentIncome() === true),
        };
    }

    private function estudiosCompletos(Inscription $inscripcion): bool
    {
        $tipo = $this->inscripciones->tipoQueRige($inscripcion);

        if (! $this->lleno($inscripcion->career) || $inscripcion->institution_id === null) {
            return false;
        }

        if ($tipo?->pideAnioYCiudad() && (! $this->lleno($inscripcion->career_year) || ! $this->lleno($inscripcion->establishment_city))) {
            return false;
        }

        return ! $this->inscripciones->pideValorDelPasaje($inscripcion) || $inscripcion->ticket_price !== null;
    }

    private function familiarCompleto(Inscription $inscripcion, FamilySlot $casillero, bool $pideIngresos): bool
    {
        $miembro = $this->familia->obtener($inscripcion, $casillero);

        if ($miembro === null) {
            return false;
        }

        // Madre o padre que no está: alcanza con decir el motivo.
        if ($miembro->is_absent) {
            return $miembro->absence_reason !== null;
        }

        if (! $this->personaCompleta($miembro->person, self::FAMILIAR_OBLIGATORIO)) {
            return false;
        }

        return ! $pideIngresos || ($this->lleno($miembro->occupation) && $miembro->declared_income !== null);
    }

    /**
     * @param  list<string>  $campos
     */
    private function personaCompleta(?Person $persona, array $campos): bool
    {
        if ($persona === null) {
            return false;
        }

        foreach ($campos as $campo) {
            if (! $this->lleno($persona->{$campo})) {
                return false;
            }
        }

        return true;
    }

    private function lleno(mixed $valor): bool
    {
        return $valor !== null && $valor !== '';
    }

    /**
     * Copia de lo que el alumno envió, para poder ver después qué se mandó aunque luego lo cambie.
     *
     * @return array<string, mixed>
     */
    private function fotografia(Inscription $inscripcion): array
    {
        $datosDePersona = ['document_number', 'cuil', 'first_name', 'last_name', 'birth_date', 'sex', 'marital_status', 'phone', 'email', 'street', 'street_number', 'floor', 'apartment', 'city', 'postal_code'];

        return [
            'enviada_el' => now()->toIso8601String(),
            'alumno' => $inscripcion->applicant->only($datosDePersona),
            'inscripcion' => $inscripcion->only(['career', 'career_year', 'institution_id', 'establishment_city', 'housing', 'has_vehicle', 'ticket_price', 'occupation', 'declared_income']),
            'becas' => $inscripcion->scholarships()->with('scholarship')->get()
                ->filter(fn ($becaPedida) => $becaPedida->status->isRequested())
                ->map(fn ($becaPedida) => $becaPedida->scholarship->code)
                ->values()
                ->all(),
            'familia' => $inscripcion->householdMembers()->with('person')->get()
                ->map(fn ($miembro) => [
                    'vinculo' => $miembro->relationship->value,
                    'ausente' => $miembro->is_absent,
                    'motivo' => $miembro->absence_reason?->value,
                    'ocupacion' => $miembro->occupation,
                    'ingresos' => $miembro->declared_income,
                    'persona' => $miembro->person?->only($datosDePersona),
                ])
                ->all(),
            'documentos' => $this->documentos->pedidos($inscripcion, todasLasPedidas: true)
                ->filter(fn ($pedido) => $pedido->documento !== null)
                ->map(fn ($pedido) => [
                    'documento_id' => $pedido->documento->id,
                    'tipo' => $pedido->tipo->code,
                    'sujeto' => $pedido->sujeto->value,
                    'persona_id' => $pedido->persona?->id,
                    'nombre_original' => $pedido->documento->original_name,
                ])
                ->values()
                ->all(),
        ];
    }
}
