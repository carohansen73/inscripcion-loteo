<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Inscripcion;
use App\Services\AsignacionNumeroSorteoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InscripcionController extends Controller
{
   public function index(Request $request): View
    {
        $convocatoriaVigente = Convocatoria::vigente();
        $estadoSeleccionado = EstadoInscripcion::tryFrom((string) $request->query('estado', ''));
        $busqueda = trim((string) $request->query('q', ''));
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        $inscripciones = $convocatoriaVigente
            ? $this->consultaFiltrada($convocatoriaVigente, $estadoSeleccionado, $busqueda, $desde, $hasta)
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
            : Inscripcion::query()->whereRaw('1 = 0')->paginate(20);

        return view('admin.inscripciones.index', [
            'convocatoriaVigente' => $convocatoriaVigente,
            'estadoSeleccionado' => $estadoSeleccionado,
            'busqueda' => $busqueda,
            'desde' => $desde,
            'hasta' => $hasta,
            'estados' => EstadoInscripcion::cases(),
            'inscripciones' => $inscripciones,
        ]);
    }


    public function show(Inscripcion $inscripcion): View
{
    $inscripcion->load([
        'convocatoria',
        'solicitante.usuario',
        'garante',
        'integrantes',
        'ingresos',
        'documentos',
        'eventos' => fn ($query) => $query->latest(),
    ]);

    return view('admin.inscripciones.show', [
        'inscripcion' => $inscripcion,
        'estados' => EstadoInscripcion::cases(),
    ]);
}

public function update(Request $request, Inscripcion $inscripcion): RedirectResponse
{
    $datos = $request->validate([
        'estado' => ['required', Rule::enum(EstadoInscripcion::class)],
        'mensaje_oficina' => ['nullable', 'string', 'max:2000'],
        'revisar_duplicado' => ['boolean'],
        'solicitante.nombre' => ['required', 'string', 'max:120'],
        'solicitante.apellido' => ['required', 'string', 'max:120'],
        'solicitante.dni' => ['required', 'string', 'max:20'],
        'solicitante.cuil' => ['nullable', 'string', 'max:20'],
        'solicitante.telefono' => ['nullable', 'string', 'max:40'],
        'solicitante.email' => ['nullable', 'email', 'max:150'],
        'solicitante.localidad' => ['nullable', 'string', 'max:120'],
        'solicitante.calle' => ['nullable', 'string', 'max:120'],
        'solicitante.numero' => ['nullable', 'string', 'max:20'],
    ]);

    $nuevoEstado = EstadoInscripcion::from($datos['estado']);
    $seQuitoNumero = false;

    DB::transaction(function () use ($inscripcion, $datos, $request, $nuevoEstado, &$seQuitoNumero) {
        $inscripcion->fill([
            'estado' => $nuevoEstado->value,
            'mensaje_oficina' => $datos['mensaje_oficina'] ?? null,
            'revisar_duplicado' => $request->boolean('revisar_duplicado'),
        ]);

       if (
            in_array($nuevoEstado, [EstadoInscripcion::Rechazada, EstadoInscripcion::Incompleta], true)
            && $inscripcion->numero_sorteo !== null
        ) {
            $inscripcion->forceFill([
                'numero_sorteo' => null,
                'numero_asignado_at' => null,
                'numero_asignado_por' => null,
            ]);
            $seQuitoNumero = true;
        }

        $inscripcion->save();

        if ($inscripcion->solicitante) {
            $inscripcion->solicitante->update($datos['solicitante']);
        }
    });

    $mensaje = $seQuitoNumero
        ? 'Inscripción actualizada correctamente. Se quitó el número de sorteo asignado.'
        : 'Inscripción actualizada correctamente.';

    return back()->with('status', $mensaje);
}

public function asignarNumero(
    Request $request,
    Inscripcion $inscripcion,
    AsignacionNumeroSorteoService $asignador
): RedirectResponse {
    $asignador->asignar($inscripcion, $request->user());

    return back()->with('status', 'Número de sorteo asignado: '.$inscripcion->fresh()->numero_sorteo);
}

public function pdf(Inscripcion $inscripcion)
{
    $inscripcion->load(['convocatoria', 'solicitante', 'garante', 'integrantes', 'ingresos', 'documentos']);

    return \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.inscripciones.pdf', [
        'inscripcion' => $inscripcion,
    ])
        ->setPaper('a4')
        ->download("planilla-inscripcion-{$inscripcion->id}.pdf");
}

