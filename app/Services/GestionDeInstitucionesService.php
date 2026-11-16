<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Exceptions\InstitutionChangeNotAllowedException;
use App\Models\Inscription;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * El listado de instituciones del formulario de Estudios, desde el panel: agregar, editar (nombre, orden, activa),
 * activar o desactivar, unificar duplicadas y eliminar las que nadie usa. La pantalla pide el permiso
 * `gestionar_instituciones`, que trae todo administrador.
 *
 * Contexto: cuando un alumno elige "Otra" y escribe el nombre, la institución se agrega sola al listado (activa y al
 * final, ver `EstudiosService`). Por eso hace falta poder ordenar el listado y **unificar duplicadas**.
 *
 * Reglas (si no se cumplen, `InstitutionChangeNotAllowedException` con un mensaje para mostrar):
 *  - Una institución desactivada ya no se ofrece, pero las inscripciones que la tenían elegida la conservan (y el alumno
 *    la sigue viendo al editar su formulario).
 *  - **Unificar**: todas las inscripciones (también las dadas de baja) pasan a la institución elegida y la repetida se
 *    elimina. La elegida tiene que estar activa. No se puede deshacer.
 *  - **Eliminar**: solo si ninguna inscripción la tiene (ni las dadas de baja). Si no, hay que unificarla o desactivarla.
 *
 * Cada alta, cambio, unificación y baja queda en la auditoría (`AuditoriaService`); los nombres de instituciones no
 * son datos personales.
 *
 * Dónde tocar: qué muestra el listado, en `listar()`; las reglas, en `unificar()` y `eliminar()`; qué se valida de
 * un nombre, en `SaveInstitutionRequest`.
 */
class GestionDeInstitucionesService
{
    private const POR_PAGINA = 25;

    /** Lo que se compara y se deja en la auditoría cuando una institución cambia. */
    private const CAMPOS = ['name', 'sort', 'is_active'];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * El listado en el orden en que se ofrece a los alumnos, con la cantidad de inscripciones de cada una (también las
     * dadas de baja: es lo que impide eliminarla).
     *
     * @param  array{buscar?: string, estado?: string}  $filtros
     * @return LengthAwarePaginator<int, Institution>
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = Institution::query()
            ->withCount(['inscriptions as inscriptions_count' => fn ($inscripciones) => $inscripciones->withTrashed()]);

        if (isset($filtros['buscar'])) {
            $consulta->where('name', 'like', '%'.addcslashes($filtros['buscar'], '%_\\').'%');
        }

        if (isset($filtros['estado'])) {
            $consulta->where('is_active', $filtros['estado'] === 'activas');
        }

