<?php

namespace App\Services;

use App\Enums\EstadoInscripcion;
use App\Models\Auditoria;
use App\Models\Documento;
use App\Models\Ingreso;
use App\Models\Inscripcion;
use App\Models\Integrante;
use App\Models\Persona;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Borrado definitivo desde el panel. Si algo no se puede borrar lanza DomainException con el motivo para la oficina.
 * En la auditoría queda quién borró qué, sin datos personales.
 */
class EliminacionService
{
    /** Solo las rechazadas. Borra también sus archivos; las personas no se borran. */
    public function inscripcion(Inscripcion $inscripcion, User $actor): void
    {
        $this->borrarArchivos(DB::transaction(fn () => $this->borrarInscripcion($inscripcion->id, $actor)));
    }

    /**
     * Borra a la persona, su cuenta web y sus inscripciones rechazadas. No se puede si tiene otra inscripción en
     * trámite o aceptada, o si figura en la de otra persona.
     */
    public function ciudadano(?Persona $persona, ?User $usuario, User $actor): void
    {
        if ($usuario && ($usuario->is($actor) || $usuario->tieneRolDeAdministracion())) {
            throw new DomainException('Es una cuenta de administración: no se puede eliminar desde acá.');
        }

        $this->borrarArchivos(DB::transaction(function () use ($persona, $usuario, $actor) {
            $archivos = [];

            if ($persona) {
                // Con la fila bloqueada nadie puede sumarla a una inscripción mientras se borra.
                Persona::whereKey($persona->id)->lockForUpdate()->firstOrFail();

                if ($persona->inscripciones()->where('estado', '!=', EstadoInscripcion::Rechazada)->exists()) {
                    throw new DomainException('Tiene una inscripción que no está rechazada. Para eliminar al ciudadano, primero rechazala.');
                }

                foreach ($persona->inscripciones()->pluck('id') as $id) {
                    $archivos = [...$archivos, ...$this->borrarInscripcion($id, $actor)];
                }

                $this->comprobarQueNoFigureEnOtra($persona);
                $persona->delete();
            }

            if ($usuario) {
                if (Auditoria::where('actor_id', $usuario->id)->exists()
                    || Inscripcion::where('cargada_por', $usuario->id)->exists()
                    || Documento::withTrashed()->where(fn ($q) => $q->where('subido_por', $usuario->id)->orWhere('revisado_por', $usuario->id))->exists()
                    || DB::table('eventos_inscripcion')->where('actor_id', $usuario->id)->exists()) {
                    throw new DomainException('Su cuenta figura en el historial de otras inscripciones, por eso no se puede eliminar.');
                }

                DB::table('sessions')->where('user_id', $usuario->id)->delete();
                DB::table('password_reset_tokens')->where('email', $usuario->email)->delete();
                $usuario->delete();
            }

            $this->auditar($actor, 'ciudadano_eliminado', $persona ? 'persona' : 'usuario', $persona->id ?? $usuario->id, [
                'tenia_cuenta' => $usuario !== null,
            ]);

            return $archivos;
        }));
    }

    /** @return list<array{string, string}> disco y ruta de los archivos que hay que borrar al confirmar */
    private function borrarInscripcion(int $id, User $actor): array
    {
        $inscripcion = Inscripcion::whereKey($id)->lockForUpdate()->firstOrFail();

        if ($inscripcion->estado !== EstadoInscripcion::Rechazada) {
            throw new DomainException('Solo se pueden eliminar las inscripciones rechazadas.');
        }

        // Incluye los documentos reemplazados, que siguen guardados.
        $documentos = $inscripcion->documentos()->withTrashed()->get();
        $documentos->each->forceDelete();
        $inscripcion->ingresos()->delete();
        $inscripcion->integrantes()->delete();
        $inscripcion->eventos()->delete();
        $inscripcion->delete();

        $this->auditar($actor, 'inscripcion_eliminada', 'inscripcion', $id, [
            'convocatoria_id' => $inscripcion->convocatoria_id,
            'solicitante_id' => $inscripcion->solicitante_id,
            'documentos' => $documentos->count(),
        ]);

        return $documentos->map(fn (Documento $documento) => [$documento->disco, $documento->ruta])->all();
    }

    private function comprobarQueNoFigureEnOtra(Persona $persona): void
    {
        $ids = Integrante::where('persona_id', $persona->id)->pluck('inscripcion_id')
            ->merge(Inscripcion::where('garante_id', $persona->id)->pluck('id'))
            ->merge(Ingreso::where('persona_id', $persona->id)->pluck('inscripcion_id'))
            ->merge(Documento::withTrashed()->where('persona_id', $persona->id)->pluck('inscripcion_id'))
            ->unique()->sort();

        if ($ids->isNotEmpty()) {
            throw new DomainException('Figura como integrante o fiador, o tiene documentos, en otra inscripción (#'.$ids->implode(', #').'). No se puede eliminar.');
        }
    }

    private function auditar(User $actor, string $evento, string $tipo, int $id, array $datos): void
    {
        Auditoria::create(['actor_id' => $actor->id, 'evento' => $evento, 'sujeto_tipo' => $tipo, 'sujeto_id' => $id, 'datos' => $datos]);
    }

    /** Recién cuando la base confirmó: un archivo borrado no se recupera con un rollback. */
    private function borrarArchivos(array $archivos): void
    {
        foreach ($archivos as [$disco, $ruta]) {
            try {
                if (! Storage::disk($disco)->delete($ruta)) {
                    report(new \RuntimeException("No se pudo borrar el archivo {$ruta} del disco {$disco}."));
                }
            } catch (Throwable $error) {
                report($error);
            }
        }
    }
}
