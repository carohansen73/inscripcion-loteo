<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\TipoDocumento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * Los modelos en blanco de las declaraciones juradas, que el ciudadano descarga, completa, firma y sube.
 * Quedan en public/formularios/{codigo}.pdf, donde los busca el paso Declaraciones de la inscripción.
 */
class FormularioController extends Controller
{
    private const MAX_KB = 10240;

    /** Las declaraciones del pliego (docs/DESARROLLO URBANISTICO.docx, punto 5), en su orden: código => [inciso, nombre]. */
    private const DECLARACIONES = [
        'ddjj_excepcion' => ['e', 'Declaración jurada excepción de inscripción (menor de edad que forma parte de más de un grupo familiar)'],
        'ddjj_inmuebles' => ['f', 'Declaración jurada bienes inmuebles'],
        'ddjj_planes_vivienda' => ['g', 'Declaración jurada de no ser beneficiario de planes de viviendas'],
        'ddjj_ingresos' => ['h', 'Declaración jurada de ingresos'],
        'ddjj_garante' => ['i', 'Declaración jurada de fiador'],
        'ddjj_domicilio' => ['j', 'Declaración jurada constitución de domicilio'],
        'ddjj_construccion' => ['k', 'Declaración jurada compromiso de construcción'],
    ];

    public function index(): View
    {
        $formularios = TipoDocumento::whereIn('codigo', array_keys(self::DECLARACIONES))->get()
            ->sortBy(fn (TipoDocumento $tipo) => self::DECLARACIONES[$tipo->codigo][0])->values()
            ->map(function (TipoDocumento $tipo) {
                $ruta = $this->ruta($tipo);
                $cargado = File::exists($ruta);
                $fecha = $cargado ? File::lastModified($ruta) : null;

                return [
                    'tipo' => $tipo,
                    'inciso' => self::DECLARACIONES[$tipo->codigo][0],
                    'nombre' => $this->nombre($tipo),
                    'kb' => $cargado ? (int) ceil(File::size($ruta) / 1024) : null,
                    'fecha' => $cargado ? now()->setTimestamp($fecha) : null,
                    // La fecha en el enlace evita que el navegador muestre una versión vieja.
                    'url' => $cargado ? asset("formularios/{$tipo->codigo}.pdf").'?v='.$fecha : null,
                ];
            });

        return view('admin.formularios.index', compact('formularios'));
    }

    public function store(Request $request, TipoDocumento $tipo): RedirectResponse
    {
        $this->soloDeclaraciones($tipo);
        $nombre = $this->nombre($tipo);

        $request->validate(
            ['archivo' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:'.self::MAX_KB]],
            [
                'archivo.required' => "Elegí el PDF de «{$nombre}».",
                'archivo.uploaded' => "No pudimos recibir el archivo de «{$nombre}». Puede pesar hasta 10 MB.",
                'archivo.mimes' => "El archivo de «{$nombre}» tiene que ser un PDF.",
                'archivo.extensions' => "El archivo de «{$nombre}» tiene que ser un PDF.",
                'archivo.max' => "El archivo de «{$nombre}» puede pesar hasta 10 MB.",
            ],
        );

        $request->file('archivo')->move(dirname($this->ruta($tipo)), basename($this->ruta($tipo)));
        $this->auditar($request, 'formulario_subido', $tipo);

        return back()->with('status', "Se guardó el formulario «{$nombre}».");
    }

    public function destroy(Request $request, TipoDocumento $tipo): RedirectResponse
    {
        $this->soloDeclaraciones($tipo);
        $nombre = $this->nombre($tipo);

        if (File::exists($this->ruta($tipo))) {
            if (! File::delete($this->ruta($tipo))) {
                return back()->with('error', "No se pudo quitar el formulario «{$nombre}». Probá de nuevo.");
            }

            $this->auditar($request, 'formulario_quitado', $tipo);
        }

        return back()->with('status', "Se quitó el formulario «{$nombre}».");
    }

    private function ruta(TipoDocumento $tipo): string
    {
        return public_path("formularios/{$tipo->codigo}.pdf");
    }

    private function nombre(TipoDocumento $tipo): string
    {
        return self::DECLARACIONES[$tipo->codigo][1];
    }

    private function soloDeclaraciones(TipoDocumento $tipo): void
    {
        abort_unless(isset(self::DECLARACIONES[$tipo->codigo]), 404);
    }

    private function auditar(Request $request, string $evento, TipoDocumento $tipo): void
    {
        Auditoria::create([
            'actor_id' => $request->user()->id, 'evento' => $evento,
            'sujeto_tipo' => 'tipo_documento', 'sujeto_id' => $tipo->id, 'datos' => ['codigo' => $tipo->codigo],
        ]);
    }
}
