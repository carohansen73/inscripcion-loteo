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

    DB::transaction(function () use ($inscripcion, $datos, $request) {
        $inscripcion->update([
            'estado' => $datos['estado'],
            'mensaje_oficina' => $datos['mensaje_oficina'] ?? null,
            'revisar_duplicado' => $request->boolean('revisar_duplicado'),
        ]);

        if ($inscripcion->solicitante) {
            $inscripcion->solicitante->update($datos['solicitante']);
        }
    });

    return back()->with('status', 'Inscripción actualizada correctamente.');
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
        $estado = EstadoInscripcion::tryFrom((string) $request->query('estado', ''));
        $busqueda = trim((string) $request->query('q', ''));
        $desde = (string) $request->query('desde', '');
        $hasta = (string) $request->query('hasta', '');

        $inscripciones = $convocatoria
            ? $this->consultaFiltrada($convocatoria, $estado, $busqueda, $desde, $hasta)
                ->orderByRaw('numero_sorteo IS NULL, numero_sorteo ASC, id ASC')
                ->get()
            : collect();

        $nombreArchivo = 'inscripciones-'.now()->format('Y-m-d-His').'.csv';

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

    private function consultaFiltrada(
        Convocatoria $convocatoria,
        ?EstadoInscripcion $estado,
        string $busqueda,
        string $desde,
        string $hasta
    ): Builder {
        return Inscripcion::query()
            ->with(['solicitante.usuario'])
            ->where('convocatoria_id', $convocatoria->id)
            ->when(
                $estado,
                fn (Builder $query, EstadoInscripcion $e) => $query->where('estado', $e->value)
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
