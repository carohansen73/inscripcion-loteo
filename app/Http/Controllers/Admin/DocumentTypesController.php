<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\RequirementChangeNotAllowedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDocumentTypeRequest;
use App\Models\DocumentType;
use App\Services\GestionDeTiposDeDocumentoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tipos de documento (qué papeles existen): agregar uno nuevo para poder pedirlo, y cambiar nombre, descripción, formatos
 * y tamaño. Va con el mismo permiso que los requisitos, `gestionar_requisitos` (ver routes/web.php). La lógica y las
 * reglas, en `GestionDeTiposDeDocumentoService`.
 */
class DocumentTypesController extends Controller
{
    public function index(GestionDeTiposDeDocumentoService $tipos): View
    {
        return view('admin.tipos-de-documento.index', [
            'tipos' => $tipos->listar(),
            'servicio' => $tipos,
        ]);
    }

    public function create(GestionDeTiposDeDocumentoService $tipos): View
    {
        return view('admin.tipos-de-documento.formulario', ['tipo' => null, 'servicio' => $tipos]);
    }

    public function store(SaveDocumentTypeRequest $request, GestionDeTiposDeDocumentoService $tipos): RedirectResponse
    {
        $tipo = $tipos->crear($request->user(), $request->validated());

        return redirect()->route('admin.requisitos.tipos.index')
            ->with('status', "Listo: agregamos «{$tipo->name}». Ahora podés pedirlo desde Requisitos.");
    }

    public function edit(DocumentType $documentType, GestionDeTiposDeDocumentoService $tipos): View
    {
        return view('admin.tipos-de-documento.formulario', ['tipo' => $documentType, 'servicio' => $tipos]);
    }

    public function update(SaveDocumentTypeRequest $request, DocumentType $documentType, GestionDeTiposDeDocumentoService $tipos): RedirectResponse
    {
        $tipos->actualizar($request->user(), $documentType, $request->validated());

        return redirect()->route('admin.requisitos.tipos.index')->with('status', "Listo: guardamos «{$documentType->name}».");
    }

    public function destroy(Request $request, DocumentType $documentType, GestionDeTiposDeDocumentoService $tipos): RedirectResponse
    {
        $nombre = $documentType->name;

        try {
            $tipos->eliminar($request->user(), $documentType);
        } catch (RequirementChangeNotAllowedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.requisitos.tipos.index')->with('status', "Listo: eliminamos «{$nombre}».");
    }
}
