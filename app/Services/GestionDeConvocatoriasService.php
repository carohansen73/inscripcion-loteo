<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\Call;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Convocatorias desde el panel: ver todas, crear la del año nuevo y cambiar el nombre y las fechas (inscripción y
 * seguimiento de mitad de año). Estudio y Transporte comparten siempre las mismas fechas. La pantalla pide el permiso
 * `gestionar_convocatorias`, que el superadmin da por usuario a quien maneja las fechas.
 *
 * Lo que se cuida (la validación está en `SaveCallRequest`, que usa `convocatoriaQueSePisa`):
 *  - El año no se cambia una vez creada la convocatoria: cada año es una convocatoria nueva, no se reutiliza la anterior.
 *  - Dos convocatorias no pueden pisarse en el tiempo: los alumnos ven una sola (`Call::current()`).
 *  - Nunca se borran (las inscripciones apuntan a ellas).
 *
 * Cada creación y cada cambio queda en la auditoría (`AuditoriaService`): quién, y el nombre y las fechas de antes y de
 * después. El listado muestra la última modificación de cada una.
 *
 * Dónde tocar: qué se puede cambiar, en `CAMPOS` y en `actualizar()`; qué se valida, en `SaveCallRequest`.
 */
class GestionDeConvocatoriasService
{
    /** El nombre y las fechas: lo que se controla y se deja en la auditoría cuando cambia. */
    private const CAMPOS = ['name', 'opens_at', 'closes_at', 'follow_up_opens_at', 'follow_up_closes_at'];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Todas las convocatorias, la más nueva primero, con la cantidad de inscripciones y su última modificación.
     *
     * @return Collection<int, Call>
     */
    public function listar(): Collection
    {
        return Call::query()
            ->withCount('inscriptions')
            ->with('lastAudit.actor.person')
            ->orderByDesc('year')
            ->get();
    }

    /**
     * Crea la convocatoria de un año nuevo.
     *
     * @param  array{year: int|string, name: string, opens_at: string, closes_at: string, follow_up_opens_at?: ?string, follow_up_closes_at?: ?string}  $datos
     */
    public function crear(User $actor, array $datos): Call
    {
        return DB::transaction(function () use ($actor, $datos) {
            $convocatoria = Call::create($datos);

            $this->auditoria->registrar(AuditEvent::ConvocatoriaCreada, $actor, $convocatoria, [
                'anio' => $convocatoria->year,
                'despues' => $this->estadoDe($convocatoria),
            ]);

            return $convocatoria;
        });
    }

    /**
     * Cambia el nombre y las fechas (el año no se toca). Si algo cambió, queda asentado.
     *
     * @param  array{name: string, opens_at: string, closes_at: string, follow_up_opens_at?: ?string, follow_up_closes_at?: ?string}  $datos
     */
    public function actualizar(User $actor, Call $convocatoria, array $datos): Call
    {
        return DB::transaction(function () use ($actor, $convocatoria, $datos) {
            $antes = $this->estadoDe($convocatoria);

            $convocatoria->update([
                'name' => $datos['name'],
                'opens_at' => $datos['opens_at'],
                'closes_at' => $datos['closes_at'],
                'follow_up_opens_at' => $datos['follow_up_opens_at'] ?? null,
                'follow_up_closes_at' => $datos['follow_up_closes_at'] ?? null,
            ]);

            $despues = $this->estadoDe($convocatoria->refresh());

            if ($antes !== $despues) {
                $this->auditoria->registrar(AuditEvent::ConvocatoriaModificada, $actor, $convocatoria, [
                    'anio' => $convocatoria->year,
                    'antes' => $antes,
                    'despues' => $despues,
                ]);
            }

            return $convocatoria;
        });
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
     * El nombre y las fechas de la convocatoria como texto (las fechas, o null si no tiene), para compararlos y asentarlos.
     *
     * @return array<string, ?string>
     */
    private function estadoDe(Call $convocatoria): array
    {
        $estado = [];

        foreach (self::CAMPOS as $campo) {
            $valor = $convocatoria->{$campo};
            $estado[$campo] = $valor instanceof Carbon ? $valor->format('Y-m-d H:i') : $valor;
        }

        return $estado;
    }
}
