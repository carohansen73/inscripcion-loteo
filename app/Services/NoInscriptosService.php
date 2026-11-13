<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Call;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;

/**
 * Los "no inscriptos": alumnos que se registraron y verificaron su email pero todavía no pidieron ninguna beca
 * en la convocatoria actual. Sirve para saber a quién avisarle que falta inscribirse. No aparecen los
 * administradores, ni las cuentas sin verificar, ni las deshabilitadas.
 *
 * Quien pidió una beca y después se dio de baja de todas vuelve a figurar acá: su inscripción quedó eliminada.
 *
 * Dónde tocar: a quién se considera "no inscripto", en `listar()`; el tamaño de página, en `POR_PAGINA`.
 */
class NoInscriptosService
{
    private const POR_PAGINA = 25;

    /**
     * @param  array{buscar?: string}  $filtros
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return new Paginador([], 0, self::POR_PAGINA);
        }

        $consulta = User::query()
            ->role(UserRole::Member->value)
            ->whereNotNull('email_verified_at')
            ->whereNull('disabled_at')
            ->whereHas('person', fn (Builder $persona) => $persona
                ->whereDoesntHave('inscriptions', fn (Builder $inscripcion) => $inscripcion->where('call_id', $convocatoria->id)))
            ->with('person');

        if (isset($filtros['buscar'])) {
            $texto = '%'.addcslashes($filtros['buscar'], '%_\\').'%';

            $consulta->where(fn (Builder $usuario) => $usuario
                ->where('email', 'like', $texto)
                ->orWhereHas('person', fn (Builder $persona) => $persona->buscar($filtros['buscar'])));
        }

        // Los que se registraron antes, primero: son los que más tiempo llevan sin inscribirse.
        return $consulta->orderBy('created_at')->orderBy('id')->paginate(self::POR_PAGINA)->withQueryString();
    }
}
