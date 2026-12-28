<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InscripcionPresencialController extends Controller
{
    public function create(): View
    {
        return view('admin.inscripciones.presencial.create', [
            'convocatoriaVigente' => Convocatoria::vigente(),
            'tiposDocumento' => TipoDocumento::query()->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $convocatoria = Convocatoria::vigente();

        if (! $convocatoria) {
            return back()->withErrors([
                'convocatoria' => 'No hay una convocatoria vigente cargada para registrar la inscripción.',
            ]);
        }

        $datos = $request->validate([
            'dni' => ['required', 'string', 'max:20'],
            'cuil' => ['nullable', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:120'],
            'apellido' => ['required', 'string', 'max:120'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'nacionalidad' => ['nullable', 'string', 'max:80'],
            'estado_civil' => ['nullable', 'string', 'max:50'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'localidad' => ['nullable', 'string', 'max:120'],
            'calle' => ['nullable', 'string', 'max:120'],
            'numero' => ['nullable', 'string', 'max:20'],
            'piso' => ['nullable', 'string', 'max:20'],
            'departamento' => ['nullable', 'string', 'max:20'],
            'mensaje_oficina' => ['nullable', 'string', 'max:2000'],
            'documentos' => ['nullable', 'array'],
            'documentos.*' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $inscripcion = DB::transaction(function () use ($datos, $convocatoria, $request) {
            $persona = Persona::query()->updateOrCreate(
                ['dni' => trim($datos['dni'])],
                [
                    'cuil' => $datos['cuil'] ?? null,
                    'nombre' => $datos['nombre'],
                    'apellido' => $datos['apellido'],
                    'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                    'nacionalidad' => $datos['nacionalidad'] ?? null,
                    'estado_civil' => $datos['estado_civil'] ?? null,
                    'telefono' => $datos['telefono'] ?? null,
                    'email' => $datos['email'] ?? null,
                    'localidad' => $datos['localidad'] ?? null,
                    'calle' => $datos['calle'] ?? null,
                    'numero' => $datos['numero'] ?? null,
                    'piso' => $datos['piso'] ?? null,
                    'departamento' => $datos['departamento'] ?? null,
                ]
            );

            $inscripcion = Inscripcion::query()->create([
                'convocatoria_id' => $convocatoria->id,
                'solicitante_id' => $persona->id,
                'estado' => EstadoInscripcion::EnRevision,
                'canal' => CanalInscripcion::Presencial,
                'cargada_por' => $request->user()->id,
                'fecha_aceptacion_pliego' => now(),
                'fecha_envio' => now(),
                'mensaje_oficina' => $datos['mensaje_oficina'] ?? null,
            ]);

            foreach ($request->file('documentos', []) as $tipoDocumentoId => $archivo) {
                if (! $archivo) {
                    continue;
                }

                $ruta = $archivo->store("inscripciones/{$inscripcion->id}", 'local');

                Documento::query()->create([
                    'inscripcion_id' => $inscripcion->id,
                    'tipo_documento_id' => (int) $tipoDocumentoId,
                    'persona_id' => $persona->id,
                    'disco' => 'local',
                    'ruta' => $ruta,
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'mime' => $archivo->getClientMimeType(),
                    'tamano_kb' => (int) ceil($archivo->getSize() / 1024),
                    'subido_por' => $request->user()->id,
                ]);
            }

            return $inscripcion;
        });

        return redirect()
            ->route('admin.inscripciones.show', $inscripcion)
            ->with('status', 'Inscripción presencial registrada.');
    }
}
