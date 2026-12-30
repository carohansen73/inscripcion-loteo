<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\User;
use App\Services\EliminacionService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CiudadanoController extends Controller
{
    public function index(Request $request): View
    {
        $convocatoriaVigente = Convocatoria::vigente();
        $busqueda = trim((string) $request->query('q', ''));
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        // Quienes se inscribieron en papel y todavía no tienen cuenta web.
        if ($request->query('cuenta') === 'sin') {
            return view('admin.ciudadanos.index', [
                'sinCuenta' => true,
                'ciudadanos' => $this->personasSinCuenta($busqueda, $desde, $hasta)->latest('id')->paginate(20)->withQueryString(),
                'busqueda' => $busqueda,
                'desde' => $desde,
                'hasta' => $hasta,
            ]);
        }

        $ciudadanos = $this->consultaFiltrada($busqueda, $desde, $hasta)
            ->with('persona')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $inscripcionesPorUsuario = $this->mapearInscripcionesPorUsuario($ciudadanos->items(), $convocatoriaVigente);

        return view('admin.ciudadanos.index', [
            'sinCuenta' => false,
            'ciudadanos' => $ciudadanos,
            'inscripcionesPorUsuario' => $inscripcionesPorUsuario,
            'busqueda' => $busqueda,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

public function show(User $ciudadano): View
    {
        $convocatoriaVigente = Convocatoria::vigente();

        $inscripciones = Inscripcion::query()
            ->with(['convocatoria', 'solicitante'])
            ->whereHas('solicitante', fn (Builder $q) => $q->where('usuario_id', $ciudadano->id))
            ->latest('id')
            ->get();

        $persona = $ciudadano->persona;

        return view('admin.ciudadanos.show', [
            'ciudadano' => $ciudadano,
            'persona' => $persona,
            'inscripciones' => $inscripciones,
            'convocatoriaVigente' => $convocatoriaVigente,
        ]);
    }

    /** Borrado definitivo de la persona, su cuenta web y sus inscripciones rechazadas. */
    public function destroy(Request $request, User $ciudadano, EliminacionService $eliminacion): RedirectResponse
    {
        try {
            $eliminacion->ciudadano($ciudadano->persona, $ciudadano, $request->user());
        } catch (DomainException $motivo) {
            return back()->with('error', $motivo->getMessage());
        }

        return redirect()->route('admin.ciudadanos.index')->with('status', 'Ciudadano eliminado.');
    }

    public function exportar(Request $request): StreamedResponse
    {
        $convocatoriaVigente = Convocatoria::vigente();
        $busqueda = trim((string) $request->query('q', ''));
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        $ciudadanos = $this->consultaFiltrada($busqueda, $desde, $hasta)
            ->orderBy('id')
            ->get();

        $inscripcionesPorUsuario = $this->mapearInscripcionesPorUsuario($ciudadanos->all(), $convocatoriaVigente);

        $nombreArchivo = 'ciudadanos-'.now()->format('Y-m-d-His').'.csv';

        // El texto buscado no se guarda: puede ser un nombre o un DNI.
        Auditoria::create([
            'actor_id' => $request->user()->id, 'evento' => 'ciudadanos_exportados',
            'datos' => ['cantidad' => $ciudadanos->count(), 'con_busqueda' => $busqueda !== ''],
        ]);

        return response()->streamDownload(function () use ($ciudadanos, $inscripcionesPorUsuario) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'N° Inscripción',
                'N° Sorteo',
                'Nombre',
                'Email',
                'DNI',
                'Email verificado',
                'Estado inscripción',
                'Fecha registro',
            ], ';');

            foreach ($ciudadanos as $ciudadano) {
                $inscripcion = $inscripcionesPorUsuario[$ciudadano->id] ?? null;

                fputcsv($salida, [
                    $inscripcion?->id ?? '',
                    $inscripcion?->numero_sorteo ?? '',
                    $inscripcion?->solicitante?->nombre_completo ?? ($ciudadano->name ?? ''),
                    $ciudadano->email ?? '',
                    $inscripcion?->solicitante?->dni ?? '',
                    $ciudadano->email_verified_at ? 'Verificado' : 'Pendiente',
                    $inscripcion?->estado?->etiqueta() ?? 'Sin inscripción',
                    $ciudadano->created_at?->format('d/m/Y H:i') ?? '',
                ], ';');
            }

            fclose($salida);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function personasSinCuenta(string $busqueda, string $desde, string $hasta): Builder
    {
        return Persona::query()
            ->with(['inscripciones' => fn ($query) => $query->latest('id')])
            ->whereNull('usuario_id')
            ->has('inscripciones')
            ->when($busqueda !== '', function (Builder $query) use ($busqueda) {
                $query->whereAny(['nombre', 'apellido', 'dni', 'email'], 'like', '%'.$busqueda.'%');
            })
            ->when($desde !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $desde))
            ->when($hasta !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $hasta));
    }

  private function consultaFiltrada(string $busqueda, string $desde, string $hasta): Builder
    {
        return User::role(UserRole::Ciudadano->value)
            ->when($busqueda !== '', function (Builder $query) use ($busqueda) {
                $termino = '%'.$busqueda.'%';
                $query->where(function (Builder $sub) use ($termino) {
                    $sub->where('email', 'like', $termino)
                        ->orWhereHas('personas', function (Builder $p) use ($termino) {
                            $p->where('nombre', 'like', $termino)
                                ->orWhere('apellido', 'like', $termino)
                                ->orWhere('dni', 'like', $termino);
                        });
                });
            })
            ->when($desde !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $desde))
            ->when($hasta !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $hasta));
    }
    /**
     * @param  array<int, User>  $ciudadanos
     * @return array<int, Inscripcion>
     */
    private function mapearInscripcionesPorUsuario(array $ciudadanos, ?Convocatoria $convocatoria): array
    {
        if (! $convocatoria || count($ciudadanos) === 0) {
            return [];
        }

        $userIds = array_map(fn (User $u) => $u->id, $ciudadanos);

        $inscripciones = Inscripcion::query()
            ->with('solicitante')
            ->where('convocatoria_id', $convocatoria->id)
            ->whereHas('solicitante', fn (Builder $q) => $q->whereIn('usuario_id', $userIds))
            ->latest('id')
            ->get();

        $mapa = [];
        foreach ($inscripciones as $inscripcion) {
            $usuarioId = $inscripcion->solicitante?->usuario_id;
            if ($usuarioId) {
                $mapa[$usuarioId] ??= $inscripcion;
            }
        }

        return $mapa;
    }
}