public function liberarNumero(Inscripcion $inscripcion): RedirectResponse
{
    $liberado = DB::transaction(function () use ($inscripcion) {
        Convocatoria::query()
            ->whereKey($inscripcion->convocatoria_id)
            ->lockForUpdate()
            ->firstOrFail();

        $inscripcion->refresh();

        if ($inscripcion->numero_sorteo === null) {
            return false;
        }

        if ($inscripcion->estado === EstadoInscripcion::Aceptada) {
            return false;
        }

        $inscripcion->forceFill([
            'numero_sorteo' => null,
            'numero_asignado_at' => null,
            'numero_asignado_por' => null,
        ])->save();

        return true;
    });

    if (! $liberado) {
        return back()->with('error', 'Solo se puede liberar el número si está asignado y la inscripción no está aceptada.');
    }

    return back()->with('status', 'Número de sorteo liberado. Ya puede reasignarse.');
}


public function descargarDocumento(Inscripcion $inscripcion, Documento $documento): StreamedResponse
{
    abort_unless($documento->inscripcion_id === $inscripcion->id, 404);

    return Storage::disk($documento->disco)->download(
        $documento->ruta,
        $documento->nombre_original
    );
}

public function exportar(Request $request): StreamedResponse
    {
       $convocatoria = Convocatoria::vigente();
        $busqueda = trim((string) $request->query('q', ''));
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        $estados = $this->resolverEstados($request);

        $inscripciones = $convocatoria
            ? $this->consultaFiltrada($convocatoria, $estados, $busqueda, $desde, $hasta)
                ->orderByRaw('numero_sorteo IS NULL, numero_sorteo ASC, id ASC')
                ->get()
            : collect();

        $sufijo = empty($estados)
            ? 'todas'
            : implode('-', array_map(fn (EstadoInscripcion $e) => $e->value, $estados));

        $nombreArchivo = "inscripciones-{$sufijo}-".now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($inscripciones) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, [
                'ID',
                'N° Sorteo',
                'Estado',
                'Canal',
                'Apellido y nombre',
                'DNI',
                'CUIL',
                'Teléfono',
                'Email',
                'Fecha envío',
            ], ';');

            foreach ($inscripciones as $inscripcion) {
                fputcsv($salida, [
                    $inscripcion->id,
                    $inscripcion->numero_sorteo ?? '',
                    $inscripcion->estado->etiqueta(),
                    $inscripcion->canal?->value ?? '',
                    $inscripcion->solicitante?->nombre_completo ?? '',
                    $inscripcion->solicitante?->dni ?? '',
                    $inscripcion->solicitante?->cuil ?? '',
                    $inscripcion->solicitante?->telefono ?? '',
                    $inscripcion->solicitante?->email ?? '',
                    $inscripcion->fecha_envio?->format('d/m/Y H:i') ?? '',
                ], ';');
            }

            fclose($salida);
        }, $nombreArchivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

   /**
     * Devuelve un array de EstadoInscripcion o [] si se pidieron todas.
     * @return list<EstadoInscripcion>
     */
    private function resolverEstados(Request $request): array
    {
        if ($request->boolean('todos')) {
            return [];
        }

        $estadosInput = $request->query('estados', []);
        if (is_array($estadosInput) && count($estadosInput) > 0) {
            return array_values(array_filter(
                array_map(fn ($v) => EstadoInscripcion::tryFrom((string) $v), $estadosInput)
            ));
        }

        $estadoUnico = EstadoInscripcion::tryFrom((string) $request->query('estado', ''));

        return $estadoUnico ? [$estadoUnico] : [];
    }

    /**
     * @param  EstadoInscripcion|list<EstadoInscripcion>|null  $estado
     */
    private function consultaFiltrada(
        Convocatoria $convocatoria,
        EstadoInscripcion|array|null $estado,
        string $busqueda,
        string $desde,
        string $hasta
    ): Builder {
        $estadosValores = match (true) {
            $estado instanceof EstadoInscripcion => [$estado->value],
            is_array($estado) => array_map(fn (EstadoInscripcion $e) => $e->value, $estado),
            default => [],
        };

        return Inscripcion::query()
            ->with(['solicitante.usuario'])
            ->where('convocatoria_id', $convocatoria->id)
            ->when(
                count($estadosValores) > 0,
                fn (Builder $query) => $query->whereIn('estado', $estadosValores)
            )
            ->when($busqueda !== '', function (Builder $query) use ($busqueda) {
                $termino = '%'.$busqueda.'%';
                $query->whereHas('solicitante', function (Builder $sub) use ($termino) {
                    $sub->where('nombre', 'like', $termino)
                        ->orWhere('apellido', 'like', $termino)
                        ->orWhere('dni', 'like', $termino)
                        ->orWhere('email', 'like', $termino)
                        ->orWhereHas('usuario', fn (Builder $u) => $u->where('email', 'like', $termino));
                });
            })
            ->when($desde !== '', fn (Builder $query) => $query->whereDate(DB::raw('COALESCE(fecha_envio, created_at)'), '>=', $desde))
            ->when($hasta !== '', fn (Builder $query) => $query->whereDate(DB::raw('COALESCE(fecha_envio, created_at)'), '<=', $hasta));
    }

}
