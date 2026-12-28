<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CanalInscripcion;
use App\Enums\EstadoInscripcion;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Convocatoria;
use App\Models\Documento;
use App\Models\Inscripcion;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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

        $crearUsuario = $request->boolean('crear_usuario');

        $validator = Validator::make($request->all(), [
            'crear_usuario' => ['nullable', 'boolean'],
            'password_inicial' => ['nullable', 'string', 'min:8'],
            'dni' => ['required', 'string', 'max:20'],
            'cuil' => ['nullable', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:120'],
            'apellido' => ['required', 'string', 'max:120'],
            'fecha_nacimiento' => ['nullable', 'date', 'before:today'],
            'nacionalidad' => ['nullable', 'string', 'max:80'],
            'estado_civil' => ['nullable', 'string', 'max:50'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'email' => [Rule::requiredIf($crearUsuario), 'nullable', 'email', 'max:150'],
            'localidad' => ['nullable', 'string', 'max:120'],
            'calle' => ['nullable', 'string', 'max:120'],
            'numero' => ['nullable', 'string', 'max:20'],
            'piso' => ['nullable', 'string', 'max:20'],
            'departamento' => ['nullable', 'string', 'max:20'],
            'garante.dni' => ['nullable', 'string', 'max:20'],
            'garante.cuil' => ['nullable', 'string', 'max:20'],
            'garante.nombre' => ['nullable', 'string', 'max:120'],
            'garante.apellido' => ['nullable', 'string', 'max:120'],
            'garante.telefono' => ['nullable', 'string', 'max:40'],
            'garante.email' => ['nullable', 'email', 'max:150'],
            'mensaje_oficina' => ['nullable', 'string', 'max:2000'],
            'documentos' => ['nullable', 'array'],
            'documentos.*' => ['nullable', 'file', 'max:16384', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $docsTemp = session('presencial_docs_temp', []);
        $errores = $validator->errors();

        foreach ($request->file('documentos', []) as $tipoId => $archivo) {
            if (! $archivo || $errores->has("documentos.{$tipoId}")) {
                continue;
            }

            if (isset($docsTemp[$tipoId]['ruta'])) {
                Storage::disk('local')->delete($docsTemp[$tipoId]['ruta']);
            }

            $docsTemp[$tipoId] = [
                'ruta' => $archivo->store("temp-presencial/{$request->user()->id}", 'local'),
                'nombre_original' => $archivo->getClientOriginalName(),
                'mime' => $archivo->getClientMimeType(),
                'tamano_kb' => (int) ceil($archivo->getSize() / 1024),
            ];
        }

        if ($validator->fails()) {
            session(['presencial_docs_temp' => $docsTemp]);

            return back()->withErrors($validator)->withInput();
        }

        $datos = $validator->validated();

        $inscripcion = DB::transaction(function () use ($datos, $convocatoria, $request, $crearUsuario, $docsTemp) {
            $dni = trim($datos['dni']);
            $usuarioId = null;

            if ($crearUsuario && ! empty($datos['email'])) {
                $usuario = User::query()->firstOrCreate(
                    ['email' => strtolower(trim($datos['email']))],
                    [
                        'password' => Hash::make($datos['password_inicial'] ?: $dni),
                        'email_verified_at' => now(),
                    ]
                );

                if (! $usuario->hasRole(UserRole::Ciudadano->value)) {
                    $usuario->assignRole(UserRole::Ciudadano->value);
                }

                $usuarioId = $usuario->id;
            }

            $persona = Persona::query()->updateOrCreate(
                ['dni' => $dni],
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

            if ($usuarioId !== null && $persona->usuario_id === null) {
                $persona->forceFill(['usuario_id' => $usuarioId])->save();
            }

            $garanteId = null;
            if (! empty($datos['garante']['dni']) && ! empty($datos['garante']['nombre']) && ! empty($datos['garante']['apellido'])) {
                $garante = Persona::query()->updateOrCreate(
                    ['dni' => trim($datos['garante']['dni'])],
                    [
                        'cuil' => $datos['garante']['cuil'] ?? null,
                        'nombre' => $datos['garante']['nombre'],
                        'apellido' => $datos['garante']['apellido'],
                        'telefono' => $datos['garante']['telefono'] ?? null,
                        'email' => $datos['garante']['email'] ?? null,
                    ]
                );
                $garanteId = $garante->id;
            }

            $inscripcion = Inscripcion::query()->create([
                'convocatoria_id' => $convocatoria->id,
                'solicitante_id' => $persona->id,
                'garante_id' => $garanteId,
                'estado' => EstadoInscripcion::EnRevision,
                'canal' => CanalInscripcion::Presencial,
                'cargada_por' => $request->user()->id,
                'fecha_aceptacion_pliego' => now(),
                'fecha_envio' => now(),
                'mensaje_oficina' => $datos['mensaje_oficina'] ?? null,
            ]);

            foreach ($docsTemp as $tipoDocumentoId => $meta) {
                if (! Storage::disk('local')->exists($meta['ruta'])) {
                    continue;
                }

                $extension = pathinfo($meta['ruta'], PATHINFO_EXTENSION);
                $destino = "inscripciones/{$inscripcion->id}/".uniqid('doc_', true).($extension ? ".{$extension}" : '');
                Storage::disk('local')->move($meta['ruta'], $destino);

                Documento::query()->create([
                    'inscripcion_id' => $inscripcion->id,
                    'tipo_documento_id' => (int) $tipoDocumentoId,
                    'persona_id' => $persona->id,
                    'disco' => 'local',
                    'ruta' => $destino,
                    'nombre_original' => $meta['nombre_original'],
                    'mime' => $meta['mime'],
                    'tamano_kb' => $meta['tamano_kb'],
                    'subido_por' => $request->user()->id,
                ]);
            }

            return $inscripcion;
        });

        session()->forget('presencial_docs_temp');

        return redirect()
            ->route('admin.inscripciones.show', $inscripcion)
            ->with('status', 'Inscripción presencial registrada.');
    }
}
