<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAcademicStudyRequest;
use App\Http\Requests\StoreAcademicTransportRequest;
use App\Models\InscriptionAcademic;
use App\Http\Requests\StoreInscriptionAcademicRequest;
use App\Http\Requests\UpdateInscriptionAcademicRequest;
use App\Models\Inscription;
use App\Services\InscriptionAcademicService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InscriptionAcademicController extends Controller
{

    protected $service;

    public function __construct(InscriptionAcademicService $service) {
        $this->service = $service;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {

    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // en isncriptionController



        // en blade:
        /*
            @foreach($requiredFiles as $file)
            <input type="file" name="files[{{ $file->file_type_id }}]">

            @if($file->is_required)
                <span>* obligatorio</span>
            @endif
            @endforeach

        */
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Inscription $inscription)
    {

    // debo recibir el period en el post:
        // En la inscripción inicial
        // const formData = new FormData();
        // formData.append('period', 'inicial'); //en seguimiento formData.append('period', 'seguimiento');
        // formData.append('file_3', archivoAnalitico);

            Log::info('Inscription recibida:', ['inscription' => $inscription]);
            Log::info('Request data:', $request->all());


        if ($inscription->user_id !== auth()->id()) {
            abort(403);
        }

        // 1 validar con cada tipo de request
        if ( $inscription->scholarship->code === 'E') {
            $data = validator($request->all(), (new StoreAcademicStudyRequest($inscription->scholarship_id))->rules())->validate();
        } else if( $inscription->scholarship->code === 'T' ) {
            $data = validator($request->all(), (new StoreAcademicTransportRequest($inscription->scholarship_id))->rules())->validate();
        } else {
            return response()->json(['message' => 'Tipo de beca inválido'], 422);
        }

        // 2 Array de archivos
        $files = [];

        foreach ($request->allFiles() as $key => $archivo){
            if (str_starts_with($key, 'file_')) {
                $fileTypeId =str_replace('file_', '', $key);
                $files[$fileTypeId] = $archivo;
            }
        }

        // tomo el periodo dle post, y si no viene uso inicial
        // xq para seguimiento voy a hacer otra function
        $period = $request->input('period', 'inicial');

        // Hago el insert or update
        try {
            $academic = $this->service->save($inscription, $data, $files);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $academic
        ]);
    }

    /**
     * Display the specified resource.
     */
    // public function show(InscriptionAcademic $inscriptionAcademic)
    public function show(Request $request, Inscription $inscription)
    {
        // try {
        Log::info('Entró a show en AcademicController');
        \Log::info('REQUEST', $request->all());
        \Log::info('USER', ['id' => $request->user()->id]);

        $academicData = InscriptionAcademic::where('inscription_id', $inscription->id)->first();
        \Log::info('Inscripción academica encontrada', [
            'academicData' => $academicData
        ]);

        return response()->json([
            'data' => $academicData // si es null, devuelve { data: null }
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(InscriptionAcademic $inscriptionAcademic)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInscriptionAcademicRequest $request, InscriptionAcademic $inscriptionAcademic)
    {
        // Esto solo para enviar inscripcion!!!!
        $missingFiles = RequiredFile::where('inscription_type_id', $typeId)
            ->where('is_required', true)
            ->whereNotIn('file_type_id', $uploadedFileTypes)
            ->get();

        if ($missingFiles->isNotEmpty()) {
            return back()->withErrors('Faltan archivos obligatorios');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(InscriptionAcademic $inscriptionAcademic)
    {
        //
    }
}
