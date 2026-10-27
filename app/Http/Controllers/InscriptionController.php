<?php

namespace App\Http\Controllers;

use App\Enums\ScholarshipStatus;
use App\Models\Inscription;
use App\Http\Requests\StoreInscriptionRequest;
use App\Http\Requests\UpdateInscriptionRequest;
use App\Models\RequiredFile;
use App\Services\InscriptionService;
use Illuminate\Validation\Rule;

class InscriptionController extends Controller
{
    protected $inscriptionService;

    public function __construct(InscriptionService $inscriptionService)
    {
        $this->inscriptionService = $inscriptionService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index($inscriptionId, $step)
    {
        $inscription = Inscription::findOrFail($inscriptionId);

        if($inscription->scholarship->code === 'T'){
            $totalSteps = 3;
            $stepTitles = [
                1 => 'Perfil',
                2 => 'Académica',
                3 => 'Tutor responsable',
            ];

        } else {
            $totalSteps = 5;
            $stepTitles = [
                1 => 'Perfil',
                2 => 'Académica',
                3 => 'Tutora/madre',
                4 => 'Tutor/padre',
                5 => 'Adicional',
            ];
        }

        // Cntorlar que no sea un paso inválido
        if ($step > $totalSteps) {
            return redirect()->route('inscripciones.wizard', [$inscriptionId, 1]);
        }

        // Traigo los archivos requeridos en cada paso, según tipo de inscripción
        $requiredFiles = RequiredFile::where('scholarship_id', $inscription->scholarship->id)
                ->where('step', $step)
                ->get();

        /* TODO
        estudio: chequeo si ya tiene un familiar y que agregue el otro (x transporte o x estudio de años anteriores)
        transporte (si tiene 2 familiares q seleccione uno). o si tiene ade años anteriores
        $familiaresExistentes = Familiar::where('student_id', $inscription->student_id)->get();
        */

        // Para pasar madre o padre en pasos 3 y 4
        $scholarshipCode = $inscription->scholarship->code;
        $viewStep = $this->resolveStepView($scholarshipCode, $step);
        $parentType = match(true) {
            $scholarshipCode !== 'T' && $step === 3 => 'mother',
            $scholarshipCode !== 'T' && $step === 4 => 'father',
            default => null,
        };

        return view('student.inscription.wizard', [
            'inscription' => $inscription,
            'currentStep' => (int)$step,
            'totalSteps' => $totalSteps,
            'stepTitles' => $stepTitles,
            'requiredFiles' => $requiredFiles,
            'viewStep' => $viewStep,
            'parentType'    => $parentType ?? null,
        ]);
    }


    private function resolveStepView(string $scholarshipCode, int $step): string
    {
        return match(true) {
            $scholarshipCode === 'T' && $step === 3 => "student.inscription.steps.step3-transport",
            $scholarshipCode !== 'T' && $step === 3,
            $scholarshipCode !== 'T' && $step === 4 => "student.inscription.steps.step3-study",
            default => "student.inscription.steps.step{$step}"
        };
    }


    /**
     * Enviar inscripción a revisión
     */
    public function sendInscription($inscription){
        // Validar grupos excluyentes (para madre/padre, ausencia o haberes)
        $groups = RequiredFile::where('scholarship_id', $inscription->scholarship_id)
            ->whereNotNull('exclusive_group')
            ->get()
            ->groupBy('exclusive_group');

        foreach ($groups as $groupName => $groupFiles) {
            $fileTypeIds = $groupFiles->pluck('file_type_id')->toArray();

            $uploaded = collect($files)->keys()
                ->intersect($fileTypeIds)
                ->count();

            if ($uploaded !== 1) {
                throw new \Exception("Debe subir exactamente uno de los archivos del grupo: {$groupName}");
            }
        }
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreInscriptionRequest $request)
    {
        try {

            $profile = $this->inscriptionService->create($request);

            // Respuesta con (URLs obtengo del model appends y accessors)
            return response()->json([
                'message' => 'Perfil creado',
                'data' => $profile
            ], 201);


            $request->validate([
                'status' => ['required', Rule::in(ScholarshipStatus::all())],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
        }  catch (\Exception $e) {

            return response()->json([
                'message' => 'Error del servidor: ' . $e->getMessage()
            ], 500);
        }

        //   en service
        // $scholarship->status = ScholarshipStatus::EN_PROCESO;
    }

    /**
     * Display the specified resource.
     */
    public function show(Inscription $inscription)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Inscription $inscription)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInscriptionRequest $request, Inscription $inscription)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Inscription $inscription)
    {
        //
    }
}
