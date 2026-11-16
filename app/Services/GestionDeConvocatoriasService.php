<?php

namespace App\Services;

use App\Models\Call;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Convocatorias desde el panel del superadmin: ver todas, crear la del año nuevo y cambiar el nombre y las fechas
 * (inscripción y seguimiento de mitad de año). Estudio y Transporte comparten siempre las mismas fechas.
 * La pantalla pide el permiso `gestionar_convocatorias`, que el superadmin da por usuario a quien maneja las fechas.
 *
 * Lo que se cuida (la validación está en `SaveCallRequest`, que usa `convocatoriaQueSePisa`):
 *  - El año no se cambia una vez creada la convocatoria: cada año es una convocatoria nueva, no se reutiliza la anterior.
 *  - Dos convocatorias no pueden pisarse en el tiempo: los alumnos ven una sola (`Call::current()`).
 *  - Nunca se borran (las inscripciones apuntan a ellas).
 *
 * Cada cambio de fechas queda en el log (quién, qué convocatoria y las fechas de antes y de después: no son datos
 * personales). Todavía no hay una tabla de auditoría.
 *
 * Dónde tocar: qué se puede cambiar, en `CAMPOS_DE_FECHA` y en `actualizar()`; qué se valida, en `SaveCallRequest`.
 */
class GestionDeConvocatoriasService
{
    /** Las fechas que se controlan y se dejan en el log cuando cambian. */
    private const CAMPOS_DE_FECHA = ['opens_at', 'closes_at', 'follow_up_opens_at', 'follow_up_closes_at'];

    /**
     * Todas las convocatorias, la más nueva primero, con la cantidad de inscripciones de cada una.
     *
     * @return Collection<int, Call>
     */
    public function listar(): Collection
    {
        return Call::query()->withCount('inscriptions')->orderByDesc('year')->get();
    }

    /**
     * Crea la convocatoria de un año nuevo.
     *
     * @param  array{year: int|string, name: string, opens_at: string, closes_at: string, follow_up_opens_at?: ?string, follow_up_closes_at?: ?string}  $datos
     */
    public function crear(User $actor, array $datos): Call
    {
        $convocatoria = Call::create($datos);

        Log::info('Convocatoria creada desde el panel', [
            'actor_id' => $actor->id,
            'convocatoria_id' => $convocatoria->id,
            'anio' => $convocatoria->year,
            'fechas' => $this->fechasDe($convocatoria),
        ]);

        return $convocatoria;
    }

    /**
     * Cambia el nombre y las fechas (el año no se toca).
     *
     * @param  array{name: string, opens_at: string, closes_at: string, follow_up_opens_at?: ?string, follow_up_closes_at?: ?string}  $datos
     */
    public function actualizar(User $actor, Call $convocatoria, array $datos): Call
    {
        $antes = $this->fechasDe($convocatoria);

        $convocatoria->update([
            'name' => $datos['name'],
            'opens_at' => $datos['opens_at'],
            'closes_at' => $datos['closes_at'],
            'follow_up_opens_at' => $datos['follow_up_opens_at'] ?? null,
            'follow_up_closes_at' => $datos['follow_up_closes_at'] ?? null,
        ]);

        $despues = $this->fechasDe($convocatoria->refresh());

        if ($antes !== $despues) {
            Log::info('Cambio de fechas de una convocatoria', [
                'actor_id' => $actor->id,
                'convocatoria_id' => $convocatoria->id,
                'anio' => $convocatoria->year,
                'fechas_anteriores' => $antes,
                'fechas_nuevas' => $despues,
            ]);
        }

        return $convocatoria;
    }

    /**
     * La convocatoria con la que se pisaría una inscripción que abre y cierra en esas fechas (sin contar a `$ignorar`,
     * que es la que se está editando), o null si no se pisa con ninguna.
     */
    public function convocatoriaQueSePisa(string $abre, string $cierra, ?Call $ignorar = null): ?Call
    {
        return Call::query()
            ->where('opens_at', '<', Carbon::parse($cierra))
            ->where('closes_at', '>', Carbon::parse($abre))
            ->when($ignorar !== null, fn ($consulta) => $consulta->whereKeyNot($ignorar->getKey()))
            ->orderBy('opens_at')
            ->first();
    }

    /**
     * Las fechas de la convocatoria como texto (o null si no tiene), para compararlas y dejarlas en el log.
     *
     * @return array<string, ?string>
     */
    private function fechasDe(Call $convocatoria): array
    {
        $fechas = [];

        foreach (self::CAMPOS_DE_FECHA as $campo) {
            $fechas[$campo] = $convocatoria->{$campo}?->format('Y-m-d H:i');
        }

        return $fechas;
    }
}
