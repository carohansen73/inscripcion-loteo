<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAcademicStudyRequest;
use App\Http\Requests\StoreAcademicTransportRequest;
use App\Models\InscriptionAcademic;
use App\Http\Requests\StoreInscriptionAcademicRequest;
use App\Http\Requests\UpdateInscriptionAcademicRequest;
use App\Models\Inscription;
use App\Models\InscriptionFile;
use App\Models\RequiredFile;
use App\Services\InscriptionAcademicService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class RequiredFileController extends Controller
{


    /**
     * Retorna una lista de archivos requeridos segun tipo de inscripción, paso y periodo.
     */
    public function index(Request $request, Inscription $inscription) {
        if ($inscription->user_id !== auth()->id()){
            abort(403);
        }

        $step = $request->query('step');
        $period  = $request->query('period', 'inicial');

        $archivosRequeridos = RequiredFile::with('fileType')
        ->where('scholarship_id', $inscription->scholarship_id)
         ->where('period', $period)
        ->when($step, fn($q) => $q->where('step', $step))
        ->get()
        ->map(function ($reqFile) use ($inscription) {
            // Busca si ya tiene ese archivo subido
            $isUploaded = InscriptionFile::where('inscription_id', $inscription->id)
                ->where('file_type_id', $reqFile->file_type_id)
                ->where('period', $reqFile->period)
                ->first();

            return [
                'file_type_id'    => $reqFile->file_type_id,
                'name'            => $reqFile->fileType->name,
                'label'           => $reqFile->fileType->label,
                'description'     => $reqFile->fileType->description,
                'is_required'     => $reqFile->is_required,
                'exclusive_group' => $reqFile->exclusive_group,
                'uploaded_url'    => $isUploaded ? Storage::url($isUploaded->file_path) : null,
            ];
        });

        return response()->json($archivosRequeridos);

    }
}