        return $consulta->orderBy('sort')->orderBy('name')->paginate(self::POR_PAGINA)->withQueryString();
    }

    /**
     * Cuántas inscripciones tienen elegida esta institución (también las dadas de baja).
     */
    public function cantidadDeInscripciones(Institution $institucion): int
    {
        return Inscription::withTrashed()->where('institution_id', $institucion->id)->count();
    }

    /**
     * Agrega una institución. Sin orden, va al final del listado.
     *
     * @param  array{name: string, sort?: ?int, is_active?: mixed}  $datos
     */
    public function crear(User $actor, array $datos): Institution
    {
        return DB::transaction(function () use ($actor, $datos) {
            $institucion = Institution::create([
                'name' => $datos['name'],
                'sort' => $datos['sort'] ?? ((int) Institution::max('sort') + 1),
                'is_active' => (bool) ($datos['is_active'] ?? true),
            ]);

            $this->auditoria->registrar(AuditEvent::InstitucionCreada, $actor, $institucion, [
                'nombre' => $institucion->name,
                'despues' => $this->estadoDe($institucion),
            ]);

            return $institucion;
        });
    }

    /**
     * Cambia el nombre, el orden o si está activa. Si algo cambió, queda asentado.
     *
     * @param  array{name: string, sort?: ?int, is_active?: mixed}  $datos
     */
    public function actualizar(User $actor, Institution $institucion, array $datos): Institution
    {
        return DB::transaction(function () use ($actor, $institucion, $datos) {
            $antes = $this->estadoDe($institucion);

            $institucion->update([
                'name' => $datos['name'],
                'sort' => $datos['sort'] ?? $institucion->sort,
                'is_active' => (bool) ($datos['is_active'] ?? false),
            ]);

            $this->registrarSiCambio($actor, $institucion, $antes);

            return $institucion;
        });
    }

    /**
     * Activa o desactiva (el botón rápido del listado).
     */
    public function cambiarEstado(User $actor, Institution $institucion): Institution
    {
        return DB::transaction(function () use ($actor, $institucion) {
            $antes = $this->estadoDe($institucion);

            $institucion->update(['is_active' => ! $institucion->is_active]);

            $this->registrarSiCambio($actor, $institucion, $antes);

            return $institucion;
        });
    }

    /**
     * Pasa todas las inscripciones de `$origen` a `$destino` y elimina `$origen` (era una repetida). Devuelve cuántas
     * inscripciones pasaron.
     *
     * @throws InstitutionChangeNotAllowedException
     */
    public function unificar(User $actor, Institution $origen, Institution $destino): int
    {
        if ($origen->is($destino)) {
            throw new InstitutionChangeNotAllowedException('Elegí otra institución: no se puede unificar una consigo misma.');
        }

        if (! $destino->is_active) {
            throw new InstitutionChangeNotAllowedException("«{$destino->name}» está desactivada. Activala primero, o elegí una activa.");
        }

        return DB::transaction(function () use ($actor, $origen, $destino) {
            $pasaron = Inscription::withTrashed()
                ->where('institution_id', $origen->id)
                ->update(['institution_id' => $destino->id]);

            $nombreDeLaRepetida = $origen->name;
            $origen->delete();

            $this->auditoria->registrar(AuditEvent::InstitucionUnificada, $actor, $destino, [
                'origen' => $nombreDeLaRepetida,
                'destino' => $destino->name,
                'inscripciones' => $pasaron,
            ]);

            return $pasaron;
        });
    }

    /**
     * Elimina una institución que ninguna inscripción tiene elegida.
     *
     * @throws InstitutionChangeNotAllowedException
     */
    public function eliminar(User $actor, Institution $institucion): void
    {
        $cantidad = $this->cantidadDeInscripciones($institucion);

        if ($cantidad > 0) {
            throw new InstitutionChangeNotAllowedException(
                "«{$institucion->name}» la tienen elegida {$cantidad} ".($cantidad === 1 ? 'inscripción' : 'inscripciones').': unificala con otra o desactivala, pero no se puede eliminar.'
            );
        }

        DB::transaction(function () use ($actor, $institucion) {
            $nombre = $institucion->name;
            $institucion->delete();

            $this->auditoria->registrar(AuditEvent::InstitucionEliminada, $actor, null, ['nombre' => $nombre]);
        });
    }

    /**
     * @param  array<string, mixed>  $antes
     */
    private function registrarSiCambio(User $actor, Institution $institucion, array $antes): void
    {
        $despues = $this->estadoDe($institucion->refresh());

        if ($antes !== $despues) {
            $this->auditoria->registrar(AuditEvent::InstitucionModificada, $actor, $institucion, [
                'nombre' => $institucion->name,
                'antes' => $antes,
                'despues' => $despues,
            ]);
        }
    }

    /**
     * El nombre, el orden y si está activa, para compararlos y asentarlos.
     *
     * @return array<string, mixed>
     */
    private function estadoDe(Institution $institucion): array
    {
        $estado = [];

        foreach (self::CAMPOS as $campo) {
            $estado[$campo] = $campo === 'name' ? $institucion->name : $institucion->{$campo};
        }

        $estado['sort'] = (int) $estado['sort'];
        $estado['is_active'] = (bool) $estado['is_active'];

        return $estado;
    }
}
