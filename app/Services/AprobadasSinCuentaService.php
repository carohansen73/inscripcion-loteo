<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\ScholarshipStatus;
use App\Models\Call;
use App\Models\Inscription;
use App\Models\InscriptionScholarship;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as Paginador;

/**
 * "Aprobadas sin cuenta": inscripciones de la convocatoria actual con alguna beca aprobada cuyo alumno todavía no
 * tiene una cuenta de cobro que sirva: no cargó ninguna, o la que cargó fue rechazada por la administración (una
 * cuenta rechazada no sirve para pagar). Sirve para saber a quién reclamarle el CBU antes de pagar. Una fila por
 * inscripción (la cuenta es una sola para todas sus becas), con las becas que tiene aprobadas.
 *
 * Dónde tocar: qué se considera "sin cuenta", en `consulta()`; el orden, en `listar()`; el tamaño de página, en
 * `POR_PAGINA`.
 */
class AprobadasSinCuentaService
{
    private const POR_PAGINA = 25;

    /**
     * @param  array{buscar?: string, beca?: string}  $filtros
     * @return LengthAwarePaginator<int, Inscription>
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = $this->consulta($filtros);

        if ($consulta === null) {
            return new Paginador([], 0, self::POR_PAGINA);
        }

        // Las aprobadas hace más tiempo, primero: son las que más llevan esperando.
        return $consulta
            ->with(['applicant.user', 'paymentAccount', 'scholarships' => fn ($becas) => $becas
                ->where('status', ScholarshipStatus::Aprobada->value)
                ->with('scholarship')])
            ->orderBy(InscriptionScholarship::query()
                ->selectRaw('min(decided_at)')
                ->whereColumn('inscription_scholarships.inscription_id', 'inscriptions.id')
                ->where('status', ScholarshipStatus::Aprobada->value))
            ->orderBy('inscriptions.id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString();
    }

    /**
     * Cuántas inscripciones aprobadas siguen sin una cuenta que sirva (sin los filtros de búsqueda).
     */
    public function contar(): int
    {
        return $this->consulta([])?->count() ?? 0;
    }

    /**
     * @param  array{buscar?: string, beca?: string}  $filtros
     * @return Builder<Inscription>|null null si no hay convocatoria actual
     */
    private function consulta(array $filtros): ?Builder
    {
        $convocatoria = Call::current();

        if ($convocatoria === null) {
            return null;
        }

        $consulta = Inscription::query()
            ->where('call_id', $convocatoria->id)
            ->where(fn (Builder $sinCuenta) => $sinCuenta
                ->whereNull('payment_account_id')
                ->orWhereHas('paymentAccount', fn (Builder $cuenta) => $cuenta->where('status', AccountStatus::Rechazada->value)))
            ->whereHas('scholarships', function (Builder $becas) use ($filtros) {
                $becas->where('status', ScholarshipStatus::Aprobada->value);

                if (isset($filtros['beca'])) {
                    $becas->whereHas('scholarship', fn (Builder $beca) => $beca->where('code', $filtros['beca']));
                }
            });

        if (isset($filtros['buscar'])) {
            $texto = '%'.addcslashes($filtros['buscar'], '%_\\').'%';

            $consulta->whereHas('applicant', fn (Builder $persona) => $persona
                ->buscar($filtros['buscar'])
                ->orWhereHas('user', fn (Builder $usuario) => $usuario->where('email', 'like', $texto)));
        }

        return $consulta;
    }
}
