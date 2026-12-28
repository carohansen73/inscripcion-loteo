<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EstadoInscripcion;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Inscripcion;
use Illuminate\Http\Request;
use Illuminate\View\View;

use App\Models\Documento;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InscripcionController extends Controller
{
    public function index(Request $request): View
    {
        $convocatoriaVigente = Convocatoria::vigente();
        $estadoSeleccionado = EstadoInscripcion::tryFrom((string) $request->query('estado', ''));

        $inscripciones = $convocatoriaVigente
            ? Inscripcion::query()
                ->with(['solicitante'])
                ->where('convocatoria_id', $convocatoriaVigente->id)
                ->when(
                    $estadoSeleccionado,
                    fn ($query, EstadoInscripcion $estado) => $query->where('estado', $estado->value)
                )
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
            : Inscripcion::query()->whereRaw('1 = 0')->paginate(20);

        return view('admin.inscripciones.index', [
            'convocatoriaVigente' => $convocatoriaVigente,
            'estadoSeleccionado' => $estadoSeleccionado,
            'estados' => EstadoInscripcion::cases(),
            'inscripciones' => $inscripciones,
        ]);
    }


    public function show(Inscripcion $inscripcion): View
{
    $inscripcion->load([
        'convocatoria',
        'solicitante',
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

}
