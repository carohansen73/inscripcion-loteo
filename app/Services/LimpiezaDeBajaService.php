<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Inscription;
use App\Models\Person;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Borra los datos de una inscripción cuando el alumno se dio de baja de TODAS sus becas, para no ocupar lugar en el
 * servidor. Si más adelante se vuelve a inscribir, empieza de cero.
 *
 * SE BORRA: los archivos y documentos del año, la familia cargada, los datos escritos en la inscripción (carrera,
 * institución, vivienda, ingresos, pasaje, la copia del envío...), los documentos de la persona (DNI, plan de
 * estudios, comprobante de ausencia) y los familiares que quedaron sin ningún uso.
 *
 * SE CONSERVA PARA LA AUDITORÍA: la fila de la inscripción (referencia, convocatoria, alumno, fecha de envío), sus becas
 * con el estado "retirada", el historial (`inscription_events`) y la cuenta y los datos personales del alumno.
 *
 * Una persona NO pierde sus documentos si todavía se usa en otro lado: otra inscripción viva suya (otro año, aunque
 * esté aprobada o rechazada), la inscripción de un hermano que comparte madre o padre, o una cuenta de cobro.
 *
 * Dónde tocar: `columnasDeDatos` si se agrega un dato nuevo a la inscripción; `enUso` si aparece otro lugar que
 * dependa de una persona.
 */
class LimpiezaDeBajaService
{
    /** Columnas de `inscriptions` con lo que escribió el alumno. Lo demás (referencia, convocatoria, fechas) queda. */
    private const COLUMNAS_DE_DATOS = [
        'career', 'career_year', 'institution_id', 'establishment_city', 'housing', 'has_vehicle',
        'ticket_price', 'occupation', 'declared_income', 'snapshot', 'applicant_note',
    ];

    /**
     * Limpia la inscripción (es seguro repetirlo). Los archivos se borran del disco recién cuando se confirma la
     * transacción: si algo falla, no se pierden archivos de un registro que sigue existiendo.
     */
    public function limpiar(Inscription $inscripcion): void
    {
        $archivos = [];

        DB::transaction(function () use ($inscripcion, &$archivos) {
            // Documentos del año.
            foreach ($inscripcion->documents()->withTrashed()->get() as $documento) {
                $archivos[] = $this->borrarDocumento($documento);
            }

            // Familia cargada: se anota quiénes eran antes de borrar el vínculo.
            $familiares = $inscripcion->householdMembers()->pluck('person_id')->filter()->unique()->all();
            $inscripcion->householdMembers()->delete();

            // Datos escritos en la inscripción y motivos de decisión (los ve el alumno, no hacen falta).
            $inscripcion->forceFill(array_fill_keys(self::COLUMNAS_DE_DATOS, null))->save();
            $inscripcion->scholarships()->update(['decision_reason' => null]);

            // Documentos del alumno y de sus familiares, si no se usan en otro lado.
            foreach (array_merge([$inscripcion->applicant_person_id], $familiares) as $personaId) {
                $persona = Person::withTrashed()->find($personaId);

                if ($persona === null || $this->enUso($persona, $inscripcion)) {
                    continue;
                }

                foreach ($persona->documents()->withTrashed()->get() as $documento) {
                    $archivos[] = $this->borrarDocumento($documento);
                }
            }

            // Familiares que quedaron sin ningún uso: se borra la persona entera (el alumno nunca se borra).
            foreach ($familiares as $personaId) {
                $persona = Person::withTrashed()->find($personaId);

                if ($persona !== null && $personaId !== $inscripcion->applicant_person_id && ! $this->enUso($persona, $inscripcion)) {
                    $persona->forceDelete();
                }
            }
        });

        // Si estamos dentro de otra transacción (la baja), espera a que esa se confirme.
        DB::afterCommit(function () use ($archivos) {
            foreach ($archivos as [$disco, $ruta]) {
                Storage::disk($disco)->delete($ruta);
            }
        });
    }

    /**
     * ¿Se sigue usando a esta persona? Sí si tiene cuenta propia, una cuenta de cobro, una inscripción viva
     * (no eliminada) como alumna, o figura como familiar en alguna inscripción (la de un hermano, por ejemplo).
     */
    private function enUso(Person $persona, Inscription $limpiada): bool
    {
        // Un familiar con cuenta propia es alumno por su lado. Para el alumno de esta inscripción la cuenta no cuenta.
        $tieneCuentaPropia = $persona->user_id !== null && $persona->id !== $limpiada->applicant_person_id;

        return $tieneCuentaPropia
            || $persona->paymentAccounts()->exists()
            || $persona->householdMemberships()->exists()
            // Otra inscripción viva suya (las eliminadas no cuentan: Inscription usa SoftDeletes).
            || $persona->inscriptions()->whereKeyNot($limpiada->id)->exists();
    }

    /**
     * Borra el registro del documento y devuelve [disco, ruta] para borrar el archivo después.
     *
     * @return array{0: string, 1: string}
     */
    private function borrarDocumento(Document $documento): array
    {
        $archivo = [$documento->disk, $documento->path];
        $documento->forceDelete();

        return $archivo;
    }
}
