<?php

namespace App\Services;

use App\Enums\DocumentSubject;
use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Mail\EstadoDeInscripcionCambiado;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\User;
use App\Support\PedidoDeDocumento;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * La decisión de un administrador sobre una beca ya enviada: aprobarla, pedir correcciones ("incompleta")
 * o rechazarla, con una observación que lee el alumno (qué falta corregir, o el motivo) y una nota interna
 * que solo ve la administración.
 *
 * Guarda solo quién decidió y cuándo (`decided_by`, `decided_at`): el administrador no tiene que hacer nada
 * más para que quede registrado. Cada decisión queda en el historial y le llega un mail al alumno. Se puede
 * volver a decidir (por ejemplo, corregir un error): la última decisión es la que vale.
 *
 * Si el administrador guarda de nuevo sin cambiar el estado ni la observación (solo la nota interna), no se
 * repite el evento ni el mail: el alumno no se entera de algo que no le cambia nada.
 *
 * Documentos rechazados: rechazar un documento no avisa ni habilita nada. Al **pedir correcciones**, el sistema agrega solo
 * a la observación la lista de documentos rechazados con su motivo (un único mail con todo, y el alumno recién entonces
 * puede reemplazarlos); el administrador puede sumar su propio comentario. Y **no se puede aprobar** una beca mientras haya
 * documentos rechazados. En cambio, documentos sin revisar no impiden nada.
 *
 * Al decidir se borra la marca "corregida" (`corrected_at`): ya se atendió lo que el alumno corrigió.
 *
 * Dónde tocar:
 *  - Qué estados se pueden decidir y cuáles piden observación: `ScholarshipStatus::decisiones()` y `pideObservacion()`.
 *  - Quién puede decidir: permiso `decidir_becas` y `InscriptionScholarshipPolicy::decidir`.
 *  - El texto del mail: App\Mail\EstadoDeInscripcionCambiado.
 */
class DecisionService
{
    /** Cómo empieza la lista de documentos rechazados que se agrega a la observación. */
    public const ENCABEZADO_DE_DOCUMENTOS = 'Documentos para corregir:';

    public function __construct(private readonly DocumentosService $documentos) {}

    /**
     * @throws ValidationException si se quiere aprobar con documentos rechazados
     */
    public function decidir(
        InscriptionScholarship $becaPedida,
        User $administrador,
        ScholarshipStatus $nuevoEstado,
        ?string $observacion,
        ?string $notaInterna,
    ): void {
        // Solo los documentos de ESTA beca: Estudio y Transporte se revisan por separado.
        $rechazados = $this->documentos->rechazados($becaPedida->inscription, $becaPedida->scholarship->type());

        if ($nuevoEstado === ScholarshipStatus::Aprobada && $rechazados->isNotEmpty()) {
            throw ValidationException::withMessages(['decision' => sprintf(
                'No se puede aprobar: hay %s. Pedí correcciones al alumno, o aprobá esos documentos si ya están bien.',
                $rechazados->count() === 1 ? '1 documento rechazado' : $rechazados->count().' documentos rechazados',
            )]);
        }

        $observacion = $this->conLaListaDeRechazados(self::sinListaDeDocumentos($observacion), $nuevoEstado, $rechazados);
        $notaInterna = filled($notaInterna) ? trim($notaInterna) : null;

        $cambiaParaElAlumno = $becaPedida->status !== $nuevoEstado || $becaPedida->decision_reason !== $observacion;

        DB::transaction(function () use ($becaPedida, $administrador, $nuevoEstado, $observacion, $notaInterna, $cambiaParaElAlumno) {
            $anterior = $becaPedida->status;

            if (! $cambiaParaElAlumno) {
                $becaPedida->forceFill(['admin_note' => $notaInterna])->save();

                return;
            }

            $becaPedida->forceFill([
                'status' => $nuevoEstado,
                'decided_by' => $administrador->id,
                'decided_at' => now(),
                'corrected_at' => null,
                'decision_reason' => $observacion,
                'admin_note' => $notaInterna,
            ])->save();

            InscriptionEvent::create([
                'inscription_id' => $becaPedida->inscription_id,
                'inscription_scholarship_id' => $becaPedida->id,
                'type' => $nuevoEstado === ScholarshipStatus::Incompleta
                    ? InscriptionEventType::CambiosPedidos
                    : InscriptionEventType::BecaDecidida,
                'from_value' => $anterior->value,
                'to_value' => $nuevoEstado->value,
                'message' => $observacion,
                // La observación es para el alumno; quién la escribió no se le muestra (ver la pantalla del alumno).
                'visible_to_applicant' => true,
                'actor_id' => $administrador->id,
            ]);
        });

        if ($cambiaParaElAlumno) {
            $this->avisarAlAlumno($becaPedida, $observacion);
        }
    }

    /**
     * Al pedir correcciones, suma a lo que escribió el administrador la lista de documentos rechazados con su motivo.
     *
     * @param  Collection<int, PedidoDeDocumento>  $rechazados
     */
    private function conLaListaDeRechazados(?string $comentario, ScholarshipStatus $estado, Collection $rechazados): ?string
    {
        if ($estado !== ScholarshipStatus::Incompleta || $rechazados->isEmpty()) {
            return $comentario;
        }

        $lineas = $rechazados->map(function (PedidoDeDocumento $pedido) {
            // El nombre de la persona solo cuando aclara de quién es (un hijo, la madre o el padre), no el del propio alumno.
            $deQuien = $pedido->sujeto !== DocumentSubject::Alumno && $pedido->persona?->full_name ? ' de '.$pedido->persona->full_name : '';

            return '- '.$pedido->tipo->name.$deQuien.': '.($pedido->documento->rejection_reason ?: 'sin motivo');
        })->implode("\n");

        return trim(($comentario ? $comentario."\n\n" : '').self::ENCABEZADO_DE_DOCUMENTOS."\n".$lineas);
    }

    /**
     * La observación sin la lista de documentos que agrega el sistema (para que, al volver a guardar, no se duplique).
     */
    public static function sinListaDeDocumentos(?string $observacion): ?string
    {
        if (blank($observacion)) {
            return null;
        }

        $comentario = trim(explode(self::ENCABEZADO_DE_DOCUMENTOS, $observacion)[0]);

        return $comentario === '' ? null : $comentario;
    }

    /**
     * Mail por la cola. Si no se puede encolar, la decisión ya quedó guardada: se registra el error y el
     * administrador sigue, sin ver un fallo de algo que sí salió bien.
     */
    private function avisarAlAlumno(InscriptionScholarship $becaPedida, ?string $observacion): void
    {
        $inscripcion = $becaPedida->inscription;
        $email = $inscripcion->applicant->user?->email;

        if ($email === null) {
            return;
        }

        try {
            Mail::to($email)->queue(new EstadoDeInscripcionCambiado($inscripcion, $becaPedida->refresh(), $observacion));
        } catch (Throwable $error) {
            report($error);
        }
    }
}
