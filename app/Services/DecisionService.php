<?php

namespace App\Services;

use App\Enums\InscriptionEventType;
use App\Enums\ScholarshipStatus;
use App\Mail\EstadoDeInscripcionCambiado;
use App\Models\InscriptionEvent;
use App\Models\InscriptionScholarship;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
 * Dónde tocar:
 *  - Qué estados se pueden decidir y cuáles piden observación: `ScholarshipStatus::decisiones()` y `pideObservacion()`.
 *  - Quién puede decidir: permiso `decidir_becas` y `InscriptionScholarshipPolicy::decidir`.
 *  - El texto del mail: App\Mail\EstadoDeInscripcionCambiado.
 */
class DecisionService
{
    public function decidir(
        InscriptionScholarship $becaPedida,
        User $administrador,
        ScholarshipStatus $nuevoEstado,
        ?string $observacion,
        ?string $notaInterna,
    ): void {
        $observacion = filled($observacion) ? trim($observacion) : null;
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
